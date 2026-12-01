<?php
/**
 * Plugin Name:          UA Commerce Kit (demo)
 * Plugin URI:           https://github.com/5j4jds8j78-jpg/tysha-woocommerce
 * Description:          Demo integration for WooCommerce: Nova Poshta warehouse delivery with city/warehouse search, WayForPay payments (sandbox) and optional KeyCRM order sync.
 * Version:              0.2.0
 * Requires at least:    6.5
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.5
 * WC tested up to:      11.3
 * Author:               Eduard Tsapenko
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          ua-commerce-kit
 * Domain Path:          /languages
 *
 * @package UACommerceKit
 */

namespace UACommerceKit;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.2.0';
const PLUGIN_FILE = __FILE__;

define( 'UACK_DIR', plugin_dir_path( __FILE__ ) );
define( 'UACK_URL', plugin_dir_url( __FILE__ ) );

/*
 * Minimal PSR-4 style autoloader: UACommerceKit\NovaPoshta\Client -> includes/NovaPoshta/Client.php.
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = __NAMESPACE__ . '\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = UACK_DIR . 'includes/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

register_activation_hook( __FILE__, array( Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Plugin::class, 'deactivate' ) );

/*
 * HPOS: all order data goes through WC_Order getters/setters, so the plugin is compatible.
 * The Nova Poshta picker hooks into the classic (shortcode) checkout, so block checkout is declared incompatible
 * and WooCommerce shows a clear notice instead of a silently missing field.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, false );
		}
	}
);

add_action( 'plugins_loaded', array( Plugin::class, 'boot' ), 20 );
