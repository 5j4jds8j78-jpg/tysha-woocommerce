<?php
/**
 * Offline sample directory used in test mode (no API key).
 *
 * The data is intentionally fake and marked "(демо)" so it can never be mistaken
 * for real Nova Poshta warehouses. The shape matches what Client returns in live mode.
 *
 * @package UACommerceKit
 */

namespace UACommerceKit\NovaPoshta;

defined( 'ABSPATH' ) || exit;

/**
 * Sample cities and warehouses.
 */
final class Fixtures {

	/**
	 * Cities: ref => [name, area].
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	private static function cities() {
		return array(
			'demo-kyiv'     => array( 'Київ', 'Київська' ),
			'demo-lviv'     => array( 'Львів', 'Львівська' ),
			'demo-odesa'    => array( 'Одеса', 'Одеська' ),
			'demo-kharkiv'  => array( 'Харків', 'Харківська' ),
			'demo-dnipro'   => array( 'Дніпро', 'Дніпропетровська' ),
			'demo-vinnytsia' => array( 'Вінниця', 'Вінницька' ),
			'demo-poltava'  => array( 'Полтава', 'Полтавська' ),
			'demo-chernihiv' => array( 'Чернігів', 'Чернігівська' ),
			'demo-uzhhorod' => array( 'Ужгород', 'Закарпатська' ),
			'demo-irpin'    => array( 'Ірпінь', 'Київська' ),
		);
	}

	/**
	 * Search cities by substring (case-insensitive, Ukrainian-aware).
	 *
	 * @param string $query Search string.
	 * @return array<int,array{ref:string,name:string,area:string}>
	 */
	public static function find_cities( $query ) {
		$needle = mb_strtolower( trim( $query ) );
		$found  = array();
		foreach ( self::cities() as $ref => $city ) {
			if ( false !== mb_strpos( mb_strtolower( $city[0] ), $needle ) ) {
				$found[] = array(
					'ref'  => $ref,
					'name' => $city[0],
					'area' => $city[1],
				);
			}
		}
		return $found;
	}

	/**
	 * Generated warehouses for a sample city.
	 *
	 * @param string $city_ref City ref.
	 * @param string $query    Optional filter.
	 * @return array<int,array{ref:string,name:string,number:string}>
	 */
	public static function find_warehouses( $city_ref, $query = '' ) {
		if ( ! array_key_exists( $city_ref, self::cities() ) ) {
			return array();
		}

		$streets = array( 'вул. Прикладна', 'просп. Тестовий', 'вул. Зразкова', 'вул. Демонстраційна', 'пл. Пробна' );
		$list    = array();

		for ( $i = 1; $i <= 12; $i++ ) {
			$is_locker = 0 === $i % 4;
			$street    = $streets[ $i % count( $streets ) ];
			$name      = $is_locker
				/* translators: 1: locker number, 2: street, 3: building number */
				? sprintf( __( 'Parcel locker №%1$d: %2$s, %3$d (demo)', 'ua-commerce-kit' ), 1000 + $i, $street, $i * 3 )
				/* translators: 1: warehouse number, 2: street, 3: building number */
				: sprintf( __( 'Warehouse №%1$d: %2$s, %3$d (demo)', 'ua-commerce-kit' ), $i, $street, $i * 3 );

			$list[] = array(
				'ref'    => $city_ref . '-wh-' . $i,
				'name'   => $name,
				'number' => (string) ( $is_locker ? 1000 + $i : $i ),
			);
		}

		$query = mb_strtolower( trim( (string) $query ) );
		if ( '' === $query ) {
			return $list;
		}

		return array_values(
			array_filter(
				$list,
				static function ( $warehouse ) use ( $query ) {
					return false !== mb_strpos( mb_strtolower( $warehouse['name'] ), $query );
				}
			)
		);
	}
}
