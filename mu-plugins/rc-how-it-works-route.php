<?php
/**
 * Plugin Name: G&D How It Works Canonical Route
 */

defined( 'ABSPATH' ) || exit;

function rc_hiw_en_url() {
    return home_url( '/en/how-it-works/' );
}

/**
 * Serve English page #5035 at the clean public route.
 */
add_action( 'init', function() {
    add_rewrite_rule(
        '^en/how-it-works/?$',
        'index.php?page_id=5035',
        'top'
    );
}, 1 );

/**
 * Make WordPress treat the clean route as page #5035's public permalink.
 *
 * This also helps menus, Polylang, sitemaps and anything using get_permalink().
 */
add_filter( 'page_link', function( $url, $post_id, $sample ) {
    if ( 5035 === (int) $post_id ) {
        return rc_hiw_en_url();
    }

    return $url;
}, 50, 3 );

/**
 * Prevent canonical logic from sending the clean EN route back to Italian
 * or to the underlying -2 permalink.
 */
add_filter( 'redirect_canonical', function( $redirect_url, $requested_url ) {
    $path = (string) wp_parse_url( $requested_url, PHP_URL_PATH );
    $path = '/' . trim( $path, '/' ) . '/';

    if ( '/en/how-it-works/' === $path ) {
        return false;
    }

    return $redirect_url;
}, 50, 2 );

/**
 * Permanently redirect the old public English route.
 */
add_action( 'template_redirect', function() {
    $path = isset( $_SERVER['REQUEST_URI'] )
        ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH )
        : '';

    $path = '/' . trim( $path, '/' ) . '/';

    if ( '/en/how-it-works-2/' === $path ) {
        wp_safe_redirect( rc_hiw_en_url(), 301 );
        exit;
    }
}, 0 );

/**
 * Imported English editor content may still contain /how-it-works/
 * or /en/how-it-works-2/. Normalize those links at render time.
 */
add_filter( 'the_content', function( $content ) {
    if ( ! is_string( $content ) || false === stripos( $content, 'how-it-works' ) ) {
        return $content;
    }

    $language = function_exists( 'pll_current_language' )
        ? pll_current_language( 'slug' )
        : '';

    if ( 'en' !== $language ) {
        return $content;
    }

    $site_host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
    $canonical = rc_hiw_en_url();

    return preg_replace_callback(
        '#(\bhref\s*=\s*)(["\'])([^"\']+)\2#i',
        function( $match ) use ( $site_host, $canonical ) {
            $href = html_entity_decode( $match[3], ENT_QUOTES, 'UTF-8' );
            $host = strtolower( (string) wp_parse_url( $href, PHP_URL_HOST ) );

            if (
                $host &&
                $host !== $site_host &&
                'rentacarvenezia.it' !== $host &&
                'www.rentacarvenezia.it' !== $host
            ) {
                return $match[0];
            }

            $path = '/' . trim(
                (string) wp_parse_url( $href, PHP_URL_PATH ),
                '/'
            ) . '/';

            if ( ! in_array(
                $path,
                array(
                    '/how-it-works/',
                    '/en/how-it-works/',
                    '/en/how-it-works-2/',
                ),
                true
            ) ) {
                return $match[0];
            }

            $query = (string) wp_parse_url( $href, PHP_URL_QUERY );
            $fragment = (string) wp_parse_url( $href, PHP_URL_FRAGMENT );

            $url = $canonical;

            if ( '' !== $query ) {
                $url .= '?' . $query;
            }

            if ( '' !== $fragment ) {
                $url .= '#' . $fragment;
            }

            return $match[1] . $match[2] . esc_url( $url ) . $match[2];
        },
        $content
    );
}, 25 );

/**
 * Rank Math sitemap must publish the clean English public route,
 * not the underlying WordPress -2 permalink.
 */
add_filter( 'rank_math/sitemap/entry', function( $entry, $type, $object ) {
    if (
        is_object( $object ) &&
        isset( $object->ID ) &&
        5035 === (int) $object->ID
    ) {
        $entry['loc'] = rc_hiw_en_url();
    }

    return $entry;
}, 100, 3 );
