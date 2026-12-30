<?php
/**
 * Removes the settings when the plugin is deleted.
 *
 * @package Micaforge
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $micaforge_site ) {
		delete_blog_option( $micaforge_site, 'micaforge' );
	}
} else {
	delete_option( 'micaforge' );
}
