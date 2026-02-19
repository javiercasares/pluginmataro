<?php
/**
 * Sessions list view.
 *
 * Available variables:
 *   $list_table    Fishing_Log_Sessions_List_Table
 *   $add_url       string
 *   $locations     array
 *   $fishing_types array
 *   $species_list  array
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Current filter values (for repopulating the filter form).
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$f_date_from = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$f_date_to = isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$f_location_id = isset( $_GET['location_id'] ) ? absint( $_GET['location_id'] ) : 0;
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$f_fishing_type = isset( $_GET['fishing_type_id'] ) ? absint( $_GET['fishing_type_id'] ) : 0;
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$f_species_id = isset( $_GET['species_id'] ) ? absint( $_GET['species_id'] ) : 0;
?>
<div class="wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Sessions', 'pluginmataro' ); ?></h1>
	<a href="<?php echo esc_url( $add_url ); ?>" class="page-title-action">
		<?php esc_html_e( 'Add New', 'pluginmataro' ); ?>
	</a>

	<?php Fishing_Log_Sessions_Controller::render_notices(); ?>

	<form method="get">
		<input type="hidden" name="page" value="fishing-log-sessions" />

		<div class="fishing-log-filters">
			<label>
				<?php esc_html_e( 'From', 'pluginmataro' ); ?>
				<input type="date" name="date_from" value="<?php echo esc_attr( $f_date_from ); ?>" />
			</label>
			<label>
				<?php esc_html_e( 'To', 'pluginmataro' ); ?>
				<input type="date" name="date_to" value="<?php echo esc_attr( $f_date_to ); ?>" />
			</label>
			<label>
				<?php esc_html_e( 'Location', 'pluginmataro' ); ?>
				<select name="location_id">
					<option value="0"><?php esc_html_e( 'All', 'pluginmataro' ); ?></option>
					<?php foreach ( $locations as $loc ) : ?>
						<option value="<?php echo absint( $loc->id ); ?>" <?php selected( $f_location_id, $loc->id ); ?>>
							<?php echo esc_html( $loc->name ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>
				<?php esc_html_e( 'Fishing Type', 'pluginmataro' ); ?>
				<select name="fishing_type_id">
					<option value="0"><?php esc_html_e( 'All', 'pluginmataro' ); ?></option>
					<?php foreach ( $fishing_types as $ft ) : ?>
						<option value="<?php echo absint( $ft->id ); ?>" <?php selected( $f_fishing_type, $ft->id ); ?>>
							<?php echo esc_html( $ft->name ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>
				<?php esc_html_e( 'Species', 'pluginmataro' ); ?>
				<select name="species_id">
					<option value="0"><?php esc_html_e( 'All', 'pluginmataro' ); ?></option>
					<?php foreach ( $species_list as $sp ) : ?>
						<option value="<?php echo absint( $sp->id ); ?>" <?php selected( $f_species_id, $sp->id ); ?>>
							<?php echo esc_html( $sp->name ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</label>
			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'pluginmataro' ); ?></button>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=fishing-log-sessions' ) ); ?>" class="button">
				<?php esc_html_e( 'Reset', 'pluginmataro' ); ?>
			</a>
		</div>

		<?php $list_table->display(); ?>
	</form>
</div>
