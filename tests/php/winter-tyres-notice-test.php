<?php
/** Confirm the unverified equipment claim is opt-in, translated and shared. */
define( 'ABSPATH', __DIR__ . '/' );
function esc_html_e( $text, $domain ) { echo $text; }
$root = dirname( __DIR__, 2 );
$template = $root . '/theme/rentacar-venezia-v2/template-parts/global/winter-tyres-notice.php';
function winter_assert( $condition, $message ) {
    if ( ! $condition ) { fwrite( STDERR, "FAIL: $message\n" ); exit( 1 ); }
}
ob_start(); include $template; $disabled = ob_get_clean();
winter_assert( '' === $disabled, 'Unconfirmed equipment claim is hidden' );
define( 'RENTACAR_WINTER_TYRES_CONFIRMED', true );
ob_start(); include $template; $enabled = ob_get_clean();
winter_assert( false !== strpos( $enabled, 'All our cars are equipped with winter tyres.' ), 'Confirmed statement rendered' );
winter_assert( false !== strpos( $enabled, 'class="notice winter-tyres-notice"' ), 'Existing notice styling' );
winter_assert( false !== strpos( $enabled, 'aria-hidden="true"' ), 'Decorative icon hidden' );
winter_assert( false === strpos( file_get_contents( $template ), 'christmas_active' ), 'Independent of Christmas schedule' );
foreach ( array( 'front-page.php', 'page-templates/template-fleet.php' ) as $file ) {
    winter_assert( false !== strpos( file_get_contents( $root . '/theme/rentacar-venezia-v2/' . $file ), "get_template_part( 'template-parts/global/winter-tyres-notice' )" ), 'Shared notice in ' . $file );
}
echo "Winter tyres notice checks passed.\n";
