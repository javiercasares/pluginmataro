<?php
/**
 * Species add/edit form view.
 *
 * Available variables:
 *   $item     object|null  Existing species row, or null when adding.
 *   $error    string       Error key from the URL, if any.
 *   $form_url string       Form action URL.
 *   $list_url string       Back-to-list URL.
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_title = $item
	? __( 'Edit Species', 'pluginmataro' )
	: __( 'Add Species', 'pluginmataro' );
?>
<div class="wrap">
	<h1><?php echo esc_html( $page_title ); ?></h1>

	<?php Fishing_Log_Species_Controller::render_notices(); ?>

	<form method="post" action="<?php echo esc_url( $form_url ); ?>">
		<?php wp_nonce_field( 'fishing_log_save_species', 'fishing_log_species_nonce' ); ?>
		<input type="hidden" name="action" value="save_species" />
		<?php if ( $item ) : ?>
			<input type="hidden" name="id" value="<?php echo absint( $item->id ); ?>" />
		<?php endif; ?>

		<table class="form-table fishing-log-form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="species-name">
						<?php esc_html_e( 'Name', 'pluginmataro' ); ?>
						<span class="fishing-log-required" aria-hidden="true">*</span>
					</label>
				</th>
				<td>
					<input
						type="text"
						id="species-name"
						name="name"
						value="<?php echo $item ? esc_attr( $item->name ) : ''; ?>"
						class="regular-text"
						maxlength="100"
						required
					/>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="species-description"><?php esc_html_e( 'Description', 'pluginmataro' ); ?></label>
				</th>
				<td>
					<textarea
						id="species-description"
						name="description"
						rows="5"
						class="large-text"
					><?php echo $item ? esc_textarea( $item->description ) : ''; ?></textarea>
				</td>
			</tr>
		</table>

		<?php
		submit_button(
			$item
				? __( 'Update Species', 'pluginmataro' )
				: __( 'Add Species', 'pluginmataro' )
		);
		?>
		<a href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'Cancel', 'pluginmataro' ); ?></a>
	</form>
</div>
