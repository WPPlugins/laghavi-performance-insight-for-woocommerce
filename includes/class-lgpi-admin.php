<?php
/**
 * Admin screens (free): a 7-day summary, top pages and products, and every page's SEO score.
 * Full detail — every page and product, sources, longer periods, what to fix, coupons and abandoned carts —
 * is in Laghavi Ads Hub (paid service), connected with the Performance Insight Pro add-on.
 *
 * @package PerformanceInsight
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin UI.
 */
class LGPI_Admin {

	const CAP       = 'manage_options';
	const HUB       = 'https://laghavi.site/performance-insight/';
	const LINK_HTML = array(
		'a' => array(
			'href'   => true,
			'class'  => true,
			'target' => true,
			'rel'    => true,
			'title'  => true,
		),
	);

	const PAGES = array( 'lgpi', 'lgpi-pages', 'lgpi-products', 'lgpi-coupons', 'lgpi-seo', 'lgpi-connect', 'lgpi-settings' );

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_lgpi_settings', array( __CLASS__, 'handle_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( LGPI_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Is the Pro add-on connected to a Hub?
	 *
	 * @return bool
	 */
	private static function connected() {
		return (bool) apply_filters( 'lgpi_pro_connected', false );
	}

	/**
	 * Hub address when connected (else the Laghavi page).
	 *
	 * @return string
	 */
	private static function hub_url() {
		$u = (string) apply_filters( 'lgpi_pro_hub_url', '' );
		return self::connected() && $u ? $u : self::HUB;
	}

	/**
	 * Menu.
	 */
	public static function menu() {
		add_menu_page( __( 'Performance Insight', 'laghavi-performance-insight-for-woocommerce' ), __( 'Performance Insight', 'laghavi-performance-insight-for-woocommerce' ), self::CAP, 'lgpi', array( __CLASS__, 'render' ), 'dashicons-chart-area', 56 );
		add_submenu_page( 'lgpi', __( 'Dashboard', 'laghavi-performance-insight-for-woocommerce' ), __( 'Dashboard', 'laghavi-performance-insight-for-woocommerce' ), self::CAP, 'lgpi', array( __CLASS__, 'render' ) );
		add_submenu_page( 'lgpi', __( 'Pages & posts', 'laghavi-performance-insight-for-woocommerce' ), __( 'Pages & posts', 'laghavi-performance-insight-for-woocommerce' ), self::CAP, 'lgpi-pages', array( __CLASS__, 'render' ) );
		if ( LGPI_Plugin::has_woo() ) {
			add_submenu_page( 'lgpi', __( 'Products', 'laghavi-performance-insight-for-woocommerce' ), __( 'Products', 'laghavi-performance-insight-for-woocommerce' ), self::CAP, 'lgpi-products', array( __CLASS__, 'render' ) );
			add_submenu_page( 'lgpi', __( 'Coupons', 'laghavi-performance-insight-for-woocommerce' ), __( 'Coupons', 'laghavi-performance-insight-for-woocommerce' ), self::CAP, 'lgpi-coupons', array( __CLASS__, 'render' ) );
		}
		add_submenu_page( 'lgpi', __( 'SEO scores', 'laghavi-performance-insight-for-woocommerce' ), __( 'SEO scores', 'laghavi-performance-insight-for-woocommerce' ), self::CAP, 'lgpi-seo', array( __CLASS__, 'render' ) );
		add_submenu_page( 'lgpi', __( 'Laghavi Ads Hub', 'laghavi-performance-insight-for-woocommerce' ), __( 'Laghavi Ads Hub', 'laghavi-performance-insight-for-woocommerce' ) . ' <span class="lgpi-menu-pro">Pro</span>', self::CAP, 'lgpi-connect', array( __CLASS__, 'render' ) );
		add_submenu_page( 'lgpi', __( 'Settings', 'laghavi-performance-insight-for-woocommerce' ), __( 'Settings', 'laghavi-performance-insight-for-woocommerce' ), self::CAP, 'lgpi-settings', array( __CLASS__, 'render' ) );
	}

	/**
	 * Every screen.
	 */
	public static function render() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$page = self::current_page();
		$page = '' !== $page ? $page : 'lgpi';
		echo '<div class="wrap lgpi">';
		echo '<h1 class="screen-reader-text">' . esc_html__( 'Performance Insight', 'laghavi-performance-insight-for-woocommerce' ) . '</h1>';
		self::nav( $page );
		self::notices();
		$item = sanitize_text_field( self::view_arg( 'item' ) );
		if ( $item && in_array( $page, array( 'lgpi', 'lgpi-pages', 'lgpi-products', 'lgpi-seo' ), true ) && preg_match( '/^([a-z0-9_\-]{1,20}):(\d+)$/', $item, $m ) ) {
			self::page_item( $m[1], (int) $m[2], $page );
			echo '<p class="lgpi-foot">' . esc_html__( 'Laghavi Performance Insight for WooCommerce by Laghavi Digital', 'laghavi-performance-insight-for-woocommerce' ) . ' · v' . esc_html( LGPI_VERSION ) . '</p></div>';
			return;
		}
		switch ( $page ) {
			case 'lgpi-pages':
				self::page_pages();
				break;
			case 'lgpi-products':
				self::page_products();
				break;
			case 'lgpi-coupons':
				self::page_coupons();
				break;
			case 'lgpi-seo':
				self::page_seo();
				break;
			case 'lgpi-connect':
				self::page_hub();
				break;
			case 'lgpi-settings':
				self::page_settings();
				break;
			default:
				self::page_dashboard();
		}
		echo '<p class="lgpi-foot">' . esc_html__( 'Laghavi Performance Insight for WooCommerce by Laghavi Digital', 'laghavi-performance-insight-for-woocommerce' ) . ' · v' . esc_html( LGPI_VERSION ) . '</p>';
		echo '</div>';
	}

	/**
	 * Top bar.
	 *
	 * @param string $page Current page.
	 */
	private static function nav( $page ) {
		$items = array(
			'lgpi'       => array( 'dashicons-dashboard', __( 'Dashboard', 'laghavi-performance-insight-for-woocommerce' ) ),
			'lgpi-pages' => array( 'dashicons-admin-page', __( 'Pages & posts', 'laghavi-performance-insight-for-woocommerce' ) ),
		);
		if ( LGPI_Plugin::has_woo() ) {
			$items['lgpi-products'] = array( 'dashicons-products', __( 'Products', 'laghavi-performance-insight-for-woocommerce' ) );
			$items['lgpi-coupons']  = array( 'dashicons-tickets-alt', __( 'Coupons', 'laghavi-performance-insight-for-woocommerce' ) );
		}
		$items += array(
			'lgpi-seo'      => array( 'dashicons-search', __( 'SEO scores', 'laghavi-performance-insight-for-woocommerce' ) ),
			'lgpi-connect'  => array( 'dashicons-awards', __( 'Laghavi Ads Hub', 'laghavi-performance-insight-for-woocommerce' ) ),
			'lgpi-settings' => array( 'dashicons-admin-generic', __( 'Settings', 'laghavi-performance-insight-for-woocommerce' ) ),
		);
		echo '<div class="lgpi-top"><a class="lgpi-logo" href="' . esc_url( self::url( 'lgpi' ) ) . '"><span>PI</span></a><nav>';
		foreach ( $items as $slug => $it ) {
			echo '<a href="' . esc_url( self::url( $slug ) ) . '" class="' . esc_attr( $slug === $page ? 'on' : '' ) . '"><span class="dashicons ' . esc_attr( $it[0] ) . '"></span>' . esc_html( $it[1] ) . '</a>';
		}
		echo '</nav>';
		if ( self::connected() ) {
			echo '<a class="lgpi-cta" href="' . esc_url( self::hub_url() ) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-external"></span>' . esc_html__( 'Open your full dashboard', 'laghavi-performance-insight-for-woocommerce' ) . '</a>';
		} else {
			echo '<a class="lgpi-cta" href="' . esc_url( self::HUB ) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-awards"></span>' . esc_html__( 'Get the full dashboard', 'laghavi-performance-insight-for-woocommerce' ) . '</a>';
		}
		echo '</div>';
	}

	/**
	 * Button to the Hub.
	 *
	 * @param string $label Label.
	 */
	private static function hub_button( $label ) {
		echo '<a class="button button-primary" href="' . esc_url( self::hub_url() ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';
	}

	/**
	 * Dashboard: last 7 days, top 5 pages and products, and what the Hub adds.
	 */
	private static function page_dashboard() {
		$until = current_time( 'Y-m-d' );
		$since = gmdate( 'Y-m-d', strtotime( $until . ' -6 days' ) );
		$views = 0;
		$vis   = 0;
		foreach ( LGPI_DB::site_daily( $since, $until ) as $r ) {
			$views += (int) $r['views'];
			$vis   += (int) $r['visitors'];
		}
		$woo = LGPI_Plugin::has_woo();
		$tot = $woo ? LGPI_Store::totals( $since, $until ) : array(
			'orders'  => 0,
			'revenue' => 0,
			'aov'     => 0,
		);
		echo '<div class="lgpi-head"><div><h2>' . esc_html__( 'Last 7 days', 'laghavi-performance-insight-for-woocommerce' ) . '</h2><p>' . esc_html__( 'A quick look at your site and store. Your full numbers are in Laghavi Ads Hub.', 'laghavi-performance-insight-for-woocommerce' ) . '</p></div></div>';
		if ( ! $views ) {
			echo '<div class="lgpi-note">' . esc_html__( 'Counting has started. Numbers appear here after the first visits (staff who are logged in are not counted).', 'laghavi-performance-insight-for-woocommerce' ) . '</div>';
		}
		echo '<div class="lgpi-kpis">';
		self::kpi( __( 'Visitors', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( $vis ), sprintf( /* translators: %s: views */ __( '%s page views', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( $views ) ) );
		if ( $woo ) {
			self::kpi( __( 'Orders', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( $tot['orders'] ) );
			self::kpi( __( 'Sales', 'laghavi-performance-insight-for-woocommerce' ), self::money( $tot['revenue'] ) );
			self::kpi( __( 'Conversion rate', 'laghavi-performance-insight-for-woocommerce' ), $vis ? number_format_i18n( $tot['orders'] / $vis * 100, 2 ) . '%' : '–', __( 'orders ÷ visitors', 'laghavi-performance-insight-for-woocommerce' ) );
		}
		echo '</div><div class="lgpi-grid2"><div class="lgpi-card"><h3>' . esc_html__( 'Top 5 pages', 'laghavi-performance-insight-for-woocommerce' ) . '</h3><table class="lgpi-table"><tbody>';
		$pages = array_slice( LGPI_DB::totals( $since, $until ), 0, 5 );
		foreach ( $pages as $p ) {
			list( $label, $link ) = self::object_label( $p['obj_type'], (int) $p['obj_id'] );
			echo '<tr><td>' . wp_kses( self::item_link( 'lgpi-pages', $p['obj_type'], (int) $p['obj_id'], $label, $link ), self::LINK_HTML ) . ' <span class="lgpi-type">' . esc_html( self::type_label( $p['obj_type'] ) ) . '</span></td><td class="n">' . esc_html( number_format_i18n( (int) $p['visitors'] ) ) . ' <span class="lgpi-muted">' . esc_html__( 'visitors', 'laghavi-performance-insight-for-woocommerce' ) . '</span></td></tr>';
		}
		if ( ! $pages ) {
			echo '<tr><td class="lgpi-muted">' . esc_html__( 'No visits yet.', 'laghavi-performance-insight-for-woocommerce' ) . '</td></tr>';
		}
		echo '</tbody></table><p class="lgpi-muted lgpi-more-hub">' . esc_html__( 'Top 20 on the Pages & posts tab. Every page, its traffic sources and trends — in Laghavi Ads Hub.', 'laghavi-performance-insight-for-woocommerce' ) . '</p></div>';
		if ( $woo ) {
			echo '<div class="lgpi-card"><h3>' . esc_html__( 'Top 5 products', 'laghavi-performance-insight-for-woocommerce' ) . '</h3><table class="lgpi-table"><tbody>';
			$prods = array_slice( array_filter( LGPI_Store::product_rows( $since, $until ), fn( $r ) => $r['units'] > 0 || $r['visitors'] > 0 ), 0, 5 );
			foreach ( $prods as $p ) {
				echo '<tr><td>' . wp_kses( self::item_link( 'lgpi-products', 'product', (int) $p['id'], $p['name'], (string) get_permalink( $p['id'] ) ), self::LINK_HTML ) . '</td><td class="n">' . esc_html( number_format_i18n( $p['units'] ) ) . ' <span class="lgpi-muted">' . esc_html__( 'sold', 'laghavi-performance-insight-for-woocommerce' ) . '</span></td></tr>';
			}
			if ( ! $prods ) {
				echo '<tr><td class="lgpi-muted">' . esc_html__( 'No sales or visits yet.', 'laghavi-performance-insight-for-woocommerce' ) . '</td></tr>';
			}
			echo '</tbody></table><p class="lgpi-muted lgpi-more-hub">' . esc_html__( 'Top 20 on the Products tab. Every product with add-to-carts and conversion — in Laghavi Ads Hub.', 'laghavi-performance-insight-for-woocommerce' ) . '</p></div>';
		}
		echo '</div>';
		self::hub_card();
	}

	/**
	 * What the full dashboard adds.
	 */
	private static function hub_card() {
		$items = array(
			array( 'dashicons-admin-page', __( 'All pages & posts', 'laghavi-performance-insight-for-woocommerce' ), __( 'Beyond your top 20: every page with traffic sources (Google, social, ads, email) and devices.', 'laghavi-performance-insight-for-woocommerce' ) ),
			array( 'dashicons-products', __( 'All products', 'laghavi-performance-insight-for-woocommerce' ), __( 'Beyond your top 20: add-to-carts, conversion — and products visited but not bought.', 'laghavi-performance-insight-for-woocommerce' ) ),
			array( 'dashicons-search', __( 'What to fix for SEO', 'laghavi-performance-insight-for-woocommerce' ), __( 'The exact fixes for each page, plus its Google searches and positions.', 'laghavi-performance-insight-for-woocommerce' ) ),
			array( 'dashicons-format-image', __( 'AI product-page review', 'laghavi-performance-insight-for-woocommerce' ), __( 'Why visitors don’t buy, with new text, photo and video ideas.', 'laghavi-performance-insight-for-woocommerce' ) ),
			array( 'dashicons-tickets-alt', __( 'All coupons', 'laghavi-performance-insight-for-woocommerce' ), __( 'Beyond your top 10: least-used codes, any period, and which ads bring coupon buyers.', 'laghavi-performance-insight-for-woocommerce' ) ),
			array( 'dashicons-cart', __( 'Abandoned carts', 'laghavi-performance-insight-for-woocommerce' ), __( 'Carts left behind over time, the products in them and their value.', 'laghavi-performance-insight-for-woocommerce' ) ),
			array( 'dashicons-calendar-alt', __( '30, 90 & 365 days', 'laghavi-performance-insight-for-woocommerce' ), __( 'Trends and comparisons over any period.', 'laghavi-performance-insight-for-woocommerce' ) ),
			array( 'dashicons-megaphone', __( 'Sales next to your ads', 'laghavi-performance-insight-for-woocommerce' ), __( 'Meta, Google, TikTok and more — which ads really sell.', 'laghavi-performance-insight-for-woocommerce' ) ),
		);
		echo '<div class="lgpi-card lgpi-procard"><h3><span class="dashicons dashicons-awards"></span> ' . esc_html__( 'See everything in Laghavi Ads Hub', 'laghavi-performance-insight-for-woocommerce' ) . '</h3>';
		echo '<p>' . esc_html__( 'This plugin is already counting your visits. Connect your store to Laghavi Ads Hub and up to 90 days of history appear in your dashboard straight away.', 'laghavi-performance-insight-for-woocommerce' ) . '</p><div class="lgpi-features">';
		foreach ( $items as $it ) {
			echo '<div><span class="dashicons ' . esc_attr( $it[0] ) . '"></span><strong>' . esc_html( $it[1] ) . '</strong><span>' . esc_html( $it[2] ) . '</span></div>';
		}
		echo '</div><p>';
		self::hub_button( self::connected() ? __( 'Open your full dashboard', 'laghavi-performance-insight-for-woocommerce' ) : __( 'Get Laghavi Ads Hub', 'laghavi-performance-insight-for-woocommerce' ) );
		echo '</p></div>';
	}

	/**
	 * Last 7 days as [since, until].
	 *
	 * @return array
	 */
	private static function week() {
		$until = current_time( 'Y-m-d' );
		return array( gmdate( 'Y-m-d', strtotime( $until . ' -6 days' ) ), $until );
	}

	/**
	 * Line under a top list: the full list is in the Hub.
	 *
	 * @param string $text Text.
	 */
	private static function more_in_hub( $text ) {
		echo '<div class="lgpi-limit"><span class="dashicons dashicons-awards"></span><span>' . esc_html( $text ) . '</span><a href="' . esc_url( self::hub_url() ) . '" target="_blank" rel="noopener">' . esc_html( self::connected() ? __( 'Open your full dashboard', 'laghavi-performance-insight-for-woocommerce' ) : __( 'Get Laghavi Ads Hub', 'laghavi-performance-insight-for-woocommerce' ) ) . ' →</a></div>';
	}

	/**
	 * Top 20 pages and posts of the week.
	 */
	private static function page_pages() {
		list( $since, $until ) = self::week();
		$rows                  = array_slice( LGPI_DB::totals( $since, $until ), 0, 20 );
		echo '<div class="lgpi-head"><div><h2>' . esc_html__( 'Top 20 pages & posts', 'laghavi-performance-insight-for-woocommerce' ) . '</h2><p>' . esc_html__( 'Your most visited pages, posts, products and categories in the last 7 days. Click one for its visitors by day, sources and SEO problems.', 'laghavi-performance-insight-for-woocommerce' ) . '</p></div></div>';
		echo '<div class="lgpi-card"><div class="lgpi-tablewrap"><table class="lgpi-table lgpi-sortable"><thead><tr><th>#</th><th>' . esc_html__( 'Page', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th>' . esc_html__( 'Type', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'Visitors', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'Views', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'From search', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'SEO score', 'laghavi-performance-insight-for-woocommerce' ) . '</th></tr></thead><tbody>';
		$i = 0;
		foreach ( $rows as $r ) {
			++$i;
			list( $label, $link ) = self::object_label( $r['obj_type'], (int) $r['obj_id'] );
			$seo                  = self::seo( $r['obj_type'], (int) $r['obj_id'] );
			echo '<tr><td class="lgpi-muted">' . esc_html( (string) $i ) . '</td><td>' . wp_kses( self::item_link( 'lgpi-pages', $r['obj_type'], (int) $r['obj_id'], $label, $link ), self::LINK_HTML ) . '</td><td><span class="lgpi-type">' . esc_html( self::type_label( $r['obj_type'] ) ) . '</span></td>';
			echo '<td class="n">' . esc_html( number_format_i18n( (int) $r['visitors'] ) ) . '</td><td class="n">' . esc_html( number_format_i18n( (int) $r['views'] ) ) . '</td><td class="n">' . esc_html( number_format_i18n( (int) $r['src_search'] ) ) . '</td><td class="n" data-v="' . esc_attr( (string) ( $seo['score'] ?? -1 ) ) . '">';
			self::score_badge( $seo['score'] ?? null );
			echo '</td></tr>';
		}
		if ( ! $rows ) {
			echo '<tr><td colspan="7" class="lgpi-muted">' . esc_html__( 'No visits yet.', 'laghavi-performance-insight-for-woocommerce' ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
		self::more_in_hub( __( 'Every page and post, all traffic sources and devices, any period and what to fix on each page — in Laghavi Ads Hub.', 'laghavi-performance-insight-for-woocommerce' ) );
		echo '</div>';
	}

	/**
	 * Top 20 products of the week.
	 */
	private static function page_products() {
		if ( ! LGPI_Plugin::has_woo() ) {
			return;
		}
		list( $since, $until ) = self::week();
		$rows                  = array_slice( array_values( array_filter( LGPI_Store::product_rows( $since, $until ), fn( $r ) => $r['units'] > 0 || $r['visitors'] > 0 ) ), 0, 20 );
		$kinds                 = array(
			'physical'     => __( 'Physical', 'laghavi-performance-insight-for-woocommerce' ),
			'digital'      => __( 'Digital', 'laghavi-performance-insight-for-woocommerce' ),
			'subscription' => __( 'Subscription', 'laghavi-performance-insight-for-woocommerce' ),
			'external'     => __( 'External', 'laghavi-performance-insight-for-woocommerce' ),
			'grouped'      => __( 'Grouped', 'laghavi-performance-insight-for-woocommerce' ),
		);
		echo '<div class="lgpi-head"><div><h2>' . esc_html__( 'Top 20 products', 'laghavi-performance-insight-for-woocommerce' ) . '</h2><p>' . esc_html__( 'Your best products in the last 7 days: visitors, orders, units, sales and how many visitors buy. Click one for its details.', 'laghavi-performance-insight-for-woocommerce' ) . '</p></div></div>';
		echo '<div class="lgpi-card"><div class="lgpi-tablewrap"><table class="lgpi-table lgpi-sortable"><thead><tr><th>#</th><th>' . esc_html__( 'Product', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th>' . esc_html__( 'Type', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'Visitors', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'Orders', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'Units', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'Sales', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'Conversion', 'laghavi-performance-insight-for-woocommerce' ) . '</th></tr></thead><tbody>';
		$i = 0;
		foreach ( $rows as $r ) {
			++$i;
			echo '<tr><td class="lgpi-muted">' . esc_html( (string) $i ) . '</td><td>' . wp_kses( self::item_link( 'lgpi-products', 'product', (int) $r['id'], $r['name'], (string) get_permalink( $r['id'] ) ), self::LINK_HTML ) . '</td><td><span class="lgpi-type">' . esc_html( $kinds[ $r['kind'] ] ?? $r['kind'] ) . '</span></td>';
			echo '<td class="n">' . esc_html( number_format_i18n( $r['visitors'] ) ) . '</td><td class="n">' . esc_html( number_format_i18n( $r['orders'] ) ) . '</td><td class="n">' . esc_html( number_format_i18n( $r['units'] ) ) . '</td><td class="n" data-v="' . esc_attr( (string) $r['revenue'] ) . '">' . esc_html( self::money( $r['revenue'] ) ) . '</td><td class="n" data-v="' . esc_attr( (string) ( $r['conversion'] ?? -1 ) ) . '">' . esc_html( null === $r['conversion'] ? '–' : number_format_i18n( $r['conversion'], 2 ) . '%' ) . '</td></tr>';
		}
		if ( ! $rows ) {
			echo '<tr><td colspan="8" class="lgpi-muted">' . esc_html__( 'No sales or visits yet.', 'laghavi-performance-insight-for-woocommerce' ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
		self::more_in_hub( __( 'Every product with add-to-carts, products visited but not bought, abandoned carts and an AI review of each product page — in Laghavi Ads Hub.', 'laghavi-performance-insight-for-woocommerce' ) );
		echo '</div>';
	}

	/**
	 * Coupons of the week: totals, top 10 codes (sales, discount, who used them, where from) and active codes nobody used.
	 */
	private static function page_coupons() {
		if ( ! LGPI_Plugin::has_woo() ) {
			return;
		}
		list( $since, $until ) = self::week();
		$r                     = LGPI_Store::coupon_report( $since, $until );
		$countries             = function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_countries() : array();
		echo '<div class="lgpi-head"><div><h2>' . esc_html__( 'Coupons', 'laghavi-performance-insight-for-woocommerce' ) . '</h2><p>' . esc_html__( 'How your coupon codes did in the last 7 days: the sales they brought, the discount they cost, and whether new or returning customers used them.', 'laghavi-performance-insight-for-woocommerce' ) . '</p></div></div>';
		echo '<div class="lgpi-kpis">';
		self::kpi( __( 'Codes used', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( $r['codes_used'] ), sprintf( /* translators: %s: number of coupons */ __( 'of %s active coupons in your store', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( $r['codes_in_store'] ) ) );
		self::kpi( __( 'Orders with a coupon', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( $r['orders_with_code'] ), null === $r['share'] ? __( 'no orders yet', 'laghavi-performance-insight-for-woocommerce' ) : sprintf( /* translators: 1: percent, 2: orders */ __( '%1$s%% of %2$s orders', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( $r['share'], 1 ), number_format_i18n( $r['orders'] ) ) );
		self::kpi( __( 'Sales with a coupon', 'laghavi-performance-insight-for-woocommerce' ), self::money( $r['sales_with_code'] ), sprintf( /* translators: %s: amount */ __( 'discount given %s', 'laghavi-performance-insight-for-woocommerce' ), self::money( $r['discount'] ) ) );
		self::kpi( __( 'Average order', 'laghavi-performance-insight-for-woocommerce' ), null === $r['avg_with'] ? '–' : self::money( $r['avg_with'] ), sprintf( /* translators: %s: amount */ __( 'with a coupon · %s without', 'laghavi-performance-insight-for-woocommerce' ), null === $r['avg_without'] ? '–' : self::money( $r['avg_without'] ) ) );
		echo '</div>';
		echo '<div class="lgpi-card"><h3>' . esc_html__( 'Top 10 coupon codes', 'laghavi-performance-insight-for-woocommerce' ) . '</h3><div class="lgpi-tablewrap"><table class="lgpi-table lgpi-sortable"><thead><tr><th>#</th><th>' . esc_html__( 'Code', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'Used', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'Sales', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'Discount given', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'Discount % of sales', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'Avg. order', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th>' . esc_html__( 'Customers', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th>' . esc_html__( 'Top countries', 'laghavi-performance-insight-for-woocommerce' ) . '</th></tr></thead><tbody>';
		$i = 0;
		foreach ( $r['codes'] as $c ) {
			++$i;
			$where = array();
			foreach ( $c['countries'] as $cc => $n ) {
				$where[] = '<span title="' . esc_attr( $countries[ $cc ] ?? $cc ) . '">' . esc_html( $cc . ' ' . $n ) . '</span>';
			}
			echo '<tr><td class="lgpi-muted">' . esc_html( (string) $i ) . '</td><td><strong>' . esc_html( $c['code'] ) . '</strong></td><td class="n">' . esc_html( number_format_i18n( $c['uses'] ) ) . '</td>';
			echo '<td class="n" data-v="' . esc_attr( (string) $c['sales'] ) . '">' . esc_html( self::money( $c['sales'] ) ) . '</td><td class="n" data-v="' . esc_attr( (string) $c['discount'] ) . '">' . esc_html( self::money( $c['discount'] ) ) . '</td>';
			echo '<td class="n" data-v="' . esc_attr( (string) $c['discount_pct'] ) . '">' . esc_html( number_format_i18n( $c['discount_pct'], 1 ) . '%' ) . '</td><td class="n" data-v="' . esc_attr( (string) $c['avg_order'] ) . '">' . esc_html( self::money( $c['avg_order'] ) ) . '</td>';
			echo '<td>' . ( $c['new'] + $c['returning'] ? '<span class="lgpi-pill new">' . esc_html( sprintf( /* translators: %d: customers */ __( '%d new', 'laghavi-performance-insight-for-woocommerce' ), $c['new'] ) ) . '</span> <span class="lgpi-pill ret">' . esc_html( sprintf( /* translators: %d: customers */ __( '%d returning', 'laghavi-performance-insight-for-woocommerce' ), $c['returning'] ) ) . '</span>' : '<span class="lgpi-muted">–</span>' ) . '</td>';
			echo '<td>' . ( $where ? wp_kses( implode( ' · ', $where ), array( 'span' => array( 'title' => true ) ) ) : '<span class="lgpi-muted">–</span>' ) . '</td></tr>';
		}
		if ( ! $r['codes'] ) {
			echo '<tr><td colspan="9" class="lgpi-muted">' . esc_html__( 'No coupon codes used in the last 7 days.', 'laghavi-performance-insight-for-woocommerce' ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
		self::more_in_hub( __( 'Every coupon over any period, a weekly timeline, which ads bring coupon buyers and abandoned carts — in Laghavi Ads Hub.', 'laghavi-performance-insight-for-woocommerce' ) );
		echo '</div>';
		if ( $r['codes_in_store'] ) {
			echo '<div class="lgpi-card"><h3>' . esc_html__( 'Active coupons nobody used this week', 'laghavi-performance-insight-for-woocommerce' ) . ( $r['unused_count'] > count( $r['unused'] ) ? ' <span class="lgpi-muted">' . esc_html( sprintf( /* translators: %d: coupons */ __( '%d — showing 10', 'laghavi-performance-insight-for-woocommerce' ), $r['unused_count'] ) ) . '</span>' : '' ) . '</h3>';
			if ( $r['unused'] ) {
				echo '<div class="lgpi-tablewrap"><table class="lgpi-table"><thead><tr><th>' . esc_html__( 'Code', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th>' . esc_html__( 'Offer', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'Used (all time)', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'Ends', 'laghavi-performance-insight-for-woocommerce' ) . '</th></tr></thead><tbody>';
				foreach ( $r['unused'] as $c ) {
					echo '<tr><td><strong>' . esc_html( $c['code'] ) . '</strong></td><td>' . esc_html( $c['offer'] ) . '</td><td class="n">' . esc_html( number_format_i18n( $c['used'] ) ) . '</td><td class="n">' . esc_html( $c['ends'] ? $c['ends'] : __( 'No end date', 'laghavi-performance-insight-for-woocommerce' ) ) . '</td></tr>';
				}
				echo '</tbody></table></div><p class="lgpi-muted">' . esc_html__( 'Coupons that stay unused are usually not seen: share them in your emails, on social media or in a site banner — or switch them off.', 'laghavi-performance-insight-for-woocommerce' ) . '</p>';
			} else {
				echo '<p class="lgpi-muted">' . esc_html__( 'Every active coupon was used this week.', 'laghavi-performance-insight-for-woocommerce' ) . '</p>';
			}
			echo '</div>';
		}
	}

	/**
	 * One page, post, product or category: visitors by day, where they came from, sales, and the SEO problems found.
	 *
	 * @param string $type Object type.
	 * @param int    $id   Object ID.
	 * @param string $from Screen to go back to.
	 */
	private static function page_item( $type, $id, $from ) {
		list( $since, $until ) = self::week();
		list( $label, $link )  = self::object_label( $type, $id );
		$back                  = 'lgpi' === $from ? 'lgpi' : $from;
		echo '<p><a class="lgpi-back" href="' . esc_url( self::url( $back ) ) . '">← ' . esc_html__( 'Back', 'laghavi-performance-insight-for-woocommerce' ) . '</a></p>';
		$seo = self::seo( $type, $id );
		echo '<div class="lgpi-head"><div><h2>' . esc_html( $label ) . ' <span class="lgpi-type">' . esc_html( self::type_label( $type ) ) . '</span></h2><p>' . esc_html__( 'Last 7 days', 'laghavi-performance-insight-for-woocommerce' ) . ( $link ? ' · <a href="' . esc_url( $link ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open the live page', 'laghavi-performance-insight-for-woocommerce' ) . ' ↗</a>' : '' ) . '</p></div>';
		if ( $seo ) {
			echo '<div class="lgpi-bigscore">';
			self::score_badge( $seo['score'] );
			echo '<small>' . esc_html__( 'SEO score', 'laghavi-performance-insight-for-woocommerce' ) . '</small></div>';
		}
		echo '</div>';
		$rows  = LGPI_DB::object_daily( $type, $id, $since, $until );
		$sum   = array(
			'views'    => 0,
			'visitors' => 0,
			'atc'      => 0,
		);
		$src   = array_fill_keys( array( 'search', 'social', 'paid', 'direct', 'referral', 'email' ), 0 );
		$dev   = array_fill_keys( array( 'mobile', 'tablet', 'desktop' ), 0 );
		$daily = array();
		for ( $d = $since; $d <= $until; $d = gmdate( 'Y-m-d', strtotime( $d . ' +1 day' ) ) ) {
			$daily[ $d ] = 0;
		}
		foreach ( $rows as $r ) {
			$sum['views']      += (int) $r['views'];
			$sum['visitors']   += (int) $r['visitors'];
			$sum['atc']        += (int) $r['add_to_cart'];
			$daily[ $r['day'] ] = (int) $r['visitors'];
			foreach ( array_keys( $src ) as $k ) {
				$src[ $k ] += (int) ( $r[ 'src_' . $k ] ?? 0 );
			}
			foreach ( array_keys( $dev ) as $k ) {
				$dev[ $k ] += (int) ( $r[ 'dev_' . $k ] ?? 0 );
			}
		}
		$vis = $sum['visitors'];
		echo '<div class="lgpi-kpis">';
		self::kpi( __( 'Visitors', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( $vis ), sprintf( /* translators: %s: views */ __( '%s page views', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( $sum['views'] ) ) );
		self::kpi( __( 'From search engines', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( $src['search'] ), $vis ? sprintf( /* translators: %s: percent */ __( '%s%% of visitors', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( $src['search'] / $vis * 100 ) ) : '' );
		self::kpi( __( 'On mobile', 'laghavi-performance-insight-for-woocommerce' ), $vis ? number_format_i18n( $dev['mobile'] / $vis * 100 ) . '%' : '–', sprintf( /* translators: %s: visitors */ __( '%s visitors', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( $dev['mobile'] ) ) );
		if ( 'product' === $type && LGPI_Plugin::has_woo() ) {
			$s = LGPI_Store::product_sales( $since, $until )[ $id ] ?? array(
				'orders'  => 0,
				'units'   => 0,
				'revenue' => 0.0,
			);
			self::kpi( __( 'Sales', 'laghavi-performance-insight-for-woocommerce' ), self::money( $s['revenue'] ), sprintf( /* translators: 1: orders, 2: units */ __( '%1$s orders · %2$s units', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( $s['orders'] ), number_format_i18n( $s['units'] ) ) );
			self::kpi( __( 'Added to cart', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( $sum['atc'] ), $vis ? sprintf( /* translators: %s: percent */ __( '%s%% of visitors buy', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( min( 100, $s['orders'] / $vis * 100 ), 2 ) ) : '' );
		}
		echo '</div><div class="lgpi-grid2"><div class="lgpi-card"><h3>' . esc_html__( 'Visitors per day', 'laghavi-performance-insight-for-woocommerce' ) . '</h3><div class="lgpi-days">';
		$max = max( 1, max( $daily ) );
		foreach ( $daily as $d => $n ) {
			echo '<div class="lgpi-day"><b style="height:' . esc_attr( (string) round( $n / $max * 100 ) ) . '%"></b><span>' . esc_html( date_i18n( 'D j', strtotime( $d ) ) ) . '</span><em>' . esc_html( number_format_i18n( $n ) ) . '</em></div>';
		}
		echo '</div></div><div class="lgpi-card"><h3>' . esc_html__( 'Where visitors came from', 'laghavi-performance-insight-for-woocommerce' ) . '</h3>';
		self::bars(
			$src,
			array(
				'search'   => __( 'Search engines', 'laghavi-performance-insight-for-woocommerce' ),
				'social'   => __( 'Social media', 'laghavi-performance-insight-for-woocommerce' ),
				'paid'     => __( 'Paid ads', 'laghavi-performance-insight-for-woocommerce' ),
				'direct'   => __( 'Direct', 'laghavi-performance-insight-for-woocommerce' ),
				'referral' => __( 'Other websites', 'laghavi-performance-insight-for-woocommerce' ),
				'email'    => __( 'Email', 'laghavi-performance-insight-for-woocommerce' ),
			)
		);
		echo '<h3 style="margin-top:14px">' . esc_html__( 'Devices', 'laghavi-performance-insight-for-woocommerce' ) . '</h3>';
		self::bars(
			$dev,
			array(
				'mobile'  => __( 'Mobile', 'laghavi-performance-insight-for-woocommerce' ),
				'tablet'  => __( 'Tablet', 'laghavi-performance-insight-for-woocommerce' ),
				'desktop' => __( 'Desktop', 'laghavi-performance-insight-for-woocommerce' ),
			)
		);
		echo '</div></div>';
		if ( $seo ) {
			$levels = array(
				'high'   => __( 'Important', 'laghavi-performance-insight-for-woocommerce' ),
				'medium' => __( 'Should fix', 'laghavi-performance-insight-for-woocommerce' ),
				'low'    => __( 'Nice to fix', 'laghavi-performance-insight-for-woocommerce' ),
			);
			/* translators: %d: number of problems */
			echo '<div class="lgpi-grid2"><div class="lgpi-card"><h3>' . esc_html( sprintf( __( 'Problems found (%d)', 'laghavi-performance-insight-for-woocommerce' ), count( $seo['issues'] ) ) ) . '</h3>';
			if ( $seo['issues'] ) {
				echo '<ul class="lgpi-issues">';
				foreach ( $seo['issues'] as $is ) {
					echo '<li class="' . esc_attr( $is[0] ) . '"><span>' . esc_html( $levels[ $is[0] ] ?? $is[0] ) . '</span>' . esc_html( $is[1] ) . '</li>';
				}
				echo '</ul>';
			} else {
				echo '<p class="lgpi-good">' . esc_html__( 'No problems found — well done.', 'laghavi-performance-insight-for-woocommerce' ) . '</p>';
			}
			echo '</div><div class="lgpi-card"><h3>' . esc_html__( 'What the check looked at', 'laghavi-performance-insight-for-woocommerce' ) . '</h3><table class="lgpi-table lgpi-checks"><tbody>';
			foreach ( self::checks( $seo ) as $c ) {
				echo '<tr><td><span class="dashicons ' . esc_attr( $c[0] ? 'dashicons-yes-alt lgpi-good' : 'dashicons-warning lgpi-bad' ) . '"></span></td><td>' . esc_html( $c[1] ) . '</td><td class="n lgpi-muted">' . esc_html( $c[2] ) . '</td></tr>';
			}
			echo '</tbody></table></div></div>';
			echo '<div class="lgpi-card lgpi-procard"><h3><span class="dashicons dashicons-awards"></span> ' . esc_html__( 'Get the exact fix for this page', 'laghavi-performance-insight-for-woocommerce' ) . '</h3><p>' . esc_html( 'product' === $type ? __( 'Laghavi Ads Hub reads this product page and writes the changes for you: a new SEO title and meta description, alt text for each photo, a better product description and FAQs, photo and video ideas, why visitors don’t buy — and the Google searches this product appears for.', 'laghavi-performance-insight-for-woocommerce' ) : __( 'Laghavi Ads Hub reads this page and writes the changes for you: a new SEO title and meta description, alt text for each image, better headings and text — and the Google searches this page appears for.', 'laghavi-performance-insight-for-woocommerce' ) ) . '</p><p>';
			self::hub_button( self::connected() ? __( 'Open your full dashboard', 'laghavi-performance-insight-for-woocommerce' ) : __( 'See Laghavi Ads Hub', 'laghavi-performance-insight-for-woocommerce' ) );
			echo '</p></div>';
		}
	}

	/**
	 * Checklist rows for a page: [ok, label, value].
	 *
	 * @param array $c SEO check.
	 * @return array[]
	 */
	private static function checks( $c ) {
		if ( ! isset( $c['title_len'] ) ) {
			return array(
				array( ( $c['words'] ?? 0 ) >= 50, __( 'Category description', 'laghavi-performance-insight-for-woocommerce' ), sprintf( /* translators: %d: words */ __( '%d words', 'laghavi-performance-insight-for-woocommerce' ), $c['words'] ?? 0 ) ),
				array( ( $c['count'] ?? 0 ) > 0, __( 'Items in it', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( $c['count'] ?? 0 ) ),
			);
		}
		/* translators: %d: characters */
		$chars = __( '%d characters', 'laghavi-performance-insight-for-woocommerce' );
		$p     = $c['product'] ?? null;
		$rows  = array(
			array( ! $c['noindex'], __( 'Can appear in Google', 'laghavi-performance-insight-for-woocommerce' ), $c['noindex'] ? __( 'hidden (noindex)', 'laghavi-performance-insight-for-woocommerce' ) : __( 'yes', 'laghavi-performance-insight-for-woocommerce' ) ),
			array( $c['title_len'] >= 20 && $c['title_len'] <= 62, __( 'SEO title', 'laghavi-performance-insight-for-woocommerce' ), sprintf( $chars, $c['title_len'] ) ),
			array( '' !== $c['description'] && mb_strlen( $c['description'] ) <= 165, __( 'Meta description', 'laghavi-performance-insight-for-woocommerce' ), '' === $c['description'] ? __( 'missing', 'laghavi-performance-insight-for-woocommerce' ) : sprintf( $chars, mb_strlen( $c['description'] ) ) ),
			array( $p ? $p['desc_words'] >= 120 : $c['words'] >= 300, $p ? __( 'Product description', 'laghavi-performance-insight-for-woocommerce' ) : __( 'Text on the page', 'laghavi-performance-insight-for-woocommerce' ), sprintf( /* translators: %d: words */ __( '%d words', 'laghavi-performance-insight-for-woocommerce' ), $p ? $p['desc_words'] : $c['words'] ) ),
			array( 0 === $c['img_no_alt'], __( 'Image alt text', 'laghavi-performance-insight-for-woocommerce' ), $c['images'] ? sprintf( /* translators: 1: with alt, 2: images */ __( '%1$d of %2$d images', 'laghavi-performance-insight-for-woocommerce' ), $c['images'] - $c['img_no_alt'], $c['images'] ) : __( 'no images in the text', 'laghavi-performance-insight-for-woocommerce' ) ),
			array( $c['h1'] <= 1, __( 'Main heading (H1)', 'laghavi-performance-insight-for-woocommerce' ), $c['h1'] > 1 ? sprintf( /* translators: %d: headings */ __( '%d in the content', 'laghavi-performance-insight-for-woocommerce' ), $c['h1'] ) : __( 'page title', 'laghavi-performance-insight-for-woocommerce' ) ),
			array( $c['internal'] > 0, __( 'Links to your other pages', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( $c['internal'] ) ),
			array( (bool) $c['featured'], __( 'Featured image', 'laghavi-performance-insight-for-woocommerce' ), $c['featured'] ? __( 'yes', 'laghavi-performance-insight-for-woocommerce' ) : __( 'none', 'laghavi-performance-insight-for-woocommerce' ) ),
		);
		if ( $p ) {
			$rows[] = array( $p['images'] >= 3, __( 'Product photos', 'laghavi-performance-insight-for-woocommerce' ), number_format_i18n( $p['images'] ) );
			$rows[] = array( $p['short_words'] > 0, __( 'Short description', 'laghavi-performance-insight-for-woocommerce' ), $p['short_words'] ? sprintf( /* translators: %d: words */ __( '%d words', 'laghavi-performance-insight-for-woocommerce' ), $p['short_words'] ) : __( 'none', 'laghavi-performance-insight-for-woocommerce' ) );
			$rows[] = array( $p['reviews'] > 0, __( 'Reviews', 'laghavi-performance-insight-for-woocommerce' ), $p['reviews'] ? number_format_i18n( $p['reviews'] ) . ' · ' . number_format_i18n( $p['rating'], 1 ) . '★' : __( 'none yet', 'laghavi-performance-insight-for-woocommerce' ) );
			$rows[] = array( $c['videos'] > 0, __( 'Video', 'laghavi-performance-insight-for-woocommerce' ), $c['videos'] ? __( 'yes', 'laghavi-performance-insight-for-woocommerce' ) : __( 'none', 'laghavi-performance-insight-for-woocommerce' ) );
			$rows[] = array( $p['sku'], __( 'SKU', 'laghavi-performance-insight-for-woocommerce' ), $p['sku'] ? __( 'yes', 'laghavi-performance-insight-for-woocommerce' ) : __( 'missing', 'laghavi-performance-insight-for-woocommerce' ) );
			$rows[] = array( 'outofstock' !== $p['stock'], __( 'Stock', 'laghavi-performance-insight-for-woocommerce' ), 'outofstock' === $p['stock'] ? __( 'out of stock', 'laghavi-performance-insight-for-woocommerce' ) : __( 'in stock', 'laghavi-performance-insight-for-woocommerce' ) );
		}
		return $rows;
	}

	/**
	 * Horizontal bars with counts and shares.
	 *
	 * @param array $vals   key => count.
	 * @param array $labels key => label.
	 */
	private static function bars( $vals, $labels ) {
		$sum = array_sum( $vals );
		if ( ! $sum ) {
			echo '<p class="lgpi-muted">' . esc_html__( 'No visits yet.', 'laghavi-performance-insight-for-woocommerce' ) . '</p>';
			return;
		}
		arsort( $vals );
		foreach ( $vals as $k => $v ) {
			$pc = round( $v / $sum * 100 );
			echo '<div class="lgpi-barrow"><span>' . esc_html( $labels[ $k ] ?? $k ) . '</span><span class="bar"><i style="width:' . esc_attr( (string) $pc ) . '%"></i></span><span class="val">' . esc_html( number_format_i18n( $v ) ) . ' <em>' . esc_html( $pc . '%' ) . '</em></span></div>';
		}
	}

	/**
	 * Every page, post and product with its SEO score (the fixes are in the Hub).
	 */
	private static function page_seo() {
		$type  = sanitize_key( self::view_arg( 'type' ) );
		$paged = max( 1, absint( self::view_arg( 'paged' ) ) );
		$types = array_values( array_filter( array( 'page', 'post', LGPI_Plugin::has_woo() ? 'product' : '' ) ) );
		$q     = new WP_Query(
			array(
				'post_type'      => $type && in_array( $type, $types, true ) ? $type : $types,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'paged'          => $paged,
				'fields'         => 'ids',
				'orderby'        => 'modified',
				'order'          => 'DESC',
			)
		);
		$rows  = array();
		foreach ( $q->posts as $id ) {
			$c = self::seo( get_post_type( $id ), $id );
			if ( $c ) {
				$rows[] = $c;
			}
		}
		usort( $rows, fn( $a, $b ) => $a['score'] <=> $b['score'] );
		echo '<div class="lgpi-head"><div><h2>' . esc_html__( 'SEO scores', 'laghavi-performance-insight-for-woocommerce' ) . '</h2><p>' . esc_html__( 'Every page, post and product scored for what search engines and shoppers look for — weakest first. Click one to see its problems.', 'laghavi-performance-insight-for-woocommerce' ) . '</p></div></div>';
		echo '<div class="lgpi-note pro"><span class="dashicons dashicons-awards"></span> ' . esc_html__( 'This plugin finds the problems. Laghavi Ads Hub writes the exact fix for each page — a new SEO title and description, alt text for every image, better product text — and shows the Google searches each page appears for.', 'laghavi-performance-insight-for-woocommerce' ) . ' <a href="' . esc_url( self::hub_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'See Laghavi Ads Hub', 'laghavi-performance-insight-for-woocommerce' ) . '</a></div>';
		echo '<div class="lgpi-card"><div class="lgpi-filters"><a class="' . esc_attr( '' === $type ? 'on' : '' ) . '" href="' . esc_url( self::url( 'lgpi-seo' ) ) . '">' . esc_html__( 'All', 'laghavi-performance-insight-for-woocommerce' ) . '</a>';
		foreach ( $types as $t ) {
			echo '<a class="' . esc_attr( $type === $t ? 'on' : '' ) . '" href="' . esc_url( self::url( 'lgpi-seo', array( 'type' => $t ) ) ) . '">' . esc_html( self::type_label( $t ) ) . '</a>';
		}
		echo '</div><div class="lgpi-tablewrap"><table class="lgpi-table"><thead><tr><th>' . esc_html__( 'Page', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th>' . esc_html__( 'Type', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'Problems', 'laghavi-performance-insight-for-woocommerce' ) . '</th><th class="n">' . esc_html__( 'SEO score', 'laghavi-performance-insight-for-woocommerce' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $c ) {
			$n = count( $c['issues'] );
			echo '<tr><td>' . wp_kses( self::item_link( 'lgpi-seo', $c['type'], (int) $c['id'], get_the_title( $c['id'] ), $c['url'] ), self::LINK_HTML ) . '</td><td>' . esc_html( self::type_label( $c['type'] ) ) . '</td><td class="n">' . ( $n ? esc_html( sprintf( /* translators: %d: number of problems */ _n( '%d to fix', '%d to fix', $n, 'laghavi-performance-insight-for-woocommerce' ), $n ) ) : '<span class="lgpi-good">' . esc_html__( 'none', 'laghavi-performance-insight-for-woocommerce' ) . '</span>' ) . '</td><td class="n">';
			self::score_badge( $c['score'] );
			echo '</td></tr>';
		}
		if ( ! $rows ) {
			echo '<tr><td colspan="4" class="lgpi-muted">' . esc_html__( 'Nothing published yet.', 'laghavi-performance-insight-for-woocommerce' ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
		$pages = (int) $q->max_num_pages;
		if ( $pages > 1 ) {
			echo '<div class="lgpi-pager">';
			$last = min( $pages, 30 );
			for ( $p = 1; $p <= $last; $p++ ) {
				echo '<a class="' . esc_attr( $p === $paged ? 'on' : '' ) . '" href="' . esc_url(
					self::url(
						'lgpi-seo',
						array_filter(
							array(
								'type'  => $type,
								'paged' => $p,
							)
						)
					)
				) . '">' . esc_html( (string) $p ) . '</a>';
			}
			echo '</div>';
		}
		echo '<p class="lgpi-muted">' . esc_html__( '80+ is good, 55–79 needs work, under 55 needs attention.', 'laghavi-performance-insight-for-woocommerce' ) . '</p></div>';
	}

	/**
	 * Laghavi Ads Hub: the Pro add-on's connect screen when installed, else how to get it.
	 */
	private static function page_hub() {
		if ( has_action( 'lgpi_pro_screen' ) ) {
			do_action( 'lgpi_pro_screen' );
			return;
		}
		echo '<div class="lgpi-head"><div><h2>' . esc_html__( 'Laghavi Ads Hub', 'laghavi-performance-insight-for-woocommerce' ) . ' <span class="lgpi-menu-pro">Pro</span></h2><p>' . esc_html__( 'The full dashboard for your store, by Laghavi Digital — a paid service.', 'laghavi-performance-insight-for-woocommerce' ) . '</p></div></div>';
		echo '<div class="lgpi-card"><h3>' . esc_html__( 'How to connect', 'laghavi-performance-insight-for-woocommerce' ) . '</h3><ol class="lgpi-steps"><li>' . esc_html__( 'Choose a Laghavi Ads Hub plan on laghavi.site.', 'laghavi-performance-insight-for-woocommerce' ) . '</li><li>' . esc_html__( 'Install the Performance Insight Pro add-on you receive with your plan (Plugins → Add New → Upload Plugin).', 'laghavi-performance-insight-for-woocommerce' ) . '</li><li>' . esc_html__( 'Paste your Hub address and store key here — your store’s numbers appear in your dashboard within the hour.', 'laghavi-performance-insight-for-woocommerce' ) . '</li></ol><p>';
		self::hub_button( __( 'See plans', 'laghavi-performance-insight-for-woocommerce' ) );
		echo '</p></div>';
		self::hub_card();
	}


	/**
	 * Styles + small script on our screens only (menu badge style everywhere in admin).
	 *
	 * @param string $hook Screen.
	 */
	public static function assets( $hook ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		wp_register_style( 'lgpi-menu', false, array(), LGPI_VERSION );
		wp_enqueue_style( 'lgpi-menu' );
		wp_add_inline_style( 'lgpi-menu', '.lgpi-menu-pro{display:inline-block;margin-left:4px;padding:0 6px;border-radius:3px;background:#f56e28;color:#fff;font-size:10px;line-height:17px;font-weight:600;vertical-align:middle}' );
		if ( in_array( self::current_page(), self::PAGES, true ) ) {
			wp_enqueue_style( 'lgpi-admin', LGPI_URL . 'assets/css/admin.css', array(), LGPI_VERSION );
			wp_enqueue_script( 'lgpi-admin', LGPI_URL . 'assets/js/admin.js', array(), LGPI_VERSION, true );
		}
	}

	/**
	 * Plugins screen links.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=lgpi' ) ) . '">' . esc_html__( 'Dashboard', 'laghavi-performance-insight-for-woocommerce' ) . '</a>' );
		return $links;
	}

	/**
	 * Admin URL of one of our pages.
	 *
	 * @param string $page Page slug.
	 * @param array  $args Extra args.
	 * @return string
	 */
	private static function url( $page, $args = array() ) {
		if ( $args ) {
			$args['_lgpi'] = wp_create_nonce( 'lgpi_view' );
		}
		return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * The plugin screen being shown (set by WordPress from the menu slug).
	 *
	 * @return string
	 */
	private static function current_page() {
		global $plugin_page;
		return is_string( $plugin_page ) ? sanitize_key( $plugin_page ) : '';
	}

	/**
	 * A view filter from the URL (item, type, paged, message). Only read when the link's nonce
	 * is valid and the user may see our screens; otherwise the default is used.
	 *
	 * @param string $key Query arg.
	 * @return string Unslashed raw value; callers sanitize it for their own use.
	 */
	private static function view_arg( $key ) {
		if ( ! current_user_can( self::CAP ) || ! isset( $_GET['_lgpi'], $_GET[ $key ] ) ) {
			return '';
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_lgpi'] ) ), 'lgpi_view' ) ) {
			return '';
		}
		return is_scalar( $_GET[ $key ] ) ? (string) wp_unslash( $_GET[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by each caller.
	}

	/**
	 * Money in the store currency.
	 *
	 * @param float $v Amount.
	 * @return string
	 */
	private static function money( $v ) {
		return function_exists( 'wc_price' ) ? wp_strip_all_tags( wc_price( $v ) ) : number_format_i18n( $v, 2 );
	}

	/**
	 * Name that opens the page's detail screen inside the plugin, plus a small link to the live page.
	 *
	 * @param string $page  Screen to open it on.
	 * @param string $type  Object type.
	 * @param int    $id    Object ID.
	 * @param string $label Name.
	 * @param string $link  Live URL.
	 * @return string HTML
	 */
	private static function item_link( $page, $type, $id, $label, $link ) {
		$html = $id ? '<a class="lgpi-open" href="' . esc_url( self::url( $page, array( 'item' => $type . ':' . $id ) ) ) . '">' . esc_html( $label ) . '</a>' : esc_html( $label );
		if ( $link ) {
			$html .= ' <a class="lgpi-ext" href="' . esc_url( $link ) . '" target="_blank" rel="noopener" title="' . esc_attr__( 'Open the live page', 'laghavi-performance-insight-for-woocommerce' ) . '">↗</a>';
		}
		return $html;
	}

	/**
	 * Name + link of an object.
	 *
	 * @param string $type Type.
	 * @param int    $id   ID.
	 * @return array [label, url]
	 */
	public static function object_label( $type, $id ) {
		if ( 'home' === $type ) {
			return array( __( 'Home page (latest posts)', 'laghavi-performance-insight-for-woocommerce' ), home_url( '/' ) );
		}
		if ( 'search' === $type ) {
			return array( __( 'Site search results', 'laghavi-performance-insight-for-woocommerce' ), '' );
		}
		if ( 'archive' === $type ) {
			return array( __( 'Other archives', 'laghavi-performance-insight-for-woocommerce' ), '' );
		}
		if ( taxonomy_exists( $type ) ) {
			$t = get_term( $id, $type );
			return ( $t && ! is_wp_error( $t ) ) ? array( $t->name, get_term_link( $t ) ) : array( '#' . $id, '' );
		}
		$t = get_the_title( $id );
		return array( '' !== $t ? $t : '#' . $id, get_permalink( $id ) );
	}

	/**
	 * Human label of a type.
	 *
	 * @param string $type Type.
	 * @return string
	 */
	private static function type_label( $type ) {
		$map = array(
			'page'        => __( 'Page', 'laghavi-performance-insight-for-woocommerce' ),
			'post'        => __( 'Post', 'laghavi-performance-insight-for-woocommerce' ),
			'product'     => __( 'Product', 'laghavi-performance-insight-for-woocommerce' ),
			'product_cat' => __( 'Product category', 'laghavi-performance-insight-for-woocommerce' ),
			'product_tag' => __( 'Product tag', 'laghavi-performance-insight-for-woocommerce' ),
			'category'    => __( 'Category', 'laghavi-performance-insight-for-woocommerce' ),
			'post_tag'    => __( 'Tag', 'laghavi-performance-insight-for-woocommerce' ),
			'shop'        => __( 'Shop', 'laghavi-performance-insight-for-woocommerce' ),
			'home'        => __( 'Home', 'laghavi-performance-insight-for-woocommerce' ),
			'search'      => __( 'Search', 'laghavi-performance-insight-for-woocommerce' ),
			'archive'     => __( 'Archive', 'laghavi-performance-insight-for-woocommerce' ),
		);
		if ( isset( $map[ $type ] ) ) {
			return $map[ $type ];
		}
		$o = get_post_type_object( $type );
		return $o ? $o->labels->singular_name : ucfirst( $type );
	}

	/**
	 * SEO score badge.
	 *
	 * @param int|null $s Score.
	 */
	private static function score_badge( $s ) {
		if ( null === $s ) {
			echo '<span class="lgpi-muted">–</span>';
			return;
		}
		$cls = $s >= 80 ? 'good' : ( $s >= 55 ? 'ok' : 'bad' );
		echo '<span class="lgpi-score ' . esc_attr( $cls ) . '">' . esc_html( (string) $s ) . '</span>';
	}

	/**
	 * Cached SEO check (refreshed when the post changes).
	 *
	 * @param string $type Type.
	 * @param int    $id   ID.
	 * @return array|null
	 */
	public static function seo( $type, $id ) {
		if ( ! $id ) {
			return null;
		}
		$is_term = taxonomy_exists( $type );
		$ver     = $is_term ? '' : (string) get_post_modified_time( 'U', true, $id );
		$key     = 'lgpi_seo_' . md5( $type . $id . $ver . LGPI_VERSION );
		$c       = get_transient( $key );
		if ( false === $c ) {
			$c = $is_term ? LGPI_SEO::check_term( $id, $type ) : LGPI_SEO::check_post( $id );
			set_transient( $key, $c ? $c : array(), DAY_IN_SECONDS );
		}
		return $c ? $c : null;
	}

	/**
	 * Saved / error messages.
	 */
	private static function notices() {
		$msg = sanitize_text_field( self::view_arg( 'lgpi_msg' ) );
		$err = sanitize_text_field( self::view_arg( 'lgpi_err' ) );
		if ( $msg ) {
			echo '<div class="lgpi-note ok">' . esc_html( $msg ) . '</div>';
		}
		if ( $err ) {
			echo '<div class="lgpi-note err">' . esc_html( $err ) . '</div>';
		}
	}

	/**
	 * KPI tile.
	 *
	 * @param string $label Label.
	 * @param string $value Value.
	 * @param string $sub   Sub line.
	 */
	private static function kpi( $label, $value, $sub = '' ) {
		echo '<div class="lgpi-kpi"><div class="l">' . esc_html( $label ) . '</div><div class="v">' . esc_html( $value ) . '</div>' . ( $sub ? '<div class="s">' . esc_html( $sub ) . '</div>' : '' ) . '</div>';
	}

	/**
	 * Settings.
	 */
	private static function page_settings() {
		$s     = LGPI_Plugin::settings();
		$roles = wp_roles()->get_names();
		echo '<div class="lgpi-head"><div><h2>' . esc_html__( 'Settings', 'laghavi-performance-insight-for-woocommerce' ) . '</h2></div></div><div class="lgpi-card"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'lgpi_settings' );
		echo '<input type="hidden" name="action" value="lgpi_settings"><table class="form-table"><tr><th>' . esc_html__( 'Don’t count these logged-in users', 'laghavi-performance-insight-for-woocommerce' ) . '</th><td>';
		foreach ( $roles as $k => $n ) {
			echo '<label style="display:inline-block;margin:0 14px 6px 0"><input type="checkbox" name="exclude_roles[]" value="' . esc_attr( $k ) . '" ' . checked( in_array( $k, (array) $s['exclude_roles'], true ), true, false ) . '> ' . esc_html( translate_user_role( $n ) ) . '</label>';
		}
		echo '</td></tr><tr><th>' . esc_html__( 'Do Not Track', 'laghavi-performance-insight-for-woocommerce' ) . '</th><td><label><input type="checkbox" name="respect_dnt" value="1" ' . checked( (int) $s['respect_dnt'], 1, false ) . '> ' . esc_html__( 'Don’t count browsers that ask not to be tracked', 'laghavi-performance-insight-for-woocommerce' ) . '</label></td></tr>';
		echo '<tr><th>' . esc_html__( 'Keep history for', 'laghavi-performance-insight-for-woocommerce' ) . '</th><td><select name="keep_days">';
		foreach ( array( 90, 180, 400, 730 ) as $d ) {
			echo '<option value="' . esc_attr( (string) $d ) . '" ' . selected( (int) $s['keep_days'], $d, false ) . '>' . esc_html( sprintf( /* translators: %d: days */ __( '%d days', 'laghavi-performance-insight-for-woocommerce' ), $d ) ) . '</option>';
		}
		echo '</select></td></tr><tr><th>' . esc_html__( 'Delete data when the plugin is deleted', 'laghavi-performance-insight-for-woocommerce' ) . '</th><td><label><input type="checkbox" name="delete_on_uninstall" value="1" ' . checked( (int) get_option( 'lgpi_delete_on_uninstall', 1 ), 1, false ) . '> ' . esc_html__( 'Yes, remove all Performance Insight tables and settings', 'laghavi-performance-insight-for-woocommerce' ) . '</label></td></tr></table><p><button class="button button-primary">' . esc_html__( 'Save', 'laghavi-performance-insight-for-woocommerce' ) . '</button></p></form></div>';
	}

	/**
	 * Redirect back with a message.
	 *
	 * @param string $page Page.
	 * @param string $msg  Message.
	 * @param bool   $err  Is it an error.
	 */
	private static function back( $page, $msg, $err = false ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'                         => $page,
					$err ? 'lgpi_err' : 'lgpi_msg' => rawurlencode( $msg ),
					'_lgpi'                        => wp_create_nonce( 'lgpi_view' ),
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Save settings.
	 */
	public static function handle_settings() {
		check_admin_referer( 'lgpi_settings' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Not allowed.', 'laghavi-performance-insight-for-woocommerce' ) );
		}
		$roles              = isset( $_POST['exclude_roles'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['exclude_roles'] ) ) : array();
		$s                  = LGPI_Plugin::settings();
		$s['exclude_roles'] = array_values( array_intersect( $roles, array_keys( wp_roles()->get_names() ) ) );
		$s['respect_dnt']   = empty( $_POST['respect_dnt'] ) ? 0 : 1;
		$s['keep_days']     = in_array( (int) ( $_POST['keep_days'] ?? 400 ), array( 90, 180, 400, 730 ), true ) ? (int) $_POST['keep_days'] : 400;
		update_option( 'lgpi_settings', $s );
		update_option( 'lgpi_delete_on_uninstall', empty( $_POST['delete_on_uninstall'] ) ? 0 : 1 );
		self::back( 'lgpi-settings', __( 'Saved.', 'laghavi-performance-insight-for-woocommerce' ) );
	}
}
