<?php

/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              https://github.com/row-engineering/mt
 * @since             1.0.0
 * @package           Matr
 *
 * @wordpress-plugin
 * Plugin Name:       Machine Translation
 * Plugin URI:        https://github.com/row-engineering/mt
 * Description:       Machine translation of posts into multiple languages, for news sites.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Michael Donohoe
 * Author URI:        https://github.com/donohoe/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       matr
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Current plugin version. Uses SemVer (https://semver.org); 0.x while the hooks may still change.
 */
define( 'MATR_VERSION', '0.1.0' );

/**
 * Plugin basename, e.g. "mt/mt.php".
 */
define( 'MATR_BASENAME', plugin_basename( __FILE__ ) );


define( 'MATR_PATH', plugin_dir_path(__FILE__) );

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-matr-activator.php
 */
function activate_matr() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-matr-activator.php';
	Matr_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-matr-deactivator.php
 */
function deactivate_matr() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-matr-deactivator.php';
	Matr_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'activate_matr' );
register_deactivation_hook( __FILE__, 'deactivate_matr' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path( __FILE__ ) . 'includes/class-matr.php';

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function run_matr() {

	$plugin = new Matr();
	$plugin->run();

}
run_matr();
