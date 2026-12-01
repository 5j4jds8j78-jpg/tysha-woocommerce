<?php
/**
 * WayForPay HMAC-MD5 signatures (pure functions, no WordPress dependencies → easy to unit test).
 *
 * Docs: https://wiki.wayforpay.com/en/view/852102 (Purchase), section "merchantSignature".
 *
 * @package UACommerceKit
 */

namespace UACommerceKit\WayForPay;

// Loadable by the standalone test runner (tests/run.php) as well as by WordPress.
if ( ! defined( 'ABSPATH' ) && ! defined( 'UACK_TESTS' ) ) {
	exit;
}

/**
 * Signature helpers.
 */
final class Signature {

	/**
	 * HMAC-MD5 of values joined with ";" (UTF-8).
	 *
	 * @param array  $parts Values in the order defined by the docs.
	 * @param string $key   Merchant SecretKey.
	 * @return string Hex digest.
	 */
	public static function hmac( array $parts, $key ) {
		return hash_hmac( 'md5', implode( ';', array_map( 'strval', $parts ) ), (string) $key );
	}

	/**
	 * Purchase request signature:
	 * merchantAccount;merchantDomainName;orderReference;orderDate;amount;currency;
	 * productName[0..n];productCount[0..n];productPrice[0..n]
	 *
	 * @param array  $fields Request fields (productName/productCount/productPrice are arrays).
	 * @param string $key    SecretKey.
	 * @return string
	 */
	public static function for_purchase( array $fields, $key ) {
		$parts = array(
			$fields['merchantAccount'],
			$fields['merchantDomainName'],
			$fields['orderReference'],
			$fields['orderDate'],
			$fields['amount'],
			$fields['currency'],
		);
		$parts = array_merge(
			$parts,
			array_values( (array) $fields['productName'] ),
			array_values( (array) $fields['productCount'] ),
			array_values( (array) $fields['productPrice'] )
		);
		return self::hmac( $parts, $key );
	}

	/**
	 * serviceUrl callback signature:
	 * merchantAccount;orderReference;amount;currency;authCode;cardPan;transactionStatus;reasonCode
	 *
	 * @param array  $data Callback payload.
	 * @param string $key  SecretKey.
	 * @return string
	 */
	public static function for_callback( array $data, $key ) {
		$parts = array();
		foreach ( array( 'merchantAccount', 'orderReference', 'amount', 'currency', 'authCode', 'cardPan', 'transactionStatus', 'reasonCode' ) as $field ) {
			$parts[] = isset( $data[ $field ] ) ? $data[ $field ] : '';
		}
		return self::hmac( $parts, $key );
	}

	/**
	 * Signature of the merchant's answer to the callback: orderReference;status;time
	 *
	 * @param string $order_reference Order reference.
	 * @param string $status          "accept".
	 * @param int    $time            Unix time.
	 * @param string $key             SecretKey.
	 * @return string
	 */
	public static function for_response( $order_reference, $status, $time, $key ) {
		return self::hmac( array( $order_reference, $status, $time ), $key );
	}

	/**
	 * Constant-time comparison.
	 *
	 * @param string $expected Expected signature.
	 * @param string $given    Received signature.
	 * @return bool
	 */
	public static function equals( $expected, $given ) {
		return is_string( $given ) && '' !== $given && hash_equals( (string) $expected, $given );
	}
}
