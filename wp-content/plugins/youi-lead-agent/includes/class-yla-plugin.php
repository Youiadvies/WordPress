<?php
/**
 * Kern van de plugin: planning (WP-Cron) en het uitvoeren van een zoekronde.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class YLA_Plugin {

	/**
	 * Singleton-instantie.
	 *
	 * @var YLA_Plugin|null
	 */
	private static $instance = null;

	/**
	 * @return YLA_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( YLA_CRON_HOOK, array( $this, 'run_scheduled' ) );
		add_action( 'update_option_' . YLA_OPTION, array( $this, 'reschedule' ), 10, 2 );

		if ( is_admin() ) {
			new YLA_Admin();
		}
	}

	/**
	 * Activatie: tabel maken, defaults zetten en cron plannen.
	 */
	public static function activate() {
		YLA_Leads::create_table();

		if ( false === get_option( YLA_OPTION ) ) {
			add_option( YLA_OPTION, yla_default_settings() );
		}

		self::schedule_event();
	}

	/**
	 * Deactivatie: geplande taak verwijderen.
	 */
	public static function deactivate() {
		$timestamp = wp_next_scheduled( YLA_CRON_HOOK );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, YLA_CRON_HOOK );
		}
		wp_clear_scheduled_hook( YLA_CRON_HOOK );
	}

	/**
	 * Plant het cron-event op basis van de instellingen.
	 */
	public static function schedule_event() {
		$settings = yla_get_settings();

		// Eerst opschonen om dubbele planning te voorkomen.
		wp_clear_scheduled_hook( YLA_CRON_HOOK );

		if ( empty( $settings['autorun_enabled'] ) ) {
			return;
		}

		$schedules = wp_get_schedules();
		$recurrence = isset( $schedules[ $settings['schedule'] ] ) ? $settings['schedule'] : 'daily';

		wp_schedule_event( time() + MINUTE_IN_SECONDS, $recurrence, YLA_CRON_HOOK );
	}

	/**
	 * Herplant het event wanneer relevante instellingen wijzigen.
	 *
	 * @param mixed $old Oude waarde.
	 * @param mixed $new Nieuwe waarde.
	 */
	public function reschedule( $old, $new ) {
		$old_schedule = is_array( $old ) && isset( $old['schedule'] ) ? $old['schedule'] : '';
		$new_schedule = is_array( $new ) && isset( $new['schedule'] ) ? $new['schedule'] : '';
		$old_auto     = is_array( $old ) ? ( $old['autorun_enabled'] ?? 0 ) : 0;
		$new_auto     = is_array( $new ) ? ( $new['autorun_enabled'] ?? 0 ) : 0;

		if ( $old_schedule !== $new_schedule || $old_auto !== $new_auto ) {
			self::schedule_event();
		}
	}

	/**
	 * Cron-callback.
	 */
	public function run_scheduled() {
		$this->run_search( false );
	}

	/**
	 * Voert een volledige zoekronde uit over alle zoekterm/locatie-combinaties.
	 *
	 * @param bool $is_manual Handmatig gestart vanuit de beheeromgeving.
	 * @return array Statistieken: found, added, errors[].
	 */
	public function run_search( $is_manual = false ) {
		$settings = yla_get_settings();
		$stats    = array(
			'found'  => 0,
			'added'  => 0,
			'errors' => array(),
		);

		if ( empty( $settings['api_key'] ) ) {
			$stats['errors'][] = __( 'Geen Google API-sleutel ingesteld.', 'youi-lead-agent' );
			return $stats;
		}

		$terms     = $this->lines( $settings['search_terms'] );
		$locations = $this->lines( $settings['locations'] );

		if ( empty( $terms ) || empty( $locations ) ) {
			$stats['errors'][] = __( 'Vul minimaal één zoekterm en één locatie in.', 'youi-lead-agent' );
			return $stats;
		}

		$client    = new YLA_Places_Client( $settings['api_key'] );
		$new_leads = array();
		$max       = max( 1, (int) $settings['max_per_query'] );

		foreach ( $terms as $term ) {
			foreach ( $locations as $location ) {
				$query   = sprintf( '%s in %s', $term, $location );
				$results = $client->text_search( $query, $max );

				if ( is_wp_error( $results ) ) {
					$stats['errors'][] = $results->get_error_message();
					continue;
				}

				foreach ( $results as $result ) {
					$stats['found']++;
					$place_id = isset( $result['place_id'] ) ? $result['place_id'] : '';
					if ( ! $place_id || YLA_Leads::exists( $place_id ) ) {
						continue;
					}

					$details = $client->place_details( $place_id );
					if ( is_wp_error( $details ) ) {
						$details = array();
					}

					$lead = array(
						'place_id'    => $place_id,
						'name'        => $details['name'] ?? ( $result['name'] ?? '' ),
						'address'     => $details['formatted_address'] ?? ( $result['formatted_address'] ?? '' ),
						'phone'       => $details['formatted_phone_number'] ?? ( $details['international_phone_number'] ?? '' ),
						'website'     => $details['website'] ?? '',
						'types'       => isset( $result['types'] ) && is_array( $result['types'] ) ? implode( ', ', $result['types'] ) : '',
						'search_term' => $term,
						'location'    => $location,
					);

					$lead['draft_subject'] = YLA_Email_Drafter::subject( $lead, $settings );
					$lead['draft_body']    = YLA_Email_Drafter::body( $lead, $settings );

					$id = YLA_Leads::insert( $lead );
					if ( $id ) {
						$stats['added']++;
						$lead['id'] = $id;
						$new_leads[] = $lead;
					}
				}
			}
		}

		if ( ! empty( $new_leads ) ) {
			$this->send_summary( $new_leads, $settings, $is_manual );
		}

		return $stats;
	}

	/**
	 * Splitst een tekstveld in losse, getrimde regels.
	 *
	 * @param string $text Tekst met regels.
	 * @return array
	 */
	private function lines( $text ) {
		$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
		$lines = array_map( 'trim', $lines );
		return array_values( array_filter( $lines, 'strlen' ) );
	}

	/**
	 * Verstuurt een samenvatting van de nieuwe leads naar de ingestelde ontvanger.
	 *
	 * @param array $leads     Nieuwe leads.
	 * @param array $settings  Instellingen.
	 * @param bool  $is_manual Handmatige run.
	 */
	private function send_summary( array $leads, array $settings, $is_manual ) {
		$to = ! empty( $settings['notify_email'] ) ? $settings['notify_email'] : get_option( 'admin_email' );
		if ( ! is_email( $to ) ) {
			return;
		}

		$count   = count( $leads );
		$subject = sprintf(
			/* translators: %d: aantal nieuwe leads. */
			_n( 'Youi Lead Agent: %d nieuwe lead gevonden', 'Youi Lead Agent: %d nieuwe leads gevonden', $count, 'youi-lead-agent' ),
			$count
		);

		$lines   = array();
		$lines[] = sprintf( '%d nieuwe lead(s) gevonden%s:', $count, $is_manual ? ' (handmatige zoekronde)' : '' );
		$lines[] = '';

		foreach ( $leads as $lead ) {
			$lines[] = '— ' . $lead['name'];
			if ( ! empty( $lead['address'] ) ) {
				$lines[] = '   ' . $lead['address'];
			}
			if ( ! empty( $lead['phone'] ) ) {
				$lines[] = '   Tel: ' . $lead['phone'];
			}
			if ( ! empty( $lead['website'] ) ) {
				$lines[] = '   Web: ' . $lead['website'];
			}
			$lines[] = '';
		}

		$lines[] = __( 'Concept-mails staan klaar om te reviewen in WordPress:', 'youi-lead-agent' );
		$lines[] = admin_url( 'admin.php?page=youi-lead-agent-leads' );

		wp_mail( $to, $subject, implode( "\n", $lines ) );
	}
}
