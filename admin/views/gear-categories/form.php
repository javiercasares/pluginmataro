<?php
/**
 * Gear category add/edit form view.
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_title = $item
	? __( 'Edit Gear Category', 'pluginmataro' )
	: __( 'Add Gear Category', 'pluginmataro' );
?>
<div class="wrap">
	<h1><?php echo esc_html( $page_title ); ?></h1>

	<?php Fishing_Log_Gear_Categories_Controller::render_notices(); ?>

	<form method="post" action="<?php echo esc_url( $form_url ); ?>">
		<?php wp_nonce_field( 'fishing_log_save_gear_category', 'fishing_log_gear_category_nonce' ); ?>
		<input type="hidden" name="action" value="save_gear_category" />
		<?php if ( $item ) : ?>
			<input type="hidden" name="id" value="<?php echo absint( $item->id ); ?>" />
		<?php endif; ?>

		<table class="form-table fishing-log-form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="gear-category-name">
						<?php esc_html_e( 'Name', 'pluginmataro' ); ?>
						<span class="fishing-log-required" aria-hidden="true">*</span>
					</label>
				</th>
				<td>
					<input
						type="text"
						id="gear-category-name"
						name="name"
						value="<?php echo $item ? esc_attr( $item->name ) : ''; ?>"
						class="regular-text"
						maxlength="100"
						required
					/>
					<p class="description"><?php esc_html_e( 'e.g. Rod, Reel, Lure, Bait, Accessory', 'pluginmataro' ); ?></p>
				</td>
			</tr>
		</table>

		<?php
		submit_button(
			$item
				? __( 'Update Category', 'pluginmataro' )
				: __( 'Add Category', 'pluginmataro' )
		);
		?>
		<a href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'Cancel', 'pluginmataro' ); ?></a>
	</form>
</div>
