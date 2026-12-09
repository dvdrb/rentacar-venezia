<?php
/** Calendar and LiteSpeed contract checks, with no WordPress/database bootstrap. */
define( 'ABSPATH', __DIR__ . '/' );
function add_action( $tag ) { $GLOBALS['registered_actions'][] = $tag; }
function apply_filters( $tag, $value ) { return $GLOBALS['filters'][ $tag ] ?? $value; }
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

foreach ( array(
    array( '2026-12-09 12:00:00 Europe/Rome', 604800, 604800 ),
    array( '2027-07-01 12:00:00 Europe/Rome', 604800, 604800 ),
    array( '2026-11-30 12:00:00 Europe/Rome', 43200, 43200 ),
    array( '2026-11-30 12:00:00 Europe/Rome', 43201, 43200 ),
    array( '2027-01-06 12:00:00 Europe/Rome', 86400, 43200 ),
    array( '2026-12-01 00:00:00 Europe/Rome', 40000000, 37 * 86400 ),
    array( '2027-01-01 00:00:00 Europe/Rome', 40000000, 6 * 86400 ),
    array( '2027-01-07 00:00:00 Europe/Rome', 40000000, 328 * 86400 ),
    array( '2027-03-28 00:00:00 Europe/Rome', 40000000, 248 * 86400 ),
    array( '2027-10-31 00:00:00 Europe/Rome', 40000000, 31 * 86400 + 3600 ),
    array( '2026-11-30 22:59:59 UTC', 60, 1 ),
    array( '2027-01-06 22:59:59 UTC', 60, 1 ),
    array( '2026-12-09 Europe/Rome', 0, 0 ),
    array( '2026-12-09 Europe/Rome', -1, -1 ),
) as list( $date, $ttl, $expected ) ) {
    christmas_assert( $expected === rentacar_venezia_v2_christmas_cache_ttl( $ttl, new DateTimeImmutable( $date ) ), "TTL $ttl at $date" );
}
christmas_assert( ! in_array( 'template_redirect', $GLOBALS['registered_actions'], true ), 'No global header override registered' );
$GLOBALS['filters'] = array( 'litespeed_control_cacheable' => false, 'litespeed_control_ttl' => 40000000 );
rentacar_venezia_v2_christmas_cache_control();
christmas_assert( empty( $GLOBALS['actions'] ), 'Uncacheable response unchanged' );
$GLOBALS['filters']['litespeed_control_cacheable'] = true;
foreach ( array( 0, -1, 1 ) as $ttl ) {
    $GLOBALS['filters']['litespeed_control_ttl'] = $ttl;
    rentacar_venezia_v2_christmas_cache_control();
    christmas_assert( empty( $GLOBALS['actions'] ), 'Nonpositive/short TTL does not invoke setter' );
}
$GLOBALS['filters']['litespeed_control_ttl'] = 40000000;
rentacar_venezia_v2_christmas_cache_control();
christmas_assert( $GLOBALS['actions']['litespeed_control_set_ttl'][0] < 40000000, 'Long TTL shortened at boundary' );
echo "Christmas calendar and cache checks passed.\n";
