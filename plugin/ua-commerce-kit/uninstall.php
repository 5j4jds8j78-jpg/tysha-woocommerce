<?php
/**
 * Uninstall: remove plugin options, gateway settings and cached API responses.
 *
 * Order meta (_uack_np_*, _uack_wfp_*, _uack_keycrm_id) is intentionally kept:
 * it is part of the store's order history.
 *
 * @package UACommerceKit
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Clean one site.
 */
function uack_uninstall_site() {
	global $wpdb;

	// Cached Nova Poshta answers, rate-limit counters and the outage flag share the uack_np_ prefix.
	$like  = $wpdb->esc_like( '_transient_uack_np_' ) . '%';
	$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $names as $name ) {
		delete_transient( substr( $name, strlen( '_transient_' ) ) );
	}

	foreach ( array( 'uack_settings', 'uack_version', 'uack_np_cache_keys', 'woocommerce_uack_wayforpay_settings' ) as $option ) {
		delete_option( $option );
	}

	if ( function_exists( 'as_unschedule_all_actions' ) ) {
		as_unschedule_all_actions( 'uack_keycrm_export_order', array(), 'uack' );
	}
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $uack_site_id ) {
		switch_to_blog( $uack_site_id );
		uack_uninstall_site();
		restore_current_blog();
	}
} else {
	uack_uninstall_site();
}
