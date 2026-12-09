<?php

/**
 * Provide a admin area view for the plugin
 *
 * This file is used to markup the admin-facing aspects of the plugin.
 *
 * @link       plugin_name.com/team
 * @since      1.0.0
 *
 * @package    PluginName
 * @subpackage PluginName/admin/partials
 */

$file_lang_supported = 'data/google_v2_lang_support.json';

$lang_list_supported = array();

if (file_exists(MATR_PATH . $file_lang_supported)) {
	$tmp = file_get_contents( MATR_PATH . $file_lang_supported );
	if (!empty($tmp)) {

		$json = json_decode($tmp, true);
		$data = $json['languages'];

		foreach($data as $l) {
			$lang_list_supported[] = $l;
		}
	}
}

$text_empty = '<span class="screen-reader-text">No description</span>';

/*
	Example URL per language, using the most recent published post so it matches
	the site's real permalink structure (including any trailing slash).
*/
$example_post = get_posts( array( 'numberposts' => 1, 'post_status' => 'publish', 'post_type' => 'post' ) );
$example_post = !empty( $example_post ) ? $example_post[0] : false;

/*
	Languages live when the page loaded: enabled and the service switched on. Only these
	have translation URLs, so only these are linked.
*/
$matr_service_status = get_option( 'matr_service_status' );
$matr_live_languages = array();
if ( !empty( $matr_service_status ) && $matr_service_status[0] === 'enabled' && Matr_Public::$instance ) {
	$matr_live_languages = array_map( 'strval', array_keys( Matr_Public::$instance->get_enabled_languages() ) );
}

// Languages with their own disclaimer text; the rest use the generic (English) text
$matr_own_text_languages = Matr_Public::$instance ? array_map( 'strval', array_keys( Matr_Public::$instance->get_languages() ) ) : array();

/*
	"In menu": languages listed in the reader's language menu. Enabled languages work at their
	URLs either way, so they can be reviewed before readers are offered them. Until this has
	been saved, enabled languages follow their definition's 'public' default.
*/
$matr_enabled_codes = array_filter( array_map( 'trim', explode( ',', (string) get_option( 'matr_enabled_languages' ) ) ) );
$matr_menu_option   = get_option( 'matr_menu_languages', false );
$matr_in_menu = function( $code ) use ( $matr_enabled_codes, $matr_menu_option ) {
	if ( ! in_array( $code, $matr_enabled_codes, true ) ) {
		return false;
	}
	if ( $matr_menu_option !== false ) {
		return in_array( $code, array_map( 'trim', explode( ',', (string) $matr_menu_option ) ), true );
	}
	$language = Matr_Public::$instance ? Matr_Public::$instance->get_language( $code ) : false;
	return $language && !empty( $language['public'] );
};

$matr_language_primary = get_option( 'matr_language_primary' );
if (empty($matr_language_primary)) {
	$matr_language_primary = Matr_Public::get_default_source_language();
}

?>
<!-- This file should primarily consist of HTML with a little bit of PHP. -->

<div class="wrap">

	<div id="matr-language-primary" class="limit-width">
		<div class="actions">
			<label for="action-select-primary-language">Source language</label>
			<select name="action-select-primary-language" id="action-select-primary-language">
			<?php
				foreach( $lang_list_supported as $lang ):
					$langCode  = explode(',', $lang[1])[0];
					$label = str_replace(',', ', ', $lang[1]);

					$attr = '';
					if ($langCode === $matr_language_primary) {
						$attr = ' selected';
					}
				?>
				<option value="<?= esc_attr( $langCode ) ?>"<?= $attr; ?>><?= esc_html( $lang[0] ); ?></option>
				<?php  endforeach; ?>
			</select>
		</div>
	</div>

	<div id="matr-language-list" class="limit-width">
		<p class="description"><strong>Enabled</strong> languages are translated and work at their own addresses. Enabling more languages may increase your service costs. Choose <strong>Visible</strong> to list a language in the reader's language menu.</p>
		<?php if ( ! get_option( 'permalink_structure' ) ) : ?>
			<div class="notice notice-warning inline"><p>
				Translations need pretty permalinks. <a href="<?= esc_url( admin_url( 'options-permalink.php' ) ); ?>">Choose a permalink structure</a> other than "Plain".
			</p></div>
		<?php endif; ?>
		<div class="matr-table-scroll">
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<td id="cb" class="manage-column column-cb check-column">
						<input id="cb-select-all-1" type="checkbox">
						<label for="cb-select-all-1"><span class="screen-reader-text">Select All</span></label>
					</td>
					<th scope="col" class="matr-col-language">Language</th>
					<th scope="col" class="matr-col-code">Code</th>
					<th scope="col" class="matr-col-structure">Structure</th>
					<th scope="col" class="matr-col-disclaimer">Disclaimer</th>
					<th scope="col" class="matr-col-menu">Visible</th>
				</tr>
			</thead>
			<tbody>
			<?php 


				$i = 0;
				foreach( $lang_list_supported as $lang ):
					$i++;
					$langCode  = explode(',', $lang[1])[0];
					$langLabel = str_replace(',', ', ', $lang[1]);
					$langUrl   = $example_post ? matr_get_translation_url( $example_post, $langCode ) : false;
					$langPath  = $langUrl ? wp_make_link_relative( $langUrl ) : '—';

					// The source language can't also be a target. Compare codes: the label can list several ("zh, zh-CN")
					$is_disabled = '';
					if ($matr_language_primary === $langCode) {
						$is_disabled = ' disabled';
					}
				?>

				<tr id="matr-tr-lang-<?= esc_attr( $langCode ) ?>">
					<th scope="row" class="check-column">
						<input id="matr-cb-lang-<?= $i ?>" <?= $is_disabled ?> class="matr-cb-lang" type="checkbox" name="post[]" value="<?= esc_attr( $langCode ) ?>">
						<label for="matr-cb-lang-<?= $i ?>"><span class="screen-reader-text">Enable <?= esc_html( $lang[0] ); ?></span></label>
					</th>
					<td><?= esc_html( $lang[0] ); ?></td>
					<td><?= esc_html( $langLabel ); ?></td>
					<td class="matr-lang-path"><?php if ( $langUrl && in_array( $langCode, $matr_live_languages, true ) ) : ?><a href="<?= esc_url( $langUrl ); ?>" target="_blank" rel="noopener"><?= esc_html( $langPath ); ?></a><?php else : ?><?= esc_html( $langPath ); ?><?php endif; ?></td>
					<td class="matr-lang-text"><?= in_array( $langCode, $matr_own_text_languages, true ) ? 'Own text' : '<span class="description">Generic (English)</span>'; ?></td>
					<td class="matr-lang-menu">
						<input id="matr-cb-menu-<?= $i ?>" class="matr-cb-menu" type="checkbox" value="<?= esc_attr( $langCode ) ?>"<?= $matr_in_menu( $langCode ) ? ' checked' : ''; ?><?= in_array( $langCode, $matr_enabled_codes, true ) && $is_disabled === '' ? '' : ' disabled'; ?>>
						<label for="matr-cb-menu-<?= $i ?>"><span class="screen-reader-text">Show <?= esc_html( $lang[0] ); ?> in the language menu</span></label>
					</td>
				</tr>

			<?php  endforeach; ?>
			</tbody>
			<tfoot style="display: none;">
				<tr>
					<td class="manage-column column-cb check-column">
						<input id="cb-select-all-2" type="checkbox">
						<label for="cb-select-all-2"><span class="screen-reader-text">Select All</span></label>
					</td>
					<th scope="col" class="matr-col-language">Language</th>
					<th scope="col" class="matr-col-code">Code</th>
					<th scope="col" class="matr-col-structure">Structure</th>
					<th scope="col" class="matr-col-disclaimer">Disclaimer</th>
					<th scope="col" class="matr-col-menu">In menu</th>
				</tr>
			</tfoot>
		</table>
		</div>

	</div>

	<form method="POST" action="options.php">
		<?php
			settings_fields( 'matr-languages' );
			do_settings_sections( 'matr-languages' );
			submit_button();
		?>
	</form>
</div>

<script>
	var LangControls = {
		init: function(){
			const el = document.getElementById('matr-language-list')
			this.updateCurrentLanguages(el)
			this.manageAvailableSourceLanguages()
			// Sync the saved field with the checkboxes, so saving without changes keeps the current menu
			this.updateMenuLanguages(el)
			this.addEvents(el)
		},

		addEvents: function(el){
			const self = this;
			el.addEventListener('change', function(event) {
				if (event.target.type !== 'checkbox') {
					return
				}
				// Enabling a language doesn't put it in the menu; disabling takes it out
				if (event.target.classList.contains('matr-cb-lang')) {
					self.syncMenuCheckbox(event.target)
				} else if (event.target.id.indexOf('cb-select-all') === 0) {
					// "Select all" ticks the rows without change events
					el.querySelectorAll('input.matr-cb-lang[type=checkbox]').forEach(function(cb) {
						self.syncMenuCheckbox(cb)
					})
				}
				self.updateEnabledLanguages(el)
				self.updateMenuLanguages(el)
				self.manageAvailableSourceLanguages()
			});

			document.getElementById('action-select-primary-language').addEventListener('change', function(event) {
				self.updatePrimaryLanguage(event.target.value)
				self.manageAvailableSourceLanguages()
			});
		},

		manageAvailableSourceLanguages: function(){
			console.log('manageAvailableSourceLanguages')
			let enabledLanguages= document.getElementById('matr_enabled_languages').value
			if (enabledLanguages.length > 0) {
				enabledLanguages = enabledLanguages.split(',')
			} else {
				enabledLanguages = []
			}

			console.log('enabledLanguages', enabledLanguages)

			let primaryLangEls = document.querySelectorAll('#action-select-primary-language option')
			primaryLangEls = [...primaryLangEls]
			primaryLangEls.forEach(function(cb) {
				
				if (enabledLanguages.indexOf(cb.value) !== -1) {
					cb.disabled = true
				} else {
					cb.disabled = false
				}
			})
		},

		updatePrimaryLanguage: function(langCode){
			let langCheckBoxEls = document.querySelectorAll('#matr-language-list input.matr-cb-lang[type=checkbox]')
			langCheckBoxEls = [...langCheckBoxEls]
			langCheckBoxEls.forEach(function(cb) {
				cb.disabled = (cb.value === langCode) ? true : false
				// A language that becomes the source is no longer a target
				if (cb.disabled) {
					cb.checked = false
				}
				this.syncMenuCheckbox(cb)
			}, this)
			document.getElementById('matr_language_primary').value = langCode
			this.updateEnabledLanguages(document.getElementById('matr-language-list'))
			this.updateMenuLanguages(document.getElementById('matr-language-list'))
		},

		updateCurrentLanguages: function(el){
			var enabledLangEl = document.getElementById('matr_enabled_languages')
			if (enabledLangEl.value) {

				const enabledLangs = enabledLangEl.value.split(',')
				const tbodyEl = el.querySelector('table tbody')

				let i = 0;
				let lastLang = false
				let checkboxEls = el.querySelectorAll('input.matr-cb-lang[type=checkbox]')
				checkboxEls = [...checkboxEls].reverse()

				checkboxEls.forEach(function(cb) {
					if (enabledLangs.indexOf(cb.value) > -1) {
						const rowEl = document.getElementById('matr-tr-lang-' + cb.value)
						tbodyEl.removeChild(rowEl)
						tbodyEl.insertBefore(rowEl, tbodyEl.firstChild)
						cb.checked = true
						if (i === 0) { lastLang = rowEl }
						i++
					}
				})

				if (lastLang) {
					lastLang.classList.add('matr-lang-last')
				}
			}
		},

		syncMenuCheckbox: function(enableCb){
			const rowEl = enableCb.closest('tr')
			const menuCb = rowEl ? rowEl.querySelector('input.matr-cb-menu') : null
			if (menuCb) {
				menuCb.disabled = !enableCb.checked || enableCb.disabled
				if (menuCb.disabled) {
					menuCb.checked = false
				}
			}
		},

		updateMenuLanguages: function(el){
			const menuEls = el.querySelectorAll('input.matr-cb-menu[type=checkbox]:checked:not(:disabled)')
			let menuLanguages = []
			menuEls.forEach(function(cb) {
				menuLanguages.push(cb.value)
			})
			const field = document.getElementById('matr_menu_languages')
			if (field) {
				field.value = menuLanguages.join(',')
			}
		},

		updateEnabledLanguages: function(el){
			const checkboxEls = el.querySelectorAll('input.matr-cb-lang[type=checkbox]:checked:not(:disabled)')
			let enabledLanguages = []
			checkboxEls.forEach(function(cb) {
				enabledLanguages.push(cb.value)
			})
			document.getElementById('matr_enabled_languages').value = enabledLanguages.join(',')
		}
	};
	LangControls.init();
</script>

