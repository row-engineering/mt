<?php

/**
 * Documentation page: renders docs/user-guide.md (default) and docs/developer-guide.md, in tabs.
 *
 * @link       https://github.com/row-engineering/mt
 * @since      1.0.0
 *
 * @package    Matr
 * @subpackage Matr/admin/partials
 */

require_once MATR_PATH . 'admin/class-matr-markdown.php';

$matr_docs = array(
	'user'      => array( 'title' => 'User Guide',      'file' => 'user-guide.md' ),
	'developer' => array( 'title' => 'Developer Guide', 'file' => 'developer-guide.md' ),
);
$matr_doc = isset( $_GET['doc'] ) ? sanitize_key( wp_unslash( $_GET['doc'] ) ) : 'user';
if ( ! isset( $matr_docs[ $matr_doc ] ) ) {
	$matr_doc = 'user';
}

$matr_doc_url = function( $key ) {
	return add_query_arg( 'doc', $key, $this->get_page_url( 'documentation' ) );
};

/*
	A path relative to docs/ as a path relative to the plugin folder,
	e.g. "examples/orbis-integration.php" or "../LICENSE"
*/
$matr_plugin_path = function( $path ) {
	$path = preg_replace( '#(^|/)\./#', '$1', 'docs/' . $path );
	while ( preg_match( '#[^/]+/\.\./#', $path ) ) {
		$path = preg_replace( '#[^/]+/\.\./#', '', $path, 1 );
	}
	return $path;
};

/*
	Links in the guides: the other guide opens its tab, anchors stay on the page, other files in
	the repository open on GitHub, and full URLs are unchanged.
*/
$matr_resolve_link = function( $url ) use ( $matr_docs, $matr_doc_url, $matr_plugin_path ) {
	if ( preg_match( '#^(https?:|mailto:|\#)#', $url ) ) {
		return $url;
	}
	$parts  = explode( '#', $url, 2 );
	$anchor = isset( $parts[1] ) ? '#' . $parts[1] : '';
	foreach ( $matr_docs as $key => $doc ) {
		if ( basename( $parts[0] ) === $doc['file'] ) {
			return $matr_doc_url( $key ) . $anchor;
		}
	}
	return 'https://github.com/row-engineering/mt/blob/main/' . $matr_plugin_path( $parts[0] ) . $anchor;
};

/*
	Images in the guides: served from this site's copy of the plugin. Full URLs are unchanged.
*/
$matr_resolve_image = function( $url ) use ( $matr_plugin_path ) {
	if ( preg_match( '#^https?:#', $url ) ) {
		return $url;
	}
	return plugin_dir_url( MATR_PATH . 'mt.php' ) . $matr_plugin_path( $url );
};

$matr_file     = MATR_PATH . 'docs/' . $matr_docs[ $matr_doc ]['file'];
$matr_markdown = is_readable( $matr_file ) ? file_get_contents( $matr_file ) : false;
?>

<div id="matr-page-documentation" class="wrap">

	<nav class="nav-tab-wrapper">
		<?php foreach ( $matr_docs as $matr_key => $matr_item ) : ?>
			<a href="<?= esc_url( $matr_doc_url( $matr_key ) ); ?>" class="nav-tab<?= $matr_key === $matr_doc ? ' nav-tab-active' : ''; ?>"<?= $matr_key === $matr_doc ? ' aria-current="page"' : ''; ?>><?= esc_html( $matr_item['title'] ); ?></a>
		<?php endforeach; ?>
	</nav>

	<div class="matr-docs">
		<?php if ( $matr_markdown === false ) : ?>
			<div class="notice notice-error inline"><p>Missing <code>docs/<?= esc_html( $matr_docs[ $matr_doc ]['file'] ); ?></code>.</p></div>
		<?php else : ?>
			<?= ( new Matr_Markdown( $matr_resolve_link, $matr_resolve_image ) )->render( $matr_markdown ); ?>
		<?php endif; ?>
	</div>

</div>
