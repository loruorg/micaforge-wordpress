<?php
/**
 * Plugin Name:       Micaforge
 * Plugin URI:        https://micaforge.com/integrations/wordpress/
 * Description:       Cookieless web analytics that also counts AI crawlers such as GPTBot and ClaudeBot, and the visitors that AI answers send you.
 * Version:           1.0.1
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Micaforge
 * Author URI:        https://micaforge.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       micaforge
 *
 * @package Micaforge
 */

namespace Micaforge;

defined( 'ABSPATH' ) || exit;

const VERSION = '1.0.1';

require_once __DIR__ . '/includes/options.php';
require_once __DIR__ . '/includes/class-tracker-tag.php';
require_once __DIR__ . '/includes/class-collector.php';
require_once __DIR__ . '/includes/class-crawler-log.php';
require_once __DIR__ . '/includes/class-purchase-event.php';

Tracker_Tag::hook();
Crawler_Log::hook();
Purchase_Event::hook();

if ( is_admin() ) {
	require_once __DIR__ . '/includes/class-settings-page.php';
	require_once __DIR__ . '/includes/class-dashboard-page.php';
	Settings_Page::hook( plugin_basename( __FILE__ ) );
	Dashboard_Page::hook();
}
