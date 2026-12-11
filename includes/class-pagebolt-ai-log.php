<?php
/**
 * AI-15 — Step log for the AI generation run.
 *
 * The generation crosses three processes (browser, this plugin, the Edge
 * Function) and when it stalls there is no single place that says how far it
 * got. This records every step with its own duration, keeps it for an hour and
 * hands it back on each AJAX response, so a stuck run can be read instead of
 * guessed at — and re-run only when re-running is actually worth the tokens.
 *
 * Storage is a transient per user: one run at a time per operator is all the
 * wizard can produce, and a transient expires on its own on a shared host.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_AI_Log {

    const TTL         = HOUR_IN_SECONDS;
    const MAX_ENTRIES = 60;

    /** Opens a new run, discarding the previous one. */
    public static function start( $context = array() ) {
        $run_id = substr( md5( uniqid( 'pagebolt_ai', true ) ), 0, 12 );

        set_transient( self::key(), array(
            'run_id'     => $run_id,
            'job_id'     => '',
            'started_at' => microtime( true ),
            'context'    => $context,
            'entries'    => array(),
        ), self::TTL );

        self::add( 'run', 'start', $context );

        return $run_id;
    }

    /**
     * Appends one step.
     *
     * @param string $step   Machine name: fetch, backend, phase, media, ...
     * @param string $status ok | error | info | skip
     * @param array  $detail Anything worth reading later; kept short.
     */
    public static function add( $step, $status, $detail = array() ) {
        $run = get_transient( self::key() );

        if ( ! is_array( $run ) ) {
            return;
        }

        $entry = array(
            'step'   => $step,
            'status' => $status,
            'at'     => round( ( microtime( true ) - $run['started_at'] ) * 1000 ),
            'detail' => self::shorten( $detail ),
        );

        $run['entries'][] = $entry;

        // Newest steps are the ones worth keeping when a run goes long.
        if ( count( $run['entries'] ) > self::MAX_ENTRIES ) {
            $run['entries'] = array_slice( $run['entries'], -self::MAX_ENTRIES );
        }

        set_transient( self::key(), $run, self::TTL );

        self::to_error_log( $run['run_id'], $entry );
    }

    /**
     * Ties the run to the backend job, as soon as the job exists.
     *
     * Kept in the run itself rather than only in the step that created it:
     * the header of a copied log is the first thing support reads, and it
     * used to say "job ?" for a run whose job had been created and had failed.
     */
    public static function set_job( $job_id ) {
        $run = get_transient( self::key() );

        if ( ! is_array( $run ) ) {
            return;
        }

        $run['job_id'] = sanitize_text_field( (string) $job_id );
        set_transient( self::key(), $run, self::TTL );
    }

    /** Convenience for the common "step took N ms" pair. */
    public static function timed( $step, $status, $started, $detail = array() ) {
        $detail['ms'] = round( ( microtime( true ) - $started ) * 1000 );
        self::add( $step, $status, $detail );
    }

    /** Full run, shaped for the browser. */
    public static function payload() {
        $run = get_transient( self::key() );

        if ( ! is_array( $run ) ) {
            return array( 'run_id' => '', 'job_id' => '', 'entries' => array() );
        }

        return array(
            'run_id'  => $run['run_id'],
            'job_id'  => isset( $run['job_id'] ) ? $run['job_id'] : '',
            'entries' => $run['entries'],
        );
    }

    /** Last entry for a given step — used to detect a phase change. */
    public static function last( $step ) {
        $run = get_transient( self::key() );

        if ( ! is_array( $run ) ) {
            return null;
        }

        for ( $i = count( $run['entries'] ) - 1; $i >= 0; $i-- ) {
            if ( $run['entries'][ $i ]['step'] === $step ) {
                return $run['entries'][ $i ];
            }
        }

        return null;
    }

    private static function key() {
        return 'pagebolt_ai_log_' . get_current_user_id();
    }

    /**
     * Values land in a JSON blob the operator may paste into a support ticket,
     * so nothing unbounded (HTML, stack traces) gets in.
     */
    private static function shorten( $detail ) {
        if ( ! is_array( $detail ) ) {
            return array( 'value' => self::clip( $detail ) );
        }

        $clean = array();
        foreach ( $detail as $key => $value ) {
            $clean[ $key ] = is_scalar( $value ) || null === $value
                ? self::clip( $value )
                : self::clip( wp_json_encode( $value ) );
        }

        return $clean;
    }

    private static function clip( $value ) {
        if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) || null === $value ) {
            return $value;
        }

        $value = (string) $value;

        return strlen( $value ) > 300 ? substr( $value, 0, 300 ) . '…' : $value;
    }

    /**
     * Mirrors the step into debug.log so a run that never reaches the browser
     * (a PHP fatal, a killed request) still leaves a trail on the host.
     */
    private static function to_error_log( $run_id, $entry ) {
        if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
            return;
        }

        error_log( sprintf(
            '[PageBolt AI %s] +%dms %s.%s %s',
            $run_id,
            $entry['at'],
            $entry['step'],
            $entry['status'],
            wp_json_encode( $entry['detail'] )
        ) );
    }
}
