<?php
/**
 * Thin client for the Nova Poshta JSON API v2.0.
 *
 * Every call is a POST to one endpoint with {apiKey, modelName, calledMethod, methodProperties}.
 * Docs: https://developers.novaposhta.ua/
 *
 * @package UACommerceKit
 */

namespace UACommerceKit\NovaPoshta;

use UACommerceKit\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * API client with transient caching and an offline "test mode".
 */
class Client {

	const ENDPOINT     = 'https://api.novaposhta.ua/v2.0/json/';
	const CACHE_PREFIX = 'uack_np_';
	const CACHE_INDEX  = 'uack_np_cache_keys';

	/**
	 * API key.
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * Forced test mode.
	 *
	 * @var bool
	 */
	private $test_mode;

	/**
	 * Last error message (empty when the last call succeeded).
	 *
	 * @var string
	 */
	private $last_error = '';

	/**
	 * Constructor.
	 *
	 * @param string $api_key   Nova Poshta API key.
	 * @param bool   $test_mode Use the local sample directory.
	 */
	public function __construct( $api_key, $test_mode ) {
		$this->api_key   = (string) $api_key;
		$this->test_mode = (bool) $test_mode;
	}

	/**
	 * Build a client from plugin settings.
	 *
	 * @return self
	 */
	public static function from_settings() {
		return new self( Settings::get( 'np_api_key' ), Settings::enabled( 'np_test_mode' ) );
	}

	/**
	 * Test mode is on when explicitly enabled or when there is no key.
	 *
	 * @return bool
	 */
	public function is_test_mode() {
		return $this->test_mode || '' === $this->api_key;
	}

	/**
	 * Last error text.
	 *
	 * @return string
	 */
	public function last_error() {
		return $this->last_error;
	}

	/**
	 * Search cities by the beginning of the name.
	 *
	 * @param string $query Search string (at least 2 characters).
	 * @param int    $limit Max results.
	 * @return array<int,array{ref:string,name:string,area:string}>
	 */
	public function search_cities( $query, $limit = 20 ) {
		$query = trim( (string) $query );
		if ( mb_strlen( $query ) < 2 ) {
			return array();
		}

		if ( $this->is_test_mode() ) {
			return array_slice( Fixtures::find_cities( $query ), 0, $limit );
		}

		$data = $this->request(
			'Address',
			'getCities',
			array(
				'FindByString' => $query,
				'Limit'        => (string) $limit,
				'Page'         => '1',
			),
			DAY_IN_SECONDS
		);

		$cities = array();
		foreach ( $data as $row ) {
			if ( empty( $row['Ref'] ) ) {
				continue;
			}
			$cities[] = array(
				'ref'  => (string) $row['Ref'],
				'name' => (string) ( $row['Description'] ?? '' ),
				'area' => (string) ( $row['AreaDescription'] ?? '' ),
			);
		}
		return $cities;
	}

	/**
	 * Warehouses and parcel lockers of a city.
	 *
	 * @param string $city_ref City Ref.
	 * @param string $query    Optional filter (number or street).
	 * @param int    $limit    Max results.
	 * @return array<int,array{ref:string,name:string,number:string}>
	 */
	public function get_warehouses( $city_ref, $query = '', $limit = 50 ) {
		$city_ref = (string) $city_ref;
		if ( '' === $city_ref ) {
			return array();
		}

		if ( $this->is_test_mode() ) {
			return array_slice( Fixtures::find_warehouses( $city_ref, $query ), 0, $limit );
		}

		$data = $this->request(
			'Address',
			'getWarehouses',
			array(
				'CityRef'      => $city_ref,
				'FindByString' => (string) $query,
				'Limit'        => (string) $limit,
				'Page'         => '1',
				'Language'     => 'UA',
			),
			6 * HOUR_IN_SECONDS
		);

		$warehouses = array();
		foreach ( $data as $row ) {
			if ( empty( $row['Ref'] ) ) {
				continue;
			}
			$warehouses[] = array(
				'ref'    => (string) $row['Ref'],
				'name'   => (string) ( $row['Description'] ?? '' ),
				'number' => (string) ( $row['Number'] ?? '' ),
			);
		}
		return $warehouses;
	}

	/**
	 * Delivery price warehouse → warehouse (InternetDocument::getDocumentPrice).
	 *
	 * @param string $sender_ref    Sender city Ref.
	 * @param string $recipient_ref Recipient city Ref.
	 * @param float  $weight_kg     Parcel weight, kg.
	 * @param float  $declared_cost Declared value, UAH.
	 * @return float|null Null when the price cannot be calculated.
	 */
	public function get_delivery_price( $sender_ref, $recipient_ref, $weight_kg, $declared_cost ) {
		if ( $this->is_test_mode() || '' === $sender_ref || '' === $recipient_ref ) {
			return null;
		}

		$data = $this->request(
			'InternetDocument',
			'getDocumentPrice',
			array(
				'CitySender'    => (string) $sender_ref,
				'CityRecipient' => (string) $recipient_ref,
				'Weight'        => (string) max( 0.1, round( (float) $weight_kg, 2 ) ),
				'ServiceType'   => 'WarehouseWarehouse',
				'Cost'          => (string) max( 1, (int) ceil( (float) $declared_cost ) ),
				'CargoType'     => 'Parcel',
				'SeatsAmount'   => '1',
			),
			HOUR_IN_SECONDS
		);

		return isset( $data[0]['Cost'] ) ? (float) $data[0]['Cost'] : null;
	}

	/**
	 * Perform (or read from cache) one API call.
	 *
	 * @param string $model      modelName.
	 * @param string $method     calledMethod.
	 * @param array  $properties methodProperties.
	 * @param int    $ttl        Cache lifetime in seconds.
	 * @return array The "data" array of a successful response, empty array on failure.
	 */
	private function request( $model, $method, array $properties, $ttl ) {
		$this->last_error = '';

		$cache_key = self::CACHE_PREFIX . md5( $model . $method . wp_json_encode( $properties ) );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$response = wp_remote_post(
			self::ENDPOINT,
			array(
				'timeout' => 8,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'apiKey'           => $this->api_key,
						'modelName'        => $model,
						'calledMethod'     => $method,
						'methodProperties' => (object) $properties,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $this->fail( $response->get_error_message(), $method );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code || ! is_array( $body ) ) {
			return $this->fail( 'HTTP ' . $code, $method );
		}

		if ( empty( $body['success'] ) ) {
			$errors = isset( $body['errors'] ) ? implode( '; ', array_map( 'strval', (array) $body['errors'] ) ) : 'unknown error';
			return $this->fail( $errors, $method );
		}

		$data = isset( $body['data'] ) && is_array( $body['data'] ) ? $body['data'] : array();

		set_transient( $cache_key, $data, $ttl );
		self::remember_cache_key( $cache_key );

		return $data;
	}

	/**
	 * Record an error and log it.
	 *
	 * @param string $message Error text.
	 * @param string $method  API method for context.
	 * @return array Always an empty array.
	 */
	private function fail( $message, $method ) {
		$this->last_error = (string) $message;
		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->warning( $method . ': ' . $message, array( 'source' => 'uack-novaposhta' ) );
		}
		return array();
	}

	/**
	 * Keep a list of cache keys so they can be removed on deactivation / uninstall.
	 *
	 * @param string $key Transient name.
	 */
	private static function remember_cache_key( $key ) {
		$keys = get_option( self::CACHE_INDEX, array() );
		$keys = is_array( $keys ) ? $keys : array();
		if ( ! in_array( $key, $keys, true ) ) {
			$keys[] = $key;
			// Cap the index; old transients expire on their own anyway.
			update_option( self::CACHE_INDEX, array_slice( $keys, -500 ), false );
		}
	}

	/**
	 * Delete all cached API responses.
	 */
	public static function flush_cache() {
		$keys = get_option( self::CACHE_INDEX, array() );
		foreach ( is_array( $keys ) ? $keys : array() as $key ) {
			delete_transient( $key );
		}
		delete_option( self::CACHE_INDEX );
	}
}
