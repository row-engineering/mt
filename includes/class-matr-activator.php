<?php

/**
 * Fired during plugin activation
 *
 * @link       https://github.com/row-engineering/mt
 * @since      1.0.0
 *
 * @package    Matr
 * @subpackage Matr/includes
 */

/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @since      1.0.0
 * @package    Matr
 * @subpackage Matr/includes
 * @author     Michael Donohoe <donohoe@restofworld.org>
 */
class Matr_Activator {

	/**
	 * Rebuild rewrite rules on the next request, once translation endpoints are registered.
	 *
	 * @since    1.0.0
	 */
	public static function activate() {
		update_option( 'matr_flush_rewrite_rules', 1, false );
	}

}
