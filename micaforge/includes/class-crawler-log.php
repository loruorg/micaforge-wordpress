<?php
/**
 * AI crawler and search crawler fetches, reported from the server. Crawlers do not run the script.
 *
 * @package Micaforge
 */

namespace Micaforge;

defined( 'ABSPATH' ) || exit;

/**
 * Reports a crawler's fetch after WordPress answered it.
 */
final class Crawler_Log {

	/**
	 * Product tokens from Micaforge's agent catalog. The list only decides what to send: Micaforge
	 * names the crawler and checks its address.
	 */
	const AGENTS = '/GPTBot|OAI-SearchBot|ChatGPT-User|ClaudeBot|Claude-User|Claude-SearchBot|anthropic-ai|Claude-Web|PerplexityBot|Perplexity-User|Googlebot|GoogleOther|Google-CloudVertexBot|Google-InspectionTool|bingbot|BingPreview|msnbot|meta-externalagent|meta-externalfetcher|FacebookBot|facebookexternalhit|Applebot|Amazonbot|Bytespider|CCBot|cohere-training-data-crawler|cohere-ai|MistralAI-User|YouBot|DuckAssistBot|DuckDuckBot|AI2Bot|Diffbot|omgili|Timpibot|PanguBot|PetalBot|Kangaroo Bot|ImagesiftBot|img2dataset|FirecrawlAgent|SemrushBot|AhrefsBot|YandexBot|Baiduspider|Twitterbot|LinkedInBot|Slackbot|Discordbot|TelegramBot/i';

	/**
	 * Add the hook. The last place in `shutdown`, so the page is complete.
	 */
	public static function hook() {
		add_action( 'shutdown', array( self::class, 'report' ), PHP_INT_MAX );
	}

	/**
	 * Report this request when a known crawler made it.
	 */
	public static function report() {
		$agent = self::server( 'HTTP_USER_AGENT' );
		if ( ! preg_match( self::AGENTS, $agent ) || is_admin() || wp_doing_cron() || wp_doing_ajax() ) {
			return;
		}
		$method  = self::server( 'REQUEST_METHOD' );
		$options = options();
		if ( ! $options['crawlers'] || ! $options['site_id'] || '' === $options['ingest_key'] || ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
			return;
		}

		$row = self::row( $agent, $method, $options );

		// PHP-FPM and LiteSpeed can close the connection first, so the crawler does not wait.
		if ( function_exists( 'fastcgi_finish_request' ) ) {
			fastcgi_finish_request();
		} elseif ( function_exists( 'litespeed_finish_request' ) ) {
			litespeed_finish_request();
		}
		Collector::send( array( $row ), false );
	}

	/**
	 * This request as the collector's row.
	 *
	 * @param string               $agent   The user agent.
	 * @param string               $method  GET or HEAD.
	 * @param array<string, mixed> $options The settings.
	 * @return array<string, mixed>
	 */
	private static function row( $agent, $method, array $options ) {
		$uri = explode( '?', self::server( 'REQUEST_URI' ), 2 );
		$row = array(
			'timestamp'   => gmdate( 'Y-m-d\TH:i:s\Z' ),
			'user_agent'  => $agent,
			'method'      => $method,
			'hostname'    => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
			'pathname'    => $uri[0],
			'status'      => (int) http_response_code(),
			'duration_ms' => (int) round( 1000 * ( microtime( true ) - (float) self::server( 'REQUEST_TIME_FLOAT' ) ) ),
			'conditional' => '' !== self::server( 'HTTP_IF_NONE_MATCH' ) || '' !== self::server( 'HTTP_IF_MODIFIED_SINCE' ) ? 1 : 0,
			'ip'          => self::address( $options['address_header'] ),
		);
		if ( isset( $uri[1] ) && '' !== $uri[1] ) {
			$row['querystring'] = $uri[1];
		}
		foreach ( headers_list() as $header ) {
			if ( 0 === stripos( $header, 'content-type:' ) ) {
				$row['content_type'] = strtolower( trim( explode( ';', substr( $header, 13 ) )[0] ) );
			}
		}
		return $row;
	}

	/**
	 * The crawler's address, which Micaforge compares with the ranges its company publishes.
	 *
	 * @param string $source A key of ADDRESS_HEADERS.
	 * @return string
	 */
	private static function address( $source ) {
		// The first address of X-Forwarded-For is the client, the others are proxies.
		$first = trim( explode( ',', self::server( ADDRESS_HEADERS[ $source ] ?? 'REMOTE_ADDR' ) )[0] );
		return filter_var( $first, FILTER_VALIDATE_IP ) ? $first : self::server( 'REMOTE_ADDR' );
	}

	/**
	 * One `$_SERVER` value as text.
	 *
	 * @param string $key The key.
	 * @return string
	 */
	private static function server( $key ) {
		return isset( $_SERVER[ $key ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) : '';
	}
}
