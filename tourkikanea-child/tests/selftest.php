<?php
/** Self-test for tourkikanea-child helpers with minimal WordPress stubs. Run: php tourkikanea-child/tests/selftest.php */
define( 'ABSPATH', __DIR__ );
$GLOBALS['content'] = '';
foreach ( array( 'add_action', 'add_filter', 'add_theme_support', 'register_nav_menus' ) as $f ) { eval( "function $f() {}" ); }
function is_admin() { return false; }
function get_the_ID() { return 1; }
function get_the_terms() { return false; }
function get_post_field() { return $GLOBALS['content']; }
function wp_strip_all_tags( $s ) { return trim( strip_tags( $s ) ); }
function strip_shortcodes( $s ) { return preg_replace( '/\[[^\]]+\]/', '', $s ); }
function wp_html_excerpt( $s, $n ) { return mb_substr( strip_tags( $s ), 0, $n ); }
require dirname( __DIR__ ) . '/functions.php';
$fails = 0;
function ok( $l, $c ) { global $fails; echo ( $c ? 'PASS ' : 'FAIL ' ) . $l . "\n"; $fails += $c ? 0 : 1; }
$dt = new DateTimeImmutable( '2026-12-07 14:05:00' );
ok( 'date: other year keeps it', '7 Δεκεμβρίου 2025' === tn_greek_date( new DateTimeImmutable( '2025-12-07 14:05:00' ) ) );
$this_year = new DateTimeImmutable( date( 'Y' ) . '-03-02 10:00:00' );
ok( 'date: current year left out', '2 Μαρτίου' === tn_greek_date( $this_year ) );
$now = strtotime( '2026-12-11 12:00:00 UTC' );
ok( 'recent: 29 days', tn_is_recent( '2026-11-12 12:00:00', 30, $now ) );
ok( 'recent: 31 days is old', ! tn_is_recent( '2026-11-10 12:00:00', 30, $now ) );
ok( 'recent: bad date is old', ! tn_is_recent( 'x', 30, $now ) );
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
ok( 'read time: none under 40 words', '' === tn_read_time() );
$GLOBALS['content'] = str_repeat( 'λέξη ', 60 );
ok( 'read time: 60 words is one minute', '1 λεπτό ανάγνωση' === tn_read_time() );
$GLOBALS['content'] = '<p>' . str_repeat( 'λέξη ', 500 ) . '</p>';
ok( 'read time: 500 words', '3 λεπτά ανάγνωση' === tn_read_time() );
ok( 'seo: source line dropped', 'O Αντιναύαρχος Ακτούρκ έκανε δηλώσεις' === tn_seo_text( '<p>Μετάφραση από Γενί Σαφάκ 25/6/2026</p><p>O Αντιναύαρχος Ακτούρκ έκανε δηλώσεις</p>' ) );
ok( 'seo: blog line dropped', 'Δείτε τι ανάρτησε' === tn_seo_text( 'Κείμενο του ιστολόγιου 3/7/2026 Δείτε τι ανάρτησε' ) );
ok( 'seo: bare video url empty', '' === tn_seo_text( 'https://tourkikanea.gr/wp-content/uploads/2024/11/x.mp4' ) );
ok( 'seo: entities decoded', '«Να» στήσουμε…' === tn_seo_text( '&laquo;Να&raquo; στήσουμε&#8230;' ) );
$long = tn_seo_text( str_repeat( 'λέξη ', 60 ) );
ok( 'seo: cut at a word under 157 chars', mb_strlen( $long ) <= 156 && '…' === mb_substr( $long, -1 ) && false === strpos( $long, 'λέξ…' ) );
// Pages count as own views only when our page.php renders them and Elementor does not.
function is_page() { return true; }
function is_front_page() { return false; }
function get_stylesheet_directory() { return 'C:\\wp\\themes/tourkikanea-child'; }
function wp_normalize_path( $p ) { return str_replace( '\\', '/', $p ); }
function get_queried_object_id() { return 1; }
function get_post_meta() { return $GLOBALS['meta']; }
$GLOBALS['meta'] = '';
$GLOBALS['tn_template'] = 'C:/wp/themes/tourkikanea-child/page.php';
ok( 'page: own view', tn_is_own_view() );
$GLOBALS['meta'] = 'builder';
ok( 'page: elementor-built is not', ! tn_is_own_view() );
$GLOBALS['meta'] = '';
$GLOBALS['tn_template'] = 'C:/wp/plugins/easy-bookmark/templates/easy_bookmark_listing.php';
ok( 'page: plugin template is not', ! tn_is_own_view() );
// In-article ad: after the 3rd top-level paragraph, never inside an embedded tweet, never in short articles.
$P = function ( $n ) { return str_repeat( '<p>x</p>', $n ); };
ok( 'ad: after 3rd paragraph', $P( 3 ) . 'AD' . $P( 2 ) === tn_after_paragraph( $P( 5 ), 'AD' ) );
ok( 'ad: short article untouched', $P( 4 ) === tn_after_paragraph( $P( 4 ), 'AD' ) );
ok( 'ad: before a heading steps back into the story', $P( 2 ) . 'AD<p>x</p><h2>h</h2>' . $P( 2 ) === tn_after_paragraph( $P( 3 ) . '<h2>h</h2>' . $P( 2 ), 'AD' ) );
ok( 'ad: heading after 2nd paragraph, none', $P( 2 ) . '<h2>h</h2>' . $P( 4 ) === tn_after_paragraph( $P( 2 ) . '<h2>h</h2>' . $P( 4 ), 'AD', 2 ) );
$GLOBALS['content'] = '<p>x</p><p>Πηγή και φωτογραφία: <a href="https://www.sabah.com.tr/a/b" rel="nofollow noopener">Σαμπάχ</a>.</p>';
ok( 'source link: from the closing line', 'https://www.sabah.com.tr/a/b' === tn_source_link() );
$GLOBALS['content'] = '<p>x</p>';
ok( 'source link: none', '' === tn_source_link() );
// Top bar «Τελευταία ενημέρωση»: time only today, date and time on an older day, nothing with no stories.
function get_posts() { return $GLOBALS['posts']; }
function get_post_datetime() { return $GLOBALS['dt']; }
function current_datetime() { return new DateTimeImmutable( '2026-12-11 18:00', new DateTimeZone( 'Europe/Athens' ) ); }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $s ) { return $s; } }
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $s ) { return $s; } }
$GLOBALS['posts'] = array( 5 );
$GLOBALS['dt']    = new DateTimeImmutable( '2026-12-11 16:41', new DateTimeZone( 'Europe/Athens' ) );
ok( 'updated: today shows the time', false !== strpos( tn_last_update(), '>16:41<' ) );
$GLOBALS['dt'] = new DateTimeImmutable( '2026-12-10 09:05', new DateTimeZone( 'Europe/Athens' ) );
ok( 'updated: older day shows the date', false !== strpos( tn_last_update(), ', 09:05<' ) && false === strpos( tn_last_update(), '>09:05<' ) );
$GLOBALS['posts'] = array();
ok( 'updated: no stories, nothing', '' === tn_last_update() );
ok( 'lang: turkish letters', 'tr' === tn_title_lang( 'MSB: F35-F16 için olumlu yanıt alındı' ) );
ok( 'lang: english', 'en' === tn_title_lang( 'Major shareholder sanctioned over Hezbollah ties' ) );
ok( 'lang: plain ascii turkish', 'tr' === tn_title_lang( 'Erdogan Atina ziyareti' ) );
$tw = '<blockquote class="twitter-tweet"><p lang="tr">a</p><p>b</p></blockquote>';
ok( 'ad: tweet paragraphs not counted', $P( 2 ) . $tw . '<p>x</p>AD' . $P( 2 ) === tn_after_paragraph( $P( 2 ) . $tw . $P( 3 ), 'AD' ) );
// Ad unit IDs: whatever is pasted, the 10-digit unit ID comes out.
ok( 'slot: plain id', '2818491480' === tn_ads_slot_id( '2818491480' ) );
ok( 'slot: ids run together', '2818491480' === tn_ads_slot_id( '2385420824641602838542082464160282818491480' ) );
ok( 'slot: whole ad code', '4828035162' === tn_ads_slot_id( '<ins class="adsbygoogle" data-ad-client="ca-pub-3854208246416028" data-ad-slot="4828035162"></ins><script>(adsbygoogle = window.adsbygoogle || []).push({});</script>' ) );
ok( 'slot: empty stays empty', '' === tn_ads_slot_id( '' ) );
$GLOBALS['content'] = '[video width="640" height="360" mp4="https://tourkikanea.gr/wp-content/uploads/2026/12/Ρουμανία.mp4"][/video]<p>κείμενο';
ok( 'video: shortcode file', 'https://tourkikanea.gr/wp-content/uploads/2026/12/%CE%A1%CE%BF%CF%85%CE%BC%CE%B1%CE%BD%CE%AF%CE%B1.mp4' === tn_video_file( (object) array( 'ID' => 1, 'post_content' => $GLOBALS['content'] ) ) );
$GLOBALS['content'] = 'https://example.com/a/clip.webm';
ok( 'video: bare URL', 'https://example.com/a/clip.webm' === tn_video_file( (object) array( 'ID' => 1, 'post_content' => $GLOBALS['content'] ) ) );
$GLOBALS['content'] = '<p>https://www.youtube.com/watch?v=abc</p>';
ok( 'video: youtube has no file', '' === tn_video_file( (object) array( 'ID' => 1, 'post_content' => $GLOBALS['content'] ) ) );
$GLOBALS['content'] = '<p>κείμενο χωρίς βίντεο</p>';
ok( 'video: none', '' === tn_video_file( (object) array( 'ID' => 1, 'post_content' => $GLOBALS['content'] ) ) );
$g = '0d3a9c2e-1b4f-4c6a-9e8d-7f5b3a2c1d0e';
ok( 'bunny: embed link', 0 === strpos( tn_bunny_embed( "https://iframe.mediadelivery.net/embed/12345/$g?autoplay=true" ), '<iframe class="tn-bunny" src="https://player.mediadelivery.net/embed/12345/' . $g . '?preload=false&amp;responsive=true"' ) );
ok( 'bunny: play link', false !== strpos( tn_bunny_embed( "https://player.mediadelivery.net/play/12345/$g" ), "/embed/12345/$g?" ) );
ok( 'bunny: other host or broken id', '' === tn_bunny_embed( "https://evil.example/embed/12345/$g" ) && '' === tn_bunny_embed( 'https://player.mediadelivery.net/embed/12345/"><script>' ) );
$GLOBALS['content'] = "https://player.mediadelivery.net/embed/12345/$g";
ok( 'bunny: counts as video', tn_has_video() );
// Asides (the in-article «Διαβάστε επίσης») are not paragraphs: the ad still lands after the 3rd real one.
$also = '<aside class="tn-readalso"><p><span>Διαβάστε επίσης</span><a href="#">x</a></p></aside>';
ok( 'ad: aside not counted', $P( 2 ) . $also . '<p>x</p>AD' . $P( 2 ) === tn_after_paragraph( $P( 2 ) . $also . $P( 3 ), 'AD' ) );
// Live updates: timed headings only, dated on the start day or the next when earlier than the start.
$start = new DateTimeImmutable( '2026-12-07 22:10:00' );
$live  = tn_live_updates( '<h3>23:45 Νέα δήλωση</h3><p>κείμενο</p><h3>00:20 – Μετά τα μεσάνυχτα</h3><h2>Ιστορικό</h2><h4><strong>22.30</strong>: Πρώτη αντίδραση</h4><h3>12.000 πρόσφυγες</h3>', $start );
ok( 'live: three updates', 3 === count( $live ) );
ok( 'live: same day', '2026-12-07T23:45' === $live[0]['time']->format( 'Y-m-d\TH:i' ) && 'Νέα δήλωση' === $live[0]['headline'] );
ok( 'live: after midnight is next day', '2026-12-08T00:20' === $live[1]['time']->format( 'Y-m-d\TH:i' ) && 'Μετά τα μεσάνυχτα' === $live[1]['headline'] );
ok( 'live: dot time inside markup', '2026-12-07T22:30' === $live[2]['time']->format( 'Y-m-d\TH:i' ) && 'Πρώτη αντίδραση' === $live[2]['headline'] );
$back = tn_live_updates( '<h3>11:05 Άνοιγμα</h3>', new DateTimeImmutable( '2026-12-08 12:52:00' ), new DateTimeImmutable( '2026-12-08 13:30:00' ) );
ok( 'live: earlier event added later stays that day', '2026-12-08T11:05' === $back[0]['time']->format( 'Y-m-d\TH:i' ) );
$next = tn_live_updates( '<h3>01:10 Νύχτα</h3>', new DateTimeImmutable( '2026-12-07 22:10:00' ), new DateTimeImmutable( '2026-12-08 01:30:00' ) );
ok( 'live: past midnight with a later edit is next day', '2026-12-08T01:10' === $next[0]['time']->format( 'Y-m-d\TH:i' ) );
// Most read: counts summed across days, highest first.
ok( 'views: ranked across days', array( 7, 3, 9 ) === tn_rank_views( array( array( 3 => 2, 7 => 1 ), array( 7 => 5, 9 => 1 ), array() ) ) );
// Newsletter box: only when the signup plugin turns the shortcode into a form.
function get_theme_mod() { return $GLOBALS['mod']; }
function do_shortcode( $s ) { return $GLOBALS['plugin'] ? '<form>f</form>' : $s; }
$nl = function () { ob_start(); tn_newsletter_block(); return ob_get_clean(); };
$GLOBALS['mod'] = '';
$GLOBALS['plugin'] = true;
ok( 'newsletter: no shortcode, no box', '' === $nl() );
$GLOBALS['mod'] = '[mailpoet_form id="1"]';
ok( 'newsletter: form shown', false !== strpos( $nl(), '<section class="tn-newsletter"' ) && false !== strpos( $nl(), '<form>f</form>' ) );
$GLOBALS['plugin'] = false;
ok( 'newsletter: plugin off, no raw shortcode', '' === $nl() );
if ( ! function_exists( 'wp_json_encode' ) ) { function wp_json_encode( $d, $f = 0 ) { return json_encode( $d, $f ); } }
ok( 'json-ld: a written </script> cannot close the tag', false === stripos( tn_json_ld( array( array( 'description' => 'a </script><script>x' ) ) ), '</script' ) );
ok( 'views: counted', array( 5 => 2, 7 => 1 ) === tn_count_view( array( 5 => 1, 7 => 1 ), 5 ) );
ok( 'views: new article past the limit is left out', array( 5 => 1, 7 => 1 ) === tn_count_view( array( 5 => 1, 7 => 1 ), 9, 2 ) );
ok( 'views: known article past the limit still counts', array( 5 => 1, 7 => 2 ) === tn_count_view( array( 5 => 1, 7 => 1 ), 7, 2 ) );
ok( 'video: link in a sentence is not a video', ! tn_video_embed( '<p>Δείτε <a href="https://www.youtube.com/watch?v=abc">το βίντεο</a> εδώ.</p>' ) && ! tn_video_embed( 'Όπως είπε στο https://youtu.be/abc χθες' ) );
ok( 'video: link alone on a line or in a paragraph', tn_video_embed( "κείμενο\nhttps://www.youtube.com/watch?v=abc\nκι άλλο" ) && tn_video_embed( '<p>https://vimeo.com/123</p>' ) );
ok( 'video: iframe and [embed]', tn_video_embed( '<iframe width="560" src="https://www.youtube-nocookie.com/embed/abc"></iframe>' ) && tn_video_embed( '[embed]https://youtu.be/abc[/embed]' ) );
ok( 'video head: only the opening 800 bytes count', tn_is_video_head( 'https://youtu.be/abc' ) && ! tn_is_video_head( str_repeat( 'α', 400 ) . "\nhttps://youtu.be/abc" ) );
$GLOBALS['wpdb'] = new class { public $posts = 'wp_posts'; function prepare( $q, $v ) { return $v; } };
ok( 'video sql: the pattern checked on MariaDB and MySQL', 'b7f73ee4eeaf5852351a446ca4994930' === md5( tn_video_where() ) );
ok( 'old video address: first page and page 3', 1 === tn_old_videos_page( '/vinteo/' ) && 1 === tn_old_videos_page( '/vinteo' ) && 3 === tn_old_videos_page( '/vinteo/page/3/' ) );
ok( 'old video address: other paths and a subfolder site', 0 === tn_old_videos_page( '/video/' ) && 0 === tn_old_videos_page( '/vinteo/x/' ) && 0 === tn_old_videos_page( '/a/vinteo/' ) && 2 === tn_old_videos_page( '/blog/vinteo/page/2', '/blog/' ) );
ok( 'video loc: file', array( 'content_loc', 'https://a.gr/up/x.mp4' ) === tn_video_loc( 'https://a.gr/up/x.mp4' ) );
ok( 'video loc: bunny play link becomes the player', array( 'player_loc', 'https://player.mediadelivery.net/embed/12345/0a1b2c3d-1111-2222-3333-444455556666' ) === tn_video_loc( 'https://iframe.mediadelivery.net/play/12345/0A1B2C3D-1111-2222-3333-444455556666' ) );
ok( 'video loc: youtube watch, short link and vimeo', array( 'player_loc', 'https://www.youtube.com/embed/dQw4w9WgXcQ' ) === tn_video_loc( '<p>https://www.youtube.com/watch?feature=x&amp;v=dQw4w9WgXcQ</p>' ) && array( 'player_loc', 'https://www.youtube.com/embed/dQw4w9WgXcQ' ) === tn_video_loc( 'https://youtu.be/dQw4w9WgXcQ' ) && array( 'player_loc', 'https://player.vimeo.com/video/123456' ) === tn_video_loc( 'https://vimeo.com/123456' ) );
ok( 'video loc: a post without a video', null === tn_video_loc( '<p>Δείτε <a href="https://youtu.be/dQw4w9WgXcQ">εδώ</a></p>' ) );
ok( 'video loc: Greek file name is percent-encoded, escaped parts and spaces handled', array( 'content_loc', 'https://a.gr/up/%CE%A6%CE%B9%CE%BD%CF%84%CE%AC%CE%BD-x%20y.mp4' ) === tn_video_loc( 'https://a.gr/up/Φιντάν-x%20y.mp4' ) );
// AdSense: the theme leaves the library to Site Kit only when Site Kit really prints it.
function get_option( $k ) { return isset( $GLOBALS['opt'][ $k ] ) ? $GLOBALS['opt'][ $k ] : array(); }
$GLOBALS['opt'] = array( 'googlesitekit_active_modules' => array( 'analytics-4', 'adsense' ), 'googlesitekit_adsense_settings' => array( 'useSnippet' => true, 'accountID' => 'pub-1' ) );
ok( 'adsense: Site Kit prints it', tn_sitekit_adsense_on() );
$GLOBALS['opt']['googlesitekit_adsense_settings']['useSnippet'] = false;
ok( 'adsense: Site Kit snippet off, theme prints', ! tn_sitekit_adsense_on() );
$GLOBALS['opt'] = array( 'googlesitekit_adsense_settings' => array( 'useSnippet' => true, 'accountID' => 'pub-1' ) );
ok( 'adsense: module inactive, theme prints', ! tn_sitekit_adsense_on() );
echo $fails ? "
$fails FAILED
" : "
ALL PASSED
";
exit( $fails ? 1 : 0 );
