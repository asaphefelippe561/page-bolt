<?php
/**
 * Cache of the AI layer's verdicts: a block (or a rendered page) is sent to
 * the model again only when something that changes the verdict changed.
 *
 *   key = hash( scope + kind + text + checklist version + niche + VERSION )
 *
 * - The text is the plain text the model reads, so retyping the same words
 *   with different inline markup does not cost a call.
 * - The checklist version is in the key: a new policy-rules.json makes every
 *   entry miss without anyone purging anything.
 * - VERSION is bumped by hand when the backend's prompt, schema or pinned
 *   model changes (COMPLIANCE_PROMPT_VERSION / COMPLIANCE_MODEL): the plugin
 *   cannot see those, so this constant stands in for them.
 * - Only evaluated outcomes are stored. "Não avaliado" is never cached — the
 *   next evaluation asks again.
 * - The deterministic layer is not cached: it costs milliseconds and depends
 *   on term lists the operator can edit at any moment.
 *
 * Storage is injected (load/save callables), so the tests use an array. In
 * WordPress a saved page keeps its cache in `_pagebolt_compliance_cache`; a
 * page not saved yet uses a per-user transient. Entries expire after TTL and
 * the oldest go first past MAX_ENTRIES.
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'PAGEBOLT_TESTING' ) ) {
    exit;
}

class PageBolt_Compliance_Cache {

    /** Bump when the backend prompt/schema/model changes (see header). */
    const VERSION = 2;

    const MAX_ENTRIES = 400;
    const TTL         = 2592000; // 30 days

    const META_KEY       = '_pagebolt_compliance_cache';
    const TRANSIENT_USER = 'pagebolt_ccache_';

    /** @var array key => { o: outcome, t: stored at } */
    private $entries;

    /** @var callable|null */
    private $saver;

    /** @var callable */
    private $clock;

    private $dirty = false;
    private $hits  = 0;
    private $misses = 0;

    public function __construct( array $entries = array(), $saver = null, $clock = null ) {
        $this->entries = $entries;
        $this->saver   = $saver;
        $this->clock   = $clock ? $clock : 'time';
    }

    /** A cache that stores nothing — the consistency test runs uncached. */
    public static function none() {
        return new self( array(), null );
    }

    public static function key( $scope, $kind, $text, $niche, $rules_version ) {
        $plain = trim( preg_replace( '~\s+~u', ' ', (string) $text ) );
        return md5( implode( "\x1f", array( self::VERSION, $scope, $kind, $niche, $rules_version, $plain ) ) );
    }

    /** @return array|null The stored outcome, when fresh. */
    public function get( $key ) {
        if ( isset( $this->entries[ $key ] ) && call_user_func( $this->clock ) - (int) $this->entries[ $key ]['t'] < self::TTL ) {
            $this->hits++;
            return $this->entries[ $key ]['o'];
        }
        $this->misses++;
        return null;
    }

    /** Stores an evaluated outcome; anything else is ignored. */
    public function set( $key, array $outcome ) {
        if ( empty( $outcome['evaluated'] ) ) {
            return;
        }
        unset( $this->entries[ $key ] );
        $this->entries[ $key ] = array( 'o' => $outcome, 't' => call_user_func( $this->clock ) );
        $this->dirty           = true;
    }

    public function stats() {
        return array( 'hits' => $this->hits, 'misses' => $this->misses, 'entries' => count( $this->entries ) );
    }

    /** Drops expired entries, keeps the newest MAX_ENTRIES, writes if anything changed. */
    public function save() {
        if ( ! $this->dirty || ! $this->saver ) {
            return;
        }
        $now           = call_user_func( $this->clock );
        $this->entries = array_filter( $this->entries, function ( $e ) use ( $now ) {
            return $now - (int) $e['t'] < self::TTL;
        } );
        if ( count( $this->entries ) > self::MAX_ENTRIES ) {
            uasort( $this->entries, function ( $a, $b ) {
                return $a['t'] - $b['t'];
            } );
            $this->entries = array_slice( $this->entries, -self::MAX_ENTRIES, null, true );
        }
        call_user_func( $this->saver, $this->entries );
        $this->dirty = false;
    }

    // ── WordPress storage ────────────────────────────────────────────────

    /** The cache of a saved page, or of the current user's unsaved page. */
    public static function for_page( $post_id ) {
        if ( $post_id ) {
            $stored = get_post_meta( $post_id, self::META_KEY, true );
            if ( ! is_array( $stored ) || ! $stored ) {
                // A page evaluated before its first save left its verdicts in
                // the user's transient: start from them instead of paying again.
                $stored = get_transient( self::TRANSIENT_USER . get_current_user_id() );
            }
            return new self( is_array( $stored ) ? $stored : array(), function ( $entries ) use ( $post_id ) {
                update_post_meta( $post_id, self::META_KEY, $entries );
            } );
        }
        $key    = self::TRANSIENT_USER . get_current_user_id();
        $stored = get_transient( $key );
        return new self( is_array( $stored ) ? $stored : array(), function ( $entries ) use ( $key ) {
            set_transient( $key, $entries, DAY_IN_SECONDS );
        } );
    }
}
