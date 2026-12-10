<?php
/**
 * Runs when the plugin is deleted in wp-admin: removes its options, its category images and its schedule.
 * The posts it wrote, and their tn_feed_* meta, stay: they are site content.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( array( 'tn_feed_seen', 'tn_feed_primed', 'tn_feed_recent', 'tn_feed_queue', 'tn_feed_day', 'tn_feed_lock', 'tn_feed_fail' ) as $tn_feed_option ) {
	delete_option( $tn_feed_option );
}
delete_metadata( 'term', 0, 'tn_feed_image', '', true );
delete_metadata( 'post', 0, 'tn_feed_photo_src', '', true ); // The pictures themselves stay in the Media Library.
wp_clear_scheduled_hook( 'tn_feed_tick' );
