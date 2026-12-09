<?php
/**
 * Plugin Name: Rentacar Venezia - Fleet Migration Redirects
 * Description: Permanent redirects for historical fleet URLs changed during the 2026 fleet migration.
 */

defined('ABSPATH') || exit;

add_action('template_redirect', function () {
    if (is_admin()) {
        return;
    }

    $request_uri = $_SERVER['REQUEST_URI'] ?? '';
    $path = wp_parse_url($request_uri, PHP_URL_PATH);

    if (!$path) {
        return;
    }

    $path = '/' . trim($path, '/') . '/';

    $redirects = [

        // Mercedes-Benz Vito 2.2
        '/en/cars/rent-a-car-mercedes-v-class-2/' =>
            '/en/cars/mercedes-benz-vito-2-2-2/',

        '/ro/cars/rent-a-car-mercedes-v-class-3/' =>
            '/ro/cars/mercedes-benz-vito-2-2-3/',

        '/ru/cars/rent-a-car-mercedes-v-class/' =>
            '/ru/cars/mercedes-benz-vito-2-2-4/',

        // Fiat Tipo Hatchback
        '/en/cars/fiat-tipo-2/' =>
            '/en/cars/fiat-tipo-hatchback-2/',

        '/ro/cars/chirie-automobile-in-treviso-airport/' =>
            '/ro/cars/fiat-tipo-hatchback-3/',

        '/ru/cars/fiat-tipo/' =>
            '/ru/cars/fiat-tipo-hatchback-4/',

        // Ford Fiesta
        '/en/cars/4018-2/' =>
            '/en/cars/ford-fiesta-2/',

        '/ro/cars/4018-3/' =>
            '/ro/cars/ford-fiesta-3/',

        '/ru/cars/4018/' =>
            '/ru/cars/ford-fiesta-4/',

        // Renault Megane SW 1.5
        '/en/cars/skoda-octavia-1-4-benzina-2/' =>
            '/en/cars/renault-megane-sw-1-5-2/',

        '/ro/cars/skoda-octavia-1-4-benzina-3/' =>
            '/ro/cars/renault-megane-sw-1-5-3/',

        '/ru/cars/skoda-octavia-1-4-benzina/' =>
            '/ru/cars/renault-megane-sw-1-5-4/',

        // Opel Corsa
        '/en/cars/rent-eco-cars-in-treviso-airport-2/' =>
            '/en/cars/opel-corsa-2/',

        '/ro/cars/rent-eco-cars-in-treviso-airport-3/' =>
            '/ro/cars/opel-corsa-3/',

        '/ru/cars/rent-eco-cars-in-treviso-airport/' =>
            '/ru/cars/opel-corsa-4/',

        // Dacia Duster
        '/en/cars/rent-economic-car-in-airport-treviso-venezia-5-doors/' =>
            '/en/cars/dacia-duster-4/',

        // Renault Captur
        '/en/cars/bmw-3-series-2-0-benzina-2/' =>
            '/en/cars/renault-captur-2/',

        '/ro/cars/bmw-3-series-2-0-benzina-3/' =>
            '/ro/cars/renault-captur-3/',

        '/ru/cars/bmw-3-series-2-0-benzina/' =>
            '/ru/cars/renault-captur-4/',

        // Toyota Corolla Hybrid
        '/en/cars/audi-a5-2/' =>
            '/en/cars/toyota-corolla-hybrid-2/',

        '/ro/cars/audi-a5/' =>
            '/ro/cars/toyota-corolla-hybrid-3/',

        '/ru/cars/toyota-corolla/' =>
            '/ru/cars/toyota-corolla-hybrid-4/',

        // Suzuki Vitara
        '/en/cars/suzuki-grand-vitara-rent-a-car-2/' =>
            '/en/cars/suzuki-vitara-2/',

        '/ro/cars/suzuki-grand-vitara-rent-a-car-3/' =>
            '/ro/cars/suzuki-vitara-3/',

        '/ru/cars/suzuki-grand-vitara-rent-a-car/' =>
            '/ru/cars/suzuki-vitara-4/',
    ];

    if (!isset($redirects[$path])) {
        return;
    }

    $target = home_url($redirects[$path]);

    wp_safe_redirect(
        $target,
        301,
        'Rentacar Venezia Fleet Migration'
    );

    exit;
}, 1);
