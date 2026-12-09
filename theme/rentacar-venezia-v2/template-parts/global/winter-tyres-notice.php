<?php
defined( 'ABSPATH' ) || exit;

if ( ! rentacar_venezia_v2_winter_tyres_active() ) {
    return;
}
?>
<aside class="notice winter-tyres-notice">
    <svg class="notice__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2v20M3.34 7l17.32 10M3.34 17 20.66 7M8 4l4 4 4-4M8 20l4-4 4 4M4 11l4-1-1-4M17 18l-1-4 4-1M4 13l4 1-1 4M17 6l-1 4 4 1"/></svg>
    <span><?php esc_html_e( 'All our cars are equipped with winter tyres.', 'rentacar-venezia-v2' ); ?></span>
</aside>
