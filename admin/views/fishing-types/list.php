<?php
/**
 * Fishing types list view.
 *
 * Available variables:
 *   $list_table Fishing_Log_Fishing_Types_List_Table
 *   $add_url    string
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Fishing Types', 'pluginmataro' ); ?></h1>
	<a href="<?php echo esc_url( $add_url ); ?>" class="page-title-action">
		<?php esc_html_e( 'Add New', 'pluginmataro' ); ?>
	</a>

	<?php Fishing_Log_Fishing_Types_Controller::render_notices(); ?>

	<form method="get">
		<input type="hidden" name="page" value="fishing-log-fishing-types" />
		<?php $list_table->display(); ?>
	</form>
</div>
