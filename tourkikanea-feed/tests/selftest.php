<?php
/** Self-test for tourkikanea-feed.php with minimal WordPress stubs. Run: php tourkikanea-feed/tests/selftest.php */
if ( PHP_SAPI !== 'cli' ) {
	exit;
}
define( 'ABSPATH', __DIR__ . '/' );
define( 'DAY_IN_SECONDS', 86400 );
foreach ( array( 'add_action', 'add_filter', 'register_deactivation_hook' ) as $f ) { eval( "function $f() {}" ); }
function esc_html( $s ) { return htmlspecialchars( $s, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $s ) { return preg_match( '#^https?://#', $s ) ? htmlspecialchars( $s, ENT_QUOTES, 'UTF-8' ) : ''; }
function wp_salt() { return 'test-salt'; }
require dirname( __DIR__ ) . '/tourkikanea-feed.php';
$fails = 0;
function ok( $l, $c ) { global $fails; echo ( $c ? 'PASS ' : 'FAIL ' ) . $l . "\n"; $fails += $c ? 0 : 1; }

ok( 'json: plain', array( 'ok' => true ) === TNFeed\parse_json( '{"ok":true}' ) );
ok( 'json: fenced', array( 'relevant' => array( 1, 3 ) ) === TNFeed\parse_json( "```json\n{\"relevant\":[1,3]}\n```" ) );
ok( 'json: prose is null', null === TNFeed\parse_json( 'Δεν μπορώ.' ) );
ok( 'json: broken is null', null === TNFeed\parse_json( '{"a":' ) );

$long = str_repeat( 'Dışişleri Bakanlığı açıklama yaptı. ', 3 );
$html = '<html><body><nav><p>Menü</p></nav><script>var p = "<p>x</p>";</script><p>' . $long . '</p><p>Kısa.</p><p>' . $long . '</p></body></html>';
$text = TNFeed\extract_text( $html );
ok( 'text: long paragraphs kept', 2 === substr_count( $text, 'Dışişleri Bakanlığı açıklama yaptı. Dışişleri' ) );
ok( 'text: short ones dropped', false === strpos( $text, 'Menü' ) && false === strpos( $text, 'Kısa' ) );
ok( 'text: utf-8 intact', false !== strpos( $text, 'ığı' ) );
ok( 'text: empty input', '' === TNFeed\extract_text( '' ) );
ok( 'text: capped', 50 === mb_strlen( TNFeed\extract_text( $html, 50 ) ) );

$now   = 1000000;
$items = array(
	array( 'link' => 'https://a/1', 'title' => 'bir', 'time' => $now - 100 ),
	array( 'link' => 'https://a/2', 'title' => 'iki', 'time' => $now - 100 ),
	array( 'link' => 'https://a/1', 'title' => 'bir again', 'time' => $now - 100 ),
	array( 'link' => 'https://a/3', 'title' => 'old', 'time' => $now - 90000 ),
	array( 'link' => 'https://a/4', 'title' => 'no date', 'time' => 0 ),
	array( 'link' => '', 'title' => 'no link', 'time' => $now ),
);
$new = TNFeed\pick( $items, array( md5( 'https://a/2' ) => 1 ), $now );
ok( 'pick: new, undated; not seen, old, duplicate or linkless', array( 'bir', 'no date' ) === array_column( array_values( $new ), 'title' ) );
ok( 'pick: limit', 1 === count( TNFeed\pick( $items, array(), $now, 43200, 1 ) ) );

$data = array( 'summary' => "Πρώτη <script>x</script>\n\nΔεύτερη", 'context' => 'Πλαίσιο' );
$half = TNFeed\content( $data, 'Ανατολού', 'https://www.aa.com.tr/x?a=1&b=2' );
ok( 'content: starts with the summary', 0 === strpos( $half, '<p>Πρώτη &lt;script&gt;' ) );
ok( 'content: markup escaped', false === strpos( $half, '<script>' ) );
ok( 'content: two summary paragraphs', false !== strpos( $half, "<p>Δεύτερη</p>" ) );
ok( 'content: context under its heading', false !== strpos( $half, "<h2>Τι σημαίνει για την Ελλάδα</h2>\n<p>Πλαίσιο</p>" ) );
ok( 'content: source link escaped', false !== strpos( $half, 'href="https://www.aa.com.tr/x?a=1&amp;b=2"' ) );
ok( 'content: bad link dropped', false !== strpos( TNFeed\content( $data, 'Χ', 'javascript:alert(1)' ), 'href=""' ) );
$bare = TNFeed\content( array( 'summary' => 'Μόνο περίληψη' ), 'Χ', 'https://a/1' );
ok( 'content: no context, no heading', false === strpos( $bare, '<h2>' ) );

$page  = '<a href="/Basin-ve-Yayin/Aciklamalar/72fe1579e207420faec07263a57bc2da">Ayyıldız-2026 Tatbikatı  Basın Duyurusu </a>'
	. '<a class="x" href="/Basin-ve-Yayin/Aciklamalar">Basın Duyuruları</a><a href="/Basin-ve-Yayin/Aciklamalar/a5bc33b24b754e51b2b631f6edd32377"><b>T&#252;m</b></a>'
	. '<a href="/Basin-ve-Yayin/Aciklamalar/72fe1579e207420faec07263a57bc2da">again</a>';
$links = TNFeed\list_links( $page, 'https://www.msb.gov.tr/', '#^/Basin-ve-Yayin/Aciklamalar/[0-9a-f]{16,}$#' );
ok( 'links: stories only, once each', 2 === count( $links ) );
ok( 'links: absolute', 'https://www.msb.gov.tr/Basin-ve-Yayin/Aciklamalar/a5bc33b24b754e51b2b631f6edd32377' === $links[1]['link'] );
ok( 'links: title cleaned', 'Tüm' === $links[1]['title'] );
ok( 'links: source patterns compile', ! array_filter( TNFeed\SOURCES, function ( $s ) { return isset( $s[3] ) && false === @preg_match( $s[3], '' ); } ) );

$cats = array( 'Άμυνα' => 7, 'Ελληνοτουρκικά' => 9 );
ok( 'category: exact', 9 === TNFeed\match_category( 'Ελληνοτουρκικά', $cats, 1 ) );
ok( 'category: case and spaces', 7 === TNFeed\match_category( ' άμυνα ', $cats, 1 ) );
ok( 'category: unknown falls back', 1 === TNFeed\match_category( 'Αθλητικά', $cats, 1 ) );
ok( 'category: empty falls back', 0 === TNFeed\match_category( '', array( '' => 5 ) ) );

$v = 'draft';
$s = TNFeed\sig( 5, 'approve', $now, $v );
ok( 'sig: stable', $s === TNFeed\sig( '5', 'approve', (string) $now, $v ) );
ok( 'sig: bound to action', $s !== TNFeed\sig( 5, 'reject', $now, $v ) );
ok( 'sig: bound to post', $s !== TNFeed\sig( 6, 'approve', $now, $v ) );
ok( 'link: valid when fresh', TNFeed\link_valid( $s, 5, 'approve', $now, $v, $now + 3600 ) );
ok( 'link: expires', ! TNFeed\link_valid( $s, 5, 'approve', $now, $v, $now + TNFeed\LINK_TTL + 1 ) );
ok( 'link: dead once the status changed', ! TNFeed\link_valid( $s, 5, 'approve', $now, 'publish', $now + 60 ) );

ok( 'importance: kept to 1..3', array( 1, 1, 2, 3, 1 ) === array_map( 'TNFeed\importance', array( 0, 1, '2', 9, 'x' ) ) );
$q = array( array( 'link' => 'a' ), array( 'link' => 'b', 'tries' => 1 ) );
list( $it, $q2 ) = TNFeed\claim( $q );
ok( 'claim: first story, attempt counted in the saved queue', 'a' === $it['link'] && 1 === $q2[0]['tries'] && 2 === count( $q2 ) );
list( $it, $q3 ) = TNFeed\claim( array( array( 'link' => 'a', 'tries' => TNFeed\MAX_TRIES ), array( 'link' => 'b' ) ) );
ok( 'claim: a story past MAX_TRIES is dropped', 'b' === $it['link'] && 1 === count( $q3 ) );
ok( 'claim: empty queue', array( null, array() ) === TNFeed\claim( array() ) );

ok( 'source: a queued story keeps its own name and trust', array( 'Σαμπάχ', false ) === TNFeed\source_of( array( 'name' => 'Σαμπάχ', 'trusted' => false, 'source' => 0 ) ) );
ok( 'source: a story queued before 0.3.3 is read by its place', array( TNFeed\SOURCES[0][0], true ) === TNFeed\source_of( array( 'source' => 0 ) ) );
ok( 'source: unknown place is untrusted', array( '', false ) === TNFeed\source_of( array( 'source' => 999 ) ) );
$draft = (object) array( 'post_name' => '', 'post_date_gmt' => '0000-00-00 00:00:00' );
ok( 'publish: a draft gets its slug and both dates', array( 'post_name' => 'titlos', 'post_date' => 'L', 'post_date_gmt' => 'G' ) === TNFeed\publish_fields( $draft, 'titlos', 'L', 'G' ) );
$dated = (object) array( 'post_name' => 'mine', 'post_date_gmt' => '2026-12-01 10:00:00' );
ok( 'publish: a slug and a date set by hand stay', array() === TNFeed\publish_fields( $dated, 'titlos', 'L', 'G' ) );

$src = file_get_contents( dirname( __DIR__ ) . '/tourkikanea-feed.php' );
ok( 'publish: approval fills the fields before it publishes', strpos( $src, '$wpdb->update( $wpdb->posts, $fields' ) < strpos( $src, 'wp_publish_post( $post_id );' ) );
ok( 'style: the faithfulness check judges the same rules', 1 === substr_count( $src, "'Οι κανόνες του συντάκτη: ' . STYLE . RULE_DATA" ) );
ok( 'style: the writer prompt carries the humanizer rules', 1 === substr_count( $src, ". STYLE . 'Γλωσσάρι: '" ) && false !== strpos( TNFeed\STYLE, 'ίδια ένταση με το πρωτότυπο' ) );
ok( 'fetch: every page read goes through the safe, size-capped request', false !== strpos( $src, "return wp_safe_remote_get( \$url, array( 'timeout' => 20, 'limit_response_size' => MAX_PAGE_BYTES" ) && false === strpos( $src, 'wp_remote_get(' ) );
preg_match_all( "#update_option\( '(tn_feed_[a-z_]+)'#", $src, $m );
$deleted = array();
function delete_option( $o ) { global $deleted; $deleted[] = $o; }
foreach ( array( 'delete_metadata', 'wp_clear_scheduled_hook' ) as $f ) { eval( "function $f() {}" ); }
define( 'WP_UNINSTALL_PLUGIN', true );
require dirname( __DIR__ ) . '/uninstall.php';
ok( 'uninstall: removes every option the plugin writes', array() === array_diff( array_unique( $m[1] ), $deleted ) && count( array_unique( $m[1] ) ) >= 7 );
ok( 'link: time cannot be swapped', ! TNFeed\link_valid( $s, 5, 'approve', $now + 100, $v, $now + 160 ) );
ok( 'link: unknown action refused', ! TNFeed\link_valid( TNFeed\sig( 5, 'delete', $now, $v ), 5, 'delete', $now, $v, $now ) );

ok( 'sources: https, well formed', ! array_filter( TNFeed\SOURCES, function ( $s ) { return ! in_array( count( $s ), array( 3, 4 ), true ) || 0 !== strpos( $s[1], 'https://' ) || ! is_bool( $s[2] ); } ) );

ok( 'foreign script: Cyrillic caught, Greek, Latin and Turkish letters not', TNFeed\foreign_script( 'πολιτικές спеκουλации' ) && ! TNFeed\foreign_script( 'Ελληνικά, Latin, İmamoğlu «ΤΔΒΚ»' ) );
$og = '<meta property="og:title" content="X"><meta content="//cdn.t.com/a.jpg?x=1&amp;y=2" property="og:image"><meta name="twitter:image" content="https://t.com/tw.jpg">';
ok( 'og_image: any attribute order, // address and &amp; resolved', 'https://cdn.t.com/a.jpg?x=1&y=2' === TNFeed\og_image( $og, 'https://t.com/n/1' ) );
ok( 'og_image: root-relative address gets the page host', 'https://t.com/img/a.jpg' === TNFeed\og_image( '<meta property="og:image" content="/img/a.jpg">', 'https://t.com/n/1' ) );
ok( 'og_image: twitter:image is the fallback', 'https://t.com/tw.jpg' === TNFeed\og_image( '<meta name="twitter:image" content="https://t.com/tw.jpg">', 'https://t.com/n/1' ) );
ok( 'og_image: none, or http only, gives nothing', '' === TNFeed\og_image( '<p>x</p>', 'https://t.com/' ) && '' === TNFeed\og_image( '<meta property="og:image" content="http://t.com/a.jpg">', 'https://t.com/' ) );
ok( 'content: footer names the photo only when it is the source\'s', false !== strpos( TNFeed\content( $data, 'Χ', 'https://a/1', true ), 'Πηγή και φωτογραφία:' ) && false === strpos( TNFeed\content( $data, 'Χ', 'https://a/1' ), 'φωτογραφία' ) );
ok( 'og_image: data-content is not content; a bare value is read', 'https://t.com/a.jpg' === TNFeed\og_image( '<meta property="og:image" data-content="lazy.gif" content="https://t.com/a.jpg">', 'https://t.com/' ) && 'https://t.com/b.jpg' === TNFeed\og_image( '<meta property=og:image content=https://t.com/b.jpg>', 'https://t.com/' ) );
ok( 'og_image: an http og:image falls through to an https twitter:image; og:image:width is not a picture', 'https://t.com/tw.jpg' === TNFeed\og_image( '<meta property="og:image" content="http://t.com/a.jpg"><meta name="twitter:image" content="https://t.com/tw.jpg">', 'https://t.com/' ) && '' === TNFeed\og_image( '<meta property="og:image:width" content="https://t.com/w.jpg">', 'https://t.com/' ) );
ok( 'photo_ext: type, width and pixel limits', 'jpg' === TNFeed\photo_ext( 'image/jpeg', 1200, 630 ) && 'webp' === TNFeed\photo_ext( 'image/webp', 600, 400 ) && '' === TNFeed\photo_ext( 'image/jpeg', 599, 2000 ) && '' === TNFeed\photo_ext( 'image/gif', 1200, 630 ) && '' === TNFeed\photo_ext( 'image/jpeg', 8000, 5300 ) );
ok( 'post: saved slashed, once, the picture before it', strpos( $src, 'sideload( og_image(' ) < strpos( $src, 'wp_insert_post( wp_slash( $post )' ) && false === strpos( $src, "'post_content' => content( \$data, \$name, \$item['link'], true )" ) );
$eq = TNFeed\enqueue( array( array( 'link' => 'old' ), array( 'link' => 'o1', 'other' => true ) ), array( array( 'link' => 'g' ) ), array( array( 'link' => 'o2' ) ) );
ok( 'enqueue: Greece first in arrival order, others after, flagged', array( 'old', 'g', 'o1', 'o2' ) === array_column( $eq, 'link' ) && ! empty( $eq[3]['other'] ) && empty( $eq[1]['other'] ) );
ok( 'enqueue: past the limit the newest others go first', array( 'g1', 'g2', 'o1' ) === array_column( TNFeed\enqueue( array( array( 'link' => 'o1', 'other' => true ) ), array( array( 'link' => 'g1' ), array( 'link' => 'g2' ) ), array( array( 'link' => 'o2' ) ), 3 ), 'link' ) );
ok( 'categories: unique names, the Turkish ones included', count( TNFeed\CATEGORIES ) === count( array_unique( TNFeed\CATEGORIES ) ) && in_array( 'ΤΟΥΡΚΙΚΗ ΟΙΚΟΝΟΜΙΑ', TNFeed\CATEGORIES, true ) );
// Importance 1 must return before decide_url(), whose WordPress calls are not stubbed here.
TNFeed\notify( 1, array( 'title' => 't', 'summary' => 's' ), 'X', 1, false, '' );
ok( 'notify: importance 1 sends nothing', true );

echo $fails ? "$fails FAILED\n" : "ALL PASS\n";
exit( $fails ? 1 : 0 );
