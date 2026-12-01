<?php
/**
 * Dev check: print recent orders with status, Nova Poshta meta and order notes.
 * Run inside the Playground site: php tools/verify_orders.php
 */
require '/wordpress/wp-load.php';

foreach ( wc_get_orders( array( 'limit' => 5, 'orderby' => 'id', 'order' => 'DESC' ) ) as $order ) {
	printf( "#%d %s %s %s | NP: %s / %s | wfp=%s | keycrm=%s\n", $order->get_id(), $order->get_status(), $order->get_total(), $order->get_payment_method(), $order->get_meta( '_uack_np_city_name' ), $order->get_meta( '_uack_np_warehouse_name' ), $order->get_meta( '_uack_wfp_status' ), $order->get_meta( '_uack_keycrm_id' ) );
	foreach ( wc_get_order_notes( array( 'order_id' => $order->get_id() ) ) as $note ) {
		echo '    - ' . wp_strip_all_tags( $note->content ) . "\n";
	}
}
// Run pending Action Scheduler jobs (KeyCRM export) so their notes show up.
if ( class_exists( 'ActionScheduler_QueueRunner' ) ) {
	$n = ActionScheduler_QueueRunner::instance()->run( 'verify' );
	echo "Action Scheduler ran {$n} action(s)\n";
}
$logs = glob( WP_CONTENT_DIR . '/uploads/wc-logs/uack-keycrm*.log' );
echo $logs ? "KeyCRM log:\n" . substr( file_get_contents( end( $logs ) ), 0, 1500 ) . "\n" : "no KeyCRM log yet\n";
