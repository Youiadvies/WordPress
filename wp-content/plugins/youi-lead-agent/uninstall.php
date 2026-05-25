<?php
/**
 * Opruimen bij verwijderen van de plugin.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once plugin_dir_path( __FILE__ ) . 'includes/class-yla-leads.php';

YLA_Leads::drop_table();
delete_option( 'yla_settings' );

$timestamp = wp_next_scheduled( 'yla_run_search_event' );
if ( $timestamp ) {
	wp_unschedule_event( $timestamp, 'yla_run_search_event' );
}
wp_clear_scheduled_hook( 'yla_run_search_event' );
