<?php
/**
 * Locations list view.
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Locations', 'pluginmataro' ); ?></h1>
	<a href="<?php echo esc_url( $add_url ); ?>" class="page-title-action">
		<?php esc_html_e( 'Add New', 'pluginmataro' ); ?>
	</a>

	<?php Fishing_Log_Locations_Controller::render_notices(); ?>

	<form method="get">
		<input type="hidden" name="page" value="fishing-log-locations" />
		<?php $list_table->display(); ?>
	</form>
</div>
