<?php
/**
 * TourkikaNea child theme.
 */

defined( 'ABSPATH' ) || exit;

/** Category IDs shown as sections on the front page, in order. */
const TN_HOME_SECTIONS = array( 12, 9, 24, 11, 16, 17, 28, 26 );
/** Categories never used as the "kicker" label (ΕΠΙΚΑΙΡΟΤΗΤΑ, Uncategorized). */
const TN_GENERIC_CATS = array( 366, 1 );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	register_nav_menus( array(
		'tn-primary' => 'Κεντρικό μενού (TourkikaNea)',
		'tn-footer'  => 'Μενού υποσέλιδου (TourkikaNea)',
	) );
}, 20 );

add_action( 'widgets_init', function () {
	register_sidebar( array(
		'name'          => 'Πλαϊνή στήλη (TourkikaNea)',
		'id'            => 'tn-sidebar',
		'before_widget' => '<section class="tn-box %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<h2 class="tn-section-title">',
		'after_title'   => '</h2>',
	) );
} );

/** Views rendered entirely by this child theme's templates. */
function tn_is_own_view() {
	return is_front_page() || is_home() || is_singular( 'post' ) || is_archive() || is_search() || is_404();
}

/**
 * Load the child stylesheet. On views this theme renders, drop the parent's
 * CSS/JS: it targets markup these templates no longer output.
 * Elementor pages keep the parent assets their widgets may rely on.
 */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'tn-style', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );

	if ( ! tn_is_own_view() ) {
		return;
	}
	// Parent assets, the parent's second copy of this stylesheet, and only the parent's Inter/Poppins font URL
	// (other Google Fonts, e.g. ones Elementor loads for post content, stay).
	$drop = array( '/themes/' . get_template() . '/', '/themes/' . get_stylesheet() . '/style.css', 'fonts.googleapis.com/css?family=Inter%3A300%2C400%2C500%2C600%2C700%2C800%7CPoppins' );
	foreach ( array( wp_styles(), wp_scripts() ) as $deps ) {
		foreach ( $deps->queue as $handle ) {
			if ( 'tn-style' === $handle ) {
				continue;
			}
			$src = isset( $deps->registered[ $handle ] ) ? (string) $deps->registered[ $handle ]->src : '';
			$hit = false;
			foreach ( $drop as $needle ) {
				$hit = $hit || false !== strpos( $src, $needle );
			}
			if ( $hit ) {
				$deps instanceof WP_Styles ? wp_dequeue_style( $handle ) : wp_dequeue_script( $handle );
			}
		}
	}
	// Speed: nothing on these views needs jQuery before first paint (the bookmark script is deferred), so print it in the footer.
	foreach ( array( 'jquery', 'jquery-core', 'jquery-migrate' ) as $handle ) {
		wp_scripts()->add_data( $handle, 'group', 1 );
	}
	// Listings (the static front page included) render no post content and no bookmark button:
	// drop block preset CSS (~10 KB inline) and the bookmark CSS/JS (17 KB render-blocking, plus jQuery).
	if ( ! is_singular() || is_front_page() ) {
		wp_dequeue_style( 'global-styles' );
		wp_dequeue_style( 'classic-theme-styles' );
		wp_dequeue_style( 'easy-bookmark-style' );
		wp_dequeue_script( 'easy-bookmark-script' );
	}
}, 100 );

/**
 * The static front page uses Elementor's "header_footer" template, which
 * Elementor forces through template_include. Use our front-page.php instead.
 */
add_filter( 'template_include', function ( $template ) {
	// phpcs:ignore WordPress.Security.NonceVerification -- read-only: leave Elementor's editor preview alone.
	if ( is_front_page() && ! isset( $_GET['elementor-preview'] ) ) {
		if ( is_paged() ) { // front-page.php has no pagination; /page/2/ would repeat page 1.
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return get_404_template();
		}
		$own = get_stylesheet_directory() . '/front-page.php';
		if ( file_exists( $own ) ) {
			return $own;
		}
	}
	return $template;
}, 999 );

/* ------------------------------------------------------------------ */
/* PNG -> JPG fallback                                                  */
/* Many old PNG uploads were restored as JPG with the same base name.  */
/* Serve the .jpg when the .png file is missing on disk.               */
/* ------------------------------------------------------------------ */

function tn_png_fix( $url ) {
	static $cache = array();
	if ( ! is_string( $url ) || ! preg_match( '/\.png$/i', $url ) ) {
		return $url;
	}
	if ( isset( $cache[ $url ] ) ) {
		return $cache[ $url ];
	}
	$up = wp_get_upload_dir();
	$base = preg_replace( '#^https?:#', '', $up['baseurl'] );
	$rel  = preg_replace( '#^https?:#', '', $url );
	if ( 0 !== strpos( $rel, $base ) ) {
		return $cache[ $url ] = $url;
	}
	$path = $up['basedir'] . substr( $rel, strlen( $base ) );
	$jpg  = preg_replace( '/\.png$/i', '.jpg', $path );
	$cache[ $url ] = ( ! file_exists( $path ) && file_exists( $jpg ) ) ? preg_replace( '/\.png$/i', '.jpg', $url ) : $url;
	return $cache[ $url ];
}

add_filter( 'wp_get_attachment_url', 'tn_png_fix' );
add_filter( 'wp_get_attachment_image_src', function ( $img ) {
	if ( is_array( $img ) && isset( $img[0] ) ) {
		$img[0] = tn_png_fix( $img[0] );
	}
	return $img;
} );
add_filter( 'wp_calculate_image_srcset', function ( $sources ) {
	foreach ( (array) $sources as $w => $s ) {
		$sources[ $w ]['url'] = tn_png_fix( $s['url'] );
	}
	return $sources;
} );
add_filter( 'the_content', function ( $html ) {
	return preg_replace_callback(
		'#(?<=["\'\s,])(https?:)?//[^"\'\s,]+\.png(?=["\'\s,])#i',
		function ( $m ) { return tn_png_fix( $m[0] ); },
		$html
	);
}, 20 );

/* ------------------------------------------------------------------ */
/* Template helpers                                                    */
/* ------------------------------------------------------------------ */

/** Most specific category of a post, skipping catch-all ones. */
function tn_primary_cat( $post_id = null ) {
	$cats = get_the_category( $post_id );
	foreach ( $cats as $c ) {
		if ( ! in_array( (int) $c->term_id, TN_GENERIC_CATS, true ) ) {
			return $c;
		}
	}
	// Only catch-alls: show ΕΠΙΚΑΙΡΟΤΗΤΑ, never "Uncategorized".
	foreach ( $cats as $c ) {
		if ( 1 !== (int) $c->term_id ) {
			return $c;
		}
	}
	return null;
}

function tn_kicker( $post_id = null ) {
	$c = tn_primary_cat( $post_id );
	if ( $c ) {
		printf( '<a class="tn-kicker" href="%s">%s</a>', esc_url( get_category_link( $c ) ), esc_html( $c->name ) );
	}
}

function tn_date( $post_id = null ) {
	printf(
		'<time datetime="%s">%s</time>',
		esc_attr( get_the_date( 'c', $post_id ) ),
		esc_html( get_the_date( 'j F Y', $post_id ) )
	);
}

/** Featured image, else first image in the content, else an empty frame. */
function tn_thumb( $post_id = null, $size = 'medium_large', $link = true, $eager = false ) {
	$post_id = $post_id ?: get_the_ID();
	$attrs   = array( 'alt' => '' );
	if ( $eager ) {
		$attrs['loading']       = 'eager';
		$attrs['fetchpriority'] = 'high';
		$attrs['sizes']         = '(min-width: 1025px) 760px, (min-width: 761px) 60vw, 100vw';
	} else {
		$attrs['loading'] = 'lazy'; // WordPress then adds sizes="auto", so phones fetch the small file.
	}
	if ( has_post_thumbnail( $post_id ) ) {
		$img = get_the_post_thumbnail( $post_id, $size, $attrs );
	} elseif ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', (string) get_post_field( 'post_content', $post_id ), $m ) ) {
		$img = sprintf( '<img src="%s" alt="" loading="%s">', esc_url( tn_png_fix( $m[1] ) ), $eager ? 'eager' : 'lazy' );
	} else {
		$img = '';
	}
	if ( $link ) {
		printf( '<a class="tn-thumb" href="%s" tabindex="-1" aria-hidden="true">%s</a>', esc_url( get_permalink( $post_id ) ), $img ); // phpcs:ignore WordPress.Security.EscapeOutput -- core-generated img markup.
	} else {
		echo '<div class="tn-thumb">' . $img . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

function tn_excerpt( $words = 26, $post_id = null ) {
	return wp_trim_words( wp_strip_all_tags( get_the_excerpt( $post_id ) ), $words, '…' );
}

/** Card used in grids and section leads. */
function tn_card( $args = array() ) {
	$args = wp_parse_args( $args, array( 'heading' => 'h3', 'excerpt' => 0, 'thumb' => true, 'size' => 'medium_large' ) );
	$h    = in_array( $args['heading'], array( 'h2', 'h3' ), true ) ? $args['heading'] : 'h3';
	echo '<article class="tn-card">';
	if ( $args['thumb'] ) {
		tn_thumb( null, $args['size'] );
	}
	tn_kicker();
	printf( '<%1$s><a href="%2$s">%3$s</a></%1$s>', $h, esc_url( get_permalink() ), esc_html( get_the_title() ) );
	if ( $args['excerpt'] ) {
		echo '<p class="tn-excerpt">' . esc_html( tn_excerpt( $args['excerpt'] ) ) . '</p>';
	}
	echo '<div class="tn-meta">';
	tn_date();
	echo '</div></article>';
}

/** Headline-only list item. */
function tn_list_item() {
	printf(
		'<li><h3><a href="%s">%s</a></h3><div class="tn-meta">',
		esc_url( get_permalink() ),
		esc_html( get_the_title() )
	);
	tn_date();
	echo '</div></li>';
}

/** WP_Query with sane defaults for front-page blocks. */
function tn_query( $args ) {
	return new WP_Query( wp_parse_args( $args, array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	) ) );
}

/** Primary menu: our location, else the parent's main-menu location, else top categories. */
function tn_primary_menu() {
	$args = array( 'container' => false, 'menu_class' => 'tn-menu', 'menu_id' => 'tn-menu', 'depth' => 1, 'fallback_cb' => false );
	$locs = get_nav_menu_locations();
	foreach ( array( 'tn-primary', 'primary', 'menu-1', 'main-menu', 'main', 'header' ) as $loc ) {
		if ( ! empty( $locs[ $loc ] ) && wp_get_nav_menu_object( $locs[ $loc ] ) ) {
			wp_nav_menu( $args + array( 'menu' => $locs[ $loc ] ) );
			return;
		}
	}
	echo '<ul id="tn-menu" class="tn-menu">';
	wp_list_categories( array( 'include' => TN_HOME_SECTIONS, 'orderby' => 'include', 'title_li' => '', 'depth' => 1 ) );
	echo '</ul>';
}

/** True when the post body already opens with its own media (video/embed/the same image). */
function tn_content_has_lead_media( $post_id = null ) {
	$post_id = $post_id ?: get_the_ID();
	$head    = substr( (string) get_post_field( 'post_content', $post_id ), 0, 800 );
	if ( preg_match( '/\[video|<video|<iframe|\[embed|youtube\.com|youtu\.be|vimeo\.com/i', $head ) ) {
		return true;
	}
	$thumb_id = (int) get_post_thumbnail_id( $post_id );
	if ( ! $thumb_id ) {
		return false;
	}
	$content = (string) get_post_field( 'post_content', $post_id );
	if ( preg_match( '/\bwp-image-' . $thumb_id . '\b/', $content ) ) {
		return true;
	}
	// Uploads-relative path without extension, e.g. "2026/12/photo": specific enough to avoid
	// matching short names like "1" in ordinary text, and still matches the -768x576 size variants.
	$rel  = (string) get_post_meta( $thumb_id, '_wp_attached_file', true );
	$stem = preg_replace( '/\.[a-z0-9]+$/i', '', $rel );
	return false !== strpos( $stem, '/' ) && false !== strpos( $content, $stem );
}

// Greek content: lang="el" lets CSS uppercase drop accents (ΤΕΛΕΥΤΑΙΑ, not ΤΕΛΕΥΤΑ΄ΙΑ) even if Site Language is English.
add_filter( 'language_attributes', function ( $output ) {
	// Dashboard and login screen follow Site Language: leave them alone.
	if ( is_admin() || ( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) ) {
		return $output;
	}
	return preg_replace( '/lang="[^"]*"/', 'lang="el"', $output );
} );

// Start downloading the two Literata files every Greek page needs while the stylesheet is still loading.
add_action( 'wp_head', function () {
	foreach ( array( 'greek', 'latin' ) as $subset ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_stylesheet_directory_uri() . '/fonts/literata-' . $subset . '.woff2' )
		);
	}
}, 1 );

/* ------------------------------------------------------------------ */
/* Comment form: Greek labels, no placeholders, no Website field.      */
/* ------------------------------------------------------------------ */

add_filter( 'comment_form_defaults', function ( $defaults ) {
	$user = wp_get_current_user();
	$defaults['title_reply']          = 'Γράψτε σχόλιο';
	$defaults['title_reply_to']       = 'Απάντηση σε %s';
	$defaults['cancel_reply_link']    = 'Ακύρωση';
	$defaults['label_submit']         = 'Δημοσίευση σχολίου';
	$defaults['comment_notes_before'] = '<p class="comment-notes">Το email σας δεν δημοσιεύεται. Τα πεδία με <span class="required">*</span> είναι υποχρεωτικά.</p>';
	if ( $user->exists() ) {
		$defaults['logged_in_as'] = sprintf(
			'<p class="logged-in-as">Συνδεδεμένος ως %s. <a href="%s">Αποσύνδεση</a></p>',
			esc_html( $user->display_name ),
			esc_url( wp_logout_url( get_permalink() ) )
		);
	}
	return $defaults;
}, 20 );

// Runs last, so the parent theme's placeholder versions are replaced too.
add_filter( 'comment_form_fields', function ( $fields ) {
	$c   = wp_get_current_commenter();
	$req = get_option( 'require_name_email' );
	$mark = $req ? ' <span class="required">*</span>' : '';
	$rq   = $req ? ' required' : '';

	$fields['comment'] = '<p class="comment-form-comment"><label for="comment">Σχόλιο <span class="required">*</span></label>'
		. '<textarea id="comment" name="comment" rows="5" maxlength="65525" required></textarea></p>';
	if ( isset( $fields['author'] ) ) {
		$fields['author'] = sprintf( '<p class="comment-form-author"><label for="author">Όνομα%s</label><input id="author" name="author" type="text" value="%s" maxlength="245" autocomplete="name"%s></p>', $mark, esc_attr( $c['comment_author'] ), $rq );
	}
	if ( isset( $fields['email'] ) ) {
		$fields['email'] = sprintf( '<p class="comment-form-email"><label for="email">Email%s</label><input id="email" name="email" type="email" value="%s" maxlength="100" autocomplete="email"%s></p>', $mark, esc_attr( $c['comment_author_email'] ), $rq );
	}
	if ( isset( $fields['cookies'] ) ) {
		$fields['cookies'] = '<p class="comment-form-cookies-consent"><input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes"'
			. ( empty( $c['comment_author_email'] ) ? '' : ' checked' ) . '><label for="wp-comment-cookies-consent">Αποθήκευση ονόματος και email σε αυτόν τον browser για το επόμενο σχόλιο.</label></p>';
	}
	unset( $fields['url'] ); // a Website field mostly attracts link spam
	return $fields;
}, 99 );
