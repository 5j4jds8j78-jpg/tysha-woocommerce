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

$uack_cache_keys = get_option( 'uack_np_cache_keys', array() );
if ( is_array( $uack_cache_keys ) ) {
	foreach ( $uack_cache_keys as $uack_key ) {
		delete_transient( $uack_key );
	}
}

delete_option( 'uack_np_cache_keys' );
delete_option( 'uack_settings' );
delete_option( 'uack_version' );
delete_option( 'woocommerce_uack_wayforpay_settings' );

if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( 'uack_keycrm_export_order', array(), 'uack' );
}
