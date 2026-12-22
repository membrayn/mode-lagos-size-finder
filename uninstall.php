<?php
/**
 * Removes all plugin data on uninstall.
 *
 * @package SizeFinderWoo
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'sfw_settings' );
delete_option( 'sfw_rule_sets' );
delete_option( 'sfw_charts' );
delete_option( 'sfw_stats' );
delete_option( 'sfw_rewrite_v' );
wp_clear_scheduled_hook( 'sfw_cleanup' );

global $wpdb;
$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_sfw_rule_set' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_sfw_chart' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => '_sfw_profiles' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}woocommerce_order_itemmeta WHERE meta_key IN (%s,%s,%s,%s)", '_sfw_rule', '_sfw_rec', '_sfw_bought', '_sfw_dir' ) ); // phpcs:ignore WordPress.DB
