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
?>
<!-- This file should primarily consist of HTML with a little bit of PHP. -->

<div class="wrap limit-width">
	<form method="POST" action="options.php">
		<?php
			settings_fields( 'matr-settings' );
			do_settings_sections( 'matr-settings' );
			submit_button();
		?>
	</form>
</div>
