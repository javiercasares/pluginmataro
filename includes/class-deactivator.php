<?php
/**
 * Plugin deactivation handler.
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fishing_Log_Deactivator
 *
 * Runs on plugin deactivation. Data is intentionally preserved on deactivation;
 * removal is handled only via uninstall.php when the user opts in.
 */
class Fishing_Log_Deactivator {

	/**
	 * Run on plugin deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		// No cleanup on deactivation. Data is preserved.
	}
}
