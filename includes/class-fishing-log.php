<?php
/**
 * Main plugin bootstrap class.
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fishing_Log
 *
 * Singleton bootstrap. Loads admin or public modules and registers core hooks.
 */
class Fishing_Log {

	/**
	 * Singleton instance.
	 *
	 * @var Fishing_Log|null
	 */
	private static $instance = null;

	/**
	 * Return the singleton instance, creating it if necessary.
	 *
	 * @return Fishing_Log
	 */
	public static function init() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor. Registers core hooks.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'plugins_loaded', array( $this, 'load_modules' ) );
	}

	/**
	 * Load the plugin text domain for translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'pluginmataro',
			false,
			dirname( plugin_basename( FISHING_LOG_PLUGIN_DIR . 'pluginmataro.php' ) ) . '/languages'
		);
	}

	/**
	 * Load admin or public modules depending on context.
	 *
	 * Runs on plugins_loaded. Also triggers a DB version check so tables are
	 * created/upgraded automatically on new sites or after a version bump,
	 * without requiring a manual deactivate/reactivate cycle.
	 *
	 * @return void
	 */
	public function load_modules() {
		Fishing_Log_Activator::maybe_upgrade();

		if ( is_admin() ) {
			$admin = new Fishing_Log_Admin();
			$admin->register();
		}
	}
}
