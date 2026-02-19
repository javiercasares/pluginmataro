<?php
/**
 * Admin module bootstrap.
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fishing_Log_Admin
 *
 * Registers admin menus, enqueues admin assets, and bootstraps all
 * admin controllers.
 */
class Fishing_Log_Admin {

	/**
	 * Admin controllers.
	 *
	 * @var array<string, object>
	 */
	private $controllers = array();

	/**
	 * Register all admin hooks and instantiate controllers.
	 *
	 * @return void
	 */
	public function register() {
		$this->controllers = array(
			'settings'        => new Fishing_Log_Settings_Controller(),
			'species'         => new Fishing_Log_Species_Controller(),
			'fishing_types'   => new Fishing_Log_Fishing_Types_Controller(),
			'gear_categories' => new Fishing_Log_Gear_Categories_Controller(),
			'locations'       => new Fishing_Log_Locations_Controller(),
			'gear'            => new Fishing_Log_Gear_Controller(),
			'sessions'        => new Fishing_Log_Sessions_Controller(),
		);

		foreach ( $this->controllers as $controller ) {
			$controller->register();
		}

		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register the admin menu and submenus.
	 *
	 * Sessions and Gear use the `read` capability so any logged-in user can
	 * manage their own data (documented exception per AGENTS.md).
	 * Catalog management (species, locations, types, categories) and settings
	 * require `manage_options`.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_menu_page(
			esc_html__( 'Fishing Log', 'pluginmataro' ),
			esc_html__( 'Fishing Log', 'pluginmataro' ),
			'read',
			'fishing-log',
			array( $this, 'render_dashboard' ),
			'dashicons-palmtree',
			30
		);

		add_submenu_page(
			'fishing-log',
			esc_html__( 'Dashboard', 'pluginmataro' ),
			esc_html__( 'Dashboard', 'pluginmataro' ),
			'read',
			'fishing-log',
			array( $this, 'render_dashboard' )
		);

		add_submenu_page(
			'fishing-log',
			esc_html__( 'Sessions', 'pluginmataro' ),
			esc_html__( 'Sessions', 'pluginmataro' ),
			'read',
			'fishing-log-sessions',
			array( $this->controllers['sessions'], 'render_page' )
		);

		add_submenu_page(
			'fishing-log',
			esc_html__( 'My Gear', 'pluginmataro' ),
			esc_html__( 'My Gear', 'pluginmataro' ),
			'read',
			'fishing-log-gear',
			array( $this->controllers['gear'], 'render_page' )
		);

		add_submenu_page(
			'fishing-log',
			esc_html__( 'Species', 'pluginmataro' ),
			esc_html__( 'Species', 'pluginmataro' ),
			'manage_options',
			'fishing-log-species',
			array( $this->controllers['species'], 'render_page' )
		);

		add_submenu_page(
			'fishing-log',
			esc_html__( 'Fishing Types', 'pluginmataro' ),
			esc_html__( 'Fishing Types', 'pluginmataro' ),
			'manage_options',
			'fishing-log-fishing-types',
			array( $this->controllers['fishing_types'], 'render_page' )
		);

		add_submenu_page(
			'fishing-log',
			esc_html__( 'Locations', 'pluginmataro' ),
			esc_html__( 'Locations', 'pluginmataro' ),
			'manage_options',
			'fishing-log-locations',
			array( $this->controllers['locations'], 'render_page' )
		);

		add_submenu_page(
			'fishing-log',
			esc_html__( 'Gear Categories', 'pluginmataro' ),
			esc_html__( 'Gear Categories', 'pluginmataro' ),
			'manage_options',
			'fishing-log-gear-categories',
			array( $this->controllers['gear_categories'], 'render_page' )
		);

		add_submenu_page(
			'fishing-log',
			esc_html__( 'Settings', 'pluginmataro' ),
			esc_html__( 'Settings', 'pluginmataro' ),
			'manage_options',
			'fishing-log-settings',
			array( $this->controllers['settings'], 'render_page' )
		);
	}

	/**
	 * Enqueue admin CSS and JS on plugin pages only.
	 *
	 * @param string $hook Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		$plugin_pages = array(
			'toplevel_page_fishing-log',
			'fishing-log_page_fishing-log-sessions',
			'fishing-log_page_fishing-log-gear',
			'fishing-log_page_fishing-log-species',
			'fishing-log_page_fishing-log-fishing-types',
			'fishing-log_page_fishing-log-locations',
			'fishing-log_page_fishing-log-gear-categories',
			'fishing-log_page_fishing-log-settings',
		);

		if ( ! in_array( $hook, $plugin_pages, true ) ) {
			return;
		}

		wp_enqueue_style(
			'fishing-log-admin',
			FISHING_LOG_PLUGIN_URL . 'admin/assets/css/admin.css',
			array(),
			FISHING_LOG_VERSION
		);

		wp_enqueue_script(
			'fishing-log-admin',
			FISHING_LOG_PLUGIN_URL . 'admin/assets/js/admin.js',
			array(),
			FISHING_LOG_VERSION,
			true
		);
	}

	/**
	 * Render the dashboard page.
	 *
	 * @return void
	 */
	public function render_dashboard() {
		include FISHING_LOG_PLUGIN_DIR . 'admin/views/dashboard.php';
	}
}
