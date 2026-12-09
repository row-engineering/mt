# User Guide

Machine Translation creates translated versions of your posts using Google Cloud Translation. Readers open them from a language menu, or at the post's address plus a language code, for example `/post/es`. Each translation is made the first time someone visits it. It is saved and reused until the post changes.

This guide covers setup and everyday use. For filters, functions and theme integration, see the [Developer Guide](developer-guide.md).

## What you get

- **Translated posts** in any language Google supports, at their own URLs.
- **A language menu** on posts, so readers can switch between the original and its translations.
- **Disclaimers** on every translation saying it was machine translated, with links back to the original, and Google's attribution.
- **Exclusions:** words that must never be translated (such as your publication's name), and posts or a tag to skip.
- **Saved translations**, so each post is translated, and billed, once per language until it changes.
- **Search-friendly pages:** translated titles, the correct language and text direction, and links between each translation and its original.

![Screenshot](../assets/images/preview.gif)

## Requirements

- WordPress 6.0 or later, and PHP 8.0 or later.
- **Pretty permalinks.** Under **Settings → Permalinks**, pick any structure except "Plain".
- **A Google Cloud Translation API key.** Google charges per character translated.

## Setup

### 1. Create an API key

1. In the [Google Cloud console](https://console.cloud.google.com/), enable the **Cloud Translation API** for a project with billing enabled.
2. Create an API key under **APIs & Services → Credentials**.
3. Restrict the key:
   - **API restrictions:** allow only the Cloud Translation API.
   - **Application restrictions:** limit it to your server's IP address.

Treat the key like a password. Anyone who has it can run up charges on your account.

### 2. Turn on the service

Go to **Translations → Settings**:

- **Status:** Enabled.
- **Translation Service:** Google v2.
- **API Key:** paste your key. Once saved, the field shows only its last four characters ("Saved key ending in …"). To replace the key, enter a new one; leaving the field blank keeps the current key.

Your developer can instead set the key in `wp-config.php`. The field then says "Defined in wp-config.php".

### 3. Choose languages

Go to **Translations → Languages**:

- **Source language:** the language your posts are written in. Until you save one, it defaults to your site language (**Settings → General**) if Google supports it, or English otherwise.
- **Languages to translate into:** tick each one to enable it. The source language can't be ticked. An enabled language is translated and works at its own address, but isn't offered to readers yet.
- **In menu:** tick this for an enabled language to list it in the reader's language menu. Enabling a language leaves it out of the menu, so you can review its translations first (open them from the Structure column, or from the Cache page), then add it to the menu when you're happy with them. Disabling a language also removes it from the menu.

The table also shows:

- **Structure:** the translation's address, using your latest post as an example. It's a link for languages that are switched on. Opening one that hasn't been translated yet makes a translation, which is billed.
- **Disclaimer:** "Own text" means the language has its own disclaimer and menu wording. "Generic (English)" means readers see the English disclaimer. Ask your developer to add text for that language (see the [Developer Guide](developer-guide.md#languages-and-disclaimer-text)).

Enabling more languages can increase your translation costs.

### 4. Set up the reader features

Under **Translations → Settings → Features**:

- **Language menu:** turns on the menu on posts.
- **Menu position:** Above the content, After the first paragraph, After the second paragraph, or Manual. Choose Manual if your theme places the menu itself.
- **About translations page:** the address of a page explaining your translation policy. The disclaimer links to it as "Learn more". If it's left empty, the link is left out.
- **Allow Schema updates:** marks translations as translations in your structured data. This only works with themes that support it (see the [Developer Guide](developer-guide.md#theme-integration)).

### 5. Add exclusions (optional)

Go to **Translations → Exclusions**:

- **Excluded Terms:** words or phrases that must stay exactly as written, such as names, brands or your publication's name. Matching is case sensitive. Any script is supported.
- **Tag:** posts with this tag are never translated.
- **Excluded Stories:** search for posts to exclude individually, for example a sensitive story or one that translates badly.

### 6. Check it works

Open a post and add the language code to its address, for example `/post/es`. You should see the translation, with a disclaimer at the top. You can also open the links in the Languages table's Structure column.

## How translations work

**Which posts are translated:** published posts written in the source language, that aren't password protected and aren't excluded. Drafts, private, scheduled and password-protected posts are never translated. Pages and other post types aren't translated.

**When a translation is made:** the first time someone opens it. That first visit takes a few seconds longer while Google translates the post. After that, the saved copy is served.

**When it's made again:**

- After you change a post's title, content, excerpt, slug, date, status or password. Saving a post without changes keeps its translations.
- When you trash or delete a post, its translations are removed.
- When you delete a translation on the **Cache** page.

**When the reader is sent to the original instead:**

- The post isn't allowed to be translated.
- The translation service failed.
- Someone else's visit is translating the same post at that moment. The next visit gets the translation.

## What readers see

**At the top of a translation:** a disclaimer saying the article was machine translated. It links to the original, to your About translations page (if set), and shows the "Powered by Google Translate" attribution.

**At the end:** a second disclaimer pointing readers to the original for questions about accuracy, plus the Google attribution again.

**The language menu:**

- **On a translation:** the main button is "Read in {original language}", for example "Read in English". The arrow next to it opens the list of other languages. The current language is greyed out.
- **On an original:** if the reader's browser language has a translation, the main button offers it, for example "Leer en español". Otherwise there's a single "Translate" button that opens the list.
- The menu fits the theme's colours and content column, and works in right-to-left languages.

Languages written right to left, such as Arabic, Hebrew, Persian and Urdu, are displayed right to left automatically.

## Managing saved translations

**Translations → Cache** lists every saved translation, with its post, language, date and size.

- Filter by language using the links above the table.
- **View** opens the translation.
- **Delete** removes a saved translation, and the next visit translates the post again. Select several to delete them together.

You rarely need to do this, because translations are cleared automatically when a post changes.

## Admin menu

By default the plugin has its own **Translations** item in the admin sidebar. To keep the sidebar tidy, tick **Translations → Settings → Admin → Show under Settings instead of in the main admin menu**. The plugin then lives under **Settings → Translations**.

## Settings reference

| Page | Setting | What it does |
|---|---|---|
| Settings | Status | Turns translation on or off. Turning it off makes translation addresses stop working. |
| Settings | Translation Service | Google v2, or None. With None, saved translations are still served but no new ones are made. |
| Settings | API Key | Your Google Cloud Translation API key. |
| Settings | Language menu | Shows the language menu on posts. |
| Settings | Menu position | Where the menu goes: Above the content, After the first or second paragraph, or Manual. |
| Settings | Allow Schema updates | Marks translations in structured data (themes that support it). |
| Settings | About translations page | The "Learn more" link in disclaimers. |
| Settings | Disclaimer Position, Include pages in Sitemap | Not used yet. |
| Settings | Admin menu | Moves the plugin under Settings. |
| Languages | Source language | The language your posts are written in. |
| Languages | Languages | The languages to translate into (enabled). |
| Languages | In menu | Which enabled languages readers see in the language menu. |
| Exclusions | Excluded Terms, Tag, Excluded Stories | Words to keep, and posts to skip. |

## Troubleshooting

**A translation address shows "Page not found".**

- Check that the language is ticked on the Languages page, and that Status is Enabled.
- Re-save **Settings → Permalinks** (no changes needed) to rebuild the addresses.
- Check that your permalinks aren't set to "Plain".

**A translation address shows the original post.** The post may be excluded, not published, or not in the source language. Or the translation service failed: check your API key, its restrictions, and your Google Cloud billing and quota.

**Very long posts always show the original.** Google limits how much text a single request can contain, so very long posts can't be translated yet. This is a known limitation.

**A language is enabled but not in the menu.** Tick **In menu** for it on the Languages page. Enabled languages stay out of the menu until you do, so they can be reviewed first. Their addresses work either way.

**The Cache page says translations can't be saved.** WordPress can't write to the translation folder, which some hosts make read-only. Translations still work, but each one is only kept for a week before it's translated, and billed, again. Ask your developer to make the folder writable or move it (see the [Developer Guide](developer-guide.md#constants)).

**The menu doesn't look right after an update.** Hard-refresh the page (Shift + reload) to load the latest styles.
