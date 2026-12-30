<?php
/**
 * The settings, in one option.
 *
 * @package Micaforge
 */

namespace Micaforge;

defined( 'ABSPATH' ) || exit;

const OPTION       = 'micaforge';
const DEFAULT_HOST = 'https://api.micaforge.com';

/**
 * Tracker features that are off until the site turns them on: option key to script attribute.
 */
const FEATURES = array(
	'track_404'   => 'data-404',
	'forms'       => 'data-forms',
	'click_tags'  => 'data-tags',
	'errors'      => 'data-errors',
	'frustration' => 'data-frustration',
	'copies'      => 'data-copy',
);

/**
 * Where the visitor's address is, when a proxy stands in front of the site: option value to
 * `$_SERVER` key.
 */
const ADDRESS_HEADERS = array(
	''           => 'REMOTE_ADDR',
	'cloudflare' => 'HTTP_CF_CONNECTING_IP',
	'real_ip'    => 'HTTP_X_REAL_IP',
	'forwarded'  => 'HTTP_X_FORWARDED_FOR',
);

/**
 * Every setting with its default.
 *
 * @return array<string, mixed>
 */
function defaults() {
	return array(
		'host'           => DEFAULT_HOST,
		'site_id'        => 0,
		'ingest_key'     => '',
		'count_editors'  => false,
		'exclude'        => '',
		'crawlers'       => true,
		'address_header' => '',
		'purchases'      => true,
		'shared_link'    => '',
		'track_404'      => true,
		'forms'          => false,
		'click_tags'     => false,
		'errors'         => false,
		'frustration'    => false,
		'copies'         => false,
	);
}

/**
 * The saved settings over the defaults. The constant MICAFORGE_INGEST_KEY wins over the saved key.
 *
 * @return array<string, mixed>
 */
function options() {
	$saved   = get_option( OPTION, array() );
	$options = array_merge( defaults(), is_array( $saved ) ? $saved : array() );
	if ( defined( 'MICAFORGE_INGEST_KEY' ) ) {
		$options['ingest_key'] = (string) constant( 'MICAFORGE_INGEST_KEY' );
	}
	return $options;
}
