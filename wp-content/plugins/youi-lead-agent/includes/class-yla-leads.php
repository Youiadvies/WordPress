<?php
/**
 * Opslag en ophalen van leads.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class YLA_Leads {

	/**
	 * Volledige tabelnaam inclusief prefix.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'youi_leads';
	}

	/**
	 * Maakt of werkt de databasetabel bij.
	 */
	public static function create_table() {
		global $wpdb;
		$table           = self::table();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			place_id varchar(255) NOT NULL,
			name varchar(255) NOT NULL DEFAULT '',
			address varchar(500) NOT NULL DEFAULT '',
			phone varchar(64) NOT NULL DEFAULT '',
			website varchar(500) NOT NULL DEFAULT '',
			types varchar(500) NOT NULL DEFAULT '',
			search_term varchar(255) NOT NULL DEFAULT '',
			location varchar(255) NOT NULL DEFAULT '',
			status varchar(32) NOT NULL DEFAULT 'new',
			draft_subject varchar(255) NOT NULL DEFAULT '',
			draft_body text NOT NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY place_id (place_id)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Verwijdert de tabel (gebruikt bij uninstall).
	 */
	public static function drop_table() {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
	}

	/**
	 * Bestaat er al een lead met dit Google place_id?
	 *
	 * @param string $place_id Google place identifier.
	 * @return bool
	 */
	public static function exists( $place_id ) {
		global $wpdb;
		$table = self::table();
		$found = $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$table} WHERE place_id = %s LIMIT 1", $place_id )
		);
		return ! empty( $found );
	}

	/**
	 * Voegt een lead toe. Geeft het nieuwe id terug, of 0 bij duplicaat/fout.
	 *
	 * @param array $data Leadgegevens.
	 * @return int
	 */
	public static function insert( array $data ) {
		global $wpdb;

		if ( empty( $data['place_id'] ) || self::exists( $data['place_id'] ) ) {
			return 0;
		}

		$row = array(
			'place_id'      => substr( (string) $data['place_id'], 0, 255 ),
			'name'          => substr( (string) ( $data['name'] ?? '' ), 0, 255 ),
			'address'       => substr( (string) ( $data['address'] ?? '' ), 0, 500 ),
			'phone'         => substr( (string) ( $data['phone'] ?? '' ), 0, 64 ),
			'website'       => substr( (string) ( $data['website'] ?? '' ), 0, 500 ),
			'types'         => substr( (string) ( $data['types'] ?? '' ), 0, 500 ),
			'search_term'   => substr( (string) ( $data['search_term'] ?? '' ), 0, 255 ),
			'location'      => substr( (string) ( $data['location'] ?? '' ), 0, 255 ),
			'status'        => 'new',
			'draft_subject' => substr( (string) ( $data['draft_subject'] ?? '' ), 0, 255 ),
			'draft_body'    => (string) ( $data['draft_body'] ?? '' ),
			'created_at'    => current_time( 'mysql' ),
		);

		$ok = $wpdb->insert( self::table(), $row );
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Haalt leads op.
	 *
	 * @param array $args status, limit, offset.
	 * @return array
	 */
	public static function get_leads( $args = array() ) {
		global $wpdb;
		$table = self::table();

		$defaults = array(
			'status' => '',
			'limit'  => 100,
			'offset' => 0,
		);
		$args = wp_parse_args( $args, $defaults );

		$limit  = absint( $args['limit'] );
		$offset = absint( $args['offset'] );

		if ( $args['status'] ) {
			$sql = $wpdb->prepare(
				"SELECT * FROM {$table} WHERE status = %s ORDER BY created_at DESC LIMIT %d OFFSET %d",
				$args['status'],
				$limit,
				$offset
			);
		} else {
			$sql = $wpdb->prepare(
				"SELECT * FROM {$table} ORDER BY created_at DESC LIMIT %d OFFSET %d",
				$limit,
				$offset
			);
		}

		return $wpdb->get_results( $sql );
	}

	/**
	 * Haalt één lead op.
	 *
	 * @param int $id Lead id.
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) )
		);
	}

	/**
	 * Telt het aantal leads (optioneel per status).
	 *
	 * @param string $status Statusfilter.
	 * @return int
	 */
	public static function count( $status = '' ) {
		global $wpdb;
		$table = self::table();
		if ( $status ) {
			return (int) $wpdb->get_var(
				$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s", $status )
			);
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	/**
	 * Werkt de status van een lead bij.
	 *
	 * @param int    $id     Lead id.
	 * @param string $status Nieuwe status.
	 * @return bool
	 */
	public static function update_status( $id, $status ) {
		global $wpdb;
		$allowed = array( 'new', 'contacted', 'archived' );
		if ( ! in_array( $status, $allowed, true ) ) {
			return false;
		}
		return false !== $wpdb->update(
			self::table(),
			array( 'status' => $status ),
			array( 'id' => absint( $id ) ),
			array( '%s' ),
			array( '%d' )
		);
	}
}
