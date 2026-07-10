<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_Analytics {

    public static function init() {
        // Analytics hooks will be added in Etapa 7
    }

    public static function get_stats( $post_id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'pagebolt_analytics';

        $table_exists = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(1) FROM information_schema.tables WHERE table_schema = %s AND table_name = %s",
            DB_NAME,
            $table
        ) );

        if ( ! $table_exists ) {
            return array( 'views' => 0, 'clicks' => 0, 'ctr' => 0 );
        }

        $views = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE post_id = %d AND event_type = 'pageview'",
            $post_id
        ) );

        $clicks = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE post_id = %d AND event_type = 'cta_click'",
            $post_id
        ) );

        $ctr = $views > 0 ? round( ( $clicks / $views ) * 100, 1 ) : 0;

        return array(
            'views'  => $views,
            'clicks' => $clicks,
            'ctr'    => $ctr,
        );
    }
}
