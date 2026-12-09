<?php
/**
 * Plugin Name: Tourkika Nea Social
 * Description: Shares each newly published post, with its link, on the Facebook Page, the Telegram channel and Threads. Automatic stories of the feed plugin below importance 2 are not shared.
 * Version: 0.6.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 *
 * Set in wp-config.php (never in this file). A network whose constants are missing is skipped.
 *   define( 'TN_SOCIAL_FB_PAGE', '...' );        // Facebook Page id.
 *   define( 'TN_SOCIAL_FB_TOKEN', '...' );       // Page access token that does not expire.
 *   define( 'TN_SOCIAL_TG_TOKEN', '...' );       // Telegram bot token. The bot must be an admin of the channel.
 *   define( 'TN_SOCIAL_TG_CHANNEL', '@...' );    // Channel username, or its numeric id.
 *   define( 'TN_SOCIAL_THREADS_USER', '...' );   // Threads user id.
 *   define( 'TN_SOCIAL_THREADS_TOKEN', '...' );  // Long-lived Threads token. It expires after 60 days unless renewed:
 *                                                // the plugin renews it every week and keeps the new one in the option tn_social_threads.
 *   define( 'TN_SOCIAL_TG_ALERT', '...' );     // Your own Telegram chat id: a network that still fails after the last try,
 *                                                // or a failed Threads renewal, is reported there, once a day at most per network.
 * Optional: TN_SOCIAL_MIN_IMPORTANCE (default 2). Feed stories below it are not shared; posts written by hand always are.
 *           TN_SOCIAL_DAILY_MAX (default 5, 0 for no limit). Posts per day on Facebook, and separately on Threads,
 *           in the site's time zone; past it a post skips that network only, without a retry or an alert.
 *           TN_SOCIAL_RESERVE (default 2). Of those, the last ones are kept for posts of importance 3
 *           and posts written by hand; feed stories of importance 2 stop before them.
 *           TN_SOCIAL_EVENING (default 20). From this hour, places still empty go to feed stories of
 *           importance 2: today's skipped ones, newest first, then any published that evening.
 * A post whose date is more than a day old is not shared when it is published: an old post coming
 * back from draft, or a new one you dated in the past.
 *
 * Sharing runs in WP-Cron shortly after publishing, so the click that publishes never waits on three networks.
 */

namespace TNSocial;

defined( 'ABSPATH' ) || exit;

const FACEBOOK    = 'https://graph.facebook.com/v27.0/';
const THREADS     = 'https://graph.threads.net/';
const THREADS_MAX = 500; // characters in one Threads post
const NETWORKS    = array( 'facebook', 'telegram', 'threads' );
const MAX_TRIES   = 3;
const LIMITED     = array( 'facebook', 'threads' ); // networks under the daily limit

function cfg( $name, $default = '' ) {
	return defined( $name ) ? constant( $name ) : $default;
}

function log_error( $message ) {
	error_log( '[tn-social] ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
}

/** Text without tags, shortcodes, entities or runs of space; neighbouring paragraphs stay apart. */
function plain( $html ) {
	$text = wp_strip_all_tags( strip_shortcodes( preg_replace( '/>\s*</', '> <', (string) $html ) ) );
	return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) );
}

/** A short lead: the excerpt, or the opening of the text, or at least the title. */
function lead( $post ) {
	$lead = wp_trim_words( plain( '' !== $post->post_excerpt ? $post->post_excerpt : $post->post_content ), 40, '…' );
	return '' !== $lead ? $lead : plain( get_the_title( $post ) );
}

/** Published posts without a password; feed stories only from TN_SOCIAL_MIN_IMPORTANCE up. */
function wanted( $post ) {
	if ( 'post' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) {
		return false;
	}
	$importance = get_post_meta( $post->ID, 'tn_feed_importance', true );
	return '' === $importance || (int) $importance >= (int) cfg( 'TN_SOCIAL_MIN_IMPORTANCE', 2 );
}

function threads_text( $lead ) {
	return mb_strlen( $lead ) > THREADS_MAX ? mb_substr( $lead, 0, THREADS_MAX - 1 ) . '…' : $lead;
}

/** Title in bold, the lead, then the link, whose preview Telegram shows. */
function telegram_text( $title, $lead, $url ) {
	$esc = function ( $s ) {
		return htmlspecialchars( $s, ENT_NOQUOTES, 'UTF-8' );
	};
	return '<b>' . $esc( $title ) . "</b>\n\n" . $esc( $lead ) . "\n\n" . $esc( $url );
}

/** The reason of the last failed call(), for the alert. */
function why( $set = null ) {
	static $why = '';
	if ( null !== $set ) {
		$why = (string) $set;
	}
	return $why;
}

/** POSTs a form; the decoded reply, or null after logging why (never the token). */
function call( $network, $url, array $form ) {
	$reply = wp_remote_post( $url, array( 'timeout' => 20, 'body' => $form ) );
	$data  = is_wp_error( $reply ) ? null : json_decode( wp_remote_retrieve_body( $reply ), true );
	if ( is_wp_error( $reply ) || 200 !== (int) wp_remote_retrieve_response_code( $reply ) || ! is_array( $data ) ) {
		$why = is_wp_error( $reply ) ? $reply->get_error_message()
			: ( $data['error']['message'] ?? $data['description'] ?? 'HTTP ' . wp_remote_retrieve_response_code( $reply ) );
		log_error( $network . ': ' . $why );
		why( $why );
		return null;
	}
	return $data;
}

/* Each network: null when it is not set up, otherwise whether the post went out. */

/** Posts sent to $network today, in the site's time zone. */
function today( $network ) {
	$day = get_option( 'tn_social_day_' . $network );
	return is_array( $day ) && isset( $day['date'], $day['count'] ) && wp_date( 'Y-m-d' ) === $day['date'] ? (int) $day['count'] : 0;
}

function counted( $network ) {
	update_option( 'tn_social_day_' . $network, array( 'date' => wp_date( 'Y-m-d' ), 'count' => today( $network ) + 1 ), false );
}

/** Whether $post fits today on $network: the reserved last places only for priority posts, or in the evening. */
function room( $post, $network ) {
	$max  = (int) cfg( 'TN_SOCIAL_DAILY_MAX', 5 );
	$room = priority( $post ) || evening_now() ? $max : $max - (int) cfg( 'TN_SOCIAL_RESERVE', 2 );
	return $max <= 0 || today( $network ) < $room;
}

function evening_now() {
	return (int) wp_date( 'G' ) >= (int) cfg( 'TN_SOCIAL_EVENING', 20 );
}

/**
 * Runs every hour; from the evening hour on, sends today's stories that the reserve kept off
 * Facebook or Threads, newest first, while places are left. share() skips networks already reached.
 */
function evening() {
	$max  = (int) cfg( 'TN_SOCIAL_DAILY_MAX', 5 );
	$open = function () use ( $max ) {
		return (bool) array_filter(
			LIMITED,
			function ( $network ) use ( $max ) {
				return today( $network ) < $max;
			}
		);
	};
	if ( $max <= 0 || ! evening_now() || ! $open() ) {
		return;
	}
	$ids = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'fields'         => 'ids',
			'posts_per_page' => 30,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'date_query'     => array( array( 'after' => wp_date( 'Y-m-d' ) . ' 00:00:00', 'inclusive' => true ) ),
		)
	);
	foreach ( $ids as $id ) {
		if ( ! $open() ) {
			return;
		}
		$done = get_post_meta( $id, 'tn_social_done', true );
		if ( array_diff( LIMITED, is_array( $done ) ? $done : array() ) ) {
			share( $id, MAX_TRIES );
		}
	}
}

/** Posts of importance 3, and posts written by hand, which have no importance. */
function priority( $post ) {
	$importance = get_post_meta( $post->ID, 'tn_feed_importance', true );
	return '' === $importance || (int) $importance >= 3;
}

function facebook( $post, $lead, $url ) {
	if ( ! cfg( 'TN_SOCIAL_FB_PAGE' ) || ! cfg( 'TN_SOCIAL_FB_TOKEN' ) ) {
		return null;
	}
	if ( ! room( $post, 'facebook' ) ) {
		return null; // past today's limit for this post: skipped, not failed
	}
	$form = array( 'message' => $lead, 'link' => $url, 'access_token' => cfg( 'TN_SOCIAL_FB_TOKEN' ) );
	$sent = null !== call( 'facebook', FACEBOOK . rawurlencode( cfg( 'TN_SOCIAL_FB_PAGE' ) ) . '/feed', $form );
	if ( $sent ) {
		counted( 'facebook' );
	}
	return $sent;
}

function telegram( $post, $lead, $url ) {
	if ( ! cfg( 'TN_SOCIAL_TG_TOKEN' ) || ! cfg( 'TN_SOCIAL_TG_CHANNEL' ) ) {
		return null;
	}
	$form = array(
		'chat_id'    => cfg( 'TN_SOCIAL_TG_CHANNEL' ),
		'text'       => telegram_text( plain( get_the_title( $post ) ), $lead, $url ),
		'parse_mode' => 'HTML',
	);
	return null !== call( 'telegram', 'https://api.telegram.org/bot' . cfg( 'TN_SOCIAL_TG_TOKEN' ) . '/sendMessage', $form );
}

/** Threads publishes in two steps: a container, then its publication. */
function threads( $post, $lead, $url ) {
	$user  = cfg( 'TN_SOCIAL_THREADS_USER' );
	$token = threads_token();
	if ( ! $user || '' === $token ) {
		return null;
	}
	if ( ! room( $post, 'threads' ) ) {
		return null; // past today's limit for this post: skipped, not failed
	}
	$base = THREADS . 'v1.0/' . rawurlencode( $user );
	$box  = call( 'threads', $base . '/threads', array( 'media_type' => 'TEXT', 'text' => threads_text( $lead ), 'link_attachment' => $url, 'access_token' => $token ) );
	$sent = ! empty( $box['id'] ) && null !== call( 'threads', $base . '/threads_publish', array( 'creation_id' => $box['id'], 'access_token' => $token ) );
	if ( $sent ) {
		counted( 'threads' );
	}
	return $sent;
}

/** The renewed token, as long as it was renewed from the token now in wp-config; a new one there wins. */
function threads_token() {
	$base  = (string) cfg( 'TN_SOCIAL_THREADS_TOKEN' );
	$saved = get_option( 'tn_social_threads' );
	return is_array( $saved ) && isset( $saved['base'], $saved['token'] ) && md5( $base ) === $saved['base'] ? $saved['token'] : $base;
}

function renew_threads() {
	$token = threads_token();
	if ( '' === $token ) {
		return;
	}
	$reply = wp_remote_get( THREADS . 'refresh_access_token?grant_type=th_refresh_token&access_token=' . rawurlencode( $token ), array( 'timeout' => 20 ) );
	$data  = is_wp_error( $reply ) ? null : json_decode( wp_remote_retrieve_body( $reply ), true );
	if ( empty( $data['access_token'] ) ) {
		log_error( 'threads: token renewal failed' );
		alert( 'renew', 'Η ανανέωση του token του Threads απέτυχε. Το token λήγει 60 μέρες μετά την τελευταία ανανέωση: αν συνεχιστεί, βάλτε νέο στο wp-config (TN_SOCIAL_THREADS_TOKEN).' );
		return;
	}
	update_option( 'tn_social_threads', array( 'base' => md5( (string) cfg( 'TN_SOCIAL_THREADS_TOKEN' ) ), 'token' => $data['access_token'] ), false );
}

/** Tells the owner on Telegram, once a day at most per subject, so a dead token does not flood the chat. */
function alert( $subject, $text ) {
	if ( ! cfg( 'TN_SOCIAL_TG_TOKEN' ) || ! cfg( 'TN_SOCIAL_TG_ALERT' ) || get_transient( 'tn_social_alert_' . $subject ) ) {
		return;
	}
	set_transient( 'tn_social_alert_' . $subject, 1, DAY_IN_SECONDS );
	$form = array( 'chat_id' => cfg( 'TN_SOCIAL_TG_ALERT' ), 'text' => $text, 'disable_web_page_preview' => 'true' );
	call( 'alert', 'https://api.telegram.org/bot' . cfg( 'TN_SOCIAL_TG_TOKEN' ) . '/sendMessage', $form );
}

/**
 * Sends the post to every network it has not reached yet. tn_social_done records each success,
 * so a retry or a second publish never posts twice. A failure is retried an hour later, MAX_TRIES in all;
 * after the last one the owner gets an alert.
 */
function share( $post_id, $try = 1 ) {
	$post = get_post( $post_id );
	if ( ! $post || ! wanted( $post ) ) {
		return;
	}
	$done   = get_post_meta( $post_id, 'tn_social_done', true );
	$done   = is_array( $done ) ? $done : array();
	$lead   = lead( $post );
	$url    = get_permalink( $post );
	$errors = array();
	foreach ( NETWORKS as $network ) {
		if ( in_array( $network, $done, true ) ) {
			continue;
		}
		why( '' );
		$sent = call_user_func( __NAMESPACE__ . '\\' . $network, $post, $lead, $url );
		if ( true === $sent ) {
			$done[] = $network;
			update_post_meta( $post_id, 'tn_social_done', $done );
		} elseif ( false === $sent ) {
			$errors[ $network ] = '' !== why() ? why() : 'άγνωστη';
		}
	}
	if ( $errors && $try < MAX_TRIES ) {
		wp_schedule_single_event( time() + HOUR_IN_SECONDS, 'tn_social_share', array( (int) $post_id, $try + 1 ) );
		return;
	}
	foreach ( $errors as $network => $why ) {
		alert( $network, sprintf( 'Το άρθρο «%s» δεν μοιράστηκε στο %s μετά από %d προσπάθειες. Αιτία: %s' . "
%s", plain( get_the_title( $post ) ), ucfirst( $network ), MAX_TRIES, $why, $url ) );
	}
}

/**
 * A first publication, not an old post that went to draft and back: its date is within the last day.
 * A date WordPress has not filled in yet counts as new.
 */
function fresh( $post, $now ) {
	$time = strtotime( $post->post_date_gmt . ' UTC' );
	return false === $time || $time <= 0 || $now - $time < DAY_IN_SECONDS;
}

/** Publishing only queues the post; share() runs on the next cron. */
function queue( $new, $old, $post ) {
	if ( 'publish' === $new && 'publish' !== $old && 'post' === $post->post_type && fresh( $post, time() ) ) {
		wp_schedule_single_event( time(), 'tn_social_share', array( (int) $post->ID ) );
	}
}

add_action( 'transition_post_status', __NAMESPACE__ . '\queue', 10, 3 );
add_action( 'tn_social_share', __NAMESPACE__ . '\share', 10, 2 );
add_action( 'tn_social_renew', __NAMESPACE__ . '\renew_threads' );
add_action( 'tn_social_evening', __NAMESPACE__ . '\evening' );

/** Checked on every load rather than on activation, which an update by zip does not run. */
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'tn_social_renew' ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', 'tn_social_renew' );
		}
		if ( ! wp_next_scheduled( 'tn_social_evening' ) ) {
			wp_schedule_event( time(), 'hourly', 'tn_social_evening' );
		}
	}
);
register_deactivation_hook(
	__FILE__,
	function () {
		wp_unschedule_hook( 'tn_social_renew' );
		wp_unschedule_hook( 'tn_social_share' );
		wp_unschedule_hook( 'tn_social_evening' );
	}
);
