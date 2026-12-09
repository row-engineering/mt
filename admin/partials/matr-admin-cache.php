<?php

/**
 * Saved translations: list, view and delete the files in MATR_TRANSLATION_PATH
 * ({language}/{year}/{post-slug}.json).
 *
 * @link       https://github.com/row-engineering/mt
 * @since      1.0.0
 *
 * @package    Matr
 * @subpackage Matr/admin/partials
 */

$matr_cache_root  = MATR_TRANSLATION_PATH;
$matr_cache_files = array();
$matr_cache_langs = array();

// The folder only exists once something has been translated
if ( is_dir( $matr_cache_root ) ) {
	$matr_iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $matr_cache_root, FilesystemIterator::SKIP_DOTS )
	);
	foreach ( $matr_iterator as $matr_item ) {
		if ( ! $matr_item->isFile() || strtolower( $matr_item->getExtension() ) !== 'json' ) {
			continue;
		}
		$matr_relative = ltrim( str_replace( '\\', '/', substr( $matr_item->getPathname(), strlen( $matr_cache_root ) ) ), '/' );
		$matr_parts    = explode( '/', $matr_relative );
		$matr_lang     = $matr_parts[0];
		$matr_slug     = basename( $matr_relative, '.json' );
		$matr_post     = get_page_by_path( $matr_slug, OBJECT, 'post' );

		$matr_cache_langs[ $matr_lang ] = isset( $matr_cache_langs[ $matr_lang ] ) ? $matr_cache_langs[ $matr_lang ] + 1 : 1;
		$matr_cache_files[] = array(
			'path'  => $matr_relative,
			'lang'  => $matr_lang,
			'slug'  => $matr_slug,
			'post'  => $matr_post,
			'url'   => $matr_post ? matr_get_translation_url( $matr_post, $matr_lang ) : false,
			'size'  => $matr_item->getSize(),
			'saved' => $matr_item->getMTime(),
		);
	}
}

// Newest first
usort( $matr_cache_files, function( $a, $b ) { return $b['saved'] - $a['saved']; } );
ksort( $matr_cache_langs );

// Language filter
$matr_filter = isset( $_GET['matr_lang'] ) ? sanitize_key( wp_unslash( $_GET['matr_lang'] ) ) : '';
if ( $matr_filter !== '' ) {
	$matr_cache_files = array_values( array_filter( $matr_cache_files, function( $file ) use ( $matr_filter ) {
		return strtolower( $file['lang'] ) === $matr_filter;
	} ) );
}

$matr_page_url = admin_url( 'admin.php?page=matr-cache' );

// Translations are saved into the folder, or its nearest existing parent until it's created
$matr_writable_dir = $matr_cache_root;
while ( ! is_dir( $matr_writable_dir ) && dirname( $matr_writable_dir ) !== $matr_writable_dir ) {
	$matr_writable_dir = dirname( $matr_writable_dir );
}
$matr_cache_writable = wp_is_writable( $matr_writable_dir );

$matr_language_name = function( $code ) {
	$language = Matr_Public::$instance ? Matr_Public::$instance->get_language( $code ) : false;
	return $language ? $language['name'] : $code;
};
?>

<div class="wrap">
	<?php if ( isset( $_GET['matr_deleted'] ) ) : $matr_deleted = absint( $_GET['matr_deleted'] ); ?>
		<div class="notice notice-success is-dismissible inline">
			<p><?= esc_html( sprintf( _n( 'Deleted %d saved translation. It will be translated again on its next visit.', 'Deleted %d saved translations. They will be translated again on their next visit.', $matr_deleted, 'matr' ), $matr_deleted ) ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( ! $matr_cache_writable ) : ?>
		<div class="notice notice-warning inline">
			<p><strong>Translations can't be saved.</strong> WordPress can't write to <code><?= esc_html( $matr_writable_dir ); ?></code>. New translations are kept in temporary storage for up to a week, and aren't listed here. After that they're translated, and billed, again. Make the folder writable, or set <code>MATR_TRANSLATION_PATH</code> to one that is (see the Developer Guide).</p>
		</div>
	<?php endif; ?>

	<div id="matr-cache">

		<p class="description">
			Saved translations in <code><?= esc_html( wp_make_link_relative( content_url() ) . substr( $matr_cache_root, strlen( WP_CONTENT_DIR ) ) ); ?></code>.
			Deleting one makes the next visit translate the post again, which calls the translation service.
			Translations are also cleared automatically when a post changes.
		</p>

		<?php if ( empty( $matr_cache_langs ) ) : ?>

			<p><strong>No saved translations yet.</strong> They appear here after a translated page is first visited.</p>

		<?php else : ?>

		<ul class="subsubsub">
			<li><a href="<?= esc_url( $matr_page_url ); ?>"<?= $matr_filter === '' ? ' class="current" aria-current="page"' : ''; ?>>All <span class="count">(<?= (int) array_sum( $matr_cache_langs ); ?>)</span></a></li>
			<?php foreach ( $matr_cache_langs as $matr_lang => $matr_count ) : ?>
				<li>| <a href="<?= esc_url( add_query_arg( 'matr_lang', strtolower( $matr_lang ), $matr_page_url ) ); ?>"<?= $matr_filter === strtolower( $matr_lang ) ? ' class="current" aria-current="page"' : ''; ?>><?= esc_html( $matr_language_name( $matr_lang ) ); ?> <span class="count">(<?= (int) $matr_count; ?>)</span></a></li>
			<?php endforeach; ?>
		</ul>

		<form method="post" action="<?= esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="matr_delete_translations">
			<input type="hidden" name="matr_lang" value="<?= esc_attr( $matr_filter ); ?>">
			<?php wp_nonce_field( 'matr_delete_translations' ); ?>

			<div class="tablenav top">
				<div class="alignleft actions">
					<button type="submit" class="button" onclick="return confirm('Delete the selected saved translations?');">Delete selected</button>
				</div>
				<br class="clear">
			</div>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<td id="cb" class="manage-column column-cb check-column">
							<input id="cb-select-all-1" type="checkbox">
							<label for="cb-select-all-1"><span class="screen-reader-text">Select All</span></label>
						</td>
						<th scope="col" class="matr-col-post">Post</th>
						<th scope="col" class="matr-col-language">Language</th>
						<th scope="col" class="matr-col-saved">Saved</th>
						<th scope="col" class="matr-col-size">Size</th>
						<th scope="col" class="matr-col-actions">Actions</th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $matr_cache_files as $matr_i => $matr_file ) : ?>
					<tr>
						<th scope="row" class="check-column">
							<input id="matr-cache-<?= (int) $matr_i; ?>" type="checkbox" name="files[]" value="<?= esc_attr( $matr_file['path'] ); ?>">
							<label for="matr-cache-<?= (int) $matr_i; ?>"><span class="screen-reader-text">Select <?= esc_html( $matr_file['path'] ); ?></span></label>
						</th>
						<td>
							<?php if ( $matr_file['post'] ) : ?>
								<strong><a href="<?= esc_url( get_edit_post_link( $matr_file['post'] ) ); ?>"><?= esc_html( get_the_title( $matr_file['post'] ) ); ?></a></strong>
							<?php else : ?>
								<strong><?= esc_html( $matr_file['slug'] ); ?></strong> <span class="description">(no matching post)</span>
							<?php endif; ?>
							<br><code><?= esc_html( $matr_file['path'] ); ?></code>
						</td>
						<td><?= esc_html( $matr_language_name( $matr_file['lang'] ) ); ?> <code><?= esc_html( $matr_file['lang'] ); ?></code></td>
						<td><time datetime="<?= esc_attr( gmdate( 'c', $matr_file['saved'] ) ); ?>" title="<?= esc_attr( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $matr_file['saved'] ) ); ?>"><?= esc_html( wp_date( 'M j, Y g:i a', $matr_file['saved'] ) ); ?></time></td>
						<td><?= esc_html( size_format( $matr_file['size'] ) ); ?></td>
						<td>
							<?php if ( $matr_file['url'] ) : ?>
								<a href="<?= esc_url( $matr_file['url'] ); ?>" target="_blank" rel="noopener">View</a> |
							<?php endif; ?>
							<button type="submit" class="button-link button-link-delete" name="matr_delete_one" value="<?= esc_attr( $matr_file['path'] ); ?>" onclick="return confirm('Delete this saved translation?');">Delete</button>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</form>

		<?php endif; ?>

	</div>
</div>
