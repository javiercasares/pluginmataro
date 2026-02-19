<?php
/**
 * Gear add/edit form view.
 *
 * Available variables:
 *   $item       object|null  Existing gear row, or null when adding.
 *   $categories array        All gear categories.
 *   $error      string       Error key.
 *   $form_url   string
 *   $list_url   string
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_title = $item
	? __( 'Edit Gear Item', 'pluginmataro' )
	: __( 'Add Gear Item', 'pluginmataro' );
?>
<div class="wrap">
	<h1><?php echo esc_html( $page_title ); ?></h1>

	<?php Fishing_Log_Gear_Controller::render_notices(); ?>

	<form method="post" action="<?php echo esc_url( $form_url ); ?>">
		<?php wp_nonce_field( 'fishing_log_save_gear', 'fishing_log_gear_nonce' ); ?>
		<input type="hidden" name="action" value="save_gear" />
		<?php if ( $item ) : ?>
			<input type="hidden" name="id" value="<?php echo absint( $item->id ); ?>" />
		<?php endif; ?>

		<table class="form-table fishing-log-form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="gear-name">
						<?php esc_html_e( 'Name', 'pluginmataro' ); ?>
						<span class="fishing-log-required" aria-hidden="true">*</span>
					</label>
				</th>
				<td>
					<input
						type="text"
						id="gear-name"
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
					<label for="gear-category"><?php esc_html_e( 'Category', 'pluginmataro' ); ?></label>
				</th>
				<td>
					<select id="gear-category" name="category_id">
						<option value="0"><?php esc_html_e( '— None —', 'pluginmataro' ); ?></option>
						<?php foreach ( $categories as $gear_cat ) : ?>
							<option
								value="<?php echo absint( $gear_cat->id ); ?>"
								<?php selected( $item && (int) $item->category_id === (int) $gear_cat->id ); ?>
							>
								<?php echo esc_html( $gear_cat->name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="gear-brand"><?php esc_html_e( 'Brand', 'pluginmataro' ); ?></label>
				</th>
				<td>
					<input
						type="text"
						id="gear-brand"
						name="brand"
						value="<?php echo $item ? esc_attr( $item->brand ) : ''; ?>"
						class="regular-text"
						maxlength="100"
					/>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="gear-model"><?php esc_html_e( 'Model', 'pluginmataro' ); ?></label>
				</th>
				<td>
					<input
						type="text"
						id="gear-model"
						name="model"
						value="<?php echo $item ? esc_attr( $item->model ) : ''; ?>"
						class="regular-text"
						maxlength="100"
					/>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="gear-notes"><?php esc_html_e( 'Notes', 'pluginmataro' ); ?></label>
				</th>
				<td>
					<textarea
						id="gear-notes"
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
				? __( 'Update Gear Item', 'pluginmataro' )
				: __( 'Add Gear Item', 'pluginmataro' )
		);
		?>
		<a href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'Cancel', 'pluginmataro' ); ?></a>
	</form>
</div>
