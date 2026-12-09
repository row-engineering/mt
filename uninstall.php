<?php

/**
 * Fired when the plugin is deleted (not deactivated).
 *
 * Removes the plugin's settings (including the API key), transients and translation locks
 * on every site, and the saved translation files.
 *
 * @link       https://github.com/row-engineering/mt
 * @since      1.0.0
 *
 * @package    Matr
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/*
	Settings ('matr_*', including the API key and translation locks) and saved translations
	held in transients ('translation_b_*'), for the current site.
*/
function matr_uninstall_site() {
	global $wpdb;
	$wpdb->query( $wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( 'matr_' ) . '%',
		$wpdb->esc_like( '_transient_translation_b_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_translation_b_' ) . '%'
	) );
	// Transients in a persistent object cache aren't in the options table; they expire within a week
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $matr_site_id ) {
		switch_to_blog( $matr_site_id );
		matr_uninstall_site();
		restore_current_blog();
	}
} else {
	matr_uninstall_site();
}

/*
	Saved translation files. MATR_TRANSLATION_PATH may be set in wp-config.php to any folder, so
	only the plugin's own files are deleted ({language}/{year}/*.json, and the empty index.html
	in each of those folders), then folders once empty.
	Nothing else in the folder is touched.
*/
$matr_root = defined( 'MATR_TRANSLATION_PATH' ) ? MATR_TRANSLATION_PATH : WP_CONTENT_DIR . '/translation';
$matr_root = realpath( $matr_root );
if ( $matr_root && is_dir( $matr_root ) ) {
	foreach ( (array) glob( $matr_root . '/*/*/*.json' ) as $matr_file ) {
		$matr_path = realpath( $matr_file );
		if ( $matr_path && strpos( $matr_path, $matr_root . DIRECTORY_SEPARATOR ) === 0 && is_file( $matr_path ) ) {
			wp_delete_file( $matr_path );
		}
	}
	foreach ( array_merge( array( $matr_root ), (array) glob( $matr_root . '/*', GLOB_ONLYDIR ), (array) glob( $matr_root . '/*/*', GLOB_ONLYDIR ) ) as $matr_dir ) {
		$matr_index = $matr_dir . '/index.html';
		if ( is_file( $matr_index ) && filesize( $matr_index ) === 0 ) {
			wp_delete_file( $matr_index );
		}
	}
	foreach ( (array) glob( $matr_root . '/*/*', GLOB_ONLYDIR ) as $matr_dir ) {
		@rmdir( $matr_dir ); // Only succeeds when empty
	}
	foreach ( (array) glob( $matr_root . '/*', GLOB_ONLYDIR ) as $matr_dir ) {
		@rmdir( $matr_dir );
	}
	// .DS_Store and the like would keep it; leave it then
	@rmdir( $matr_root );
}
