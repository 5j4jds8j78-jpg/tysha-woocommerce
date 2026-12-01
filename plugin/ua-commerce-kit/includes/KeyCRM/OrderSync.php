<?php
/**
 * Optional export of paid orders to KeyCRM (POST https://openapi.keycrm.app/v1/order).
 *
 * The HTTP call runs in Action Scheduler (bundled with WooCommerce), not during checkout:
 * a slow or failing CRM never blocks the customer. Failed exports are retried with back-off.
 *
 * Field names follow the public KeyCRM OpenAPI docs (https://docs.keycrm.app/); verify the
 * mapping (source_id, payment and delivery ids) against your own KeyCRM account before production.
 *
 * @package UACommerceKit
 */

namespace UACommerceKit\KeyCRM;

use UACommerceKit\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Queue + export.
 */
final class OrderSync {

	const ENDPOINT     = 'https://openapi.keycrm.app/v1/order';
	const ACTION       = 'uack_keycrm_export_order';
	const GROUP        = 'uack';
	const MAX_ATTEMPTS = 3;
	const META_ID      = '_uack_keycrm_id';

	public static function init() {
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'maybe_queue' ) );
		// Virtual orders can jump straight to "completed".
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'maybe_queue' ) );
		add_action( self::ACTION, array( __CLASS__, 'export' ), 10, 2 );

		add_filter( 'woocommerce_order_actions', array( __CLASS__, 'order_action' ) );
		add_action( 'woocommerce_order_action_uack_keycrm_export', array( __CLASS__, 'manual_export' ) );
	}

	/**
	 * Queue an export when the order becomes paid.
	 *
	 * @param int $order_id Order id.
	 */
	public static function maybe_queue( $order_id ) {
		if ( ! Settings::enabled( 'crm_enabled' ) ) {
			return;
		}
		self::queue( (int) $order_id, 1 );
	}

	/**
	 * Schedule one attempt.
	 *
	 * @param int $order_id Order id.
	 * @param int $attempt  Attempt number (1-based).
	 * @param int $delay    Seconds to wait.
	 */
	private static function queue( $order_id, $attempt, $delay = 0 ) {
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			return;
		}
		$args = array(
			'order_id' => $order_id,
			'attempt'  => $attempt,
		);
		if ( as_has_scheduled_action( self::ACTION, $args, self::GROUP ) ) {
			return;
		}
		as_schedule_single_action( time() + $delay, self::ACTION, $args, self::GROUP );
	}

	/**
	 * "Send to KeyCRM" in the order actions dropdown.
	 *
	 * @param array $actions Actions.
	 * @return array
	 */
	public static function order_action( $actions ) {
		$actions['uack_keycrm_export'] = __( 'Send to KeyCRM', 'ua-commerce-kit' );
		return $actions;
	}

	/**
	 * Manual export from the order screen (runs immediately).
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function manual_export( $order ) {
		self::export( $order->get_id(), self::MAX_ATTEMPTS );
	}

	/**
	 * Action Scheduler callback.
	 *
	 * @param int $order_id Order id.
	 * @param int $attempt  Attempt number.
	 */
	public static function export( $order_id, $attempt = 1 ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || '' !== (string) $order->get_meta( self::META_ID ) ) {
			return; // Unknown order or already exported (idempotent).
		}

		$payload = self::payload( $order );
		$logger  = wc_get_logger();
		$context = array( 'source' => 'uack-keycrm' );
		$api_key = Settings::get( 'crm_api_key' );

		if ( Settings::enabled( 'crm_dry_run' ) || '' === $api_key ) {
			$logger->info( 'Dry run, order #' . $order_id . ': ' . wp_json_encode( self::mask_personal_data( $payload ), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ), $context );
			$order->add_order_note( __( 'KeyCRM (dry run): request body written to WooCommerce → Status → Logs (uack-keycrm).', 'ua-commerce-kit' ) );
			return;
		}

		$response = wp_remote_post(
			self::ENDPOINT,
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
					'Accept'        => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		$body = is_wp_error( $response ) ? array() : json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code >= 200 && $code < 300 && ! empty( $body['id'] ) ) {
			$order->update_meta_data( self::META_ID, (string) absint( $body['id'] ) );
			/* translators: %d: KeyCRM order id */
			$order->add_order_note( sprintf( __( 'Exported to KeyCRM, order #%d.', 'ua-commerce-kit' ), absint( $body['id'] ) ) );
			$order->save();
			return;
		}

		$error = is_wp_error( $response ) ? $response->get_error_message() : 'HTTP ' . $code . ' ' . wp_remote_retrieve_body( $response );
		$logger->error( 'Order #' . $order_id . ' export failed (attempt ' . $attempt . '): ' . $error, $context );

		// Retry only what can succeed later: network errors, rate limiting and server errors.
		// A 4xx answer (bad token, validation error) needs a human, not a retry.
		$retryable = 0 === $code || 429 === $code || $code >= 500;

		if ( $retryable && $attempt < self::MAX_ATTEMPTS ) {
			self::queue( (int) $order_id, $attempt + 1, 300 * $attempt ); // 5 min, then 10 min.
		} else {
			/* translators: %s: error message */
			$order->add_order_note( sprintf( __( 'KeyCRM export failed: %s', 'ua-commerce-kit' ), mb_substr( $error, 0, 300 ) ) );
		}
	}

	/**
	 * Map a WooCommerce order to the KeyCRM "create order" body.
	 *
	 * @param \WC_Order $order Order.
	 * @return array
	 */
	public static function payload( \WC_Order $order ) {
		$products = array();
		foreach ( $order->get_items() as $item ) {
			/** @var \WC_Order_Item_Product $item */
			$product    = $item->get_product();
			$qty        = max( 1, (int) $item->get_quantity() );
			$image_id   = $product ? $product->get_image_id() : 0;
			$products[] = array(
				'sku'      => $product ? $product->get_sku() : '',
				'name'     => $item->get_name(),
				'price'    => round( (float) $order->get_line_subtotal( $item, true ) / $qty, 2 ), // before coupons: the discount goes once, in discount_amount
				'quantity' => $qty,
				'picture'  => $image_id ? (string) wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : '',
			);
		}

		$full_name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );

		return array(
			'source_id'       => (int) Settings::get( 'crm_source_id' ),
			'source_uuid'     => 'wc-' . $order->get_id(),
			'buyer_comment'   => $order->get_customer_note(),
			'buyer'           => array(
				'full_name' => $full_name,
				'email'     => $order->get_billing_email(),
				'phone'     => $order->get_billing_phone(),
			),
			'shipping'        => array(
				'shipping_service'         => $order->get_shipping_method(),
				'shipping_address_country' => 'Ukraine',
				'shipping_address_city'    => $order->get_shipping_city(),
				'shipping_receive_point'   => $order->get_shipping_address_1(),
				'recipient_full_name'      => $full_name,
				'recipient_phone'          => $order->get_billing_phone(),
				'warehouse_ref'            => (string) $order->get_meta( '_uack_np_warehouse_ref' ),
			),
			'products'        => $products,
			// Without these the CRM total would differ from the payment for orders with paid shipping or coupons.
			'shipping_price'  => round( (float) $order->get_shipping_total() + (float) $order->get_shipping_tax(), 2 ),
			'discount_amount' => round( (float) $order->get_discount_total() + (float) $order->get_discount_tax(), 2 ),
			'payments'        => array(
				array(
					'payment_method' => $order->get_payment_method_title(),
					'amount'         => (float) $order->get_total(),
					'status'         => $order->is_paid() ? 'paid' : 'not_paid',
					'description'    => 'WooCommerce #' . $order->get_order_number(),
				),
			),
		);
	}

	/**
	 * Hide e-mail and phone in log output (dry-run logs are readable by every shop manager).
	 *
	 * @param array $payload Request body.
	 * @return array
	 */
	private static function mask_personal_data( array $payload ) {
		$mask = static function ( $value ) {
			$value = (string) $value;
			return mb_strlen( $value ) > 4 ? mb_substr( $value, 0, 2 ) . str_repeat( '*', mb_strlen( $value ) - 4 ) . mb_substr( $value, -2 ) : '****';
		};
		foreach ( array( array( 'buyer', 'email' ), array( 'buyer', 'phone' ), array( 'shipping', 'recipient_phone' ) ) as $path ) {
			if ( isset( $payload[ $path[0] ][ $path[1] ] ) && '' !== $payload[ $path[0] ][ $path[1] ] ) {
				$payload[ $path[0] ][ $path[1] ] = $mask( $payload[ $path[0] ][ $path[1] ] );
			}
		}
		return $payload;
	}
}
