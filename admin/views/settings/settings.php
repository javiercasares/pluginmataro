<?php
/**
 * Settings page view.
 *
 * Available variables:
 *   $delete_on_uninstall bool  Current value of the delete-on-uninstall option.
 *   $form_url            string Form action URL.
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Fishing Log — Settings', 'pluginmataro' ); ?></h1>

	<?php Fishing_Log_Settings_Controller::render_notices(); ?>

	<form method="post" action="<?php echo esc_url( $form_url ); ?>">
		<?php wp_nonce_field( 'fishing_log_save_settings', 'fishing_log_settings_nonce' ); ?>
		<input type="hidden" name="action" value="save_settings" />

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<?php esc_html_e( 'Data on uninstall', 'pluginmataro' ); ?>
				</th>
				<td>
					<label>
						<input
							type="checkbox"
							name="delete_on_uninstall"
							value="1"
							<?php checked( $delete_on_uninstall ); ?>
						/>
						<?php esc_html_e( 'Delete all plugin data when the plugin is uninstalled', 'pluginmataro' ); ?>
					</label>
					<p class="description">
						<?php esc_html_e( 'By default, data is preserved after uninstalling the plugin. Enable this option only if you want to permanently remove all fishing log data.', 'pluginmataro' ); ?>
					</p>
				</td>
			</tr>
		</table>

		<?php submit_button( __( 'Save Settings', 'pluginmataro' ) ); ?>
	</form>
</div>
