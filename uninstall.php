<?php
/**
 * Uninstall: remove data only when the site owner asked for it.
 *
 * This file deliberately does not load the plugin. No hooks are registered, so
 * nothing can run late on shutdown after WordPress deletes the files.
 *
 * @package Cokama\Timetables
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$cokama_tt_settings = get_option( 'cokama_tt_settings', array() );
$cokama_tt_remove   = is_array( $cokama_tt_settings ) && ! empty( $cokama_tt_settings['remove_on_uninstall'] );

if ( ! $cokama_tt_remove ) {
	return;
}

global $wpdb;

$cokama_tt_posts = get_posts(
	array(
		'post_type'      => 'cokama_timetable',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);

foreach ( $cokama_tt_posts as $cokama_tt_post ) {
	wp_delete_post( (int) $cokama_tt_post, true );
}

$cokama_tt_table = $wpdb->prefix . 'cokama_tt_activities';
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $cokama_tt_table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Uninstall removes this plugin's own table.

delete_option( 'cokama_tt_settings' );
delete_option( 'cokama_tt_table_version' );

$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup of this plugin's own options and transients.
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( 'cokama_tt_' ) . '%',
		$wpdb->esc_like( '_transient_cokama_tt_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_cokama_tt_' ) . '%'
	)
);
