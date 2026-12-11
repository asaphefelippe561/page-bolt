<?php
/**
 * Term lists of the deterministic compliance layer.
 *
 * Defaults ship in compliance/terms.json. What the operator edits on the
 * Conformidade screen is stored in the `pagebolt_compliance_terms` option as
 * an override: a list saved there REPLACES the default list of that key
 * (deleting a default term is a legitimate edit), and keys never touched keep
 * following the shipped file — so a plugin update that adds terms reaches
 * every list the operator left alone.
 *
 * Only defaults() and merge() are needed by the tests; current() is the one
 * place that reads WordPress.
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'PAGEBOLT_TESTING' ) ) {
    exit;
}

class PageBolt_Compliance_Terms {

    const OPTION = 'pagebolt_compliance_terms';

    /** Levels a term list may have. `except` masks text before matching. */
    const LEVELS = array( 'fail', 'warn', 'except' );

    private static $defaults = array();

    public static function defaults( $path = null ) {
        if ( null === $path ) {
            $path = dirname( __DIR__ ) . '/compliance/terms.json';
        }
        if ( ! isset( self::$defaults[ $path ] ) ) {
            $raw  = is_readable( $path ) ? file_get_contents( $path ) : '';
            $data = $raw ? json_decode( $raw, true ) : null;
            self::$defaults[ $path ] = is_array( $data ) ? $data : array( 'lists' => array(), 'vocab' => array(), 'thresholds' => array() );
        }
        return self::$defaults[ $path ];
    }

    /** Defaults with the operator's overrides applied. */
    public static function current() {
        $overrides = function_exists( 'get_option' ) ? get_option( self::OPTION, array() ) : array();
        return self::merge( self::defaults(), is_array( $overrides ) ? $overrides : array() );
    }

    /**
     * Applies overrides key by key. Unknown keys are dropped: a list only
     * exists if a detector reads it, and the detectors read the defaults' keys.
     */
    public static function merge( array $defaults, array $overrides ) {
        $out = $defaults;

        foreach ( isset( $overrides['lists'] ) ? (array) $overrides['lists'] : array() as $key => $levels ) {
            if ( ! isset( $out['lists'][ $key ] ) || ! is_array( $levels ) ) {
                continue;
            }
            foreach ( self::LEVELS as $level ) {
                if ( isset( $levels[ $level ] ) && is_array( $levels[ $level ] ) ) {
                    $out['lists'][ $key ][ $level ] = array_values( array_map( 'strval', $levels[ $level ] ) );
                }
            }
        }

        foreach ( isset( $overrides['vocab'] ) ? (array) $overrides['vocab'] : array() as $key => $list ) {
            if ( isset( $out['vocab'][ $key ] ) && is_array( $list ) ) {
                $out['vocab'][ $key ] = array_values( array_map( 'strval', $list ) );
            }
        }

        foreach ( isset( $overrides['thresholds'] ) ? (array) $overrides['thresholds'] : array() as $key => $value ) {
            if ( isset( $out['thresholds'][ $key ] ) && is_numeric( $value ) ) {
                $out['thresholds'][ $key ] = $value + 0;
            }
        }

        return $out;
    }

    /** Short fingerprint of the active lists, part of every cache key. */
    public static function hash( array $terms ) {
        return substr( md5( json_encode( array( $terms['lists'] ?? array(), $terms['vocab'] ?? array(), $terms['thresholds'] ?? array() ) ) ), 0, 12 );
    }

    /** One term per line → clean, de-duplicated list. */
    public static function parse_lines( $text ) {
        $out = array();
        foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
            $line = trim( $line );
            if ( '' !== $line && ! in_array( $line, $out, true ) ) {
                $out[] = $line;
            }
        }
        return $out;
    }

    /** Entries written as /regex/ that do not compile. */
    public static function invalid_entries( array $entries ) {
        $bad = array();
        foreach ( $entries as $entry ) {
            if ( self::is_regex( $entry ) && false === @preg_match( self::regex_pattern( $entry ), '' ) ) {
                $bad[] = $entry;
            }
        }
        return $bad;
    }

    public static function is_regex( $entry ) {
        return strlen( $entry ) > 2 && '/' === $entry[0] && '/' === substr( $entry, -1 );
    }

    /** /body/ → ~body~u, applied to folded text. */
    public static function regex_pattern( $entry ) {
        $body = substr( $entry, 1, -1 );
        return '~' . str_replace( '~', '\~', $body ) . '~u';
    }
}
