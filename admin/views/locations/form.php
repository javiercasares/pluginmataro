<?php
/**
 * Location add/edit form view.
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_title = $item
	? __( 'Edit Location', 'pluginmataro' )
	: __( 'Add Location', 'pluginmataro' );
?>
<div class="wrap">
	<h1><?php echo esc_html( $page_title ); ?></h1>

	<?php Fishing_Log_Locations_Controller::render_notices(); ?>

	<form method="post" action="<?php echo esc_url( $form_url ); ?>">
		<?php wp_nonce_field( 'fishing_log_save_location', 'fishing_log_location_nonce' ); ?>
		<input type="hidden" name="action" value="save_location" />
		<?php if ( $item ) : ?>
			<input type="hidden" name="id" value="<?php echo absint( $item->id ); ?>" />
		<?php endif; ?>

		<table class="form-table fishing-log-form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="location-name">
						<?php esc_html_e( 'Name', 'pluginmataro' ); ?>
						<span class="fishing-log-required" aria-hidden="true">*</span>
					</label>
				</th>
				<td>
					<input
						type="text"
						id="location-name"
						name="name"
						value="<?php echo $item ? esc_attr( $item->name ) : ''; ?>"
						class="regular-text"
						maxlength="150"
						required
					/>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="location-description"><?php esc_html_e( 'Description', 'pluginmataro' ); ?></label>
				</th>
				<td>
					<textarea
						id="location-description"
						name="description"
						rows="4"
						class="large-text"
					><?php echo $item ? esc_textarea( $item->description ) : ''; ?></textarea>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="location-notes"><?php esc_html_e( 'Notes', 'pluginmataro' ); ?></label>
				</th>
				<td>
					<textarea
						id="location-notes"
						name="notes"
						rows="4"
						class="large-text"
					><?php echo $item ? esc_textarea( $item->notes ) : ''; ?></textarea>
				</td>
			</tr>
		</table>

		<?php
		submit_button(
			$item
				? __( 'Update Location', 'pluginmataro' )
				: __( 'Add Location', 'pluginmataro' )
		);
		?>
		<a href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'Cancel', 'pluginmataro' ); ?></a>
	</form>
</div>
