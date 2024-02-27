<?php

/**
 * The public-facing functionality of the plugin.
 *
 * @link       https://https://github.com/donohoe/
 * @since      1.0.0
 *
 * @package    Mt
 * @subpackage Mt/public
 */

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the public-facing stylesheet and JavaScript.
 *
 * @package    Mt
 * @subpackage Mt/public
 * @author     Michael Donohoe <donohoe@restofworld.org>
 */
class Mt_Public {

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
		$this->flag_key    = 'exclude-from-translation';
		$this->flags       = array();

		$this->cutoff_date = '2020-01-01 12:00:01';

		$this->post_id     = false;
		$this->post_title  = '';
		$this->post_name   = '';
		$this->post_url    = '';
		$this->post_date   = '';

	}

	private function get_api_key(){
		$mt_service_api_key = get_option( 'mt_service_api_key' );
		if (empty($mt_service_api_key)) {
			$this->api_key = '';
		} else {
			$this->api_key = $mt_service_api_key;
		}
		return $this->api_key;
	}

	private function get_service_provider(){
		$mt_service_provider = get_option( 'mt_service_vendor' );
		if (!empty($mt_service_provider) && isset($mt_service_provider[0])) {
			$this->service_provider = $mt_service_provider[0];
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
		 * defined in Mt_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Mt_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/mt-public.css', array(), $this->version, 'all' );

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
		 * defined in Mt_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Mt_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 * 
		 */

		wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/mt-public.js', array( 'jquery' ), $this->version, false );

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
		foreach(MT_LANGUAGES as $lang) {
			add_rewrite_endpoint( $lang['code'], EP_PERMALINK );
		}
	} 

	/**
	 * Modify JS global available in window
	 * 
	 * Allows information to be set in the page that is accessible by Javascript.
	 * In this case we want to state: current language, and available languages for the Post
	 * 
	 * @since    1.0.0
	*/
	public function update_global_js_var( $jsvar ) {

		if (is_singular('post')) {

			/*	Extended Settings plugin */
			if ( function_exists( 'row_ext_settings' ) ) {
				$extended_settings = row_ext_settings();
				$hide_mt_ui = $extended_settings['row_hide_mtranslation_ui'] !== '1';
				if ($hide_mt_ui) {
					$jsvar['mt'] = false;
					return $jsvar;
				}
			}

			$jsvar['mt'] = false;

			$lang_not_ok = array();
			$lang_is_ok = array();

			if (strtotime($this->post_date) < strtotime($this->cutoff_date)) {
				return $jsvar;
			}

			if (isset($jsvar['flags'])) {
				foreach($jsvar['flags'] as $flag_name) {
					if ($flag_name === $this->flag_key) {
						return $jsvar;
					}
					if (str_starts_with($flag_name, $this->flag_key)){
						$lang_not_ok[] = str_replace($this->flag_key . '-', '', $flag_name);
					}
				}
			}

			foreach(MT_LANGUAGES as $lang) {				
				if ($lang['public']) {
					$lang_name = strtolower($lang['name']);
					if (!in_array($lang_name, $lang_not_ok)) {
						$lang_is_ok[] = $lang['code'];
					}
				}
			}

			// TODO Hook so we can do this check in our theme (check for human translated stories)

			// if (!empty($lang_is_ok)) {
			// 	$hn_articles = row_get_translation_list( $this->post_id, true );
			// 	$exclude_codes = array();
			// 	foreach($hn_articles as $hna) {
			// 		$exclude_codes[] = $hna['code_xx'];
			// 	}
			// 	$lang_is_ok = array_values( array_diff($lang_is_ok, $exclude_codes) );
			// }

			$currentLanguage = '';
			if ($this->language !== false) {
				$currentLanguage = $this->language['code'];
			} else {
				$currentLanguage = get_field( 'row_post_language', $this->post_id );
				if ($currentLanguage) {
					$currentLanguage = isset(LANGUAGES[$currentLanguage]['code_xx']) ? LANGUAGES[$currentLanguage]['code_xx'] : LANGUAGES[$currentLanguage]['code'];
					if ($currentLanguage !== 'en') {
						$lang_is_ok = false;
					}
				}
			}

			$jsvar['mt'] = array(
				'current'   => $currentLanguage,
				'available' => $lang_is_ok
			);
		}

		return $jsvar;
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
			$this->post_date = $post->post_date;

			foreach(MT_LANGUAGES as $language) {

				if (isset( $wp_query->query_vars[ $language['code'] ] )) {

					$is_allowed = $this->is_allowed( $post, $language );
					if ($is_allowed) {

						$this->post_id     = $post->ID;
						$this->post_name   = $post->post_name;
						$this->post_title  = $post->post_title;
						$this->post_url    = get_permalink( $post->ID );
						$this->language    = $language;

						$this->translation = $this->get_translation( $language );

						$this->add_translation_filters();
						$this->add_seo_framework_filters();

					}  else {
						wp_redirect( get_permalink() ); // Redirect to original post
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
		add_filter( 'the_html_class',      array( $this, 'set_html_class' ), 20, 2 );
		add_filter( 'wp_head',             array( $this, 'add_machine_translated_link_tags' ), 10, 2 );
		add_filter( 'json_schema_org',     array( $this, 'update_schema_org' ) );
		add_filter( 'body_class',          array( $this, 'add_language_body_class' ), 10, 2 );

		add_filter( 'post_link',           array( $this, 'update_post_link' ) );
		add_filter( 'the_title',           array( $this, 'get_translated_title' ), 10, 2);
		add_filter( 'the_dek',             array( $this, 'get_translated_dek' ) );
		add_filter( 'the_content',         array( $this, 'get_translated_content' ), 8 );
		add_filter( 'the_content',         array( $this, 'add_disclaimer_before' ), 95 );
		add_filter( 'story_footer_before', array( $this, 'prepend_google_logo' ), 10, 0 );
		add_filter( 'story_footer_after',  array( $this, 'add_disclaimer_after' ), 10, 0 );

		// $this->add_styles_and_scripts();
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
				$output = "lang=\"{$language_code}-x-mtfrom-en\" translate=\"no\"";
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

		$classes = trim($classes);

		/*	Allow Hook */
		$classes = apply_filters( 'modify_html_class', $classes );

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
			print "\n<link rel=\"alternate machine-translated-from\" hreflang=\"en\" href=\"{$this->post_url}\" />";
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
							"headline"       => mb_substr( row_escape_text( $this->translation['title'] ), 0, 110 ),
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
				$classes[] = 'translation-auto translation-auto-' . strtolower($this->language['name']);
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
				$post_url .= $this->language['code'] . '/';
			}
		}
		return $post_url;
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
		return  "[$prefix] {$this->translation['title']}";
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
		Article Flags

		Check the standard article exclusion flag for translation.
		Also allow and check for language specific exclusions, based on enabled languages.

		In addition to Flags, check that the source article is written in English
		Yes, we do have some stories that were written in Spanish as a first language
		but for now those cannot be used.
	*/
		
	private function is_allowed( $post, $language ) {

		return true;

		// $is_too_old = $this->restrict_by_age( $post );
		// if ($is_too_old) {
		// 	return false;
		// }

		// $is_flagged = $this->is_flagged( $post->ID, $language );
		// if ($is_flagged) {
		// 	return false;
		// }

		// $is_human_translation = $this->is_conflicting_translation( $post->ID, $language );
		// if ($is_human_translation) {
		// 	return false;
		// }
		
		// return true;
	}

	/*
	Don't allow machine translation in a language we where have a human translation
	*/
	private function is_conflicting_translation( $postId, $language ){

		$hn_articles = row_get_translation_list( $postId );
		foreach($hn_articles as $a) {
			if ($language['code'] === $a['code_xx']  ) {
				return true;
			}
		}
		return false;
	}

	private function is_flagged( $postId, $language ) {

		$language_name = $language['name'];
		$this->flags = get_article_flags( $postId );

	//	Check for general exclusion
		if (in_array($this->flag_key, $this->flags)) { return true; }

	//	Check for language specific exclusion
		$flag_key_lang = $this->flag_key . '-' . strtolower($language_name);
		if (in_array($flag_key_lang, $this->flags)) { return true; }

	//	Check that this is an English language article
		$language_code = get_field( 'row_post_language', $postId );
		if ($language_code !== 'eng') {
			return true;
		}

		return false;
	}

	public function restrict_by_age( $post ) {
		if (isset($this->cutoff_date) && strtotime($post->post_date) < strtotime($this->cutoff_date)) {
			return true;
		}
		return false;
	}

/* Dealing with COntent */

	/*	Article Content: Title & Dek */

	public function get_translated_dek( $dek ) {
		if ($this->translation) {
			if (!empty($this->translation['dek'])) {
				$dek = $this->translation['dek'];
			}
		}
		return $dek;
	}

	public function get_translated_title( $title, $id ) {
		if ($id === get_the_ID()) {
			if ($this->translation) {
				if (!empty($this->translation['title'])) {
					$title = $this->translation['title'];
				}
			}
		}
		return $title;
	}

	/*	Article Content: Story Blocks */

	public function get_translated_content( $content ) {
		if ($this->translation) {
			if (!empty($this->translation['content'])) {
				$content = implode( "\n", $this->translation['content'] );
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
		if (!empty($cached_translation)) {
			return $cached_translation;
		}

	/*	
		Prepare a call to translation service.
	*/
		$title = isset( $post->post_title ) ? $post->post_title : '';

		$request = array(
			'title'   => $title,
			'dek'     => 'This is the dek', // get_field( 'row_dek', $post->ID ),
			'content' => $post->post_content
		);

		$response = $this->send_translation_request($language_code, $request);
		$is_content = false;

	/*
		In the response, the order matters. All non-post-content must come first. 
		This will always be the case for as long as the order of data in the request is also ordered.
	*/
		for($i = 0; $i<count($response); $i++) {

			$translated_text = $response[$i]['translatedText'];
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

		if (!empty($translation_data)) {
			$this->save_to_translation_cache( $post, $translation_data, $language_code );
		}

		return $translation_data;
	}

	private function preserve_terms_and_key_phrases($content) {

		/* TODO: get list of terms from plugin, then adjust content, before returning it */
		$terms = array(
			'Rest of World'
		);

		foreach( $terms as $t ){
			$content = str_replace($t, "<span translate=\"$t\">", $content);
		}

		return $content;
	}

	private function remove_html_comments($content = '') {
		return preg_replace('/<!--(.|\s)*?-->/', '', $content);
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
		return array_merge(
			array(
				"<!-- title -->{$request['title']}",
				"<!-- dek -->{$request['dek']}",
				"<!-- content -->",
			),
			explode( "\n\n", $request['content'])
		);
	}

	private function send_translation_request( $language_code, $params ){

		switch($this->service_provider) {
			case 'google-v2':
				$mt_service_endpoint = 'https://www.googleapis.com/language/translate/v2';
				break;
			default:
				$mt_service_endpoint = '';
		}

		if (!empty($mt_service_endpoint)) {

			$request  = 'key=' . $this->api_key;
			$request .= '&target=' . $language_code;
			$request .= '&source=en';

			$strings_array = $this->manage_payload( $params );

			foreach( $strings_array as $s ){
				$request .= '&q='.rawurlencode(html_entity_decode( $s, ENT_QUOTES ));
			}

			/* 
			Due to url length restrictions we need so send a POST request faked as a GET request 
			and send the strings in the body of the request and not in the URL.
			The use of 'X-HTTP-Method-Override' allows us to do this.
			*/

			$response = wp_remote_post( $mt_service_endpoint, array(
					'headers' => array(
						'X-HTTP-Method-Override' => 'GET',
						'timeout' => 45
					),
					'body' => $request,
				)
			);

			if (isset($response['body'])) {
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
			$path = $this->get_path_translation_cache( $post->ID, $lang_code );
			if ( wp_mkdir_p( $path ) ) {
				$filename = $this->get_filename_translation_cache( $path, $post );
				if (file_exists($filename)) {
					$data = file_get_contents($filename);
					if (!empty($data)) {
						$json = json_decode($data, true);
					}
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

		$path = $this->get_path_translation_cache( $post->ID, $lang_code );
		if ( wp_mkdir_p( $path ) ) {

		//	TODO: Site env and developer mode
			$json = json_encode( $data, JSON_PRETTY_PRINT );
			//$json = json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_NUMERIC_CHECK );

			$filename = $this->get_filename_translation_cache( $path, $post );
			file_put_contents($filename, $json);
			return true;
		}
		return false;
	}

	private function get_path_translation_cache( $post_id, $lang_code ) {
		if (empty($lang_code) || !is_string($lang_code)) {
			$lang_code = 'missing';
		}
		$path = TRANSLATION_PATH . "/" . $lang_code . "/" . get_the_date( 'Y', $post_id );
		return $path;
	}

	private function get_filename_translation_cache( $path, $post ) {
		return $path . "/" . $post->post_name . ".json";
	}


	/*
		Manage disclaimers and required attribution.
	*/

	public function prepend_google_logo(  ) {
		print implode("\n", array(
			'<div id="mt_attribution">',
				'<img src="/wp-content/plugins/mt/assets/attribution/color-regular@2x.png" alt="Powered by Google Translate"/>',
			'</div>'
		));
	}

	public function add_disclaimer_before( $content ) {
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

		$post_url = $this->post_url;
		$post_title = htmlspecialchars($this->post_title, ENT_QUOTES);

		$text_disclaimer = str_replace(
			array( 
				'_LINK_ABOUT_', 
				'_LINK_ORIGINAL_', 
				'_LINK_END_'
			),
			array(
				'<a href="/about/translations/" target="_blank">', 
				'<a href="' . $post_url . '" target="_blank" title="' . $post_title . '">', 
				'</a>'
			),
			$text_disclaimer
		);

		return implode("\n", array(
			'<div id="mt_' . $disclaimer_type . '" class="mt_disclaimer">',
				$text_disclaimer,
				$disclaimer_type === 'disclaimer_before' ? '<img src="/wp-content/plugins/mt/assets/attribution/color-regular@2x.png" alt="Powered by Google Translate"/>' : '',
			'</div>'
		));
	}

}
