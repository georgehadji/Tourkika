<?php
/**
 * Plugin Name: Linchpin
 * Description: Small, no-settings hardening for tourkikanea.gr: hides usernames, rate-limits logins, hides the WordPress version, locks MCP REST routes to editors, sends security headers, blocks automated comment spam, turns off XML-RPC logins, disables the admin file editor.
 * Version: 0.5.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Linchpin Security
 * License: GPL-2.0-or-later
 */

namespace Linchpin;

defined( 'ABSPATH' ) || exit;

/** Failed logins allowed per IP before a lockout. */
const MAX_FAILS = 5;
/** Window in which failures are counted, and lockout length (seconds). */
const LOCKOUT_SECONDS = 15 * 60;
/** An IP locked out this many times within LONG_LOCKOUT_SECONDS stays locked for that long. */
const LONG_LOCKOUT_AFTER = 3;
const LONG_LOCKOUT_SECONDS = 24 * 60 * 60;
/** REST namespaces that only users with PRIVATE_REST_CAP may reach. */
const PRIVATE_REST_PREFIXES = array( '/mcp', '/elementor-mcp-composer', '/wp-abilities' );
/** Contributors and above; subscribers are refused. */
const PRIVATE_REST_CAP = 'edit_posts';

// Theme/plugin file editor off (same as DISALLOW_FILE_EDIT in wp-config.php).
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

/* ------------------------------------------------------------------ */
/* 1. Username enumeration                                             */
/* ------------------------------------------------------------------ */

/** Remove the REST user routes for visitors who are not logged in. */
function filter_rest_endpoints( $endpoints ) {
	if ( is_user_logged_in() ) {
		return $endpoints;
	}
	foreach ( array_keys( $endpoints ) as $route ) {
		if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
			unset( $endpoints[ $route ] );
		}
	}
	return $endpoints;
}

/** 404 author archives and ?author=N lookups for visitors who are not logged in. */
function block_author_scans() {
	if ( is_user_logged_in() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification -- read-only check, no state change.
	if ( is_author() || isset( $_GET['author'] ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}

/** oEmbed responses name the post author; drop it. */
function filter_oembed_data( $data ) {
	unset( $data['author_name'], $data['author_url'] );
	return $data;
}

/** Feeds print the author's display name in <dc:creator>; show the site name instead. */
function filter_feed_author( $name ) {
	return is_feed() ? get_bloginfo( 'name' ) : $name;
}

/** comment_class adds comment-author-{user_nicename} for registered users; drop it. */
function filter_comment_class( $classes ) {
	return array_values( array_filter( $classes, function ( $c ) {
		return 0 !== strpos( $c, 'comment-author-' );
	} ) );
}

/** Drop the users sitemap (wp-sitemap-users-1.xml lists every author slug). */
function filter_sitemap_provider( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}

/* ------------------------------------------------------------------ */
/* 2. Login rate limiting                                              */
/* ------------------------------------------------------------------ */

/**
 * Visitor IP. When REMOTE_ADDR is a loopback/private address the request came
 * through a reverse proxy on this server or its network: use the address that
 * proxy reports, or every visitor would share one IP and one lockout would hit
 * everyone. Forwarding headers on requests from public addresses are ignored.
 * shortcut: trusts X-Real-IP, then the last X-Forwarded-For hop, from a local proxy.
 * A proxy that passes these headers through unchanged lets clients fake them;
 * then make the proxy overwrite X-Real-IP.
 *
 * Behind a CDN, REMOTE_ADDR is the CDN's public address and every visitor shares its few
 * addresses. Then name the header the CDN sets, in wp-config.php:
 *   define( 'LINCHPIN_IP_HEADER', 'HTTP_CF_CONNECTING_IP' ); // Cloudflare
 * Define it only while the server accepts visits through the CDN alone: on a server that can
 * also be reached directly, a client could send that header itself and dodge the lockout.
 */
function client_ip() {
	$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
	$header = defined( 'LINCHPIN_IP_HEADER' ) ? (string) LINCHPIN_IP_HEADER : '';
	$named  = '' !== $header && isset( $_SERVER[ $header ] ) ? trim( (string) $_SERVER[ $header ] ) : '';
	if ( filter_var( $named, FILTER_VALIDATE_IP ) ) {
		$ip = $named;
	} elseif ( filter_var( $ip, FILTER_VALIDATE_IP ) && ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
		$hops = isset( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ? explode( ',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'] ) : array();
		foreach ( array( isset( $_SERVER['HTTP_X_REAL_IP'] ) ? $_SERVER['HTTP_X_REAL_IP'] : '', end( $hops ) ) as $forwarded ) {
			$forwarded = trim( (string) $forwarded );
			if ( filter_var( $forwarded, FILTER_VALIDATE_IP ) ) {
				$ip = $forwarded;
				break;
			}
		}
	}
	if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
		// One IPv6 subscriber usually holds a whole /64: count the prefix, not the address.
		return inet_ntop( substr( inet_pton( $ip ), 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64';
	}
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : 'unknown';
}

function lockout_message() {
	return 'Πολλές αποτυχημένες προσπάθειες. Δοκιμάστε ξανά αργότερα.';
}

function fail_key( $ip ) {
	return 'linchpin_fail_' . md5( $ip );
}

function is_locked( $ip ) {
	return (int) get_transient( fail_key( $ip ) ) >= MAX_FAILS;
}

/**
 * wp_login_failed: count the failure for this IP. The failure that reaches
 * MAX_FAILS starts a lockout; repeat offenders get the long one.
 */
function record_failure() {
	$ip = client_ip();
	if ( is_locked( $ip ) ) {
		return; // Attempts during a lockout neither extend nor shorten it.
	}
	$key   = fail_key( $ip );
	$fails = (int) get_transient( $key ) + 1;
	$ttl   = LOCKOUT_SECONDS;
	if ( $fails >= MAX_FAILS ) {
		$strikes_key = 'linchpin_strikes_' . md5( $ip );
		$strikes     = (int) get_transient( $strikes_key ) + 1;
		set_transient( $strikes_key, $strikes, LONG_LOCKOUT_SECONDS );
		if ( $strikes >= LONG_LOCKOUT_AFTER ) {
			$ttl = LONG_LOCKOUT_SECONDS;
		}
		error_log( sprintf( 'Linchpin: login lockout #%d for %s (%d seconds)', $strikes, $ip, $ttl ) );
	}
	set_transient( $key, $fails, $ttl );
}

/**
 * authenticate (first): a locked IP is refused whatever it sends, so drop core's
 * password checks for this request and save the hashing work during an attack.
 */
function skip_password_check( $user ) {
	if ( is_locked( client_ip() ) ) {
		remove_filter( 'authenticate', 'wp_authenticate_username_password', 20 );
		remove_filter( 'authenticate', 'wp_authenticate_email_password', 20 );
		remove_filter( 'authenticate', 'wp_authenticate_application_password', 20 );
	}
	return $user;
}

/** authenticate (late priority): refuse every attempt from a locked IP, even with a correct password. */
function check_lockout( $user ) {
	if ( is_locked( client_ip() ) ) {
		return new \WP_Error( 'linchpin_locked', lockout_message() );
	}
	return $user;
}

/**
 * Should a reset request get the "check your email" page although no account matched?
 * Yes when the only thing wrong is the unknown name or address, so the form cannot confirm
 * which usernames exist. An empty field still shows its error.
 */
function hides_unknown_user( array $codes, $has_user ) {
	return ! $has_user && ! array_diff( $codes, array( 'invalid_email', 'invalidcombo' ) );
}

/**
 * lostpassword_post: cap reset-email requests per IP; an added error stops the email.
 * On wp-login.php, a request for an account that does not exist ends on the same page as a real one.
 * shortcut: a real account still answers a little later, because the email is sent first.
 */
function limit_lost_password( $errors, $user_data = null ) {
	$key = 'linchpin_lp_' . md5( client_ip() );
	$n   = (int) get_transient( $key ) + 1;
	set_transient( $key, $n, LOCKOUT_SECONDS );
	if ( $n > MAX_FAILS && $errors instanceof \WP_Error ) {
		$errors->add( 'linchpin_locked', lockout_message() );
		return;
	}
	$codes = $errors instanceof \WP_Error ? $errors->get_error_codes() : array();
	if ( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] && hides_unknown_user( $codes, (bool) $user_data ) ) {
		wp_safe_redirect( 'wp-login.php?checkemail=confirm' );
		exit;
	}
}

/** wp_login: a good login clears the counter. */
function clear_failures() {
	delete_transient( fail_key( client_ip() ) );
}

/**
 * Same message for wrong username and wrong password, so logins cannot confirm usernames.
 * Other errors (cookies, empty fields, 2FA, our lockout) pass through unchanged.
 * wp-login.php runs in global scope, so its $errors WP_Error is a global here.
 */
function generic_login_error( $message ) {
	global $errors;
	if ( ! $errors instanceof \WP_Error ) {
		return $message;
	}
	$codes = $errors->get_error_codes();
	if ( in_array( 'linchpin_locked', $codes, true ) ) {
		return $message;
	}
	if ( array_intersect( $codes, array( 'incorrect_password', 'invalid_username', 'invalid_email', 'invalidcombo' ) ) ) {
		return '<strong>Σφάλμα:</strong> Λάθος στοιχεία σύνδεσης.';
	}
	return $message;
}

/* ------------------------------------------------------------------ */
/* 3. MCP / abilities REST routes: users who can edit posts only       */
/* ------------------------------------------------------------------ */

function is_private_route( $route ) {
	foreach ( PRIVATE_REST_PREFIXES as $prefix ) {
		if ( 0 === stripos( $route, $prefix ) ) { // WordPress matches routes case-insensitively.
			return true;
		}
	}
	return false;
}

/** rest_pre_dispatch: stop visitors and subscribers before any private-route callback runs. */
function guard_private_routes( $result, $server, $request ) {
	if ( null !== $result || current_user_can( PRIVATE_REST_CAP ) ) {
		return $result;
	}
	if ( is_private_route( $request->get_route() ) ) {
		return is_user_logged_in()
			? new \WP_Error( 'rest_forbidden', 'Not allowed.', array( 'status' => 403 ) )
			: new \WP_Error( 'rest_forbidden', 'Authentication required.', array( 'status' => 401 ) );
	}
	return $result;
}

/** rest_index: hide private namespaces/routes, and the user routes for visitors, from the /wp-json/ listing. */
function filter_rest_index( $response ) {
	$hide_private = ! current_user_can( PRIVATE_REST_CAP );
	$hide_users   = ! is_user_logged_in();
	if ( ! $hide_private && ! $hide_users ) {
		return $response;
	}
	$data = $response->get_data();
	if ( $hide_private && isset( $data['namespaces'] ) ) {
		$data['namespaces'] = array_values( array_filter( $data['namespaces'], function ( $ns ) {
			return ! is_private_route( '/' . $ns );
		} ) );
	}
	if ( isset( $data['routes'] ) ) {
		foreach ( array_keys( $data['routes'] ) as $route ) {
			if ( ( $hide_private && is_private_route( $route ) ) || ( $hide_users && 0 === strpos( $route, '/wp/v2/users' ) ) ) {
				unset( $data['routes'][ $route ] );
			}
		}
	}
	$response->set_data( $data );
	return $response;
}

/* ------------------------------------------------------------------ */
/* 4. Security headers (public pages)                                  */
/* ------------------------------------------------------------------ */

/** The host already sends X-Content-Type-Options. $embed: /post/embed/ pages are meant to be framed by other sites. */
function security_headers( $embed = false ) {
	$headers = array(
		'Referrer-Policy'    => 'strict-origin-when-cross-origin',
		'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
	);
	if ( ! $embed ) {
		$headers['X-Frame-Options'] = 'SAMEORIGIN';
	}
	if ( is_ssl() ) {
		// No includeSubDomains/preload: those cannot be taken back quickly.
		$headers['Strict-Transport-Security'] = 'max-age=31536000';
	}
	return $headers;
}

/** send_headers: fires for front-end requests, not wp-admin. */
function send_security_headers( $wp ) {
	foreach ( security_headers( ! empty( $wp->query_vars['embed'] ) ) as $name => $value ) {
		header( $name . ': ' . $value );
	}
}

/* ------------------------------------------------------------------ */
/* 5. Comment spam (no CAPTCHA, no external service)                   */
/* ------------------------------------------------------------------ */

/** Value the form script writes once a person interacts with the form. Bots that post without running it send nothing. */
const COMMENT_JS_TOKEN = 'lp-human';

/**
 * Adds two traps before the submit button: a field hidden from people that bots fill in,
 * and an empty field that a script fills in on the first click or keypress in the form.
 * Static markup, so cached pages stay valid.
 */
function comment_spam_fields( $submit_field ) {
	$traps = '<p class="lp-hp" aria-hidden="true" style="position:absolute;left:-9999px;height:0;overflow:hidden">'
		. '<label for="lp-website">Μην συμπληρώσετε αυτό το πεδίο</label>'
		. '<input type="text" id="lp-website" name="lp_website" value="" tabindex="-1" autocomplete="off"></p>'
		. '<input type="hidden" id="lp-js" name="lp_js" value="">'
		. '<script>(function(f){var form=f&&f.form;if(!form)return;var set=function(){f.value=' . wp_json_encode( COMMENT_JS_TOKEN ) . ';};'
		. 'form.addEventListener("focusin",set);form.addEventListener("pointerdown",set);})(document.getElementById("lp-js"));</script>';
	return $traps . $submit_field;
}

/** Why a submitted comment looks automated, or '' if it passes. Logged-in users are never checked. */
function comment_spam_reason( $post ) {
	if ( is_user_logged_in() ) {
		return '';
	}
	if ( '' !== trim( isset( $post['lp_website'] ) ? (string) $post['lp_website'] : '' ) ) {
		return 'honeypot';
	}
	if ( ! isset( $post['lp_js'] ) || COMMENT_JS_TOKEN !== $post['lp_js'] ) {
		return 'no-js';
	}
	return '';
}

/** pre_comment_on_post: runs only for wp-comments-post.php, before anything is saved. */
function check_comment_spam() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- comment form has no nonce for visitors.
	if ( '' !== comment_spam_reason( wp_unslash( $_POST ) ) ) {
		wp_die(
			'Το σχόλιο δεν στάλθηκε. Ενεργοποιήστε τη JavaScript στον browser σας και δοκιμάστε ξανά.',
			'Σχόλιο',
			array( 'response' => 403, 'back_link' => true )
		);
	}
}

/* ------------------------------------------------------------------ */
/* Wiring                                                              */
/* ------------------------------------------------------------------ */

add_filter( 'rest_endpoints', __NAMESPACE__ . '\\filter_rest_endpoints' );
add_action( 'template_redirect', __NAMESPACE__ . '\\block_author_scans', 1 );
add_filter( 'oembed_response_data', __NAMESPACE__ . '\\filter_oembed_data' );
add_filter( 'wp_sitemaps_add_provider', __NAMESPACE__ . '\\filter_sitemap_provider', 10, 2 );
add_filter( 'the_author', __NAMESPACE__ . '\\filter_feed_author' );
add_filter( 'comment_class', __NAMESPACE__ . '\\filter_comment_class' );
add_action( 'lostpassword_post', __NAMESPACE__ . '\\limit_lost_password', 10, 2 );

add_action( 'wp_login_failed', __NAMESPACE__ . '\\record_failure' );
add_filter( 'authenticate', __NAMESPACE__ . '\\skip_password_check', 1 );
add_filter( 'authenticate', __NAMESPACE__ . '\\check_lockout', 99 );
add_action( 'send_headers', __NAMESPACE__ . '\\send_security_headers' );
add_action( 'wp_login', __NAMESPACE__ . '\\clear_failures' );
add_filter( 'login_errors', __NAMESPACE__ . '\\generic_login_error' );

add_filter( 'rest_pre_dispatch', __NAMESPACE__ . '\\guard_private_routes', 10, 3 );
add_filter( 'rest_index', __NAMESPACE__ . '\\filter_rest_index' );

add_filter( 'comment_form_submit_field', __NAMESPACE__ . '\\comment_spam_fields' );
add_action( 'pre_comment_on_post', __NAMESPACE__ . '\\check_comment_spam' );
// Pingbacks and trackbacks are almost only spam on news sites.
add_filter( 'pings_open', '__return_false' );
// XML-RPC logins: system.multicall packs hundreds of password guesses into one request. Nothing here uses them.
add_filter( 'xmlrpc_enabled', '__return_false' );

// WordPress version in the page <head> and in feeds.
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );
