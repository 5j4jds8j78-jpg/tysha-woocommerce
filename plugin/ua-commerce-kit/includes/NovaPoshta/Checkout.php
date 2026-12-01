<?php
/**
 * Checkout integration for the Nova Poshta shipping method (classic / shortcode checkout).
 *
 * - renders the city + warehouse picker,
 * - serves search results through wc-ajax endpoints,
 * - validates the choice and stores it on the order (HPOS-safe meta API),
 * - shows it in the admin order screen.
 *
 * @package UACommerceKit
 */

namespace UACommerceKit\NovaPoshta;

use UACommerceKit\Settings;
use const UACommerceKit\PLUGIN_FILE;
use const UACommerceKit\VERSION;

defined( 'ABSPATH' ) || exit;

/**
 * Checkout hooks.
 */
final class Checkout {

	const NONCE        = 'uack_np_search';
	const SESSION_CITY = 'uack_np_city_ref';

	/** Transient prefixes for search results shown to a visitor (ref => name). */
	const SEEN_CITIES     = 'uack_np_seen_cities';
	const SEEN_WAREHOUSES = 'uack_np_seen_warehouses';

	/** Search requests allowed per visitor per minute. */
	const RATE_LIMIT = 60;

	/** Billing fields that the warehouse replaces when Nova Poshta is chosen. */
	const ADDRESS_FIELDS = array( 'billing_address_1', 'billing_address_2', 'billing_city', 'billing_postcode', 'billing_state' );

	/**
	 * Posted field names → order meta keys.
	 */
	const FIELDS = array(
		'uack_np_city_ref'       => '_uack_np_city_ref',
		'uack_np_city_name'      => '_uack_np_city_name',
		'uack_np_warehouse_ref'  => '_uack_np_warehouse_ref',
		'uack_np_warehouse_name' => '_uack_np_warehouse_name',
	);

	public static function init() {
		add_action( 'woocommerce_before_order_notes', array( __CLASS__, 'render_picker' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );

		add_action( 'wc_ajax_uack_np_cities', array( __CLASS__, 'ajax_cities' ) );
		add_action( 'wc_ajax_uack_np_warehouses', array( __CLASS__, 'ajax_warehouses' ) );

		add_action( 'woocommerce_checkout_update_order_review', array( __CLASS__, 'remember_choice' ) );
		add_filter( 'woocommerce_cart_shipping_packages', array( __CLASS__, 'add_city_to_packages' ) );

		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'validate' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save_to_order' ), 10, 2 );

		add_filter( 'woocommerce_checkout_fields', array( __CLASS__, 'simplify_fields' ) );
		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( __CLASS__, 'admin_order_box' ) );
	}

	/**
	 * Picker markup. Hidden by default; JS shows it when our method is selected.
	 */
	public static function render_picker() {
		$value = static function ( $key ) {
			return ( function_exists( 'WC' ) && WC()->session ) ? (string) WC()->session->get( $key ) : '';
		};
		$city_ref = $value( 'uack_np_city_ref' );
		$client   = Client::from_settings();
		?>
		<div id="uack-np" class="uack-np" hidden>
			<h3 class="uack-np__title"><?php esc_html_e( 'Nova Poshta delivery', 'ua-commerce-kit' ); ?></h3>

			<?php if ( $client->is_test_mode() ) : ?>
				<p class="uack-np__note"><?php esc_html_e( 'Test mode: the list comes from a built-in sample directory, not from Nova Poshta. Try "Київ" or "Львів".', 'ua-commerce-kit' ); ?></p>
			<?php endif; ?>

			<p class="form-row form-row-wide uack-np__row validate-required">
				<label for="uack-np-city"><?php esc_html_e( 'City', 'ua-commerce-kit' ); ?>&nbsp;<abbr class="required" title="<?php esc_attr_e( 'required', 'ua-commerce-kit' ); ?>">*</abbr></label>
				<span class="uack-np__combo">
					<input type="text" id="uack-np-city" class="input-text" autocomplete="off"
						role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="uack-np-city-list"
						placeholder="<?php esc_attr_e( 'Start typing the city name', 'ua-commerce-kit' ); ?>"
						value="<?php echo esc_attr( $value( 'uack_np_city_name' ) ); ?>">
					<ul id="uack-np-city-list" class="uack-np__list" role="listbox" hidden></ul>
				</span>
			</p>

			<p class="form-row form-row-wide uack-np__row validate-required">
				<label for="uack-np-warehouse"><?php esc_html_e( 'Warehouse or parcel locker', 'ua-commerce-kit' ); ?>&nbsp;<abbr class="required" title="<?php esc_attr_e( 'required', 'ua-commerce-kit' ); ?>">*</abbr></label>
				<span class="uack-np__combo">
					<input type="text" id="uack-np-warehouse" class="input-text" autocomplete="off"
						role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="uack-np-warehouse-list"
						placeholder="<?php esc_attr_e( 'Number or street', 'ua-commerce-kit' ); ?>"
						value="<?php echo esc_attr( $value( 'uack_np_warehouse_name' ) ); ?>"
						<?php disabled( '', $city_ref ); ?>>
					<ul id="uack-np-warehouse-list" class="uack-np__list" role="listbox" hidden></ul>
				</span>
			</p>

			<?php foreach ( array_keys( self::FIELDS ) as $field ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $field ); ?>" id="<?php echo esc_attr( str_replace( '_', '-', $field ) ); ?>" value="<?php echo esc_attr( $value( $field ) ); ?>">
			<?php endforeach; ?>
			<p class="uack-np__status screen-reader-text" aria-live="polite"></p>
		</div>
		<?php
	}

	/**
	 * Assets only on the checkout page.
	 */
	public static function enqueue() {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() ) {
			return;
		}

		wp_enqueue_style( 'uack-np-checkout', plugins_url( 'assets/css/np-checkout.css', PLUGIN_FILE ), array(), VERSION );
		wp_enqueue_script( 'uack-np-checkout', plugins_url( 'assets/js/np-checkout.js', PLUGIN_FILE ), array( 'jquery', 'wc-checkout' ), VERSION, true );

		wp_localize_script(
			'uack-np-checkout',
			'uackNp',
			array(
				'citiesUrl'     => \WC_AJAX::get_endpoint( 'uack_np_cities' ),
				'warehousesUrl' => \WC_AJAX::get_endpoint( 'uack_np_warehouses' ),
				'nonce'         => wp_create_nonce( self::NONCE ),
				'methodId'      => ShippingMethod::ID,
				'i18n'          => array(
					'loading'  => __( 'Searching…', 'ua-commerce-kit' ),
					'nothing'  => __( 'Nothing found', 'ua-commerce-kit' ),
					'error'    => __( 'Search is temporarily unavailable. Please try again.', 'ua-commerce-kit' ),
					/* translators: %d: number of results */
					'results'  => __( '%d results available', 'ua-commerce-kit' ),
					/* translators: %s: region (oblast) name */
					'region'   => __( '%s region', 'ua-commerce-kit' ),
				),
			)
		);
	}

	/**
	 * wc-ajax: city search.
	 */
	public static function ajax_cities() {
		self::guard_search_request();

		$query = isset( $_GET['q'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_GET['q'] ) ), 0, 60 ) : '';
		if ( mb_strlen( $query ) < 2 ) {
			wp_send_json_success( array() );
		}

		$cities = Client::from_settings()->search_cities( $query, 20 );
		self::remember_seen( self::SEEN_CITIES, wp_list_pluck( $cities, 'name', 'ref' ), 200 );

		wp_send_json_success( $cities );
	}

	/**
	 * wc-ajax: warehouses of a city.
	 */
	public static function ajax_warehouses() {
		self::guard_search_request();

		$city  = isset( $_GET['city'] ) ? self::clean_ref( sanitize_text_field( wp_unslash( $_GET['city'] ) ) ) : '';
		$query = isset( $_GET['q'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_GET['q'] ) ), 0, 60 ) : '';

		if ( '' === $city || ! array_key_exists( $city, self::seen( self::SEEN_CITIES ) ) ) {
			wp_send_json_error( array( 'message' => 'unknown city' ), 400 );
		}

		$warehouses = Client::from_settings()->get_warehouses( $city, $query, 50 );
		$seen       = array();
		foreach ( $warehouses as $warehouse ) {
			$seen[ $warehouse['ref'] ] = array( $warehouse['name'], $city );
		}
		self::remember_seen( self::SEEN_WAREHOUSES, $seen, 500 );

		wp_send_json_success( $warehouses );
	}

	/**
	 * Nonce + simple per-visitor rate limit for the public search endpoints.
	 */
	private static function guard_search_request() {
		check_ajax_referer( self::NONCE, 'nonce' );

		if ( WC()->session && ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}

		$visitor = self::visitor_id();
		if ( '' === $visitor ) {
			$visitor = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'anon';
		}
		$key   = 'uack_np_rl_' . md5( $visitor );
		$count = (int) get_transient( $key );
		if ( $count >= self::RATE_LIMIT ) {
			wp_send_json_error( array( 'message' => 'too many requests' ), 429 );
		}
		set_transient( $key, $count + 1, MINUTE_IN_SECONDS );
	}

	/**
	 * Search results shown to this customer.
	 *
	 * Stored in a per-visitor transient, not in the WooCommerce session: the session is saved
	 * as a whole at the end of each request, so the parallel "update_order_review" request
	 * would overwrite results saved by a search request that finished in the meantime.
	 *
	 * @param string $key SEEN_CITIES or SEEN_WAREHOUSES.
	 * @return array
	 */
	private static function seen( $key ) {
		$visitor = self::visitor_id();
		$value   = '' === $visitor ? false : get_transient( $key . '_' . md5( $visitor ) );
		return is_array( $value ) ? $value : array();
	}

	/**
	 * Add search results for this visitor (capped).
	 *
	 * @param string $key   SEEN_CITIES or SEEN_WAREHOUSES.
	 * @param array  $items ref => data.
	 * @param int    $cap   Max entries kept.
	 */
	private static function remember_seen( $key, array $items, $cap ) {
		$visitor = self::visitor_id();
		if ( '' === $visitor || ! $items ) {
			return;
		}
		$all = array_merge( self::seen( $key ), $items );
		set_transient( $key . '_' . md5( $visitor ), array_slice( $all, -$cap, null, true ), 2 * HOUR_IN_SECONDS );
	}

	/**
	 * WooCommerce customer id of the current visitor (guests included).
	 *
	 * @return string
	 */
	private static function visitor_id() {
		return ( function_exists( 'WC' ) && WC()->session ) ? (string) WC()->session->get_customer_id() : '';
	}

	/**
	 * Keep the picker state in the WooCommerce session during order review refreshes.
	 *
	 * @param string $post_data URL-encoded checkout form.
	 */
	public static function remember_choice( $post_data ) {
		if ( ! WC()->session ) {
			return;
		}
		$data = array();
		parse_str( (string) $post_data, $data );

		foreach ( array_keys( self::FIELDS ) as $field ) {
			$raw   = isset( $data[ $field ] ) ? sanitize_text_field( wp_unslash( $data[ $field ] ) ) : '';
			$clean = false !== strpos( $field, '_ref' ) ? self::clean_ref( $raw ) : $raw;
			WC()->session->set( $field, $clean );
		}
	}

	/**
	 * Include the chosen city in each package so cached rates refresh when the city changes
	 * (only matters for live price calculation).
	 *
	 * @param array $packages Shipping packages.
	 * @return array
	 */
	public static function add_city_to_packages( $packages ) {
		$city = ( function_exists( 'WC' ) && WC()->session ) ? (string) WC()->session->get( self::SESSION_CITY ) : '';
		foreach ( $packages as $i => $package ) {
			$packages[ $i ]['uack_np_city'] = $city;
		}
		return $packages;
	}

	/**
	 * Validate the picker when our method is chosen.
	 *
	 * @param array     $data   Posted checkout data.
	 * @param \WP_Error $errors Error collector.
	 */
	public static function validate( $data, $errors ) {
		if ( ! self::is_chosen( $data ) ) {
			// Another method (courier, pickup…): the address fields are optional in the form
			// definition, so require them here when simplification is on.
			if ( Settings::enabled( 'simplify_checkout' ) && self::needs_address( $data ) ) {
				foreach ( array( 'billing_address_1', 'billing_city' ) as $field ) {
					if ( empty( $data[ $field ] ) ) {
						/* translators: %s: field label */
						$errors->add( $field . '_required', sprintf( __( '%s is a required field.', 'ua-commerce-kit' ), self::field_label( $field ) ) );
					}
				}
			}
			return;
		}

		$choice = self::resolved_choice();

		if ( '' === $choice['city_ref'] ) {
			$errors->add( 'uack_np_city', __( 'Please choose a city for Nova Poshta delivery from the list.', 'ua-commerce-kit' ) );
		} elseif ( '' === $choice['warehouse_ref'] ) {
			$errors->add( 'uack_np_warehouse', __( 'Please choose a Nova Poshta warehouse or parcel locker from the list.', 'ua-commerce-kit' ) );
		}
	}

	/**
	 * Store the choice on the order and use it as the shipping address.
	 *
	 * @param \WC_Order $order Order being created.
	 * @param array     $data  Posted checkout data.
	 */
	public static function save_to_order( $order, $data ) {
		if ( ! self::is_chosen( $data ) ) {
			return;
		}

		$choice = self::resolved_choice();
		$order->update_meta_data( '_uack_np_city_ref', $choice['city_ref'] );
		$order->update_meta_data( '_uack_np_city_name', $choice['city_name'] );
		$order->update_meta_data( '_uack_np_warehouse_ref', $choice['warehouse_ref'] );
		$order->update_meta_data( '_uack_np_warehouse_name', $choice['warehouse_name'] );

		$order->set_shipping_country( 'UA' );
		$order->set_shipping_city( $choice['city_name'] );
		$order->set_shipping_address_1( $choice['warehouse_name'] );
		$order->set_shipping_address_2( '' );
		$order->set_shipping_postcode( '' );
		$order->set_shipping_state( '' );
		if ( '' === $order->get_shipping_first_name() ) {
			$order->set_shipping_first_name( $order->get_billing_first_name() );
			$order->set_shipping_last_name( $order->get_billing_last_name() );
		}
		$order->set_shipping_phone( $order->get_billing_phone() );
	}

	/**
	 * Fewer fields: the warehouse replaces street / postcode / region.
	 *
	 * @param array $fields Checkout fields.
	 * @return array
	 */
	public static function simplify_fields( $fields ) {
		if ( ! Settings::enabled( 'simplify_checkout' ) ) {
			return $fields;
		}

		unset( $fields['billing']['billing_company'] );

		// Not removed: a courier method may still need them. They become optional here,
		// are hidden by JS while Nova Poshta is selected and validated in validate() otherwise.
		foreach ( self::ADDRESS_FIELDS as $key ) {
			if ( isset( $fields['billing'][ $key ] ) ) {
				$fields['billing'][ $key ]['required'] = false;
				$fields['billing'][ $key ]['class'][]  = 'uack-address-field';
			}
		}

		// A store that sells only to Ukraine does not need a country selector.
		$countries = WC()->countries ? WC()->countries->get_allowed_countries() : array();
		if ( 1 === count( $countries ) && isset( $fields['billing']['billing_country'] ) ) {
			$fields['billing']['billing_country']['type']    = 'hidden';
			$fields['billing']['billing_country']['default'] = (string) key( $countries );
			$fields['billing']['billing_country']['label']   = '';
		}

		if ( isset( $fields['billing']['billing_phone'] ) ) {
			$fields['billing']['billing_phone']['required'] = true;
			$fields['billing']['billing_phone']['priority'] = 25;
		}
		if ( isset( $fields['billing']['billing_email'] ) ) {
			$fields['billing']['billing_email']['priority'] = 26;
		}

		return $fields;
	}

	/**
	 * Admin order screen: show the warehouse refs (useful for creating a waybill).
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function admin_order_box( $order ) {
		$ref = $order->get_meta( '_uack_np_warehouse_ref' );
		if ( '' === $ref ) {
			return;
		}
		echo '<p class="uack-np-admin"><strong>' . esc_html__( 'Nova Poshta', 'ua-commerce-kit' ) . ':</strong><br>';
		echo esc_html( $order->get_meta( '_uack_np_city_name' ) ) . '<br>';
		echo esc_html( $order->get_meta( '_uack_np_warehouse_name' ) ) . '<br>';
		echo '<small>CityRef: <code>' . esc_html( $order->get_meta( '_uack_np_city_ref' ) ) . '</code><br>WarehouseRef: <code>' . esc_html( $ref ) . '</code></small></p>';
	}

	/**
	 * Was our method chosen for (any) package?
	 *
	 * @param array $data Posted checkout data.
	 * @return bool
	 */
	private static function is_chosen( $data ) {
		$chosen = isset( $data['shipping_method'] ) ? (array) $data['shipping_method'] : array();
		foreach ( $chosen as $method ) {
			if ( ShippingMethod::is_ours( $method ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The customer's choice, resolved on the server.
	 *
	 * Only refs are read from the form. They must be among the search results this customer
	 * actually received (kept per visitor in a short-lived transient), and the warehouse must belong to the
	 * chosen city. Names come from those results, never from hidden inputs.
	 *
	 * Nonce: WooCommerce verifies "woocommerce-process_checkout" in WC_Checkout::process_checkout()
	 * before the validation / create_order hooks run.
	 *
	 * @return array{city_ref:string,city_name:string,warehouse_ref:string,warehouse_name:string}
	 */
	private static function resolved_choice() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified by WooCommerce, see above.
		$city_ref = isset( $_POST['uack_np_city_ref'] ) ? self::clean_ref( sanitize_text_field( wp_unslash( $_POST['uack_np_city_ref'] ) ) ) : '';
		$wh_ref   = isset( $_POST['uack_np_warehouse_ref'] ) ? self::clean_ref( sanitize_text_field( wp_unslash( $_POST['uack_np_warehouse_ref'] ) ) ) : '';
		// phpcs:enable

		$cities     = self::seen( self::SEEN_CITIES );
		$warehouses = self::seen( self::SEEN_WAREHOUSES );
		$choice     = array(
			'city_ref'       => '',
			'city_name'      => '',
			'warehouse_ref'  => '',
			'warehouse_name' => '',
		);

		if ( '' === $city_ref || ! isset( $cities[ $city_ref ] ) ) {
			return $choice;
		}
		$choice['city_ref']  = $city_ref;
		$choice['city_name'] = (string) $cities[ $city_ref ];

		if ( '' !== $wh_ref && isset( $warehouses[ $wh_ref ] ) && $warehouses[ $wh_ref ][1] === $city_ref ) {
			$choice['warehouse_ref']  = $wh_ref;
			$choice['warehouse_name'] = (string) $warehouses[ $wh_ref ][0];
		}
		return $choice;
	}

	/**
	 * Does the chosen method ship to an address (i.e. it is not local pickup)?
	 *
	 * @param array $data Posted checkout data.
	 * @return bool
	 */
	private static function needs_address( $data ) {
		foreach ( (array) ( $data['shipping_method'] ?? array() ) as $method ) {
			if ( 0 !== strpos( (string) $method, 'local_pickup' ) && 0 !== strpos( (string) $method, 'pickup_location' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Checkout field label for error messages.
	 *
	 * @param string $key Field key.
	 * @return string
	 */
	private static function field_label( $key ) {
		$fields = WC()->checkout() ? WC()->checkout()->get_checkout_fields( 'billing' ) : array();
		return isset( $fields[ $key ]['label'] ) ? wp_strip_all_tags( $fields[ $key ]['label'] ) : $key;
	}

	/**
	 * Refs are UUIDs (live) or "demo-…" ids (test mode).
	 *
	 * @param string $ref Raw ref.
	 * @return string
	 */
	private static function clean_ref( $ref ) {
		return preg_match( '/^[a-zA-Z0-9\-]{1,64}$/', (string) $ref ) ? (string) $ref : '';
	}
}
