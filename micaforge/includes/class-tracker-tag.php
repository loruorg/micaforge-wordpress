<?php
/**
 * The tracker script on the public pages.
 *
 * @package Micaforge
 */

namespace Micaforge;

defined( 'ABSPATH' ) || exit;

/**
 * Prints the script tag with its `data-*` settings.
 */
final class Tracker_Tag {

	const HANDLE = 'micaforge';

	/**
	 * Add the hooks.
	 */
	public static function hook() {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_filter( 'wp_script_attributes', array( self::class, 'attributes' ) );
	}

	/**
	 * True when this request is a page view to count.
	 *
	 * @return bool
	 */
	public static function counts() {
		$options = options();
		if ( ! $options['site_id'] || is_preview() || is_customize_preview() ) {
			return false;
		}
		return $options['count_editors'] || ! current_user_can( 'edit_posts' );
	}

	/**
	 * Load the tracker from the Micaforge host. The file has no version in its address: the host
	 * serves the current one.
	 */
	public static function enqueue() {
		if ( ! self::counts() ) {
			return;
		}
		// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- The host versions the file.
		wp_enqueue_script( self::HANDLE, options()['host'] . '/mf.js', array(), null, array( 'strategy' => 'defer' ) );
		wp_add_inline_script( self::HANDLE, 'window.micaforge=window.micaforge||function(){(window.micaforge.q=window.micaforge.q||[]).push(arguments)};', 'before' );
	}

	/**
	 * Add the settings to our own tag.
	 *
	 * @param array<string, mixed> $attributes The attributes of a script tag.
	 * @return array<string, mixed>
	 */
	public static function attributes( $attributes ) {
		if ( ! isset( $attributes['id'] ) || self::HANDLE . '-js' !== $attributes['id'] ) {
			return $attributes;
		}
		$options                 = options();
		$attributes['data-site'] = (string) $options['site_id'];
		foreach ( FEATURES as $option => $attribute ) {
			if ( $options[ $option ] ) {
				$attributes[ $attribute ] = 'true';
			}
		}
		if ( '' !== $options['exclude'] ) {
			$attributes['data-exclude'] = $options['exclude'];
		}
		return $attributes;
	}
}
