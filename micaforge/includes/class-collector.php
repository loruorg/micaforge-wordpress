<?php
/**
 * Signed requests to the Micaforge collector.
 *
 * @package Micaforge
 */

namespace Micaforge;

defined( 'ABSPATH' ) || exit;

/**
 * Sends rows to `POST /api/log/edge`.
 */
final class Collector {

	/**
	 * Send crawler fetches. An empty list checks the site id and the key.
	 *
	 * @param array<int, array<string, mixed>> $rows     Crawler fetches.
	 * @param bool                             $blocking Wait for the answer.
	 * @return array<string, mixed>|\WP_Error The answer of `wp_remote_post`.
	 */
	public static function send( array $rows, $blocking ) {
		$options = options();
		$body    = wp_json_encode(
			array(
				'site_id'      => (int) $options['site_id'],
				'agent_events' => $rows,
			)
		);
		$time    = time();
		// The collector checks the signature over the exact bytes of the body.
		$signature = hash_hmac( 'sha256', $time . '.' . $body, $options['ingest_key'] );

		return wp_remote_post(
			$options['host'] . '/api/log/edge',
			array(
				'body'       => $body,
				'blocking'   => $blocking,
				'timeout'    => $blocking ? 10 : 2,
				'user-agent' => 'micaforge-wordpress/' . VERSION,
				'headers'    => array(
					'Content-Type'          => 'application/json',
					'X-Micaforge-Signature' => 't=' . $time . ',v1=' . $signature,
				),
			)
		);
	}
}
