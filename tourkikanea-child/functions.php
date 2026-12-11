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
	// The three crops Google asks for in article markup (Discover shows large images from 1200px wide). New uploads only.
	add_image_size( 'tn-16x9', 1200, 675, true );
	add_image_size( 'tn-4x3', 1200, 900, true );
	add_image_size( 'tn-1x1', 1200, 1200, true );
	register_nav_menus( array(
		'tn-primary' => 'Κεντρικό μενού (TourkikaNea)',
		'tn-footer'  => 'Μενού υποσέλιδου (TourkikaNea)',
	) );

	// Parent (DNews) hooks this theme does not want. Priority 20: dnews_setup adds its excerpt filter at 10.
	remove_action( 'customize_register', 'dnews_customizer_typography' );     // hardcoded Google API key, 15 s remote call per Customizer load
	remove_action( 'wp_enqueue_scripts', 'dnews_dynamic_google_fonts' );      // Inter + Poppins from Google's servers
	remove_action( 'wp_head', 'dnews_enqueue_fonts' );                        // inline font-family that would override this theme's fonts
	remove_action( 'customize_register', 'dnews_sticky_customizer_settings' ); // parent-header sticky option + a tracking-code box that strips <script>
	remove_action( 'wp_head', 'dnews_output_tracking_code_in_header' );
	remove_filter( 'get_the_excerpt', 'dnews_change_excerpt' );               // cut every excerpt at its last "["
	remove_action( 'admin_enqueue_scripts', 'dnews_custom_cmb2_scripts' );    // media library on every admin screen

	// Head clean-up: browsers draw emoji themselves; the rest only advertises the WordPress version and old editing clients.
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	add_filter( 'emoji_svg_url', '__return_false' ); // and its dns-prefetch to s.w.org
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
}, 20 );

// The DNews core plugin's "load more" endpoint is open to visitors and passes their posts_per_page straight to WP_Query:
// posts_per_page=-1 renders all ~38k posts on an uncached admin-ajax request. Only its Elementor widgets call it,
// and Elementor is not installed here. init runs before admin-ajax.php fires the handler.
add_action( 'init', function () {
	remove_action( 'wp_ajax_nopriv_back_load_more_post_ajax', 'back_load_more_post_ajax_call_back' );
	remove_action( 'wp_ajax_back_load_more_post_ajax', 'back_load_more_post_ajax_call_back' );
} );

// Let editors link to Viber chats (viber://chat?number=…); WordPress strips unknown link schemes on save.
add_filter( 'kses_allowed_protocols', function ( $protocols ) {
	$protocols[] = 'viber';
	return $protocols;
} );

// Pages (Contact, About, Terms...) take no comments or pings: no form, and bots posting straight to wp-comments-post.php are refused.
add_filter( 'comments_open', 'tn_no_page_comments', 10, 2 );
add_filter( 'pings_open', 'tn_no_page_comments', 10, 2 );
function tn_no_page_comments( $open, $post_id ) {
	return 'page' === get_post_type( $post_id ) ? false : $open;
}

// Settings → Privacy can still hold WordPress's default ID 3, which on this site is a 2010 article.
// Accept only a page there; otherwise fall back to the published page at /privacy-policy/.
add_filter( 'privacy_policy_url', function ( $url, $page_id ) {
	if ( $url && 'page' === get_post_type( $page_id ) ) {
		return $url;
	}
	$page = get_page_by_path( 'privacy-policy' );
	return $page && 'publish' === $page->post_status ? get_permalink( $page ) : '';
}, 10, 2 );

// Auto-excerpts end in "…" rather than " [&hellip;]" (the parent's filter used to strip that).
add_filter( 'excerpt_more', function () {
	return '…';
} );

/** The parent's admin CSS/JS only serve its image box on the post/page editor. */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		wp_dequeue_style( 'dnews-admin-style' );
		wp_dequeue_script( 'dnews-admin-script' );
	}
}, 100 );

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

/** True when the current page is built with Elementor (its layout comes from Elementor, not this theme). */
function tn_is_elementor_page() {
	return 'builder' === get_post_meta( get_queried_object_id(), '_elementor_edit_mode', true );
}

/** The template file WordPress will render, kept so asset choices can follow it. */
add_filter( 'template_include', function ( $template ) {
	$GLOBALS['tn_template'] = $template;
	return $template;
}, PHP_INT_MAX );

/** Views rendered entirely by this child theme's templates. */
function tn_is_own_view() {
	if ( is_page() && ! is_front_page() ) {
		// Only pages our page.php renders: not Elementor-built ones, nor plugin page templates (bookmarks list).
		$tpl = isset( $GLOBALS['tn_template'] ) ? wp_normalize_path( $GLOBALS['tn_template'] ) : '';
		return wp_normalize_path( get_stylesheet_directory() . '/page.php' ) === $tpl && ! tn_is_elementor_page();
	}
	return is_front_page() || is_home() || is_singular( 'post' ) || is_archive() || is_search() || is_404();
}

/**
 * Load the child stylesheet. On views this theme renders, drop the parent's
 * CSS/JS: it targets markup these templates no longer output.
 * Elementor pages keep the parent assets their widgets may rely on.
 */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'tn-style', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
	wp_dequeue_style( 'dnews-style' ); // the parent's second copy of this same stylesheet

	if ( ! tn_is_own_view() ) {
		return;
	}
	// Parent assets (its Inter/Poppins Google Fonts call is unhooked in after_setup_theme).
	$drop = array( '/themes/' . get_template() . '/' );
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
	// The front page has no post content and no sidebar widgets: no block CSS (~6 KB inline) either.
	if ( is_front_page() ) {
		wp_dequeue_style( 'wp-block-library' );
	}
}, 100 );
// The parent theme attaches ~3 KB of inline CSS for its old Reactheme/Elementor markup (dark-mode overrides) to some style handle;
// no template here outputs that markup, so drop any inline CSS that targets it, whatever handle carries it.
add_action( 'wp_print_styles', function () {
	$styles = wp_styles();
	foreach ( array_keys( $styles->registered ) as $handle ) {
		$after = $styles->get_data( $handle, 'after' );
		if ( ! is_array( $after ) ) {
			continue;
		}
		$keep = array_values( array_filter( $after, function ( $css ) {
			return false === strpos( (string) $css, 'reactheme' );
		} ) );
		if ( count( $keep ) !== count( $after ) ) {
			$styles->add_data( $handle, 'after', $keep );
		}
	}
}, 1 );
// WordPress enqueues block and global styles a second time from wp_footer (priority 1, then moved into <head>): drop them there too.
add_action( 'wp_footer', function () {
	if ( ! is_singular() || is_front_page() ) {
		wp_dequeue_style( 'global-styles' );
	}
	if ( is_front_page() ) {
		wp_dequeue_style( 'wp-block-library' );
	}
}, 2 );
// Start fetching a story when the pointer rests on its link (~200 ms) instead of on the click: articles open almost at once.
add_filter( 'wp_speculation_rules_configuration', function ( $config ) {
	return is_array( $config ) ? array( 'mode' => 'prefetch', 'eagerness' => 'moderate' ) : $config;
} );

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

/** Greek date from a DateTimeInterface, whatever the Site Language: "Δευτέρα, 7 Δεκεμβρίου 2026", "7 Δεκεμβρίου 2026, 14:32", "7 Δεκ". Mode "date" leaves out the current year: "7 Δεκεμβρίου". */
function tn_greek_date( $dt, $mode = 'date' ) {
	$months = array( 1 => 'Ιανουαρίου', 'Φεβρουαρίου', 'Μαρτίου', 'Απριλίου', 'Μαΐου', 'Ιουνίου', 'Ιουλίου', 'Αυγούστου', 'Σεπτεμβρίου', 'Οκτωβρίου', 'Νοεμβρίου', 'Δεκεμβρίου' );
	$short  = array( 1 => 'Ιαν', 'Φεβ', 'Μαρ', 'Απρ', 'Μαΐ', 'Ιουν', 'Ιουλ', 'Αυγ', 'Σεπ', 'Οκτ', 'Νοε', 'Δεκ' );
	$days   = array( 'Κυριακή', 'Δευτέρα', 'Τρίτη', 'Τετάρτη', 'Πέμπτη', 'Παρασκευή', 'Σάββατο' );
	$n      = (int) $dt->format( 'n' );
	if ( 'short' === $mode ) {
		return $dt->format( 'j' ) . ' ' . $short[ $n ];
	}
	$date = $dt->format( 'j' ) . ' ' . $months[ $n ] . ' ' . $dt->format( 'Y' );
	if ( 'date' === $mode && ( new DateTimeImmutable( 'now', $dt->getTimezone() ) )->format( 'Y' ) === $dt->format( 'Y' ) ) {
		return $dt->format( 'j' ) . ' ' . $months[ $n ];
	}
	if ( 'weekday' === $mode ) {
		return $days[ (int) $dt->format( 'w' ) ] . ', ' . $date;
	}
	return 'time' === $mode ? $date . ', ' . $dt->format( 'H:i' ) : $date;
}

/** Publish date. data-rel: the footer script turns dates under a day old into "πριν από 2 ώρες" (page cache safe). */
function tn_date( $post_id = null, $mode = 'date' ) {
	$dt = get_post_datetime( $post_id );
	if ( ! $dt ) {
		return;
	}
	printf( '<time datetime="%s" data-rel>%s</time>', esc_attr( $dt->format( 'c' ) ), esc_html( tn_greek_date( $dt, $mode ) ) );
}

/**
 * Where a story comes from: its Πηγή term, else (older posts) a body that opens with
 * "Μετάφραση από Γενί Σαφάκ 25/6/2026". Returns array( 'name', 'url' ) or null.
 */
function tn_source( $post_id = null ) {
	$post_id = $post_id ?: get_the_ID();
	$terms   = get_the_terms( $post_id, 'tn_source' );
	if ( is_array( $terms ) && $terms ) {
		$url = get_term_link( $terms[0] );
		return array( 'name' => $terms[0]->name, 'url' => is_wp_error( $url ) ? '' : $url );
	}
	$head = wp_html_excerpt( (string) get_post_field( 'post_content', $post_id ), 200 );
	if ( preg_match( '/^\s*Μετάφραση\s+από\s+(?:τ[ηοα]ν?\s+)?(\S.{1,40}?)\s+\d{1,2}\/\d{1,2}\/\d{2,4}/u', $head, $m ) ) {
		return array( 'name' => $m[1], 'url' => '' );
	}
	return null;
}

/**
 * Meta line under a headline: "Διεθνή νέα, Γενί Σαφάκ, 7 Δεκεμβρίου 2026".
 * The category is left out where the page or section already names it ($cat false, or its own archive).
 */
function tn_meta( $mode = 'date', $tag = 'div', $cat = true ) {
	echo '<' . $tag . ' class="tn-meta">'; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed tag names.
	$c = $cat ? tn_primary_cat() : null;
	if ( $c && ! is_category( $c->term_id ) ) {
		printf( '<a class="tn-cat" href="%s">%s</a>, ', esc_url( get_category_link( $c ) ), esc_html( $c->name ) );
	}
	$src = tn_source();
	if ( $src ) {
		echo $src['url']
			? sprintf( '<a class="tn-source" href="%s">%s</a>, ', esc_url( $src['url'] ), esc_html( $src['name'] ) )
			: sprintf( '<span class="tn-source">%s</span>, ', esc_html( $src['name'] ) );
	}
	tn_date( null, $mode );
	echo '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/** Time-first list item ("14:32 / 7 Δεκ" beside the headline): front-page wire and sidebar. */
function tn_wire_item() {
	$dt = get_post_datetime();
	echo '<li>';
	if ( $dt ) {
		printf( '<time class="tn-clock" datetime="%s">%s<span>%s</span></time>', esc_attr( $dt->format( 'c' ) ), esc_html( $dt->format( 'H:i' ) ), esc_html( tn_greek_date( $dt, 'short' ) ) );
	}
	printf( '<div><h3><a href="%s">%s</a></h3>', esc_url( get_permalink() ), esc_html( get_the_title() ) );
	$src = tn_source();
	if ( $src ) {
		printf( '<div class="tn-meta"><span class="tn-source">%s</span></div>', esc_html( $src['name'] ) );
	}
	echo '</div></li>';
}

/**
 * True when $html embeds a YouTube, Vimeo or Bunny video: its link alone on a line or in a paragraph
 * (WordPress turns that into a player), in an iframe, or in [embed]. A link inside a sentence is only a link.
 */
function tn_video_embed( $html ) {
	return (bool) preg_match(
		'~(?:(?:^|<p[^>]*>)\s*|<iframe[^>]+src=["\']|\[embed[^\]]*\])(?:https?:)?//(?:[\w-]+\.)*(?:youtube\.com|youtube-nocookie\.com|youtu\.be|vimeo\.com|mediadelivery\.net)/[^\s<>"\'\[]*\s*(?:$|</p>|["\']|\[/embed\])~im',
		(string) $html
	);
}

/** True when the post opens with a video (old video posts are a bare .mp4 URL). */
function tn_has_video( $post_id = null ) {
	return tn_is_video_head( get_post_field( 'post_content', $post_id ?: get_the_ID() ) );
}

/** The same test on a body's text: only its first 800 bytes count. */
function tn_is_video_head( $content ) {
	$head = substr( (string) $content, 0, 800 );
	return preg_match( '/\.(?:mp4|webm|m4v)\b|\[video|<video/i', $head ) || tn_video_embed( $head );
}

/**
 * IDs of the newest video posts, newest first, for the front page's video band. The database picks
 * candidates by what a video post's opening can contain; tn_is_video_head() then decides. Kept for an
 * hour, and rebuilt when a post is saved.
 */
function tn_video_ids() {
	$ids = get_transient( 'tn_videos' );
	if ( false === $ids ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB -- the condition is prepared in tn_video_where(); the result is cached in the transient.
		$rows = $wpdb->get_results( "SELECT ID, LEFT(post_content, 800) AS head FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND post_password = '' AND " . tn_video_where() . ' ORDER BY post_date DESC LIMIT 40' );
		$ids  = array();
		foreach ( (array) $rows as $row ) {
			if ( tn_is_video_head( $row->head ) ) {
				$ids[] = (int) $row->ID;
			}
		}
		$ids = array_slice( $ids, 0, 12 );
		set_transient( 'tn_videos', $ids, HOUR_IN_SECONDS );
	}
	return (array) $ids;
}
add_action( 'save_post_post', function () {
	delete_transient( 'tn_videos' );
} );

/**
 * tn_is_video_head() as a database condition, for lists too long to check post by post.
 * Checked on MariaDB 10.6 and MySQL 8.0. LEFT() counts characters where PHP counts bytes: a Greek post's
 * video link between byte 800 and character 800 passes here only.
 * shortcut: reads the opening of every post (about 38,000), fine behind the page cache; a "video" tag or a meta flag set on save is the upgrade.
 */
function tn_video_where() {
	global $wpdb;
	return $wpdb->prepare(
		"LEFT({$wpdb->posts}.post_content, 800) REGEXP %s",
		"[.](mp4|webm|m4v)|\\[video|<video|(^|[\r\n]|<p[^>]*>|\\[embed\\]|<iframe[^>]+src=.)[[:space:]]*(https?:)?//([a-z0-9-]+[.])*(youtube[.]com|youtube-nocookie[.]com|youtu[.]be|vimeo[.]com|mediadelivery[.]net)/"
	);
}

/* «Όλα τα βίντεο» at /video/: every video post, newest first, in the same list layout as a category. */

/** True on the video archive. */
function tn_is_videos() {
	return (bool) get_query_var( 'tn_videos' );
}

/** Address of the video archive, or of one of its pages. */
function tn_videos_url( $page = 1 ) {
	return home_url( user_trailingslashit( $page > 1 ? "video/page/$page" : 'video' ) );
}

/** Page number when $path is the archive's first address (/vinteo/, /vinteo/page/3/) under $base, else 0. */
function tn_old_videos_page( $path, $base = '' ) {
	return preg_match( '~^' . preg_quote( rtrim( (string) $base, '/' ), '~' ) . '/vinteo(?:/page/(\d+))?/?$~', (string) $path, $m ) ? max( 1, (int) ( $m[1] ?? 1 ) ) : 0;
}

// Version 1.18.0 published the archive at /vinteo/: links to it land on /video/ for good.
add_action( 'template_redirect', function () {
	$page = tn_old_videos_page( strtok( $_SERVER['REQUEST_URI'] ?? '', '?' ), wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( $page ) {
		wp_safe_redirect( tn_videos_url( $page ), 301 );
		exit;
	}
}, 0 );

// /video/ in sitemap.xml, dated by its newest video. The Google XML Sitemaps plugin calls this while it builds the map;
// its versions spell the two methods GetInstance/AddUrl or get_instance/add_url, so both are tried.
add_action( 'sm_buildmap', function () {
	$ids = tn_video_ids();
	if ( ! $ids || ! class_exists( 'GoogleSitemapGenerator' ) ) { // an empty archive stays out
		return;
	}
	$map = method_exists( 'GoogleSitemapGenerator', 'get_instance' ) ? GoogleSitemapGenerator::get_instance() : GoogleSitemapGenerator::GetInstance();
	$add = $map && method_exists( $map, 'add_url' ) ? 'add_url' : 'AddUrl';
	if ( $map && method_exists( $map, $add ) ) {
		$map->$add( tn_videos_url(), (int) get_post_time( 'U', true, $ids[0] ), 'daily', 0.6 );
	}
} );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'tn_videos';
	return $vars;
} );
add_filter( 'posts_where', function ( $where, $query ) {
	return $query->is_main_query() && $query->get( 'tn_videos' ) ? $where . ' AND ' . tn_video_where() : $where;
}, 10, 2 );

/** First self-hosted video file near the top of the post, or ''. YouTube/Vimeo carry their own thumbnails. */
function tn_video_file( $post ) {
	$loc = tn_video_loc( $post->post_content );
	return $loc && 'content_loc' === $loc[0] ? $loc[1] : '';
}

/** Percent-encodes what a URL may not carry raw (Greek letters, spaces): sitemaps and JSON-LD ask for escaped addresses. Already escaped parts stay. */
function tn_url_escape( $url ) {
	return preg_replace_callback( '/[^!-~]+/', function ( $m ) {
		return rawurlencode( $m[0] );
	}, $url );
}

/**
 * Where a video post's video plays, as a video sitemap wants it: array( 'content_loc', file URL ) for a
 * self-hosted file, array( 'player_loc', player URL ) for Bunny, YouTube or Vimeo, or null when the body
 * does not open with a video.
 */
function tn_video_loc( $content ) {
	$head = substr( (string) $content, 0, 800 );
	if ( ! tn_is_video_head( $head ) ) {
		return null;
	}
	if ( preg_match( '/https?:\/\/[^\s"\'<>\[\]]+\.(?:mp4|webm|m4v)\b/i', $head, $m ) ) {
		return array( 'content_loc', tn_url_escape( $m[0] ) );
	}
	if ( preg_match( '~(?:player|iframe)\.mediadelivery\.net/(?:embed|play)/(\d+)/([0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12})~i', $head, $m ) ) {
		return array( 'player_loc', "https://player.mediadelivery.net/embed/$m[1]/" . strtolower( $m[2] ) );
	}
	if ( preg_match( '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^\s"\'<>]*&(?:amp;)?)?v=|embed/|shorts/)|youtu\.be/)([\w-]{11})~i', $head, $m ) ) {
		return array( 'player_loc', "https://www.youtube.com/embed/$m[1]" );
	}
	if ( preg_match( '~vimeo\.com/(?:video/)?(\d+)~i', $head, $m ) ) {
		return array( 'player_loc', "https://player.vimeo.com/video/$m[1]" );
	}
	return null;
}

/**
 * Bunny Stream player for a video link pasted on its own line in a post (an Embed block, or a plain
 * paragraph), or ''. Accepts the embed and the play links of the Bunny panel. The iframe loads only
 * near the screen, and preload=false keeps the video itself unloaded, and unbilled, until play.
 */
function tn_bunny_embed( $url ) {
	if ( ! preg_match( '~^https?://(?:player|iframe)\.mediadelivery\.net/(?:embed|play)/(\d+)/([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})(?:[?#/]|$)~i', trim( (string) $url ), $m ) ) {
		return '';
	}
	return sprintf(
		'<iframe class="tn-bunny" src="https://player.mediadelivery.net/embed/%s/%s?preload=false&amp;responsive=true" title="Βίντεο" loading="lazy" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>',
		$m[1],
		strtolower( $m[2] )
	);
}

add_action( 'init', function () {
	wp_embed_register_handler(
		'tn_bunny',
		'#https?://(?:player|iframe)\.mediadelivery\.net/(?:embed|play)/\d+/[0-9a-f-]{36}\S*#i',
		function ( $matches, $attr, $url ) {
			return tn_bunny_embed( $url );
		}
	);
} );

/** Picture for the current post's video, the same URL in its poster and its VideoObject: the share image, else the site icon. */
function tn_video_thumb() {
	$d = tn_seo_data();
	if ( ! empty( $d['image']['url'] ) ) {
		return $d['image']['url'];
	}
	$icon = get_option( 'site_icon' ) ? wp_get_attachment_image_src( (int) get_option( 'site_icon' ), 'full' ) : false;
	return $icon ? $icon[0] : '';
}

// Google indexes a video only when it has a thumbnail: every <video> in the post being read gets a poster.
add_filter( 'the_content', function ( $html ) {
	if ( ! is_singular( 'post' ) || get_the_ID() !== get_queried_object_id() || false === stripos( $html, '<video' ) ) {
		return $html;
	}
	$thumb = tn_video_thumb();
	return $thumb ? preg_replace( '/<video\b(?![^>]*\bposter=)/i', '<video poster="' . esc_url( $thumb ) . '"', $html ) : $html;
}, 20 );

/** Featured image, else first image in the content; video posts get a play badge (and a plain frame when they have no image); otherwise nothing. */
function tn_thumb( $post_id = null, $size = 'medium_large', $link = true, $eager = false ) {
	$post_id = $post_id ?: get_the_ID();
	$attrs   = array( 'alt' => '' );
	if ( $eager ) {
		$attrs['loading']       = 'eager';
		$attrs['fetchpriority'] = 'high';
		$attrs['sizes']         = '(min-width: 1025px) 480px, (min-width: 761px) 60vw, 100vw';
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
	$class = 'tn-thumb';
	if ( tn_has_video( $post_id ) ) {
		$class .= ' tn-thumb--video';
		$img   .= '<span class="tn-play">▶︎ Βίντεο</span>';
	} elseif ( '' === $img ) {
		return;
	}
	if ( $link ) {
		printf( '<a class="%s" href="%s" tabindex="-1" aria-hidden="true">%s</a>', esc_attr( $class ), esc_url( get_permalink( $post_id ) ), $img ); // phpcs:ignore WordPress.Security.EscapeOutput -- core-generated img markup.
	} else {
		echo '<div class="' . esc_attr( $class ) . '">' . $img . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

function tn_excerpt( $words = 26, $post_id = null ) {
	return wp_trim_words( wp_strip_all_tags( get_the_excerpt( $post_id ) ), $words, '…' );
}

/** «3 λεπτά ανάγνωση»: the post's words at 200 a minute, at least one minute; '' under 40 words (a video or gallery post). */
function tn_read_time( $post_id = null ) {
	$words = preg_split( '/\s+/u', wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ?: get_the_ID() ) ), -1, PREG_SPLIT_NO_EMPTY );
	if ( count( $words ) < 40 ) {
		return '';
	}
	$m = max( 1, (int) round( count( $words ) / 200 ) );
	return $m . ( 1 === $m ? ' λεπτό' : ' λεπτά' ) . ' ανάγνωση';
}

/** Card used in grids and section leads. */
function tn_card( $args = array() ) {
	$args = wp_parse_args( $args, array( 'heading' => 'h3', 'excerpt' => 0, 'thumb' => true, 'size' => 'medium_large', 'cat' => true ) );
	$h    = in_array( $args['heading'], array( 'h2', 'h3' ), true ) ? $args['heading'] : 'h3';
	echo '<article class="tn-card">';
	if ( $args['thumb'] ) {
		tn_thumb( null, $args['size'] );
	}
	printf( '<%1$s><a href="%2$s">%3$s</a></%1$s>', $h, esc_url( get_permalink() ), esc_html( get_the_title() ) );
	if ( $args['excerpt'] ) {
		echo '<p class="tn-excerpt">' . esc_html( tn_excerpt( $args['excerpt'] ) ) . '</p>';
	}
	tn_meta( 'date', 'div', $args['cat'] );
	echo '</article>';
}

/** Headline-only list item. */
function tn_list_item( $cat = true ) {
	printf(
		'<li><h3><a href="%s">%s</a></h3>',
		esc_url( get_permalink() ),
		esc_html( get_the_title() )
	);
	tn_meta( 'date', 'div', $cat );
	echo '</li>';
}

/** The original article's address: the link in the closing «Πηγή: …» line the feed writes, or ''. */
function tn_source_link( $post_id = null ) {
	$html = (string) get_post_field( 'post_content', $post_id ?: get_the_ID() );
	return preg_match( '#Πηγή[^:<]{0,20}:\s*<a\s+href="(https?://[^"]+)"#u', $html, $m ) ? $m[1] : '';
}

/** «Τελευταία ενημέρωση 16:41» for the top bar: when the newest story went up (with its date if not today), or ''. */
function tn_last_update() {
	$ids = get_posts( array( 'numberposts' => 1, 'fields' => 'ids', 'no_found_rows' => true ) );
	$dt  = $ids ? get_post_datetime( $ids[0] ) : null;
	if ( ! $dt ) {
		return '';
	}
	$when = $dt->format( 'Y-m-d' ) === current_datetime()->format( 'Y-m-d' ) ? $dt->format( 'H:i' ) : tn_greek_date( $dt, 'short' ) . ', ' . $dt->format( 'H:i' );
	return sprintf( '<span class="tn-updated">Τελευταία ενημέρωση <time datetime="%s">%s</time></span>', esc_attr( $dt->format( 'c' ) ), esc_html( $when ) );
}

/** Language of an original headline: Turkish letters say tr, common English words say en, otherwise tr. */
function tn_title_lang( $s ) {
	if ( preg_match( '/[çğıöşüÇĞİÖŞÜ]/u', $s ) ) {
		return 'tr';
	}
	return preg_match( '/\b(the|and|of|in|to|for|over|with|on|says)\b/i', $s ) ? 'en' : 'tr';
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

/** True if a post's GMT date ('Y-m-d H:i:s') falls within the last $days days. */
function tn_is_recent( $date_gmt, $days = 30, $now = null ) {
	$d = DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', (string) $date_gmt, new DateTimeZone( 'UTC' ) );
	return $d && $d->getTimestamp() > ( null === $now ? time() : $now ) - $days * 86400;
}

/** Primary menu: our location, else the parent's main-menu location, else top categories. */
// A category item in any menu carries its category's description, and a plugin prints it beside the name.
add_filter( 'wp_nav_menu_objects', function ( $items ) {
	foreach ( $items as $item ) {
		$item->description = '';
	}
	return $items;
} );

function tn_primary_menu() {
	// «Βίντεο» closes the menu whatever its source; it has no page or category for Appearance → Menus to offer.
	$videos = sprintf( '<li class="menu-item%s"><a href="%s">ΒΙΝΤΕΟ</a></li>', tn_is_videos() ? ' current-menu-item' : '', esc_url( tn_videos_url() ) ); // capitals, as the sections are typed in the menu
	$args   = array( 'container' => false, 'menu_class' => 'tn-menu', 'menu_id' => 'tn-menu', 'depth' => 1, 'fallback_cb' => false, 'items_wrap' => '<ul id="%1$s" class="%2$s">%3$s' . str_replace( '%', '%%', $videos ) . '</ul>' ); // items_wrap is a sprintf format
	$locs = get_nav_menu_locations();
	foreach ( array( 'tn-primary', 'primary', 'menu-1', 'main-menu', 'main', 'header' ) as $loc ) {
		if ( ! empty( $locs[ $loc ] ) && wp_get_nav_menu_object( $locs[ $loc ] ) ) {
			// a top-level section link gets its dropdown of newest stories
			$drop = function ( $html, $item, $depth ) {
				return 0 === $depth && 'category' === $item->object ? $html . tn_drop_html( (int) $item->object_id, $item->url ) : $html;
			};
			add_filter( 'walker_nav_menu_start_el', $drop, 20, 3 );
			wp_nav_menu( $args + array( 'menu' => $locs[ $loc ] ) );
			remove_filter( 'walker_nav_menu_start_el', $drop, 20 );
			return;
		}
	}
	echo '<ul id="tn-menu" class="tn-menu">';
	wp_list_categories( array( 'include' => TN_HOME_SECTIONS, 'orderby' => 'include', 'title_li' => '', 'depth' => 1 ) );
	echo $videos . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built above, URL escaped
}

/** IDs of a category's three newest stories, for its dropdown in the menu; cached until a story in it is saved. */
function tn_drop_ids( $cat ) {
	$ids = get_transient( 'tn_drop_' . $cat );
	if ( false === $ids ) {
		$ids = get_posts( array( 'cat' => $cat, 'posts_per_page' => 3, 'fields' => 'ids', 'no_found_rows' => true ) );
		set_transient( 'tn_drop_' . $cat, $ids, HOUR_IN_SECONDS );
	}
	return (array) $ids;
}
add_action( 'save_post_post', function ( $post_id ) {
	foreach ( wp_get_post_categories( $post_id ) as $cat ) {
		delete_transient( 'tn_drop_' . $cat );
	}
} );

/** A section's dropdown under its menu link: its three newest stories and «Όλη η ενότητα»; '' when it has none. */
function tn_drop_html( $cat, $url ) {
	$out = '';
	foreach ( tn_drop_ids( $cat ) as $id ) {
		$dt   = get_post_datetime( $id );
		$url  = esc_url( get_permalink( $id ) );
		$img  = get_the_post_thumbnail( $id, 'medium', array( 'loading' => 'lazy', 'alt' => '', 'sizes' => '96px' ) ); // lazy: loads only when the dropdown is first shown
		$out .= sprintf(
			'<li>%s<div><a href="%s">%s</a>%s</div></li>',
			$img ? '<a class="tn-drop-img" href="' . $url . '" tabindex="-1" aria-hidden="true">' . $img . '</a>' : '',
			$url,
			esc_html( get_the_title( $id ) ),
			$dt ? '<time datetime="' . esc_attr( $dt->format( 'c' ) ) . '">' . esc_html( tn_greek_date( $dt, 'short' ) ) . '</time>' : ''
		);
	}
	return $out ? sprintf( '<div class="tn-drop"><ul>%s</ul><a class="tn-drop-all" href="%s">Όλη η ενότητα</a></div>', $out, esc_url( $url ) ) : '';
}

/** Link to a published page by its address (e.g. 'contact'), or '' when there is none. */
function tn_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	return $page && 'publish' === $page->post_status ? get_permalink( $page ) : '';
}

/** True when the post body already opens with its own media (video/embed/the same image). */
function tn_content_has_lead_media( $post_id = null ) {
	$post_id = $post_id ?: get_the_ID();
	$head    = substr( (string) get_post_field( 'post_content', $post_id ), 0, 800 );
	if ( preg_match( '/\[video|<video|<iframe|\[embed/i', $head ) || tn_video_embed( $head ) ) {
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

// Greek content: lang="el" gives Greek hyphenation and screen-reader voice even if Site Language is English.
add_filter( 'language_attributes', function ( $output ) {
	// Dashboard and login screen follow Site Language: leave them alone.
	if ( is_admin() || ( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) ) {
		return $output;
	}
	return preg_replace( '/lang="[^"]*"/', 'lang="el"', $output );
} );

// Start downloading the four font files every Greek page needs (Piazzolla and Inter, Greek and the ASCII/punctuation Latin) while the stylesheet is still loading.
add_action( 'wp_head', function () {
	foreach ( array( 'piazzolla-greek', 'piazzolla-latin', 'inter-greek', 'inter-latin' ) as $file ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_stylesheet_directory_uri() . '/fonts/' . $file . '.woff2' )
		);
	}
}, 1 );

/* ------------------------------------------------------------------ */
/* One comment, in Greek (wp_list_comments callback, comments.php).    */
/* The author's name is plain text: link spam gets no link out of it.  */
/* ------------------------------------------------------------------ */

function tn_comment( $comment, $args, $depth ) {
	$dt = get_comment_date( DATE_ATOM, $comment );
	?>
	<li id="comment-<?php comment_ID(); ?>" <?php comment_class( empty( $args['has_children'] ) ? '' : 'parent', $comment ); ?>>
		<article id="div-comment-<?php comment_ID(); ?>" class="comment-body">
			<footer class="comment-meta">
				<b class="fn"><?php echo esc_html( get_comment_author( $comment ) ); ?></b>
				<a class="tn-meta" href="<?php echo esc_url( get_comment_link( $comment ) ); ?>"><time datetime="<?php echo esc_attr( $dt ); ?>"><?php echo esc_html( tn_greek_date( new DateTimeImmutable( $dt ), 'time' ) ); ?></time></a>
			</footer>
			<?php if ( '0' === (string) $comment->comment_approved ) : ?>
				<p class="tn-meta">Το σχόλιό σας περιμένει έγκριση.</p>
			<?php endif; ?>
			<div class="comment-content"><?php comment_text( $comment ); ?></div>
			<?php
			comment_reply_link( array_merge( $args, array(
				'depth'         => $depth,
				'add_below'     => 'div-comment', // the reply form opens right under this comment
				'reply_text'    => 'Απάντηση',
				'reply_to_text' => 'Απάντηση σε %s',
				'before'        => '<div class="reply">',
				'after'         => '</div>',
			) ) );
			?>
		</article>
	<?php // </li> is closed by the walker.
}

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

/* ------------------------------------------------------------------ */
/* Source (Πηγή) and original Turkish headline                         */
/* ------------------------------------------------------------------ */

add_action( 'init', function () {
	register_taxonomy( 'tn_source', 'post', array(
		'labels'            => array(
			'name'          => 'Πηγές',
			'singular_name' => 'Πηγή',
			'menu_name'     => 'Πηγές',
			'all_items'     => 'Όλες οι πηγές',
			'add_new_item'  => 'Νέα πηγή',
			'search_items'  => 'Αναζήτηση πηγών',
			'not_found'     => 'Δεν βρέθηκαν πηγές.',
		),
		'public'            => true,
		'hierarchical'      => false,
		'show_in_rest'      => true, // panel in the block editor
		'show_admin_column' => true,
		'rewrite'           => array( 'slug' => 'pigi' ),
	) );
	register_post_meta( 'post', 'tn_original_title', array(
		'type'              => 'string',
		'single'            => true,
		'show_in_rest'      => true,
		'sanitize_callback' => 'sanitize_text_field',
		'auth_callback'     => function () { return current_user_can( 'edit_posts' ); },
	) );
	// New /pigi/ URLs need the rewrite rules rebuilt once after this version is installed.
	add_rewrite_rule( '^video/?$', 'index.php?tn_videos=1', 'top' );
	add_rewrite_rule( '^video/page/(\d+)/?$', 'index.php?tn_videos=1&paged=$matches[1]', 'top' );
	// New /pigi/ and /video/ URLs need the rewrite rules rebuilt once after the version that adds them is installed.
	if ( get_option( 'tn_rewrite_version' ) !== 'video-1' ) {
		flush_rewrite_rules( false );
		update_option( 'tn_rewrite_version', 'video-1' );
	}
} );

add_action( 'add_meta_boxes_post', function () {
	add_meta_box( 'tn-original-title', 'Πρωτότυπος τίτλος', function ( $post ) {
		wp_nonce_field( 'tn_original_title', 'tn_original_title_nonce' );
		printf(
			'<input type="text" name="tn_original_title" value="%s" lang="tr" style="width:100%%"><p class="description">Ο τίτλος του τουρκικού άρθρου. Εμφανίζεται κάτω από τον τίτλο.</p>',
			esc_attr( get_post_meta( $post->ID, 'tn_original_title', true ) )
		);
	}, null, 'side' );
} );

add_action( 'save_post_post', function ( $post_id ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! isset( $_POST['tn_original_title_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['tn_original_title_nonce'] ) ), 'tn_original_title' )
		|| ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$value = isset( $_POST['tn_original_title'] ) ? sanitize_text_field( wp_unslash( $_POST['tn_original_title'] ) ) : '';
	if ( '' === $value ) {
		delete_post_meta( $post_id, 'tn_original_title' );
	} else {
		update_post_meta( $post_id, 'tn_original_title', $value );
	}
} );

/** Headline quotes as Greek guillemets on the front end: "λέξη", “λέξη”, ¨λέξη¨ -> «λέξη». Runs after wptexturize. */
function tn_guillemets( $title ) {
	$open  = '(?:&#8220;|&#8222;|&quot;|&#034;|[“„"¨])';
	$close = '(?:&#8221;|&#8220;|&quot;|&#034;|[”“"¨])';
	return preg_replace( '/' . $open . '\s*([^"“”„¨]+?)\s*' . $close . '/u', '«$1»', $title );
}
add_filter( 'the_title', function ( $title ) {
	return is_admin() ? $title : tn_guillemets( $title );
}, 20 );

/* ------------------------------------------------------------------ */
/* SEO: description, Open Graph / Twitter, JSON-LD, archive canonical.  */
/* Stands down when an SEO plugin (Yoast, Rank Math, SEOPress, AIOSEO) */
/* is active, so tags are never printed twice.                          */
/* ------------------------------------------------------------------ */

function tn_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' );
}

/**
 * Plain text for a description: no URLs (video posts are often a bare .mp4 link),
 * no leading source line ("Μετάφραση από Γενί Σαφάκ 25/6/2026", "ΜΕΤΑΦΡΑΣΗ", "Κείμενο του ιστολόγιου 3/7/2026"),
 * cut at a word near 155 characters.
 */
function tn_seo_text( $text, $max = 155 ) {
	$text = html_entity_decode( wp_strip_all_tags( strip_shortcodes( (string) $text ) ), ENT_QUOTES, 'UTF-8' );
	$text = preg_replace( '#\bhttps?://\S+#u', ' ', $text );
	$text = preg_replace( '/\s+/u', ' ', $text );
	$text = preg_replace( '/^\s*(?:Μετάφραση\s+από\s+.{2,40}?\s+\d{1,2}\/\d{1,2}\/\d{2,4}|ΜΕΤΑΦΡΑΣΗ|Κείμενο\s+του\s+ιστολ[οό]γ[ιί]ου\s+\d{1,2}\/\d{1,2}\/\d{2,4})\s*/u', '', $text );
	$text = trim( $text );
	if ( mb_strlen( $text ) > $max ) {
		$cut  = mb_substr( $text, 0, $max );
		$text = rtrim( preg_replace( '/\s+\S*$/u', '', $cut ), " ,.;:-–" ) . '…';
	}
	return $text;
}

/** Description, image and type for the current view, or null where none is set. */
function tn_seo_data() {
	$home_desc = 'Μεταφράσεις από τον τουρκικό Τύπο για την Ελλάδα, την Κύπρο, τη Θράκη και τα ελληνοτουρκικά, κάθε μέρα.';
	if ( tn_is_videos() ) {
		return array( 'title' => 'Βίντεο', 'desc' => 'Βίντεο από την τουρκική τηλεόραση και τον τουρκικό Τύπο για την Ελλάδα, την Κύπρο και τα ελληνοτουρκικά.', 'url' => tn_videos_url( max( 1, (int) get_query_var( 'paged' ) ) ), 'type' => 'website', 'image' => null );
	}
	if ( is_front_page() || is_home() ) {
		return array( 'title' => get_bloginfo( 'name' ), 'desc' => $home_desc, 'url' => home_url( '/' ), 'type' => 'website', 'image' => null );
	}
	if ( is_singular() ) {
		$post  = get_queried_object();
		$title = html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' );
		$desc  = tn_seo_text( has_excerpt( $post ) ? $post->post_excerpt : $post->post_content );
		$image = null;
		$share = null;
		if ( has_post_thumbnail( $post ) ) {
			$thumb_id = get_post_thumbnail_id( $post );
			$src      = wp_get_attachment_image_src( $thumb_id, 'large' );
			if ( $src ) {
				$image = array( 'url' => $src[0], 'width' => $src[1], 'height' => $src[2] );
			}
			// Shares and Discover want 1200px: the 16:9 crop, else the full-size file.
			$big = wp_get_attachment_image_src( $thumb_id, 'tn-16x9' );
			$big = $big && ! empty( $big[3] ) ? $big : wp_get_attachment_image_src( $thumb_id, 'full' );
			if ( $big ) {
				$share = array( 'url' => $big[0], 'width' => $big[1], 'height' => $big[2] );
			}
		} elseif ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $post->post_content, $m ) ) {
			$image = array( 'url' => tn_png_fix( $m[1] ) );
		}
		return array(
			'title' => $title,
			'desc'  => '' !== $desc ? $desc : $title,
			'url'   => get_permalink( $post ),
			'type'  => 'post' === $post->post_type ? 'article' : 'website',
			'image' => $image,
			'share' => $share ? $share : $image,
			'post'  => $post,
		);
	}
	if ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		$desc = tn_seo_text( term_description( $term ) );
		$page = max( 1, (int) get_query_var( 'paged' ) );
		$url  = get_term_link( $term );
		// Built from the term link, so tracking parameters (?utm_…, ?fbclid) never reach the canonical.
		// shortcut: assumes pretty permalinks (/page/N/), which the site uses.
		$url = is_wp_error( $url ) ? home_url( '/' ) : ( $page > 1 ? user_trailingslashit( trailingslashit( $url ) . 'page/' . $page ) : $url );
		return array(
			'title' => $term->name,
			'desc'  => '' !== $desc ? $desc : sprintf( 'Ειδήσεις και μεταφράσεις από τον τουρκικό Τύπο: %s.', $term->name ),
			'url'   => $url,
			'type'  => 'website',
			'image' => null,
		);
	}
	return null;
}

add_action( 'wp_head', function () {
	if ( tn_seo_plugin_active() || is_admin() ) {
		return;
	}
	$d = tn_seo_data();
	if ( ! $d ) {
		return;
	}
	$out = array();
	$out[] = sprintf( '<meta name="description" content="%s">', esc_attr( $d['desc'] ) );
	if ( is_category() || is_tag() || is_tax() || tn_is_videos() ) { // core prints a canonical only on single pages
		$out[] = sprintf( '<link rel="canonical" href="%s">', esc_url( $d['url'] ) );
	}
	$og = array(
		'og:locale'      => 'el_GR',
		'og:site_name'   => get_bloginfo( 'name' ),
		'og:type'        => $d['type'],
		'og:title'       => $d['title'],
		'og:description' => $d['desc'],
		'og:url'         => $d['url'],
	);
	if ( ! empty( $d['share'] ) ) {
		$d['image'] = $d['share'];
	}
	if ( ! $d['image'] && get_option( 'site_icon' ) ) { // shares without a picture still show the site's icon
		$icon = wp_get_attachment_image_src( (int) get_option( 'site_icon' ), 'full' );
		if ( $icon ) {
			$d['image'] = array( 'url' => $icon[0], 'width' => $icon[1], 'height' => $icon[2], 'fallback' => true );
		}
	}
	if ( $d['image'] ) {
		$og['og:image'] = $d['image']['url'];
		if ( isset( $d['image']['width'] ) ) {
			$og['og:image:width']  = $d['image']['width'];
			$og['og:image:height'] = $d['image']['height'];
		}
	}
	if ( isset( $d['post'] ) && 'article' === $d['type'] ) {
		$og['article:published_time'] = get_post_time( 'c', true, $d['post'] );
		$og['article:modified_time']  = get_post_modified_time( 'c', true, $d['post'] );
		$cat = tn_primary_cat( $d['post']->ID );
		if ( $cat ) {
			$og['article:section'] = $cat->name;
		}
	}
	foreach ( $og as $prop => $val ) {
		$out[] = sprintf( '<meta property="%s" content="%s">', esc_attr( $prop ), esc_attr( $val ) );
	}
	$out[] = sprintf( '<meta name="twitter:card" content="%s">', $d['image'] && empty( $d['image']['fallback'] ) ? 'summary_large_image' : 'summary' );

	// JSON-LD: the publisher on every view, the article on posts (Top Stories / Discover eligibility).
	$logo_id   = (int) get_theme_mod( 'custom_logo' ) ?: (int) get_option( 'site_icon' );
	$logo      = $logo_id ? wp_get_attachment_image_src( $logo_id, 'full' ) : false;
	$publisher = array( '@type' => 'NewsMediaOrganization', '@id' => home_url( '/#publisher' ), 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ) );
	if ( $logo ) {
		$publisher['logo'] = array( '@type' => 'ImageObject', 'url' => $logo[0], 'width' => $logo[1], 'height' => $logo[2] );
	}
	// Who stands behind the site: Google News and Discover weigh these. The page's sections carry the anchors.
	$policy = tn_page_url( 'deontologia' );
	if ( $policy ) {
		$publisher['publishingPrinciples'] = $policy;
		$publisher['correctionsPolicy']    = $policy . '#diorthoseis';
		$publisher['ownershipFundingInfo'] = $policy . '#idioktisia';
	}
	$same = array();
	foreach ( tn_follow_links() as $key => $link ) {
		if ( 'newsletter' !== $key && 0 === strpos( $link[1], 'http' ) ) {
			$same[] = $link[1];
		}
	}
	if ( $same ) {
		$publisher['sameAs'] = $same;
	}
	$graph = array( $publisher );
	$crumbs = tn_breadcrumbs();
	if ( count( $crumbs ) > 1 ) {
		$items = array();
		foreach ( $crumbs as $i => $c ) {
			$items[] = array_filter( array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1] ) );
		}
		$graph[] = array( '@type' => 'BreadcrumbList', 'itemListElement' => $items );
	}
	if ( is_front_page() ) {
		$graph[] = array( '@type' => 'WebSite', '@id' => home_url( '/#website' ), 'url' => home_url( '/' ), 'name' => get_bloginfo( 'name' ), 'inLanguage' => 'el', 'publisher' => array( '@id' => home_url( '/#publisher' ) ) );
	}
	if ( isset( $d['post'] ) && 'article' === $d['type'] ) {
		$post    = $d['post'];
		$article = array(
			'@type'            => 'NewsArticle',
			'headline'         => mb_substr( $d['title'], 0, 110 ),
			'description'      => $d['desc'],
			'datePublished'    => get_post_time( 'c', true, $post ),
			'dateModified'     => get_post_modified_time( 'c', true, $post ),
			'mainEntityOfPage' => $d['url'],
			'inLanguage'       => 'el',
			'author'           => array( '@type' => 'Organization', 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ) ),
			'publisher'        => array( '@id' => home_url( '/#publisher' ) ),
		);
		if ( has_post_thumbnail( $post ) ) {
			$article['image'] = tn_schema_images( get_post_thumbnail_id( $post ) );
		} elseif ( $d['image'] && empty( $d['image']['fallback'] ) ) {
			$article['image'] = array( $d['image']['url'] );
		}
		$live = (string) get_post_meta( $post->ID, 'tn_live', true );
		if ( '' !== $live && isset( TN_LIVE[ $live ] ) ) {
			$article['@type']             = 'LiveBlogPosting';
			$article['coverageStartTime'] = $article['datePublished'];
			if ( 'ended' === $live ) {
				$article['coverageEndTime'] = $article['dateModified'];
			}
			$start = get_post_datetime( $post );
			$last = get_post_datetime( $post, 'modified' );
			foreach ( $start ? tn_live_updates( $post->post_content, $start, $last ? $last : null ) : array() as $u ) {
				$article['liveBlogUpdate'][] = array( '@type' => 'BlogPosting', 'headline' => mb_substr( $u['headline'], 0, 110 ), 'datePublished' => $u['time']->format( 'c' ) );
			}
		}
		$cat = tn_primary_cat( $post->ID );
		if ( $cat ) {
			$article['articleSection'] = $cat->name;
		}
		$src = tn_source( $post->ID );
		if ( $src ) {
			$article['isBasedOn'] = array( '@type' => 'CreativeWork', 'publisher' => array( '@type' => 'Organization', 'name' => $src['name'] ) );
		}
		$graph[] = $article;
		// The post's video, a file or a Bunny, YouTube or Vimeo player: Search Console reports "No thumbnail URL provided" without this.
		$video = tn_video_loc( $post->post_content );
		$thumb = $video ? tn_video_thumb() : '';
		if ( $thumb ) {
			$graph[] = array(
				'@type'        => 'VideoObject',
				'name'         => $article['headline'],
				'description'  => $d['desc'],
				'thumbnailUrl' => array( $thumb ),
				'uploadDate'   => $article['datePublished'],
				( 'content_loc' === $video[0] ? 'contentUrl' : 'embedUrl' ) => $video[1],
			);
		}
	}
	$out[] = '<script type="application/ld+json">' . tn_json_ld( $graph ) . '</script>';
	echo implode( "\n", $out ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- each part escaped above.
}, 5 );

/** The graph as JSON for a <script> tag. JSON_HEX_TAG: a "</script>" written in an article can never close the tag. */
function tn_json_ld( array $graph ) {
	return wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );
}

// Archive headings and titles carry the name alone: no "Κατηγορία:" or "Category:" in front.
add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );

// Homepage <title>:"TOURKIKANEA.GR – Ο τουρκικός Τύπος στα ελληνικά" (46 characters) instead of the 104-character tagline.
add_filter( 'document_title_parts', function ( $parts ) {
	if ( tn_seo_plugin_active() ) {
		return $parts;
	}
	if ( tn_is_videos() ) {
		$parts['title'] = 'Βίντεο';
	}
	if ( isset( $parts['page'] ) ) { // "Σελίδα 2", not "Page 2", whatever the Site Language
		$parts['page'] = 'Σελίδα ' . max( (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
	}
	if ( is_front_page() ) {
		$parts['tagline'] = 'Ο τουρκικός Τύπος στα ελληνικά';
	} elseif ( is_singular() && isset( $parts['title'] ) ) {
		$parts['title'] = tn_guillemets( $parts['title'] ); // same «» as the headline on the page
	}
	return $parts;
} );

/* ------------------------------------------------------------------ */
/* Google AdSense: IDs in Customizer → Διαφημίσεις (AdSense).           */
/* Nothing loads until the publisher ID is filled in. The consent     */
/* message for EU visitors comes from AdSense (Privacy & messaging).  */
/* ------------------------------------------------------------------ */

/** Ad places and their Customizer labels. */
const TN_AD_SLOTS = array(
	'article' => 'Μέσα στο άρθρο (μετά την 3η παράγραφο)',
	'after'   => 'Κάτω από το άρθρο',
	'sidebar' => 'Πλαϊνή στήλη',
);

/** "ca-pub-…" from whatever the editor pasted (pub-…, ca-pub-…, the whole ads.txt line), or ''. */
function tn_ads_client() {
	return preg_match( '/pub-(\d{10,20})/', (string) get_theme_mod( 'tn_ads_client' ), $m ) ? 'ca-pub-' . $m[1] : '';
}

/**
 * Ad unit ID (10 digits) from whatever was pasted: the ID, the whole ad code, or the publisher and
 * unit IDs run together. The unit ID is the data-ad-slot value, else the last 10 digits.
 */
function tn_ads_slot_id( $v ) {
	if ( preg_match( '/data-ad-slot\s*=\s*["\']?(\d+)/', (string) $v, $m ) ) {
		return $m[1];
	}
	return substr( preg_replace( '/\D/', '', (string) $v ), -10 );
}

add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_section( 'tn_ads', array(
		'title'       => 'Διαφημίσεις (AdSense)',
		'description' => 'Από το AdSense: Λογαριασμός → Πληροφορίες λογαριασμού (αναγνωριστικό εκδότη) και Διαφημίσεις → Ανά μονάδα διαφήμισης (αναγνωριστικό μονάδας). Κενό πεδίο: δεν εμφανίζεται διαφήμιση εκεί.',
		'priority'    => 160,
	) );
	$wp_customize->add_setting( 'tn_ads_client', array( 'sanitize_callback' => function ( $v ) {
		return preg_match( '/pub-(\d{10,20})/', $v, $m ) ? 'ca-pub-' . $m[1] : '';
	} ) );
	$wp_customize->add_control( 'tn_ads_client', array( 'section' => 'tn_ads', 'label' => 'Αναγνωριστικό εκδότη (ca-pub-…)' ) );
	foreach ( TN_AD_SLOTS as $key => $label ) {
		$wp_customize->add_setting( "tn_ads_slot_$key", array( 'sanitize_callback' => 'tn_ads_slot_id' ) );
		$wp_customize->add_control( "tn_ads_slot_$key", array( 'section' => 'tn_ads', 'label' => $label ) );
	}
} );

/** One responsive display ad, or '' when AdSense or this place is not set up. */
function tn_ad( $key ) {
	$client = tn_ads_client();
	$slot   = tn_ads_slot_id( get_theme_mod( "tn_ads_slot_$key" ) ); // also repairs values saved before this check existed
	if ( ! $client || ! $slot ) {
		return '';
	}
	return sprintf(
		'<aside class="tn-ad tn-ad-%1$s" aria-label="Διαφήμιση"><p class="tn-ad-label">Διαφήμιση</p><ins class="adsbygoogle" style="display:block" data-ad-client="%2$s" data-ad-slot="%3$s" data-ad-format="auto" data-full-width-responsive="true"></ins><script>(adsbygoogle = window.adsbygoogle || []).push({});</script></aside>',
		esc_attr( $key ),
		esc_attr( $client ),
		esc_attr( $slot )
	);
}

/** Site Kit's AdSense module already prints adsbygoogle.js (with its own query string, so a second copy would download twice). */
function tn_sitekit_adsense_on() {
	$mods = (array) get_option( 'googlesitekit_active_modules', array() );
	$set  = (array) get_option( 'googlesitekit_adsense_settings', array() );
	return in_array( 'adsense', $mods, true ) && ! empty( $set['useSnippet'] ) && ( ! empty( $set['clientID'] ) || ! empty( $set['accountID'] ) );
}

add_action( 'wp_head', function () {
	$client = tn_ads_client();
	if ( $client && ! is_customize_preview() && ! tn_sitekit_adsense_on() ) {
		printf( '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=%s" crossorigin="anonymous"></script>' . "\n", esc_attr( $client ) );
	}
}, 5 );

/**
 * Put $insert after the $n-th paragraph of the article body, counting only top-level ones:
 * a paragraph inside an embedded tweet, quote, list or table is never split. Short articles are left alone.
 */
function tn_after_paragraph( $html, $insert, $n = 3 ) {
	preg_match_all( '#<(/?)(blockquote|div|figure|table|ul|ol|iframe|aside|section)\b[^>]*>|</p>#i', $html, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
	$depth = 0;
	$seen  = 0;
	$at    = null;
	foreach ( $m as $tag ) {
		if ( '</p>' === strtolower( $tag[0][0] ) ) {
			if ( 0 === $depth && ++$seen === $n ) {
				$at = $tag[0][1] + 4;
			}
		} else {
			$depth = max( 0, $depth + ( '/' === $tag[1][0] ? -1 : 1 ) );
		}
	}
	// Never right before a heading: step back into the story above it (such as before «Τι σημαίνει για την Ελλάδα»), or leave the article alone.
	if ( null !== $at && preg_match( '#^\s*<h[1-6]\b#i', substr( $html, $at ) ) ) {
		return $n > 2 ? tn_after_paragraph( $html, $insert, $n - 1 ) : $html;
	}
	// Needs at least two more paragraphs below the ad, so it never sits at the very end.
	return null !== $at && $seen >= $n + 2 ? substr( $html, 0, $at ) . $insert . substr( $html, $at ) : $html;
}

add_filter( 'the_content', function ( $html ) {
	if ( is_singular( 'post' ) && in_the_loop() && is_main_query() ) {
		// «Διαβάστε επίσης» after the 5th paragraph, then the ad after the 3rd (asides are not counted as paragraphs).
		$also = tn_read_also( get_the_ID() );
		if ( $also ) {
			$html = tn_after_paragraph( $html, $also, 5 );
		}
		$ad = tn_ad( 'article' );
		if ( $ad ) {
			$html = tn_after_paragraph( $html, $ad );
		}
	}
	return $html;
}, 30 );

// ads.txt at the site root, written from the publisher ID (a real ads.txt file on the server takes precedence).
add_action( 'template_redirect', function () {
	$path = wp_parse_url( home_url( '/ads.txt' ), PHP_URL_PATH );
	if ( strtok( $_SERVER['REQUEST_URI'] ?? '', '?' ) !== $path || ! tn_ads_client() ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return;
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo 'google.com, ' . esc_html( substr( tn_ads_client(), 3 ) ) . ", DIRECT, f08c47fec0942fa0\n";
	exit;
}, 0 );

/* ------------------------------------------------------------------ */
/* Search engines: date archives out of the index, Google News sitemap. */
/* ------------------------------------------------------------------ */

// Date archives (/2025/, /2025/06/) repeat the same articles as the categories: crawl them, do not index them.
add_filter( 'wp_robots', function ( $robots ) {
	if ( is_date() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
} );

/**
 * <video:video> for a video post in /news.xml, or '' for other posts. Google asks for a picture, a title,
 * a description and where the video plays; the picture is the featured image, else the site icon.
 */
function tn_video_xml( $post, $title, $date ) {
	$loc   = tn_video_loc( $post->post_content );
	$thumb = $loc ? ( get_the_post_thumbnail_url( $post, 'large' ) ?: get_site_icon_url() ) : '';
	if ( ! $thumb ) {
		return '';
	}
	$desc = tn_seo_text( has_excerpt( $post ) ? $post->post_excerpt : $post->post_content, 2000 );
	return sprintf(
		'<video:video><video:thumbnail_loc>%1$s</video:thumbnail_loc><video:title>%2$s</video:title><video:description>%3$s</video:description><video:%4$s>%5$s</video:%4$s><video:publication_date>%6$s</video:publication_date></video:video>',
		esc_xml( $thumb ),
		esc_xml( $title ),
		esc_xml( '' !== $desc ? $desc : $title ),
		$loc[0],
		esc_xml( $loc[1] ),
		esc_xml( $date )
	);
}

// Google News sitemap at /news.xml: articles of the last two days, the only ones Google News reads.
// Video posts also carry <video:video>, so Google can list their videos.
// Not under a "sitemap" name, which the Google XML Sitemaps plugin claims for itself.
add_action( 'template_redirect', function () {
	if ( strtok( $_SERVER['REQUEST_URI'] ?? '', '?' ) !== wp_parse_url( home_url( '/news.xml' ), PHP_URL_PATH ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return;
	}
	$posts = get_posts( array(
		'posts_per_page'         => 1000,
		'date_query'             => array( array( 'after' => '2 days ago' ) ),
		'no_found_rows'          => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
	) );
	status_header( 200 );
	header( 'Content-Type: application/xml; charset=utf-8' );
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">' . "\n";
	$name = esc_xml( get_bloginfo( 'name' ) );
	foreach ( $posts as $post ) {
		$title = html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' );
		$date  = get_post_time( DATE_W3C, true, $post );
		printf(
			'<url><loc>%s</loc><news:news><news:publication><news:name>%s</news:name><news:language>el</news:language></news:publication><news:publication_date>%s</news:publication_date><news:title>%s</news:title></news:news>%s</url>' . "\n",
			esc_xml( get_permalink( $post ) ),
			$name, // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
			esc_xml( $date ),
			esc_xml( $title ),
			tn_video_xml( $post, $title, $date ) // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in tn_video_xml()
		);
	}
	echo '</urlset>';
	exit;
}, 0 );

/* ------------------------------------------------------------------ */
/* Breadcrumbs: Home → category path → article. Visible above the     */
/* headline, and as BreadcrumbList for search results.                */
/* ------------------------------------------------------------------ */

/** array( name, url ) pairs for the current view; the current page itself has url ''. Empty where there is no trail. */
function tn_breadcrumbs() {
	if ( is_singular( 'post' ) ) {
		$term = tn_primary_cat( get_queried_object_id() );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
	} else {
		return array();
	}
	$crumbs = array( array( 'Αρχική', home_url( '/' ) ) );
	if ( $term instanceof WP_Term ) {
		foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $id ) {
			$t   = get_term( $id, $term->taxonomy );
			$url = $t instanceof WP_Term ? get_term_link( $t ) : '';
			if ( $url && ! is_wp_error( $url ) ) {
				$crumbs[] = array( $t->name, $url );
			}
		}
		$url      = is_singular() ? get_term_link( $term ) : '';
		$crumbs[] = array( $term->name, is_wp_error( $url ) ? '' : $url );
	}
	if ( is_singular() ) {
		$crumbs[] = array( html_entity_decode( wp_strip_all_tags( get_the_title( get_queried_object_id() ) ), ENT_QUOTES, 'UTF-8' ), '' );
	}
	return $crumbs;
}

/** The trail without the current page (its title is the h1 right below); nothing when only "Αρχική" would remain. */
function tn_breadcrumb_nav() {
	$crumbs = array_slice( tn_breadcrumbs(), 0, -1 );
	if ( count( $crumbs ) < 2 ) {
		return;
	}
	echo '<nav class="tn-crumbs" aria-label="Διαδρομή"><ol>';
	foreach ( $crumbs as $c ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( $c[1] ), esc_html( $c[0] ) );
	}
	echo '</ol></nav>';
}

/** Article images for Google: the 16:9, 4:3 and 1:1 crops where they exist (uploads from 1.14.0 on), and the full-size file. */
function tn_schema_images( $thumb_id ) {
	$urls = array();
	foreach ( array( 'tn-16x9' => 16 / 9, 'tn-4x3' => 4 / 3, 'tn-1x1' => 1.0 ) as $size => $ratio ) {
		$src = wp_get_attachment_image_src( $thumb_id, $size );
		// [3]: a real crop, not the original standing in for it. A source too short for the crop comes out at another shape: skip it.
		if ( $src && ! empty( $src[3] ) && $src[2] && abs( $src[1] / $src[2] - $ratio ) < 0.02 ) {
			$urls[] = $src[0];
		}
	}
	$full = wp_get_attachment_image_src( $thumb_id, 'full' );
	if ( $full ) {
		$urls[] = $full[0];
	}
	return array_values( array_unique( $urls ) );
}

/* ------------------------------------------------------------------ */
/* Follow channels: Customizer → Κανάλια. Shown under articles and in   */
/* the footer; the profiles also go into the publisher's sameAs.        */
/* ------------------------------------------------------------------ */

/** Setting key => array( label, default URL ). Facebook and X start with the accounts the contact page lists. */
const TN_FOLLOW = array(
	'facebook'   => array( 'Facebook', 'https://www.facebook.com/tourkikanea/' ),
	'x'          => array( 'X', 'https://x.com/TourkikaNea' ),
	'viber'      => array( 'Κανάλι Viber', '' ),
	'whatsapp'   => array( 'Κανάλι WhatsApp', '' ),
	'telegram'   => array( 'Telegram', '' ),
	'gnews'      => array( 'Google News', '' ),
	'newsletter' => array( 'Newsletter', '' ),
);

/** key => array( label, URL ) for the channels that are filled in. */
function tn_follow_links() {
	$out = array();
	foreach ( TN_FOLLOW as $key => $c ) {
		$url = (string) get_theme_mod( "tn_follow_$key", $c[1] );
		if ( '' !== $url ) {
			$out[ $key ] = array( $c[0], $url );
		}
	}
	return $out;
}

/** Google's "add to favorites" page for this site: readers who add it see its stories first in Top Stories. No script loads. */
function tn_google_favorites_url() {
	return 'https://www.google.com/preferences/favorites?q=' . rawurlencode( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
}

add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_section( 'tn_follow', array(
		'title'       => 'Κανάλια (Ακολουθήστε μας)',
		'description' => 'Διευθύνσεις των λογαριασμών και των καναλιών του site. Εμφανίζονται κάτω από κάθε άρθρο και στο υποσέλιδο. Κενό πεδίο: ο σύνδεσμος δεν εμφανίζεται.',
		'priority'    => 161,
	) );
	foreach ( TN_FOLLOW as $key => $c ) {
		$wp_customize->add_setting( "tn_follow_$key", array(
			'default'           => $c[1],
			'sanitize_callback' => function ( $v ) { return esc_url_raw( trim( (string) $v ) ); },
		) );
		$wp_customize->add_control( "tn_follow_$key", array( 'section' => 'tn_follow', 'label' => $c[0], 'type' => 'url' ) );
	}
	$wp_customize->add_setting( 'tn_newsletter_form', array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'tn_newsletter_form', array(
		'section'     => 'tn_follow',
		'label'       => 'Φόρμα newsletter (shortcode)',
		'description' => 'Ο κωδικός της φόρμας εγγραφής, π.χ. [mailpoet_form id="1"]. Η φόρμα εμφανίζεται κάτω από κάθε άρθρο.',
	) );
} );

/** The newsletter signup under an article: whatever form the shortcode in the Customizer prints. Nothing if the plugin is off. */
function tn_newsletter_block() {
	$code = trim( (string) get_theme_mod( 'tn_newsletter_form', '' ) );
	if ( '' === $code ) {
		return;
	}
	$form = do_shortcode( $code );
	if ( '' === trim( $form ) || $code === $form ) { // an unknown shortcode comes back as plain text
		return;
	}
	echo '<section class="tn-newsletter" aria-labelledby="tn-newsletter-h"><h2 id="tn-newsletter-h">Newsletter</h2>' . $form . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput -- the form plugin's own markup
}

/** "Ακολουθήστε μας": the Google favorites link first (the one Google rewards), then the channels. */
function tn_follow_block() {
	$links = array( 'google' => array( 'Προσθήκη στις αγαπημένες πηγές της Google', tn_google_favorites_url() ) ) + tn_follow_links();
	echo '<div class="tn-follow"><p>Ακολουθήστε μας</p><ul>';
	foreach ( $links as $key => $link ) {
		$ext = 0 === strpos( $link[1], 'http' ) ? ' target="_blank" rel="noopener"' : '';
		printf( '<li class="tn-follow-%s"><a href="%s"%s>%s</a></li>', esc_attr( $key ), esc_url( $link[1] ), $ext, esc_html( $link[0] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- $ext is fixed text
	}
	echo '</ul></div>';
}

/* ------------------------------------------------------------------ */
/* «Διαβάστε επίσης»: one more story inside the article.               */
/* ------------------------------------------------------------------ */

/** IDs of the three "Σχετικά" stories under an article: the newest in its category. Computed once per post. */
function tn_related_ids( $post_id ) {
	static $cache = array();
	if ( ! isset( $cache[ $post_id ] ) ) {
		$cat               = tn_primary_cat( $post_id );
		$cache[ $post_id ] = $cat ? get_posts( array( 'cat' => $cat->term_id, 'posts_per_page' => 3, 'post__not_in' => array( $post_id ), 'date_query' => array( array( 'after' => '90 days ago' ) ), 'fields' => 'ids', 'no_found_rows' => true ) ) : array(); // old stories under a fresh one make the site look stale
	}
	return $cache[ $post_id ];
}

/** The newest story sharing a tag, else the next in the category after the "Σχετικά" three; never one already shown below. */
function tn_read_also( $post_id ) {
	$base = array( 'posts_per_page' => 1, 'post__not_in' => array_merge( array( $post_id ), tn_related_ids( $post_id ) ), 'fields' => 'ids', 'no_found_rows' => true );
	$tags = wp_get_post_tags( $post_id, array( 'fields' => 'ids' ) );
	$ids  = $tags ? get_posts( $base + array( 'tag__in' => $tags ) ) : array();
	if ( ! $ids ) {
		$cat = tn_primary_cat( $post_id );
		$ids = $cat ? get_posts( $base + array( 'cat' => $cat->term_id ) ) : array();
	}
	if ( ! $ids ) {
		return '';
	}
	return sprintf(
		'<aside class="tn-readalso"><p><span>Διαβάστε επίσης</span><a href="%s">%s</a></p></aside>',
		esc_url( get_permalink( $ids[0] ) ),
		esc_html( get_the_title( $ids[0] ) )
	);
}

/* ------------------------------------------------------------------ */
/* Breaking news: the newest post tagged «Έκτακτο» (slug ektakto) runs  */
/* in a red bar under the menu for six hours.                           */
/* ------------------------------------------------------------------ */

const TN_BREAKING_TAG   = 'ektakto';
const TN_BREAKING_HOURS = 6;

function tn_breaking_bar() {
	$post = get_posts( array(
		'tag'            => TN_BREAKING_TAG,
		'posts_per_page' => 1,
		'no_found_rows'  => true,
		'date_query'     => array( array( 'after' => TN_BREAKING_HOURS . ' hours ago' ) ),
	) );
	if ( ! $post || is_single( $post[0]->ID ) ) {
		return;
	}
	$until = ( (int) get_post_time( 'U', true, $post[0] ) + TN_BREAKING_HOURS * HOUR_IN_SECONDS ) * 1000;
	printf(
		'<div class="tn-breaking" data-until="%d"><div class="tn-wrap"><strong>Έκτακτο</strong><a href="%s">%s</a></div></div>',
		(int) $until,
		esc_url( get_permalink( $post[0] ) ),
		esc_html( get_the_title( $post[0] ) )
	);
	// A cached page can outlive the six hours: the bar removes itself once they are over.
	echo '<script nowprocket data-no-optimize="1">(function (b) { if (Date.now() > +b.dataset.until) b.remove(); })(document.currentScript.previousElementSibling);</script>';
}

/* ------------------------------------------------------------------ */
/* Live coverage: a post marked «Σε εξέλιξη» becomes LiveBlogPosting;  */
/* each update is a heading that opens with its time ("14:32 …").     */
/* ------------------------------------------------------------------ */

const TN_LIVE = array( '' => 'Όχι', 'live' => 'Σε εξέλιξη', 'ended' => 'Ολοκληρώθηκε' );

add_action( 'add_meta_boxes_post', function () {
	add_meta_box( 'tn-live', 'Ζωντανή ενημέρωση', function ( $post ) {
		wp_nonce_field( 'tn_live', 'tn_live_nonce' );
		$cur = (string) get_post_meta( $post->ID, 'tn_live', true );
		echo '<select name="tn_live" style="width:100%">';
		foreach ( TN_LIVE as $v => $l ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $v ), selected( $cur, $v, false ), esc_html( $l ) );
		}
		echo '</select><p class="description">Κάθε ενημέρωση ξεκινά με επικεφαλίδα που αρχίζει με την ώρα, π.χ. «14:32 Δήλωση του υπουργού». Η νεότερη μπαίνει πρώτη. Όταν τελειώσει η κάλυψη, επιλέξτε «Ολοκληρώθηκε».</p>';
	}, null, 'side' );
} );

add_action( 'save_post_post', function ( $post_id ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! isset( $_POST['tn_live_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['tn_live_nonce'] ) ), 'tn_live' )
		|| ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$value = isset( $_POST['tn_live'] ) ? sanitize_key( wp_unslash( $_POST['tn_live'] ) ) : '';
	if ( '' === $value || ! isset( TN_LIVE[ $value ] ) ) {
		delete_post_meta( $post_id, 'tn_live' );
	} else {
		update_post_meta( $post_id, 'tn_live', $value );
	}
} );

/**
 * Live updates in a body: h2–h4 headings that open with a time ("14:32 Τίτλος", "14.32 – Τίτλος").
 * Each time is dated on the day coverage started, or the next day when it is earlier than the start, unless that
 * would put it after the post's last edit ($last): then it is an earlier event added in the morning's summary.
 * shortcut: covers 24 hours from the start; coverage running longer would need dates in its headings.
 */
function tn_live_updates( $html, DateTimeImmutable $start, ?DateTimeImmutable $last = null ) {
	preg_match_all( '#<h([2-4])\b[^>]*>(.*?)</h\1>#is', (string) $html, $m, PREG_SET_ORDER );
	$out = array();
	foreach ( $m as $h ) {
		$text = trim( html_entity_decode( wp_strip_all_tags( $h[2] ), ENT_QUOTES, 'UTF-8' ) );
		if ( ! preg_match( '/^([01]?\d|2[0-3])[:.]([0-5]\d)(?!\d)\s*[-–—:]?\s*(.*)$/su', $text, $t ) ) {
			continue;
		}
		$at = $start->setTime( (int) $t[1], (int) $t[2] );
		if ( $at < $start->modify( '-1 minute' ) ) {
			$next = $at->modify( '+1 day' );
			$at   = $last && $next > $last->modify( '+1 minute' ) ? $at : $next;
		}
		$out[] = array( 'time' => $at, 'headline' => '' !== $t[3] ? $t[3] : $text );
	}
	return $out;
}

/* ------------------------------------------------------------------ */
/* Most read: each article view adds one to a daily count (no cookie,  */
/* no IP kept); the sidebar and front page list the last seven days.   */
/* Counts live in one option per day, so a view never touches the     */
/* post caches the page cache and queries depend on.                   */
/* ------------------------------------------------------------------ */

function tn_views_key( $days_ago = 0 ) {
	return 'tn_views_' . wp_date( 'Ymd', time() - $days_ago * DAY_IN_SECONDS );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'tn/v1', '/view/(?P<id>\d+)', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true', // readers are anonymous; the only effect is one count
		'callback'            => function ( WP_REST_Request $req ) {
			$id = (int) $req['id'];
			// shortcut: no per-reader de-duplication, so repeated requests inflate a count; move to Jetpack Stats if the list is gamed.
			if ( 'post' === get_post_type( $id ) && 'publish' === get_post_status( $id )
				&& ! preg_match( '/bot|crawl|spider|slurp|preview|headless/i', (string) $req->get_header( 'user_agent' ) ) ) {
				$key    = tn_views_key();
				$counts = get_option( $key, null );
				if ( null === $counts ) {
					add_option( $key, array( $id => 1 ), '', false ); // not autoloaded
					delete_option( tn_views_key( 8 ) );                // the window is 7 days
				} else {
					$next = tn_count_view( (array) $counts, $id );
					if ( $next !== $counts ) {
						update_option( $key, $next, false );
					}
				}
			}
			return new WP_REST_Response( null, 204 );
		},
	) );
} );

/**
 * A day's counts with one more view of $id. Once $max different articles have been counted, new ones
 * are left out: requests for every article on the site cannot grow the day's record without end.
 */
function tn_count_view( array $counts, $id, $max = 2000 ) {
	if ( isset( $counts[ $id ] ) || count( $counts ) < $max ) {
		$counts[ $id ] = ( $counts[ $id ] ?? 0 ) + 1;
	}
	return $counts;
}

/** Post IDs ranked by their summed counts across the given day arrays (id => views). */
function tn_rank_views( array $days ) {
	$sum = array();
	foreach ( $days as $day ) {
		foreach ( (array) $day as $id => $n ) {
			$sum[ (int) $id ] = ( $sum[ (int) $id ] ?? 0 ) + (int) $n;
		}
	}
	arsort( $sum );
	return array_keys( $sum );
}

/** WP_Query of the week's most-read posts, leaving out $exclude, or null when fewer than three have been read. */
function tn_popular_query( $n = 5, $exclude = array() ) {
	$ids = get_transient( 'tn_popular' );
	if ( false === $ids ) {
		$days = array();
		for ( $d = 0; $d < 7; $d++ ) {
			$days[] = get_option( tn_views_key( $d ), array() );
		}
		$ids = array_slice( tn_rank_views( $days ), 0, 30 );
		set_transient( 'tn_popular', $ids, 15 * MINUTE_IN_SECONDS );
	}
	$ids = array_values( array_diff( (array) $ids, array_map( 'intval', $exclude ) ) );
	if ( count( $ids ) < 3 ) {
		return null;
	}
	$q = tn_query( array( 'post__in' => $ids, 'orderby' => 'post__in', 'posts_per_page' => $n ) );
	return $q->post_count >= 3 ? $q : null;
}

/* ------------------------------------------------------------------ */
/* RSS: each item carries its featured image, so feed readers and news  */
/* aggregators show a picture instead of a bare headline.              */
/* ------------------------------------------------------------------ */

add_action( 'rss2_ns', function () {
	echo 'xmlns:media="http://search.yahoo.com/mrss/"' . "\n";
} );
add_action( 'rss2_item', function () {
	$src = has_post_thumbnail() ? wp_get_attachment_image_src( get_post_thumbnail_id(), 'large' ) : false;
	if ( $src ) {
		printf( "\t\t<media:content url=\"%s\" medium=\"image\" width=\"%d\" height=\"%d\" />\n", esc_url( $src[0] ), (int) $src[1], (int) $src[2] );
	}
} );
