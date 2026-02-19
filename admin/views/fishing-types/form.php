<?php
/**
 * Fishing type add/edit form view.
 *
 * Available variables:
 *   $item     object|null
 *   $error    string
 *   $form_url string
 *   $list_url string
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_title = $item
	? __( 'Edit Fishing Type', 'pluginmataro' )
	: __( 'Add Fishing Type', 'pluginmataro' );
?>
<div class="wrap">
	<h1><?php echo esc_html( $page_title ); ?></h1>

	<?php Fishing_Log_Fishing_Types_Controller::render_notices(); ?>

	<form method="post" action="<?php echo esc_url( $form_url ); ?>">
		<?php wp_nonce_field( 'fishing_log_save_fishing_type', 'fishing_log_fishing_type_nonce' ); ?>
		<input type="hidden" name="action" value="save_fishing_type" />
		<?php if ( $item ) : ?>
			<input type="hidden" name="id" value="<?php echo absint( $item->id ); ?>" />
		<?php endif; ?>

		<table class="form-table fishing-log-form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="fishing-type-name">
						<?php esc_html_e( 'Name', 'pluginmataro' ); ?>
						<span class="fishing-log-required" aria-hidden="true">*</span>
					</label>
				</th>
				<td>
					<input
						type="text"
						id="fishing-type-name"
						name="name"
						value="<?php echo $item ? esc_attr( $item->name ) : ''; ?>"
						class="regular-text"
						maxlength="100"
						required
					/>
					<p class="description"><?php esc_html_e( 'e.g. Surfcasting, Spinning, Boat fishing, Freshwater', 'pluginmataro' ); ?></p>
				</td>
			</tr>
		</table>

		<?php
		submit_button(
			$item
				? __( 'Update Fishing Type', 'pluginmataro' )
				: __( 'Add Fishing Type', 'pluginmataro' )
		);
		?>
		<a href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'Cancel', 'pluginmataro' ); ?></a>
	</form>
</div>
