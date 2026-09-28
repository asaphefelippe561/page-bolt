<?php
/**
 * PLG-03 — License API client.
 *
 * Thin HTTP wrapper around the Supabase Edge Functions. It only knows how to
 * POST a JSON body and normalize the response; all business/cache logic lives
 * in PageBolt_License. No credentials are stored or sent — the functions run
 * with verify_jwt=false and are protected by key + domain + rate limit.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_License_API {

    const TIMEOUT = 15;

    public static function activate( $args ) {
        return self::post( 'license-activate', $args );
    }

    public static function check( $args ) {
        return self::post( 'license-check', $args );
    }

    public static function deactivate( $args ) {
        return self::post( 'license-deactivate', $args );
    }

    public static function check_update( $args ) {
        return self::post( 'plugin-update', $args );
    }

    /**
     * POST a JSON payload to an edge function.
     *
     * @return array {
     *   @type bool   $ok    Whether the transport succeeded (not the business result).
     *   @type int    $http  HTTP status code (0 on transport failure).
     *   @type array  $body  Decoded JSON response ('code' holds the business outcome).
     *   @type string $error Human-readable transport error, when $ok is false.
     * }
     */
    private static function post( $endpoint, $args ) {
        $url = trailingslashit( PAGEBOLT_LICENSE_API_BASE ) . $endpoint;

        $response = wp_remote_post( $url, array(
            'timeout' => self::TIMEOUT,
            'headers' => array( 'Content-Type' => 'application/json' ),
            'body'    => wp_json_encode( $args ),
        ) );

        if ( is_wp_error( $response ) ) {
            return array(
                'ok'    => false,
                'http'  => 0,
                'body'  => array(),
                'error' => $response->get_error_message(),
            );
        }

        $http = (int) wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! is_array( $body ) ) {
            $body = array();
        }

        return array(
            'ok'    => true,
            'http'  => $http,
            'body'  => $body,
            'error' => '',
        );
    }
}
