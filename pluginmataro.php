<?php
/**
 * Plugin Name:       Fishing Log
 * Plugin URI:        https://git.robotstxt.es/pluginmataro
 * Description:       Log and manage fishing sessions, gear, species, and statistics.
 * Version:           1.0.0
 * Requires at least: 6.7
 * Requires PHP:      8.2
 * Author:            ROBOTSTXT
 * Author URI:        https://robotstxt.es
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       pluginmataro
 * Domain Path:       /languages
 * Network:           true
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FISHING_LOG_VERSION', '1.0.0' );
define( 'FISHING_LOG_DB_VERSION', '1' );
define( 'FISHING_LOG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FISHING_LOG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Class autoloader.
 *
 * Maps Fishing_Log_* class names to their file paths. Classes are loaded
 * on demand the first time they are referenced.
 */
spl_autoload_register(
	function ( $class_name ) {
		$class_map = array(
			'Fishing_Log'                            => FISHING_LOG_PLUGIN_DIR . 'includes/class-fishing-log.php',
			'Fishing_Log_Activator'                  => FISHING_LOG_PLUGIN_DIR . 'includes/class-activator.php',
			'Fishing_Log_Deactivator'                => FISHING_LOG_PLUGIN_DIR . 'includes/class-deactivator.php',
			'Fishing_Log_Admin'                      => FISHING_LOG_PLUGIN_DIR . 'admin/class-fishing-log-admin.php',
			'Fishing_Log_Settings_Controller'        => FISHING_LOG_PLUGIN_DIR . 'admin/class-settings-controller.php',
			'Fishing_Log_Species_Controller'         => FISHING_LOG_PLUGIN_DIR . 'admin/class-species-controller.php',
			'Fishing_Log_Fishing_Types_Controller'   => FISHING_LOG_PLUGIN_DIR . 'admin/class-fishing-types-controller.php',
			'Fishing_Log_Gear_Categories_Controller' => FISHING_LOG_PLUGIN_DIR . 'admin/class-gear-categories-controller.php',
			'Fishing_Log_Locations_Controller'       => FISHING_LOG_PLUGIN_DIR . 'admin/class-locations-controller.php',
			'Fishing_Log_Gear_Controller'            => FISHING_LOG_PLUGIN_DIR . 'admin/class-gear-controller.php',
			'Fishing_Log_Sessions_Controller'        => FISHING_LOG_PLUGIN_DIR . 'admin/class-sessions-controller.php',
			'Fishing_Log_Public'                     => FISHING_LOG_PLUGIN_DIR . 'public/class-fishing-log-public.php',
			'Fishing_Log_Shortcodes'                 => FISHING_LOG_PLUGIN_DIR . 'public/class-shortcodes.php',
			'Fishing_Log_Stats'                      => FISHING_LOG_PLUGIN_DIR . 'public/class-stats.php',
		);

		if ( isset( $class_map[ $class_name ] ) && file_exists( $class_map[ $class_name ] ) ) {
			require_once $class_map[ $class_name ];
		}
	}
);

// Load the update mechanism.
require_once FISHING_LOG_PLUGIN_DIR . 'robotstxt-updater.php';

// Activation / deactivation hooks.
register_activation_hook( __FILE__, array( 'Fishing_Log_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Fishing_Log_Deactivator', 'deactivate' ) );

// Bootstrap the plugin.
Fishing_Log::init();

// Update mechanism (admin only).
if ( is_admin() ) {
	Robotstxt_Updater::init( __FILE__ );
}
