<?php
/**
 * Settings controller.
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fishing_Log_Settings_Controller
 *
 * Manages plugin settings (currently: delete-on-uninstall flag).
 */
class Fishing_Log_Settings_Controller {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_init', array( $this, 'process_request' ) );
	}

	/**
	 * Process incoming requests on the settings page.
	 *
	 * @return void
	 */
	public function process_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['page'] ) || 'fishing-log-settings' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
		$action = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';

		if ( 'save_settings' === $action ) {
			$this->process_save();
		}
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'pluginmataro' ) );
		}

		$delete_on_uninstall = (bool) get_option( 'pluginmataro_delete_on_uninstall', false );
		$form_url            = admin_url( 'admin.php?page=fishing-log-settings' );

		include FISHING_LOG_PLUGIN_DIR . 'admin/views/settings/settings.php';
	}

	/**
	 * Process the settings form submission.
	 *
	 * @return void
	 */
	private function process_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'pluginmataro' ) );
		}

		check_admin_referer( 'fishing_log_save_settings', 'fishing_log_settings_nonce' );

		$delete_on_uninstall = isset( $_POST['delete_on_uninstall'] ) ? true : false;

		update_option( 'pluginmataro_delete_on_uninstall', $delete_on_uninstall );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'fishing-log-settings',
					'message' => 'saved',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Render admin notices for this page.
	 *
	 * @return void
	 */
	public static function render_notices() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$message = isset( $_GET['message'] ) ? sanitize_key( wp_unslash( $_GET['message'] ) ) : '';

		if ( 'saved' === $message ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'pluginmataro' ) . '</p></div>';
		}
	}
}
