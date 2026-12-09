<?php
/** Check the owner-confirmed equipment window and shared notice rendering. */
define( 'ABSPATH', __DIR__ . '/' );
function esc_html_e( $text, $domain ) { echo $text; }
$root = dirname( __DIR__, 2 );
$template = $root . '/theme/rentacar-venezia-v2/template-parts/global/winter-tyres-notice.php';
function winter_assert( $condition, $message ) {
    if ( ! $condition ) { fwrite( STDERR, "FAIL: $message\n" ); exit( 1 ); }
}
require_once $root . '/theme/rentacar-venezia-v2/inc/winter-tyres.php';
foreach ( array(
    '2026-10-31 23:59:59 Europe/Rome' => false,
    '2026-11-01 00:00:00 Europe/Rome' => true,
    '2027-01-07 00:00:00 Europe/Rome' => true,
    '2027-04-01 23:59:59 Europe/Rome' => true,
    '2027-04-02 00:00:00 Europe/Rome' => false,
    '2027-07-01 Europe/Rome' => false,
    '2027-11-01 Europe/Rome' => true,
    '2028-02-29 Europe/Rome' => true,
    '2026-10-31 23:00:00 UTC' => true,
    '2027-04-01 22:00:00 UTC' => false,
) as $date => $active ) {
    winter_assert( $active === rentacar_venezia_v2_winter_tyres_active( new DateTimeImmutable( $date ) ), $date );
}
ob_start(); include $template; $enabled = ob_get_clean();
if ( ! rentacar_venezia_v2_winter_tyres_active() ) {
    winter_assert( '' === $enabled, 'Notice hidden outside equipment window' );
    echo "Winter tyres boundary and off-season rendering checks passed.\n";
    exit( 0 );
}
winter_assert( false !== strpos( $enabled, 'All our cars are equipped with winter tyres.' ), 'Confirmed statement rendered' );
winter_assert( false !== strpos( $enabled, 'class="notice winter-tyres-notice"' ), 'Existing notice styling' );
winter_assert( false !== strpos( $enabled, 'aria-hidden="true"' ), 'Decorative icon hidden' );
winter_assert( false === strpos( file_get_contents( $template ), 'christmas_active' ), 'Independent of Christmas schedule' );
foreach ( array( 'front-page.php', 'page-templates/template-fleet.php' ) as $file ) {
    winter_assert( false !== strpos( file_get_contents( $root . '/theme/rentacar-venezia-v2/' . $file ), "get_template_part( 'template-parts/global/winter-tyres-notice' )" ), 'Shared notice in ' . $file );
}
echo "Winter tyres notice checks passed.\n";
