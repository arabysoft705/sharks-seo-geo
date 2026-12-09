=== Sharks SEO & GEO Toolkit ===
Contributors: seosharks
Tags: seo, geo, llms.txt, schema, ai search
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Free SEO and GEO (AI search) tools: page analyzer, AI crawler check, llms.txt generator, SERP preview, schema generator and Arabic-aware keyword density.

== Description ==

Sharks SEO & GEO Toolkit helps site owners get found in search engines and in AI answer engines such as ChatGPT, Claude, Perplexity and Google AI Overviews.

* SEO & GEO analyzer with 23 checks and two scores
* robots.txt access table for 10 AI crawlers, split into search and training bots
* Automatic /llms.txt generated from your content
* Google SERP preview (desktop and mobile)
* JSON-LD generator: FAQPage, Article, LocalBusiness, Organization
* Keyword density with real Arabic normalisation and stop words
* English and Arabic interface, RTL ready
* No external services, no tracking

Use the shortcode `[sharks_seo_geo]` for all tools, or `[sharks_seo_geo tool="analyzer|serp|schema|density"]` for one.

Source code and issues: https://github.com/arabysoft705/sharks-seo-geo

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install the ZIP from Plugins → Add New.
2. Activate the plugin.
3. Configure it under Settings → SEO & GEO Toolkit.
4. Add `[sharks_seo_geo]` to a page.

== Frequently Asked Questions ==

= Does the analyzer send data to a third party? =

No. Your own server fetches the page you enter; nothing is sent elsewhere.

= Can visitors abuse the analyzer? =

Requests are rate-limited per IP (configurable), cached per URL, limited to 3 MB, and private or local addresses are refused.

= I already have an llms.txt file =

A physical file in your site root takes priority; you can also switch the generator off in settings.

== Changelog ==

= 1.0.0 =
* First public release.
