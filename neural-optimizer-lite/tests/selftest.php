<?php
/**
 * Self-test for neural-optimizer-lite.php with minimal WordPress stubs.
 * Run: php tests/selftest.php   (exit code 0 = pass)
 * strip_assets() caches its decision per request, so the logged-in case runs
 * in a second process: php tests/selftest.php nonlean (started automatically).
 */
if ( PHP_SAPI !== 'cli' ) {
	exit;
}
define( 'ABSPATH', __DIR__ . '/' );
$mode = isset( $argv[1] ) ? $argv[1] : 'lean';

$S = array(
	'logged_in' => false, 'stylesheet' => 'tourkikanea-child', 'view' => 'front',
	'meta' => '', 'content' => '<p>text</p>',
	'posts' => array(), 'options' => array(), 'sidebars' => array(),
);
function add_action() {}
function add_filter() {}
function remove_action() {}
function remove_filter() {}
function is_admin() { return false; }
function is_customize_preview() { return false; }
function is_user_logged_in() { global $S; return $S['logged_in']; }
function get_stylesheet() { global $S; return $S['stylesheet']; }
function is_front_page() { global $S; return 'front' === $S['view']; }
function is_home() { return false; }
function is_archive() { global $S; return 'archive' === $S['view']; }
function is_search() { return false; }
function is_404() { return false; }
function is_singular( $t ) { global $S; return 'post' === $S['view']; }
function get_queried_object_id() { return 7; }
function get_post_meta() { global $S; return $S['meta']; }
function get_post_field( $field, $id ) { global $S; return isset( $S['posts'][ $id ] ) ? $S['posts'][ $id ] : $S['content']; }
function get_option( $name ) { global $S; return isset( $S['options'][ $name ] ) ? $S['options'][ $name ] : false; }
function wp_get_sidebars_widgets() { global $S; return $S['sidebars']; }

class Dep { public $src; public function __construct( $s ) { $this->src = $s; } }
class Deps {
	public $queue; public $registered = array();
	public function __construct( $map ) { foreach ( $map as $h => $s ) { $this->registered[ $h ] = new Dep( $s ); } $this->queue = array_keys( $map ); }
	public function dequeue( $h ) { $this->queue = array_values( array_diff( $this->queue, array( $h ) ) ); }
}
$GLOBALS['styles']  = null;
$GLOBALS['scripts'] = null;
function wp_styles() { return $GLOBALS['styles']; }
function wp_scripts() { return $GLOBALS['scripts']; }

require dirname( __DIR__ ) . '/neural-optimizer-lite.php';

$fails = 0;
function check( $label, $ok ) { global $fails; echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . "\n"; $fails += $ok ? 0 : 1; }
function lean( $over ) { global $S; $keep = $S; $S = array_merge( $S, $over ); $r = NeuralLite\is_lean_request(); $S = $keep; return $r; }

if ( 'lean' === $mode ) {
	check( 'front page, visitor: lean', lean( array() ) );
	check( 'archive, visitor: lean', lean( array( 'view' => 'archive' ) ) );
	check( 'plain post: lean', lean( array( 'view' => 'post' ) ) );
	check( 'Elementor-built post: not lean', ! lean( array( 'view' => 'post', 'meta' => 'builder' ) ) );
	check( 'post with metform shortcode: not lean', ! lean( array( 'view' => 'post', 'content' => '[metform form_id="3"]' ) ) );
	check( 'post with elementor markup: not lean', ! lean( array( 'view' => 'post', 'content' => '<div class="elementor-widget">' ) ) );
	check( 'post with synced pattern holding a form: not lean', ! lean( array(
		'view' => 'post', 'content' => '<!-- wp:block {"ref":812} /-->', 'posts' => array( 812 => '<!-- wp:metform/form /-->' ),
	) ) );
	check( 'post with plain synced pattern: lean', lean( array(
		'view' => 'post', 'content' => '<!-- wp:block {"ref":812} /-->', 'posts' => array( 812 => '<p>hi</p>' ),
	) ) );
	check( 'page (not post): not lean', ! lean( array( 'view' => 'page' ) ) );
	check( 'logged in: not lean', ! lean( array( 'logged_in' => true ) ) );
	check( 'other theme active: not lean', ! lean( array( 'stylesheet' => 'dnews' ) ) );
	check( 'Elementor Pro Theme Builder conditions: not lean', ! lean( array( 'options' => array( 'elementor_pro_theme_builder_conditions' => array( 'header' => array( 12 => array( 'include/general' ) ) ) ) ) ) );
	check( 'Elementor maintenance mode: not lean', ! lean( array( 'options' => array( 'elementor_maintenance_mode_mode' => 'coming_soon' ) ) ) );
	check( 'sidebar text widget with metform: not lean', ! lean( array(
		'view'     => 'post',
		'sidebars' => array( 'tn-sidebar' => array( 'text-3' ) ),
		'options'  => array( 'widget_text' => array( 3 => array( 'text' => '[metform form_id="3"]' ) ) ),
	) ) );
	check( 'sidebar Elementor template widget: not lean', ! lean( array( 'sidebars' => array( 'tn-sidebar' => array( 'elementor-library-2' ) ) ) ) );
	check( 'sidebar plain widgets: lean', lean( array(
		'sidebars' => array( 'tn-sidebar' => array( 'search-2', 'text-3' ), 'other' => array( 'elementor-library-2' ) ),
		'options'  => array( 'widget_text' => array( 3 => array( 'text' => 'hello' ) ) ),
	) ) );
	$_GET['elementor-preview'] = '9';
	check( 'elementor preview: not lean', ! lean( array() ) );
	unset( $_GET['elementor-preview'] );
} else {
	$S['logged_in'] = true;
}

$style_map  = array(
	'font-awesome'              => 'https://x/wp-content/plugins/elementor/assets/lib/font-awesome/css/all.min.css',
	'elementor-post-9'          => 'https://x/wp-content/uploads/elementor/css/post-9.css',
	'google-fonts-1'            => 'https://fonts.googleapis.com/css?family=Roboto',
	'elementor-gf-local-roboto' => 'https://x/wp-content/uploads/elementor/google-fonts/css/roboto.css',
	'esbmrk'                    => 'https://x/wp-content/plugins/easy-bookmark/public/assets/css/bookmark.css',
	'tn-style'                  => 'https://x/wp-content/themes/tourkikanea-child/style.css',
);
$script_map = array(
	'jquery'             => false, // alias handle without a URL
	'elementor-frontend' => 'https://x/wp-content/plugins/elementor/assets/js/frontend.min.js',
	'metform-app'        => 'https://x/wp-content/plugins/metform/build/frontend/app/index.js',
	'esbmrk'             => 'https://x/wp-content/plugins/easy-bookmark/public/assets/js/public.js',
);
$GLOBALS['styles']  = new Deps( $style_map );
$GLOBALS['scripts'] = new Deps( $script_map );
NeuralLite\strip_assets();

if ( 'lean' === $mode ) {
	check( 'styles kept: bookmark + theme', array( 'esbmrk', 'tn-style' ) === $GLOBALS['styles']->queue );
	check( 'scripts kept: jquery + bookmark', array( 'jquery', 'esbmrk' ) === $GLOBALS['scripts']->queue );
	passthru( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' nonlean', $code );
	$fails += $code ? 1 : 0;
} else {
	check( 'logged in: all styles kept', array_keys( $style_map ) === $GLOBALS['styles']->queue );
	check( 'logged in: all scripts kept', array_keys( $script_map ) === $GLOBALS['scripts']->queue );
	exit( $fails ? 1 : 0 );
}

echo $fails ? "\n$fails FAILED\n" : "\nALL PASSED\n";
exit( $fails ? 1 : 0 );
