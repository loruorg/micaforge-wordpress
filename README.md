# Micaforge for WordPress

A WordPress plugin for [Micaforge](https://micaforge.com), open source web analytics that counts people without cookies and AI crawlers such as GPTBot and ClaudeBot.

- **People.** Adds the Micaforge script to the public pages, with its settings in wp-admin. Visits of signed-in authors are not counted.
- **AI crawlers.** Crawlers do not run scripts, so the plugin reports each fetch from the server, after WordPress sent the page.
- **WooCommerce.** Sends each order one time as a `purchase` event with its total and currency.
- **Dashboard.** Shows a shared Micaforge dashboard under **Dashboard > Micaforge**.

It needs WordPress 6.4 and PHP 7.4, or later versions. It is tested with WordPress 7.2 and WooCommerce 11.4.

## Install

1. Download `micaforge.<version>.zip` from the [latest release](https://github.com/loruorg/micaforge-wordpress/releases/latest).
2. In wp-admin, open **Plugins > Add New > Upload Plugin**, select the file and activate the plugin.
3. Open **Settings > Micaforge** and enter the site ID of your site in Micaforge. No site yet? [Create one](https://micaforge.com/app/). The hosted service has a free plan.
4. To count AI crawlers, enter the ingest key too, save, and select **Check the connection**.

[The guide](https://micaforge.com/integrations/wordpress/) explains each setting. To keep the key out of the database, put `define( 'MICAFORGE_INGEST_KEY', '...' );` in `wp-config.php`.

## Page caches

A page cache, a CDN or the web server can answer a crawler without WordPress, and the plugin does not see that fetch. To count all fetches, send the access log of your server or use [the Cloudflare Worker](https://github.com/loruorg/micaforge-cloudflare). Then turn **Crawler fetches** off in the plugin, so that no fetch counts twice.

## Develop

The files in `micaforge/` are the source. There is no build step. `./build.sh` writes the zip.

```sh
npm install
MICAFORGE_URL=... SITE_ID=... INGEST_KEY=... API_KEY=... tests/run.sh
```

The test installs WordPress and WooCommerce in Docker on Linux, runs Plugin Check, places an order in Chromium and reads the numbers back from a real Micaforge.

## Star History

<a href="https://gitdebt.com/loruorg/micaforge-wordpress?ref=readme">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="https://api.gitdebt.com/api/repos/loruorg/micaforge-wordpress/chart.svg?theme=dark&animate=1" />
    <img alt="Cumulative GitHub stars for loruorg/micaforge-wordpress over time" src="https://api.gitdebt.com/api/repos/loruorg/micaforge-wordpress/chart.svg?theme=light&animate=1" />
  </picture>
</a>

## Contributors

<a href="https://gitdebt.com/loruorg/micaforge-wordpress?ref=readme">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="https://api.gitdebt.com/api/repos/loruorg/micaforge-wordpress/stats/contributors.svg?theme=dark&animate=1" />
    <img alt="Everyone who has landed commits in loruorg/micaforge-wordpress, ranked by commit count" src="https://api.gitdebt.com/api/repos/loruorg/micaforge-wordpress/stats/contributors.svg?theme=light&animate=1" />
  </picture>
</a>

## License

[GPL-2.0-or-later](LICENSE). This project has no connection with the WordPress Foundation or Automattic.
