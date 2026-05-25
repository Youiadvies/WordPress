<?php
/**
 * Plugin Name: Youi Lead Agent
 * Description: Autonome lead-agent die via de Google Places API B2B-bedrijven zoekt op jouw doelgroep en regio, ze opslaat als leads en alvast een concept-acquisitiemail opstelt. Verstuurt zelf niets: jij reviewt en verstuurt.
 * Version:     1.0.0
 * Author:      Youi Advies
 * Text Domain: youi-lead-agent
 * Requires PHP: 7.4
 * License:     GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'YLA_VERSION', '1.0.0' );
define( 'YLA_PLUGIN_FILE', __FILE__ );
define( 'YLA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'YLA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'YLA_OPTION', 'yla_settings' );
define( 'YLA_CRON_HOOK', 'yla_run_search_event' );

require_once YLA_PLUGIN_DIR . 'includes/class-yla-leads.php';
require_once YLA_PLUGIN_DIR . 'includes/class-yla-places-client.php';
require_once YLA_PLUGIN_DIR . 'includes/class-yla-email-drafter.php';
require_once YLA_PLUGIN_DIR . 'includes/class-yla-plugin.php';
require_once YLA_PLUGIN_DIR . 'includes/class-yla-admin.php';

/**
 * Standaardinstellingen voor de plugin.
 *
 * @return array
 */
function yla_default_settings() {
	return array(
		'api_key'         => '',
		'search_terms'    => '',
		'locations'       => '',
		'max_per_query'   => 20,
		'schedule'        => 'daily',
		'autorun_enabled' => 1,
		'notify_email'    => get_option( 'admin_email' ),
		'my_company'      => get_bloginfo( 'name' ),
		'sender_name'     => '',
		'email_subject'   => 'Kennismaken met {my_company}?',
		'email_body'      => "Beste {company},\n\n"
			. "Ik kwam {company} in {location} tegen en denk dat wij elkaar kunnen helpen. "
			. "Bij {my_company} ondersteunen we ondernemers zoals u met passend advies.\n\n"
			. "Heeft u komende week 15 minuten voor een vrijblijvende kennismaking?\n\n"
			. "Met vriendelijke groet,\n{sender_name}\n{my_company}",
	);
}

/**
 * Haalt de samengevoegde instellingen op (opgeslagen waarden over de defaults).
 *
 * @return array
 */
function yla_get_settings() {
	$saved = get_option( YLA_OPTION, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return wp_parse_args( $saved, yla_default_settings() );
}

/**
 * Registreert een extra wekelijks cron-interval.
 *
 * @param array $schedules Bestaande schema's.
 * @return array
 */
function yla_cron_schedules( $schedules ) {
	if ( ! isset( $schedules['weekly'] ) ) {
		$schedules['weekly'] = array(
			'interval' => WEEK_IN_SECONDS,
			'display'  => __( 'Eens per week', 'youi-lead-agent' ),
		);
	}
	return $schedules;
}
add_filter( 'cron_schedules', 'yla_cron_schedules' );

register_activation_hook( __FILE__, array( 'YLA_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'YLA_Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'YLA_Plugin', 'instance' ) );
