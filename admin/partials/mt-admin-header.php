<?php

$submenu_html = '';
foreach($this->pages as $key => $page) {
	if (!isset($page['hide_from_menu'])) {
		$activeClass = ($page_name === $key) ? ' is-active' : '';
		$submenu_html .= implode("", array(
			"\n<a class=\"mt-tab {$activeClass}\" href=\"/wp-admin/admin.php?page={$this->plugin_name}-{$key}\">",
				"{$page['title']}",
			"</a>"
		));	
	}
}

?>
<style>


</style>

<div class="mt-admin-page">

	<div class="mt-admin-toolbar">
		<div class="mt-admin-toolbar-inner">
			<div class="mt-nav-wrap">
				<a href="/wp-admin/admin.php?page=mt-settings" class="mt-logo">
					<img src="/wp-content/plugins/<?= $this->plugin_name; ?>/assets/images/mt-logo.svg" alt="MT" title="Machine Translations">
					<!-- <div class="mt-pro-label">PRO</div> -->
				</a>
				<h2>Machine Translations</h2>
				<?= $submenu_html; ?>
			</div>
			<div class="mt-nav-promo-wrap">
				<a href="https://restofworld.org/?utm_source=acf_plugin&amp;utm_medium=referral&amp;utm_campaign=bx_prod_referral&amp;utm_content=acf_pro_plugin_topbar_logo" target="_blank" class="mt-nav-row-logo">
					<span>Brought to you by</span>
					<img src="/wp-content/plugins/<?= $this->plugin_name; ?>/assets/images/row-logo.svg" alt="Rest of World">
					<!-- <span>and many contributors!</span> -->
				</a>
			</div>
		</div>
	</div>

	<div class="mt-headerbar">
		<h1 class="mt-page-title"><?= $this->pages[$page_name]['title']; ?></h1>
	</div>

	<div class="wrap">
		<?php
		if ( isset( $_GET['settings-updated'] ) && $_GET['settings-updated'] ){
			$this->admin_notice();
		} ?>
	</div>