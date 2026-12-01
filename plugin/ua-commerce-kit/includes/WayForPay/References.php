<?php
/**
 * Order references sent to WayForPay ("orderReference").
 *
 * One reference is reused for every render of the pay page (reload, second tab, Back button),
 * so the signed form and the callback always agree. A new reference is issued only after a
 * failed attempt, because WayForPay does not accept a second payment for a declined reference.
 * Every issued reference stays valid for callbacks: a late "Approved" for an earlier attempt
 * must still mark the order as paid.
 *
 * Pure functions (no WordPress calls) so they can be unit tested.
 *
 * @package UACommerceKit
 */

namespace UACommerceKit\WayForPay;

if ( ! defined( 'ABSPATH' ) && ! defined( 'UACK_TESTS' ) ) {
	exit;
}

/**
 * Reference rules.
 */
final class References {

	/** How many issued references are remembered per order. */
	const KEEP = 20;

	/**
	 * Reference to use for the next payment attempt.
	 *
	 * @param int      $order_id     Order id.
	 * @param string[] $issued       References issued so far (oldest first).
	 * @param bool     $last_failed  The previous attempt was declined / expired.
	 * @param int      $now          Unix time, used to make new references unique.
	 * @return array{0:string,1:string[]} [reference, updated list of issued references]
	 */
	public static function for_attempt( $order_id, array $issued, $last_failed, $now ) {
		$current = end( $issued );
		if ( is_string( $current ) && '' !== $current && ! $last_failed && self::belongs_to( $current, $order_id ) ) {
			return array( $current, $issued );
		}

		$reference = (int) $order_id . '_' . (int) $now;
		if ( in_array( $reference, $issued, true ) ) {
			$reference .= '_' . count( $issued );
		}
		$issued[] = $reference;

		return array( $reference, array_slice( $issued, -self::KEEP ) );
	}

	/**
	 * Was this reference issued for the order?
	 *
	 * @param string   $reference Reference from the callback.
	 * @param int      $order_id  Order id.
	 * @param string[] $issued    Issued references.
	 * @return bool
	 */
	public static function is_issued( $reference, $order_id, array $issued ) {
		return self::belongs_to( $reference, $order_id ) && in_array( $reference, $issued, true );
	}

	/**
	 * Order id encoded in a reference ("42_1700000000" → 42).
	 *
	 * @param string $reference Reference.
	 * @return int
	 */
	public static function order_id( $reference ) {
		return preg_match( '/^(\d+)_\d+(?:_\d+)?$/', (string) $reference, $m ) ? (int) $m[1] : 0;
	}

	/**
	 * Does the reference start with this order id?
	 *
	 * @param string $reference Reference.
	 * @param int    $order_id  Order id.
	 * @return bool
	 */
	private static function belongs_to( $reference, $order_id ) {
		return self::order_id( $reference ) === (int) $order_id && (int) $order_id > 0;
	}
}
