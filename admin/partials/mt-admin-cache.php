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


function get_translation_files(){

	function endsWith($haystack, $needle) {
		$length = strlen($needle);
		if ($length == 0) {
			return true;
		}
		return (substr($haystack, -$length) === $needle);
	}

	$directory = TRANSLATION_PATH; // Replace with the actual directory path
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS),
		RecursiveIteratorIterator::SELF_FIRST
	);
	$dir = array();
	foreach ($iterator as $item) {
		$path = $item->getPathname();
		if ($item->isFile()) {
			$endsWithWorld = endsWith($path, ".json");
			if ($endsWithWorld) {
				$dir[] = str_replace(TRANSLATION_PATH, '', $path);
			}
		} elseif ($item->isDir()) {
			$dir[] = str_replace(TRANSLATION_PATH, '', $path);
		}
	}
	return $dir;
}

$files = get_translation_files();

?>
<!-- This file should primarily consist of HTML with a little bit of PHP. -->

<div class="wrap">
	<div id="mt-cache" class="limit-width">

		<div id="mt-org-options">
			<ul>
				<li class="all"><a href="#all" class="current" aria-current="page">All <span class="count">(5)</span></a> |</li>
				<li class="publish"><a href="#year">By Year</a> |</li>
				<li class="draft"><a href="#language">By Language</a></li>
			</ul>
		</div>

		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<td id="cb" class="manage-column column-cb check-column">
						<input id="cb-select-all-1" type="checkbox">
						<label for="cb-select-all-1"><span class="screen-reader-text">Select All</span></label>
					</td>
					<th scope="col">File</th>
					<th scope="col">Actions</th>
				</tr>
			</thead>
			<tbody>
			<?php 

				$i = 0;
				foreach( $files as $file ):
					$i++;
				?>

				<tr id="mt-tr-lang-<?= $i ?>">
					<th scope="row" class="check-column">
						<input id="mt-cb-lang-<?= $i ?>" class="mt-cb-lang" type="checkbox" name="post[]" value="<?= $i ?>">
						<label for="cb-select-<?= $i ?>"><span class="screen-reader-text">Select file</span></label>
					</th>
					<td><?= $file; ?></td>
					<td>
						<span class="dashicons dashicons-admin-links"></span>
						<span class="dashicons dashicons-trash"></span>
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
					<th scope="col">Language</th>
					<th scope="col">Code</th>
				</tr>
			</tfoot>
		</table>

	</div>

	<form method="POST" action="options.php">
		<?php
			settings_fields( 'smashing_fields' );
			do_settings_sections( 'smashing_fields' );
			submit_button();
		?>
	</form>
</div>
