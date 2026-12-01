<?php
/**
 * Tiny dependency-free test runner for the pure parts of the plugin.
 *
 * Run: php tests/run.php
 * (In this project it runs through WordPress Playground CLI: `npx @wp-playground/cli php tests/run.php`.)
 *
 * @package UACommerceKit
 */

define( 'UACK_TESTS', true );
require __DIR__ . '/../includes/WayForPay/Signature.php';

use UACommerceKit\WayForPay\Signature;

$failures = 0;
$passed   = 0;

/**
 * Assert helper.
 *
 * @param bool   $condition Condition.
 * @param string $name      Test name.
 */
function uack_assert( $condition, $name ) {
	global $failures, $passed;
	if ( $condition ) {
		++$passed;
		echo "  ok   {$name}\n";
	} else {
		++$failures;
		echo "  FAIL {$name}\n";
	}
}

echo "WayForPay signatures\n";

// 1. Purchase signature = HMAC-MD5 over the documented field order.
$key    = 'test-secret';
$fields = array(
	'merchantAccount'    => 'test_merch_n1',
	'merchantDomainName' => 'shop.example',
	'orderReference'     => '42_1700000000',
	'orderDate'          => '1700000000',
	'amount'             => '1240.00',
	'currency'           => 'UAH',
	'productName'        => array( 'Сенча', 'Піала' ),
	'productCount'       => array( '2', '1' ),
	'productPrice'       => array( '420.00', '400.00' ),
);
$expected = hash_hmac( 'md5', 'test_merch_n1;shop.example;42_1700000000;1700000000;1240.00;UAH;Сенча;Піала;2;1;420.00;400.00', $key );
uack_assert( Signature::for_purchase( $fields, $key ) === $expected, 'purchase: names, then counts, then prices' );

// 2. Callback signature and verification.
$callback = array(
	'merchantAccount'   => 'test_merch_n1',
	'orderReference'    => '42_1700000000',
	'amount'            => '1240.00',
	'currency'          => 'UAH',
	'authCode'          => '541963',
	'cardPan'           => '41****8217',
	'transactionStatus' => 'Approved',
	'reasonCode'        => '1100',
);
$callback['merchantSignature'] = Signature::for_callback( $callback, $key );
uack_assert( Signature::equals( Signature::for_callback( $callback, $key ), $callback['merchantSignature'] ), 'callback: valid signature accepted' );

$tampered           = $callback;
$tampered['amount'] = '1.00';
uack_assert( ! Signature::equals( Signature::for_callback( $tampered, $key ), $callback['merchantSignature'] ), 'callback: changed amount rejected' );
uack_assert( ! Signature::equals( Signature::for_callback( $callback, 'other-key' ), $callback['merchantSignature'] ), 'callback: wrong key rejected' );
uack_assert( ! Signature::equals( 'abc', '' ), 'callback: empty signature rejected' );

// 3. Response signature.
uack_assert(
	Signature::for_response( '42_1700000000', 'accept', 1700000100, $key ) === hash_hmac( 'md5', '42_1700000000;accept;1700000100', $key ),
	'response: orderReference;status;time'
);

echo "\n{$passed} passed, {$failures} failed\n";
exit( $failures > 0 ? 1 : 0 );
