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

$data = array( 'summary' => "Πρώτη <script>x</script>\n\nΔεύτερη", 'context' => 'Πλαίσιο', 'translation' => 'Μετάφραση κειμένου' );
$half = TNFeed\content( $data, false, 'Ανατολού', 'https://www.aa.com.tr/x?a=1&b=2' );
$full = TNFeed\content( $data, true, 'Ανατολού', 'https://www.aa.com.tr/x' );
ok( 'content: starts with the summary', 0 === strpos( $half, '<p>Πρώτη &lt;script&gt;' ) );
ok( 'content: markup escaped', false === strpos( $half, '<script>' ) );
ok( 'content: two summary paragraphs', false !== strpos( $half, "<p>Δεύτερη</p>" ) );
ok( 'content: note, no translation yet', false !== strpos( $half, 'Ενημερώνεται' ) && false === strpos( $half, 'Μετάφραση κειμένου' ) );
ok( 'content: full has translation, no note', false !== strpos( $full, '<p>Μετάφραση κειμένου</p>' ) && false === strpos( $full, 'Ενημερώνεται' ) );
ok( 'content: source link escaped', false !== strpos( $half, 'href="https://www.aa.com.tr/x?a=1&amp;b=2"' ) );
ok( 'content: bad link dropped', false !== strpos( TNFeed\content( $data, true, 'Χ', 'javascript:alert(1)' ), 'href=""' ) );
$bare = TNFeed\content( array( 'summary' => 'Μόνο περίληψη' ), false, 'Χ', 'https://a/1' );
ok( 'content: no context, no note without translation', false === strpos( $bare, '<h2>' ) && false === strpos( $bare, 'Ενημερώνεται' ) );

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

$edited = str_replace( 'Πρώτη', 'Διορθωμένη', $half );
$added  = TNFeed\add_translation( $edited, 'Μετάφραση κειμένου' );
ok( 'translation: replaces the note', false === strpos( $added, 'Ενημερώνεται' ) && false !== strpos( $added, '<p>Μετάφραση κειμένου</p>' ) );
ok( 'translation: keeps edits', false !== strpos( $added, 'Διορθωμένη' ) );
ok( 'translation: once only', $added === TNFeed\add_translation( $added, 'Μετάφραση κειμένου' ) );
ok( 'translation: empty leaves the post', $edited === TNFeed\add_translation( $edited, '' ) );

$src = file_get_contents( dirname( __DIR__ ) . '/tourkikanea-feed.php' );
ok( 'fetch: article links use the safe request', false !== strpos( $src, "wp_safe_remote_get( \$item['link']" ) && false === strpos( $src, "wp_remote_get( \$item['link']" ) );
preg_match_all( "#update_option\( '(tn_feed_[a-z_]+)'#", $src, $m );
$deleted = array();
function delete_option( $o ) { global $deleted; $deleted[] = $o; }
foreach ( array( 'delete_transient', 'delete_metadata', 'wp_clear_scheduled_hook' ) as $f ) { eval( "function $f() {}" ); }
define( 'WP_UNINSTALL_PLUGIN', true );
require dirname( __DIR__ ) . '/uninstall.php';
ok( 'uninstall: removes every option the plugin writes', array() === array_diff( array_unique( $m[1] ), $deleted ) && 5 === count( array_unique( $m[1] ) ) );
ok( 'link: time cannot be swapped', ! TNFeed\link_valid( $s, 5, 'approve', $now + 100, $v, $now + 160 ) );
ok( 'link: unknown action refused', ! TNFeed\link_valid( TNFeed\sig( 5, 'delete', $now, $v ), 5, 'delete', $now, $v, $now ) );

ok( 'sources: https, well formed', ! array_filter( TNFeed\SOURCES, function ( $s ) { return ! in_array( count( $s ), array( 3, 4 ), true ) || 0 !== strpos( $s[1], 'https://' ) || ! is_bool( $s[2] ); } ) );

echo $fails ? "$fails FAILED\n" : "ALL PASS\n";
exit( $fails ? 1 : 0 );
