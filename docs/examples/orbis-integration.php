<?php
/**
 * Example: Rest of World (Orbis theme) integration
 *
 * Not loaded by the plugin. This shows how a site-specific setup plugs into MT
 * through its filters. It reproduces the behaviour that used to be hard-coded
 * when this code lived in the Orbis theme. Copy it into the theme (functions.php
 * or an included file) or into a mu-plugin.
 *
 * Settings to configure in the admin (Translations):
 * - Languages:  source language "en"; enable es, pt (and others as needed)
 * - Features:   "Allow Schema updates" = Yes (Orbis applies the 'json_schema_org' filter)
 *               "About translations page" = https://restofworld.org/about/translations/
 *               "Language menu" = Yes, "Menu position" = Manual (Orbis's own JS renders the
 *               menu from row.mt; or call matr_language_menu() in the post subheader instead)
 * - Exclusions: add "Rest of World" as an excluded term
 *
 * @package Matr
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/*
	Orbis prints the attribution logo and closing disclaimer through its own
	story footer hooks, instead of MT appending them to the post content.
*/
add_action( 'after_setup_theme', function() {
	add_theme_support( 'matr-story-footer' );
} );

/*
	Dek (standfirst) is stored in an ACF field rather than the excerpt.
*/
add_filter( 'matr_post_dek', function( $dek, $post ) {
	$row_dek = get_field( 'row_dek', $post->ID );
	return ! empty( $row_dek ) ? $row_dek : $dek;
}, 10, 2 );

/*
	ACF saves after 'post_updated', so a dek-only edit would not clear the saved
	translation. Clear it when the field value actually changes.
*/
add_filter( 'acf/update_value/name=row_dek', function( $value, $post_id ) {
	if ( function_exists( 'matr_delete_translation_cache' ) && get_field( 'row_dek', $post_id, false ) !== $value ) {
		matr_delete_translation_cache( $post_id );
	}
	return $value;
}, 10, 2 );

/*
	Some stories are written in other languages first. Map the ACF language field
	(ISO 639-3, e.g. "eng") to the two-letter code MT uses ("en"). Only posts in the
	source language are machine translated.
*/
add_filter( 'matr_post_source_language', function( $code, $post ) {
	$row_language = get_field( 'row_post_language', $post->ID );
	if ( empty( $row_language ) || ! defined( 'LANGUAGES' ) || ! isset( LANGUAGES[ $row_language ] ) ) {
		return $code;
	}
	$language = LANGUAGES[ $row_language ];
	return isset( $language['code_xx'] ) ? $language['code_xx'] : $language['code'];
}, 10, 2 );

/*
	Editorial flags ('flag' taxonomy): "exclude-from-translation" blocks all
	languages, "exclude-from-translation-{language name}" blocks one.
*/
add_filter( 'matr_is_allowed', function( $is_allowed, $post, $language ) {
	if ( ! $is_allowed || ! function_exists( 'get_article_flags' ) ) {
		return $is_allowed;
	}
	$flags = (array) get_article_flags( $post->ID );
	$flag  = 'exclude-from-translation';
	if ( in_array( $flag, $flags, true ) || in_array( $flag . '-' . strtolower( $language['name'] ), $flags, true ) ) {
		return false;
	}
	return $is_allowed;
}, 10, 3 );

/*
	Don't machine translate into a language that has a human translation.
*/
add_filter( 'matr_has_human_translation', function( $has_translation, $post, $language ) {
	if ( ! function_exists( 'row_get_translation_list' ) ) {
		return $has_translation;
	}
	foreach ( row_get_translation_list( $post->ID, true ) as $article ) {
		if ( isset( $article['code_xx'] ) && $article['code_xx'] === $language['code'] ) {
			return true;
		}
	}
	return $has_translation;
}, 10, 3 );

/*
	Only translate stories published after machine translation launched.
*/
add_filter( 'matr_cutoff_date', function() {
	return ( defined( 'ROW_SITE_ENV' ) && ROW_SITE_ENV === 'DEV' ) ? '2020-01-01 12:00:01' : '2022-10-01 12:00:01';
} );

/*
	Language switcher visibility, from the ROW Extended Settings plugin.
	Note: the switcher shows only when 'row_hide_mtranslation_ui' is '1'. This matches
	the original theme code; the option name suggests the opposite, so check it.
*/
add_filter( 'matr_show_ui', function( $show ) {
	if ( function_exists( 'row_ext_settings' ) ) {
		$extended_settings = row_ext_settings();
		return isset( $extended_settings['row_hide_mtranslation_ui'] ) && $extended_settings['row_hide_mtranslation_ui'] === '1';
	}
	return $show;
} );

/*
	Orbis JS reads translation data from its own global (row.mt) rather than window.matrTranslations.
*/
add_filter( 'row_js_var', function( $row ) {
	$row['mt'] = function_exists( 'matr_get_ui_data' ) ? matr_get_ui_data() : false;
	return $row;
}, 20 );
