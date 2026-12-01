<?php
/**
 * Plugin bootstrap: wires every component to WordPress / WooCommerce hooks.
 *
 * @package UACommerceKit
 */

namespace UACommerceKit;

use UACommerceKit\KeyCRM\OrderSync;
use UACommerceKit\NovaPoshta\Checkout;
use UACommerceKit\NovaPoshta\ShippingMethod;
use UACommerceKit\WayForPay\CallbackHandler;
use UACommerceKit\WayForPay\Gateway;

defined( 'ABSPATH' ) || exit;

/**
 * Entry point.
 */
final class Plugin {

	/**
	 * Option that stores the installed version (used for future upgrades).
	 */
	const VERSION_OPTION = 'uack_version';

	/**
	 * Called on plugins_loaded.
	 */
	public static function boot() {
		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'missing_woocommerce_notice' ) );
			return;
		}

		Settings::init();
		Checkout::init();
		CallbackHandler::init();
		OrderSync::init();

		add_filter( 'woocommerce_shipping_methods', array( __CLASS__, 'register_shipping_method' ) );
		add_filter( 'woocommerce_payment_gateways', array( __CLASS__, 'register_gateway' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PLUGIN_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Translations from /languages (.l10n.php is preferred by WordPress 6.5+, .mo is the fallback).
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'ua-commerce-kit', false, dirname( plugin_basename( PLUGIN_FILE ) ) . '/languages' );
	}

	/**
	 * Activation: store defaults without overwriting existing settings.
	 */
	public static function activate() {
		add_option( Settings::OPTION, Settings::defaults() );
		update_option( self::VERSION_OPTION, VERSION );
	}

	/**
	 * Deactivation: stop background jobs and drop API caches. Settings are kept until uninstall.
	 */
	public static function deactivate() {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( OrderSync::ACTION, array(), OrderSync::GROUP );
		}
		NovaPoshta\Client::flush_cache();
	}

	/**
	 * Register the Nova Poshta shipping method.
	 *
	 * @param array $methods Shipping method classes keyed by id.
	 * @return array
	 */
	public static function register_shipping_method( $methods ) {
		$methods[ ShippingMethod::ID ] = ShippingMethod::class;
		return $methods;
	}

	/**
	 * Register the WayForPay gateway.
	 *
	 * @param array $gateways Gateway class names.
	 * @return array
	 */
	public static function register_gateway( $gateways ) {
		$gateways[] = Gateway::class;
		return $gateways;
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'admin.php?page=' . Settings::PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'ua-commerce-kit' ) . '</a>' );
		return $links;
	}

	/**
	 * Admin notice when WooCommerce is not active.
	 */
	public static function missing_woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>' . esc_html__( 'UA Commerce Kit requires WooCommerce to be installed and active.', 'ua-commerce-kit' ) . '</p></div>';
	}
}
