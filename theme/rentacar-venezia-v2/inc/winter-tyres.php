<?php
defined( 'ABSPATH' ) || exit;

/** Owner-confirmed equipment period: November 1 through April 1 inclusive, Europe/Rome. */
function rentacar_venezia_v2_winter_tyres_active( ?DateTimeImmutable $now = null ) {
    $now = ( $now ?? new DateTimeImmutable( 'now' ) )->setTimezone( new DateTimeZone( 'Europe/Rome' ) );
    $day = $now->format( 'm-d' );
    return $day >= '11-01' || $day <= '04-01';
}
