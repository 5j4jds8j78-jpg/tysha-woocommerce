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
		add_action( 'admin_notices', array( __CLASS__, 'test_mode_notice' ) );
	}

	/**
	 * Persistent warning while WayForPay is enabled in test mode: the test secret is public,
	 * so anyone could "pay" an order with a self-signed callback.
	 */
	public static function test_mode_notice() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$settings = (array) get_option( 'woocommerce_' . Gateway::ID . '_settings', array() );
		if ( 'yes' !== ( $settings['enabled'] ?? 'no' ) || 'no' === ( $settings['testmode'] ?? 'yes' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
			esc_html__( 'WayForPay is in test mode.', 'ua-commerce-kit' ),
			esc_html__( 'Payments are not real and the test secret key is public. Switch to live credentials before accepting orders.', 'ua-commerce-kit' ),
			esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=' . Gateway::ID ) ),
			esc_html__( 'Open settings', 'ua-commerce-kit' )
		);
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
