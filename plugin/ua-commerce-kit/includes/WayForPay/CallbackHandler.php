<?php
/**
 * WayForPay serviceUrl handler: https://example.com/?wc-api=uack_wayforpay
 *
 * The only place where an order becomes paid. Checks, in order:
 * signature → merchant → order reference → amount/currency → status transition (idempotent).
 *
 * @package UACommerceKit
 */

namespace UACommerceKit\WayForPay;

defined( 'ABSPATH' ) || exit;

/**
 * Callback endpoint and the test-mode emulator.
 */
final class CallbackHandler {

	const EMULATOR = 'uack_wfp_emulate';

	public static function init() {
		add_action( 'woocommerce_api_' . Gateway::ID, array( __CLASS__, 'handle_request' ) );
		// Front-end wc-api endpoint (not admin-post): the WooCommerce session is loaded there,
		// so nonces created for guest customers verify correctly.
		add_action( 'woocommerce_api_' . self::EMULATOR, array( __CLASS__, 'handle_emulator' ) );
	}

	/**
	 * Gateway instance (settings + credentials).
	 *
	 * @return Gateway|null
	 */
	private static function gateway() {
		$gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
		return isset( $gateways[ Gateway::ID ] ) && $gateways[ Gateway::ID ] instanceof Gateway ? $gateways[ Gateway::ID ] : null;
	}

	/**
	 * HTTP entry point. WayForPay POSTs a JSON body.
	 */
	public static function handle_request() {
		$raw     = file_get_contents( 'php://input' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- raw request body.
		$data    = json_decode( (string) $raw, true );
		$gateway = self::gateway();

		if ( ! is_array( $data ) || ! $gateway ) {
			wp_send_json( array( 'error' => 'bad request' ), 400 );
		}

		$result = self::process( $data, $gateway );
		wp_send_json( $result['body'], $result['code'] );
	}

	/**
	 * Validate a callback payload and update the order.
	 *
	 * @param array   $data    Decoded payload.
	 * @param Gateway $gateway Gateway.
	 * @return array{code:int,body:array}
	 */
	public static function process( array $data, Gateway $gateway ) {
		$credentials = $gateway->credentials();
		$logger      = wc_get_logger();
		$context     = array( 'source' => 'uack-wayforpay' );

		$reference = isset( $data['orderReference'] ) ? sanitize_text_field( (string) $data['orderReference'] ) : '';
		$given_sig = isset( $data['merchantSignature'] ) ? (string) $data['merchantSignature'] : '';

		if ( ! Signature::equals( Signature::for_callback( $data, $credentials['secret'] ), $given_sig ) ) {
			$logger->warning( 'Rejected callback with invalid signature for ' . $reference, $context );
			return self::error( 403, 'invalid signature' );
		}

		if ( ( $data['merchantAccount'] ?? '' ) !== $credentials['account'] ) {
			return self::error( 400, 'unknown merchant' );
		}

		$order_id = References::order_id( $reference );
		$order    = $order_id ? wc_get_order( $order_id ) : false;
		$issued   = $order ? (array) $order->get_meta( '_uack_wfp_refs' ) : array();

		if ( ! $order || $order->get_payment_method() !== Gateway::ID || ! References::is_issued( $reference, $order_id, $issued ) ) {
			$logger->warning( 'Callback for unknown order reference ' . $reference, $context );
			return self::error( 404, 'order not found' );
		}

		$amount    = (float) ( $data['amount'] ?? 0 );
		$amount_ok = abs( $amount - (float) $order->get_total() ) < 0.01 && ( $data['currency'] ?? '' ) === $order->get_currency();
		$status    = sanitize_text_field( (string) ( $data['transactionStatus'] ?? '' ) );

		if ( 'Approved' === $status && ! $amount_ok ) {
			if ( ! $order->is_paid() && ! $order->has_status( 'on-hold' ) ) {
				$order->update_status(
					'on-hold',
					/* translators: 1: paid amount, 2: currency */
					sprintf( __( 'WayForPay: paid amount %1$s %2$s does not match the order total. Check manually.', 'ua-commerce-kit' ), (string) ( $data['amount'] ?? '' ), (string) ( $data['currency'] ?? '' ) )
				);
			}
		} else {
			self::apply_status( $order, $status, $data, $reference, $amount_ok );
		}

		$order->update_meta_data( '_uack_wfp_status', $status );
		$order->save();

		$time = time();
		return array(
			'code' => 200,
			'body' => array(
				'orderReference' => $reference,
				'status'         => 'accept',
				'time'           => $time,
				'signature'      => Signature::for_response( $reference, 'accept', $time, $credentials['secret'] ),
			),
		);
	}

	/**
	 * Error response.
	 *
	 * @param int    $code    HTTP status.
	 * @param string $message Message.
	 * @return array{code:int,body:array}
	 */
	private static function error( $code, $message ) {
		return array(
			'code' => $code,
			'body' => array( 'error' => $message ),
		);
	}

	/**
	 * Map WayForPay transactionStatus to a WooCommerce order status. Safe to call repeatedly.
	 *
	 * @param \WC_Order $order     Order.
	 * @param string    $status    transactionStatus.
	 * @param array     $data      Payload.
	 * @param string    $reference Reference of this attempt.
	 * @param bool      $full      The callback amount equals the order total.
	 */
	private static function apply_status( \WC_Order $order, $status, array $data, $reference, $full ) {
		$card = isset( $data['cardPan'] ) ? sanitize_text_field( (string) $data['cardPan'] ) : '';

		switch ( $status ) {
			case 'Approved':
				if ( ! $order->is_paid() ) {
					$order->payment_complete( sanitize_text_field( (string) ( $data['authCode'] ?? '' ) ) );
					$order->add_order_note(
						/* translators: %s: masked card number */
						sprintf( __( 'WayForPay: payment approved (card %s).', 'ua-commerce-kit' ), $card ? $card : '—' )
					);
				}
				break;

			case 'Declined':
			case 'Expired':
				// The next visit to the pay page gets a fresh reference.
				$order->update_meta_data( '_uack_wfp_failed_ref', $reference );
				if ( ! $order->is_paid() ) {
					$order->update_status(
						'failed',
						/* translators: 1: status, 2: reason */
						sprintf( __( 'WayForPay: %1$s (%2$s).', 'ua-commerce-kit' ), $status, sanitize_text_field( (string) ( $data['reason'] ?? '' ) ) )
					);
				}
				break;

			case 'Refunded':
			case 'Voided':
				if ( ! $full ) {
					/* translators: 1: amount, 2: currency */
					$order->add_order_note( sprintf( __( 'WayForPay: partial refund of %1$s %2$s. Create the refund in WooCommerce manually.', 'ua-commerce-kit' ), (string) ( $data['amount'] ?? '' ), (string) ( $data['currency'] ?? '' ) ) );
				} elseif ( ! $order->has_status( 'refunded' ) ) {
					$order->update_status( 'refunded', __( 'WayForPay: payment refunded.', 'ua-commerce-kit' ) );
				}
				break;

			case 'Pending':
			case 'InProcessing':
			case 'WaitingAuthComplete':
				if ( ! $order->is_paid() && ! $order->has_status( 'on-hold' ) ) {
					$order->update_status( 'on-hold', __( 'WayForPay: payment is being processed.', 'ua-commerce-kit' ) );
				}
				break;

			default:
				/* translators: %s: status */
				$order->add_order_note( sprintf( __( 'WayForPay: unknown status "%s".', 'ua-commerce-kit' ), $status ) );
		}
	}

	/**
	 * Test-mode emulator: builds a callback signed with the test key and runs it through process().
	 */
	public static function handle_emulator() {
		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ), self::EMULATOR . '_' . $order_id ) ) {
			wp_die( esc_html__( 'The link has expired. Please reload the page.', 'ua-commerce-kit' ), 403 );
		}

		$gateway = self::gateway();
		$order   = wc_get_order( $order_id );
		$key     = isset( $_POST['order_key'] ) ? sanitize_text_field( wp_unslash( $_POST['order_key'] ) ) : '';
		$status  = isset( $_POST['status'] ) && 'Declined' === $_POST['status'] ? 'Declined' : 'Approved';

		if ( ! $gateway || ! $gateway->is_test_mode() || ! $order || ! hash_equals( $order->get_order_key(), $key ) ) {
			wp_die( esc_html__( 'The emulator is available only in test mode.', 'ua-commerce-kit' ), 403 );
		}

		$credentials = $gateway->credentials();
		$payload     = array(
			'merchantAccount'   => $credentials['account'],
			'orderReference'    => (string) $order->get_meta( '_uack_wfp_reference' ),
			'amount'            => Gateway::money( (float) $order->get_total() ),
			'currency'          => $order->get_currency(),
			'authCode'          => 'Approved' === $status ? 'TEST' . wp_rand( 1000, 9999 ) : '',
			'cardPan'           => '41****1111',
			'transactionStatus' => $status,
			'reasonCode'        => 'Approved' === $status ? '1100' : '1101',
			'reason'            => 'Approved' === $status ? 'Ok' : 'Declined To Card Issuer (emulated)',
		);
		$payload['merchantSignature'] = Signature::for_callback( $payload, $credentials['secret'] );

		self::process( $payload, $gateway );

		$order = wc_get_order( $order_id );
		if ( $order && $order->is_paid() ) {
			wp_safe_redirect( $gateway->get_return_url( $order ) );
		} else {
			wp_safe_redirect( $order ? $order->get_checkout_payment_url( true ) : wc_get_checkout_url() );
		}
		exit;
	}
}
