<?php
defined( 'ABSPATH' ) || exit;

/** One annual switch for every seasonal asset and decoration, independent of the WP timezone. */
function rentacar_venezia_v2_christmas_active( ?DateTimeImmutable $now = null ) {
    $now = ( $now ?? new DateTimeImmutable( 'now' ) )->setTimezone( new DateTimeZone( 'Europe/Rome' ) );
    $day = $now->format( 'm-d' );
    return $day >= '12-01' || $day <= '01-06';
}

/** Preserve the existing lifetime unless it crosses the next Rome seasonal boundary. */
function rentacar_venezia_v2_christmas_cache_ttl( $ttl, ?DateTimeImmutable $now = null ) {
    $ttl = (int) $ttl;
    if ( $ttl <= 0 ) {
        return $ttl;
    }
    $now = ( $now ?? new DateTimeImmutable( 'now' ) )->setTimezone( new DateTimeZone( 'Europe/Rome' ) );
    $year = (int) $now->format( 'Y' );
    if ( rentacar_venezia_v2_christmas_active( $now ) ) {
        $boundary = $now->setDate( $year + ( '12' === $now->format( 'm' ) ? 1 : 0 ), 1, 7 );
    } else {
        $boundary = $now->setDate( $year, 12, 1 );
    }
    $remaining = $boundary->setTime( 0, 0, 0 )->getTimestamp() - $now->getTimestamp();
    return min( $ttl, $remaining );
}

/** Bound LiteSpeed expiry without relaxing privacy or existing no-cache decisions. */
function rentacar_venezia_v2_christmas_cache_control() {
    if ( ! apply_filters( 'litespeed_control_cacheable', false ) ) {
        return;
    }
    // Soft no-cache can be overridden by forced caching in the installed LiteSpeed API.
    if ( class_exists( '\\LiteSpeed\\Control' ) && \LiteSpeed\Control::is_stale() ) {
        \LiteSpeed\Control::set_nocache_hard( 'Seasonal boundary requires fresh pages' );
        return;
    }
    $ttl = (int) apply_filters( 'litespeed_control_ttl', 0 );
    $bounded_ttl = rentacar_venezia_v2_christmas_cache_ttl( $ttl );
    if ( $bounded_ttl < $ttl ) {
        do_action( 'litespeed_control_set_ttl', $bounded_ttl, 'Rome seasonal boundary' );
    }
}
add_action( 'litespeed_control_finalize', 'rentacar_venezia_v2_christmas_cache_control', 100 );
