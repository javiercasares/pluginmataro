<?php
/**
 * Plugin activation handler.
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fishing_Log_Activator
 *
 * Creates and updates all custom database tables.
 */
class Fishing_Log_Activator {

	/**
	 * Check whether the stored DB version matches the code version and, if not,
	 * run the table creation/upgrade routine. Safe to call on every page load.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'pluginmataro_db_version' ) === FISHING_LOG_DB_VERSION ) {
			return;
		}
		self::run_upgrade();
	}

	/**
	 * Run on plugin activation (delegates to the upgrade routine).
	 *
	 * @return void
	 */
	public static function activate() {
		self::run_upgrade();
	}

	/**
	 * Create or update all tables and store the current DB version.
	 *
	 * @return void
	 */
	private static function run_upgrade() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		self::create_table_species( $wpdb, $charset_collate );
		self::create_table_fishing_types( $wpdb, $charset_collate );
		self::create_table_gear_categories( $wpdb, $charset_collate );
		self::create_table_locations( $wpdb, $charset_collate );
		self::create_table_gear( $wpdb, $charset_collate );
		self::create_table_sessions( $wpdb, $charset_collate );
		self::create_table_session_catches( $wpdb, $charset_collate );
		self::create_table_session_gear( $wpdb, $charset_collate );

		update_option( 'pluginmataro_db_version', FISHING_LOG_DB_VERSION );
	}

	/**
	 * Create the fl_species table.
	 *
	 * @param wpdb   $wpdb            WordPress database instance.
	 * @param string $charset_collate Table charset and collation.
	 * @return void
	 */
	private static function create_table_species( $wpdb, $charset_collate ) {
		$table = $wpdb->prefix . 'fl_species';
		$sql   = "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(100) NOT NULL,
  description text NOT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY name (name(50))
) {$charset_collate};";
		dbDelta( $sql );
	}

	/**
	 * Create the fl_fishing_types table.
	 *
	 * @param wpdb   $wpdb            WordPress database instance.
	 * @param string $charset_collate Table charset and collation.
	 * @return void
	 */
	private static function create_table_fishing_types( $wpdb, $charset_collate ) {
		$table = $wpdb->prefix . 'fl_fishing_types';
		$sql   = "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(100) NOT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id)
) {$charset_collate};";
		dbDelta( $sql );
	}

	/**
	 * Create the fl_gear_categories table.
	 *
	 * @param wpdb   $wpdb            WordPress database instance.
	 * @param string $charset_collate Table charset and collation.
	 * @return void
	 */
	private static function create_table_gear_categories( $wpdb, $charset_collate ) {
		$table = $wpdb->prefix . 'fl_gear_categories';
		$sql   = "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(100) NOT NULL,
  PRIMARY KEY  (id)
) {$charset_collate};";
		dbDelta( $sql );
	}

	/**
	 * Create the fl_locations table.
	 *
	 * @param wpdb   $wpdb            WordPress database instance.
	 * @param string $charset_collate Table charset and collation.
	 * @return void
	 */
	private static function create_table_locations( $wpdb, $charset_collate ) {
		$table = $wpdb->prefix . 'fl_locations';
		$sql   = "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(150) NOT NULL,
  description text NOT NULL,
  notes text NOT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY name (name(50))
) {$charset_collate};";
		dbDelta( $sql );
	}

	/**
	 * Create the fl_gear table.
	 *
	 * @param wpdb   $wpdb            WordPress database instance.
	 * @param string $charset_collate Table charset and collation.
	 * @return void
	 */
	private static function create_table_gear( $wpdb, $charset_collate ) {
		$table = $wpdb->prefix . 'fl_gear';
		$sql   = "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  category_id bigint(20) unsigned DEFAULT NULL,
  name varchar(150) NOT NULL,
  brand varchar(100) NOT NULL DEFAULT '',
  model varchar(100) NOT NULL DEFAULT '',
  notes text NOT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY user_id (user_id),
  KEY category_id (category_id)
) {$charset_collate};";
		dbDelta( $sql );
	}

	/**
	 * Create the fl_sessions table.
	 *
	 * @param wpdb   $wpdb            WordPress database instance.
	 * @param string $charset_collate Table charset and collation.
	 * @return void
	 */
	private static function create_table_sessions( $wpdb, $charset_collate ) {
		$table = $wpdb->prefix . 'fl_sessions';
		$sql   = "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  location_id bigint(20) unsigned DEFAULT NULL,
  fishing_type_id bigint(20) unsigned DEFAULT NULL,
  session_date date NOT NULL,
  weather varchar(100) NOT NULL DEFAULT '',
  tide varchar(100) NOT NULL DEFAULT '',
  moon varchar(100) NOT NULL DEFAULT '',
  notes text NOT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY user_id (user_id),
  KEY session_date (session_date),
  KEY location_id (location_id),
  KEY fishing_type_id (fishing_type_id)
) {$charset_collate};";
		dbDelta( $sql );
	}

	/**
	 * Create the fl_session_catches table.
	 *
	 * @param wpdb   $wpdb            WordPress database instance.
	 * @param string $charset_collate Table charset and collation.
	 * @return void
	 */
	private static function create_table_session_catches( $wpdb, $charset_collate ) {
		$table = $wpdb->prefix . 'fl_session_catches';
		$sql   = "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  session_id bigint(20) unsigned NOT NULL,
  species_id bigint(20) unsigned NOT NULL,
  quantity smallint(5) unsigned NOT NULL DEFAULT 1,
  weight_kg decimal(6,3) DEFAULT NULL,
  notes varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  KEY session_id (session_id),
  KEY species_id (species_id)
) {$charset_collate};";
		dbDelta( $sql );
	}

	/**
	 * Create the fl_session_gear table.
	 *
	 * @param wpdb   $wpdb            WordPress database instance.
	 * @param string $charset_collate Table charset and collation.
	 * @return void
	 */
	private static function create_table_session_gear( $wpdb, $charset_collate ) {
		$table = $wpdb->prefix . 'fl_session_gear';
		$sql   = "CREATE TABLE {$table} (
  session_id bigint(20) unsigned NOT NULL,
  gear_id bigint(20) unsigned NOT NULL,
  PRIMARY KEY  (session_id,gear_id),
  KEY gear_id (gear_id)
) {$charset_collate};";
		dbDelta( $sql );
	}
}
