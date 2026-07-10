<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_Tracking {

    public static function init() {
        // Tracking hooks will be added in Etapa 7
    }

    public static function get_global_tracking() {
        return get_option( 'pagebolt_tracking', array(
            'meta_pixel_id'    => '',
            'gtm_id'          => '',
            'gads_id'         => '',
            'ga4_id'          => '',
            'tiktok_pixel_id' => '',
        ) );
    }

    public static function save_global_tracking( $data ) {
        $clean = array(
            'meta_pixel_id'    => sanitize_text_field( $data['meta_pixel_id'] ?? '' ),
            'gtm_id'          => sanitize_text_field( $data['gtm_id'] ?? '' ),
            'gads_id'         => sanitize_text_field( $data['gads_id'] ?? '' ),
            'ga4_id'          => sanitize_text_field( $data['ga4_id'] ?? '' ),
            'tiktok_pixel_id' => sanitize_text_field( $data['tiktok_pixel_id'] ?? '' ),
        );
        update_option( 'pagebolt_tracking', $clean );
    }
}
