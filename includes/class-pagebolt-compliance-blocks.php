<?php
/**
 * Which fields of a page are scored blocks (with a badge) and which are "the
 * rest of the page" (no badge, still scored).
 *
 * Blocks exist only on the v2 templates, read from PageBolt_Templates_V2::spec():
 *
 *   title       — text field keyed heading, headline, title, sub, sub2,
 *                 subtitle, tagline, kicker, or *_title / *_heading
 *                 (pros_title and cons_title are column labels, not copy);
 *   description — every textarea, and every `lines` field written as
 *                 paragraphs.
 *
 * The same rule applies inside repeatable lists (an FAQ answer, a testimonial
 * text, a content block's heading and paragraphs), with ids like
 * "faq.items.2.answer".
 *
 * Everything else that is text — buttons, prices, testimonial names, FAQ
 * questions, item lists, badges — goes into ONE "other" text, one value per
 * line, which counts in the page score: "Garanta com 90% OFF só hoje" on a
 * button is caught there. On the five classic templates, all of the copy is
 * "other".
 *
 * On the v2 templates the same fields also come back one by one in `fields`
 * (same id format as blocks), so the editor can put a small indicator under
 * each of them — automatic checks only, no AI, no percentage (operator's
 * choice "b", 2026-11-17). The page score still uses the pooled text.
 *
 * Switched-off sections are skipped: they do not render, so they are not on
 * the page Google reviews.
 *
 * Pure PHP; tests in tests/compliance-score.php.
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'PAGEBOLT_TESTING' ) ) {
    exit;
}

class PageBolt_Compliance_Blocks {

    const TITLE_KEYS     = array( 'heading', 'headline', 'title', 'sub', 'sub2', 'subtitle', 'tagline', 'kicker' );
    const NOT_TITLE_KEYS = array( 'pros_title', 'cons_title' );

    /** Content keys that never hold copy. */
    const SKIP_KEYS = array( 'sections_enabled', 'highlight', 'icon', 'initials', 'aria', 'url', 'image', 'verdict_image' );

    /**
     * @param string $template
     * @param array  $content   content[section][key], as saved.
     * @param array  $meta      Presell meta (cta_text goes into "other").
     * @return array { blocks: array[], other: string, fields: array[] }
     *   block = { id, kind: title|description, section, key, row (int|null), sub (string|null), label, text }
     *   field = { id, section, key, row, sub, label, text } — the v2 texts that are not blocks
     */
    public static function extract( $template, array $content, array $meta = array() ) {
        $blocks = array();
        $other  = array();
        $fields = array();

        if ( ! empty( $meta['cta_text'] ) ) {
            $other[] = (string) $meta['cta_text'];
        }

        $enabled = isset( $content['sections_enabled'] ) && is_array( $content['sections_enabled'] ) ? $content['sections_enabled'] : array();

        if ( class_exists( 'PageBolt_Templates_V2' ) && PageBolt_Templates_V2::is_v2( $template ) ) {
            foreach ( PageBolt_Templates_V2::spec( $template ) as $section ) {
                $name = $section['name'];
                if ( ! self::section_on( $enabled, $name ) ) {
                    continue;
                }
                $values = isset( $content[ $name ] ) && is_array( $content[ $name ] ) ? $content[ $name ] : array();

                foreach ( $section['fields'] as $field ) {
                    $value = isset( $values[ $field['key'] ] ) ? $values[ $field['key'] ] : '';

                    if ( 'repeat' === $field['type'] ) {
                        foreach ( is_array( $value ) ? array_values( $value ) : array() as $row_i => $row ) {
                            foreach ( $field['fields'] as $sub ) {
                                $text = is_array( $row ) && isset( $row[ $sub['key'] ] ) ? $row[ $sub['key'] ] : '';
                                self::place(
                                    $blocks, $other, $fields, $sub, $text,
                                    $name . '.' . $field['key'] . '.' . $row_i . '.' . $sub['key'],
                                    $name, $field['key'], $row_i, $sub['key'],
                                    $section['label'] . ' › ' . $field['item_label'] . ' ' . ( $row_i + 1 ) . ' › ' . $sub['label']
                                );
                            }
                        }
                        continue;
                    }

                    self::place( $blocks, $other, $fields, $field, $value, $name . '.' . $field['key'], $name, $field['key'], null, null, $section['label'] . ' › ' . $field['label'] );
                }
            }
        } else {
            // Classic templates: no badges, every string is "other".
            foreach ( $content as $key => $value ) {
                if ( 'sections_enabled' === $key || ( is_array( $value ) && ! self::section_on( $enabled, $key ) ) ) {
                    continue;
                }
                self::collect_strings( $value, $other );
            }
        }

        return array( 'blocks' => $blocks, 'other' => implode( "\n", array_values( array_unique( $other ) ) ), 'fields' => $fields );
    }

    /** Title, description, or other — by the rule in the class comment. */
    public static function kind_of( array $field ) {
        $key  = $field['key'];
        $type = $field['type'];

        if ( 'textarea' === $type ) {
            return 'description';
        }
        if ( 'lines' === $type && isset( $field['hint'] ) && false !== mb_stripos( $field['hint'], 'parágrafo' ) ) {
            return 'description';
        }
        if ( 'text' === $type && ! in_array( $key, self::NOT_TITLE_KEYS, true )
            && ( in_array( $key, self::TITLE_KEYS, true ) || preg_match( '~_(title|heading)$~', $key ) ) ) {
            return 'title';
        }
        if ( in_array( $type, array( 'text', 'lines' ), true ) ) {
            return 'other';
        }
        return ''; // image, url, select: not copy
    }

    private static function place( array &$blocks, array &$other, array &$fields, array $field, $value, $id, $section, $key, $row, $sub, $label ) {
        $kind = self::kind_of( $field );
        $text = is_scalar( $value ) ? trim( (string) $value ) : '';
        if ( '' === $kind || '' === $text || in_array( $field['key'], self::SKIP_KEYS, true ) ) {
            return;
        }
        if ( 'other' === $kind ) {
            $other[]  = $text;
            $fields[] = array( 'id' => $id, 'section' => $section, 'key' => $key, 'row' => $row, 'sub' => $sub, 'label' => $label, 'text' => $text );
            return;
        }
        $blocks[] = array(
            'id'      => $id,
            'kind'    => $kind,
            'section' => $section,
            'key'     => $key,
            'row'     => $row,
            'sub'     => $sub,
            'label'   => $label,
            'text'    => $text,
        );
    }

    private static function collect_strings( $value, array &$out, $key = '' ) {
        if ( in_array( (string) $key, self::SKIP_KEYS, true ) ) {
            return;
        }
        if ( is_array( $value ) ) {
            foreach ( $value as $k => $v ) {
                self::collect_strings( $v, $out, $k );
            }
            return;
        }
        $text = is_scalar( $value ) ? trim( (string) $value ) : '';
        // URLs, colours, numbers and booleans are not copy.
        if ( '' === $text || is_bool( $value ) || is_numeric( $text ) || preg_match( '~^(https?:)?//|^#[0-9a-f]{3,8}$~i', $text ) ) {
            return;
        }
        $out[] = $text;
    }

    /**
     * Exactly pagebolt_section_on(), which the templates use — including its
     * quirk that the string 'false' is truthy. Scoring a section the page
     * hides, or skipping one it shows, would grade a different page.
     */
    private static function section_on( array $enabled, $section ) {
        return ! isset( $enabled[ $section ] ) || (bool) $enabled[ $section ];
    }

    /** Content hash of a block: part of the phase-7 cache key. */
    public static function hash( $text ) {
        return substr( md5( (string) $text ), 0, 16 );
    }
}
