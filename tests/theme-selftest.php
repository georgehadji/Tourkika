<?php
/** Self-test for tourkikanea-child helpers with minimal WordPress stubs. Run: php tests/theme-selftest.php */
define( 'ABSPATH', __DIR__ );
$GLOBALS['content'] = '';
foreach ( array( 'add_action', 'add_filter', 'add_theme_support', 'register_nav_menus' ) as $f ) { eval( "function $f() {}" ); }
function is_admin() { return false; }
function get_the_ID() { return 1; }
function get_the_terms() { return false; }
function get_post_field() { return $GLOBALS['content']; }
function wp_html_excerpt( $s, $n ) { return mb_substr( strip_tags( $s ), 0, $n ); }
require dirname( __DIR__ ) . '/tourkikanea-child/functions.php';
$fails = 0;
function ok( $l, $c ) { global $fails; echo ( $c ? 'PASS ' : 'FAIL ' ) . $l . "\n"; $fails += $c ? 0 : 1; }
$dt = new DateTimeImmutable( '2026-12-07 14:05:00' );
ok( 'date', '7 Δεκεμβρίου 2026' === tn_greek_date( $dt ) );
ok( 'time', '7 Δεκεμβρίου 2026, 14:05' === tn_greek_date( $dt, 'time' ) );
ok( 'weekday', 'Δευτέρα, 7 Δεκεμβρίου 2026' === tn_greek_date( $dt, 'weekday' ) );
ok( 'short', '7 Δεκ' === tn_greek_date( $dt, 'short' ) );
ok( 'curly', 'Γιαϊτζί : «Να στήσουμε κράτος»&#8230;' === tn_guillemets( 'Γιαϊτζί : &#8220;Να στήσουμε κράτος&#8221;&#8230;' ) );
ok( 'diaeresis', 'Ο «Σουλτάνος» είπε' === tn_guillemets( 'Ο ¨Σουλτάνος¨ είπε' ) );
ok( 'straight two pairs', '«α» και «β»' === tn_guillemets( '"α" και "β"' ) );
ok( 'lone quote untouched', 'Ο 5" σωλήνας' === tn_guillemets( 'Ο 5" σωλήνας' ) );
$GLOBALS['content'] = '<p>Μετάφραση από Γενί Σαφάκ 25/6/2026</p><p>O Αντιναύαρχος';
$s = tn_source(); ok( 'source parsed', $s && 'Γενί Σαφάκ' === $s['name'] );
$GLOBALS['content'] = '<p>Μετάφραση από την Χουριέτ 1/12/2026 κείμενο';
$s = tn_source(); ok( 'article dropped', $s && 'Χουριέτ' === $s['name'] );
$GLOBALS['content'] = '<p>ΜΕΤΑΦΡΑΣΗ Ο Μεχμέτ Ντάνα';
ok( 'no source', null === tn_source() );
$GLOBALS['content'] = 'https://tourkikanea.gr/wp-content/uploads/2024/11/x.mp4';
ok( 'video', tn_has_video() );
$GLOBALS['content'] = '<p>κείμενο</p>';
ok( 'not video', ! tn_has_video() );
echo $fails ? "
$fails FAILED
" : "
ALL PASSED
";
exit( $fails ? 1 : 0 );
