<?php
/**
 * Counts page views and visitors without cookies.
 *
 * A tiny script sends one request per page view to this site's own REST API (works with page caching).
 * Nothing is sent to any other website. Logged-in staff, bots and (optionally) "Do Not Track" browsers are not counted.
 *
 * @package PerformanceInsight
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front-end counter.
 */
class LGPI_Tracker {

	const BOTS = '/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|embedly|quora link preview|whatsapp|telegrambot|preview|headless|lighthouse|pingdom|uptime|monitor|curl|wget|python|java\/|httpclient|scrapy|semrush|ahrefs|mj12|dotbot|petal|yandex|baiduspider|gtmetrix|chrome-lighthouse/i';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'woocommerce_add_to_cart', array( __CLASS__, 'added_to_cart' ), 10, 2 );
	}

	/**
	 * Should the current visitor be counted at all?
	 *
	 * @return bool
	 */
	private static function counts_user() {
		if ( is_admin() || is_preview() || is_customize_preview() || is_feed() || is_robots() || is_404() ) {
			return false;
		}
		$user = wp_get_current_user();
		if ( $user && $user->exists() ) {
			$skip = (array) LGPI_Plugin::settings()['exclude_roles'];
			if ( array_intersect( $skip, (array) $user->roles ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * What is this page? [type, id]
	 *
	 * @return array
	 */
	public static function current_object() {
		if ( is_front_page() ) {
			$front = (int) get_option( 'page_on_front' );
			return $front ? array( 'page', $front ) : array( 'home', 0 );
		}
		if ( is_home() ) {
			$blog = (int) get_option( 'page_for_posts' );
			return $blog ? array( 'page', $blog ) : array( 'home', 0 );
		}
		if ( function_exists( 'is_shop' ) && is_shop() ) {
			return array( 'shop', (int) wc_get_page_id( 'shop' ) );
		}
		if ( is_singular() ) {
			$p = get_queried_object();
			return array( substr( (string) $p->post_type, 0, 20 ), (int) $p->ID );
		}
		if ( is_category() || is_tag() || is_tax() ) {
			$t = get_queried_object();
			return array( substr( (string) $t->taxonomy, 0, 20 ), (int) $t->term_id );
		}
		if ( is_search() ) {
			return array( 'search', 0 );
		}
		return array( 'archive', 0 );
	}

	/**
	 * Add the counter script.
	 */
	public static function enqueue() {
		if ( ! self::counts_user() ) {
			return;
		}
		list( $type, $id ) = self::current_object();
		wp_enqueue_script(
			'lgpi-track',
			LGPI_URL . 'assets/js/track.js',
			array(),
			LGPI_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script(
			'lgpi-track',
			'lgpiTrack',
			array(
				'url' => esc_url_raw( rest_url( 'lgpi/v1/hit' ) ),
				't'   => $type,
				'i'   => $id,
				'dnt' => (int) LGPI_Plugin::settings()['respect_dnt'],
				'co'  => (int) ( function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url( 'order-received' ) ),
			)
		);
	}

	/**
	 * REST endpoint for the counter.
	 */
	public static function routes() {
		register_rest_route(
			'lgpi/v1',
			'/hit',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'hit' ),
				'permission_callback' => '__return_true', // Public by design: it only counts a page view.
			)
		);
	}

	/**
	 * Count one view.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function hit( $request ) {
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( '' === $ua || preg_match( self::BOTS, $ua ) ) {
			return new WP_REST_Response( null, 204 );
		}
		$body = json_decode( (string) $request->get_body(), true );
		$body = is_array( $body ) ? $body : $request->get_params();
		$type = sanitize_key( isset( $body['t'] ) ? (string) $body['t'] : '' );
		$id   = isset( $body['i'] ) ? absint( $body['i'] ) : 0;
		if ( '' === $type || strlen( $type ) > 20 ) {
			return new WP_REST_Response( null, 204 );
		}
		if ( $id && ! in_array( $type, array( 'home', 'search', 'archive' ), true ) ) {
			// Only count real, published objects (stops junk rows).
			$ok = taxonomy_exists( $type ) ? (bool) get_term( $id, $type ) : ( 'publish' === get_post_status( $id ) && get_post_type( $id ) === $type );
			if ( ! $ok ) {
				return new WP_REST_Response( null, 204 );
			}
		}
		$source   = self::source( isset( $body['r'] ) ? (string) $body['r'] : '', isset( $body['u'] ) ? (string) $body['u'] : '' );
		$device   = self::device( isset( $body['w'] ) ? (int) $body['w'] : 0, $ua );
		$fp       = self::fingerprint( $ua );
		$new_site = LGPI_DB::first_seen( md5( $fp . '|site' ) );
		LGPI_DB::add_view( $type, $id, LGPI_DB::first_seen( md5( $fp . '|' . $type . '|' . $id ) ), $source, $device );
		LGPI_DB::add_view( 'site', 0, $new_site, $source, $device );

		/**
		 * After a view is counted. Lets add-ons count more (for example per country from the browser time zone).
		 *
		 * @param array $hit type, id, new_site, source, referrer, tz, checkout, visitor (anonymous daily hash), device.
		 */
		do_action(
			'lgpi_hit',
			array(
				'type'     => $type,
				'id'       => $id,
				'new_site' => (bool) $new_site,
				'source'   => $source,
				'referrer' => isset( $body['r'] ) ? esc_url_raw( (string) $body['r'] ) : '',
				'tz'       => isset( $body['z'] ) ? sanitize_text_field( (string) $body['z'] ) : '',
				'checkout' => ! empty( $body['co'] ),
				'visitor'  => $fp,
				'device'   => $device,
			)
		);

		return new WP_REST_Response( null, 204 );
	}

	/**
	 * Anonymous, daily-changing visitor fingerprint. The IP address itself is never stored.
	 *
	 * @param string $ua User agent.
	 * @return string
	 */
	private static function fingerprint( $ua ) {
		$day  = current_time( 'Y-m-d' );
		$salt = get_option( 'lgpi_salt_day' );
		if ( ! is_array( $salt ) || ( $salt['day'] ?? '' ) !== $day ) {
			$salt = array(
				'day'  => $day,
				'salt' => wp_generate_password( 32, true, true ),
			);
			update_option( 'lgpi_salt_day', $salt, false );
		}
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR' ) as $h ) {
			if ( ! empty( $_SERVER[ $h ] ) ) {
				$ip = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $h ] ) ) )[0] );
				break;
			}
		}

		return md5( $salt['salt'] . $ip . $ua );
	}

	/**
	 * Where did the visit come from?
	 *
	 * @param string $referrer Referring page.
	 * @param string $query    Landing page query string.
	 * @return string One of LGPI_DB::SOURCES.
	 */
	public static function source( $referrer, $query ) {
		parse_str( ltrim( $query, '?' ), $q );
		$medium = strtolower( (string) ( $q['utm_medium'] ?? '' ) );
		$src    = strtolower( (string) ( $q['utm_source'] ?? '' ) );
		foreach ( array( 'gclid', 'gbraid', 'wbraid', 'msclkid', 'ttclid', 'ScCid', 'li_fat_id', 'twclid', 'epik' ) as $k ) {
			if ( ! empty( $q[ $k ] ) ) {
				return 'paid';
			}
		}
		if ( preg_match( '/cpc|ppc|paid|cpm|display|banner|retarget/', $medium ) ) {
			return 'paid';
		}
		if ( 'email' === $medium || preg_match( '/newsletter|mailchimp|klaviyo|email/', $src ) ) {
			return 'email';
		}
		$host = strtolower( (string) wp_parse_url( $referrer, PHP_URL_HOST ) );
		$own  = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		if ( '' === $host || $host === $own || 'www.' . $host === $own || 'www.' . $own === $host ) {
			if ( 'social' === $medium || ! empty( $q['fbclid'] ) ) {
				return 'social';
			}
			return $medium ? 'referral' : 'direct';
		}
		if ( preg_match( '/(^|\.)(google|bing|yahoo|duckduckgo|yandex|baidu|ecosia|naver|seznam|qwant|search\.brave)\./', $host ) ) {
			return 'search';
		}
		if ( preg_match( '/(facebook|instagram|fb\.me|t\.co$|twitter|x\.com|linkedin|lnkd\.in|tiktok|pinterest|youtube|snapchat|reddit|whatsapp|telegram|threads\.net)/', $host ) ) {
			return 'social';
		}
		return 'referral';
	}

	/**
	 * Mobile, tablet or desktop.
	 *
	 * @param int    $width Screen width from the browser.
	 * @param string $ua    User agent.
	 * @return string
	 */
	private static function device( $width, $ua ) {
		if ( $width > 0 ) {
			return $width < 768 ? 'mobile' : ( $width < 1100 ? 'tablet' : 'desktop' );
		}
		if ( preg_match( '/ipad|tablet/i', $ua ) ) {
			return 'tablet';
		}
		return preg_match( '/mobi|android|iphone/i', $ua ) ? 'mobile' : 'desktop';
	}

	/**
	 * Add-to-cart per product (staff excluded).
	 *
	 * @param string $key        Cart item key.
	 * @param int    $product_id Product.
	 */
	public static function added_to_cart( $key, $product_id ) {
		$user = wp_get_current_user();
		if ( $user && $user->exists() && array_intersect( (array) LGPI_Plugin::settings()['exclude_roles'], (array) $user->roles ) ) {
			return;
		}
		LGPI_DB::add_to_cart( absint( $product_id ) );
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		/**
		 * After an add-to-cart is counted. Lets add-ons count it per device.
		 *
		 * @param int    $product_id Product.
		 * @param string $device     mobile, tablet or desktop (from the browser name).
		 */
		do_action( 'lgpi_added_to_cart', absint( $product_id ), self::device( 0, $ua ) );
	}
}
