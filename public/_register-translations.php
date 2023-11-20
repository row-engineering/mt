<?php
/*
	Machine Translations

	This allows for the automated translation of articles using Google Translation (v2).

	Things covered here:
	- Addition of URLs to indicate translation and language.
	- Hooks to update core page content
	- Request to translation service
	- Caching of translation response.

	URL structure to trigger translation:
	/{year}/{slug}/{language-code}/

	Full-list of site supported languages, with language-codes, are here:
	/admin/config-languages.php

	Possible additional languages we could support are listed here:
	https://cloud.google.com/translate/docs/languages

	This relies on v2 of the Google Translate API. We take steps on the caching side to remain 
	within free monthly tier but this could incur small costs on a month-by-month basis.

	https://cloud.google.com/translate/pricing

	As of October 2022, per month, for "Cloud Translation - Basic":
	- First 500K characters: Free (applied as $10 credit every month)
	- 500K to 1B characters: $20 per M characters

	Testing & Development

	Add this code if you're playing with URL structure, or adding langauges:
	// flush_rewrite_rules(true);
*/

class Translate_Article {

	public function __construct() {

		$this->translation = false;
		$this->language    = false;
		$this->flag_key    = 'exclude-from-translation';
		$this->flags       = array();

		$this->cutoff_date = '2022-10-01 12:00:01';
		if (ROW_SITE_ENV === 'DEV') {
			$this->cutoff_date = '2020-01-01 12:00:01';
		}

		$this->post_id     = false;
		$this->post_title  = '';
		$this->post_name   = '';
		$this->post_url    = '';
		$this->post_date   = '';
		
		add_action( 'init',                array( $this, 'add_translation_endpoints' ) );
		add_action( 'template_redirect',   array( $this, 'prep_for_translation') );
		add_filter( 'row_js_var',          array( $this, 'update_row_js_var' ), 20, 1 );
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
				$content = "\n<h3>Sorry, this story is unavailable in the automated {$language['name']} translation format.</h3>\n" . $content;
			}
		}
		return $content;
	}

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
			'dek'     => get_field( 'row_dek', $post->ID ),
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

	private function remove_html_comments($content = '') {
		return preg_replace('/<!--(.|\s)*?-->/', '', $content);
	}

/*
	Request Translation from Service

	Structure the post data so we can extend it in the future, if needed.
	We follow a slightly similiar convention to how the post content is being sent,
	prefixing data with a descriptive comment "<!-- attribute -->".
	The comment for 'content' denotes that everything that follows is Post content only.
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

		$request  = 'key=' . GA_API_KEY['translate'];
		$request .= '&target=' . $language_code;
		$request .= '&source=en'; // TODO allow change of Primary Language

		$strings_array = $this->manage_payload( $params );

		foreach( $strings_array as $s ){
			$request .= '&q='.rawurlencode(html_entity_decode( $s, ENT_QUOTES ));
		}

		/* 
		Due to url length restrictions we need so send a POST request faked as a GET request 
		and send the strings in the body of the request and not in the URL.
		The use of 'X-HTTP-Method-Override' allows us to do this.
		*/
		$response = wp_remote_post( "https://www.googleapis.com/language/translate/v2", array(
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
			set_transient( $cache_key, $json, MINUTE_IN_SECONDS * 15 );
			return $json;
		}

		return array();
	}

	private function get_transient_cache_key( $postId, $lang_code ) {
		return "translation_{$lang_code}_{$postId}";
	}

	private function save_to_translation_cache( $post, $data, $lang_code ) {

		$path = $this->get_path_translation_cache( $post->ID, $lang_code );
		if ( wp_mkdir_p( $path ) ) {
			
			// TODO: Add developer mode for this
			$json = json_encode( $data, JSON_PRETTY_PRINT );
			// $json = json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_NUMERIC_CHECK );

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


}

$machine_translate = new Translate_Article;
