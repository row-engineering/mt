# Machine Translation (MT)

A WordPress plugin that creates machine-translated versions of your posts using Google Cloud Translation. Readers open a translation from a language menu, or by adding a language code to the post's address, for example `/my-story/es`. Each translation is made on its first visit and saved until the post changes, so each post is translated, and billed, once per language.

![Language menu and a translated post](assets/images/preview.gif)

## Features

- Translations into any language Google supports, each at its own URL.
- A language menu on posts, which can sit above the content, after the first paragraph, or wherever the theme places it.
- Disclaimers and Google attribution on every translation, with links back to the original.
- Excluded terms (such as your publication's name), plus excluded posts and an excluded tag.
- The correct `lang` and `dir` attributes, translated titles, and links between each translation and its original.
- Filters and functions for themes and site plugins.

## Requirements

- WordPress 6.0+ and PHP 8.0+
- Pretty permalinks (any structure except "Plain")
- A Google Cloud Translation API key

## Installation

```bash
cd /path/to/wordpress/wp-content/plugins
git clone https://github.com/row-engineering/mt.git
```

Activate **Machine Translation** on the Plugins page, then set it up under **Translations** in the admin menu.

## Documentation

- **[User Guide](docs/user-guide.md):** setup, choosing languages, exclusions, the Cache page and troubleshooting.
- **[Developer Guide](docs/developer-guide.md):** how translations are served and stored, constants, filters, functions and theme integration.

Both guides can also be read in the WordPress admin, on the plugin's **Documentation** tab.

## Contributing

Bug reports and pull requests are welcome. [Pick an issue](https://github.com/row-engineering/mt/issues), or open one.

MT is developed by the engineering team at [Rest of World](https://restofworld.org/).

## Credits

MT grew out of the machine translation features in Orbis, [Rest of World](https://restofworld.org/)'s WordPress theme, built by [Michael Donohoe](https://github.com/donohoe), [Anna Rasshivkina](https://github.com/annafractuous) and [Lilly Lou](https://github.com/lilyhlou).

## License

GPL-2.0-or-later, the same license as WordPress. See [LICENSE](LICENSE).
