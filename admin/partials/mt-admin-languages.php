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

if (file_exists(MT_PATH . $file_lang_supported)) {
	$tmp = file_get_contents( MT_PATH . $file_lang_supported );
	if (!empty($tmp)) {

		$json = json_decode($tmp, true);
		$data = $json['languages'];

		foreach($data as $l) {
			$lang_list_supported[] = $l;
		}
	}
}

$text_empty = '<span class="screen-reader-text">No description</span>';

$mt_language_primary = get_option( 'mt_language_primary' );
if (empty($mt_language_primary)) {
	$mt_language_primary = 'en';
}

?>
<!-- This file should primarily consist of HTML with a little bit of PHP. -->

<div class="wrap">

	<div id="mt-language-primary" class="limit-width">
		<div class="actions">
			<label for="action-select-primary-language">Source language</label>
			<select name="action-select-primary-language" id="action-select-primary-language">
			<?php
				foreach( $lang_list_supported as $lang ):
					$langCode  = explode(',', $lang[1])[0];
					$label = str_replace(',', ', ', $lang[1]);

					$attr = '';
					if ($langCode === $mt_language_primary) {
						$attr = ' selected';
					}
				?>
				<option value="<?= $langCode ?>"<?= $attr; ?>><?= $lang[0]; ?></option>
				<?php  endforeach; ?>
			</select>
		</div>
	</div>

	<div id="mt-language-list" class="limit-width">
		<p class="description">Enabling more langauges may increase your service costs. Please budget accordingly.</p>
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<td id="cb" class="manage-column column-cb check-column">
						<input id="cb-select-all-1" type="checkbox">
						<label for="cb-select-all-1"><span class="screen-reader-text">Select All</span></label>
					</td>
					<th scope="col">Language</th>
					<th scope="col">Code</th>
					<th scope="col">Structure</th>
				</tr>
			</thead>
			<tbody>
			<?php 

				$structure = get_option( 'permalink_structure' ); 
				if ($structure) {
					$structure = str_replace(
						array('%year%', '%monthnum%', '%day%', '%post_id%', '%' ),
						array(date("Y"), date("m"), date("d"), '12345', '' ),
						$structure
					);
				}

				$i = 0;
				foreach( $lang_list_supported as $lang ):
					$i++;
					$langCode  = explode(',', $lang[1])[0];
					$langLabel = str_replace(',', ', ', $lang[1]);
					$langPath  = strtolower(str_replace('//', '/', $structure . '/' . $langCode . '/'));

					$is_disabled = '';
					if ($mt_language_primary === $langLabel) {
						$is_disabled = ' disabled';
					}
				?>

				<tr id="mt-tr-lang-<?= $langCode ?>">
					<th scope="row" class="check-column">
						<input id="mt-cb-lang-<?= $i ?>" <?= $is_disabled ?> class="mt-cb-lang" type="checkbox" name="post[]" value="<?= $langCode ?>">
						<label for="cb-select-<?= $i ?>"><span class="screen-reader-text">Enable <?= $lang[0]; ?></span></label>
					</th>
					<td><?= $lang[0]; ?></td>
					<td><?= $langLabel; ?></td>
					<td class="mt-lang-path"><?= $langPath; ?></td>
				</tr>

			<?php  endforeach; ?>
			</tbody>
			<tfoot style="display: none;">
				<tr>
					<td class="manage-column column-cb check-column">
						<input id="cb-select-all-2" type="checkbox">
						<label for="cb-select-all-2"><span class="screen-reader-text">Select All</span></label>
					</td>
					<th scope="col">Language</th>
					<th scope="col">Code</th>
					<th scope="col">Structure</th>
				</tr>
			</tfoot>
		</table>

	</div>

	<form method="POST" action="options.php">
		<?php
			settings_fields( 'mt-languages' );
			do_settings_sections( 'mt-languages' );
			submit_button();
		?>
	</form>
</div>

<script>
	var LangControls = {
		init: function(){
			const el = document.getElementById('mt-language-list')
			this.updateCurrentLanguages(el)
			this.manageAvailableSourceLanguages()
			this.addEvents(el)
		},

		addEvents: function(el){
			const self = this;
			el.addEventListener('click', function(event) {
				if (event.target.type === 'checkbox') {
					self.updateEnabledLanguages(el)
					self.manageAvailableSourceLanguages()
				}
			});

			document.getElementById('action-select-primary-language').addEventListener('change', function(event) {
				self.updatePrimaryLanguage(event.target.value)
				self.manageAvailableSourceLanguages()
			});
		},

		manageAvailableSourceLanguages: function(){
			console.log('manageAvailableSourceLanguages')
			let enabledLanguages= document.getElementById('mt_enabled_languages').value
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
			let langCheckBoxEls = document.querySelectorAll('#mt-language-list input.mt-cb-lang[type=checkbox]')
			langCheckBoxEls = [...langCheckBoxEls]
			langCheckBoxEls.forEach(function(cb) {
				cb.disabled = (cb.value === langCode) ? true : false
			})
			document.getElementById('mt_language_primary').value = langCode
		},

		updateCurrentLanguages: function(el){
			var enabledLangEl = document.getElementById('mt_enabled_languages')
			if (enabledLangEl.value) {

				const enabledLangs = enabledLangEl.value.split(',')
				const tbodyEl = el.querySelector('table tbody')

				let i = 0;
				let lastLang = false
				let checkboxEls = el.querySelectorAll('input.mt-cb-lang[type=checkbox]')
				checkboxEls = [...checkboxEls].reverse()

				checkboxEls.forEach(function(cb) {
					if (enabledLangs.indexOf(cb.value) > -1) {
						const rowEl = document.getElementById('mt-tr-lang-' + cb.value)
						tbodyEl.removeChild(rowEl)
						tbodyEl.insertBefore(rowEl, tbodyEl.firstChild)
						cb.checked = true
						if (i === 0) { lastLang = rowEl }
						i++
					}
				})

				if (lastLang) {
					lastLang.classList.add('mt-lang-last')
				}
			}
		},

		updateEnabledLanguages: function(el){
			const checkboxEls = el.querySelectorAll('input.mt-cb-lang[type=checkbox]:checked')
			let enabledLanguages = []
			checkboxEls.forEach(function(cb) {
				enabledLanguages.push(cb.value)
			})
			document.getElementById('mt_enabled_languages').value = enabledLanguages.join(',')
		}
	};
	LangControls.init();
</script>

