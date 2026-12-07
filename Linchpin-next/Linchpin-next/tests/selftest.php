<?php
/**
 * Self-test for linchpin.php with minimal WordPress stubs.
 * Run: php tests/selftest.php   (exit code 0 = pass)
 */

if ( PHP_SAPI !== 'cli' ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );

/* ---- WordPress stubs ---- */
$GLOBALS['hooks']      = array();
$GLOBALS['transients'] = array();
$GLOBALS['logged_in']  = false;

function add_filter( $hook, $cb, $prio = 10, $args = 1 ) { $GLOBALS['hooks'][ $hook ][] = $cb; }
function add_action( $hook, $cb, $prio = 10, $args = 1 ) { add_filter( $hook, $cb, $prio, $args ); }
function remove_action( $hook, $cb ) {}
function is_user_logged_in() { return $GLOBALS['logged_in']; }
function get_transient( $k ) { return isset( $GLOBALS['transients'][ $k ] ) ? $GLOBALS['transients'][ $k ] : false; }
function set_transient( $k, $v, $ttl ) { $GLOBALS['transients'][ $k ] = $v; return true; }
function delete_transient( $k ) { unset( $GLOBALS['transients'][ $k ] ); return true; }
function is_feed() { return $GLOBALS['is_feed']; }
function get_bloginfo( $k ) { return 'SITE'; }
$GLOBALS['is_feed'] = false;
class WP_Error {
	public $code;
	public $data;
	public $codes = array();
	public function __construct( $code = '', $msg = '', $data = '' ) { $this->code = $code; $this->data = $data; if ( $code ) { $this->codes[] = $code; } }
	public function add( $code, $msg ) { $this->codes[] = $code; }
	public function get_error_codes() { return $this->codes; }
}
class Fake_Request {
	private $route;
	public function __construct( $route ) { $this->route = $route; }
	public function get_route() { return $this->route; }
}
class Fake_Response {
	private $data;
	public function __construct( $data ) { $this->data = $data; }
	public function get_data() { return $this->data; }
	public function set_data( $d ) { $this->data = $d; }
}

require dirname( __DIR__ ) . '/linchpin.php';

$fails = 0;
function check( $label, $ok ) {
	global $fails;
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . "\n";
	if ( ! $ok ) {
		$fails++;
	}
}

use function Linchpin\filter_rest_endpoints;
use function Linchpin\record_failure;
use function Linchpin\check_lockout;
use function Linchpin\clear_failures;
use function Linchpin\guard_private_routes;
use function Linchpin\filter_rest_index;
use function Linchpin\filter_oembed_data;
use function Linchpin\filter_sitemap_provider;

/* users endpoint */
$routes = array( '/wp/v2/posts' => 1, '/wp/v2/users' => 1, '/wp/v2/users/(?P<id>[\d]+)' => 1, '/wp/v2/users/me' => 1 );
check( 'anon: user routes removed', array_keys( filter_rest_endpoints( $routes ) ) === array( '/wp/v2/posts' ) );
$GLOBALS['logged_in'] = true;
check( 'logged in: user routes kept', count( filter_rest_endpoints( $routes ) ) === 4 );
$GLOBALS['logged_in'] = false;

/* lockout */
$_SERVER['REMOTE_ADDR'] = '203.0.113.9';
$user = (object) array( 'ID' => 1 );
for ( $i = 1; $i < Linchpin\MAX_FAILS; $i++ ) {
	record_failure();
}
check( '4 failures: still allowed', check_lockout( $user ) === $user );
record_failure();
check( '5 failures: locked even with a valid user', check_lockout( $user ) instanceof WP_Error );
$_SERVER['REMOTE_ADDR'] = '198.51.100.7';
check( 'other IP not locked', check_lockout( $user ) === $user );
$_SERVER['REMOTE_ADDR'] = '203.0.113.9';
clear_failures();
check( 'clear resets the lock', check_lockout( $user ) === $user );
$_SERVER['REMOTE_ADDR'] = 'not-an-ip';
check( 'bad REMOTE_ADDR uses fixed bucket', Linchpin\client_ip() === 'unknown' );

/* private REST routes */
$r = guard_private_routes( null, null, new Fake_Request( '/mcp/mcp-adapter-default-server' ) );
check( 'anon: /mcp blocked with 401', $r instanceof WP_Error && 401 === $r->data['status'] );
check( 'anon: elementor mcp blocked', guard_private_routes( null, null, new Fake_Request( '/elementor-mcp-composer/v1.0.22' ) ) instanceof WP_Error );
check( 'anon: posts allowed', null === guard_private_routes( null, null, new Fake_Request( '/wp/v2/posts' ) ) );
$GLOBALS['logged_in'] = true;
check( 'logged in: /mcp allowed', null === guard_private_routes( null, null, new Fake_Request( '/mcp' ) ) );
$GLOBALS['logged_in'] = false;

check( 'anon: uppercase /MCP blocked', guard_private_routes( null, null, new Fake_Request( '/MCP/mcp-adapter-default-server' ) ) instanceof WP_Error );
check( 'anon: mixed-case elementor mcp blocked', guard_private_routes( null, null, new Fake_Request( '/Elementor-MCP-Composer/v1' ) ) instanceof WP_Error );

/* IPv6 /64 bucket */
$_SERVER['REMOTE_ADDR'] = '2001:db8:1:2:aaaa::1';
$a = Linchpin\client_ip();
$_SERVER['REMOTE_ADDR'] = '2001:db8:1:2:bbbb::9';
check( 'ipv6: same /64 shares a bucket', $a === Linchpin\client_ip() && '2001:db8:1:2::/64' === $a );
$_SERVER['REMOTE_ADDR'] = '2001:db8:1:3::1';
check( 'ipv6: other /64 separate', $a !== Linchpin\client_ip() );

/* login error text */
$errors = new WP_Error( 'incorrect_password', 'The password you entered for the username admin is incorrect.' );
check( 'wrong password -> generic text', false === strpos( Linchpin\generic_login_error( 'ORIGINAL admin' ), 'admin' ) );
$_SERVER['REMOTE_ADDR'] = '192.0.2.50';
for ( $i = 0; $i < Linchpin\MAX_FAILS; $i++ ) { record_failure(); }
check( '5th failure (now locked) still generic', false === strpos( Linchpin\generic_login_error( 'ORIGINAL admin' ), 'admin' ) );
$errors = new WP_Error( 'linchpin_locked', 'locked' );
check( 'lockout message passes through', 'LOCK' === Linchpin\generic_login_error( 'LOCK' ) );
$errors = new WP_Error( 'test_cookie', 'cookies blocked' );
check( 'cookie error passes through', 'COOKIE' === Linchpin\generic_login_error( 'COOKIE' ) );
$errors = null;

/* lost password limit */
$_SERVER['REMOTE_ADDR'] = '192.0.2.77';
$blocked = 0;
for ( $i = 0; $i < Linchpin\MAX_FAILS + 2; $i++ ) {
	$e = new WP_Error();
	Linchpin\limit_lost_password( $e );
	$blocked += in_array( 'linchpin_locked', $e->get_error_codes(), true ) ? 1 : 0;
}
check( 'lost password: first 5 allowed, then blocked', 2 === $blocked );

/* feed author + comment classes */
$GLOBALS['is_feed'] = true;
check( 'feed author hidden', 'SITE' === Linchpin\filter_feed_author( 'admin' ) );
$GLOBALS['is_feed'] = false;
check( 'page author untouched', 'admin' === Linchpin\filter_feed_author( 'admin' ) );
check( 'comment-author class removed', array( 'comment', 'byuser' ) === Linchpin\filter_comment_class( array( 'comment', 'byuser', 'comment-author-admin' ) ) );

/* REST index */
$idx = filter_rest_index( new Fake_Response( array(
	'namespaces' => array( 'oembed/1.0', 'mcp', 'elementor-mcp-composer/v1.0.22', 'wp/v2', 'wp-abilities/v1' ),
	'routes'     => array( '/' => 1, '/mcp' => 1, '/wp/v2/posts' => 1, '/wp/v2/users' => 1 ),
) ) )->get_data();
check( 'index: private namespaces hidden', $idx['namespaces'] === array( 'oembed/1.0', 'wp/v2' ) );
check( 'index: private and user routes hidden', array_keys( $idx['routes'] ) === array( '/', '/wp/v2/posts' ) );

/* oEmbed + sitemap */
check( 'oembed author removed', filter_oembed_data( array( 'title' => 't', 'author_name' => 'admin', 'author_url' => 'u' ) ) === array( 'title' => 't' ) );
check( 'users sitemap dropped', false === filter_sitemap_provider( 'p', 'users' ) && 'p' === filter_sitemap_provider( 'p', 'posts' ) );

echo $fails ? "\n$fails FAILED\n" : "\nALL PASSED\n";
exit( $fails ? 1 : 0 );
