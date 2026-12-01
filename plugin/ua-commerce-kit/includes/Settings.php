<?php
/**
 * Plugin settings page (WooCommerce → UA Commerce Kit), built on the WordPress Settings API.
 *
 * WayForPay credentials live in the standard WooCommerce payment gateway settings;
 * this page holds Nova Poshta and KeyCRM options shared by several components.
 *
 * @package UACommerceKit
 */

namespace UACommerceKit;

use UACommerceKit\NovaPoshta\Client as NovaPoshtaClient;

defined( 'ABSPATH' ) || exit;

/**
 * Settings storage and admin screen.
 */
final class Settings {

	const OPTION = 'uack_settings';
	const PAGE   = 'uack-settings';
	const GROUP  = 'uack_settings_group';

	/**
	 * Default values.
	 *
	 * @return array<string,string>
	 */
	public static function defaults() {
		return array(
			'np_api_key'          => '',
			'np_test_mode'        => 'yes',
			'np_sender_city_ref'  => '',
			'simplify_checkout'   => 'yes',
			'crm_enabled'         => 'no',
			'crm_api_key'         => '',
			'crm_source_id'       => '',
			'crm_dry_run'         => 'yes',
		);
	}

	/**
	 * Read one setting.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	public static function get( $key ) {
		$values = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		return isset( $values[ $key ] ) ? (string) $values[ $key ] : '';
	}

	/**
	 * Convenience: is a yes/no setting enabled?
	 *
	 * @param string $key Setting key.
	 * @return bool
	 */
	public static function enabled( $key ) {
		return 'yes' === self::get( $key );
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		// options.php requires manage_options by default; Shop Managers must be able to save too.
		add_filter( 'option_page_capability_' . self::GROUP, array( __CLASS__, 'capability' ) );
		// Changed key or test mode → cached API answers are no longer valid.
		add_action( 'update_option_' . self::OPTION, array( NovaPoshtaClient::class, 'flush_cache' ) );
		add_action( 'admin_post_uack_np_test', array( __CLASS__, 'handle_connection_test' ) );
	}

	/**
	 * Capability needed to save the settings.
	 *
	 * @return string
	 */
	public static function capability() {
		return 'manage_woocommerce';
	}

	/**
	 * Submenu under WooCommerce.
	 */
	public static function add_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'UA Commerce Kit', 'ua-commerce-kit' ),
			__( 'UA Commerce Kit', 'ua-commerce-kit' ),
			'manage_woocommerce',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register the option, sections and fields.
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);

		add_settings_section(
			'uack_np',
			__( 'Nova Poshta', 'ua-commerce-kit' ),
			static function () {
				echo '<p>' . esc_html__( 'API key from the Nova Poshta business account (Settings → Security). Without a key the checkout uses a small built-in sample directory.', 'ua-commerce-kit' ) . '</p>';
			},
			self::PAGE
		);
		self::field( 'np_api_key', __( 'API key', 'ua-commerce-kit' ), 'password', 'uack_np' );
		self::field( 'np_test_mode', __( 'Test mode', 'ua-commerce-kit' ), 'checkbox', 'uack_np', __( 'Use the built-in sample directory instead of live API calls.', 'ua-commerce-kit' ) );
		self::field( 'np_sender_city_ref', __( 'Sender city Ref', 'ua-commerce-kit' ), 'text', 'uack_np', __( 'Needed only for live delivery price calculation (getDocumentPrice).', 'ua-commerce-kit' ) );
		self::field( 'simplify_checkout', __( 'Simplify checkout', 'ua-commerce-kit' ), 'checkbox', 'uack_np', __( 'Hide street address, postcode and region fields: the Nova Poshta warehouse replaces them.', 'ua-commerce-kit' ) );

		add_settings_section(
			'uack_crm',
			__( 'KeyCRM', 'ua-commerce-kit' ),
			static function () {
				echo '<p>' . esc_html__( 'Paid orders are queued with Action Scheduler and sent to KeyCRM in the background, so checkout never waits for the CRM.', 'ua-commerce-kit' ) . '</p>';
			},
			self::PAGE
		);
		self::field( 'crm_enabled', __( 'Send orders', 'ua-commerce-kit' ), 'checkbox', 'uack_crm', __( 'Queue an export when an order becomes "Processing".', 'ua-commerce-kit' ) );
		self::field( 'crm_api_key', __( 'API key', 'ua-commerce-kit' ), 'password', 'uack_crm' );
		self::field( 'crm_source_id', __( 'Source ID', 'ua-commerce-kit' ), 'text', 'uack_crm', __( 'ID of the order source in KeyCRM (Settings → Sources).', 'ua-commerce-kit' ) );
		self::field( 'crm_dry_run', __( 'Dry run', 'ua-commerce-kit' ), 'checkbox', 'uack_crm', __( 'Do not call the API: write the request body to WooCommerce → Status → Logs instead.', 'ua-commerce-kit' ) );
	}

	/**
	 * Helper to register a single field.
	 *
	 * @param string $key     Setting key.
	 * @param string $label   Field label.
	 * @param string $type    text|password|checkbox.
	 * @param string $section Section id.
	 * @param string $help    Optional description.
	 */
	private static function field( $key, $label, $type, $section, $help = '' ) {
		add_settings_field(
			'uack_' . $key,
			$label,
			array( __CLASS__, 'render_field' ),
			self::PAGE,
			$section,
			array(
				'key'       => $key,
				'type'      => $type,
				'help'      => $help,
				'label_for' => 'uack_' . $key,
			)
		);
	}

	/**
	 * Render one field.
	 *
	 * @param array $args Field arguments.
	 */
	public static function render_field( $args ) {
		$key   = $args['key'];
		$value = self::get( $key );
		$name  = self::OPTION . '[' . $key . ']';

		if ( 'checkbox' === $args['type'] ) {
			printf(
				'<label><input type="checkbox" id="%1$s" name="%2$s" value="yes" %3$s> %4$s</label>',
				esc_attr( $args['label_for'] ),
				esc_attr( $name ),
				checked( 'yes', $value, false ),
				esc_html( $args['help'] )
			);
			return;
		}

		$is_secret = 'password' === $args['type'];
		printf(
			'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" placeholder="%5$s" class="regular-text" autocomplete="off">',
			esc_attr( $args['type'] ),
			esc_attr( $args['label_for'] ),
			esc_attr( $name ),
			esc_attr( $is_secret ? '' : $value ),
			esc_attr( $is_secret && '' !== $value ? __( 'Saved. Leave empty to keep it.', 'ua-commerce-kit' ) : '' )
		);
		if ( '' !== $args['help'] ) {
			echo '<p class="description">' . esc_html( $args['help'] ) . '</p>';
		}
	}

	/**
	 * Sanitize the whole option array.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string,string>
	 */
	public static function sanitize( $input ) {
		$input  = is_array( $input ) ? $input : array();
		$output = array();

		foreach ( self::defaults() as $key => $default ) {
			if ( in_array( $key, array( 'np_test_mode', 'simplify_checkout', 'crm_enabled', 'crm_dry_run' ), true ) ) {
				$output[ $key ] = ( isset( $input[ $key ] ) && 'yes' === $input[ $key ] ) ? 'yes' : 'no';
				continue;
			}
			// options.php has already unslashed $_POST, so no wp_unslash() here.
			$output[ $key ] = isset( $input[ $key ] ) ? sanitize_text_field( (string) $input[ $key ] ) : $default;
		}

		// Secrets are not printed back into the form: an empty field means "keep the saved value".
		foreach ( array( 'np_api_key', 'crm_api_key' ) as $secret ) {
			if ( '' === $output[ $secret ] ) {
				$output[ $secret ] = self::get( $secret );
			}
		}

		$output['crm_source_id']      = '' === $output['crm_source_id'] ? '' : (string) absint( $output['crm_source_id'] );
		$output['np_sender_city_ref'] = preg_replace( '/[^a-zA-Z0-9\-]/', '', $output['np_sender_city_ref'] );

		return $output;
	}

	/**
	 * Settings screen.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$np = NovaPoshtaClient::from_settings();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'UA Commerce Kit', 'ua-commerce-kit' ); ?></h1>
			<p>
				<?php esc_html_e( 'Demo integration. WayForPay is configured in WooCommerce → Settings → Payments.', 'ua-commerce-kit' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=uack_wayforpay' ) ); ?>"><?php esc_html_e( 'Open WayForPay settings', 'ua-commerce-kit' ); ?></a>
			</p>
			<?php self::render_test_result(); ?>
			<p>
				<strong><?php esc_html_e( 'Nova Poshta mode:', 'ua-commerce-kit' ); ?></strong>
				<?php echo $np->is_test_mode() ? esc_html__( 'test (sample directory)', 'ua-commerce-kit' ) : esc_html__( 'live API', 'ua-commerce-kit' ); ?>
			</p>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::GROUP );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>
			<hr>
			<h2><?php esc_html_e( 'Check Nova Poshta connection', 'ua-commerce-kit' ); ?></h2>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="uack_np_test">
				<?php wp_nonce_field( 'uack_np_test' ); ?>
				<?php submit_button( __( 'Search "Київ" via API', 'ua-commerce-kit' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * admin-post handler for the connection test button.
	 */
	public static function handle_connection_test() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'ua-commerce-kit' ), 403 );
		}
		check_admin_referer( 'uack_np_test' );

		$client = NovaPoshtaClient::from_settings();
		$cities = $client->search_cities( 'Київ', 3 );

		if ( $client->is_test_mode() ) {
			$message = __( 'Test mode is on: results come from the sample directory.', 'ua-commerce-kit' );
		} elseif ( $client->last_error() ) {
			$message = sprintf(
				/* translators: %s: error text returned by the API */
				__( 'API error: %s', 'ua-commerce-kit' ),
				$client->last_error()
			);
		} else {
			$message = sprintf(
				/* translators: %d: number of cities found */
				_n( 'Connected. Found %d city.', 'Connected. Found %d cities.', count( $cities ), 'ua-commerce-kit' ),
				count( $cities )
			);
		}

		set_transient( 'uack_np_test_result_' . get_current_user_id(), $message, MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * Show the last connection test result once.
	 */
	private static function render_test_result() {
		$key     = 'uack_np_test_result_' . get_current_user_id();
		$message = get_transient( $key );
		if ( false === $message ) {
			return;
		}
		delete_transient( $key );
		echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
	}
}
