<?php

/**
 * The public-facing functionality of the plugin.
 *
 * @link       https://github.com/row-engineering/mt
 * @since      1.0.0
 *
 * @package    Matr
 * @subpackage Matr/public
 */

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the public-facing stylesheet and JavaScript.
 *
 * @package    Matr
 * @subpackage Matr/public
 * @author     Michael Donohoe <donohoe@restofworld.org>
 */
class Matr_Public {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	private $language;
	private $translation;
	private $api_key;
	private $service_provider;

	private $post_id;
	private $post_title;
	private $post_name;
	private $post_url;

	/**
	 * Instance used by the public helper functions (matr_get_ui_data() etc.)
	 */
	public static $instance = null;
	
	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of the plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;
		$this->api_key = $this->get_api_key();
		$this->service_provider = $this->get_service_provider();

		$this->translation = false;
		$this->language    = false;

		$this->post_id     = false;
		$this->post_title  = '';
		$this->post_name   = '';
		$this->post_url    = '';

		self::$instance = $this;
	}

	private function get_api_key(){
		// A key defined in wp-config.php takes precedence over the stored option
		$matr_service_api_key = (defined( 'MATR_GOOGLE_API_KEY' ) && MATR_GOOGLE_API_KEY) ? MATR_GOOGLE_API_KEY : get_option( 'matr_service_api_key' );
		if (empty($matr_service_api_key)) {
			$this->api_key = '';
		} else {
			$this->api_key = $matr_service_api_key;
		}
		return $this->api_key;
	}

	private function get_service_provider(){
		$matr_service_provider = get_option( 'matr_service_vendor' );
		if (!empty($matr_service_provider) && isset($matr_service_provider[0])) {
			$this->service_provider = $matr_service_provider[0];
		} else {
			$this->service_provider = '';
		}
		return $this->service_provider;
	}

	/**
	 * Register the stylesheets for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in Matr_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Matr_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		// Only translated pages show disclaimers and attribution
		if ($this->language !== false) {
			wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/matr-public.css', array(), $this->version, 'all' );
		}

	}

	/**
	 * Register the JavaScript for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in Matr_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Matr_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 * 
		 */

		$data = $this->get_ui_data();
		if ($data === false) {
			return;
		}

		// The language menu is styled on original pages too
		if ($this->language === false) {
			wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/matr-public.css', array(), $this->version, 'all' );
		}

		wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/matr-public.js', array(), $this->version, true );
		wp_add_inline_script( $this->plugin_name, 'window.matrTranslations = ' . wp_json_encode( $data ) . ';', 'before' );

	}

	/**
     * Add a endpoints for translation languages
	 * 
     * Adding an endpoint creates extra rewrite rules for each of the matching places specified by the provided bitmask. A new query var with the same name as the endpoint will also be created.
     * Allow for the langauge-code appended to post URL to direct to a translated version
     * /{year}/{slug}/{language-code}/
	 * 
	 * @since    1.0.0
	*/
	public function add_translation_endpoints() {
		foreach($this->get_enabled_languages() as $lang) {
			add_rewrite_endpoint( $lang['code'], EP_PERMALINK );
		}
	} 

	/**
	 * Languages that are both enabled in settings and configured in MATR_LANGUAGES
	 * (which supplies the disclaimer text). Only these get endpoints and API calls.
	 *
	 * @since    1.0.0
	 */
	public function get_enabled_languages() {
		$enabled = get_option( 'matr_enabled_languages' );
		if ( empty( $enabled ) || ! is_string( $enabled ) ) {
			return array();
		}
		$codes = array_map( 'trim', explode( ',', $enabled ) );
		// Never translate into the language posts are written in
		$codes = array_diff( $codes, array( $this->get_source_language() ) );

		/*
			Languages in the reader's menu (Languages > In menu). Once saved, this decides 'public';
			before that, each definition's own 'public' default applies.
		*/
		$menu = get_option( 'matr_menu_languages', false );
		$menu = ($menu !== false) ? array_map( 'trim', explode( ',', (string) $menu ) ) : null;

		$languages = array();
		foreach ($codes as $code) {
			$language = $this->get_language( $code );
			if ($language !== false) {
				if ($menu !== null) {
					$language['public'] = in_array( (string) $code, $menu, true );
				}
				$languages[ $code ] = $language;
			}
		}
		return $languages;
	}

	/**
	 * A language's definition: its own (MATR_LANGUAGES / 'matr_languages'), or a generic one
	 * for any other language Google supports. False if neither.
	 *
	 * @since    1.0.0
	 */
	public function get_language( $code ) {
		$languages = $this->get_languages();
		if (isset( $languages[ $code ] )) {
			return $languages[ $code ];
		}

		$google = self::get_google_languages();
		if (!isset( $google[ $code ] )) {
			return false;
		}
		return $this->get_fallback_language( $code, $google[ $code ] );
	}

	/**
	 * Generic definition for a language without its own disclaimer text. The text is the
	 * English entry's (or built-in English), marked as English so it is announced correctly.
	 *
	 * @since    1.0.0
	 */
	private function get_fallback_language( $code, $name ) {
		$languages = $this->get_languages();
		$text = isset( $languages['en']['text'] ) ? $languages['en']['text'] : array(
			'translated'        => 'Translated',
			'disclaimer_before' => array(
				'This _LINK_ORIGINAL_article_LINK_END_ has been translated for your convenience using Google Translate. No automated translation is perfect, nor is it intended to replace human translators. _LINK_ABOUT_Learn more_LINK_END_ &raquo;'
			),
			'disclaimer_after'  => array(
				'Translations are provided as a service to our readers. We understand there may be issues with the accuracy, reliability, or correctness of any translation from the original language.',
				'The original story can be found _LINK_ORIGINAL_here_LINK_END_. If you have questions about the accuracy of the information in this translation, please refer to the _LINK_ORIGINAL_original story_LINK_END_.'
			),
		);

		// Menu labels must be in the language itself; the browser supplies its own name instead
		unset( $text['label'], $text['label_long'], $text['translate'] );

		$language = array(
			'code'       => $code,
			'name'       => $name,
			'name_local' => $name,
			'public'     => true,
			'fallback'   => true,
			'text_lang'  => 'en',
			'text'       => $text,
		);
		/*	Allow Hook */
		return apply_filters( 'matr_fallback_language', $language, $code );
	}

	/**
	 * Whether a language is written right to left. A language definition can set 'dir' => 'rtl'|'ltr'.
	 *
	 * @since    1.0.0
	 */
	public static function is_rtl_language( $code, $language = null ) {
		if (is_array( $language ) && !empty( $language['dir'] )) {
			return $language['dir'] === 'rtl';
		}
		$base = strtolower( strtok( (string) $code, '-' ) );
		// Google Translate languages written right to left
		$rtl = array( 'ar', 'ckb', 'dv', 'fa', 'he', 'iw', 'ps', 'sd', 'ug', 'ur', 'yi' );
		/*	Allow Hook */
		return in_array( $base, (array) apply_filters( 'matr_rtl_languages', $rtl ), true );
	}

	/**
	 * Languages supported by Google Translate v2 (data/google_v2_lang_support.json), as
	 * code => English name. Alternate codes (e.g. "iw" for Hebrew) are included in $aliases
	 * as alternate => code.
	 *
	 * @since    1.0.0
	 */
	public static function get_google_languages( &$aliases = null ) {
		static $languages = null, $alternates = array();
		if ($languages === null) {
			$languages = array();
			$file = MATR_PATH . 'data/google_v2_lang_support.json';
			$json = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
			foreach ((isset( $json['languages'] ) ? $json['languages'] : array()) as $language) {
				$codes = explode( ',', $language[1] );
				$languages[ $codes[0] ] = $language[0];
				foreach ($codes as $alt) {
					$alternates[ strtolower( $alt ) ] = $codes[0];
				}
			}
		}
		$aliases = $alternates;
		return $languages;
	}

	/**
	 * All configured languages (code, names, disclaimer text), keyed by language code.
	 *
	 * @since    1.0.0
	 */
	public function get_languages() {
		$languages = defined( 'MATR_LANGUAGES' ) ? MATR_LANGUAGES : array();
		/*	Allow Hook */
		return (array) apply_filters( 'matr_languages', $languages );
	}

	/**
	 * The language posts are written in, and translated from (Settings > Languages > Source language).
	 *
	 * @since    1.0.0
	 */
	public function get_source_language() {
		$code = get_option( 'matr_language_primary' );
		return (is_string( $code ) && $code !== '') ? $code : self::get_default_source_language();
	}

	/**
	 * Source language to use when none is saved: the site language (Settings > General) if
	 * Google supports it, otherwise English. E.g. es_ES -> es, pt_BR -> pt, zh_TW -> zh-TW.
	 *
	 * @since    1.0.0
	 */
	public static function get_default_source_language() {
		static $default = null;
		if ($default !== null) {
			return $default;
		}

		$parts  = explode( '_', (string) get_locale() );
		$lang   = strtolower( $parts[0] );
		$region = isset( $parts[1] ) ? strtoupper( $parts[1] ) : '';

		// WordPress locales whose Google code differs
		$aliases = array(
			'zh_TW' => 'zh-TW',
			'zh_HK' => 'zh-TW',
			'nb'    => 'no',
			'nn'    => 'no',
		);
		$candidates = array_filter( array(
			isset( $aliases[ "{$lang}_{$region}" ] ) ? $aliases[ "{$lang}_{$region}" ] : '',
			isset( $aliases[ $lang ] ) ? $aliases[ $lang ] : '',
			$region !== '' ? "{$lang}-{$region}" : '',
			$lang,
		) );

		// Google codes (and their alternates, e.g. "he,iw") mapped to the code we use, the first one
		self::get_google_languages( $supported );

		$default = 'en';
		foreach ($candidates as $candidate) {
			if (isset( $supported[ strtolower( $candidate ) ] )) {
				$default = $supported[ strtolower( $candidate ) ];
				break;
			}
		}

		/*	Allow Hook */
		$default = (string) apply_filters( 'matr_default_source_language', $default );
		return $default;
	}

	/**
	 * The language a specific post is written in. Only posts written in the source language
	 * are machine translated. Sites that publish in several languages can supply it per post.
	 *
	 * @since    1.0.0
	 */
	public function get_post_source_language( $post ) {
		$default = $this->get_source_language();
		/*	Allow Hook */
		$code = apply_filters( 'matr_post_source_language', $default, $post );
		return (is_string( $code ) && $code !== '') ? $code : $default;
	}

	private function is_service_enabled() {
		$status = get_option( 'matr_service_status' );
		return !empty($status) && $status[0] === 'enabled';
	}

	/**
	 * Where the language menu goes: 'above' the content, 'after_1' or 'after_2' paragraphs,
	 * or 'manual' (the theme calls matr_language_menu()).
	 *
	 * @since    1.0.0
	 */
	public static function get_menu_position() {
		$position = (array) get_option( 'matr_menu_position', array( 'above' ) );
		$position = isset( $position[0] ) ? $position[0] : 'above';
		return in_array( $position, array( 'above', 'after_1', 'after_2', 'manual' ), true ) ? $position : 'above';
	}

	private $menu_rendered = false;

	/**
	 * Placeholder the language menu script renders into. Printed once per page.
	 *
	 * @since    1.0.0
	 */
	public function get_language_menu_html( $position = '' ) {
		if ($this->menu_rendered || $this->get_ui_data() === false) {
			return '';
		}
		$this->menu_rendered = true;
		$position = $position !== '' ? $position : self::get_menu_position();
		return '<div class="matr-language-menu matr-language-menu--' . esc_attr( $position ) . '"></div>';
	}

	/*
		Add the language menu to the post content, unless the theme places it (manual).
		Hooked at priority 20 for 'after_N' (after blocks and paragraphs are rendered) and 96
		for 'above' (so it sits above the opening disclaimer, added at 95).
	*/
	public function add_language_menu_to_content( $content ) {
		$position = self::get_menu_position();
		if ($position === 'manual' || !is_singular( 'post' ) || !in_the_loop() || !is_main_query() || get_the_ID() !== get_queried_object_id()) {
			return $content;
		}

		$menu = $this->get_language_menu_html( $position );
		if ($menu === '') {
			return $content;
		}

		if ($position === 'above') {
			return $menu . $content;
		}

		// After the Nth top-level paragraph (not one inside a figure, quote, list, column...); at the end if shorter
		$paragraphs = (int) substr( $position, -1 );
		$containers = 'figure|blockquote|div|ul|ol|li|table|aside|section|details|figcaption';
		preg_match_all( '#<(/?)(' . $containers . ')\b[^>]*>|</p>#i', $content, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
		$depth = 0;
		$count = 0;
		foreach ($tags as $tag) {
			if (strtolower( $tag[0][0] ) === '</p>') {
				if ($depth === 0 && ++$count === $paragraphs) {
					$offset = $tag[0][1] + 4;
					return substr( $content, 0, $offset ) . "\n" . $menu . substr( $content, $offset );
				}
			} elseif (substr( $tag[0][0], -2 ) !== '/>') {
				$depth = max( 0, $depth + ($tag[1][0] === '/' ? -1 : 1) );
			}
		}
		return $content . $menu;
	}

	/**
	 * Data for a language switcher on single posts: the current language, and which
	 * translations are available. Printed as window.matrTranslations, and returned by
	 * matr_get_ui_data() for themes that pass it to their own JS.
	 *
	 * Returns false when there is nothing to show.
	 *
	 * @since    1.0.0
	*/
	public function get_ui_data() {

		if (!is_singular('post') || !$this->is_service_enabled()) {
			return false;
		}

		$post = get_queried_object();
		if (!($post instanceof WP_Post)) {
			return false;
		}

		$show_ui = in_array( 'top', (array) get_option( 'matr_enable_ui', array() ), true );
		/*	Allow Hook */
		if (!apply_filters( 'matr_show_ui', $show_ui, $post )) {
			return false;
		}

		$post_language = $this->get_post_source_language( $post );
		$available = false;

		// Posts not written in the source language are not machine translated
		if ($post_language === $this->get_source_language()) {
			$available = array();
			foreach($this->get_enabled_languages() as $lang) {
				if (!empty($lang['public']) && $this->is_allowed( $post, $lang )) {
					$available[] = $lang['code'];
				}
			}
			if (empty($available) && $this->language === false) {
				return false;
			}
		}

		$data = array(
			'current'   => ($this->language !== false) ? $this->language['code'] : $post_language,
			'available' => $available
		);

		// What the language menu needs: links, labels in each language, attribution
		if (is_array( $available )) {
			$source = $this->get_source_language();
			$source_language = $this->get_language( $source );
			$data['source']    = $source;
			$data['original']  = $this->get_original_url( $post );
			$data['translate'] = !empty( $source_language['text']['translate'] ) ? $source_language['text']['translate'] : 'Translate';
			$data['urls']      = array();
			$data['labels']    = array();
			foreach (array_unique( array_merge( $available, array( $source ) ) ) as $code) {
				if ($code !== $source) {
					$data['urls'][ $code ] = $this->get_translation_url( $post, $code );
				}
				$language = $this->get_language( $code );
				$data['labels'][ $code ] = array(
					'label'      => !empty( $language['text']['label'] ) ? $language['text']['label'] : '',
					'label_long' => !empty( $language['text']['label_long'] ) ? $language['text']['label_long'] : '',
				);
			}
			$data['attribution'] = array(
				'light' => plugin_dir_url( dirname( __FILE__ ) ) . 'assets/attribution/color-multiline.png',
				'dark'  => plugin_dir_url( dirname( __FILE__ ) ) . 'assets/attribution/white-regular@2x.png',
			);
		}

		/*	Allow Hook */
		return apply_filters( 'matr_ui_data', $data, $post );
	}

	/*
		Generate all translation text ahead of being needed later in the Post
	*/
	public function prep_for_translation( ) {

		if (is_home() || is_front_page()) {
			return;
		}

		// Don't run if we have not chosen a vendor or an API key
		// $should_redirect = (empty($this->api_key) || empty($this->api_key)) ? true : false;
		// if ($should_redirect) {
		// 	return;
		// }

		global $post;

		if (!isset($post)) {
			return;
		}

		if ($post->ID === get_the_ID()) {

			global $wp_query;

			foreach($this->get_enabled_languages() as $language) {

				if (isset( $wp_query->query_vars[ $language['code'] ] )) {

					$is_allowed = $this->is_allowed( $post, $language );
					if ($is_allowed) {

						$this->post_id     = $post->ID;
						$this->post_name   = $post->post_name;
						$this->post_title  = $post->post_title;
						$this->post_url    = get_permalink( $post->ID );
						$this->language    = $language;

						$this->translation = $this->get_translation( $language );

						/*
							No translation available (API failure, or another request is
							already translating this post). Send the reader to the original
							rather than serve, and let caches store, an empty page.
						*/
						if (empty($this->translation['content'])) {
							nocache_headers();
							wp_safe_redirect( $this->post_url, 302 );
							exit;
						}

						$this->add_translation_filters();
						$this->add_seo_framework_filters();

					}  else {
						wp_safe_redirect( get_permalink() ); // Redirect to original post
						exit;
					}

					break;

				}
			}
		}
	}

	/*
		Filters
		We don't need to add these until we know this is an individual post
	*/
	public function add_translation_filters() {
		add_filter( 'language_attributes', array( $this, 'set_html_lang_attribute' ), 20, 2 );
		add_filter( 'wp_head',             array( $this, 'add_machine_translated_link_tags' ), 10, 2 );
		add_filter( 'body_class',          array( $this, 'add_language_body_class' ), 10, 2 );
		add_filter( 'document_title_parts', array( $this, 'set_document_title' ) );

		add_filter( 'post_link',           array( $this, 'update_post_link' ) );
		add_filter( 'the_title',           array( $this, 'get_translated_title' ), 10, 2);
		add_filter( 'the_dek',             array( $this, 'get_translated_dek' ) );
		add_filter( 'get_the_excerpt',     array( $this, 'get_translated_excerpt' ), 20, 2 );
		// Must run before WP_Embed::autoembed (priority 8) so translated embeds are processed
		add_filter( 'the_content',         array( $this, 'get_translated_content' ), 5 );
		add_filter( 'the_content',         array( $this, 'add_disclaimer_before' ), 95 );

		/*
			Footer attribution and disclaimer. By default appended to the post content.
			Themes with dedicated hooks declare add_theme_support( 'matr-story-footer' ) and
			call do_action( 'story_footer_before' ) / do_action( 'story_footer_after' ).
		*/
		if (current_theme_supports( 'matr-story-footer' )) {
			add_action( 'story_footer_before', array( $this, 'prepend_google_logo' ), 10, 0 );
			add_action( 'story_footer_after',  array( $this, 'add_disclaimer_after' ), 10, 0 );
		} else {
			add_filter( 'the_content',         array( $this, 'append_footer_to_content' ), 96 );
		}

		/*
			Optional integration points, used only if the theme provides them:
			'the_html_class' (class on <html>), 'the_dek' (standfirst), 'json_schema_org' (schema graph).
		*/
		add_filter( 'the_html_class',      array( $this, 'set_html_class' ), 20, 2 );
		if (in_array( 'top', (array) get_option( 'matr_enable_schema', array() ), true )) {
			add_filter( 'json_schema_org', array( $this, 'update_schema_org' ) );
		}
	}

	/*
		<title> for themes without an SEO plugin
	*/
	public function set_document_title( $parts ) {
		if ($this->post_id === get_queried_object_id() && !empty($this->translation['title'])) {
			$parts['title'] = wp_strip_all_tags( $this->translation['title'] );
		}
		return $parts;
	}

	/*
	 * set_html_lang_attribute
	 * 
	 * Modify HTML language code
	 * https://cloud.google.com/translate/markup
	*/
	public function set_html_lang_attribute( $output, $doctype ) {
		if ($this->post_id === get_the_ID()) {
			if ($this->language !== false) {
				$language_code = $this->language['code'];
				$source = $this->get_source_language();
				// Always explicit: the site's own direction may differ (an Arabic site translated into English)
				$dir    = self::is_rtl_language( $language_code, $this->language ) ? 'rtl' : 'ltr';
				$output = 'lang="' . esc_attr( "{$language_code}-x-mtfrom-{$source}" ) . '" dir="' . $dir . '" translate="no"';
			}
		}
		return $output;
	}

	/*
	Modify HTML Tag class to disable Google Translate in Chrome browser
	*/
	public function set_html_class( $classes = '' ) {
		if ($this->post_id === get_the_ID()) {
			if ($this->language !== false) {
				$classes .= ' notranslate';
			}
		}

		return trim($classes);
	}

	/*
	Add LINK tag as per Google's guidance.
	Suppress Chrome's prompt to translate

	https://cloud.google.com/translate/markup
	https://stackoverflow.com/questions/12238396/
	*/
	public function add_machine_translated_link_tags() {
		if ($this->post_id === get_the_ID() && $this->language !== false) {
			$language_code = $this->language['code'];
			print "\n<link rel=\"alternate machine-translated-from\" hreflang=\"" . esc_attr( $this->get_source_language() ) . "\" href=\"" . esc_url( $this->post_url ) . "\" />";
			print "\n<meta name=\"google\" content=\"notranslate\" />\n";
		}
	}


	/*
		Update the Schema.org inline JSON within the page

		https://schema.org/translationOfWork
		https://validator.schema.org/
	*/
	public function update_schema_org( $schema ) {

		if ($this->post_id === get_the_ID()) {
			if ($this->language !== false) {

				$l = count($schema["@graph"]);
				for ($i=0; $i<$l; $i++){
					$graph = $schema["@graph"][$i];

					if ( $graph["@type"] === 'NewsArticle') {

						$original_NewsArticle = $graph;
						$original_NewsArticle['url'] = $this->post_url;
						unset($original_NewsArticle['mainEntityOfPage']);

						$creativeWork = array(
							"@type"    => 'NewsArticle',
							"mainEntityOfPage" => array(
								"@type" => "WebPage",
								"@id"   => get_permalink(),
							),
							"url"            => get_permalink(),
							"identifier"     => $this->post_id . '_' . $this->language['code'],
							"headline"       => mb_substr( trim( wp_strip_all_tags( strip_shortcodes( $this->translation['title'] ), true ) ), 0, 110 ),
							"datePublished"  => get_the_time( 'c', $this->post_id ),
							"dateModified"   => get_the_modified_time( 'c', $this->post_id ),
							"inLanguage"     => $this->language['code'],
							"isAccessibleForFree" => true,
							'translationOfWork' => $original_NewsArticle
						);

						$schema["@graph"][$i] = $creativeWork;
						break;
					}
				}
			}
		}
		return $schema;
	}


	/*
		Frontend
	*/

	/*
		Add classes to BODY
		Adds 2 classes, to signify a machine translated article, and indicate language used.
	*/
	public function add_language_body_class( $classes ) {
		if ($this->post_id === get_the_ID()) {
			if ($this->language !== false) {
				// e.g. "translation-auto-spanish", "translation-auto-chinese-traditional"
				$classes[] = 'translation-auto';
				$classes[] = 'translation-auto-' . sanitize_html_class( sanitize_title( $this->language['name'] ) );
			}
		}
		return $classes;
	}


	/*
		Modify references to URL (OpenGraph) to reflect the language-based version
	*/
	public function update_post_link( $post_url ) {
		if ($this->post_id === get_the_ID()) {
			if ($this->language !== false && $this->post_url === $post_url) {
				$post_url = $this->build_translation_url( $post_url, $this->language['code'] );
			}
		}
		return $post_url;
	}

	/*
		Translation URL for a post: the permalink plus the language endpoint, following the
		site's trailing-slash convention ("/story/es" or "/story/es/").
		Returns false with plain permalinks (?p=123), where endpoints are not available.
	*/
	public function get_translation_url( $post, $language_code ) {
		$post = get_post( $post );
		if (!$post || !get_option( 'permalink_structure' )) {
			return false;
		}
		return $this->build_translation_url( $this->get_original_url( $post ), $language_code );
	}

	/*
		The post's own permalink. On a translation, get_permalink() is filtered to the
		translation URL (for canonical / og:url), so use the URL saved before that filter.
	*/
	public function get_original_url( $post ) {
		$post = get_post( $post );
		if ($post && $this->language !== false && (int) $post->ID === $this->post_id && $this->post_url !== '') {
			return $this->post_url;
		}
		return $post ? get_permalink( $post ) : '';
	}

	private function build_translation_url( $permalink, $language_code ) {
		$query = '';
		if (($pos = strpos( $permalink, '?' )) !== false) {
			$query     = substr( $permalink, $pos );
			$permalink = substr( $permalink, 0, $pos );
		}
		return user_trailingslashit( trailingslashit( $permalink ) . $language_code, 'single' ) . $query;
	}


	/*  SEO  */

	/*
		Modify <TITLE> tag
		This ignores usual logic on regular Posts (where you can set different text).
		Relies entitely on translations of Display Headline.
	*/
	public function get_translated_title_tag($title, $args){
		$title = $this->get_translated_title( $title, get_the_ID() );
		return $title;
	}

	/*
	SEO Framework Plugin over-rides
	https://kb.theseoframework.com/kb/filter-reference-for-the-seo-framework/
	*/
	public function add_seo_framework_filters() {
		add_filter( 'the_seo_framework_title_from_custom_field',   array( $this, 'get_translated_title_tag' ),      1, 2);
		add_filter( 'the_seo_framework_twittertitle_output',       array( $this, 'get_translated_title_prefixed' ), 1, 2);
		add_filter( 'the_seo_framework_ogtitle_output',            array( $this, 'get_translated_title_prefixed' ), 1, 2);

		add_filter( 'the_seo_framework_custom_field_description',  array( $this, 'get_translated_description_tag' ), 10, 2);
		add_filter( 'the_seo_framework_ogdescription_output',      array( $this, 'get_translated_description_tag' ), 10, 2);
		add_filter( 'the_seo_framework_twitterdescription_output', array( $this, 'get_translated_description_tag' ), 10, 2);
	}

	public function get_translated_title_prefixed($title, $id){
		$prefix = 'Translated';
		if (isset($this->language['text'])) {
			$prefix = $this->language['text']['translated'];
		}
		return wp_strip_all_tags( "[$prefix] {$this->translation['title']}" );
	}

	/*
	Modify description

	For META description, OpenGraph, and Twitter
	This ignores usual logic on regular Posts (where you can set different text for each)
	Relies entitely on translations of Display Headline and the Dek.
	*/
	public function get_translated_description_tag( $description, $id ){
		$description = $this->get_translated_dek( $description );
		return $description;
	}


	/*
		Can this post be machine translated into this language?

		Checked in order: publish status (not overridable), the post is written in the
		source language, age cutoff, plugin exclusions, an existing human translation,
		and finally the 'matr_is_allowed' filter for site-specific rules (e.g. editorial flags).
	*/

	private function is_allowed( $post, $language ) {

		/*
			Posts only: other post types share the endpoint (EP_PERMALINK), but saved translations
			are keyed by slug and cleared for posts only. Never translate drafts, private, scheduled
			or password-protected posts. Not filterable.
		*/
		if ($post->post_type !== 'post' || get_post_status( $post ) !== 'publish' || !empty($post->post_password)) {
			return false;
		}

		$is_allowed = true;

		if ($this->get_post_source_language( $post ) !== $this->get_source_language()) {
			$is_allowed = false;
		}

		if ($is_allowed && ($this->restrict_by_age( $post ) || $this->is_excluded( $post ))) {
			$is_allowed = false;
		}

		/*	Allow Hook: a human translation in this language exists, so don't machine translate */
		if ($is_allowed && apply_filters( 'matr_has_human_translation', false, $post, $language )) {
			$is_allowed = false;
		}

		/*	Allow Hook */
		return (bool) apply_filters( 'matr_is_allowed', $is_allowed, $post, $language );
	}

	/*
	Exclusions set in the plugin settings: specific posts, or posts with the excluded tag
	*/
	private function is_excluded( $post ) {

		$excluded_posts = get_option( 'matr_excluded_posts' );
		if (!empty($excluded_posts)) {
			$ids = array_map( 'absint', explode( ',', $excluded_posts ) );
			if (in_array( (int) $post->ID, $ids, true )) {
				return true;
			}
		}

		$excluded_tag_id = absint( get_option( 'matr_excluded_tag_id' ) );
		if ($excluded_tag_id && has_tag( $excluded_tag_id, $post )) {
			return true;
		}

		return false;
	}

	/*
	Posts published before the cutoff are not translated. No cutoff by default.
	*/
	public function restrict_by_age( $post ) {
		/*	Allow Hook, e.g. '2022-10-01 12:00:01' */
		$cutoff_date = apply_filters( 'matr_cutoff_date', '' );
		if (!empty($cutoff_date) && strtotime($post->post_date) < strtotime($cutoff_date)) {
			return true;
		}
		return false;
	}

/* Dealing with COntent */

	/*	Article Content: Title & Dek */

	public function get_translated_dek( $dek ) {
		if ($this->translation) {
			if (!empty($this->translation['dek'])) {
				$dek = wp_kses_post( $this->translation['dek'] );
			}
		}
		return $dek;
	}

	/*
		Translated excerpt, for themes that show the excerpt as the dek.
		Only replaces an explicit excerpt on the translated post itself.
	*/
	public function get_translated_excerpt( $excerpt, $post = null ) {
		if ($post && (int) $post->ID === $this->post_id && !empty($post->post_excerpt)) {
			$excerpt = $this->get_translated_dek( $excerpt );
		}
		return $excerpt;
	}

	public function get_translated_title( $title, $id = 0 ) {
		/*
			Only the translated post's own title. Compare with the post being titled, not
			get_the_ID(): recirculation modules often call get_the_title( $other ) without
			setup_postdata(), while the global post is still the translated one.
		*/
		if ($this->post_id !== false && (int) $id === $this->post_id) {
			if ($this->translation) {
				if (!empty($this->translation['title'])) {
					$title = wp_kses_post( $this->translation['title'] );
				}
			}
		}
		return $title;
	}

	/*	Article Content: Story Blocks */

	/*
		HTML allowed in translated content: standard post HTML, plus iframes so rendered
		embeds survive. Translations are third-party output, so they are always filtered,
		even when the original author has unfiltered_html.
	*/
	private function get_allowed_html() {
		$allowed = wp_kses_allowed_html( 'post' );
		$allowed['iframe'] = array(
			'src'             => true,
			'title'           => true,
			'width'           => true,
			'height'          => true,
			'frameborder'     => true,
			'allow'           => true,
			'allowfullscreen' => true,
			'loading'         => true,
			'referrerpolicy'  => true,
		);
		/*	Allow Hook */
		return apply_filters( 'matr_allowed_html', $allowed );
	}

	public function get_translated_content( $content ) {
		// the_content also runs for other posts on the page (related stories, excerpts)
		if ($this->post_id !== get_the_ID()) {
			return $content;
		}
		if ($this->translation) {
			if (!empty($this->translation['content'])) {
				$content = $this->restore_embed_whitespace( implode( "\n", $this->translation['content'] ) );
				$content = wp_kses( $content, $this->get_allowed_html() );
			} else {
				/* TO DO: A better error template for when story flagged by editorial */
				$content = "\n<h3>Sorry, this story is unavailable in the automated translation format.</h3>\n" . $content;
			}
		}
		return $content;
	}




/* Core Translation */


	/*	Core Translation */

	private function get_translation( $lang ) {

		global $post;

		$language_code = $lang['code'];
		$translation_data = array(
			'title'   => '',
			'dek'     => '',
			'content' => array()
		);

	/*
		Check cache (Transient and File-system) first... 
		Use if data is available, and finish early.
	*/
		$cached_translation = $this->check_translation_cache( $post, $language_code );
		if (!empty($cached_translation['content'])) {
			return $cached_translation;
		}

	/*
		Only one request at a time may call the (paid) service for a given post and language.
	*/
		if (!$this->acquire_translation_lock( $post->ID, $language_code )) {
			return $translation_data;
		}

	/*	
		Prepare a call to translation service.
	*/
		$title = isset( $post->post_title ) ? $post->post_title : '';

		$request = array(
			'title'   => $title,
			'dek'     => $this->get_post_dek( $post ),
			'content' => $post->post_content
		);

		$response = $this->send_translation_request($language_code, $request);
		$this->release_translation_lock( $post->ID, $language_code );
		$is_content = false;

	/*
		In the response, the order matters. All non-post-content must come first. 
		This will always be the case for as long as the order of data in the request is also ordered.
	*/
		for($i = 0; $i<count($response); $i++) {

			$translated_text = isset($response[$i]['translatedText']) ? $this->unwrap_excluded_terms( $response[$i]['translatedText'] ) : '';
			if (empty($translated_text)) {
				continue;
			}

			if ($is_content) {
				$translation_data['content'][] = $translated_text;
			} else {
				if (str_contains($translated_text, '<!-- content -->')) {
					$is_content = true;
				}
				if (str_contains($translated_text, '<!-- title -->')) {
					$translation_data['title'] = $this->remove_html_comments( $translated_text );
				}
				if (str_contains($translated_text, '<!-- dek -->')) {
					$translation_data['dek'] = $this->remove_html_comments( $translated_text );
				}
				if (str_contains($translated_text, '<!-- error -->')) {
					$error = $this->remove_html_comments( $translated_text );
					if (!empty($error)) {
						$translation_data['error'] = $this->remove_html_comments( $translated_text );
					}
				}
			}
		}

		// Only cache successful translations, so failures are retried rather than served forever
		if (!empty($translation_data['content']) && empty($translation_data['error'])) {
			$this->save_to_translation_cache( $post, $translation_data, $language_code );
		}

		return $translation_data;
	}

	/*
	Translation lock

	INSERT IGNORE on the unique option_name is atomic, so concurrent requests cannot both
	acquire it (add_option() and transients are not). A stale lock expires after 2 minutes.
	*/
	private function get_translation_lock_key( $postId, $lang_code ) {
		return "matr_lock_{$lang_code}_{$postId}";
	}

	private function acquire_translation_lock( $postId, $lang_code ) {
		global $wpdb;
		$key = $this->get_translation_lock_key( $postId, $lang_code );

		for ($attempt = 0; $attempt < 2; $attempt++) {
			$inserted = $wpdb->query( $wpdb->prepare(
				"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
				$key,
				time()
			) );
			if ($inserted) {
				return true;
			}

			$locked_at = (int) $wpdb->get_var( $wpdb->prepare(
				"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
				$key
			) );
			if ($locked_at && (time() - $locked_at) < 2 * MINUTE_IN_SECONDS) {
				return false;
			}
			$this->release_translation_lock( $postId, $lang_code );
		}
		return false;
	}

	private function release_translation_lock( $postId, $lang_code ) {
		global $wpdb;
		$wpdb->delete( $wpdb->options, array( 'option_name' => $this->get_translation_lock_key( $postId, $lang_code ) ) );
	}

	/*
	Excluded Terms

	Words or phrases (Settings > Exclusions) wrapped so Google leaves them untranslated.
	Only text is wrapped, never tag attributes or block comments. The wrapper is removed
	again from the response.
	https://cloud.google.com/translate/troubleshooting
	*/
	private function get_excluded_terms() {
		$terms = get_option( 'matr_excluded_terms' );
		$terms = is_string( $terms ) && $terms !== '' ? explode( '||', $terms ) : array();
		/*	Allow Hook */
		$terms = array_filter( array_map( 'trim', (array) apply_filters( 'matr_excluded_terms', $terms ) ) );
		// Longest first, so "Rest of World" wins over "World"
		usort( $terms, function( $a, $b ) { return mb_strlen( $b ) - mb_strlen( $a ); } );
		return $terms;
	}

	private function protect_excluded_terms( $text, $terms ) {
		if (empty($terms) || $text === '') {
			return $text;
		}
		$pattern = '/' . implode( '|', array_map( function( $t ) { return preg_quote( $t, '/' ); }, $terms ) ) . '/u';
		$parts = preg_split( '/(<!--.*?-->|<[^>]*>)/s', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
		foreach ($parts as $i => $part) {
			// Odd indexes are tags/comments
			if ($i % 2 === 0 && $part !== '') {
				$parts[$i] = preg_replace( $pattern, '<span class="notranslate matr-term">$0</span>', $part );
			}
		}
		return implode( '', $parts );
	}

	private function unwrap_excluded_terms( $text ) {
		return preg_replace( '#<span class="notranslate matr-term">(.*?)</span>#su', '$1', $text );
	}

	private function remove_html_comments($content = '') {
		return preg_replace('/<!--(.|\s)*?-->/', '', $content);
	}

	/*
		To transform embeds, like YouTube or Vimeo videos, oEmbed expects the URL to be on its own line.
		The translation API removes the line breaks, so we restore them here.
		Applied at output, so translations cached before this fix are also corrected.
	*/
	private function restore_embed_whitespace($content = '') {
		return preg_replace(
			'/(<div class="wp-block-embed__wrapper">)\s*(https?:\/\/[^\s<]+)\s*(<\/div>)/i',
			"$1\n$2\n$3",
			$content
		);
	}

	/*
	Request Translation from Service

	Structure the post data so we can extend it in the future, if needed.
	We follow a slightly similiar convention to how the post content is being sent,
	prefixing data with a descriptive comment "<!-- attribute -->".
	The comment for 'content' denotes that everything that follows is Post content only.

	TODO: Add hook so custom items (like dek) can be included here
	*/
	private function manage_payload( $request ) {
		$terms = $this->get_excluded_terms();
		return array_merge(
			array_filter( array(
				'<!-- title -->' . $this->protect_excluded_terms( $request['title'], $terms ),
				empty( $request['dek'] ) ? '' : '<!-- dek -->' . $this->protect_excluded_terms( $request['dek'], $terms ),
				"<!-- content -->",
			) ),
			explode( "\n\n", $this->protect_excluded_terms( $request['content'], $terms ) )
		);
	}

	private function send_translation_request( $language_code, $params ){

		switch($this->service_provider) {
			case 'google-v2':
				$matr_service_endpoint = 'https://www.googleapis.com/language/translate/v2';
				break;
			default:
				$matr_service_endpoint = '';
		}

		if (!empty($matr_service_endpoint)) {

			$request  = 'key=' . $this->api_key;
			$request .= '&target=' . $language_code;
			$request .= '&source=' . rawurlencode( $this->get_source_language() );

			$strings_array = $this->manage_payload( $params );

			foreach( $strings_array as $s ){
				$request .= '&q='.rawurlencode(html_entity_decode( $s, ENT_QUOTES ));
			}

			/* 
			Due to url length restrictions we need so send a POST request faked as a GET request 
			and send the strings in the body of the request and not in the URL.
			The use of 'X-HTTP-Method-Override' allows us to do this.
			*/

			$response = wp_remote_post( $matr_service_endpoint, array(
					'headers' => array(
						'X-HTTP-Method-Override' => 'GET',
					),
					'timeout' => 45,
					'body' => $request,
				)
			);

			if (!is_wp_error($response) && isset($response['body'])) {
				$body = json_decode($response['body'], true);
				if (isset($body['data']) && isset($body['data']['translations'])) {
					return $body['data']['translations'];
				}
				/*
					Check for errors, and communicate it back.
				*/
				if (isset($body['data']) && isset($body['error'])) {
					return array(
						'<!-- error -->' . $body['error']['code'] . ":" . $body['error']['message']
					);
				}
			}
		}
		return array();
	}

	/*
	Translation Caching

	Each successful translation request from Service is saved to file-system indefinitly.
	Translation data includes (at least) title, dek, and block content (or an error message).

	Multiple reads of file-system (not considered good).
	To reduce reads, we rely on Transient cache to save file in memory/db.
	Cache time does not need to be big (seconds), but no harm in extending it to hours or days.
	*/

	private function check_translation_cache( $post, $lang_code ) {

		$cache_key = $this->get_transient_cache_key( $post->ID, $lang_code );
		if ( false === ( $json = get_transient( $cache_key ) ) ) {
			// Read only: folders are created when a translation is saved, not on every lookup
			$path = $this->get_path_translation_cache( $post, $lang_code );
			$filename = $this->get_filename_translation_cache( $path, $post );
			if (is_file($filename)) {
				$data = file_get_contents($filename);
				if (!empty($data)) {
					$json = json_decode($data, true);
				}
			}
		}

		if ($json) {
			/* Save to cache, or extend cache if already there */
			// set_transient( $cache_key, $json, MINUTE_IN_SECONDS * 15 );
			return $json;
		}

		return array();
	}

	private function get_transient_cache_key( $postId, $lang_code ) {
		return "translation_b_{$lang_code}_{$postId}";
	}

	private function save_to_translation_cache( $post, $data, $lang_code ) {

		$path = $this->get_path_translation_cache( $post, $lang_code );
		if ( wp_mkdir_p( $path ) && wp_is_writable( $path ) ) {
			$this->add_index_files( $path );

		//	TODO: Site env and developer mode
			$json = json_encode( $data, JSON_PRETTY_PRINT );
			//$json = json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_NUMERIC_CHECK );

			$filename = $this->get_filename_translation_cache( $path, $post );
			if ( $json !== false && file_put_contents( $filename, $json ) !== false ) {
				return true;
			}
		}

		/*
			The file couldn't be written (e.g. a read-only wp-content). Keep the translation in a
			transient instead, so following visits don't pay for it again. The Cache page warns.
		*/
		set_transient( $this->get_transient_cache_key( $post->ID, $lang_code ), $data, WEEK_IN_SECONDS );
		return false;
	}

	/*
		An empty index.html in the translation folder and each language and year folder, so
		servers with directory listing enabled don't list the saved translations.
	*/
	private function add_index_files( $path ) {
		$root = rtrim( MATR_TRANSLATION_PATH, '/' );
		for ( $dir = rtrim( $path, '/' ); strpos( $dir, $root ) === 0; $dir = dirname( $dir ) ) {
			if ( ! file_exists( $dir . '/index.html' ) ) {
				file_put_contents( $dir . '/index.html', '' );
			}
			if ( $dir === $root ) {
				break;
			}
		}
	}

	private function get_path_translation_cache( $post, $lang_code ) {
		if (empty($lang_code) || !is_string($lang_code)) {
			$lang_code = 'missing';
		}
		$path = MATR_TRANSLATION_PATH . "/" . $lang_code . "/" . get_the_date( 'Y', $post );
		return $path;
	}

	private function get_filename_translation_cache( $path, $post ) {
		return $path . "/" . $post->post_name . ".json";
	}

	/*
	Cache invalidation

	Re-translating costs money, so only clear when something that is translated, or that
	determines the cache location, has changed. Both the old and new locations are cleared
	(slug or date changes move the file). Covers unpublishing and trashing via post_updated.
	*/
	public function invalidate_on_update( $post_id, $post_after, $post_before ) {
		if ($post_after->post_type !== 'post') {
			return;
		}
		$fields = array( 'post_title', 'post_content', 'post_excerpt', 'post_name', 'post_date', 'post_status', 'post_password' );
		$changed = false;
		foreach ($fields as $field) {
			if ($post_after->$field !== $post_before->$field) {
				$changed = true;
				break;
			}
		}
		/*	Allow Hook, e.g. when the dek comes from a custom field */
		if (apply_filters( 'matr_should_invalidate', $changed, $post_after, $post_before )) {
			$this->delete_translation_cache( $post_before );
			$this->delete_translation_cache( $post_after );
		}
	}

	public function invalidate_on_delete( $post_id, $post = null ) {
		$post = $post ? $post : get_post( $post_id );
		if ($post && $post->post_type === 'post') {
			$this->delete_translation_cache( $post );
		}
	}

	public function delete_translation_cache( $post ) {
		if (empty($post->post_name)) {
			return;
		}
		/*
			Every language folder, so translations into fallback or since-disabled languages are
			cleared too, plus the enabled languages, whose translation may only be in a transient.
		*/
		$folders = glob( MATR_TRANSLATION_PATH . '/*', GLOB_ONLYDIR );
		$codes   = array_map( 'basename', is_array( $folders ) ? $folders : array() );
		$codes   = array_unique( array_merge( $codes, array_map( 'strval', array_keys( $this->get_enabled_languages() ) ) ) );
		foreach ($codes as $lang_code) {
			$filename = $this->get_filename_translation_cache( $this->get_path_translation_cache( $post, $lang_code ), $post );
			if (file_exists( $filename )) {
				wp_delete_file( $filename );
			}
			delete_transient( $this->get_transient_cache_key( $post->ID, $lang_code ) );
		}
	}

	/*
	Dek (standfirst) sent for translation. Defaults to an explicit excerpt; themes that
	store it elsewhere can supply it, e.g. ACF: get_field( 'row_dek', $post->ID ).
	*/
	private function get_post_dek( $post ) {
		$dek = !empty($post->post_excerpt) ? $post->post_excerpt : '';
		/*	Allow Hook */
		return (string) apply_filters( 'matr_post_dek', $dek, $post );
	}


	/*
		Manage disclaimers and required attribution.
	*/

	private function get_attribution_image() {
		$src = plugin_dir_url( dirname( __FILE__ ) ) . 'assets/attribution/color-regular@2x.png';
		return '<img src="' . esc_url( $src ) . '" alt="Powered by Google Translate"/>';
	}

	private function get_footer_html() {
		return implode("\n", array(
			'<div id="matr_attribution">',
				$this->get_attribution_image(),
			'</div>',
			$this->get_disclaimer_text( 'disclaimer_after' )
		));
	}

	public function prepend_google_logo(  ) {
		print implode("\n", array(
			'<div id="matr_attribution">',
				$this->get_attribution_image(),
			'</div>'
		));
	}

	public function append_footer_to_content( $content ) {
		if ($this->post_id !== get_the_ID()) {
			return $content;
		}
		return $content . $this->get_footer_html();
	}

	public function add_disclaimer_before( $content ) {
		if ($this->post_id !== get_the_ID()) {
			return $content;
		}
		$html = $this->get_disclaimer_text( 'disclaimer_before' );
		return $html . $content;
	}

	public function add_disclaimer_after( ) {
		$html = $this->get_disclaimer_text( 'disclaimer_after' );
		print $html;
	}

	private function get_disclaimer_text( $disclaimer_type ) {

		$text = $this->language['text'];
		if (!isset($text[ $disclaimer_type ])) {
			return '';
		}

		$text_disclaimer = '';
		foreach($text[ $disclaimer_type ] as $t) {
			$text_disclaimer .= "<p>$t</p>";
		}

		$post_url = esc_url( $this->post_url );
		$post_title = esc_attr( $this->post_title );

		// "Learn more" link to a page about translations (Settings > Features). Dropped if not set.
		$about_url = get_option( 'matr_about_url' );
		if (empty($about_url)) {
			$text_disclaimer = preg_replace( '/\s*_LINK_ABOUT_.*?_LINK_END_(\s*&raquo;)?/su', '', $text_disclaimer );
		}

		$text_disclaimer = str_replace(
			array( 
				'_LINK_ABOUT_', 
				'_LINK_ORIGINAL_', 
				'_LINK_END_'
			),
			array(
				'<a href="' . esc_url( (string) $about_url ) . '" target="_blank">', 
				'<a href="' . $post_url . '" title="' . $post_title . '">',
				'</a>'
			),
			$text_disclaimer
		);

		// Fallback text is in another language than the page (lang="xx-x-mtfrom-…"), possibly another direction
		$lang_attribute = '';
		if (!empty( $this->language['text_lang'] )) {
			$text_lang = $this->language['text_lang'];
			$lang_attribute = ' lang="' . esc_attr( $text_lang ) . '" dir="' . (self::is_rtl_language( $text_lang ) ? 'rtl' : 'ltr') . '"';
		}

		return implode("\n", array(
			'<div id="matr_' . $disclaimer_type . '" class="matr_disclaimer"' . $lang_attribute . '>',
				$text_disclaimer,
				$disclaimer_type === 'disclaimer_before' ? $this->get_attribution_image() : '',
			'</div>'
		));
	}

}

/**
 * Public helpers for themes and site plugins.
 */

/**
 * Language switcher data for the current single post, or false. See Matr_Public::get_ui_data().
 */
function matr_get_ui_data() {
	return Matr_Public::$instance ? Matr_Public::$instance->get_ui_data() : false;
}

/**
 * URL of a post's translation, e.g. matr_get_translation_url( $post, 'es' ). False with plain permalinks.
 */
function matr_get_translation_url( $post, $language_code ) {
	return Matr_Public::$instance ? Matr_Public::$instance->get_translation_url( $post, $language_code ) : false;
}

/**
 * Print the language menu (Settings > Features > Menu position: Manual). Use in single post templates.
 */
function matr_language_menu( $echo = true ) {
	$html = Matr_Public::$instance ? Matr_Public::$instance->get_language_menu_html( 'manual' ) : '';
	if ($echo) {
		echo $html;
	}
	return $html;
}

/**
 * Delete saved translations of a post, e.g. after a custom field used in the translation changed.
 */
function matr_delete_translation_cache( $post ) {
	$post = get_post( $post );
	if ($post && Matr_Public::$instance) {
		Matr_Public::$instance->delete_translation_cache( $post );
	}
}
