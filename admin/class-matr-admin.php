<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://github.com/row-engineering/mt
 * @since      1.0.0
 *
 * @package    Matr
 * @subpackage Matr/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Matr
 * @subpackage Matr/admin
 * @author     Michael Donohoe <donohoe@restofworld.org>
 */
class Matr_Admin {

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

	private $sub_menus;

	private $pages;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;

		$this->pages = array(
			'settings' => array(
				'title' => 'Settings',
			),
			'languages' => array(
				'title' => 'Languages',
			),
			'exclusions' => array(
				'title' => 'Exclusions',
			),
			'cache' => array(
				'title' => 'Cache',
			),
			'documentation' => array(
				'title' => 'Documentation',
				'hide_from_menu' => true
			)
		);

		add_action( 'admin_menu', array( $this, 'create_plugin_settings_page' ) );
		add_filter( 'parent_file', array( $this, 'highlight_parent_menu' ) );
		add_filter( 'plugin_action_links_' . MATR_BASENAME, array( $this, 'add_plugin_action_link' ), 10, 2 );

		add_action( 'admin_init', array( $this, 'setup_sections' ) );
		add_action( 'admin_init', array( $this, 'setup_fields' ) );

		// Auto-suggest (logged-in admins only)
		add_action('wp_ajax_matr_post_lookup', array( $this, 'post_lookup'));
		add_action('wp_ajax_matr_tag_lookup',  array( $this, 'tag_lookup'));

		// Cache page: delete saved translations
		add_action('admin_post_matr_delete_translations', array( $this, 'delete_translations'));
	}

	/**
	 * Register the stylesheets for the admin area.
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

		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/matr-admin.css', array(), $this->version, 'all' );

	}

	/**
	 * Register the JavaScript for the admin area.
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
		 */

		 wp_enqueue_script('suggest');
		wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/matr-admin.js', array( 'jquery' ), $this->version, false );

	}

	public function add_plugin_action_link(array $links) {
		$url = esc_url( $this->get_page_url( 'settings' ) );
		$settings_link = "<a href=\"{$url}\">Settings</a>";
		$links[] = $settings_link;
		return $links;
	}

	/**
	 * Setup Page and Menu item
	 *
	 * @since    1.0.0
	 */

	/**
	 * Whether the admin pages live under Settings rather than in the main menu.
	 */
	public function is_menu_under_settings() {
		return in_array( 'yes', (array) get_option( 'matr_admin_menu_under_settings', array() ), true );
	}

	/**
	 * URL of one of the plugin's admin pages ('settings', 'languages', 'exclusions', 'cache', ...).
	 */
	public function get_page_url( $key ) {
		if ( $key === 'settings' && $this->is_menu_under_settings() ) {
			return admin_url( "options-general.php?page={$this->plugin_name}-settings" );
		}
		return admin_url( "admin.php?page={$this->plugin_name}-{$key}" );
	}

	/*
		Under Settings, keep "Settings > Translations" highlighted on the tab pages without a menu entry
	*/
	public function highlight_parent_menu( $parent_file ) {
		global $plugin_page, $submenu_file;
		if ( $this->is_menu_under_settings() && is_string( $plugin_page ) && strpos( $plugin_page, $this->plugin_name . '-' ) === 0 ) {
			$submenu_file = $this->plugin_name . '-settings';
			return 'options-general.php';
		}
		return $parent_file;
	}

	public function create_plugin_settings_page() {
		$page_title = 'Settings';
		$menu_title = 'Translations';
		$capability = 'manage_options';
		$slug       = $this->plugin_name.'-settings';
		$callback   = array( $this, 'plugin_settings_page_content' );

		/*
			Under Settings (Settings > Translations): only the main page is listed. The other
			pages stay registered without a menu entry and are reached through the plugin's tabs.
		*/
		if ( $this->is_menu_under_settings() ) {
			add_options_page( $page_title, $menu_title, $capability, $slug, $callback );
			foreach($this->pages as $key => $page) {
				if ( $key !== 'settings' ) {
					add_submenu_page( '', $page['title'], $page['title'], $capability, str_replace('settings', $key, $slug), $callback );
				}
			}
			return;
		}

		add_menu_page( $page_title, $menu_title, $capability, $slug, $callback, 'dashicons-translation', 100 );

		foreach($this->pages as $key => $page) {
			$s = (isset($page['hide_from_menu'])) ? '' : $slug;
			add_submenu_page(
				$s, 
				$page['title'],
				$page['title'],
				$capability,
				str_replace('settings', $key, $slug),
				$callback
			);
		}
	}

	/* **** */

	public function plugin_settings_page_content() {
		$page_name = str_replace("{$this->plugin_name}-", '', $_GET["page"]);
		if (isset($this->pages[$page_name])){
			require_once "partials/{$this->plugin_name}-admin-header.php";
			require_once "partials/{$this->plugin_name}-admin-{$page_name}.php";
			require_once "partials/{$this->plugin_name}-admin-footer.php";
		}
	}

	public function admin_notice() { ?>
		<div class="notice notice-success inline is-dismissible">
			<p>Your settings have been updated</p>
		</div><?php
	}

	public function setup_sections() {

		// $before_section = '<div class="matr-section matr-section-%s">';
		// $after_section  = '</div>';
		// $section_class  = 'test';

		$args = array(
			'before_section' => '<div class="matr-box matr-section matr-section-%s">',
			'after_section'  => '</div>', 
			'section_class'  => 'none'
		);

		$args['section_class'] = 'status';
		add_settings_section( 'matr_status',   'Overview',  array( $this, 'section_callback' ),  'matr-settings',  $args );

		$args['section_class'] = 'service';
		add_settings_section( 'matr_service',  'Service',   array( $this, 'section_callback' ),  'matr-settings',  $args );

		$args['section_class'] = 'config';
		add_settings_section( 'matr_config',   'Features',  array( $this, 'section_callback' ),  'matr-settings',  $args );

		$args['section_class'] = 'admin';
		add_settings_section( 'matr_admin',    'Admin',     array( $this, 'section_callback' ),  'matr-settings',  $args );

		$args['section_class'] = 'language hidden';
		add_settings_section( 'matr_language', 'Language',  array( $this, 'section_callback' ),  'matr-languages', $args );

		$args['section_class'] = 'exclusion hidden';
		add_settings_section( 'matr_exclusion', 'Exclusions', array( $this, 'section_callback' ),  'matr-exclusions', $args );
	}

	public function section_callback( $arguments ) {
		switch( $arguments['id'] ){
			case 'matr_status':
				echo 'Disabling <i>Machine Translations</i> will also invalidate all translation pages. <br>To keep translated pages, and disable future translations, switch the <i>Translation Service</i> to <i>None</i>.';
				break;
			case 'matr_service':
				echo 'Currently the only available service is <a href="https://cloud.google.com/translate/docs/editions" target="_blank">Google Cloud Translate v2</a>';
				break;
		}
	}

	public function setup_fields() {

		$pages = array(
			'matr-settings' => array(

			/*	Section: Status */
	
				array(
					'uid'     => 'matr_service_status',
					'label'   => 'Status',
					'section' => 'matr_status',
					'type'    => 'select',
					'options' => array(
						'enabled'  => 'Enabled',
						'disabled' => 'Disabled'
					),
					'default' => array('disabled')
				),
	
			/*	Section: Service Provider */
	
				array(
					'uid'     => 'matr_service_vendor',
					'label'   => 'Translation Service',
					'section' => 'matr_service',
					'type'    => 'select',
					'options' => array(
						'google-v2'  => 'Google v2',
						'none'       => 'None'
					),
					'default' => array('none')
				),
	
				array(
					'uid'     => 'matr_service_api_key',
					'label'   => 'API Key',
					'section' => 'matr_service',
					'type'    => 'password',
					'supplimental' => 'API keys should not be shared.',
				),
	
			/*	Section: Configuration */
	
				array(
					'uid'     => 'matr_enable_ui',
					'label'   => 'Language menu',
					'section' => 'matr_config',
					// 'type' => 'checkbox',
					'type'    => 'select',
					'options' => array( 'top' => 'Yes', 'no'  => 'No' ),
					'default' => array('no'),
					'supplimental' => 'A menu on posts that lets readers pick a translation.',
				),

				array(
					'uid'     => 'matr_menu_position',
					'label'   => 'Menu position',
					'section' => 'matr_config',
					'type'    => 'select',
					'options' => array(
						'above'   => 'Above the content',
						'after_1' => 'After first paragraph',
						// 'after_2' => 'After the second paragraph',
						'manual'  => 'Manual',
					),
					'default' => array('above')
				),
	
				array(
					'uid'     => 'matr_disclaimer_position',
					'label'   => 'Disclaimer Position',
					'section' => 'matr_config',
					'type'    => 'select',
					'options' => array( 'above' => 'Above', 'inline'  => 'Inline' ),
					'default' => array('above')
				),
	
				array(
					'uid'     => 'matr_enable_schema',
					'label'   => 'Allow Schema updates',
					'section' => 'matr_config',
					'type'    => 'select',
					'options' => array( 'top' => 'Yes', 'no'  => 'No' ),
					'default' => array('no')
				),
	
				array(
					'uid'     => 'matr_about_url',
					'label'   => 'About translations page',
					'section' => 'matr_config',
					'type'    => 'text',
					'placeholder' => 'https://example.com/about/translations/',
					'supplimental' => 'Linked as "Learn more" from the disclaimer. Leave empty to omit  link.',
				),

				array(
					'uid' => 'matr_enable_sitemap',
					'label' => 'Include pages in Sitemap',
					'section' => 'matr_config',
					'type' => 'select',
					'options' => array( 'top' => 'Yes', 'no'  => 'No' ),
					'default' => array('no')
				),

			/*	Section: Admin */

				array(
					'uid'     => 'matr_admin_menu_under_settings',
					'label'   => 'Admin menu',
					'section' => 'matr_admin',
					'type'    => 'checkbox',
					'options' => array( 'yes' => 'Show under Settings instead of in the main admin menu' ),
					'default' => array(),
				)

			),

			'matr-languages' => array(
				array(
					'uid'     => 'matr_language_primary',
					'label'   => 'Primary Language',
					'section' => 'matr_language',
					'type'    => 'text',
					'default' => Matr_Public::get_default_source_language()
				),
				array(
					'uid'     => 'matr_enabled_languages',
					'label'   => 'Enabled Languages',
					'section' => 'matr_language',
					'type'    => 'text',
				),
				array(
					'uid'     => 'matr_menu_languages',
					'label'   => 'Languages in menu',
					'section' => 'matr_language',
					'type'    => 'text',
				)
			),

			'matr-exclusions' => array(
				array(
					'uid'     => 'matr_excluded_terms',
					'label'   => 'Excluded Terms',
					'section' => 'matr_exclusion',
					'type'    => 'textarea',
				),
				array(
					'uid'     => 'matr_excluded_posts',
					'label'   => 'Excluded Posts',
					'section' => 'matr_exclusion',
					'type'    => 'textarea',
				),
				array(
					'uid'     => 'matr_excluded_tag_id',
					'label'   => 'Excluded Tag ID',
					'section' => 'matr_exclusion',
					'type'    => 'text',
				)
			)
		);

		$fields = array(

			/* Examples */

			array(
				'uid'     => 'awesome_text_field',
				'label'   => 'Sample Text Field',
				'section' => 'matr_languag_x',
				'type'    => 'text',
				'placeholder' => 'Some text',
				'helper'  => 'Does this help?',
				'supplimental' => 'I am underneath!',
			),

			array(
				'uid'     => 'awesome_password_field',
				'label'   => 'Sample Password Field',
				'section' => 'our_first_section',
				'type'    => 'password',
			),
			array(
				'uid'     => 'awesome_number_field',
				'label'   => 'Sample Number Field',
				'section' => 'our_first_section',
				'type'    => 'number',
			),
			array(
				'uid'     => 'awesome_textarea',
				'label'   => 'Sample Text Area',
				'section' => 'our_first_section',
				'type'    => 'textarea',
			),
			array(
				'uid'     => 'awesome_select',
				'label'   => 'Sample Select Dropdown',
				'section' => 'our_first_section',
				'type'    => 'select',
				'options' => array(
					'option1' => 'Option 1',
					'option2' => 'Option 2',
					'option3' => 'Option 3',
					'option4' => 'Option 4',
					'option5' => 'Option 5',
				),
				'default' => array()
			),
			array(
				'uid' => 'awesome_multiselect',
				'label' => 'Sample Multi Select',
				'section' => 'our_first_section',
				'type' => 'multiselect',
				'options' => array(
					'option1' => 'Option 1',
					'option2' => 'Option 2',
					'option3' => 'Option 3',
					'option4' => 'Option 4',
					'option5' => 'Option 5',
				),
				'default' => array()
			),
			array(
				'uid' => 'awesome_radio',
				'label' => 'Sample Radio Buttons',
				'section' => 'our_first_section',
				'type' => 'radio',
				'options' => array(
					'option1' => 'Option 1',
					'option2' => 'Option 2',
					'option3' => 'Option 3',
					'option4' => 'Option 4',
					'option5' => 'Option 5',
				),
				'default' => array()
			),
			array(
				'uid' => 'awesome_checkboxes',
				'label' => 'Sample Checkboxes',
				'section' => 'our_first_section',
				'type' => 'checkbox',
				'options' => array(
					'option1' => 'Option 1',
					'option2' => 'Option 2',
					'option3' => 'Option 3',
					'option4' => 'Option 4',
					'option5' => 'Option 5',
				),
				'default' => array()
			)
		);

		foreach( $pages as $option_group => $fields ){
			foreach( $fields as $field ){
				add_settings_field( $field['uid'], $field['label'], array( $this, 'field_callback' ), $option_group, $field['section'], $field );
				register_setting( $option_group, $field['uid'], array(
					'sanitize_callback' => function( $value ) use ( $field ) {
						return $this->sanitize_field( $value, $field );
					}
				) );
			}
		}
	}

	/**
	 * Sanitize a setting before it is saved, based on its field definition.
	 */
	public function sanitize_field( $value, $field ) {

		switch( $field['uid'] ){
			// Comma-separated codes listed in the reader's menu: always a subset of the enabled languages
			case 'matr_menu_languages':
				$enabled = isset( $_POST['matr_enabled_languages'] ) ? wp_unslash( $_POST['matr_enabled_languages'] ) : get_option( 'matr_enabled_languages', '' );
				return implode( ',', array_intersect( $this->sanitize_language_codes( $value ), $this->sanitize_language_codes( $enabled ) ) );

			// One language code, e.g. "en" or "zh-TW"
			case 'matr_language_primary':
				$codes = $this->sanitize_language_codes( $value );
				return !empty( $codes ) ? $codes[0] : Matr_Public::get_default_source_language();

			// Comma-separated language codes, e.g. "es,pt,zh-TW". Never includes the source language.
			case 'matr_enabled_languages':
				// Both are saved by the same form, so prefer the source language being submitted now
				$source = isset( $_POST['matr_language_primary'] ) ? $this->sanitize_language_codes( wp_unslash( $_POST['matr_language_primary'] ) ) : array();
				$source = !empty( $source ) ? $source[0] : get_option( 'matr_language_primary', Matr_Public::get_default_source_language() );
				$codes  = array_diff( $this->sanitize_language_codes( $value ), array( $source ) );
				return implode( ',', $codes );

			// Comma-separated post IDs
			case 'matr_excluded_posts':
				$ids = array_filter( array_map( 'absint', explode( ',', (string) $value ) ) );
				return implode( ',', array_unique( $ids ) );

			// Never echoed back to the form, so an empty submission means "keep the saved key"
			case 'matr_service_api_key':
				$value = sanitize_text_field( (string) $value );
				return ( $value === '' ) ? get_option( 'matr_service_api_key', '' ) : $value;

			case 'matr_about_url':
				return esc_url_raw( trim( (string) $value ) );

			case 'matr_excluded_tag_id':
				$id = absint( $value );
				return $id ? (string) $id : '';

			// Terms separated by "||"
			case 'matr_excluded_terms':
				$terms = array_filter( array_map( 'sanitize_text_field', explode( '||', (string) $value ) ) );
				return implode( '||', $terms );
		}

		switch( $field['type'] ){
			case 'select':
			case 'multiselect':
			case 'radio':
			case 'checkbox':
				$allowed = isset( $field['options'] ) ? array_map( 'strval', array_keys( $field['options'] ) ) : array();
				return array_values( array_intersect( array_map( 'strval', (array) $value ), $allowed ) );

			case 'number':
				return is_numeric( $value ) ? $value + 0 : '';

			case 'textarea':
				return sanitize_textarea_field( (string) $value );

			default:
				return sanitize_text_field( (string) $value );
		}
	}

	/**
	 * Valid, unique language codes from a comma-separated string.
	 */
	private function sanitize_language_codes( $value ) {
		$codes = array_map( 'trim', explode( ',', (string) $value ) );
		$codes = array_filter( $codes, function( $code ) {
			return (bool) preg_match( '/^[a-z]{2,3}(-[A-Za-z]{2,4})?$/', $code );
		} );
		return array_values( array_unique( $codes ) );
	}

	public function field_callback( $arguments ) {

		$value = get_option( $arguments['uid'] );

		if( ! $value && isset($arguments['default']) ) {
			$value = $arguments['default'];
		}

		$uid         = esc_attr( $arguments['uid'] );
		$placeholder = (isset($arguments['placeholder'])) ? esc_attr( $arguments['placeholder'] ) : '';

		$extra_attributes = '';

		// The API key is never printed into the page
		if ( $arguments['uid'] === 'matr_service_api_key' ) {
			// Not a login password: keep browsers and password managers (1Password, LastPass, Bitwarden, Dashlane) away
			$extra_attributes = ' autocomplete="off" data-1p-ignore data-lpignore="true" data-bwignore="true" data-form-type="other" spellcheck="false"';
			if ( defined( 'MATR_GOOGLE_API_KEY' ) && MATR_GOOGLE_API_KEY ) {
				echo '<input type="password" disabled placeholder="' . esc_attr( 'Defined in wp-config.php' ) . '" />';
				echo '<p class="description">' . esc_html( 'Using MATR_GOOGLE_API_KEY from wp-config.php.' ) . '</p>';
				return;
			}
			$value       = '';
			// Identify the saved key by its last 4 characters only
			$saved_key   = (string) get_option( 'matr_service_api_key' );
			$placeholder = $saved_key !== '' ? esc_attr( sprintf( 'Saved key ending in %s', substr( $saved_key, -4 ) ) ) : '';
		}

		switch( $arguments['type'] ){
			case 'text':
			case 'password':
			case 'number':
			case 'hidden':
				printf( '<input name="%1$s" id="%1$s" type="%2$s" placeholder="%3$s" value="%4$s"%5$s />', $uid, esc_attr( $arguments['type'] ), $placeholder, esc_attr( is_scalar( $value ) ? $value : '' ), $extra_attributes );
				break;


			case 'textarea':
				printf( '<textarea name="%1$s" id="%1$s" placeholder="%2$s" rows="5" cols="50">%3$s</textarea>', $uid, $placeholder, esc_textarea( is_scalar( $value ) ? $value : '' ) );
				break;

			case 'select':
			case 'multiselect':
				if( ! empty ( $arguments['options'] ) && is_array( $arguments['options'] ) ){
					$value = (array) $value;
					$attributes = '';
					$options_markup = '';
					foreach( $arguments['options'] as $key => $label ){
						$options_markup .= sprintf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( in_array( (string) $key, $value, true ), true, false ), esc_html( $label ) );
					}
					if( $arguments['type'] === 'multiselect' ){
						$attributes = ' multiple="multiple" ';
					}
					printf( '<select name="%1$s[]" id="%1$s" %2$s>%3$s</select>', $uid, $attributes, $options_markup );
				}
				break;

			case 'radio':
			case 'checkbox':
				if( ! empty ( $arguments['options'] ) && is_array( $arguments['options'] ) ){
					$value = (array) $value;
					$options_markup = '';
					$iterator = 0;
					foreach( $arguments['options'] as $key => $label ){
						$iterator++;
						$checked = (in_array((string) $key, $value, true)) ? 'checked' : '';
						$options_markup .= sprintf( '<label for="%1$s_%6$s"><input id="%1$s_%6$s" name="%1$s[]" type="%2$s" value="%3$s" %4$s /> %5$s</label><br/>', $uid, esc_attr( $arguments['type'] ), esc_attr( $key ), $checked, esc_html( $label ), $iterator );
					}
					printf( '<fieldset>%s</fieldset>', $options_markup );
				}
				break;
		}

		if( isset($arguments['helper']) && $helper = $arguments['helper'] ){
			printf( '<span class="helper"> %s</span>', esc_html( $helper ) );
		}

		if( isset($arguments['supplimental']) && $supplimental = $arguments['supplimental'] ){
			printf( '<p class="description">%s</p>', esc_html( $supplimental ) );
		}

	}

	/**
	 * Auto-suggest requests: admins only, with a valid nonce.
	 * Results are plain-text lines; jQuery suggest renders them as HTML, so they are escaped.
	 */
	/**
	 * Delete saved translation files (Cache page). Admins only, with a nonce. Every path must
	 * resolve to a .json file inside MATR_TRANSLATION_PATH.
	 */
	public function delete_translations() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( '', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'matr_delete_translations' );

		if ( isset( $_POST['matr_delete_one'] ) ) {
			$files = array( wp_unslash( $_POST['matr_delete_one'] ) );
		} else {
			$files = isset( $_POST['files'] ) ? (array) wp_unslash( $_POST['files'] ) : array();
		}

		$root    = realpath( MATR_TRANSLATION_PATH );
		$deleted = 0;
		foreach ( $files as $file ) {
			$path = $root ? realpath( $root . '/' . ltrim( (string) $file, '/' ) ) : false;
			if ( ! $path || strpos( $path, $root . DIRECTORY_SEPARATOR ) !== 0 || substr( $path, -5 ) !== '.json' || ! is_file( $path ) ) {
				continue;
			}
			wp_delete_file( $path );
			if ( ! file_exists( $path ) ) {
				$deleted++;
				// Tidy up the year and language folders once empty, apart from their index.html
				foreach ( array( dirname( $path ), dirname( $path, 2 ) ) as $dir ) {
					if ( $dir !== $root && strpos( $dir, $root . DIRECTORY_SEPARATOR ) === 0 && ! array_diff( (array) scandir( $dir ), array( '.', '..', 'index.html' ) ) ) {
						wp_delete_file( $dir . '/index.html' );
						rmdir( $dir );
					}
				}
			}
		}

		$args = array( 'page' => 'matr-cache', 'matr_deleted' => $deleted );
		if ( ! empty( $_POST['matr_lang'] ) ) {
			$args['matr_lang'] = sanitize_key( wp_unslash( $_POST['matr_lang'] ) );
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	private function verify_lookup_request() {
		check_ajax_referer( 'matr_lookup' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( '', '', array( 'response' => 403 ) );
		}
		return isset( $_REQUEST['q'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['q'] ) ) : '';
	}

	/**
	 * Exclusions post auto-suggest
	 */
	public function post_lookup() {
		global $wpdb;
		$search = $this->verify_lookup_request();
		$query = $wpdb->prepare(
			"SELECT ID, post_title FROM {$wpdb->posts}
			WHERE post_title LIKE %s
			AND post_type = 'post'
			AND post_status = 'publish'
			ORDER BY post_title ASC LIMIT 10",
			'%' . $wpdb->esc_like( $search ) . '%'
		);
		foreach ($wpdb->get_results($query) as $row) {
			$title = $row->post_title;
			$id = (int) $row->ID;
			echo esc_html( "$title ($id)" ) . "\n";
		}
		wp_die();
	}
	public function tag_lookup() {
		$search = $this->verify_lookup_request();
		$args = array(
			'taxonomy'   => 'post_tag',
			'hide_empty' => false,
			'name__like' => $search,
			'number'     => 10,
		);
		$tags = get_terms($args);
		if ( ! is_wp_error( $tags ) ) {
			foreach ($tags as $tag) {
				$name = $tag->name;
				$id = (int) $tag->term_id;
				echo esc_html( "$name ($id)" ) . "\n";
			}
		}
		wp_die();
	}
}
