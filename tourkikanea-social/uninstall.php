<?php
/**
 * Runs when the plugin is deleted in wp-admin: removes the renewed Threads token, the record of
 * what was shared, and the schedules. The posts already on the networks stay there.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'tn_social_threads' );
foreach ( array( 'facebook', 'threads' ) as $tn_social_network ) {
	delete_option( 'tn_social_day_' . $tn_social_network );
}
foreach ( array( 'facebook', 'telegram', 'threads', 'renew' ) as $tn_social_subject ) {
	delete_transient( 'tn_social_alert_' . $tn_social_subject );
}
delete_metadata( 'post', 0, 'tn_social_done', '', true );
wp_unschedule_hook( 'tn_social_renew' );
wp_unschedule_hook( 'tn_social_share' );
wp_unschedule_hook( 'tn_social_evening' );
