<?php
/**
 * The compliance score. Computed here, from per-rule statuses — never asked of
 * the AI, never estimated.
 *
 * ── Block score ──────────────────────────────────────────────────────────
 *
 *   applicable = rules of the block's scope and niche, minus not_applicable
 *   W  = Σ weight(rule)                        over applicable
 *   E  = Σ weight(pass) + 0.5 × Σ weight(warn)  over applicable
 *   score = 100 × E / W
 *
 *   weight: blocking 10, high 5, medium 3, low 1 (policy-rules.json `weights`).
 *   A block's results are its deterministic results plus its AI results; the
 *   two layers check disjoint rules, and if a rule ever came from both, the
 *   worse status wins.
 *
 *   W = 0 (every rule not_applicable) → no score: there was nothing to judge.
 *
 * ── Page score ───────────────────────────────────────────────────────────
 *
 *   S_rules  = the formula above over the PAGE-scope results (deterministic
 *              structure checks + the AI reading of the rendered page)
 *   S_blocks = pooled over every block AND the "other" text:
 *              100 × Σ_b E_b ÷ Σ_b W_b
 *              — a weighted average of block scores, each block weighted by
 *              its applicable rule mass W_b.
 *   score    = 0.5 × S_rules + 0.5 × S_blocks
 *
 *   The 50/50 split is deliberate. Pooled together, sixty blocks would carry
 *   ~40 times the rule mass of the page rules and drown them, and the page
 *   rules (bridge page, framing, redirects, disclosure) are where presells
 *   are actually disapproved. With no block mass at all, score = S_rules.
 *
 * ── Bands and the red seal ───────────────────────────────────────────────
 *
 *   The band is read from the score as DISPLAYED (rounded to an integer), so
 *   a page shown at 90 is green: ≥ 90 green, 70–89 yellow, < 70 red.
 *   Any blocking rule with status fail — in any block or in the page rules —
 *   sets `high_risk`: the badge shows the red "Alto risco de reprovação" seal.
 *
 *   And the number is CAPPED at BLOCKING_CAP (69, the top of the red band) —
 *   operator decision, 2026-11-17. Without it a page with one blocking fail
 *   among sixty clean blocks read 94 and green under a red seal: the colour
 *   contradicted the risk. The cap applies to the page and to each block
 *   badge; the uncapped number stays in `score_raw`, shown next to it, so the
 *   operator sees how much the cap took. The page's S_blocks pools the raw
 *   masses — the cap is applied once, to what is displayed.
 *
 * ── Nothing is filled in ─────────────────────────────────────────────────
 *
 *   A block whose AI layer did not come back has no score ("não avaliado");
 *   its deterministic issues are still listed. The page has a score only when
 *   the page AI call AND every block were evaluated. A partial number would be
 *   a guess about the part that is missing.
 *
 * Pure PHP; tests in tests/compliance-score.php.
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'PAGEBOLT_TESTING' ) ) {
    exit;
}

class PageBolt_Compliance_Score {

    const PAGE_RULES_SHARE = 0.5;

    /** Highest score a unit or page with a blocking fail can show. */
    const BLOCKING_CAP = 69;

    const GREEN_FROM  = 90;
    const YELLOW_FROM = 70;

    const STATE_COMPLETE      = 'complete';
    const STATE_NOT_EVALUATED = 'not_evaluated';
    const STATE_NOTHING       = 'nothing_applicable';

    private static $rank = array( 'fail' => 3, 'warn' => 2, 'pass' => 1, 'not_applicable' => 0 );
    private static $severity_rank = array( 'blocking' => 4, 'high' => 3, 'medium' => 2, 'low' => 1 );

    /**
     * Merges result lists by rule id; the worse status wins on a collision.
     * Results for rules unknown to the checklist are dropped.
     */
    public static function merge( PageBolt_Compliance_Rules $rules, array ...$lists ) {
        $out = array();
        foreach ( $lists as $list ) {
            foreach ( $list as $r ) {
                if ( empty( $r['rule_id'] ) || ! $rules->has( $r['rule_id'] ) || ! isset( self::$rank[ $r['status'] ] ) ) {
                    continue;
                }
                $id = $r['rule_id'];
                if ( ! isset( $out[ $id ] ) || self::$rank[ $r['status'] ] > self::$rank[ $out[ $id ]['status'] ] ) {
                    $out[ $id ] = $r;
                }
            }
        }
        return array_values( $out );
    }

    /**
     * Weighted tally of a result list: the numbers every score is made of.
     *
     * @return array { W, E, high_risk, counts{pass,warn,fail,not_applicable} }
     */
    public static function tally( array $results, PageBolt_Compliance_Rules $rules ) {
        $t = array(
            'W'         => 0.0,
            'E'         => 0.0,
            'high_risk' => false,
            'counts'    => array( 'pass' => 0, 'warn' => 0, 'fail' => 0, 'not_applicable' => 0 ),
        );
        foreach ( $results as $r ) {
            $rule = $rules->get( $r['rule_id'] );
            if ( ! $rule || ! isset( $t['counts'][ $r['status'] ] ) ) {
                continue;
            }
            $t['counts'][ $r['status'] ]++;
            if ( 'not_applicable' === $r['status'] ) {
                continue;
            }
            $w       = $rules->weight( $rule['severity'] );
            $t['W'] += $w;
            if ( 'pass' === $r['status'] ) {
                $t['E'] += $w;
            } elseif ( 'warn' === $r['status'] ) {
                $t['E'] += 0.5 * $w;
            } elseif ( 'blocking' === $rule['severity'] ) {
                $t['high_risk'] = true; // fail on a blocking rule
            }
        }
        return $t;
    }

    /** 100 × E ÷ W, or null when nothing applied. */
    public static function ratio( $E, $W ) {
        return $W > 0 ? round( 100 * $E / $W, 1 ) : null;
    }

    /**
     * The displayed score: capped when a blocking rule failed.
     *
     * @return array { score, score_raw, capped }
     */
    public static function cap( $score, $high_risk ) {
        if ( null === $score || ! $high_risk || $score <= self::BLOCKING_CAP ) {
            return array( 'score' => $score, 'score_raw' => $score, 'capped' => false );
        }
        return array( 'score' => (float) self::BLOCKING_CAP, 'score_raw' => $score, 'capped' => true );
    }

    /** green / yellow / red from the displayed (integer) score. */
    public static function band( $score ) {
        if ( null === $score ) {
            return null;
        }
        $shown = (int) round( $score );
        if ( $shown >= self::GREEN_FROM ) {
            return 'green';
        }
        return $shown >= self::YELLOW_FROM ? 'yellow' : 'red';
    }

    /**
     * fail/warn results with the rule's text, severity and source URL, worst
     * first — what the badge's panel lists.
     */
    public static function issues( array $results, PageBolt_Compliance_Rules $rules ) {
        $out = array();
        foreach ( $results as $r ) {
            if ( 'fail' !== $r['status'] && 'warn' !== $r['status'] ) {
                continue;
            }
            $rule  = $rules->get( $r['rule_id'] );
            $out[] = array_merge( $r, array(
                'rule'       => $rule['rule'],
                'policy'     => $rule['policy'],
                'severity'   => $rule['severity'],
                'source_url' => $rule['source_url'],
            ) );
        }
        usort( $out, function ( $a, $b ) {
            if ( $a['status'] !== $b['status'] ) {
                return 'fail' === $a['status'] ? -1 : 1;
            }
            $sa = self::$severity_rank[ $a['severity'] ];
            $sb = self::$severity_rank[ $b['severity'] ];
            return $sa !== $sb ? $sb - $sa : strcmp( $a['rule_id'], $b['rule_id'] );
        } );
        return $out;
    }

    /**
     * Score of one block (or of the "other" text, or of the page rules).
     *
     * @param array      $deterministic Results of the deterministic layer.
     * @param array|null $ai            BlockOutcome from the AI layer
     *                                  { evaluated, results, error? }, or null
     *                                  when this unit has no AI layer at all
     *                                  (the "other" text).
     */
    public static function unit( array $deterministic, $ai, PageBolt_Compliance_Rules $rules ) {
        $ai_ok   = null === $ai || ! empty( $ai['evaluated'] );
        $results = self::merge( $rules, $deterministic, $ai_ok && null !== $ai ? (array) $ai['results'] : array() );
        $t       = self::tally( $results, $rules );
        $score   = $ai_ok ? self::ratio( $t['E'], $t['W'] ) : null;

        if ( ! $ai_ok ) {
            $state = self::STATE_NOT_EVALUATED;
        } elseif ( null === $score ) {
            $state = self::STATE_NOTHING;
        } else {
            $state = self::STATE_COMPLETE;
        }

        $c = self::cap( $score, $t['high_risk'] );

        return array(
            'state'     => $state,
            'score'     => $c['score'],
            'score_raw' => $c['score_raw'],
            'capped'    => $c['capped'],
            'shown'     => null === $c['score'] ? null : (int) round( $c['score'] ),
            'band'      => self::band( $c['score'] ),
            // A blocking fail is real even when the AI half is missing.
            'high_risk' => $t['high_risk'],
            'W'         => $t['W'],
            'E'         => $t['E'],
            'counts'    => $t['counts'],
            'issues'    => self::issues( $results, $rules ),
            'ai_error'  => $ai_ok ? null : ( isset( $ai['error'] ) ? $ai['error'] : 'not_evaluated' ),
        );
    }

    /**
     * The page: S_rules and S_blocks combined 50/50 (see the class comment).
     *
     * @param array $page_unit   unit() of the page-scope results.
     * @param array $block_units unit() of every block, plus the "other" text.
     */
    public static function page( array $page_unit, array $block_units ) {
        $W = 0.0;
        $E = 0.0;
        $pending   = 0;
        $high_risk = ! empty( $page_unit['high_risk'] );

        foreach ( $block_units as $u ) {
            $high_risk = $high_risk || ! empty( $u['high_risk'] );
            if ( self::STATE_NOT_EVALUATED === $u['state'] ) {
                $pending++;
                continue;
            }
            $W += $u['W'];
            $E += $u['E'];
        }

        // Raw, not capped: the cap is applied once, to the page's final number.
        $s_rules  = self::STATE_COMPLETE === $page_unit['state'] ? ( isset( $page_unit['score_raw'] ) ? $page_unit['score_raw'] : $page_unit['score'] ) : null;
        $s_blocks = self::ratio( $E, $W );

        $complete = self::STATE_NOT_EVALUATED !== $page_unit['state'] && 0 === $pending;
        $score    = null;
        if ( $complete ) {
            if ( null !== $s_rules && null !== $s_blocks ) {
                $score = round( self::PAGE_RULES_SHARE * $s_rules + ( 1 - self::PAGE_RULES_SHARE ) * $s_blocks, 1 );
            } elseif ( null !== $s_rules ) {
                $score = $s_rules;
            } else {
                $score = $s_blocks;
            }
        }

        $c = self::cap( $score, $high_risk );

        return array(
            'state'          => $complete ? ( null === $score ? self::STATE_NOTHING : self::STATE_COMPLETE ) : self::STATE_NOT_EVALUATED,
            'score'          => $c['score'],
            'score_raw'      => $c['score_raw'],
            'capped'         => $c['capped'],
            'shown'          => null === $c['score'] ? null : (int) round( $c['score'] ),
            'band'           => self::band( $c['score'] ),
            'high_risk'      => $high_risk,
            'score_rules'    => $s_rules,
            'score_blocks'   => $s_blocks,
            'pending_blocks' => $pending,
            'page_ai_error'  => $page_unit['ai_error'],
        );
    }
}
