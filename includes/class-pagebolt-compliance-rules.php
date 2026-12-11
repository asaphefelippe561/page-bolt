<?php
/**
 * The compliance checklist: compliance/policy-rules.json, loaded and filtered.
 *
 * Plain PHP on purpose — no WordPress call in here — so the unit tests in
 * tests/ load it without a WordPress install.
 *
 * Every rule in the file carries a source_url to the Google policy page it was
 * read from. The checklist is the ONLY place a rule exists: the deterministic
 * layer runs the `detector` a rule names, the AI layer is sent the rule text,
 * and the score weighs results by the rule's severity. A rule id that is not
 * in this file is never scored, whoever produced it.
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'PAGEBOLT_TESTING' ) ) {
    exit;
}

class PageBolt_Compliance_Rules {

    const SCOPES      = array( 'block', 'page' );
    const CHECK_TYPES = array( 'deterministic', 'llm' );
    const STATUSES    = array( 'pass', 'warn', 'fail', 'not_applicable' );

    /** @var array|null Decoded file, per path. */
    private static $cache = array();

    /** @var array */
    private $data;

    /** @var array id => rule */
    private $by_id = array();

    public function __construct( array $data ) {
        $this->data = $data;
        foreach ( isset( $data['rules'] ) ? $data['rules'] : array() as $rule ) {
            $this->by_id[ $rule['id'] ] = $rule;
        }
    }

    /** The checklist shipped with the plugin. */
    public static function load( $path = null ) {
        if ( null === $path ) {
            $path = dirname( __DIR__ ) . '/compliance/policy-rules.json';
        }
        if ( ! isset( self::$cache[ $path ] ) ) {
            $raw  = is_readable( $path ) ? file_get_contents( $path ) : '';
            $data = $raw ? json_decode( $raw, true ) : null;
            self::$cache[ $path ] = new self( is_array( $data ) ? $data : array( 'version' => '0', 'rules' => array() ) );
        }
        return self::$cache[ $path ];
    }

    public function version() {
        return isset( $this->data['version'] ) ? (string) $this->data['version'] : '0';
    }

    public function all() {
        return array_values( $this->by_id );
    }

    public function get( $id ) {
        return isset( $this->by_id[ $id ] ) ? $this->by_id[ $id ] : null;
    }

    public function has( $id ) {
        return isset( $this->by_id[ $id ] );
    }

    public function weight( $severity ) {
        $weights = isset( $this->data['weights'] ) ? $this->data['weights'] : array();
        return isset( $weights[ $severity ] ) ? (float) $weights[ $severity ] : 0.0;
    }

    public function niches() {
        return isset( $this->data['niches']['values'] ) ? $this->data['niches']['values'] : array( 'general' );
    }

    /** Most restrictive first; see policy-rules.json niches.fallback_rule. */
    public function niche_restrictiveness() {
        return isset( $this->data['niches']['restrictiveness'] ) ? $this->data['niches']['restrictiveness'] : $this->niches();
    }

    /**
     * Of several plausible niches, the most restrictive. Never 'general' while
     * any other candidate is on the table — doubt goes to the stricter checklist.
     */
    public function most_restrictive( array $candidates ) {
        foreach ( $this->niche_restrictiveness() as $niche ) {
            if ( 'general' !== $niche && in_array( $niche, $candidates, true ) ) {
                return $niche;
            }
        }
        return 'general';
    }

    public function normalize_niche( $niche ) {
        $niche = is_string( $niche ) ? strtolower( trim( $niche ) ) : '';
        return in_array( $niche, $this->niches(), true ) ? $niche : 'general';
    }

    /**
     * Rules that apply to a scope and niche, optionally of one check type.
     * A rule applies when its niches list 'all' or the page's niche.
     */
    public function applicable( $scope, $niche, $check_type = null ) {
        $niche = $this->normalize_niche( $niche );
        $out   = array();
        foreach ( $this->by_id as $rule ) {
            if ( $rule['scope'] !== $scope ) {
                continue;
            }
            if ( null !== $check_type && $rule['check_type'] !== $check_type ) {
                continue;
            }
            $niches = (array) $rule['niches'];
            if ( ! in_array( 'all', $niches, true ) && ! in_array( $niche, $niches, true ) ) {
                continue;
            }
            $out[] = $rule;
        }
        return $out;
    }
}
