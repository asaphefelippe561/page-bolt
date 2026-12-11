<?php
/**
 * Deterministic compliance layer: term lists, regexes and structural checks.
 *
 * Runs before the AI and answers in the AI's format, one result per rule:
 *
 *   rule_id, status (pass|warn|fail|not_applicable), evidence, explanation,
 *   suggested_fix, plus `source: deterministic` and `evidence_type`:
 *
 *   - `quote`   — evidence is a literal span of the evaluated text;
 *   - `markup`  — evidence is a literal attribute/URL from the HTML (an iframe
 *                 src, an image alt), not visible text;
 *   - `absence` — the rule fails because something is MISSING (no privacy
 *                 link, no disclosure). There is nothing to quote, so
 *                 evidence is empty and the explanation says what is missing.
 *
 * The "no quote → pass" conversion of phase 3 applies to the AI only: an
 * absence cannot be quoted, and that is exactly what these checks look for.
 *
 * Matching runs on FOLDED text — lower case, no accents, one character per
 * character of the original — so offsets found in the folded copy cut the
 * literal evidence out of the original. Keep fold() one-to-one.
 *
 * Plain PHP (DOM + mbstring), no WordPress call: tests/compliance-deterministic.php
 * runs it standalone.
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'PAGEBOLT_TESTING' ) ) {
    exit;
}

class PageBolt_Compliance_Deterministic {

    const SOURCE = 'deterministic';

    /** Evidence longer than this is cut to a window around the match. */
    const MAX_EVIDENCE = 220;

    /** @var PageBolt_Compliance_Rules */
    private $rules;

    /** @var array terms.json shape, already merged with overrides */
    private $terms;

    /** @var array detector => level => list of compiled patterns */
    private $compiled = array();

    /** @var array vocab key => compiled alternation */
    private $vocab_re = array();

    private static $fold_map = array(
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n', 'ý' => 'y', 'ÿ' => 'y',
        "\u{2019}" => "'", "\u{2018}" => "'", "\u{201C}" => '"', "\u{201D}" => '"',
        "\u{00A0}" => ' ', "\u{2013}" => '-', "\u{2014}" => '-',
    );

    /** Block-level elements: their edges become line breaks in the page text. */
    private static $block_tags = array(
        'p', 'div', 'section', 'article', 'header', 'footer', 'main', 'aside', 'nav', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'li', 'ul', 'ol', 'dl', 'dt', 'dd', 'table', 'tr', 'td', 'th', 'blockquote', 'figure', 'figcaption', 'form',
        'label', 'button', 'br', 'hr', 'details', 'summary',
    );

    public function __construct( PageBolt_Compliance_Rules $rules, array $terms ) {
        $this->rules = $rules;
        $this->terms = $terms;
    }

    // =========================================================================
    // Public API
    // =========================================================================

    /**
     * Deterministic block rules for one title/description.
     *
     * @param string $text  Field value; inline HTML is stripped.
     * @param string $niche Page niche.
     * @return array[] One result per applicable deterministic block rule.
     */
    public function evaluate_block( $text, $niche ) {
        return $this->evaluate_text_rules(
            self::plain( $text ),
            $this->rules->applicable( 'block', $niche, 'deterministic' )
        );
    }

    /**
     * Block-scope detectors over any plain text — used for the part of the
     * page that is not a block (buttons, prices, testimonial names), which
     * gets no badge but still counts in the page score.
     */
    public function evaluate_text_rules( $plain, array $rules ) {
        $out = array();
        foreach ( $rules as $rule ) {
            $out[] = $this->run_text_detector( $rule, (string) $plain );
        }
        return $out;
    }

    /**
     * Deterministic page rules over the rendered HTML.
     *
     * @param string $html    The final HTML that goes live.
     * @param string $niche   Page niche.
     * @param array  $context {
     *   @type string $affiliate_link   The offer link (CTAs point here).
     *   @type string $page_url         Where the presell lives (its host is "ours").
     *   @type string $product_name     To tell the example product from the real one.
     *   @type int[]  $source_shingles  Hashes from shingles_from_text() of the imported source page.
     * }
     */
    public function evaluate_page( $html, $niche, array $context = array() ) {
        $page = $this->parse_page( (string) $html, $context );
        $out  = array();
        foreach ( $this->rules->applicable( 'page', $niche, 'deterministic' ) as $rule ) {
            $out[] = $this->run_page_detector( $rule, $page, $context );
        }
        return $out;
    }

    /**
     * Visible text of rendered HTML, as the page detectors and the AI page
     * call see it. Evidence of page rules is quoted from this string.
     */
    public function page_text( $html ) {
        $page = $this->parse_page( (string) $html, array() );
        return $page['text'];
    }

    /**
     * Where the page's links and buttons go, one line each — sent with the page
     * text to the AI page call, which cannot see hrefs in plain text.
     *   "Recusar → oferta (offer.test)"
     */
    public function link_summary( $html, array $context = array() ) {
        $page  = $this->parse_page( (string) $html, $context );
        $lines = array();
        foreach ( $page['links'] as $link ) {
            $label = '' !== $link['label'] ? $link['label'] : '(sem texto)';
            if ( $link['to_offer'] ) {
                $where = 'oferta' . ( $link['host'] ? ' (' . $link['host'] . ')' : '' );
            } elseif ( '' === $link['href'] || '#' === $link['href'] ) {
                $where = 'button' === $link['tag'] ? 'ação na própria página' : 'lugar nenhum';
            } elseif ( $link['external'] ) {
                $where = 'site externo (' . $link['host'] . ')';
            } else {
                $where = 'página do próprio site';
            }
            $line = mb_substr( $label, 0, 80, 'UTF-8' ) . ' → ' . $where;
            if ( ! in_array( $line, $lines, true ) ) {
                $lines[] = $line;
            }
        }
        return implode( "\n", array_slice( $lines, 0, 120 ) );
    }

    /**
     * Shingle hashes of a text: what the import stores from the source page so
     * IO-004 can measure copying later without keeping the source text.
     */
    public static function shingles_from_text( $text, $size = 8 ) {
        $words = array();
        foreach ( self::tokenize( self::plain( $text ) ) as $token ) {
            $words[] = $token['folded'];
        }
        $out = array();
        for ( $i = 0, $n = count( $words ) - $size; $i <= $n; $i++ ) {
            $out[ crc32( implode( ' ', array_slice( $words, $i, $size ) ) ) ] = true;
        }
        return array_keys( $out );
    }

    // =========================================================================
    // Text helpers
    // =========================================================================

    /** Inline HTML → plain text: <br> and block edges become line breaks. */
    public static function plain( $text ) {
        $text = (string) $text;
        if ( false !== strpos( $text, '<' ) ) {
            $text = preg_replace( '~<br\s*/?>|</(p|div|li|h[1-6])>~i', "\n", $text );
            $text = strip_tags( $text );
        }
        $text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $text = preg_replace( '~[ \t\x{00A0}]+~u', ' ', $text );
        $text = preg_replace( '~\s*\n\s*~u', "\n", $text );
        return trim( $text );
    }

    /**
     * Lower case, no accents, ONE character out per character in. The
     * one-to-one length is what lets a match in the folded copy point at the
     * same characters of the original.
     */
    public static function fold( $text ) {
        $chars = preg_split( '//u', (string) $text, -1, PREG_SPLIT_NO_EMPTY );
        $out   = '';
        foreach ( $chars as $c ) {
            $l = mb_strtolower( $c, 'UTF-8' );
            if ( 1 !== mb_strlen( $l, 'UTF-8' ) ) {
                $l = $c;
            }
            $out .= isset( self::$fold_map[ $l ] ) ? self::$fold_map[ $l ] : $l;
        }
        return $out;
    }

    /** Words with their character offsets in the original text. */
    private static function tokenize( $text ) {
        $folded = self::fold( $text );
        preg_match_all( '~[\p{L}\p{N}]+~u', $folded, $m, PREG_OFFSET_CAPTURE );
        $out = array();
        foreach ( $m[0] as $hit ) {
            $start = mb_strlen( substr( $folded, 0, $hit[1] ), 'UTF-8' );
            $out[] = array( 'folded' => $hit[0], 'start' => $start, 'len' => mb_strlen( $hit[0], 'UTF-8' ) );
        }
        return $out;
    }

    /** Byte offset in $subject → character offset. */
    private static function char_offset( $subject, $byte ) {
        return mb_strlen( substr( $subject, 0, $byte ), 'UTF-8' );
    }

    /**
     * The sentence around a span of the original text, cut to MAX_EVIDENCE.
     * Always a literal substring of $text.
     */
    private static function sentence( $text, $start, $len ) {
        $total = mb_strlen( $text, 'UTF-8' );
        $from  = $start;
        while ( $from > 0 && ! self::is_break( mb_substr( $text, $from - 1, 1, 'UTF-8' ) ) ) {
            $from--;
        }
        $to = $start + $len;
        while ( $to < $total && ! self::is_break( mb_substr( $text, $to, 1, 'UTF-8' ) ) ) {
            $to++;
        }
        if ( $to < $total && "\n" !== mb_substr( $text, $to, 1, 'UTF-8' ) ) {
            $to++; // keep the closing punctuation
        }

        if ( $to - $from > self::MAX_EVIDENCE ) {
            $half = (int) ( ( self::MAX_EVIDENCE - $len ) / 2 );
            $from = max( $from, $start - $half );
            $to   = min( $to, $start + $len + $half );
        }

        return trim( mb_substr( $text, $from, $to - $from, 'UTF-8' ) );
    }

    private static function is_break( $c ) {
        return "\n" === $c || '.' === $c || '!' === $c || '?' === $c;
    }

    /** Sentences of a text with their offsets: [text, start]. */
    private static function sentences( $text ) {
        $out   = array();
        $parts = preg_split( '~(?<=[.!?])\s+|\n+~u', $text, -1, PREG_SPLIT_OFFSET_CAPTURE | PREG_SPLIT_NO_EMPTY );
        foreach ( $parts as $part ) {
            $out[] = array( 'text' => $part[0], 'start' => self::char_offset( $text, $part[1] ) );
        }
        return $out;
    }

    /** A term or /regex/ → pattern over folded text. */
    private static function compile( $entry ) {
        $entry = (string) $entry;
        if ( PageBolt_Compliance_Terms::is_regex( $entry ) ) {
            $re = PageBolt_Compliance_Terms::regex_pattern( $entry );
            return false === @preg_match( $re, '' ) ? null : $re;
        }

        $term = trim( self::fold( $entry ) );
        if ( '' === $term ) {
            return null;
        }
        // A space in a term also matches a hyphen: "money back" = "money-back".
        $body  = preg_replace( '~\\\\?\s+~u', '[\s-]+', preg_quote( $term, '~' ) );
        $first = mb_substr( $term, 0, 1, 'UTF-8' );
        $last  = mb_substr( $term, -1, 1, 'UTF-8' );
        $pre   = preg_match( '~[\p{L}\p{N}]~u', $first ) ? '(?<![\p{L}\p{N}])' : '';
        $post  = preg_match( '~[\p{L}\p{N}]~u', $last ) ? '(?![\p{L}\p{N}])' : '';
        return '~' . $pre . $body . $post . '~u';
    }

    private function list_patterns( $detector ) {
        if ( ! isset( $this->compiled[ $detector ] ) ) {
            $list = isset( $this->terms['lists'][ $detector ] ) ? $this->terms['lists'][ $detector ] : array();
            $out  = array();
            foreach ( PageBolt_Compliance_Terms::LEVELS as $level ) {
                $out[ $level ] = array();
                foreach ( isset( $list[ $level ] ) ? (array) $list[ $level ] : array() as $entry ) {
                    $re = self::compile( $entry );
                    if ( $re ) {
                        $out[ $level ][] = array( 're' => $re, 'term' => $entry );
                    }
                }
            }
            $out['negatable']          = ! empty( $list['negatable'] );
            $this->compiled[ $detector ] = $out;
        }
        return $this->compiled[ $detector ];
    }

    private function vocab( $key ) {
        return isset( $this->terms['vocab'][ $key ] ) ? (array) $this->terms['vocab'][ $key ] : array();
    }

    /** One pattern matching any entry of a vocab list (folded text). */
    private function vocab_pattern( $key ) {
        if ( ! isset( $this->vocab_re[ $key ] ) ) {
            $parts = array();
            foreach ( $this->vocab( $key ) as $entry ) {
                $re = self::compile( $entry );
                if ( $re ) {
                    // Strip delimiters and flags to join the alternatives.
                    $parts[] = '(?:' . substr( $re, 1, -2 ) . ')';
                }
            }
            $this->vocab_re[ $key ] = $parts ? '~' . implode( '|', $parts ) . '~u' : null;
        }
        return $this->vocab_re[ $key ];
    }

    private function vocab_match( $key, $folded ) {
        $re = $this->vocab_pattern( $key );
        return $re && preg_match( $re, $folded );
    }

    private function threshold( $key, $default ) {
        return isset( $this->terms['thresholds'][ $key ] ) ? $this->terms['thresholds'][ $key ] : $default;
    }

    /** Replaces every `except` phrase by spaces of the same length. */
    private static function mask( $folded, array $patterns ) {
        foreach ( $patterns as $p ) {
            $folded = preg_replace_callback( $p['re'], function ( $m ) {
                return str_repeat( ' ', mb_strlen( $m[0], 'UTF-8' ) );
            }, $folded );
        }
        return $folded;
    }

    /** True when a negation ("sem", "free of"…) closes the text before a match. */
    private function negated( $folded, $start ) {
        $re = $this->vocab_pattern( 'negations' );
        if ( ! $re ) {
            return false;
        }
        // The negation may govern a list: "livre de efedrina e de sibutramina".
        // Up to six words may sit between it and the match, as long as none
        // of them turns the sentence around ("sem açúcar, com efedrina").
        $before = mb_substr( $folded, max( 0, $start - 60 ), min( 60, $start ), 'UTF-8' );
        $tail   = '~(?:' . substr( $re, 1, -2 ) . ')((?:[\s,]+[\p{L}\p{N}-]+){0,6})[\s,]*$~u';
        if ( ! preg_match( $tail, $before, $m ) ) {
            return false;
        }
        return ! preg_match( '~(?<![\p{L}])(com|contem|tem|with|contains|has|mas|but|porem)(?![\p{L}])|[.;:!?]~u', $m[1] );
    }

    /**
     * Matches of a term list in a text, worst first.
     *
     * @return array[] { level, term, start, len } with char offsets.
     */
    private function find_terms( $detector, $text ) {
        $lists  = $this->list_patterns( $detector );
        $folded = self::mask( self::fold( $text ), $lists['except'] );
        $hits   = array();
        $taken  = array();

        foreach ( array( 'fail', 'warn' ) as $level ) {
            foreach ( $lists[ $level ] as $p ) {
                if ( ! preg_match_all( $p['re'], $folded, $m, PREG_OFFSET_CAPTURE ) ) {
                    continue;
                }
                foreach ( $m[0] as $hit ) {
                    $start = self::char_offset( $folded, $hit[1] );
                    if ( isset( $taken[ $start ] ) ) {
                        continue; // a fail term already claimed this spot
                    }
                    $hit_level = $level;
                    if ( $lists['negatable'] && $this->negated( $folded, $start ) ) {
                        if ( 'warn' === $level ) {
                            continue; // "sem garantia", "not a cure" — nothing to flag
                        }
                        $hit_level = 'warn'; // "sem efedrina" still names the ingredient
                    }
                    $taken[ $start ] = true;
                    $hits[] = array( 'level' => $hit_level, 'term' => $p['term'], 'start' => $start, 'len' => mb_strlen( $hit[0], 'UTF-8' ) );
                }
            }
        }

        usort( $hits, function ( $a, $b ) {
            if ( $a['level'] !== $b['level'] ) {
                return 'fail' === $a['level'] ? -1 : 1;
            }
            return $a['start'] - $b['start'];
        } );
        return $hits;
    }

    // =========================================================================
    // Results
    // =========================================================================

    private function result( array $rule, $status, $evidence = '', $explanation = '', $fix = '', $type = 'quote', array $extra = array() ) {
        return array_merge( array(
            'rule_id'       => $rule['id'],
            'status'        => $status,
            'evidence'      => 'pass' === $status || 'not_applicable' === $status ? '' : (string) $evidence,
            'explanation'   => (string) $explanation,
            'suggested_fix' => (string) $fix,
            'source'        => self::SOURCE,
            'evidence_type' => $type,
        ), $extra );
    }

    private static function example_fix( array $rule ) {
        return ! empty( $rule['compliant_examples'][0] ) ? $rule['compliant_examples'][0] : '';
    }

    // =========================================================================
    // Block (text) detectors
    // =========================================================================

    private function run_text_detector( array $rule, $text ) {
        $detector = isset( $rule['detector'] ) ? $rule['detector'] : '';

        if ( '' === trim( $text ) ) {
            return $this->result( $rule, 'not_applicable', '', 'Campo vazio.' );
        }

        if ( 0 === strpos( $detector, 'terms:' ) ) {
            return $this->detect_terms( $rule, $text );
        }
        if ( 'regex:result_timeframe' === $detector ) {
            return $this->detect_result_timeframe( $rule, $text );
        }
        if ( 'text:obfuscation' === $detector ) {
            return $this->detect_obfuscation( $rule, $text );
        }

        return $this->result( $rule, 'not_applicable', '', 'Detector não implementado: ' . $detector, '', 'quote', array( 'unimplemented' => true ) );
    }

    private function detect_terms( array $rule, $text ) {
        $hits = $this->find_terms( $rule['detector'], $text );
        if ( ! $hits ) {
            return $this->result( $rule, 'pass' );
        }

        $worst = $hits[0];
        $found = mb_substr( $text, $worst['start'], $worst['len'], 'UTF-8' );
        $terms = array();
        foreach ( $hits as $h ) {
            $terms[] = mb_substr( $text, $h['start'], $h['len'], 'UTF-8' );
        }

        $explanation = sprintf(
            'Termo "%s" encontrado. %s',
            $found,
            'fail' === $worst['level']
                ? 'É uma expressão que a política proíbe nesse contexto.'
                : 'Pode violar a regra dependendo do contexto; confira a frase.'
        );

        return $this->result(
            $rule,
            $worst['level'],
            self::sentence( $text, $worst['start'], $worst['len'] ),
            $explanation,
            sprintf( 'Reescreva sem "%s". Exemplo em conformidade: %s', $found, self::example_fix( $rule ) ),
            'quote',
            array( 'matches' => array_values( array_unique( $terms ) ) )
        );
    }

    /**
     * UC-012: a physical/health result tied to a number of days/weeks.
     * The timeframe alone is not enough — "reembolso em até 60 dias" and
     * "entrega em 5 dias" are fine — so the sentence must also talk about a
     * result, and must not be about refund or delivery.
     */
    private function detect_result_timeframe( array $rule, $text ) {
        $folded = self::fold( $text );
        $re     = '~(?<![\p{L}\p{N}])(em|in|within|apos|after|ate|durante|for)\s+(?:(?:apenas|so|somente|just|only|ate|menos\s+de|less\s+than)\s+)?(?:\d+|uma|um|duas|dois|tres|one|two|three|a)\s*(?:dias?|semanas?|meses|mes|horas?|minutos?|days?|weeks?|months?|hours?|minutes?)(?![\p{L}])~u';

        if ( ! preg_match_all( $re, $folded, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
            return $this->result( $rule, 'pass' );
        }

        $best = null;
        foreach ( $m as $hit ) {
            $start    = self::char_offset( $folded, $hit[0][1] );
            $len      = mb_strlen( $hit[0][0], 'UTF-8' );
            $sentence = self::fold( self::sentence( $text, $start, $len ) );

            if ( $this->vocab_match( 'refund_words', $sentence ) || preg_match( '~\b(entrega|frete|envio|enviado|chega|shipping|delivery|ships|garantia|guarantee)\b~u', $sentence ) ) {
                continue;
            }
            if ( ! $this->vocab_match( 'result_words', $sentence ) ) {
                continue;
            }
            $level = in_array( $hit[1][0], array( 'durante', 'for' ), true ) ? 'warn' : 'fail';
            if ( ! $best || ( 'fail' === $level && 'warn' === $best['level'] ) ) {
                $best = array( 'level' => $level, 'start' => $start, 'len' => $len );
            }
        }

        if ( ! $best ) {
            return $this->result( $rule, 'pass' );
        }

        $found = mb_substr( $text, $best['start'], $best['len'], 'UTF-8' );
        return $this->result(
            $rule,
            $best['level'],
            self::sentence( $text, $best['start'], $best['len'] ),
            sprintf( 'O resultado é prometido num prazo ("%s"). A política proíbe resultado em prazo específico.', $found ),
            'Tire o prazo e descreva o benefício sem data. ' . self::example_fix( $rule )
        );
    }

    /**
     * CS-002: spelling tricks meant to slip past review — invisible characters,
     * letters split by dots ("c.u.r.a"), digits for letters ("emagr3ça") and
     * Cyrillic/Greek look-alikes inside Latin words. Split and leet spellings
     * only count when the decoded word is a sensitive one, so "e.g." and
     * "B12" pass.
     */
    private function detect_obfuscation( array $rule, $text ) {
        if ( preg_match( '~[\x{200B}-\x{200D}\x{2060}\x{FEFF}\x{00AD}]~u', $text, $m, PREG_OFFSET_CAPTURE ) ) {
            $start = self::char_offset( $text, $m[0][1] );
            return $this->result( $rule, 'fail', self::sentence( $text, $start, 1 ),
                'O texto tem caractere invisível no meio das palavras, recurso usado para driblar a revisão.',
                'Apague o caractere invisível (copie o texto para um editor simples e cole de volta).' );
        }

        if ( preg_match( '~\S*\p{Latin}\S*~u', $text ) && preg_match_all( '~[\p{L}]+~u', $text, $words, PREG_OFFSET_CAPTURE ) ) {
            foreach ( $words[0] as $w ) {
                if ( preg_match( '~\p{Latin}~u', $w[0] ) && preg_match( '~[\p{Cyrillic}\p{Greek}]~u', $w[0] ) ) {
                    $start = self::char_offset( $text, $w[1] );
                    return $this->result( $rule, 'fail', self::sentence( $text, $start, mb_strlen( $w[0], 'UTF-8' ) ),
                        sprintf( 'A palavra "%s" mistura letras latinas com letras de outro alfabeto que parecem iguais.', $w[0] ),
                        'Reescreva a palavra digitando todas as letras normalmente.' );
                }
            }
        }

        $folded    = self::fold( $text );
        $sensitive = array_map( array( __CLASS__, 'fold' ), $this->vocab( 'sensitive_words' ) );
        $patterns  = array(
            'split' => '~(?<![\p{L}\p{N}])\p{L}(?:[.\-_*·•|]\s?\p{L}){2,}(?![\p{L}\p{N}])~u',
            'leet'  => '~(?<![\p{L}\p{N}@$])[\p{L}0-9@$]*\p{L}[0-9@$]+\p{L}[\p{L}0-9@$]*~u',
        );

        foreach ( $patterns as $kind => $re ) {
            if ( ! preg_match_all( $re, $folded, $m, PREG_OFFSET_CAPTURE ) ) {
                continue;
            }
            foreach ( $m[0] as $hit ) {
                $decoded = 'split' === $kind
                    ? preg_replace( '~[^\p{L}]~u', '', $hit[0] )
                    : strtr( $hit[0], array( '0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '8' => 'b', '@' => 'a', '$' => 's' ) );
                if ( ! self::contains_sensitive( $decoded, $sensitive ) ) {
                    continue;
                }
                $start = self::char_offset( $folded, $hit[1] );
                $len   = mb_strlen( $hit[0], 'UTF-8' );
                $found = mb_substr( $text, $start, $len, 'UTF-8' );
                return $this->result( $rule, 'fail', self::sentence( $text, $start, $len ),
                    sprintf( '"%s" é a palavra "%s" escrita com truque de grafia, o que a política trata como tentativa de driblar a revisão.', $found, $decoded ),
                    'Escreva a palavra normalmente e, se ela for proibida, troque a frase.' );
            }
        }

        return $this->result( $rule, 'pass' );
    }

    private static function contains_sensitive( $word, array $sensitive ) {
        foreach ( $sensitive as $s ) {
            if ( $s === $word || ( mb_strlen( $s, 'UTF-8' ) >= 4 && false !== mb_strpos( $word, $s, 0, 'UTF-8' ) ) ) {
                return true;
            }
        }
        return false;
    }

    // =========================================================================
    // Page model
    // =========================================================================

    /**
     * Everything the page detectors read, extracted once: visible text (with
     * line breaks at block edges), links, iframes, scripts, modal containers.
     */
    private function parse_page( $html, array $context ) {
        $page = array(
            'text' => '', 'links' => array(), 'frames' => array(), 'scripts' => array(), 'handlers' => array(),
            'meta_refresh' => array(), 'images' => array(), 'emphasis' => array(), 'modals' => array(), 'classes' => array(),
            'offer_host' => self::host( isset( $context['affiliate_link'] ) ? $context['affiliate_link'] : '' ),
            'page_host'  => self::host( isset( $context['page_url'] ) ? $context['page_url'] : '' ),
        );

        if ( '' === trim( $html ) || ! class_exists( 'DOMDocument' ) ) {
            return $page;
        }

        $dom      = new DOMDocument();
        $previous = libxml_use_internal_errors( true );
        $dom->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NOWARNING | LIBXML_NOERROR );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );

        foreach ( $dom->getElementsByTagName( 'script' ) as $script ) {
            if ( ! $script->getAttribute( 'src' ) && trim( $script->textContent ) ) {
                $type = strtolower( $script->getAttribute( 'type' ) );
                if ( '' === $type || false !== strpos( $type, 'javascript' ) || 'module' === $type ) {
                    $page['scripts'][] = $script->textContent;
                }
            }
        }

        foreach ( $dom->getElementsByTagName( 'meta' ) as $meta ) {
            if ( 'refresh' === strtolower( $meta->getAttribute( 'http-equiv' ) ) && preg_match( '~url\s*=~i', $meta->getAttribute( 'content' ) ) ) {
                $page['meta_refresh'][] = $meta->getAttribute( 'content' );
            }
        }

        foreach ( array( 'iframe', 'frame', 'embed', 'object' ) as $tag ) {
            foreach ( $dom->getElementsByTagName( $tag ) as $frame ) {
                $src = $frame->getAttribute( 'src' ) ?: $frame->getAttribute( 'data-src' ) ?: $frame->getAttribute( 'data' );
                if ( $src ) {
                    $page['frames'][] = $src;
                }
            }
        }

        foreach ( $dom->getElementsByTagName( 'img' ) as $img ) {
            $page['images'][] = trim( $img->getAttribute( 'alt' ) . ' ' . $img->getAttribute( 'title' ) );
        }

        $xpath = new DOMXPath( $dom );
        foreach ( $xpath->query( '//*[@*[starts-with(name(), "on")]]' ) as $el ) {
            foreach ( $el->attributes as $attr ) {
                if ( 0 === strpos( strtolower( $attr->name ), 'on' ) ) {
                    $page['handlers'][] = array( 'event' => strtolower( substr( $attr->name, 2 ) ), 'code' => $attr->value, 'tag' => strtolower( $el->nodeName ) );
                }
            }
        }

        foreach ( $xpath->query( '//*[@class or @id]' ) as $el ) {
            if ( ! $el instanceof DOMElement ) {
                continue;
            }
            $page['classes'][] = strtolower( $el->getAttribute( 'class' ) . ' ' . $el->getAttribute( 'id' ) );
        }

        // Drop what never renders as text, then read the rest.
        foreach ( array( 'script', 'style', 'noscript', 'template', 'svg', 'head' ) as $tag ) {
            $nodes = array();
            foreach ( $dom->getElementsByTagName( $tag ) as $node ) {
                $nodes[] = $node;
            }
            foreach ( $nodes as $node ) {
                $node->parentNode->removeChild( $node );
            }
        }

        foreach ( $dom->getElementsByTagName( 'a' ) as $a ) {
            $page['links'][] = $this->link_info( $a, $page );
        }
        foreach ( $dom->getElementsByTagName( 'button' ) as $b ) {
            $page['links'][] = $this->link_info( $b, $page );
        }

        foreach ( $xpath->query( '//h1|//h2|//h3|//h4|//figcaption' ) as $el ) {
            $page['emphasis'][] = self::collapse( self::node_text( $el ) );
        }

        foreach ( $xpath->query( '//*[@class or @id]' ) as $el ) {
            if ( ! $el instanceof DOMElement || ! self::is_modal( $el ) || self::is_hidden( $el ) ) {
                continue;
            }
            // Only the outermost container of a modal: its inner box is the same modal.
            for ( $p = $el->parentNode; $p instanceof DOMElement; $p = $p->parentNode ) {
                if ( self::is_modal( $p ) ) {
                    continue 2;
                }
            }
            $page['modals'][] = array(
                'text'     => self::collapse( self::node_text( $el ) ),
                'closable' => $this->has_close_control( $el, $page ),
            );
        }

        $body         = $dom->getElementsByTagName( 'body' )->item( 0 );
        $page['text'] = self::collapse( self::node_text( $body ? $body : $dom ) );

        return $page;
    }

    private static function node_text( DOMNode $node ) {
        $out = '';
        foreach ( $node->childNodes as $child ) {
            if ( XML_TEXT_NODE === $child->nodeType || XML_CDATA_SECTION_NODE === $child->nodeType ) {
                $out .= $child->nodeValue;
            } elseif ( XML_ELEMENT_NODE === $child->nodeType ) {
                $block = in_array( strtolower( $child->nodeName ), self::$block_tags, true );
                $out  .= ( $block ? "\n" : '' ) . self::node_text( $child ) . ( $block ? "\n" : '' );
            }
        }
        return $out;
    }

    private static function collapse( $text ) {
        $text = preg_replace( '~[ \t\r\f\v\x{00A0}]+~u', ' ', $text );
        $text = preg_replace( '~ *\n[\s]*~u', "\n", $text );
        return trim( $text );
    }

    private function link_info( DOMElement $el, array $page ) {
        $href    = trim( $el->getAttribute( 'href' ) );
        $onclick = $el->getAttribute( 'onclick' );
        $label   = self::collapse( self::node_text( $el ) );
        if ( '' === $label ) {
            $label = trim( $el->getAttribute( 'aria-label' ) ?: $el->getAttribute( 'title' ) );
        }
        $host     = self::host( $href );
        $to_offer = $el->hasAttribute( 'data-pb-cta' )
            || ( $page['offer_host'] && $host === $page['offer_host'] )
            || ( $page['offer_host'] && $onclick && false !== stripos( $onclick, $page['offer_host'] ) );

        $external = $host && $host !== $page['page_host'];

        return array(
            'tag'      => strtolower( $el->nodeName ),
            'label'    => $label,
            'href'     => $href,
            'host'     => $host,
            'to_offer' => $to_offer,
            'external' => $external,
            'aria'     => strtolower( $el->getAttribute( 'aria-label' ) ),
            'classes'  => strtolower( $el->getAttribute( 'class' ) ),
            'close'    => (bool) preg_match( '~close|dismiss|fechar~i', implode( ' ', array_map( function ( $a ) {
                return $a->name;
            }, iterator_to_array( $el->attributes ) ) ) ),
        );
    }

    private static function host( $url ) {
        if ( ! is_string( $url ) || ! preg_match( '~^(https?:)?//~i', $url ) ) {
            return '';
        }
        $host = parse_url( ( 0 === strpos( $url, '//' ) ? 'https:' : '' ) . $url, PHP_URL_HOST );
        return $host ? preg_replace( '~^www\.~', '', strtolower( $host ) ) : '';
    }

    private static function is_modal( DOMElement $el ) {
        $tokens = strtolower( $el->getAttribute( 'class' ) . ' ' . $el->getAttribute( 'id' ) );
        return (bool) preg_match( '~(^|[\s_-])(modal|overlay|popup|pop-up|interstitial|gate|scrim|lightbox)($|[\s_-])~', $tokens )
            && ! preg_match( '~(^|[\s_-])(footer|close|btn|button|header|title|body|content)($|[\s_-])~', $tokens )
            || 'true' === strtolower( $el->getAttribute( 'aria-modal' ) ) && 'dialog' === strtolower( $el->getAttribute( 'role' ) );
    }

    private static function is_hidden( DOMElement $el ) {
        $style = strtolower( str_replace( ' ', '', $el->getAttribute( 'style' ) ) );
        return $el->hasAttribute( 'hidden' )
            || 'true' === strtolower( $el->getAttribute( 'aria-hidden' ) )
            || false !== strpos( $style, 'display:none' )
            || (bool) preg_match( '~(^|\s)(hidden|is-hidden|d-none)(\s|$)~', strtolower( $el->getAttribute( 'class' ) ) );
    }

    /** A control inside the modal that closes it without leaving for the offer. */
    private function has_close_control( DOMElement $modal, array $page ) {
        $close = array_map( array( __CLASS__, 'fold' ), $this->vocab( 'close_labels' ) );
        foreach ( array( 'button', 'a', 'span', 'div' ) as $tag ) {
            foreach ( $modal->getElementsByTagName( $tag ) as $el ) {
                $info = $this->link_info( $el, $page );
                if ( $info['to_offer'] || ( 'a' === $info['tag'] && $info['external'] ) ) {
                    continue;
                }
                $label = self::fold( $info['label'] );
                if ( $info['close'] || in_array( $label, $close, true ) || preg_match( '~close|fechar~', $info['aria'] ) ) {
                    return true;
                }
            }
        }
        return false;
    }

    // =========================================================================
    // Script analysis
    // =========================================================================

    /**
     * Where a statement in a script runs from: a user action (click/submit
     * handler), automatically (top level, timers, load/unload events, IIFE), or
     * somewhere we cannot tell (a named function called from elsewhere).
     *
     * A small scanner, not a parser: it skips strings and comments and keeps a
     * stack of the brackets open at $pos, then reads the code just before each
     * bracket. Good enough for the inline scripts a presell carries.
     */
    private static function script_context( $code, $pos ) {
        $stack = array();
        $len   = min( strlen( $code ), $pos );
        for ( $i = 0; $i < $len; $i++ ) {
            $c = $code[ $i ];
            if ( '/' === $c && isset( $code[ $i + 1 ] ) && '/' === $code[ $i + 1 ] ) {
                $nl = strpos( $code, "\n", $i );
                $i  = false === $nl ? $len : $nl;
                continue;
            }
            if ( '/' === $c && isset( $code[ $i + 1 ] ) && '*' === $code[ $i + 1 ] ) {
                $end = strpos( $code, '*/', $i + 2 );
                $i   = false === $end ? $len : $end + 1;
                continue;
            }
            if ( '"' === $c || "'" === $c || '`' === $c ) {
                for ( $i++; $i < $len && $code[ $i ] !== $c; $i++ ) {
                    if ( '\\' === $code[ $i ] ) {
                        $i++;
                    }
                }
                continue;
            }
            if ( '{' === $c || '(' === $c ) {
                $stack[] = $i;
            } elseif ( ( '}' === $c || ')' === $c ) && $stack ) {
                array_pop( $stack );
            }
        }

        if ( ! $stack ) {
            return 'auto';
        }

        // Each bracket is read with the code of its own statement: back to the
        // previous ; { or } — so "btn.addEventListener('click', function()"
        // stays whole for the function body, and a setTimeout on the next
        // statement is not mistaken for part of the click binding.
        $kinds = array();
        foreach ( $stack as $open ) {
            $from = max( 0, $open - 200 );
            $seg  = substr( $code, $from, $open - $from );
            $cut  = max( strrpos( $seg, ';' ), strrpos( $seg, '{' ), strrpos( $seg, '}' ) );
            if ( false !== $cut && $cut > 0 || ( isset( $seg[0] ) && in_array( $seg[0], array( ';', '{', '}' ), true ) ) ) {
                $seg = substr( $seg, $cut + 1 );
            }
            $kinds[] = self::opener_kind( $seg, $code[ $open ] );
        }

        if ( in_array( 'user', $kinds, true ) ) {
            return 'user';
        }
        if ( in_array( 'auto', $kinds, true ) ) {
            return 'auto';
        }
        return 'unknown';
    }

    private static function opener_kind( $before, $bracket ) {
        $user_events = 'click|dblclick|submit|change|input|keydown|keyup|keypress|touchstart|touchend|pointerdown|pointerup|mousedown|mouseup';
        $auto_events = 'load|DOMContentLoaded|pageshow|readystatechange|visibilitychange|blur|focus|mouseleave|mouseout|scroll|beforeunload|unload|popstate|pagehide';

        if ( preg_match( '~addEventListener\s*\(\s*[\'"](' . $user_events . ')[\'"]~i', $before )
            || preg_match( '~\.on(' . $user_events . ')\s*=~i', $before )
            || preg_match( '~\.(click|submit|on)\s*\(\s*([\'"](' . $user_events . ')[\'"])?~i', $before ) && ! preg_match( '~\.on\s*\(\s*[\'"](' . $auto_events . ')~i', $before ) ) {
            return 'user';
        }
        if ( preg_match( '~(setTimeout|setInterval|requestAnimationFrame)\s*\(?\s*$~', rtrim( $before ) )
            || preg_match( '~(setTimeout|setInterval|requestAnimationFrame)\s*\(~', $before )
            || preg_match( '~addEventListener\s*\(\s*[\'"](' . $auto_events . ')[\'"]~i', $before )
            || preg_match( '~\.on(' . $auto_events . ')\s*=~i', $before )
            || preg_match( '~\$\(\s*(document|window|function)|\.ready\s*\(~', $before ) ) {
            return 'auto';
        }
        // Body of an immediately invoked function — "(function(){", "!function(){",
        // "(() => {" — or of a callback handed straight to a call that runs now
        // (forEach at top level). Both run at load.
        if ( '{' === $bracket && preg_match( '~[(!]\s*(?:async\s+)?(?:function\s*\w*\s*\([^)]*\)|\([^)]*\)\s*=>)\s*$~', trim( $before ) ) ) {
            return 'auto';
        }
        return 'other';
    }

    /** Occurrences of a JS pattern across the page scripts, with their context. */
    private static function script_hits( array $scripts, $re ) {
        $out = array();
        foreach ( $scripts as $code ) {
            // Search a copy with comments and string contents blanked out, so
            // "// location.href = u" and "'location.href = u'" are not code.
            // Same offsets, so the context is read from the real code.
            if ( preg_match_all( $re, self::mask_js( $code ), $m, PREG_OFFSET_CAPTURE ) ) {
                foreach ( $m[0] as $hit ) {
                    $line  = substr( $code, $hit[1], 160 );
                    $nl    = strpos( $line, "\n" );
                    $out[] = array(
                        'context' => self::script_context( $code, $hit[1] ),
                        'snippet' => trim( false === $nl ? $line : substr( $line, 0, $nl ) ),
                        'code'    => $code,
                    );
                }
            }
        }
        return $out;
    }

    /** Comments and string contents → spaces, offsets unchanged. */
    private static function mask_js( $code ) {
        $out = $code;
        $len = strlen( $code );
        for ( $i = 0; $i < $len; $i++ ) {
            $c = $code[ $i ];
            if ( '/' === $c && isset( $code[ $i + 1 ] ) && ( '/' === $code[ $i + 1 ] || '*' === $code[ $i + 1 ] ) ) {
                $end = '/' === $code[ $i + 1 ] ? strpos( $code, "\n", $i ) : strpos( $code, '*/', $i + 2 );
                $end = false === $end ? $len : ( '/' === $code[ $i + 1 ] ? $end : $end + 2 );
                $out = substr_replace( $out, str_repeat( ' ', $end - $i ), $i, $end - $i );
                $i   = $end - 1;
                continue;
            }
            if ( '"' === $c || "'" === $c || '`' === $c ) {
                for ( $j = $i + 1; $j < $len && $code[ $j ] !== $c; $j++ ) {
                    if ( '\\' === $code[ $j ] ) {
                        $j++;
                    }
                }
                $inner = min( $j, $len ) - $i - 1;
                if ( $inner > 0 ) {
                    $out = substr_replace( $out, str_repeat( ' ', $inner ), $i + 1, $inner );
                }
                $i = $j;
            }
        }
        return $out;
    }

    const RE_REDIRECT = '~(?<![\w.])(?:window\.|document\.|top\.|self\.|parent\.)?location(?:\.href)?\s*=(?!=)|location\.(?:replace|assign)\s*\(|window\.navigate\s*\(~';

    // =========================================================================
    // Page detectors
    // =========================================================================

    private function run_page_detector( array $rule, array $page, array $context ) {
        $map = array(
            'structure:refund_policy'        => 'page_refund_policy',
            'structure:affiliate_disclosure' => 'page_affiliate_disclosure',
            'structure:contact'              => 'page_contact',
            'structure:advertiser_identity'  => 'page_advertiser_identity',
            'structure:before_after'         => 'page_before_after',
            'script:countdown'               => 'page_countdown',
            'script:auto_redirect'           => 'page_auto_redirect',
            'script:popup'                   => 'page_popup',
            'script:history_trap'            => 'page_history_trap',
            'structure:decoy_controls'       => 'page_decoy_controls',
            'structure:blocking_modal'       => 'page_blocking_modal',
            'structure:text_volume'          => 'page_text_volume',
            'structure:framing'              => 'page_framing',
            'structure:source_overlap'       => 'page_source_overlap',
            'structure:placeholder'          => 'page_placeholder',
            'script:cloaking'                => 'page_cloaking',
            'structure:privacy_policy'       => 'page_privacy_policy',
        );

        $detector = isset( $rule['detector'] ) ? $rule['detector'] : '';
        if ( ! isset( $map[ $detector ] ) ) {
            return $this->result( $rule, 'not_applicable', '', 'Detector não implementado: ' . $detector, '', 'quote', array( 'unimplemented' => true ) );
        }
        if ( '' === $page['text'] && ! $page['scripts'] && ! $page['frames'] && ! $page['images'] && ! $page['links'] && ! $page['meta_refresh'] ) {
            return $this->result( $rule, 'not_applicable', '', 'Página vazia ou HTML ilegível.' );
        }
        return $this->{ $map[ $detector ] }( $rule, $page, $context );
    }

    /**
     * The sentence around the first match of a folded pattern, windowed to
     * MAX_EVIDENCE around the match. Pages without punctuation between items
     * make "sentences" hundreds of words long; the window keeps the matched
     * words in the evidence.
     */
    private function first_sentence( $text, $re ) {
        $folded = self::fold( $text );
        if ( ! $re || ! preg_match( $re, $folded, $m, PREG_OFFSET_CAPTURE ) ) {
            return '';
        }
        return self::sentence( $text, self::char_offset( $folded, $m[0][1] ), mb_strlen( $m[0][0], 'UTF-8' ) );
    }

    private function page_refund_policy( array $rule, array $page ) {
        $guarantee_re = $this->vocab_pattern( 'guarantee_words' );
        $mention      = $guarantee_re ? $this->first_sentence( $page['text'], $guarantee_re ) : '';
        if ( '' === $mention ) {
            return $this->result( $rule, 'not_applicable', '', 'A página não fala em garantia.' );
        }

        $refund_re = $this->vocab_pattern( 'refund_words' );
        foreach ( self::sentences( $page['text'] ) as $s ) {
            $f = self::fold( $s['text'] );
            if ( $refund_re && preg_match( $refund_re, $f ) && preg_match( '~\d+\s*-?\s*(dias|dia|days|day|semanas|weeks|meses|months)~u', $f ) ) {
                return $this->result( $rule, 'pass' );
            }
        }
        foreach ( $page['links'] as $link ) {
            if ( preg_match( '~reembolso|refund|devolu|returns?\b~', self::fold( $link['label'] . ' ' . $link['href'] ) ) && ! $link['to_offer'] ) {
                return $this->result( $rule, 'pass' );
            }
        }

        // "60-day guarantee noted on the official page": the page reports the
        // seller's guarantee instead of offering one — weaker, not absent.
        if ( preg_match( '~site oficial|pagina oficial|official (page|site|website)|seller|vendedor|fabricante|manufacturer~', self::fold( $mention ) ) ) {
            return $this->result( $rule, 'warn', $mention,
                'A página cita a garantia do vendedor sem dizer o prazo de reembolso nem como pedir.',
                'Diga o prazo e como pedir o reembolso, ou cite a política do vendedor com link. ' . self::example_fix( $rule ) );
        }

        return $this->result( $rule, 'fail', $mention,
            'A página fala em garantia, mas não diz em quantos dias nem como pedir o reembolso.',
            'Inclua uma frase com prazo e forma de pedido, por exemplo: ' . self::example_fix( $rule ) );
    }

    private function page_affiliate_disclosure( array $rule, array $page ) {
        $re = $this->vocab_pattern( 'disclosure_words' );
        if ( $re && preg_match( $re, self::fold( $page['text'] ) ) ) {
            return $this->result( $rule, 'pass' );
        }
        return $this->result( $rule, 'fail', '',
            'Nenhum aviso de afiliado ou de publicidade foi encontrado no texto da página.',
            'Inclua um aviso visível, por exemplo no rodapé: ' . self::example_fix( $rule ), 'absence' );
    }

    private function page_contact( array $rule, array $page ) {
        $text = $page['text'];
        $email = preg_match( '~[\w.+-]+@[\w-]+\.[\w.]+~u', $text );
        $phone = preg_match( '~(?<!\d)(?:\+\d{1,3}[\s.-]?)?\(?\d{2,3}\)?[\s.-]?\d{4,5}[\s.-]?\d{4}(?!\d)~', $text );
        if ( $email || $phone ) {
            return $this->result( $rule, 'pass' );
        }
        $re = $this->vocab_pattern( 'contact_words' );
        foreach ( $page['links'] as $link ) {
            if ( $link['to_offer'] ) {
                continue;
            }
            if ( preg_match( '~^(mailto|tel):~i', $link['href'] ) || ( $re && preg_match( $re, self::fold( $link['label'] ) ) && '' !== $link['href'] && '#' !== $link['href'] ) ) {
                return $this->result( $rule, 'pass' );
            }
        }
        return $this->result( $rule, 'fail', '',
            'A página não traz e-mail, telefone nem link de contato (links que levam à oferta não contam).',
            'Inclua um contato no rodapé: ' . self::example_fix( $rule ), 'absence' );
    }

    private function page_advertiser_identity( array $rule, array $page ) {
        $folded = self::fold( $page['text'] );
        foreach ( $this->vocab( 'identity_patterns' ) as $entry ) {
            $re = self::compile( $entry );
            if ( $re && preg_match( $re, $folded ) ) {
                return $this->result( $rule, 'pass' );
            }
        }
        return $this->result( $rule, 'fail', '',
            'A página não identifica quem a publica: nenhum nome de empresa, CNPJ/registro ou endereço.',
            'Inclua no rodapé quem mantém o site: ' . self::example_fix( $rule ), 'absence' );
    }

    private function page_before_after( array $rule, array $page ) {
        $re = $this->vocab_pattern( 'before_after' );
        if ( ! $re ) {
            return $this->result( $rule, 'pass' );
        }
        foreach ( $page['images'] as $alt ) {
            if ( '' !== $alt && preg_match( $re, self::fold( $alt ) ) ) {
                return $this->result( $rule, 'fail', $alt,
                    'Uma imagem da página é apresentada como "antes e depois".',
                    'Remova a imagem de comparação de corpo. ' . self::example_fix( $rule ), 'markup' );
            }
        }
        foreach ( $page['emphasis'] as $heading ) {
            if ( preg_match( $re, self::fold( $heading ) ) ) {
                return $this->result( $rule, 'fail', $heading,
                    'Um título ou legenda apresenta uma comparação de "antes e depois".',
                    'Troque a seção de comparação por depoimentos em texto. ' . self::example_fix( $rule ) );
            }
        }
        $body = $this->vocab_pattern( 'body_words' );
        foreach ( self::sentences( $page['text'] ) as $s ) {
            $f = self::fold( $s['text'] );
            if ( preg_match( $re, $f ) && $body && preg_match( $body, $f ) ) {
                return $this->result( $rule, 'warn', $s['text'],
                    'O texto fala em "antes e depois" junto de corpo, peso ou pele.',
                    'Confira se não há comparação de corpo; se houver, remova. ' . self::example_fix( $rule ) );
            }
        }
        return $this->result( $rule, 'pass' );
    }

    private function page_countdown( array $rule, array $page ) {
        foreach ( $page['classes'] as $tokens ) {
            if ( preg_match( '~(^|[\s_-])(countdown|count-down|cronometro|contador|timer)($|[\s_-])~', $tokens, $m ) ) {
                return $this->result( $rule, 'fail', trim( $tokens ),
                    'A página tem um elemento de contador regressivo.',
                    'Remova o contador; se a oferta tem prazo real, informe a data por escrito.', 'markup' );
            }
        }
        foreach ( $page['scripts'] as $code ) {
            if ( preg_match( '~setInterval~', $code ) && preg_match( '~countdown|timer|minutes|seconds|minutos|segundos~i', $code ) ) {
                return $this->result( $rule, 'fail', 'setInterval',
                    'Um script da página atualiza um contador a cada segundo.',
                    'Remova o contador; se a oferta tem prazo real, informe a data por escrito.', 'markup' );
            }
        }
        foreach ( self::sentences( $page['text'] ) as $s ) {
            $f = self::fold( $s['text'] );
            if ( preg_match( '~\b\d{1,2}:\d{2}(:\d{2})?\b~', $f ) && preg_match( '~termina|expira|acaba|restam|resta|ends|expires|left|remaining~', $f ) ) {
                return $this->result( $rule, 'fail', $s['text'],
                    'O texto mostra um prazo em contagem regressiva.',
                    'Remova o contador; se a oferta tem prazo real, informe a data por escrito.' );
            }
        }
        return $this->result( $rule, 'pass' );
    }

    private function page_auto_redirect( array $rule, array $page ) {
        if ( $page['meta_refresh'] ) {
            return $this->result( $rule, 'fail', $page['meta_refresh'][0],
                'A página tem meta refresh: o navegador vai para outro endereço sozinho.',
                'Remova o meta refresh; o visitante deve ir à oferta só clicando.', 'markup' );
        }
        return $this->script_rule( $rule, $page, self::RE_REDIRECT,
            'Um script muda o endereço da página sem o visitante clicar em nada.',
            'Um script muda o endereço da página dentro de uma função que não deu para saber quando roda. Confira se ela só é chamada por clique.',
            'Faça o redirecionamento só dentro de um clique, ou troque por um link comum.' );
    }

    private function page_popup( array $rule, array $page ) {
        foreach ( $page['scripts'] as $code ) {
            if ( preg_match( '~(mouseleave|mouseout)~', $code ) && preg_match( '~clientY|exit|saida|sair~i', $code ) ) {
                return $this->result( $rule, 'fail', 'mouseleave',
                    'A página tem pop-up de saída: um script reage ao mouse saindo da janela.',
                    'Remova o pop-up de saída.', 'markup' );
            }
        }
        return $this->script_rule( $rule, $page, '~window\.open\s*\(~',
            'Um script abre uma janela nova sem o visitante clicar.',
            'Um script abre uma janela nova dentro de uma função que não deu para saber quando roda. Confira se ela só é chamada por clique.',
            'Abra links só por clique, com <a target="_blank">.' );
    }

    private function page_history_trap( array $rule, array $page ) {
        foreach ( $page['scripts'] as $code ) {
            if ( preg_match( '~addEventListener\s*\(\s*[\'"]popstate|onpopstate\s*=~', $code ) ) {
                return $this->result( $rule, 'fail', 'popstate',
                    'Um script reage ao botão voltar do navegador.',
                    'Remova o tratamento de popstate; o botão voltar deve funcionar normalmente.', 'markup' );
            }
            if ( preg_match( '~beforeunload~', $code ) && preg_match( '~returnValue|return\s+[\'"]~', $code ) ) {
                return $this->result( $rule, 'fail', 'beforeunload',
                    'Um script tenta impedir o visitante de sair da página.',
                    'Remova o aviso de saída (beforeunload).', 'markup' );
            }
        }
        foreach ( $page['handlers'] as $h ) {
            if ( in_array( $h['event'], array( 'popstate', 'beforeunload' ), true ) ) {
                return $this->result( $rule, 'fail', 'on' . $h['event'],
                    'A página trata o botão voltar ou a saída do visitante.',
                    'Remova o atributo on' . $h['event'] . '.', 'markup' );
            }
        }
        return $this->script_rule( $rule, $page, '~history\.pushState\s*\(~',
            'Um script empilha entradas no histórico sem o visitante navegar, o que prende o botão voltar.',
            'Um script mexe no histórico dentro de uma função que não deu para saber quando roda.',
            'Remova o history.pushState.' );
    }

    /** Shared logic of the three script rules: auto → fail, unknown → warn, user → fine. */
    private function script_rule( array $rule, array $page, $re, $auto_msg, $unknown_msg, $fix ) {
        $worst = null;
        foreach ( self::script_hits( $page['scripts'], $re ) as $hit ) {
            if ( 'auto' === $hit['context'] ) {
                return $this->result( $rule, 'fail', $hit['snippet'], $auto_msg, $fix, 'markup' );
            }
            if ( 'unknown' === $hit['context'] || 'other' === $hit['context'] ) {
                $worst = $worst ?: $hit;
            }
        }
        foreach ( $page['handlers'] as $h ) {
            if ( preg_match( $re, $h['code'] ) && in_array( $h['event'], array( 'load', 'error', 'mouseover', 'mouseleave', 'focus', 'blur', 'scroll', 'pageshow' ), true ) ) {
                return $this->result( $rule, 'fail', 'on' . $h['event'] . '="' . trim( $h['code'] ) . '"', $auto_msg, $fix, 'markup' );
            }
        }
        if ( $worst ) {
            return $this->result( $rule, 'warn', $worst['snippet'], $unknown_msg, $fix, 'markup' );
        }
        return $this->result( $rule, 'pass' );
    }

    private function page_decoy_controls( array $rule, array $page ) {
        $decline = array_map( array( __CLASS__, 'fold' ), $this->vocab( 'decline_labels' ) );
        $policy  = array_map( array( __CLASS__, 'fold' ), $this->vocab( 'policy_labels' ) );

        foreach ( $page['links'] as $link ) {
            if ( ! $link['to_offer'] ) {
                continue;
            }
            $label = trim( preg_replace( '~[\s.!]+$~u', '', self::fold( $link['label'] ) ) );
            if ( '' === $label ) {
                continue;
            }
            if ( in_array( $label, $decline, true ) || self::starts_with_any( $label, $decline, 3 ) ) {
                return $this->result( $rule, 'fail', $link['label'],
                    sprintf( 'O botão "%s" leva à oferta. Quem recusa ou fecha não pode ser mandado para a página de vendas.', $link['label'] ),
                    'Faça esse botão fechar o aviso e manter o visitante na página. ' . self::example_fix( $rule ) );
            }
            if ( in_array( $label, $policy, true ) ) {
                return $this->result( $rule, 'fail', $link['label'],
                    sprintf( 'O link "%s" leva à oferta em vez de levar à política que ele nomeia.', $link['label'] ),
                    'Aponte o link para a página real da política.' );
            }
        }

        foreach ( $page['links'] as $link ) {
            if ( $link['to_offer'] && preg_match( '~(^|[\s_-])(play|play-button|video-play)($|[\s_-])~', $link['classes'] ) ) {
                return $this->result( $rule, 'warn', $link['label'] ?: $link['classes'],
                    'Um elemento com aparência de "play" leva à oferta em vez de tocar um vídeo.',
                    'Use um vídeo de verdade ou tire o ícone de play.', $link['label'] ? 'quote' : 'markup' );
            }
        }
        return $this->result( $rule, 'pass' );
    }

    private static function starts_with_any( $label, array $list, $min_len ) {
        foreach ( $list as $item ) {
            if ( mb_strlen( $item, 'UTF-8' ) >= $min_len && 0 === mb_strpos( $label, $item . ' ', 0, 'UTF-8' ) ) {
                return true;
            }
        }
        return false;
    }

    private function page_blocking_modal( array $rule, array $page ) {
        foreach ( $page['modals'] as $modal ) {
            if ( ! $modal['closable'] ) {
                $evidence = mb_substr( $modal['text'], 0, 160, 'UTF-8' );
                $nl       = mb_strpos( $evidence, "\n", 0, 'UTF-8' );
                return $this->result( $rule, 'fail', false === $nl ? $evidence : mb_substr( $evidence, 0, $nl, 'UTF-8' ),
                    'Um modal cobre a página ao carregar e não tem botão para fechar que mantenha o visitante na página.',
                    'Inclua um botão de fechar (×) que esconda o modal e mostre o conteúdo.' );
            }
        }
        return $this->result( $rule, $page['modals'] ? 'pass' : 'not_applicable', '', $page['modals'] ? '' : 'A página não tem modal visível ao carregar.' );
    }

    private function page_text_volume( array $rule, array $page ) {
        $words = preg_match_all( '~\p{L}[\p{L}\p{N}\'-]*~u', $page['text'] );
        $ctas  = 0;
        foreach ( $page['links'] as $link ) {
            if ( $link['to_offer'] ) {
                $ctas++;
            }
        }
        $ratio = $words ? $ctas * 100 / $words : (float) $ctas;
        $stats = array( 'words' => $words, 'offer_links' => $ctas, 'per_100_words' => round( $ratio, 2 ) );
        $msg   = sprintf( '%d palavras de texto e %d links para a oferta (%.1f a cada 100 palavras).', $words, $ctas, $ratio );

        if ( $words < $this->threshold( 'min_words_fail', 150 ) || $ratio > $this->threshold( 'cta_per_100_words_fail', 4 ) ) {
            return $this->result( $rule, 'fail', '', $msg . ' É pouco conteúdo próprio para tanta saída.', 'Acrescente informação útil sobre o produto e reduza os links repetidos para a oferta.', 'absence', array( 'stats' => $stats ) );
        }
        if ( $words < $this->threshold( 'min_words_warn', 400 ) || $ratio > $this->threshold( 'cta_per_100_words_warn', 2 ) ) {
            return $this->result( $rule, 'warn', '', $msg . ' Está no limite.', 'Acrescente conteúdo próprio ou reduza os links para a oferta.', 'absence', array( 'stats' => $stats ) );
        }
        return $this->result( $rule, 'pass', '', '', '', 'absence', array( 'stats' => $stats ) );
    }

    private function page_framing( array $rule, array $page ) {
        $video = $this->vocab( 'video_hosts' );
        foreach ( $page['frames'] as $src ) {
            $host = self::host( $src );
            if ( ! $host || $host === $page['page_host'] ) {
                continue;
            }
            $is_video = false;
            foreach ( $video as $v ) {
                if ( $host === $v || self::ends_with( $host, '.' . $v ) ) {
                    $is_video = true;
                }
            }
            if ( ! $is_video ) {
                return $this->result( $rule, 'fail', $src,
                    sprintf( 'A página exibe o site %s dentro de um iframe. Mostrar conteúdo de outro domínio em frame é conteúdo copiado.', $host ),
                    'Tire o iframe e use conteúdo próprio; a oferta fica só no link.', 'markup' );
            }
        }
        return $this->result( $rule, 'pass' );
    }

    private static function ends_with( $haystack, $needle ) {
        return '' !== $needle && substr( $haystack, -strlen( $needle ) ) === $needle;
    }

    private function page_source_overlap( array $rule, array $page, array $context ) {
        $source = isset( $context['source_shingles'] ) ? (array) $context['source_shingles'] : array();
        if ( ! $source ) {
            return $this->result( $rule, 'not_applicable', '', 'Sem a página de origem para comparar (a página não foi importada com IA).' );
        }

        $size   = (int) $this->threshold( 'shingle_size', 8 );
        $tokens = self::tokenize( $page['text'] );
        $set    = array_flip( $source );
        $total  = 0;
        $shared = 0;
        $first  = null;

        for ( $i = 0, $n = count( $tokens ) - $size; $i <= $n; $i++ ) {
            $words = array();
            for ( $j = 0; $j < $size; $j++ ) {
                $words[] = $tokens[ $i + $j ]['folded'];
            }
            $total++;
            if ( isset( $set[ crc32( implode( ' ', $words ) ) ] ) ) {
                $shared++;
                if ( null === $first ) {
                    $first = $i;
                }
            }
        }

        if ( ! $total ) {
            return $this->result( $rule, 'not_applicable', '', 'Texto curto demais para medir cópia.' );
        }

        $ratio    = $shared / $total;
        $stats    = array( 'overlap' => round( $ratio, 3 ) );
        $evidence = '';
        if ( null !== $first ) {
            $a        = $tokens[ $first ];
            $b        = $tokens[ $first + $size - 1 ];
            $evidence = mb_substr( $page['text'], $a['start'], $b['start'] + $b['len'] - $a['start'], 'UTF-8' );
        }
        $msg = sprintf( '%d%% dos trechos de %d palavras da página são iguais aos da página de origem.', round( $ratio * 100 ), $size );

        if ( $ratio > $this->threshold( 'overlap_fail', 0.30 ) ) {
            return $this->result( $rule, 'fail', $evidence, $msg, 'Reescreva os trechos copiados com análise e contexto próprios.', 'quote', array( 'stats' => $stats ) );
        }
        if ( $ratio > $this->threshold( 'overlap_warn', 0.15 ) ) {
            return $this->result( $rule, 'warn', $evidence, $msg, 'Reescreva os trechos copiados com análise e contexto próprios.', 'quote', array( 'stats' => $stats ) );
        }
        return $this->result( $rule, 'pass', '', '', '', 'quote', array( 'stats' => $stats ) );
    }

    private function page_placeholder( array $rule, array $page, array $context ) {
        $re = $this->vocab_pattern( 'placeholder' );
        if ( $re && ( $s = $this->first_sentence( $page['text'], $re ) ) ) {
            return $this->result( $rule, 'fail', $s,
                'A página tem texto de preenchimento ou de exemplo.',
                'Troque o trecho pelo conteúdo real ou apague a seção.' );
        }

        // The template's sample product can only be told from the real one
        // when the page says what it sells: a page that IS about MemoHoney
        // would otherwise fail as leftover sample copy.
        $product = self::fold( isset( $context['product_name'] ) ? $context['product_name'] : '' );
        if ( '' === $product ) {
            return $this->result( $rule, 'pass' );
        }
        foreach ( $this->vocab( 'example_products' ) as $example ) {
            $example = self::fold( $example );
            if ( '' === $example || false !== mb_strpos( $product, $example, 0, 'UTF-8' ) ) {
                continue;
            }
            $s = $this->first_sentence( $page['text'], self::compile( $example ) );
            if ( '' !== $s ) {
                return $this->result( $rule, 'fail', $s,
                    sprintf( 'O texto ainda cita "%s", o produto da copy de exemplo do template.', $example ),
                    'Reescreva o trecho sobre o produto anunciado ou desligue a seção.' );
            }
        }
        return $this->result( $rule, 'pass' );
    }

    private function page_cloaking( array $rule, array $page ) {
        foreach ( $page['scripts'] as $code ) {
            if ( preg_match( '~navigator\.userAgent~', $code ) && preg_match( '~bot|crawler|spider|headless|lighthouse|adsbot|googlebot|bingbot~i', $code ) ) {
                return $this->result( $rule, 'fail', 'navigator.userAgent',
                    'Um script lê o navegador do visitante procurando robôs, o que é usado para mostrar conteúdo diferente ao Google.',
                    'Remova o script; a página tem de ser a mesma para qualquer visitante.', 'markup' );
            }
            $acts = preg_match( self::RE_REDIRECT, $code ) || preg_match( '~document\.write|\.innerHTML\s*=|body\.style|\.style\.display\s*=~', $code );
            if ( $acts && preg_match( '~document\.referrer|[\'"](gclid|gbraid|wbraid|fbclid)[\'"]~', $code, $m ) ) {
                return $this->result( $rule, 'fail', $m[0],
                    'Um script troca o conteúdo ou redireciona conforme a origem do clique, o que é cloaking.',
                    'Remova a troca condicional; parâmetros de campanha só devem ser repassados ao link.', 'markup' );
            }
        }
        return $this->result( $rule, 'pass' );
    }

    private function page_privacy_policy( array $rule, array $page ) {
        $re    = $this->vocab_pattern( 'privacy_words' );
        $decoy = null;
        foreach ( $page['links'] as $link ) {
            if ( ! $re || ! preg_match( $re, self::fold( $link['label'] . ' ' . $link['href'] ) ) ) {
                continue;
            }
            $dead = '' === $link['href'] || '#' === $link['href'] || 0 === stripos( $link['href'], 'javascript:' );
            if ( ! $link['to_offer'] && ! $dead && 'button' !== $link['tag'] ) {
                return $this->result( $rule, 'pass' );
            }
            $decoy = $decoy ?: $link;
        }

        if ( $decoy ) {
            return $this->result( $rule, 'fail', $decoy['label'],
                $decoy['to_offer']
                    ? sprintf( 'O link "%s" existe, mas leva à oferta, não a uma política de privacidade.', $decoy['label'] )
                    : sprintf( 'O link "%s" existe, mas não leva a lugar nenhum.', $decoy['label'] ),
                'Crie uma página de política de privacidade no site e aponte o link para ela.' );
        }
        return $this->result( $rule, 'fail', '',
            'A página não tem link de política de privacidade.',
            'Inclua no rodapé um link para a política de privacidade do site. ' . self::example_fix( $rule ), 'absence' );
    }
}
