<?php
/**
 * Plugin Name: Linchpin
 * Description: Small, no-settings hardening for tourkikanea.gr: hides usernames, rate-limits logins, hides the WordPress version, locks MCP REST routes to logged-in users.
 * Version: 0.2.1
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
/** REST namespaces that only logged-in users may reach. */
const PRIVATE_REST_PREFIXES = array( '/mcp', '/elementor-mcp-composer', '/wp-abilities' );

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
 * shortcut: keys on REMOTE_ADDR only. Behind a proxy/CDN every visitor shares
 * the proxy IP and a lockout would hit everyone; then read the real IP from the
 * proxy's trusted header instead (never trust X-Forwarded-For from the open web).
 */
function client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
	if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
		// One IPv6 subscriber usually holds a whole /64: count the prefix, not the address.
		return inet_ntop( substr( inet_pton( $ip ), 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64';
	}
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : 'unknown';
}

function lockout_message() {
	return sprintf( 'Πολλές αποτυχημένες προσπάθειες. Δοκιμάστε ξανά σε %d λεπτά.', (int) ( LOCKOUT_SECONDS / 60 ) );
}

function fail_key( $ip ) {
	return 'linchpin_fail_' . md5( $ip );
}

function is_locked( $ip ) {
	return (int) get_transient( fail_key( $ip ) ) >= MAX_FAILS;
}

/** wp_login_failed: count the failure for this IP. */
function record_failure() {
	$key   = fail_key( client_ip() );
	$fails = (int) get_transient( $key ) + 1;
	set_transient( $key, $fails, LOCKOUT_SECONDS );
}

/** authenticate (late priority): refuse every attempt from a locked IP, even with a correct password. */
function check_lockout( $user ) {
	if ( is_locked( client_ip() ) ) {
		return new \WP_Error( 'linchpin_locked', lockout_message() );
	}
	return $user;
}

/** lostpassword_post: cap reset-email requests per IP; an added error stops the email. */
function limit_lost_password( $errors ) {
	$key = 'linchpin_lp_' . md5( client_ip() );
	$n   = (int) get_transient( $key ) + 1;
	set_transient( $key, $n, LOCKOUT_SECONDS );
	if ( $n > MAX_FAILS && $errors instanceof \WP_Error ) {
		$errors->add( 'linchpin_locked', lockout_message() );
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
/* 3. MCP / abilities REST routes: logged-in users only                */
/* ------------------------------------------------------------------ */

function is_private_route( $route ) {
	foreach ( PRIVATE_REST_PREFIXES as $prefix ) {
		if ( 0 === stripos( $route, $prefix ) ) { // WordPress matches routes case-insensitively.
			return true;
		}
	}
	return false;
}

/** rest_pre_dispatch: stop anonymous requests to private routes before any callback runs. */
function guard_private_routes( $result, $server, $request ) {
	if ( null !== $result || is_user_logged_in() ) {
		return $result;
	}
	if ( is_private_route( $request->get_route() ) ) {
		return new \WP_Error( 'rest_forbidden', 'Authentication required.', array( 'status' => 401 ) );
	}
	return $result;
}

/** rest_index: hide private namespaces and routes from the public /wp-json/ listing. */
function filter_rest_index( $response ) {
	if ( is_user_logged_in() ) {
		return $response;
	}
	$data = $response->get_data();
	if ( isset( $data['namespaces'] ) ) {
		$data['namespaces'] = array_values( array_filter( $data['namespaces'], function ( $ns ) {
			return ! is_private_route( '/' . $ns );
		} ) );
	}
	if ( isset( $data['routes'] ) ) {
		foreach ( array_keys( $data['routes'] ) as $route ) {
			if ( is_private_route( $route ) || 0 === strpos( $route, '/wp/v2/users' ) ) {
				unset( $data['routes'][ $route ] );
			}
		}
	}
	$response->set_data( $data );
	return $response;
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
add_action( 'lostpassword_post', __NAMESPACE__ . '\\limit_lost_password' );

add_action( 'wp_login_failed', __NAMESPACE__ . '\\record_failure' );
add_filter( 'authenticate', __NAMESPACE__ . '\\check_lockout', 99 );
add_action( 'wp_login', __NAMESPACE__ . '\\clear_failures' );
add_filter( 'login_errors', __NAMESPACE__ . '\\generic_login_error' );

add_filter( 'rest_pre_dispatch', __NAMESPACE__ . '\\guard_private_routes', 10, 3 );
add_filter( 'rest_index', __NAMESPACE__ . '\\filter_rest_index' );

// WordPress version in the page <head> and in feeds.
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );
