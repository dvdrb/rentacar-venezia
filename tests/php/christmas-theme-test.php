<?php
/** Calendar and LiteSpeed contract checks, with no WordPress/database bootstrap. */
define( 'ABSPATH', __DIR__ . '/' );
function add_action() {}
function apply_filters( $tag, $value ) { return 7200; }
function do_action( $tag, ...$args ) { $GLOBALS['actions'][ $tag ] = $args; }
require_once dirname( __DIR__, 2 ) . '/theme/rentacar-venezia-v2/inc/christmas.php';
function christmas_assert( $value, $message ) {
    if ( ! $value ) { fwrite( STDERR, "FAIL: $message\n" ); exit( 1 ); }
}
foreach ( array(
    '2026-11-30 23:59:59 Europe/Rome' => false,
    '2026-12-01 00:00:00 Europe/Rome' => true,
    '2026-12-31 23:59:59 Europe/Rome' => true,
    '2027-01-01 00:00:00 Europe/Rome' => true,
    '2027-01-06 23:59:59 Europe/Rome' => true,
    '2027-01-07 00:00:00 Europe/Rome' => false,
    '2027-07-01 12:00:00 Europe/Rome' => false,
    '2027-12-01 00:00:00 Europe/Rome' => true,
    '2026-11-30 23:00:00 UTC' => true,
    '2027-01-06 23:00:00 UTC' => false,
) as $date => $active ) {
    christmas_assert( rentacar_venezia_v2_christmas_active( new DateTimeImmutable( $date ) ) === $active, $date );
}
foreach ( array( '2026-11-30', '2027-01-06' ) as $date ) {
    $now = new DateTimeImmutable( "$date 23:59:59 Europe/Rome" );
    christmas_assert( 1 === rentacar_venezia_v2_christmas_cache_ttl( 604800, $now ), 'Cache ends exactly at boundary' );
}
$now = new DateTimeImmutable( '2026-12-09 12:00:00 Europe/Rome' );
christmas_assert( 60 === rentacar_venezia_v2_christmas_cache_ttl( 60, $now ), 'Shorter TTL preserved' );
christmas_assert( 0 === rentacar_venezia_v2_christmas_cache_ttl( 0, $now ), 'Zero TTL preserved' );
christmas_assert( 43200 === rentacar_venezia_v2_christmas_cache_ttl( 604800, $now ), 'Long TTL bounded' );
foreach ( array( '2027-03-28' => 82800, '2027-10-31' => 90000 ) as $date => $seconds ) {
    christmas_assert( $seconds === rentacar_venezia_v2_christmas_cache_ttl( 604800, new DateTimeImmutable( "$date 00:00:00 Europe/Rome" ) ), 'DST calendar day' );
}
rentacar_venezia_v2_christmas_cache_control();
christmas_assert( $GLOBALS['actions']['litespeed_control_set_ttl'][0] <= 7200, 'LiteSpeed action never extends TTL' );
eval( 'namespace LiteSpeed; class Control { public static function is_stale() { return true; } }' );
rentacar_venezia_v2_christmas_cache_control();
christmas_assert( isset( $GLOBALS['actions']['litespeed_control_set_nocache'] ), 'Stale cache is bypassed' );
echo "Christmas calendar and cache checks passed.\n";
