<?php
/**
 * Tables and queries.
 *
 * Data stays in this WordPress database. Visitors are counted without cookies:
 * a daily anonymous fingerprint (salted hash of IP + browser that changes every day) — no IP address is stored.
 *
 * @package PerformanceInsight
 */

defined( 'ABSPATH' ) || exit;

/**
 * Database helper.
 */
class LGPI_DB {

	const VERSION = '1.0.0';

	/** Traffic source columns. */
	const SOURCES = array( 'direct', 'search', 'social', 'paid', 'email', 'referral' );

	/** Device columns. */
	const DEVICES = array( 'mobile', 'tablet', 'desktop' );

	/**
	 * Table name.
	 *
	 * @param string $name Short name.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'lgpi_' . $name;
	}

	/**
	 * Create / upgrade tables.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c     = $wpdb->get_charset_collate();
		$daily = self::table( 'daily' );
		$seen  = self::table( 'seen' );
		$src   = '';
		foreach ( self::SOURCES as $s ) {
			$src .= "  src_{$s} int unsigned NOT NULL DEFAULT 0,\n";
		}
		foreach ( self::DEVICES as $d ) {
			$src .= "  dev_{$d} int unsigned NOT NULL DEFAULT 0,\n";
		}
		dbDelta(
			"CREATE TABLE {$daily} (
  day date NOT NULL,
  obj_type varchar(20) NOT NULL,
  obj_id bigint(20) unsigned NOT NULL DEFAULT 0,
  views int unsigned NOT NULL DEFAULT 0,
  visitors int unsigned NOT NULL DEFAULT 0,
  add_to_cart int unsigned NOT NULL DEFAULT 0,
{$src}  PRIMARY KEY  (day,obj_type,obj_id),
  KEY obj (obj_type,obj_id)
) {$c};"
		);
		dbDelta(
			"CREATE TABLE {$seen} (
  day date NOT NULL,
  hash char(32) NOT NULL,
  PRIMARY KEY  (day,hash)
) {$c};"
		);
		update_option( 'lgpi_db_version', self::VERSION );
	}

	/**
	 * Count one view.
	 *
	 * @param string $type     post, page, product, product_cat, category, home, archive, search, other.
	 * @param int    $id       Object ID (0 for whole-site rows).
	 * @param bool   $is_new   First view of this visitor today on this object.
	 * @param string $source   One of SOURCES.
	 * @param string $device   One of DEVICES.
	 */
	public static function add_view( $type, $id, $is_new, $source, $device ) {
		global $wpdb;
		$t   = self::table( 'daily' );
		$day = current_time( 'Y-m-d' );
		$s   = in_array( $source, self::SOURCES, true ) ? 'src_' . $source : 'src_direct';
		$d   = in_array( $device, self::DEVICES, true ) ? 'dev_' . $device : 'dev_desktop';
		$v   = $is_new ? 1 : 0;
		// Table and column names are passed as %i identifiers (column names come from the fixed lists above).
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'INSERT INTO %i (day, obj_type, obj_id, views, visitors, %i, %i) VALUES (%s, %s, %d, 1, %d, %d, 1)
				ON DUPLICATE KEY UPDATE views = views + 1, visitors = visitors + %d, %i = %i + %d, %i = %i + 1',
				$t,
				$s,
				$d,
				$day,
				$type,
				$id,
				$v,
				$v,
				$v,
				$s,
				$s,
				$v,
				$d,
				$d
			)
		);
	}

	/**
	 * Count an add-to-cart for a product.
	 *
	 * @param int $product_id Product.
	 */
	public static function add_to_cart( $product_id ) {
		global $wpdb;
		$t = self::table( 'daily' );
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"INSERT INTO %i (day, obj_type, obj_id, add_to_cart) VALUES (%s, 'product', %d, 1) ON DUPLICATE KEY UPDATE add_to_cart = add_to_cart + 1",
				$t,
				current_time( 'Y-m-d' ),
				$product_id
			)
		);
	}

	/**
	 * First time today for this anonymous visitor (+ object)?
	 *
	 * @param string $hash Daily fingerprint.
	 * @return bool
	 */
	public static function first_seen( $hash ) {
		global $wpdb;
		$t = self::table( 'seen' );
		$r = $wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO %i (day, hash) VALUES (%s, %s)', $t, current_time( 'Y-m-d' ), $hash ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		return 1 === (int) $r;
	}

	/**
	 * Totals per object for a date range.
	 *
	 * @param string      $since Y-m-d.
	 * @param string      $until Y-m-d.
	 * @param string|null $type  Only this object type, or null for all.
	 * @return array[] rows: obj_type, obj_id, views, visitors, add_to_cart, src_*, dev_*
	 */
	public static function totals( $since, $until, $type = null ) {
		global $wpdb;
		$t = self::table( 'daily' );
		if ( $type ) {
			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( 'SELECT * FROM %i WHERE day BETWEEN %s AND %s AND obj_type = %s', $t, $since, $until, $type ),
				ARRAY_A
			);
		} else {
			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( "SELECT * FROM %i WHERE day BETWEEN %s AND %s AND obj_type <> 'site'", $t, $since, $until ),
				ARRAY_A
			);
		}
		// Add up the days per object here (keeps the SQL free of built column lists).
		$cols = array( 'views', 'visitors', 'add_to_cart' );
		foreach ( self::SOURCES as $s ) {
			$cols[] = 'src_' . $s;
		}
		foreach ( self::DEVICES as $d ) {
			$cols[] = 'dev_' . $d;
		}
		$out = array();
		foreach ( (array) $rows as $r ) {
			$k = $r['obj_type'] . ':' . $r['obj_id'];
			if ( ! isset( $out[ $k ] ) ) {
				$out[ $k ] = array(
					'obj_type' => $r['obj_type'],
					'obj_id'   => $r['obj_id'],
				) + array_fill_keys( $cols, 0 );
			}
			foreach ( $cols as $c ) {
				$out[ $k ][ $c ] += (int) ( $r[ $c ] ?? 0 );
			}
		}
		usort(
			$out,
			function ( $a, $b ) {
				return $b['views'] <=> $a['views'];
			}
		);
		return array_values( $out );
	}

	/**
	 * Whole-site numbers per day (views, visitors, sources, devices).
	 *
	 * @param string $since Y-m-d.
	 * @param string $until Y-m-d.
	 * @return array[]
	 */
	public static function site_daily( $since, $until ) {
		global $wpdb;
		$t = self::table( 'daily' );

		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE obj_type = 'site' AND day BETWEEN %s AND %s ORDER BY day", $t, $since, $until ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Daily rows for one object.
	 *
	 * @param string $type  Object type.
	 * @param int    $id    Object ID.
	 * @param string $since Y-m-d.
	 * @param string $until Y-m-d.
	 * @return array[]
	 */
	public static function object_daily( $type, $id, $since, $until ) {
		global $wpdb;
		$t = self::table( 'daily' );

		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE obj_type = %s AND obj_id = %d AND day BETWEEN %s AND %s ORDER BY day', $t, $type, $id, $since, $until ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Rows changed since a day (for the Laghavi sync).
	 *
	 * @param string $since Y-m-d.
	 * @return array[]
	 */
	public static function rows_since( $since ) {
		global $wpdb;
		$t = self::table( 'daily' );

		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE day >= %s ORDER BY day LIMIT 20000', $t, $since ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Daily housekeeping: old fingerprints and old rows.
	 */
	public static function cleanup() {
		global $wpdb;
		$keep = max( 30, (int) LGPI_Plugin::settings()['keep_days'] );
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE day < %s', self::table( 'seen' ), gmdate( 'Y-m-d', strtotime( '-2 days' ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE day < %s', self::table( 'daily' ), gmdate( 'Y-m-d', strtotime( '-' . $keep . ' days' ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		update_option( 'lgpi_salt_day', '' );
	}
}
