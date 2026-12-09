# Developer Guide

How Machine Translation works internally, and how to extend it from a theme or site plugin. For setup and everyday use, see the [User Guide](user-guide.md).

All identifiers use the `matr` prefix: `matr_` for functions, options and hooks, `Matr_` for classes, and `MATR_` for constants. The plugin folder and main file are `mt/mt.php`.

## How a translation is served

1. **URLs.** For each enabled language, the plugin registers a rewrite endpoint on post permalinks (`EP_PERMALINK`), so `/my-story/es` sets the `es` query var. The source language never gets one.
2. **`template_redirect`.** On a single post with a language query var, `is_allowed()` decides whether it may be translated (see [Which posts are translated](#which-posts-are-translated)). If not, the reader is redirected to the original.
3. **Translation.** The saved translation is used if one exists. Otherwise one request translates the title, the dek and the content blocks, and the result is saved.
   - A per-post, per-language lock (an atomic `INSERT IGNORE` into `wp_options`, expiring after 2 minutes) makes sure concurrent visits trigger only one paid request.
   - Requests that can't get the lock, and failed requests, are sent to the original with a `302` and `nocache_headers()`.
4. **Output.** Filters replace the title, content (`the_content` at priority 5, before oEmbed runs at 8), excerpt and dek. They add the disclaimers and attribution, set `lang="es-x-mtfrom-en"`, `dir` and `translate="no"` on `<html>`, and point `post_link` (canonical and `og:url`) at the translation.

Translated HTML is third-party output, so it is always filtered through `wp_kses` (post HTML plus `iframe`; see `matr_allowed_html`).

### Which posts are translated

`is_allowed()` checks these in order. Only the first can't be overridden:

1. It's a post (not a page or custom post type), published and not password protected.
2. The post is written in the source language (`matr_post_source_language`).
3. It isn't older than the cutoff (`matr_cutoff_date`), and isn't excluded by post ID or tag.
4. There is no human translation in that language (`matr_has_human_translation`).
5. `matr_is_allowed` has the final say.

### The request

Google receives an ordered list of segments: `<!-- title -->…`, `<!-- dek -->…` (only if there is a dek), `<!-- content -->`, then the content split on blank lines (one segment per block). The markers are used to map the response back.

Excluded terms are wrapped in `<span class="notranslate matr-term">`, in text only and never inside tags or block comments, and unwrapped in the response.

Known limitation: everything goes in one request, so posts over Google's per-request segment or size limits fail.

## Storage

Translations are saved as JSON at `MATR_TRANSLATION_PATH/{language}/{year}/{post-slug}.json`. The default is `wp-content/translation`, which is web-readable. The files contain:

```json
{ "title": "…", "dek": "…", "content": ["<!-- wp:paragraph -->…", "…"] }
```

- Only successful translations are saved. Reading a translation never creates folders.
- Saving adds an empty `index.html` to the translation folder and to each language and year folder, so servers with directory listing turned on don't list the files. The files themselves can still be opened by anyone who knows the URL. To block that, add a deny rule for the folder to your server configuration, or set `MATR_TRANSLATION_PATH` to a folder outside the web root.
- If the file can't be written (for example, a read-only `wp-content`), the translation is kept in a transient for a week instead, so visits don't trigger a new, billed translation each time. The Cache page shows a warning, and those translations aren't listed there.
- Saved translations are cleared by `post_updated` when the title, content, excerpt, slug, date, status or password changes (`matr_should_invalidate`). Both the old and new slug and date locations are cleared. `before_delete_post` clears them too.
- Clearing scans every language folder, so translations into since-disabled languages go as well.
- The **Cache** admin page lists the files and deletes them. Paths are checked with `realpath()` to stay inside `MATR_TRANSLATION_PATH`.

## Uninstalling

Deleting the plugin from **Plugins** removes its settings (every `matr_*` option, including the API key), its transients and translation locks, and the saved translation files (only `{language}/{year}/*.json` inside `MATR_TRANSLATION_PATH`, plus the folders once empty). On multisite this runs for every site. Deactivating the plugin removes nothing.

## Constants

Define these in `wp-config.php` to override the defaults.

| Constant | Default | Purpose |
|---|---|---|
| `MATR_GOOGLE_API_KEY` | unset | Google API key. Takes precedence over the saved setting, and is never shown in the admin. |
| `MATR_TRANSLATION_PATH` | `WP_CONTENT_DIR . '/translation'` | Where translations are saved. |
| `MATR_LANGUAGES` | see `configuration.php` | Bundled language definitions. Prefer the `matr_languages` filter. |

## Languages and disclaimer text

`configuration.php` bundles definitions for `es`, `pt`, `ga`, `de`, `fr`, `zh` and `en`. Any other language Google supports can be enabled. It then gets a generic definition with the English disclaimer, marked `lang="en"` (see `matr_fallback_language`).

A definition, keyed by language code:

```php
'es' => array(
	'code'       => 'es',
	'name'       => 'Spanish',          // English name (admin, body class)
	'name_local' => 'Español',
	'public'     => true,               // default for "In menu" until the Languages page is saved
	'dir'        => 'ltr',              // optional; RTL is detected for ar, he, fa, ur…
	'text'       => array(
		'translated'        => 'Traducido',                // prefix for social titles
		'label'             => 'Español',                  // menu option
		'label_long'        => 'Leer en español',          // "Read in …" button
		'translate'         => 'Traducir',                 // menu button, when this is the source language
		'disclaimer_before' => array( '…' ),               // paragraphs at the top
		'disclaimer_after'  => array( '…' ),               // paragraphs at the end
	),
),
```

Writing disclaimer text:

- Never name the source language (avoid "translated from English"). The source language is a setting, so refer to "the original language".
- `_LINK_ORIGINAL_text_LINK_END_` links `text` to the original post.
- `_LINK_ABOUT_text_LINK_END_` links to the About translations page setting. It is removed, along with a trailing `&raquo;`, when that setting is empty.

Add or change a language:

```php
add_filter( 'matr_languages', function( $languages ) {
	$languages['it'] = array( 'code' => 'it', 'name' => 'Italian', 'name_local' => 'Italiano', 'public' => true, 'text' => array( /* … */ ) );
	return $languages;
} );
```

**Enabled vs. in the menu.** These are separate settings. `matr_enabled_languages` decides which languages are translated and get endpoints. `matr_menu_languages` (the Languages page's "In menu" column, always a subset of the enabled languages) decides which ones the language menu offers, via each enabled language's `public` flag in `get_enabled_languages()`. This lets a language be reviewed at its URLs before readers are offered it. Until `matr_menu_languages` has been saved, the definition's `public` value is used: bundled `es`, `pt` and `en` are `true`, `ga`, `de`, `fr` and `zh` are `false`, and fallback languages are `true`.

## Filters

| Filter | Arguments | Purpose |
|---|---|---|
| `matr_is_allowed` | `$allowed, $post, $language` | Final say on whether a post may be translated into a language. Unpublished posts are always refused. |
| `matr_has_human_translation` | `false, $post, $language` | Return `true` to skip machine translation where a human translation exists. |
| `matr_default_source_language` | `$code` | Source language when none is saved. Defaults to the site language if Google supports it, else `en`. |
| `matr_post_source_language` | `$code, $post` | Language a post is written in. Posts not in the source language are not translated. |
| `matr_cutoff_date` | `''` | Don't translate posts published before this date (any `strtotime()` string). |
| `matr_post_dek` | `$dek, $post` | Standfirst sent for translation. Defaults to an explicit excerpt. |
| `matr_should_invalidate` | `$changed, $post_after, $post_before` | Whether a post update clears its saved translations. |
| `matr_excluded_terms` | `$terms` | Words or phrases to leave untranslated. |
| `matr_languages` | `$languages` | Language definitions and disclaimer text. |
| `matr_fallback_language` | `$language, $code` | Definition used for an enabled language without its own disclaimer text. |
| `matr_rtl_languages` | `$codes` | Language codes written right to left (sets `dir="rtl"` on translations). A language definition can also set `'dir' => 'rtl'`. |
| `matr_allowed_html` | `$allowed` | HTML allowed in translated content (`wp_kses` format). |
| `matr_show_ui` | `$show, $post` | Whether language switcher data is output. |
| `matr_ui_data` | `$data, $post` | Language switcher data (see [Language menu](#language-menu)). |

## Functions

| Function | Returns |
|---|---|
| `matr_get_translation_url( $post, $code )` | URL of a post's translation, following the site's trailing-slash setting. `false` with plain permalinks. |
| `matr_get_ui_data()` | Language menu data for the current post, or `false`. |
| `matr_language_menu( $echo = true )` | Prints the language menu placeholder, for "Menu position: Manual". It is printed once per page. |
| `matr_delete_translation_cache( $post )` | Clears a post's saved translations, e.g. after a custom field used in the translation changed. |

## Language menu

On single posts, the plugin prints `window.matrTranslations` before `public/js/matr-public.js`:

```js
{
  current: 'en', source: 'en', available: ['es', 'pt'],  // available is false for posts not in the source language
  original: 'https://example.com/my-story',
  urls: { es: 'https://example.com/my-story/es', pt: '…' },
  labels: { es: { label: 'Español', label_long: 'Leer en español' }, en: { … } },
  translate: 'Translate',
  attribution: { light: '…/color-multiline.png', dark: '…/white-regular@2x.png' }
}
```

The script renders into the first `.matr-language-menu` element, which the plugin inserts according to "Menu position", or `matr_language_menu()` prints. Languages without labels use the browser's `Intl.DisplayNames`.

The markup:

```html
<div class="matr-language-menu matr-language-menu--above">
  <div class="post-subheader__meta-translation meta" id="translate">
    <a class="translate-button meta" href="…">Read in English</a>   <!-- only with a main button -->
    <button class="translate-dropdown" aria-expanded="false">…</button>
    <div class="translations-options-wrapper">
      <div><a class="translation-dropdown-option" lang="es" href="…">Español</a></div>
      <div class="google-translate"><img alt="Powered by Google Translate"></div>
    </div>
  </div>
</div>
```

Styling:

- **Colours:** 
  - Set `--matr-accent`, `--matr-text`, `--matr-muted` and `--matr-bg` on `.matr-language-menu`. 
  - Default to the theme's `--primary`, `--ash`, `--basalt` and `--body` when defined, and otherwise follow the page (`currentColor`, and the background behind the menu).
- **Width:** `--content-width`, then `--wp--style--global--content-size`, then 620px.
- **Direction:** the CSS uses logical properties, so it mirrors in right-to-left pages.

## Theme integration

By default the closing disclaimer and attribution are appended to the post content. Optional theme hooks:

| Hook | Use |
|---|---|
| `add_theme_support( 'matr-story-footer' )` | Print the attribution and closing disclaimer yourself, with `do_action( 'story_footer_before' )` and `do_action( 'story_footer_after' )`. |
| `apply_filters( 'the_dek', $dek )` | Receives the translated dek. |
| `apply_filters( 'the_html_class', $classes )` | Adds `notranslate` to `<html>`. |
| `apply_filters( 'json_schema_org', $schema )` | Rewrites the `NewsArticle` as a translation (`translationOfWork`). Needs "Allow Schema updates". |

Also:

- **Body classes:** translated pages get `translation-auto` and `translation-auto-{language name}`, for example `translation-auto-spanish`.
- **Titles:** without an SEO plugin, `<title>` is translated via `document_title_parts`. The SEO Framework's titles and descriptions are translated too.

For a complete integration (ACF dek, editorial flags, human translations, a cutoff date, a custom JS global), see [examples/orbis-integration.php](examples/orbis-integration.php).

## Security notes

- The API key is never printed in admin pages. Prefer `MATR_GOOGLE_API_KEY`, and restrict the key in Google Cloud.
- The admin AJAX lookups (`matr_post_lookup`, `matr_tag_lookup`) and the Cache deletion require `manage_options` and a nonce.
- Settings are sanitized on save. Translated content is filtered with `wp_kses`.
- Saved translations are public files, and only published posts are ever translated.

## Development

```bash
cd /path/to/wordpress/wp-content/plugins
git clone https://github.com/row-engineering/mt.git
cd mt
```

Activate the plugin on the Plugins page. Pull requests are welcome; [pick an issue](https://github.com/row-engineering/mt/issues).
