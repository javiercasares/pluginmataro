<?php
/**
 * Species list view.
 *
 * Available variables:
 *   $list_table Fishing_Log_Species_List_Table  Prepared list table instance.
 *   $add_url    string                           URL for the Add New button.
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Species', 'pluginmataro' ); ?></h1>
	<a href="<?php echo esc_url( $add_url ); ?>" class="page-title-action">
		<?php esc_html_e( 'Add New', 'pluginmataro' ); ?>
	</a>

	<?php Fishing_Log_Species_Controller::render_notices(); ?>

	<form method="get">
		<input type="hidden" name="page" value="fishing-log-species" />
		<?php $list_table->display(); ?>
	</form>
</div>
