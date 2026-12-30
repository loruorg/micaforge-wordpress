=== Micaforge ===
Contributors: micaforge
Tags: analytics, statistics, ai crawlers, cookieless, woocommerce
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cookieless web analytics that also counts AI crawlers and the visitors that ChatGPT, Perplexity, Claude and Gemini send you.

== Description ==

This plugin connects your site to [Micaforge](https://micaforge.com), open source web analytics. You need a Micaforge site: the hosted service has a free plan with 10,000 events a month, and you can run the same software on your own server.

**People.** The plugin adds the Micaforge script to your public pages. The script is under 3 KB, sets no cookies and loads after the page. Micaforge shows visitors, pages, sources, countries, devices and events. Visitors who come from an answer of ChatGPT, Perplexity, Claude, Gemini or Copilot have their own channel next to Search and Social.

**AI crawlers.** GPTBot, ClaudeBot, PerplexityBot and other crawlers do not run scripts, so other analytics plugins do not show them. This plugin reports each crawler fetch from the server, after the page is sent. Micaforge names the company and the purpose, compares the address with the ranges that the company publishes, and shows for each page how often AI read it and how many people came back from an answer.

**WooCommerce.** Each order becomes a `purchase` event with its total and currency, so you can see which channel brought the money. You can turn this off.

**Dashboard in wp-admin.** Paste a shared link from Micaforge and your numbers show under Dashboard > Micaforge.

You can also turn on reports for missing pages, sent forms, clicks on tagged elements, copied sections, JavaScript errors and rage clicks. Visits of signed-in users who can write posts are not counted, unless you change it.

= Source code =

There is no build step: the files in the plugin are the source. Development is at [github.com/loruorg/micaforge-wordpress](https://github.com/loruorg/micaforge-wordpress). The analytics server is at [github.com/loruorg/micaforge](https://github.com/loruorg/micaforge).

== External services ==

The plugin sends data to the Micaforge server that you enter in its settings. The default is the hosted service at api.micaforge.com. Nothing is sent before you enter a site ID.

* The browser of each visitor loads the script `/mf.js` from that server and reports the page address and title, the referring page, the language, the screen size, the time on the page, clicks on links to other sites and downloads, and what you turned on in the settings. For a WooCommerce order it reports the total, the currency and the number of items.
* Your server reports each page that a known crawler fetches: the address, the status, the time, and the user agent and IP address of the crawler. This needs the ingest key. **Check the connection** sends an empty report.
* The page Dashboard > Micaforge loads the shared link that you entered.

The hosted service is provided by Micaforge: [terms of service](https://micaforge.com/terms/), [privacy policy](https://micaforge.com/privacy/).

== Installation ==

1. In wp-admin, open Plugins > Add New, search for "Micaforge", install and activate it.
2. Create a site at [micaforge.com/app](https://micaforge.com/app/) or in your own Micaforge.
3. Open Settings > Micaforge and enter the site ID.
4. To count AI crawlers, enter the ingest key too, save, and select **Check the connection**.

You can keep the key out of the database. Put this in wp-config.php:

`define( 'MICAFORGE_INGEST_KEY', '...' );`

== Frequently Asked Questions ==

= Does it need a cookie banner? =

The script sets no cookies. If you need consent for other reasons depends on the law that applies to your site.

= Why do I see fewer crawler fetches than in my server log? =

WordPress reports a fetch only when it answers the request. A page cache, a CDN or the web server can answer without WordPress. To count all fetches, send the access log or use an edge worker: see [the documentation](https://micaforge.com/docs/agents/shipping-server-logs/). Then turn the crawler option off here, so that no fetch counts twice.

= Why is a crawler shown as not verified? =

Micaforge compares its address with the ranges that its company publishes. When a proxy such as Cloudflare is in front of your site, select its header under **Visitor address**. Some companies publish no ranges.

= Does it work with a caching plugin? =

Yes. The script is in the cached page. If your plugin combines or delays scripts, exclude `/mf.js`.

= Is the order total safe from changes? =

No. The event comes from the browser. Use it to compare channels, not for bookkeeping.

== Screenshots ==

1. The settings, with the check of the connection.
2. A shared Micaforge dashboard in wp-admin.

== Changelog ==

= 1.0.1 =
* An old result of the connection check no longer shows after you save new settings.

= 1.0.0 =
* First release.
