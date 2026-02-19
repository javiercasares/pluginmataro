<?php
/**
 * Plugin uninstall handler.
 *
 * Drops all plugin tables and options only if the user has opted in via
 * the plugin settings (pluginmataro_delete_on_uninstall = true).
 * By default, data is preserved on uninstall.
 *
 * @package Fishing_Log
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$delete_data = get_option( 'pluginmataro_delete_on_uninstall', false );

if ( ! $delete_data ) {
	return;
}

global $wpdb;

// Drop tables in reverse dependency order.
$tables = array(
	$wpdb->prefix . 'fl_session_gear',
	$wpdb->prefix . 'fl_session_catches',
	$wpdb->prefix . 'fl_sessions',
	$wpdb->prefix . 'fl_gear',
	$wpdb->prefix . 'fl_gear_categories',
	$wpdb->prefix . 'fl_locations',
	$wpdb->prefix . 'fl_fishing_types',
	$wpdb->prefix . 'fl_species',
);

foreach ( $tables as $table ) {
	$wpdb->query( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table )
	);
}

// Remove plugin options.
delete_option( 'pluginmataro_db_version' );
delete_option( 'pluginmataro_delete_on_uninstall' );
