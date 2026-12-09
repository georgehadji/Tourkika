<?php
/**
 * Plugin Name: Neural Optimizer Lite (tourkikanea.gr)
 * Description: Site-specific trim of Neural Optimizer Pro. Unloads Elementor/MetForm assets on pages that do not use them, removes emoji and head clutter. No settings, no cron, no database writes.
 * Version: 1.1.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */

namespace NeuralLite;

defined( 'ABSPATH' ) || exit;

/** Asset URLs (substring match) that pages without Elementor/MetForm content never need. */
const STRIP_SRC = array(
	'/plugins/elementor/',       // frontend JS/CSS, Swiper, Font Awesome, eicons
	'/plugins/elementor-pro/',
	'/uploads/elementor/css/',   // kit + per-post CSS
	'/uploads/elementor/google-fonts/', // kit fonts hosted locally
	'/plugins/metform/',         // form app (pulls React, wp-element, i18n)
);

/** Elementor's kit font stylesheets (fonts.googleapis.com, so matched by handle name instead of URL). */
const STRIP_HANDLE = '/^(google-fonts-\d+|elementor-gf-)/';

/** Child theme whose templates render these views without Elementor. */
const THEME = 'tourkikanea-child';

/** That theme's widget area. */
const SIDEBAR = 'tn-sidebar';

/* ------------------------------------------------------------------ */
/* 1. Unload Elementor / MetForm where nothing uses them               */
/* ------------------------------------------------------------------ */

/** Does this markup mention Elementor or MetForm, directly or inside a synced pattern it references? */
function text_needs_builder( $text, $depth = 0 ) {
	if ( false !== stripos( $text, 'elementor' ) || false !== stripos( $text, 'metform' ) ) {
		return true;
	}
	// Synced patterns (<!-- wp:block {"ref":N} /-->) keep their markup in another post. Nesting capped at 3.
	if ( $depth < 3 && preg_match_all( '/wp:block \{[^}]*"ref":(\d+)/', $text, $m ) ) {
		foreach ( $m[1] as $ref ) {
			if ( text_needs_builder( (string) get_post_field( 'post_content', (int) $ref ), $depth + 1 ) ) {
				return true;
			}
		}
	}
	return false;
}

/** Does this post body need Elementor or MetForm? */
function content_needs_builder( $post_id ) {
	if ( 'builder' === get_post_meta( $post_id, '_elementor_edit_mode', true ) ) {
		return true;
	}
	return text_needs_builder( (string) get_post_field( 'post_content', $post_id ) );
}

/** Does a widget in the theme's sidebar (shown on articles and listings) need Elementor or MetForm? */
function sidebar_needs_builder() {
	$sidebars = wp_get_sidebars_widgets();
	$widgets  = isset( $sidebars[ SIDEBAR ] ) ? (array) $sidebars[ SIDEBAR ] : array();
	foreach ( $widgets as $id ) {
		$settings = '';
		if ( preg_match( '/^(.+)-(\d+)$/', $id, $m ) ) { // e.g. "text-3" lives in option widget_text[3].
			$all      = get_option( 'widget_' . $m[1] );
			$settings = isset( $all[ (int) $m[2] ] ) ? serialize( $all[ (int) $m[2] ] ) : '';
		}
		if ( text_needs_builder( $id . ' ' . $settings ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Lean only for logged-out visitors on views the child theme renders itself.
 * Logged-in users keep everything (admin bar "Edit with Elementor", previews).
 */
function is_lean_request() {
	if ( is_admin() || is_user_logged_in() || is_customize_preview() || THEME !== get_stylesheet() ) {
		return false;
	}
	// phpcs:ignore WordPress.Security.NonceVerification -- read-only check.
	if ( isset( $_GET['elementor-preview'] ) ) {
		return false;
	}
	// Elementor Maintenance / Coming Soon mode serves an Elementor template to every visitor.
	if ( in_array( get_option( 'elementor_maintenance_mode_mode' ), array( 'maintenance', 'coming_soon' ), true ) ) {
		return false;
	}
	// Elementor Pro Theme Builder templates and popups (header, footer, archive, single, popup) show on views
	// whose own markup never mentions Elementor; any saved condition means they may be on this one.
	if ( get_option( 'elementor_pro_theme_builder_conditions' ) ) {
		return false;
	}
	if ( sidebar_needs_builder() ) {
		return false;
	}
	if ( is_front_page() || is_home() || is_archive() || is_search() || is_404() ) {
		return true;
	}
	if ( is_singular( 'post' ) ) {
		return ! content_needs_builder( get_queried_object_id() );
	}
	return false;
}

function should_strip( $src ) {
	foreach ( STRIP_SRC as $needle ) {
		if ( false !== strpos( (string) $src, $needle ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Dequeue matching handles. Their dependencies (React, wp-element, jquery-ui,
 * swiper) are then not printed unless something still queued needs them.
 */
function strip_assets() {
	static $lean = null;
	if ( null === $lean ) {
		$lean = is_lean_request();
	}
	if ( ! $lean ) {
		return;
	}
	foreach ( array( wp_styles(), wp_scripts() ) as $deps ) {
		foreach ( $deps->queue as $handle ) {
			$src = isset( $deps->registered[ $handle ] ) ? $deps->registered[ $handle ]->src : '';
			if ( should_strip( $src ) || preg_match( STRIP_HANDLE, $handle ) ) {
				$deps->dequeue( $handle );
			}
		}
	}
}

// Elementor/MetForm enqueue in the head and again in the footer: strip before each print.
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\strip_assets', 9999 );
add_action( 'wp_print_styles', __NAMESPACE__ . '\\strip_assets', 9999 );
add_action( 'wp_print_scripts', __NAMESPACE__ . '\\strip_assets', 9999 );
add_action( 'wp_print_footer_scripts', __NAMESPACE__ . '\\strip_assets', 1 );

/* ------------------------------------------------------------------ */
/* 2. Emoji script + styles (browsers render emoji natively)           */
/* ------------------------------------------------------------------ */

remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
// Drops the s.w.org dns-prefetch. Front end only: wp-admin still runs the emoji script and needs the real URL.
is_admin() || add_filter( 'emoji_svg_url', '__return_false' );

/* ------------------------------------------------------------------ */
/* 3. Head clutter                                                     */
/* ------------------------------------------------------------------ */

remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
