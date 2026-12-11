<?php
/**
 * AI-08 — AI generation API client.
 *
 * Mirrors PageBolt_License_API: a thin JSON POST wrapper around the Edge
 * Functions, with no business logic and no credentials of its own. The only
 * secret involved is the customer's own license key, which identifies the
 * account and never reaches the browser.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_AI_API {

    // Generation uploads the page HTML, so it needs more headroom than the
    // license calls; the job itself runs in the background on the server side.
    const TIMEOUT_GENERATE = 30;
    const TIMEOUT_JOB      = 15;
    // Compliance answers synchronously: its batches run in parallel, so the
    // request costs one batch of a reasoning model — tens of seconds, not
    // minutes. Waiting on the network does not count against PHP's
    // max_execution_time on Linux.
    const TIMEOUT_COMPLIANCE = 120;

    public static function generate( $args ) {
        return self::post( 'ai-generate', $args, self::TIMEOUT_GENERATE );
    }

    public static function job( $args ) {
        return self::post( 'ai-job', $args, self::TIMEOUT_JOB );
    }

    public static function compliance( $args ) {
        return self::post( 'ai-compliance', $args, self::TIMEOUT_COMPLIANCE );
    }

    /**
     * @return array {
     *   @type bool   $ok    Transport succeeded (not the business result).
     *   @type int    $http  HTTP status code (0 on transport failure).
     *   @type array  $body  Decoded JSON response ('code' holds the outcome).
     *   @type string $error Human-readable transport error, when $ok is false.
     * }
     */
    private static function post( $endpoint, $args, $timeout ) {
        $url = trailingslashit( PAGEBOLT_AI_API_BASE ) . $endpoint;

        $response = wp_remote_post( $url, array(
            'timeout' => $timeout,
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
