<?php
/**
 * Runs when the plugin is deleted in wp-admin: removes the renewed Threads token, the record of
 * what was shared, and the schedules. The posts already on the networks stay there.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'tn_social_threads' );
delete_metadata( 'post', 0, 'tn_social_done', '', true );
wp_unschedule_hook( 'tn_social_renew' );
wp_unschedule_hook( 'tn_social_share' );
