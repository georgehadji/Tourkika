<?php
/** Self-test for tourkikanea-social.php with minimal WordPress stubs. Run: php tourkikanea-social/tests/selftest.php */
if ( PHP_SAPI !== 'cli' ) {
	exit;
}
define( 'ABSPATH', __DIR__ . '/' );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );
foreach ( array( 'TN_SOCIAL_FB_PAGE' => '123', 'TN_SOCIAL_FB_TOKEN' => 'fb', 'TN_SOCIAL_TG_TOKEN' => 'tg', 'TN_SOCIAL_TG_CHANNEL' => '@ch', 'TN_SOCIAL_THREADS_USER' => '9', 'TN_SOCIAL_THREADS_TOKEN' => 'th', 'TN_SOCIAL_TG_ALERT' => '42' ) as $k => $v ) {
	define( $k, $v );
}
foreach ( array( 'add_action', 'register_activation_hook', 'register_deactivation_hook' ) as $f ) { eval( "function $f() {}" ); }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function strip_shortcodes( $s ) { return $s; }
function wp_trim_words( $t, $n = 55, $more = '…' ) {
	$w = preg_split( '/\s+/u', trim( $t ), -1, PREG_SPLIT_NO_EMPTY );
	return count( $w ) > $n ? implode( ' ', array_slice( $w, 0, $n ) ) . $more : implode( ' ', $w );
}
$meta = array(); $options = array(); $transients = array(); $bodies = array(); $http = array(); $fail = ''; $events = array();
function get_post_meta( $id, $k ) { global $meta; return isset( $meta[ $id ][ $k ] ) ? $meta[ $id ][ $k ] : ''; }
function update_post_meta( $id, $k, $v ) { global $meta; $meta[ $id ][ $k ] = $v; }
function get_option( $k ) { global $options; return isset( $options[ $k ] ) ? $options[ $k ] : false; }
function update_option( $k, $v ) { global $options; $options[ $k ] = $v; }
$hour = 10;
function wp_date( $f ) { return 'G' === $f ? (string) $GLOBALS['hour'] : date( $f ); }
function get_posts( $q ) { $ids = array_keys( $GLOBALS['posts'] ); rsort( $ids ); return $ids; }
function get_transient( $k ) { global $transients; return isset( $transients[ $k ] ) ? $transients[ $k ] : false; }
function set_transient( $k, $v ) { global $transients; $transients[ $k ] = $v; }
function get_post( $id ) { return $GLOBALS['posts'][ $id ] ?? null; }
function get_permalink( $p ) { return 'https://tourkikanea.gr/?p=' . $p->ID . '&x=1'; }
function get_the_title( $p ) { return $p->post_title; }
function is_wp_error( $r ) { return false; }
function wp_remote_post( $url, $args ) {
	global $http, $bodies, $fail;
	$http[]   = $url;
	$bodies[] = $args['body'];
	$bad    = '' !== $fail && false !== strpos( $url, $fail );
	return array( 'code' => $bad ? 400 : 200, 'body' => $bad ? '{"ok":false,"description":"bad"}' : '{"ok":true,"id":"77"}' );
}
function wp_remote_retrieve_body( $r ) { return $r['body']; }
function wp_remote_retrieve_response_code( $r ) { return $r['code']; }
function wp_schedule_single_event( $t, $hook, $args ) { global $events; $events[] = $args; }
ini_set( 'error_log', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null' );
require dirname( __DIR__ ) . '/tourkikanea-social.php';
$fails = 0;
function ok( $l, $c ) { global $fails; echo ( $c ? 'PASS ' : 'FAIL ' ) . $l . "\n"; $fails += $c ? 0 : 1; }
function post( $id, $extra = array() ) {
	return (object) array_merge( array( 'ID' => $id, 'post_type' => 'post', 'post_status' => 'publish', 'post_password' => '', 'post_title' => 'Τίτλος &amp; άλλα', 'post_excerpt' => '', 'post_content' => '<p>Πρώτη.</p><h2>Δεύτερη</h2>' ), $extra );
}

ok( 'plain: paragraphs apart, entities decoded', 'Πρώτη. Δεύτερη &' === TNSocial\plain( '<p>Πρώτη.</p><h2>Δεύτερη</h2> &amp;' ) );
ok( 'lead: falls back to the title', 'Τίτλος & άλλα' === TNSocial\lead( post( 1, array( 'post_content' => '<img src="x">' ) ) ) );
ok( 'telegram: escaped', '<b>a &lt;b&gt; &amp;</b>' . "\n\nλ\n\nhttps://x/?a=1&amp;b=2" === TNSocial\telegram_text( 'a <b> &', 'λ', 'https://x/?a=1&b=2' ) );
$t = TNSocial\threads_text( str_repeat( 'α', 600 ) );
ok( 'threads: cut to 500 characters', 500 === mb_strlen( $t ) && '…' === mb_substr( $t, -1 ) );

ok( 'wanted: written by hand', TNSocial\wanted( post( 1 ) ) );
$meta[2]['tn_feed_importance'] = '1';
$meta[3]['tn_feed_importance'] = '3';
ok( 'wanted: feed story of importance 1 is not', ! TNSocial\wanted( post( 2 ) ) );
ok( 'wanted: feed story of importance 3 is', TNSocial\wanted( post( 3 ) ) );
ok( 'wanted: no pages, drafts or passwords', ! TNSocial\wanted( post( 1, array( 'post_type' => 'page' ) ) ) && ! TNSocial\wanted( post( 1, array( 'post_status' => 'draft' ) ) ) && ! TNSocial\wanted( post( 1, array( 'post_password' => 'x' ) ) ) );

$posts = array( 5 => post( 5 ), 6 => post( 6 ), 2 => post( 2 ) );
TNSocial\share( 5 );
ok( 'share: four calls, facebook, telegram, threads in two', 4 === count( $http ) && false !== strpos( $http[0], 'graph.facebook.com/v27.0/123/feed' ) && false !== strpos( $http[3], '/threads_publish' ) );
ok( 'share: all three recorded, no retry', array( 'facebook', 'telegram', 'threads' ) === $meta[5]['tn_social_done'] && ! $events );
$http = array();
TNSocial\share( 5 );
ok( 'share: never twice', ! $http );

$fail = 'api.telegram.org';
TNSocial\share( 6 );
ok( 'share: a failure keeps the others', array( 'facebook', 'threads' ) === $meta[6]['tn_social_done'] );
ok( 'share: and retries in an hour', array( array( 6, 2 ) ) === $events );
$http   = array();
$events = array();
$bodies = array();
TNSocial\share( 6, 3 );
ok( 'share: retry sends only what is missing, and stops at the third try', ! $events && false !== strpos( $http[0], 'sendMessage' ) && '@ch' === $bodies[0]['chat_id'] );
ok( 'alert: then tells the owner why', 2 === count( $http ) && '42' === $bodies[1]['chat_id'] && false !== strpos( $bodies[1]['text'], 'Telegram μετά από 3 προσπάθειες. Αιτία: bad' ) );
$http = array();
TNSocial\share( 6, 3 );
ok( 'alert: once a day per network', 1 === count( $http ) );
$fail = '';
$http = array();
TNSocial\share( 2 );
ok( 'share: importance 1 goes nowhere', ! $http );

ok( 'limit: each network counts its own day', 2 === TNSocial\today( 'facebook' ) && 2 === TNSocial\today( 'threads' ) );
function day( $count ) { return array( 'date' => date( 'Y-m-d' ), 'count' => $count ); }
$options['tn_social_day_facebook'] = day( 5 );
$options['tn_social_day_threads']  = day( 5 );
$posts[7] = post( 7 );
$http     = array();
$events   = array();
TNSocial\share( 7 );
ok( 'limit: past it, the post skips Facebook and Threads only, without a retry', 1 === count( $http ) && false !== strpos( $http[0], 'sendMessage' ) && ! $events );
$options['tn_social_day_facebook'] = day( 3 );
$options['tn_social_day_threads']  = day( 3 );
$meta[8]['tn_feed_importance'] = '2';
$meta[9]['tn_feed_importance'] = '3';
$posts[8] = post( 8 );
$posts[9] = post( 9 );
$http     = array();
TNSocial\share( 8 );
ok( 'reserve: importance 2 stops before the last two places', 1 === count( $http ) && false !== strpos( $http[0], 'sendMessage' ) );
$http = array();
TNSocial\share( 9 );
ok( 'reserve: importance 3 takes one of them on both', 4 === count( $http ) && 4 === TNSocial\today( 'facebook' ) && 4 === TNSocial\today( 'threads' ) );
$hour = 10;
$http = array();
TNSocial\evening();
ok( 'evening: nothing before the hour', ! $http );
$hour = 21;
TNSocial\evening();
ok( 'evening: the skipped importance 2 story takes the empty places', 3 === count( $http ) && ! array_diff( array( 'facebook', 'threads' ), $meta[8]['tn_social_done'] ) && 5 === TNSocial\today( 'facebook' ) && 5 === TNSocial\today( 'threads' ) );
$http = array();
TNSocial\evening();
ok( 'evening: stops when both are full', ! $http );
$hour = 10;
$options['tn_social_day_facebook']['date'] = '2000-01-01';
ok( 'limit: a new day starts at zero', 0 === TNSocial\today( 'facebook' ) );

$events = array();
$at     = strtotime( '2026-12-09 12:00:00 UTC' );
ok( 'fresh: published now, or not dated yet', TNSocial\fresh( post( 1, array( 'post_date_gmt' => '2026-12-09 11:00:00' ) ), $at ) && TNSocial\fresh( post( 1, array( 'post_date_gmt' => '0000-00-00 00:00:00' ) ), $at ) );
ok( 'fresh: an old post back from draft is not', ! TNSocial\fresh( post( 1, array( 'post_date_gmt' => '2026-11-01 09:00:00' ) ), $at ) );
TNSocial\queue( 'publish', 'draft', post( 11, array( 'post_date_gmt' => '2020-01-01 00:00:00' ) ) );
ok( 'queue: an old post is not shared again', ! $events );
TNSocial\queue( 'publish', 'draft', post( 11, array( 'post_date_gmt' => gmdate( 'Y-m-d H:i:s' ) ) ) );
ok( 'queue: a new one is', array( array( 11 ) ) === $events );

ok( 'threads token: from wp-config at first', 'th' === TNSocial\threads_token() );
$options['tn_social_threads'] = array( 'base' => md5( 'th' ), 'token' => 'renewed' );
ok( 'threads token: renewed one used', 'renewed' === TNSocial\threads_token() );
$options['tn_social_threads']['base'] = md5( 'older' );
ok( 'threads token: a new one in wp-config wins', 'th' === TNSocial\threads_token() );

$src = file_get_contents( dirname( __DIR__ ) . '/tourkikanea-social.php' );
$un  = file_get_contents( dirname( __DIR__ ) . '/uninstall.php' );
preg_match_all( "/update_(?:option|post_meta)\(\s*(?:\\\$post_id,\s*)?'(tn_social_\w+)'/", $src, $m );
ok( 'uninstall: removes every option and meta it writes', 2 <= count( array_unique( $m[1] ) ) && ! array_diff( $m[1], array_filter( $m[1], function ( $k ) use ( $un ) { return false !== strpos( $un, "'$k'" ); } ) ) );

echo $fails ? "$fails FAILED\n" : "ALL PASS\n";
exit( $fails ? 1 : 0 );
