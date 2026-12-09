<?php
/** Optional installed-plugin contract test; no WordPress bootstrap or database connection. */
$plugin = getenv( 'LITESPEED_PLUGIN_DIR' );
if ( ! $plugin ) {
    echo "SKIP: Set LITESPEED_PLUGIN_DIR to verify the installed LiteSpeed API.\n";
    exit( 0 );
}
define( 'ABSPATH', __DIR__ . '/' );
define( 'WPINC', 'wp-includes' );
preg_match( '/Version:\s+(\S+)/', file_get_contents( $plugin . '/litespeed-cache.php' ), $version );
define( 'LSCWP_V', $version[1] );
// Use WordPress's real hook dispatcher, without loading WordPress or its database.
$wp_includes = dirname( $plugin, 3 ) . '/wp-includes/';
require_once $wp_includes . 'plugin.php';
spl_autoload_register( static function ( $class ) use ( $plugin ) {
    if ( 0 === strpos( $class, 'LiteSpeed\\' ) ) {
        $file = $plugin . '/src/' . strtolower( substr( $class, strlen( 'LiteSpeed\\' ) ) ) . '.cls.php';
        if ( is_file( $file ) ) { require_once $file; }
    }
} );
require_once dirname( __DIR__, 2 ) . '/theme/rentacar-venezia-v2/inc/christmas.php';
function api_assert( $value, $message ) {
    if ( ! $value ) { fwrite( STDERR, "FAIL: $message\n" ); exit( 1 ); }
}
function is_multisite() { return false; }
function is_network_admin() { return false; }
function is_front_page() { return true; }
$api = new \LiteSpeed\API();
$api->init();
$control = \LiteSpeed\Control::cls();
$flags = new ReflectionProperty( \LiteSpeed\Control::class, '_control' );
$flags->setAccessible( true );
$custom_ttl = new ReflectionProperty( \LiteSpeed\Control::class, '_custom_ttl' );
$custom_ttl->setAccessible( true );
// Exercise effective configured TTL selection, including the private TTL, without stored options.
$control->set_conf( array(
    \LiteSpeed\Base::O_PURGE_TIMED_URLS => array(),
    \LiteSpeed\Base::O_PURGE_TIMED_URLS_TIME => '',
    \LiteSpeed\Base::O_CACHE_TTL_FRONTPAGE => 604800,
    \LiteSpeed\Base::O_CACHE_TTL_PRIV => 60,
) );
foreach ( array( false, true ) as $private ) {
    $flags->setValue( null, \LiteSpeed\Control::BM_CACHEABLE | ( $private ? \LiteSpeed\Control::BM_PRIVATE : 0 ) );
    $custom_ttl->setValue( null, 0 );
    $expected = $private ? 60 : 604800;
    api_assert( $expected === apply_filters( 'litespeed_control_ttl', 0 ), 'Configured public/private TTL selected' );
    do_action( 'litespeed_control_finalize', false );
    // Seven days may cross a boundary when this contract test is run near the season change.
    api_assert( $control->get_ttl() <= $expected, 'Configured TTL never extended' );
    api_assert( $private === \LiteSpeed\Control::is_private(), 'Configured response privacy preserved' );
}
$setter_calls = 0;
add_action( 'litespeed_control_set_ttl', static function () use ( &$setter_calls ) { ++$setter_calls; }, 20 );
foreach ( array(
    'public short' => array( \LiteSpeed\Control::BM_CACHEABLE, 60 ),
    'public long' => array( \LiteSpeed\Control::BM_CACHEABLE, 40000000 ),
    'private short' => array( \LiteSpeed\Control::BM_CACHEABLE | \LiteSpeed\Control::BM_PRIVATE, 60 ),
    'private long' => array( \LiteSpeed\Control::BM_CACHEABLE | \LiteSpeed\Control::BM_PRIVATE, 40000000 ),
    'uncacheable' => array( \LiteSpeed\Control::BM_CACHEABLE | \LiteSpeed\Control::BM_NOTCACHEABLE, 40000000 ),
    'hard nocache forced' => array( \LiteSpeed\Control::BM_NOCACHE_HARD | \LiteSpeed\Control::BM_FORCED_CACHEABLE, 40000000 ),
    'stale public' => array( \LiteSpeed\Control::BM_CACHEABLE | \LiteSpeed\Control::BM_STALE, 40000000 ),
    'stale private' => array( \LiteSpeed\Control::BM_CACHEABLE | \LiteSpeed\Control::BM_PRIVATE | \LiteSpeed\Control::BM_STALE, 40000000 ),
    'stale forced' => array( \LiteSpeed\Control::BM_FORCED_CACHEABLE | \LiteSpeed\Control::BM_STALE, 40000000 ),
) as $name => list( $initial_flags, $ttl ) ) {
    $flags->setValue( null, $initial_flags );
    $custom_ttl->setValue( null, $ttl );
    $setter_calls = 0;
    $cacheable = (bool) apply_filters( 'litespeed_control_cacheable', false );
    api_assert( $ttl === apply_filters( 'litespeed_control_ttl', 0 ), "$name: API reads effective TTL" );
    do_action( 'litespeed_control_finalize', false );
    $stale = (bool) ( $initial_flags & \LiteSpeed\Control::BM_STALE );
    $header = $control->output();
    api_assert( (bool) ( $initial_flags & \LiteSpeed\Control::BM_PRIVATE ) === \LiteSpeed\Control::is_private(), "$name: privacy unchanged" );
    if ( ! $cacheable || $stale ) {
        api_assert( ! \LiteSpeed\Control::is_cacheable(), "$name: remains uncacheable, even when forced" );
        api_assert( 'X-LiteSpeed-Cache-Control: no-cache' === $header, "$name: actual no-cache header" );
        api_assert( $ttl === $control->get_ttl() && 0 === $setter_calls, "$name: TTL untouched" );
    } else {
        api_assert( (bool) \LiteSpeed\Control::is_cacheable(), "$name: caching preserved" );
        $visibility = \LiteSpeed\Control::is_private() ? 'private' : 'public';
        api_assert( 'X-LiteSpeed-Cache-Control: ' . $visibility . ',max-age=' . $control->get_ttl() === $header, "$name: actual public/private header" );
        api_assert( ( rentacar_venezia_v2_christmas_cache_ttl( $ttl ) < $ttl ? 1 : 0 ) === $setter_calls, "$name: setter only for boundary-crossing TTL" );
        api_assert( $control->get_ttl() <= $ttl, "$name: effective TTL never extended" );
    }
}
echo "Installed LiteSpeed API checks passed (real API hooks, Control state and TTL setter).\n";
