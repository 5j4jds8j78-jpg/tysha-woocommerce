<?php
/**
 * WayForPay payment gateway (Purchase API, hosted payment page).
 *
 * Flow:
 * 1. process_payment() sends the customer to the "order-pay" page.
 * 2. receipt_page() prints a signed form that POSTs to https://secure.wayforpay.com/pay.
 * 3. WayForPay calls serviceUrl (CallbackHandler) → the order status changes there, never on returnUrl.
 *
 * In test mode a "sandbox" box lets you emulate the callback locally (useful in WordPress Playground,
 * where WayForPay cannot reach the site).
 *
 * @package UACommerceKit
 */

namespace UACommerceKit\WayForPay;

defined( 'ABSPATH' ) || exit;

/**
 * Gateway.
 */
class Gateway extends \WC_Payment_Gateway {

	const ID      = 'uack_wayforpay';
	const PAY_URL = 'https://secure.wayforpay.com/pay';

	/**
	 * Public test merchant published in the WayForPay docs ("Test details").
	 * Payments made with it are not real.
	 */
	const TEST_MERCHANT = 'test_merch_n1';
	const TEST_SECRET   = 'flk3409refn54t54t*FNJRET';

	public function __construct() {
		$this->id                 = self::ID;
		$this->has_fields         = false;
		$this->method_title       = __( 'WayForPay (demo)', 'ua-commerce-kit' );
		$this->method_description = __( 'Card, Apple Pay and Google Pay via the WayForPay hosted payment page. Order status is updated by the signed server callback (serviceUrl).', 'ua-commerce-kit' );
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );
		$this->enabled     = $this->get_option( 'enabled' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_receipt_' . $this->id, array( $this, 'receipt_page' ) );
	}

	/**
	 * Admin settings.
	 */
	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'          => array(
				'title'   => __( 'Enable', 'ua-commerce-kit' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable WayForPay', 'ua-commerce-kit' ),
				'default' => 'no',
			),
			'title'            => array(
				'title'   => __( 'Title', 'ua-commerce-kit' ),
				'type'    => 'text',
				'default' => __( 'Card online (WayForPay)', 'ua-commerce-kit' ),
			),
			'description'      => array(
				'title'   => __( 'Description', 'ua-commerce-kit' ),
				'type'    => 'textarea',
				'default' => __( 'Visa, Mastercard, Apple Pay, Google Pay. You will be redirected to the secure WayForPay page.', 'ua-commerce-kit' ),
			),
			'testmode'         => array(
				'title'       => __( 'Test mode', 'ua-commerce-kit' ),
				'type'        => 'checkbox',
				'label'       => __( 'Use the public WayForPay test merchant and show the callback emulator', 'ua-commerce-kit' ),
				'default'     => 'yes',
				'description' => __( 'No real money is charged in test mode.', 'ua-commerce-kit' ),
			),
			'merchant_account' => array(
				'title' => __( 'Merchant account', 'ua-commerce-kit' ),
				'type'  => 'text',
			),
			'secret_key'       => array(
				'title' => __( 'Secret key', 'ua-commerce-kit' ),
				'type'  => 'password',
			),
			'merchant_domain'  => array(
				'title'       => __( 'Merchant domain', 'ua-commerce-kit' ),
				'type'        => 'text',
				'default'     => wp_parse_url( home_url(), PHP_URL_HOST ),
				'description' => __( 'Domain registered in the WayForPay merchant account.', 'ua-commerce-kit' ),
			),
			'language'         => array(
				'title'   => __( 'Payment page language', 'ua-commerce-kit' ),
				'type'    => 'select',
				'default' => 'UA',
				'options' => array(
					'UA'   => 'UA',
					'EN'   => 'EN',
					'AUTO' => 'AUTO',
				),
			),
		);
	}

	/**
	 * Is test mode on?
	 *
	 * @return bool
	 */
	public function is_test_mode() {
		return 'yes' === $this->get_option( 'testmode', 'yes' );
	}

	/**
	 * Credentials for the current mode.
	 *
	 * @return array{account:string,secret:string,domain:string}
	 */
	public function credentials() {
		if ( $this->is_test_mode() ) {
			return array(
				'account' => self::TEST_MERCHANT,
				'secret'  => self::TEST_SECRET,
				'domain'  => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
			);
		}
		return array(
			'account' => trim( (string) $this->get_option( 'merchant_account' ) ),
			'secret'  => trim( (string) $this->get_option( 'secret_key' ) ),
			'domain'  => trim( (string) $this->get_option( 'merchant_domain' ) ),
		);
	}

	/**
	 * Gateway is usable only with credentials and in UAH / USD / EUR.
	 *
	 * @return bool
	 */
	public function is_available() {
		if ( ! parent::is_available() ) {
			return false;
		}
		$credentials = $this->credentials();
		if ( '' === $credentials['account'] || '' === $credentials['secret'] ) {
			return false;
		}
		return in_array( get_woocommerce_currency(), array( 'UAH', 'USD', 'EUR' ), true );
	}

	/**
	 * Checkout submit: keep the order pending and go to the order-pay page.
	 *
	 * @param int $order_id Order id.
	 * @return array
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return array( 'result' => 'failure' );
		}

		$order->add_order_note( __( 'Customer sent to WayForPay.', 'ua-commerce-kit' ) );

		return array(
			'result'   => 'success',
			'redirect' => $order->get_checkout_payment_url( true ),
		);
	}

	/**
	 * Build signed request fields for the hosted payment page.
	 *
	 * @param \WC_Order $order Order.
	 * @return array<string,mixed>
	 */
	public function build_request( \WC_Order $order ) {
		$credentials = $this->credentials();

		$reference = self::reference_for( $order );

		$names  = array();
		$counts = array();
		$prices = array();
		foreach ( $order->get_items() as $item ) {
			/** @var \WC_Order_Item_Product $item */
			$qty      = max( 1, (int) $item->get_quantity() );
			$names[]  = wp_strip_all_tags( $item->get_name() );
			$counts[] = (string) $qty;
			$prices[] = self::money( (float) $order->get_line_total( $item, true ) / $qty );
		}
		foreach ( $order->get_fees() as $fee ) {
			$names[]  = wp_strip_all_tags( $fee->get_name() );
			$counts[] = '1';
			$prices[] = self::money( (float) $fee->get_total() + (float) $fee->get_total_tax() );
		}
		if ( (float) $order->get_shipping_total() > 0 ) {
			$names[]  = wp_strip_all_tags( $order->get_shipping_method() );
			$counts[] = '1';
			$prices[] = self::money( (float) $order->get_shipping_total() + (float) $order->get_shipping_tax() );
		}

		$fields = array(
			'merchantAccount'               => $credentials['account'],
			'merchantAuthType'              => 'SimpleSignature',
			'merchantDomainName'            => $credentials['domain'],
			'merchantTransactionSecureType' => 'AUTO',
			'orderReference'                => $reference,
			'orderDate'                     => (string) ( $order->get_date_created() ? $order->get_date_created()->getTimestamp() : time() ),
			'amount'                        => self::money( (float) $order->get_total() ),
			'currency'                      => $order->get_currency(),
			'productName'                   => $names,
			'productPrice'                  => $prices,
			'productCount'                  => $counts,
			'clientFirstName'               => $order->get_billing_first_name(),
			'clientLastName'                => $order->get_billing_last_name(),
			'clientEmail'                   => $order->get_billing_email(),
			'clientPhone'                   => $order->get_billing_phone(),
			'language'                      => $this->get_option( 'language', 'UA' ),
			'returnUrl'                     => $this->get_return_url( $order ),
			'serviceUrl'                    => WC()->api_request_url( self::ID ),
		);

		$fields['merchantSignature'] = Signature::for_purchase( $fields, $credentials['secret'] );

		return $fields;
	}

	/**
	 * Reference for this payment attempt (stable across reloads, new only after a decline).
	 *
	 * @param \WC_Order $order Order.
	 * @return string
	 */
	public static function reference_for( \WC_Order $order ) {
		$issued = array_values( array_filter( (array) $order->get_meta( '_uack_wfp_refs' ), 'is_string' ) );
		$failed = (string) $order->get_meta( '_uack_wfp_failed_ref' );
		$last   = end( $issued );

		list( $reference, $updated ) = References::for_attempt( $order->get_id(), $issued, '' !== $failed && $failed === $last, time() );

		if ( $updated !== $issued ) {
			$order->update_meta_data( '_uack_wfp_refs', $updated );
			$order->update_meta_data( '_uack_wfp_reference', $reference );
			$order->save();
		}
		return $reference;
	}

	/**
	 * Order-pay page: summary, signed form and (test mode) the callback emulator.
	 *
	 * @param int $order_id Order id.
	 */
	public function receipt_page( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->is_paid() ) {
			return;
		}

		$fields = $this->build_request( $order );
		?>
		<div class="uack-wfp">
			<?php if ( $order->has_status( 'failed' ) ) : ?>
				<p class="uack-wfp__failed"><strong><?php esc_html_e( 'The previous payment attempt was declined. You can try again.', 'ua-commerce-kit' ); ?></strong></p>
			<?php endif; ?>
			<p><?php esc_html_e( 'Your order is reserved. Press the button to pay on the secure WayForPay page.', 'ua-commerce-kit' ); ?></p>
			<form class="uack-wfp__form" action="<?php echo esc_url( self::PAY_URL ); ?>" method="post" accept-charset="utf-8">
				<?php self::hidden_inputs( $fields ); ?>
				<div class="uack-wfp__actions">
					<button type="submit" class="button alt wp-element-button"><?php esc_html_e( 'Pay with WayForPay', 'ua-commerce-kit' ); ?></button>
					<a class="button" href="<?php echo esc_url( $order->get_cancel_order_url() ); ?>"><?php esc_html_e( 'Cancel order', 'ua-commerce-kit' ); ?></a>
				</div>
			</form>

			<?php if ( $this->is_test_mode() ) : ?>
				<div class="uack-wfp__sandbox">
					<p><strong><?php esc_html_e( 'Sandbox', 'ua-commerce-kit' ); ?>:</strong>
						<?php esc_html_e( 'emulate the signed WayForPay callback without leaving the site. It goes through the same signature check and status logic as a real callback.', 'ua-commerce-kit' ); ?></p>
					<?php
					$statuses = array(
						'Approved' => __( 'Emulate successful payment', 'ua-commerce-kit' ),
						'Declined' => __( 'Emulate declined payment', 'ua-commerce-kit' ),
					);
					foreach ( $statuses as $status => $label ) :
						?>
						<form action="<?php echo esc_url( WC()->api_request_url( CallbackHandler::EMULATOR ) ); ?>" method="post">
							<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
							<input type="hidden" name="order_key" value="<?php echo esc_attr( $order->get_order_key() ); ?>">
							<input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>">
							<?php wp_nonce_field( CallbackHandler::EMULATOR . '_' . $order->get_id() ); ?>
							<button type="submit" class="button"><?php echo esc_html( $label ); ?></button>
						</form>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Print hidden inputs, expanding arrays to name[] fields.
	 *
	 * @param array $fields Fields.
	 */
	private static function hidden_inputs( array $fields ) {
		foreach ( $fields as $name => $value ) {
			foreach ( (array) $value as $single ) {
				printf(
					'<input type="hidden" name="%s" value="%s">',
					esc_attr( is_array( $value ) ? $name . '[]' : $name ),
					esc_attr( (string) $single )
				);
			}
		}
	}

	/**
	 * Money format expected by WayForPay: dot, two decimals, no thousands separator.
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	public static function money( $amount ) {
		return number_format( round( (float) $amount, 2 ), 2, '.', '' );
	}
}
