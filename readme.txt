=== Simple SEO Meta Tags ===
Tags: seo, meta description, open graph, twitter cards, canonical
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight control over the title, meta description and Open Graph tags, without a heavy SEO suite.

== Description ==

Simple SEO Meta Tags adds two fields, Title and Description, to the editor of posts and pages, and prints the meta tags that search engines and social networks read.

What the plugin does:

* Replaces the document title through the standard WordPress filter, so the theme still prints a single title tag.
* Prints the meta description, Open Graph and Twitter tags for posts and pages.
* Fills in missing values. The description falls back to the excerpt or the first paragraphs of the text, and the image falls back to the site logo or the site icon.
* Prints the meta description, a canonical link to the page itself, Open Graph and Twitter tags for category and tag archives. The description comes from the standard Description field of the category or tag.
* Leaves author archives out of the built-in WordPress sitemap.
* Pauses itself completely while Yoast SEO, Rank Math, All in One SEO, SEOPress or The SEO Framework is active. Saved values are kept.

The plugin has no settings page. The editor interface is in Russian.

== Installation ==

1. Upload the `simple-seo-meta` folder to the `/wp-content/plugins/` directory, or install the ZIP file on the Plugins screen.
2. Activate the plugin on the Plugins screen.
3. Open a post or a page and fill in the Title and Description fields in the SEO box.

== Frequently Asked Questions ==

= What happens when the fields are empty? =

The title stays the standard WordPress title. The description is taken from the excerpt or from the beginning of the text, up to 160 characters.

= Can I use it together with another SEO plugin? =

If one of the supported SEO plugins is active, this plugin prints nothing and hides its fields, so there are no duplicate tags. A notice on the Plugins screen explains this.

= Where is the data stored? =

In two custom fields of the post: `_simple_seo_title` and `_simple_seo_description`. An empty field is removed from the database.

== Changelog ==

= 1.6.1 =
* Escape every meta tag value at the point of output and sanitize the form fields where they are read, as Plugin Check requires.
* Add this readme file in the WordPress.org format.

= 1.6.0 =
* Tag archives get the meta description, canonical, Open Graph and Twitter tags, the same as category archives.
* Author archives are left out of the built-in WordPress sitemap.

= 1.5.0 =
* Category archives get canonical, Open Graph and Twitter tags.
