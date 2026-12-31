<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'abflicks_home_cinemas' );
delete_option( 'abflicks_home_rows' );
delete_option( 'abflicks_home_live' );
delete_option( 'abflicks_next_rows' );
delete_option( 'abflicks_next_looks' );
delete_transient( 'abflicks_next_busy' );
wp_clear_scheduled_hook( 'abflicks_home_refresh' );
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_abflicks\_film\_%' OR option_name LIKE '\_transient\_timeout\_abflicks\_film\_%'" ); // phpcs:ignore WordPress.DB
delete_option( 'abflicks_addresses' );
delete_option( 'abflicks_home_welcome' );
delete_option( 'abflicks_home_effects' );
