<?php

/**
 * Fired during plugin deactivation
 *
 * @link       https://github.com/row-engineering/mt
 * @since      1.0.0
 *
 * @package    Matr
 * @subpackage Matr/includes
 */

/**
 * Fired during plugin deactivation.
 *
 * This class defines all code necessary to run during the plugin's deactivation.
 *
 * @since      1.0.0
 * @package    Matr
 * @subpackage Matr/includes
 * @author     Michael Donohoe <donohoe@restofworld.org>
 */
class Matr_Deactivator {

	/**
	 * Remove translation endpoints from the rewrite rules.
	 *
	 * The endpoints are still registered during this request, so flushing here would keep them.
	 * Deleting the stored rules makes WordPress regenerate them, without the plugin, on the next request.
	 *
	 * @since    1.0.0
	 */
	public static function deactivate() {
		delete_option( 'matr_flush_rewrite_rules' );
		delete_option( 'rewrite_rules' );
	}

}
