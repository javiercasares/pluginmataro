<?php
/**
 * Gear categories list view.
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Gear Categories', 'pluginmataro' ); ?></h1>
	<a href="<?php echo esc_url( $add_url ); ?>" class="page-title-action">
		<?php esc_html_e( 'Add New', 'pluginmataro' ); ?>
	</a>

	<?php Fishing_Log_Gear_Categories_Controller::render_notices(); ?>

	<form method="get">
		<input type="hidden" name="page" value="fishing-log-gear-categories" />
		<?php $list_table->display(); ?>
	</form>
</div>
