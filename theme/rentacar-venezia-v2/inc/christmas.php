<?php
defined( 'ABSPATH' ) || exit;

/** One annual switch for every seasonal asset and decoration, independent of the WP timezone. */
function rentacar_venezia_v2_christmas_active( ?DateTimeImmutable $now = null ) {
    $now = ( $now ?? new DateTimeImmutable( 'now' ) )->setTimezone( new DateTimeZone( 'Europe/Rome' ) );
    $day = $now->format( 'm-d' );
    return $day >= '12-01' || $day <= '01-06';
}

/** Keep a cached response inside its Rome calendar day, including both seasonal boundaries. */
function rentacar_venezia_v2_christmas_cache_ttl( $ttl, ?DateTimeImmutable $now = null ) {
    $now = ( $now ?? new DateTimeImmutable( 'now' ) )->setTimezone( new DateTimeZone( 'Europe/Rome' ) );
    $remaining = $now->modify( 'tomorrow midnight' )->getTimestamp() - $now->getTimestamp();
    return min( max( 0, (int) $ttl ), $remaining );
}

/** LiteSpeed owns the page cache; never extend a shorter TTL or enable an uncacheable response. */
function rentacar_venezia_v2_christmas_cache_control() {
    $ttl = (int) apply_filters( 'litespeed_control_ttl', 0 );
    if ( $ttl > 0 ) {
        do_action( 'litespeed_control_set_ttl', rentacar_venezia_v2_christmas_cache_ttl( $ttl ), 'Rome seasonal boundary' );
    }
    // Stale delivery would defeat an exact calendar boundary. Leave these responses uncached.
    if ( class_exists( '\\LiteSpeed\\Control' ) && \LiteSpeed\Control::is_stale() ) {
        do_action( 'litespeed_control_set_nocache', 'Seasonal boundary requires fresh pages' );
    }
}
add_action( 'litespeed_control_finalize', 'rentacar_venezia_v2_christmas_cache_control', 100 );

/** Browsers and generic proxies must revalidate HTML; LiteSpeed retains its separate bounded TTL. */
function rentacar_venezia_v2_christmas_browser_cache_control() {
    if ( ! is_admin() && ! is_feed() && ! is_embed() ) {
        header( 'Cache-Control: no-cache, must-revalidate, max-age=0' );
    }
}
add_action( 'template_redirect', 'rentacar_venezia_v2_christmas_browser_cache_control', 100 );
