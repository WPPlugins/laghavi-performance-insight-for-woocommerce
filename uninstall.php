<?php
/**
 * Removes Performance Insight data when the plugin is deleted (if the setting allows it).
 *
 * @package PerformanceInsight
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( (int) get_option( 'lgpi_delete_on_uninstall', 1 ) !== 1 ) {
	return;
}

global $wpdb;
foreach ( array( 'lgpi_daily', 'lgpi_seen', 'lgpi_dims', 'lgpi_hits', 'lgpi_visits' ) as $lgpi_table ) {
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . $lgpi_table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.SchemaChange
}
foreach ( array( 'lgpi_settings', 'lgpi_db_version', 'lgpi_installed_at', 'lgpi_delete_on_uninstall', 'lgpi_salt_day', 'lgpi_visits_done' ) as $lgpi_option ) {
	delete_option( $lgpi_option );
}
$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s', $wpdb->options, $wpdb->esc_like( '_transient_lgpi_' ) . '%', $wpdb->esc_like( '_transient_timeout_lgpi_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
wp_clear_scheduled_hook( 'lgpi_daily' );
