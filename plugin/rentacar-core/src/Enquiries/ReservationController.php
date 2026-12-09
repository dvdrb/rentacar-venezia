<?php
defined( 'ABSPATH' ) || exit;

/** Handles public reservation requests and records them before mail delivery. */
final class Rentacar_Core_Reservation_Controller {
    public static function handle() {
        $input = self::input();

        if ( ! isset( $input['rentacar_reservation_nonce'] ) || ! wp_verify_nonce( $input['rentacar_reservation_nonce'], 'rentacar_submit_reservation' ) ) {
            self::respond_error( new WP_Error( 'nonce', __( 'Your session has expired. Please try again.', 'rentacar-core' ) ) );
        }

        $validation = ( new Rentacar_Core_Reservation_Validator() )->validate( $input );
        if ( is_wp_error( $validation ) ) {
            self::respond_error( $validation );
        }

        $input = array_merge( $input, ( new Rentacar_Core_Phone_Number_Service() )->normalize( $input['phone_country'], $input['phone'], $input['phone_calling_code'] ) );

        if ( ! ( new Rentacar_Core_Reservation_Rate_Limiter() )->allows( $input['email'] ) ) {
            self::respond_error( new WP_Error( 'rate_limit', __( 'Please wait a moment before sending another request.', 'rentacar-core' ) ) );
        }

        $vehicle = ( new Rentacar_Core_Vehicle_Repository() )->find( $input['vehicle_id'] );
        $estimate = ( new Rentacar_Core_Estimate_Service() )->estimate( $input['vehicle_id'], $input['pickup_date'], $input['pickup_time'], $input['return_date'], $input['return_time'], $input['extras'], $input['insurance'], $input['pickup_location'], $input['return_location'] );
        if ( ! $estimate || ! $estimate->get( 'available' ) ) {
            self::respond_error( new WP_Error( 'estimate', __( 'An estimate is not available for the selected rental period.', 'rentacar-core' ) ) );
        }
        $input['reference'] = Rentacar_Core_Reservation_Reference::generate();
        $input['vehicle_title'] = $vehicle ? $vehicle->get( 'title' ) : '';
        $input['vehicle_url'] = $vehicle ? $vehicle->get( 'permalink' ) : '';
        $input['powertrain'] = $vehicle ? $vehicle->get( 'powertrain' ) : 'other';
        $input['pickup_location_label'] = apply_filters( 'rentacar_core_reservation_location_label', $input['pickup_location'], $input['pickup_location'], $input['language'] );
        $input['return_location_label'] = apply_filters( 'rentacar_core_reservation_location_label', $input['return_location'], $input['return_location'], $input['language'] );
        $input['estimate_summary'] = self::estimate_summary( $estimate );
        $input['extras'] = $estimate ? $estimate->get( 'extras', array() ) : array();
        $input['inter_airport_surcharge'] = $estimate ? (float) $estimate->get( 'inter_airport_surcharge', 0 ) : 0;
        $input['after_hours_pickup'] = $estimate ? (float) $estimate->get( 'after_hours_pickup', 0 ) : 0;
        $input['after_hours_return'] = $estimate ? (float) $estimate->get( 'after_hours_return', 0 ) : 0;
        $input['estimate'] = $estimate ? $estimate->to_array() : array();
        $input['submitted_at'] = wp_date( 'c' );
        $request = new Rentacar_Core_Reservation_Request( $input );
        $store = new Rentacar_Core_Reservation_Store();
        $stored_request_id = $store->create( $request );
        if ( is_wp_error( $stored_request_id ) ) self::respond_error( new WP_Error( 'storage', __( 'We could not record the request. Please try again.', 'rentacar-core' ) ) );

        $recipient = apply_filters( 'rentacar_core_reservation_recipient', '' );
        $business_sent = is_email( $recipient ) ? ( new Rentacar_Core_Business_Notification() )->send( $request, $recipient ) : false;
        $customer_sent = ( new Rentacar_Core_Customer_Acknowledgement() )->send( $request );
        $store->record_delivery( $stored_request_id, $business_sent, $customer_sent );

        $response = array(
            'reference' => $request->get( 'reference' ),
            'message'   => __( 'We received your reservation request. Our team will check the selected vehicle and contact you to confirm availability, the final price and rental conditions.', 'rentacar-core' ),
            'whatsapp_url' => esc_url_raw( apply_filters( 'rentacar_core_whatsapp_url', '' ) ),
        );

        if ( self::wants_json( $input ) ) {
            wp_send_json_success( $response );
        }

        wp_safe_redirect( add_query_arg( array( 'reservation_sent' => '1', 'reservation_ref' => rawurlencode( $request->get( 'reference' ) ) ), self::return_url() ) );
        exit;
    }
    
    public static function fresh_nonce() {
    nocache_headers();

    wp_send_json_success( array(
        'nonce' => wp_create_nonce( 'rentacar_submit_reservation' ),
    ) );
    }

    public static function admin_notice() {
        if ( ! current_user_can( 'manage_options' ) || is_email( apply_filters( 'rentacar_core_reservation_recipient', '' ) ) ) {
            return;
        }
        echo '<div class="notice notice-warning"><p>' . esc_html__( 'Rentacar Core: reservation email delivery is disabled until a recipient is configured.', 'rentacar-core' ) . '</p></div>';
    }

    private static function input() {
        $raw = wp_unslash( $_POST );
        return array(
            'vehicle_id' => absint( $raw['vehicle_id'] ?? 0 ), 'pickup_date' => sanitize_text_field( $raw['pickup_date'] ?? '' ), 'pickup_time' => sanitize_text_field( $raw['pickup_time'] ?? '' ),
            'return_date' => sanitize_text_field( $raw['return_date'] ?? '' ), 'return_time' => sanitize_text_field( $raw['return_time'] ?? '' ),
            'pickup_location' => sanitize_text_field( $raw['pickup_location'] ?? '' ), 'return_location' => sanitize_text_field( $raw['return_location'] ?? '' ),
            'full_name' => sanitize_text_field( trim( ( $raw['full_name'] ?? '' ) ?: trim( ( $raw['first_name'] ?? '' ) . ' ' . ( $raw['last_name'] ?? '' ) ) ) ), 'first_name' => sanitize_text_field( $raw['first_name'] ?? '' ), 'last_name' => sanitize_text_field( $raw['last_name'] ?? '' ), 'phone' => sanitize_text_field( $raw['phone'] ?? '' ), 'phone_country' => sanitize_key( $raw['phone_country'] ?? '' ), 'phone_calling_code' => sanitize_text_field( $raw['phone_calling_code'] ?? '' ), 'email' => sanitize_email( $raw['email'] ?? '' ),
            'similar_vehicle' => ! empty( $raw['similar_vehicle'] ), 'message' => sanitize_textarea_field( $raw['message'] ?? '' ), 'terms' => ! empty( $raw['terms'] ), 'insurance' => sanitize_key( $raw['insurance'] ?? '' ),
            'website' => sanitize_text_field( $raw['website'] ?? '' ), 'started_at' => absint( $raw['started_at'] ?? 0 ),
            'extras' => self::extra_keys( $raw['extras'] ?? array() ),
            'rentacar_ajax' => ! empty( $raw['rentacar_ajax'] ), 'rentacar_reservation_nonce' => sanitize_text_field( $raw['rentacar_reservation_nonce'] ?? '' ),
            'language' => sanitize_key( Rentacar_Core_Language_Resolver_Factory::create()->current_language() ),
            'acquisition_first_landing_page' => self::relative_path( $raw['acquisition_first_landing_page'] ?? '' ), 'acquisition_last_landing_page' => self::relative_path( $raw['acquisition_last_landing_page'] ?? '' ), 'acquisition_referrer' => self::referrer( $raw['acquisition_referrer'] ?? '' ),
            'acquisition_utm_source' => sanitize_text_field( substr( (string) ( $raw['acquisition_utm_source'] ?? '' ), 0, 160 ) ), 'acquisition_utm_medium' => sanitize_text_field( substr( (string) ( $raw['acquisition_utm_medium'] ?? '' ), 0, 160 ) ), 'acquisition_utm_campaign' => sanitize_text_field( substr( (string) ( $raw['acquisition_utm_campaign'] ?? '' ), 0, 160 ) ),
        );
    }

    private static function relative_path( $value ) { $path = wp_parse_url( (string) $value, PHP_URL_PATH ); return is_string( $path ) && 0 === strpos( $path, '/' ) ? substr( $path, 0, 500 ) : ''; }
    private static function referrer( $value ) { $parts = wp_parse_url( (string) $value ); return is_array( $parts ) && in_array( $parts['scheme'] ?? '', array( 'http', 'https' ), true ) && ! empty( $parts['host'] ) ? substr( ( $parts['scheme'] . '://' . $parts['host'] . ( $parts['path'] ?? '' ) ), 0, 500 ) : ''; }

    private static function estimate_summary( $estimate ) {
        if ( ! $estimate || ! $estimate->get( 'available' ) ) {
            return __( 'Price to be confirmed', 'rentacar-core' );
        }
        return sprintf( '€%1$s (%2$s days; selected extras included where priced; indicative)', number_format_i18n( $estimate->get( 'estimate_total' ), 2 ), absint( $estimate->get( 'days' ) ) );
    }

    private static function extra_keys( $extras ) {
        if ( ! is_array( $extras ) ) {
            return array();
        }

        $keys = array();
        foreach ( $extras as $extra ) {
            if ( is_scalar( $extra ) ) {
                $keys[] = sanitize_key( $extra );
            }
        }

        return array_values( array_unique( array_filter( $keys ) ) );
    }

    private static function wants_json( array $input ) { return ! empty( $input['rentacar_ajax'] ); }
    private static function return_url() { return remove_query_arg( array( 'reservation_sent', 'reservation_ref', 'reservation_error' ), wp_get_referer() ?: home_url( '/' ) ); }
    private static function respond_error( WP_Error $error ) {
        if ( self::wants_json( self::input() ) ) {
            wp_send_json_error( array( 'errors' => $error->errors ), 422 );
        }
        wp_safe_redirect( add_query_arg( 'reservation_error', '1', self::return_url() ) );
        exit;
    }
}
