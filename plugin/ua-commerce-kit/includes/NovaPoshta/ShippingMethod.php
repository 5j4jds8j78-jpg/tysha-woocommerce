<?php
/**
 * WooCommerce shipping method "Nova Poshta — warehouse / parcel locker".
 *
 * Added per shipping zone (WooCommerce → Settings → Shipping). The customer picks the
 * city and warehouse on the checkout page (see Checkout).
 *
 * @package UACommerceKit
 */

namespace UACommerceKit\NovaPoshta;

use UACommerceKit\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Shipping method.
 */
class ShippingMethod extends \WC_Shipping_Method {

	const ID = 'uack_nova_poshta';

	/**
	 * Constructor.
	 *
	 * @param int $instance_id Shipping zone instance id.
	 */
	public function __construct( $instance_id = 0 ) {
		$this->id                 = self::ID;
		$this->instance_id        = absint( $instance_id );
		$this->method_title       = __( 'Nova Poshta (warehouse)', 'ua-commerce-kit' );
		$this->method_description = __( 'Delivery to a Nova Poshta warehouse or parcel locker. The customer searches the city and warehouse at checkout.', 'ua-commerce-kit' );
		$this->supports           = array( 'shipping-zones', 'instance-settings', 'instance-settings-modal' );

		$this->init();
	}

	/**
	 * Load settings.
	 */
	public function init() {
		$this->instance_form_fields = array(
			'title'     => array(
				'title'   => __( 'Title', 'ua-commerce-kit' ),
				'type'    => 'text',
				'default' => __( 'Nova Poshta — warehouse or parcel locker', 'ua-commerce-kit' ),
			),
			'cost'      => array(
				'title'             => __( 'Flat rate, UAH', 'ua-commerce-kit' ),
				'type'              => 'price',
				'default'           => '80',
				'description'       => __( 'Used when live price calculation is off or unavailable.', 'ua-commerce-kit' ),
				'desc_tip'          => true,
				'sanitize_callback' => 'wc_format_decimal',
			),
			'free_from' => array(
				'title'             => __( 'Free from, UAH', 'ua-commerce-kit' ),
				'type'              => 'price',
				'default'           => '1200',
				'description'       => __( 'Order subtotal for free delivery. 0 disables it.', 'ua-commerce-kit' ),
				'desc_tip'          => true,
				'sanitize_callback' => 'wc_format_decimal',
			),
			'live_price' => array(
				'title'   => __( 'Live price', 'ua-commerce-kit' ),
				'type'    => 'checkbox',
				'label'   => __( 'Calculate the price with the Nova Poshta API (needs an API key and sender city).', 'ua-commerce-kit' ),
				'default' => 'no',
			),
		);

		$this->title = $this->get_option( 'title', $this->method_title );

		add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/**
	 * Calculate the rate for a package.
	 *
	 * @param array $package Cart package.
	 */
	public function calculate_shipping( $package = array() ) {
		$subtotal  = isset( $package['contents_cost'] ) ? (float) $package['contents_cost'] : 0.0;
		$free_from = (float) $this->get_option( 'free_from', 0 );
		$cost      = (float) $this->get_option( 'cost', 0 );

		if ( $free_from > 0 && $subtotal >= $free_from ) {
			$cost = 0.0;
		} elseif ( 'yes' === $this->get_option( 'live_price' ) ) {
			$live = $this->live_price( $package, $subtotal );
			if ( null !== $live ) {
				$cost = $live;
			}
		}

		$this->add_rate(
			array(
				'id'      => $this->get_rate_id(),
				'label'   => $this->title,
				'cost'    => $cost,
				'package' => $package,
			)
		);
	}

	/**
	 * Ask the API for a price, using the city chosen on checkout (kept in the WC session).
	 *
	 * @param array $package  Cart package.
	 * @param float $subtotal Declared value.
	 * @return float|null
	 */
	private function live_price( array $package, $subtotal ) {
		$city_ref = ( function_exists( 'WC' ) && WC()->session ) ? (string) WC()->session->get( Checkout::SESSION_CITY ) : '';
		if ( '' === $city_ref ) {
			return null;
		}

		$weight = 0.0;
		foreach ( $package['contents'] ?? array() as $item ) {
			$product = $item['data'] ?? null;
			if ( $product instanceof \WC_Product && $product->has_weight() ) {
				$weight += wc_get_weight( (float) $product->get_weight(), 'kg' ) * (int) $item['quantity'];
			}
		}

		return Client::from_settings()->get_delivery_price(
			Settings::get( 'np_sender_city_ref' ),
			$city_ref,
			$weight,
			$subtotal
		);
	}

	/**
	 * Is a chosen shipping method id one of ours? ("uack_nova_poshta:3" → true)
	 *
	 * @param string $chosen Chosen method id.
	 * @return bool
	 */
	public static function is_ours( $chosen ) {
		return 0 === strpos( (string) $chosen, self::ID );
	}
}
