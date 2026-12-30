<?php
/**
 * Settings > Micaforge.
 *
 * @package Micaforge
 */

namespace Micaforge;

defined( 'ABSPATH' ) || exit;

/**
 * The settings form and the connection check.
 */
final class Settings_Page {

	const SLUG  = 'micaforge';
	const CHECK = 'micaforge_check';

	/**
	 * Add the hooks.
	 *
	 * @param string $plugin The plugin's file, as WordPress names it.
	 */
	public static function hook( $plugin ) {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_init', array( self::class, 'register' ) );
		add_action( 'admin_post_' . self::CHECK, array( self::class, 'check' ) );
		add_filter( 'plugin_action_links_' . $plugin, array( self::class, 'link' ) );
	}

	/**
	 * Add the page.
	 */
	public static function menu() {
		add_options_page( 'Micaforge', 'Micaforge', 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	/**
	 * Add a link next to "Deactivate".
	 *
	 * @param array<string, string> $links The plugin's links.
	 * @return array<string, string>
	 */
	public static function link( $links ) {
		$url = admin_url( 'options-general.php?page=' . self::SLUG );
		return array( 'settings' => '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'micaforge' ) . '</a>' ) + $links;
	}

	/**
	 * Register the option and the fields.
	 */
	public static function register() {
		register_setting(
			self::SLUG,
			OPTION,
			array(
				'type'              => 'object',
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'default'           => defaults(),
			)
		);

		add_settings_section( 'site', __( 'Your site', 'micaforge' ), array( self::class, 'intro' ), self::SLUG );
		self::field( 'site', 'site_id', __( 'Site ID', 'micaforge' ), 'number', __( 'The number in Settings > Tracking setup in Micaforge.', 'micaforge' ) );
		self::field( 'site', 'host', __( 'Micaforge address', 'micaforge' ), 'url', __( 'Change it only when you run Micaforge on your own server.', 'micaforge' ) );

		add_settings_section( 'people', __( 'People', 'micaforge' ), '__return_null', self::SLUG );
		self::field( 'people', 'count_editors', __( 'Signed-in authors', 'micaforge' ), 'checkbox', __( 'Count the visits of users who can write posts', 'micaforge' ) );
		self::field( 'people', 'exclude', __( 'Pages to skip', 'micaforge' ), 'text', __( 'Paths with commas between them. * is one part of a path, ** is any depth: /members/**, /test', 'micaforge' ) );
		self::field( 'people', 'track_404', __( 'Missing pages', 'micaforge' ), 'checkbox', __( 'Report visits to pages that do not exist', 'micaforge' ) );
		self::field( 'people', 'forms', __( 'Forms', 'micaforge' ), 'checkbox', __( 'Report which form was sent, never what is in it', 'micaforge' ) );
		self::field( 'people', 'click_tags', __( 'Click tags', 'micaforge' ), 'checkbox', __( 'Report clicks on elements with a data-track attribute', 'micaforge' ) );
		self::field( 'people', 'copies', __( 'Copied text', 'micaforge' ), 'checkbox', __( 'Report which section or code block people copy, never the text', 'micaforge' ) );
		self::field( 'people', 'errors', __( 'Script errors', 'micaforge' ), 'checkbox', __( 'Report JavaScript errors on your pages', 'micaforge' ) );
		self::field( 'people', 'frustration', __( 'Rage clicks', 'micaforge' ), 'checkbox', __( 'Report rage clicks, dead clicks and forms that people leave', 'micaforge' ) );
		if ( class_exists( 'WooCommerce' ) ) {
			self::field( 'people', 'purchases', __( 'WooCommerce orders', 'micaforge' ), 'checkbox', __( 'Send each order as a purchase event with its total', 'micaforge' ) );
		}

		add_settings_section( 'crawlers', __( 'AI crawlers', 'micaforge' ), array( self::class, 'crawlers_intro' ), self::SLUG );
		self::field( 'crawlers', 'crawlers', __( 'Crawler fetches', 'micaforge' ), 'checkbox', __( 'Report the pages that AI and search crawlers fetch', 'micaforge' ) );
		self::field( 'crawlers', 'ingest_key', __( 'Ingest key', 'micaforge' ), 'password', __( 'In Micaforge: Settings > Tracking setup > Track AI crawlers > Show the key.', 'micaforge' ) );
		self::field( 'crawlers', 'address_header', __( 'Visitor address', 'micaforge' ), 'select', self::address_hint() );

		add_settings_section( 'dashboard', __( 'Dashboard', 'micaforge' ), '__return_null', self::SLUG );
		self::field( 'dashboard', 'shared_link', __( 'Shared link', 'micaforge' ), 'url', __( 'Paste a link from Settings > Sharing in Micaforge to see the numbers under Dashboard > Micaforge.', 'micaforge' ) );
	}

	/**
	 * Add one field.
	 *
	 * @param string $section The section.
	 * @param string $name    The option key.
	 * @param string $label   The label.
	 * @param string $type    An input type, or `select`.
	 * @param string $help    The text next to the field.
	 */
	private static function field( $section, $name, $label, $type, $help ) {
		add_settings_field(
			$name,
			$label,
			array( self::class, 'input' ),
			self::SLUG,
			$section,
			array(
				'name'      => $name,
				'type'      => $type,
				'help'      => $help,
				'label_for' => 'checkbox' === $type ? '' : 'micaforge-' . $name,
			)
		);
	}

	/**
	 * Print one field.
	 *
	 * @param array<string, string> $field The field, from `field()`.
	 */
	public static function input( $field ) {
		$value = options()[ $field['name'] ];
		$name  = OPTION . '[' . $field['name'] . ']';
		$id    = 'micaforge-' . $field['name'];

		if ( 'checkbox' === $field['type'] ) {
			printf(
				'<label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s> %4$s</label>',
				esc_attr( $id ),
				esc_attr( $name ),
				checked( $value, true, false ),
				esc_html( $field['help'] )
			);
			return;
		}

		if ( 'select' === $field['type'] ) {
			printf( '<select id="%s" name="%s" aria-describedby="%s-help">', esc_attr( $id ), esc_attr( $name ), esc_attr( $id ) );
			foreach ( self::address_labels() as $key => $label ) {
				printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $value, $key, false ), esc_html( $label ) );
			}
			echo '</select>';
		} elseif ( 'ingest_key' === $field['name'] ) {
			$fixed = defined( 'MICAFORGE_INGEST_KEY' );
			printf(
				'<input type="password" class="regular-text" id="%1$s" name="%2$s" value="" placeholder="%3$s" autocomplete="off" aria-describedby="%1$s-help" %4$s>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value ? __( 'Saved. Enter a new key to replace it.', 'micaforge' ) : '' ),
				disabled( $fixed, true, false )
			);
			if ( $fixed ) {
				$field['help'] = __( 'The key comes from MICAFORGE_INGEST_KEY in wp-config.php.', 'micaforge' );
			}
		} else {
			printf(
				'<input type="%1$s" class="%2$s" id="%3$s" name="%4$s" value="%5$s" aria-describedby="%3$s-help" autocomplete="off">',
				esc_attr( $field['type'] ),
				esc_attr( 'number' === $field['type'] ? 'small-text' : 'regular-text' ),
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value ? $value : '' )
			);
		}
		printf( '<p class="description" id="%s-help">%s</p>', esc_attr( $id ), esc_html( $field['help'] ) );
	}

	/**
	 * Clean the form.
	 *
	 * @param mixed $input The posted values.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$saved = get_option( OPTION, array() );
		$clean = array();

		foreach ( defaults() as $key => $default ) {
			if ( is_bool( $default ) ) {
				$clean[ $key ] = ! empty( $input[ $key ] );
			}
		}
		$host = untrailingslashit( esc_url_raw( trim( (string) ( $input['host'] ?? '' ) ), array( 'https', 'http' ) ) );
		$site = absint( $input['site_id'] ?? 0 );
		$key  = sanitize_text_field( (string) ( $input['ingest_key'] ?? '' ) );

		$clean['host']           = '' !== $host ? $host : DEFAULT_HOST;
		$clean['site_id']        = $site <= 65535 ? $site : 0;
		$clean['exclude']        = sanitize_text_field( (string) ( $input['exclude'] ?? '' ) );
		$clean['shared_link']    = esc_url_raw( trim( (string) ( $input['shared_link'] ?? '' ) ), array( 'https', 'http' ) );
		$clean['address_header'] = isset( ADDRESS_HEADERS[ $input['address_header'] ?? '' ] ) ? (string) $input['address_header'] : '';
		// The form never shows the saved key, so an empty field keeps it.
		$clean['ingest_key'] = '' !== $key ? $key : (string) ( is_array( $saved ) ? ( $saved['ingest_key'] ?? '' ) : '' );

		if ( ! class_exists( 'WooCommerce' ) ) {
			$clean['purchases'] = is_array( $saved ) ? ( $saved['purchases'] ?? true ) : true;
		}
		return $clean;
	}

	/**
	 * Send a signed, empty batch and come back with the result.
	 */
	public static function check() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'micaforge' ), 403 );
		}
		check_admin_referer( self::CHECK );
		$answer = Collector::send( array(), true );
		$status = is_wp_error( $answer ) ? 0 : (int) wp_remote_retrieve_response_code( $answer );
		wp_safe_redirect( add_query_arg( 'micaforge_status', $status, admin_url( 'options-general.php?page=' . self::SLUG ) ) );
		exit;
	}

	/**
	 * Print the page.
	 */
	public static function render() {
		$options = options();
		echo '<div class="wrap"><h1>' . esc_html( get_admin_page_title() ) . '</h1>';
		self::check_result();
		echo '<form action="options.php" method="post">';
		settings_fields( self::SLUG );
		do_settings_sections( self::SLUG );
		submit_button();
		echo '</form>';
		if ( $options['site_id'] && '' !== $options['ingest_key'] ) {
			echo '<h2>' . esc_html__( 'Connection', 'micaforge' ) . '</h2>';
			echo '<p>' . esc_html__( 'Ask Micaforge if the saved site ID and ingest key are correct.', 'micaforge' ) . '</p>';
			echo '<form action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" method="post"><input type="hidden" name="action" value="' . esc_attr( self::CHECK ) . '">';
			wp_nonce_field( self::CHECK );
			submit_button( __( 'Check the connection', 'micaforge' ), 'secondary', 'submit', false );
			echo '</form>';
		}
		echo '</div>';
	}

	/**
	 * Say what the connection check found.
	 */
	private static function check_result() {
		// WordPress keeps the address after a save, so an old result would stand next to new settings.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects a message.
		if ( ! isset( $_GET['micaforge_status'] ) || isset( $_GET['settings-updated'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects a message.
		$status = absint( $_GET['micaforge_status'] );
		if ( $status >= 200 && $status < 300 ) {
			$type = 'success';
			$text = __( 'Connected. Micaforge accepts crawler fetches from this site.', 'micaforge' );
		} elseif ( 401 === $status ) {
			$type = 'error';
			$text = __( 'Micaforge refused the site ID or the ingest key. Copy both again from Settings > Tracking setup. If they are correct, check the clock of this server.', 'micaforge' );
		} elseif ( 0 === $status ) {
			$type = 'error';
			$text = __( 'This server got no answer from Micaforge. Check the address, and that your host allows outgoing HTTPS requests.', 'micaforge' );
		} else {
			$type = 'error';
			/* translators: %d: an HTTP status code. */
			$text = sprintf( __( 'Micaforge answered with status %d. Check the address.', 'micaforge' ), $status );
		}
		wp_admin_notice( $text, array( 'type' => $type ) );
	}

	/**
	 * The text above the first section.
	 */
	public static function intro() {
		if ( options()['site_id'] ) {
			return;
		}
		printf(
			'<p>%s <a href="%s">%s</a></p>',
			esc_html__( 'The plugin does nothing until you enter a site ID.', 'micaforge' ),
			esc_url( 'https://micaforge.com/app/' ),
			esc_html__( 'Create a site in Micaforge', 'micaforge' )
		);
	}

	/**
	 * The text above the crawler section.
	 */
	public static function crawlers_intro() {
		echo '<p>' . esc_html__( 'Crawlers do not run scripts, so WordPress reports them from the server. A page that a page cache or a CDN answers does not reach WordPress and is not counted.', 'micaforge' ) . '</p>';
	}

	/**
	 * The address choices.
	 *
	 * @return array<string, string>
	 */
	private static function address_labels() {
		return array(
			''           => __( 'The connection (no proxy)', 'micaforge' ),
			'cloudflare' => __( 'Cloudflare (CF-Connecting-IP)', 'micaforge' ),
			'real_ip'    => __( 'X-Real-IP', 'micaforge' ),
			'forwarded'  => __( 'X-Forwarded-For', 'micaforge' ),
		);
	}

	/**
	 * The help of the address field. It names the header that this request came with.
	 *
	 * @return string
	 */
	private static function address_hint() {
		$help = __( 'Select a header only when a proxy in front of the site sets it. Micaforge checks the address to find fake crawlers and does not store it.', 'micaforge' );
		foreach ( ADDRESS_HEADERS as $key => $header ) {
			if ( '' !== $key && isset( $_SERVER[ $header ] ) ) {
				/* translators: %s: the name of a request header. */
				return $help . ' ' . sprintf( __( 'This page came through a proxy that sends: %s', 'micaforge' ), self::address_labels()[ $key ] );
			}
		}
		return $help;
	}
}
