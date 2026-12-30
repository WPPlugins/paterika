=== Paterika ===
Contributors: paterika
Tags: bible, patristics, scripture, orthodox, references
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect Bible verses with Greek patristic sources. Add reference lists, optional passage previews and a semantic search form.

== Description ==

Help readers explore how the Church Fathers use Scripture. Add links to a post by hand or opt in to automatic recognition on individual posts and pages. Recognition works in the browser without rewriting saved posts. Choose inline links, a list at the end, or both. Disable automatic linking to use only the blocks and shortcodes you place.

* Recognizes references like John 3:16, Gen. 1:2, Ματθ. 5,44-48 and JHN.3.16, including ranges in one chapter.
* Choose a book, chapter, starting and ending verse and up to five preview passages in the block editor.
* Add a search block in a post or widget area. The form opens Paterika with a topic ready to search.
* The interface follows the site language or an explicit language setting. Arabic, Bengali, Chinese, English, French, Greek, Hindi, Portuguese, Russian, Spanish and Urdu are included. Source texts stay in their original language. Recognition supports book codes, names in all eleven languages and selected abbreviations. Psalm numbering follows the Paterika corpus.

== Installation ==

1. In Plugins > Add New Plugin, search for Paterika and select Install Now. Alternatively, upload the plugin ZIP.
2. Activate Paterika.
3. Insert the Paterika reference or search block. Alternatively, use the shortcodes below.
4. To opt in to automatic external links or on-click previews, open Settings > Paterika, select your preferences and save.

== Screenshots ==

1. A reference to Genesis 1:2 detected in the text of a Globnews article.
2. Patristic passages for Matthew 5:44–48 with a link to all matching references.
3. Scripture references collected at the end of the article.
4. The semantic search form embedded in the article.

== Frequently Asked Questions ==

= How do I add a reference manually? =

Use [paterika verse="GEN.1.2"] or [paterika verse="MAT.5.44-48" limit="3"]. Use [paterika_search] for a search form. Book codes are shown in the block editor.

= Can I enable automatic detection for just one article? =

Yes. Leave automatic links off in Settings > Paterika. Open the post or page, expand Paterika in the document sidebar, choose In the text, At the end or Both, and save. Write a reference like John 3:16 in a normal paragraph. Preview the page to see the result. Off overrides a site-wide setting without removing manually placed blocks or shortcodes. Site default follows future changes to the site setting.

= Can I exclude a paragraph? =

Add the CSS class paterika-skip to a block. Automatic linking skips existing links, forms, code and preformatted text. References must be contiguous text. Ambiguous names and differing versification may require a manual block.

= Where does automatic detection run? =

Only the browser scans article text. Enabled posts get a small inline check. If a reference looks possible, the browser checks it against the static books.json file included in this plugin. The reader and stylesheet load for valid references or explicit blocks and shortcodes. No indexing job, AJAX handler or remote request to Paterika is needed for recognition.

= Do I need an account? =

Reading public references needs no sign-in. Running semantic search on Paterika requires a Paterika account and is subject to its quotas and any personal provider charges. The plugin never requests an API key, runs an AI model or submits a synthesis.

== External services ==

The plugin links to the Paterika library at https://paterika.com. No requests to the library are made on page load. When the administrator enables previews and a visitor clicks a reference, the browser requests https://paterika.com/api/wordpress/v1/references with a verse code. The service receives normal network information such as IP address and origin. This request omits cookies, the referring page URL and article text. Previews are held only in the open page. If unavailable, readers can follow the link instead.

Following a source link or submitting the search form opens paterika.com. This sends the requested reference or search terms and fixed campaign labels for referral counts. The destination has its own cookies, analytics and account settings. There is no installation identifier or usage beacon. Site owners should describe enabled features in their privacy information.

[Privacy policy](https://paterika.com/en/privacy) | [Terms of service](https://paterika.com/en/terms) | [Instructions](https://paterika.com/en/wordpress)

== Changelog ==

= 1.1.4 =
* View all references for a verse or range from the preview. The button shows the full count in all 11 languages and stays visible while you scroll through the passages.

= 1.1.3 =
* Move automatic recognition entirely to the browser. Serve the book table as a cacheable static file instead of processing article text in PHP.

= 1.1.2 =
* Load reader assets only for rendered references and search forms. Share book names with the browser and send only the chapter data needed for automatic links.

= 1.1.1 =
* Detect references in single-article templates that omit content markers. Exclude navigation and sidebars.

= 1.1.0 =
* Override automatic Bible reference detection for individual posts and pages in the block or classic editor.

= 1.0.0 =
* First release with automatic references, optional previews, two dynamic blocks and shortcodes.
