<?php
/**
 * Dunne client voor de Google Places API (Text Search + Place Details).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class YLA_Places_Client {

	/**
	 * Google API-sleutel.
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * @param string $api_key Google Places API key.
	 */
	public function __construct( $api_key ) {
		$this->api_key = (string) $api_key;
	}

	/**
	 * Basis-URL voor de Places API (filterbaar voor tests/alternatieven).
	 *
	 * @return string
	 */
	private function base_url() {
		return apply_filters( 'yla_places_base_url', 'https://maps.googleapis.com/maps/api/place' );
	}

	/**
	 * Voert een Text Search uit, bv. "accountants in Utrecht".
	 *
	 * @param string $query Zoekopdracht.
	 * @param int    $max   Maximaal aantal resultaten.
	 * @return array|WP_Error Lijst met basis-resultaten of een fout.
	 */
	public function text_search( $query, $max = 20 ) {
		if ( '' === trim( (string) $query ) ) {
			return array();
		}

		$url = add_query_arg(
			array(
				'query'    => $query,
				'language' => 'nl',
				'region'   => 'nl',
				'key'      => $this->api_key,
			),
			$this->base_url() . '/textsearch/json'
		);

		$response = wp_remote_get( $url, array( 'timeout' => 20 ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) ) {
			return new WP_Error( 'yla_invalid_response', __( 'Ongeldig antwoord van Google Places.', 'youi-lead-agent' ) );
		}

		$status = isset( $body['status'] ) ? $body['status'] : 'UNKNOWN';
		if ( 'ZERO_RESULTS' === $status ) {
			return array();
		}
		if ( 'OK' !== $status ) {
			$message = isset( $body['error_message'] ) ? $body['error_message'] : $status;
			return new WP_Error( 'yla_api_error', sprintf( 'Google Places: %s', $message ) );
		}

		$results = isset( $body['results'] ) && is_array( $body['results'] ) ? $body['results'] : array();
		return array_slice( $results, 0, max( 1, (int) $max ) );
	}

	/**
	 * Haalt detailgegevens (website, telefoon) op voor één plaats.
	 *
	 * @param string $place_id Google place identifier.
	 * @return array|WP_Error
	 */
	public function place_details( $place_id ) {
		$url = add_query_arg(
			array(
				'place_id' => $place_id,
				'language' => 'nl',
				'fields'   => 'name,formatted_address,formatted_phone_number,international_phone_number,website,url,types',
				'key'      => $this->api_key,
			),
			$this->base_url() . '/details/json'
		);

		$response = wp_remote_get( $url, array( 'timeout' => 20 ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) || ! isset( $body['result'] ) ) {
			return array();
		}

		return $body['result'];
	}
}
