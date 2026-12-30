<?php
/**
 * Dashboard > Micaforge: a shared Micaforge dashboard in a frame.
 *
 * @package Micaforge
 */

namespace Micaforge;

defined( 'ABSPATH' ) || exit;

/**
 * Shows the shared link from the settings.
 */
final class Dashboard_Page {

	/**
	 * Add the hook.
	 */
	public static function hook() {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
	}

	/**
	 * Add the page when there is a link to show.
	 */
	public static function menu() {
		if ( '' !== options()['shared_link'] ) {
			add_dashboard_page( 'Micaforge', 'Micaforge', 'edit_posts', 'micaforge-dashboard', array( self::class, 'render' ) );
		}
	}

	/**
	 * Print the page.
	 */
	public static function render() {
		$link = options()['shared_link'];
		printf(
			'<div class="wrap"><h1>%s</h1><p><a href="%s" target="_blank" rel="noopener">%s</a></p><iframe src="%s" title="%s" style="width:100%%;height:80vh;border:0" loading="lazy"></iframe></div>',
			esc_html( get_admin_page_title() ),
			esc_url( $link ),
			esc_html__( 'Open in a new tab', 'micaforge' ),
			esc_url( add_query_arg( 'embed', '1', $link ) ),
			esc_attr__( 'Micaforge dashboard', 'micaforge' )
		);
	}
}
