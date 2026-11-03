<?php

$submenu_html = '';
foreach($this->pages as $key => $page) {
	$activeClass = ($page_name === $key) ? ' is-active' : '';
	$submenu_html .= implode("", array(
		"\n<a class=\"matr-tab {$activeClass}\" href=\"" . esc_url( $this->get_page_url( $key ) ) . "\">",
			esc_html( $page['title'] ),
		"</a>"
	));
}

?>
<style>


</style>

<div class="matr-admin-page">

	<div class="matr-admin-toolbar">
		<div class="matr-admin-toolbar-inner">
			<div class="matr-nav-wrap">
				<a href="<?= esc_url( $this->get_page_url( 'settings' ) ); ?>" class="matr-logo">
					<img src="<?= esc_url( plugin_dir_url( MATR_PATH . 'mt.php' ) . 'assets/images/matr-logo.svg' ); ?>" alt="MT" title="Machine Translations">
					<!-- <div class="matr-pro-label">PRO</div> -->
				</a>
				<h2>Machine Translations</h2>
				<?= $submenu_html; ?>
			</div>
			<div class="matr-nav-promo-wrap">
				<a href="https://restofworld.org/" target="_blank" class="matr-nav-row-logo">
					<span>Brought to you by</span>
					<img src="<?= esc_url( plugin_dir_url( MATR_PATH . 'mt.php' ) . 'assets/images/row-logo.svg' ); ?>" alt="Rest of World">
					<!-- <span>and many contributors!</span> -->
				</a>
			</div>
		</div>
	</div>

	<div class="matr-headerbar">
		<h1 class="matr-page-title"><?= esc_html( $this->pages[$page_name]['title'] ); ?></h1>
	</div>

	<div class="wrap">
		<?php
		if ( isset( $_GET['settings-updated'] ) && $_GET['settings-updated'] ){
			$this->admin_notice();
		} ?>
	</div>