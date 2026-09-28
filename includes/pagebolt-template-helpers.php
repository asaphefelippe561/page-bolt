<?php
/**
 * Shared helper functions used by the frontend presell templates.
 *
 * These were previously duplicated (guarded by function_exists) inside every
 * template-*.php file. They live here once so a fix only has to be made in a
 * single place.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'pagebolt_color_mix' ) ) {
    /**
     * Lighten (positive amount) or darken (negative amount) a hex color.
     *
     * @param string $hex    Hex color, with or without leading '#'. 3 or 6 digits.
     * @param int    $amount Percentage: > 0 mixes toward white, < 0 toward black.
     * @return string Resulting 6-digit hex color.
     */
    function pagebolt_color_mix( $hex, $amount ) {
        $hex = ltrim( $hex, '#' );
        if ( strlen( $hex ) === 3 ) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        $r = hexdec( substr( $hex, 0, 2 ) );
        $g = hexdec( substr( $hex, 2, 2 ) );
        $b = hexdec( substr( $hex, 4, 2 ) );
        if ( $amount > 0 ) {
            $r += ( 255 - $r ) * $amount / 100;
            $g += ( 255 - $g ) * $amount / 100;
            $b += ( 255 - $b ) * $amount / 100;
        } else {
            $f = ( 100 + $amount ) / 100;
            $r *= $f; $g *= $f; $b *= $f;
        }
        return sprintf( '#%02x%02x%02x', max(0,min(255,(int)$r)), max(0,min(255,(int)$g)), max(0,min(255,(int)$b)) );
    }
}

if ( ! function_exists( 'pagebolt_text_contrast' ) ) {
    /**
     * Pick a readable text color for a given background color.
     *
     * The defaults match the simple/cookie/age templates. The robust template
     * historically used a slightly different threshold and dark shade, so those
     * are exposed as parameters to keep its output identical.
     *
     * @param string $hex        Background hex color.
     * @param string $dark_text  Text color to use on light backgrounds.
     * @param string $light_text Text color to use on dark backgrounds.
     * @param float  $threshold  Relative luminance (0-1) cutoff.
     * @return string Chosen text color.
     */
    function pagebolt_text_contrast( $hex, $dark_text = '#1a1a1a', $light_text = '#ffffff', $threshold = 0.6 ) {
        $hex = ltrim( $hex, '#' );
        $r = hexdec( substr( $hex, 0, 2 ) );
        $g = hexdec( substr( $hex, 2, 2 ) );
        $b = hexdec( substr( $hex, 4, 2 ) );
        $lum = ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) / 255;
        return $lum > $threshold ? $dark_text : $light_text;
    }
}

if ( ! function_exists( 'pagebolt_deep_merge' ) ) {
    /**
     * Recursively merge template content overrides on top of defaults.
     *
     * Associative arrays are merged key by key; list arrays (numeric keys) and
     * scalar values replace the default.
     *
     * An empty string OVERRIDES the default. A key only reaches this function
     * when the wizard actually rendered a field for it, so an empty value means
     * "the operator (or the AI) left this blank" — and answering that with the
     * ProDentim placeholder is how demo copy ended up on published pages. Keys
     * the wizard never sends (UI labels like per_unit_label) are still absent
     * from $overrides and keep their default.
     *
     * @param array $defaults  Default content structure.
     * @param array $overrides Saved content overrides.
     * @return array Merged content.
     */
    function pagebolt_deep_merge( $defaults, $overrides ) {
        $merged = $defaults;
        foreach ( $overrides as $key => $value ) {
            // An EMPTY array is a deletion, not a merge. `array()` looks
            // identical to an empty associative array, so the recursive branch
            // used to swallow it and hand back the full default list — which is
            // how a page with no ingredients still published five of them.
            if ( is_array( $value ) && array() !== $value && isset( $defaults[ $key ] ) && is_array( $defaults[ $key ] ) && ! isset( $value[0] ) ) {
                $merged[ $key ] = pagebolt_deep_merge( $defaults[ $key ], $value );
            } elseif ( $value !== null ) {
                $merged[ $key ] = $value;
            }
        }
        return $merged;
    }
}

if ( ! function_exists( 'pagebolt_merge_content' ) ) {
    /**
     * The page's content, merged onto the right base.
     *
     * A hand-built page merges onto the sample defaults, so a half-filled draft
     * still looks like a page. An AI-imported one merges onto the SKELETON:
     * its copy has to come from the offer that was imported, and nothing else
     * may leak in — including keys the wizard has no field for, which is the
     * gap the skeleton closes.
     *
     * @param array  $meta     Presell meta.
     * @param string $template Template id.
     * @return array Content ready to render.
     */
    function pagebolt_merge_content( $meta, $template ) {
        $content = isset( $meta['content'] ) && is_array( $meta['content'] ) ? $meta['content'] : array();

        // An imported page speaks the language of the offer it came from, so
        // the scaffolding labels the skeleton keeps have to follow it.
        $language = isset( $meta['language'] ) ? $meta['language'] : '';

        $base = ( isset( $meta['content_source'] ) && 'ai' === $meta['content_source'] )
            ? PageBolt_CPT::get_template_skeleton( $template, $language )
            : PageBolt_CPT::get_template_defaults( $template );

        return pagebolt_deep_merge( $base, $content );
    }
}

if ( ! function_exists( 'pagebolt_heading' ) ) {
    /**
     * Prints a heading, or nothing at all when there is no text for it.
     *
     * An imported page replaces the sample copy with a blank skeleton, so any
     * heading printed unconditionally becomes an empty `<h2></h2>`: invisible
     * in the markup, but it still takes its margin, and the section above ends
     * up with a gap no one can explain. The rule in CLAUDE.md is that an empty
     * field leaves no orphan frame; this is how a heading obeys it.
     *
     * @param string $tag   h1..h6.
     * @param string $text  Heading text; blank means print nothing.
     * @param string $class Optional class attribute.
     */
    function pagebolt_heading( $tag, $text, $class = '' ) {
        $text = trim( (string) $text );

        if ( '' === $text ) {
            return;
        }

        $tag = preg_match( '/^h[1-6]$/', $tag ) ? $tag : 'h2';
        $attr = $class ? ' class="' . esc_attr( $class ) . '"' : '';

        echo '<' . $tag . $attr . '>' . esc_html( $text ) . '</' . $tag . '>';
    }
}

if ( ! function_exists( 'pagebolt_section_on' ) ) {
    /**
     * Whether a template section is enabled. Sections default to on when unset.
     *
     * @param array  $se  Map of section key => bool from sections_enabled.
     * @param string $key Section key to check.
     * @return bool
     */
    function pagebolt_section_on( $se, $key ) {
        return ! isset( $se[ $key ] ) || (bool) $se[ $key ];
    }
}

if ( ! function_exists( 'pagebolt_custom_script' ) ) {
    /**
     * Prints the page's custom script block.
     *
     * The templates are standalone documents (no wp_head/wp_footer), so this is
     * the single injection point for per-page pixels and third-party tags.
     *
     * Output is intentionally unescaped: the stored value is markup the user
     * asked for, and it can only be written by someone with unfiltered_html
     * (enforced in PageBolt_Ajax::save_presell). Escaping here would defeat the
     * whole feature.
     *
     * @param int    $post_id  Presell post ID.
     * @param string $position 'head' or 'body'.
     */
    function pagebolt_custom_script( $post_id, $position ) {
        $position = ( 'head' === $position ) ? 'head' : 'body';
        $script   = get_post_meta( $post_id, '_pagebolt_custom_script_' . $position, true );

        if ( ! is_string( $script ) || '' === trim( $script ) ) {
            return;
        }

        echo "\n<!-- PageBolt custom script ({$position}) -->\n";
        echo $script; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo "\n";
    }
}

if ( ! function_exists( 'pagebolt_theme_palette' ) ) {
    /**
     * Derives a full surface palette from the page's background/text colours.
     *
     * The templates hardcode a light palette (white cards, grey body copy).
     * Rather than rewriting their CSS rule by rule, each template feeds this
     * palette into the neutral CSS variables it already uses — so choosing a
     * black background repaints cards, borders and secondary text coherently,
     * and the layout is untouched.
     *
     * Every value falls back to the template's historical colour, so a presell
     * saved before this feature renders exactly as it did before.
     *
     * @param array  $meta         Presell meta.
     * @param string $default_text Text colour the template used to hardcode.
     * @return array{bg:string,text:string,surface:string,surface_alt:string,muted:string,border:string,is_dark:bool}
     */
    function pagebolt_theme_palette( $meta, $default_text = '#272727' ) {
        $bg = ! empty( $meta['color_background'] ) ? $meta['color_background'] : '#ffffff';
        $is_dark = pagebolt_is_dark( $bg );

        $text = ! empty( $meta['color_text'] )
            ? $meta['color_text']
            : ( $is_dark ? '#f1f5f9' : $default_text );

        return array(
            'bg'          => $bg,
            'text'        => $text,
            // Three levels, always in the same order: page < band < card.
            // On a dark theme elevation means lighter, so the alternating band
            // sits halfway to the card — any closer and a card printed inside a
            // banded section reads as a hole instead of a raised surface.
            'surface'     => $is_dark ? pagebolt_color_mix( $bg, 22 ) : '#ffffff',
            'surface_alt' => $is_dark ? pagebolt_color_mix( $bg, 11 ) : pagebolt_color_mix( $bg, -4 ),
            // Secondary text (testimonial location, supply days) must still
            // clear ~4.5:1 against the card surface, so a dark theme dims it
            // far less than a light one darkens it.
            'muted'       => pagebolt_color_mix( $text, $is_dark ? -16 : 32 ),
            // Must clear the card it outlines, not blend into it.
            'border'      => $is_dark ? pagebolt_color_mix( $bg, 36 ) : pagebolt_color_mix( $bg, -12 ),
            'is_dark'     => $is_dark,
        );
    }
}

if ( ! function_exists( 'pagebolt_color_blend' ) ) {
    /**
     * Mixes two hex colours. Unlike pagebolt_color_mix(), which always heads
     * toward white or black, this tints one colour with another — which is what
     * a soft accent surface needs: on a black page it must get darker, on a
     * white page lighter, and mixing with the page background does both for
     * free.
     *
     * @param string $a      Base colour.
     * @param string $b      Colour to mix in.
     * @param float  $weight How much of $b, 0..1.
     * @return string 6-digit hex.
     */
    function pagebolt_color_blend( $a, $b, $weight ) {
        $a = pagebolt_hex_rgb( $a );
        $b = pagebolt_hex_rgb( $b );

        if ( ! $a || ! $b ) {
            return '#000000';
        }

        $weight = max( 0, min( 1, (float) $weight ) );

        return sprintf(
            '#%02x%02x%02x',
            (int) round( $a[0] + ( $b[0] - $a[0] ) * $weight ),
            (int) round( $a[1] + ( $b[1] - $a[1] ) * $weight ),
            (int) round( $a[2] + ( $b[2] - $a[2] ) * $weight )
        );
    }
}

if ( ! function_exists( 'pagebolt_hex_rgb' ) ) {
    /** Hex (3 or 6 digits) to an [r, g, b] triple, or null when unparseable. */
    function pagebolt_hex_rgb( $hex ) {
        $hex = ltrim( (string) $hex, '#' );

        if ( strlen( $hex ) === 3 ) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        if ( ! preg_match( '/^[0-9a-fA-F]{6}$/', $hex ) ) {
            return null;
        }

        return array(
            hexdec( substr( $hex, 0, 2 ) ),
            hexdec( substr( $hex, 2, 2 ) ),
            hexdec( substr( $hex, 4, 2 ) ),
        );
    }
}

if ( ! function_exists( 'pagebolt_contrast_ratio' ) ) {
    /**
     * WCAG contrast ratio (1..21) between two colours.
     *
     * The older pagebolt_text_contrast() picks black or white by Rec. 601 luma,
     * which is fine for "which of these two", but says nothing about whether an
     * arbitrary brand colour is legible on an arbitrary background. That is the
     * question the accent set has to answer, so it needs the real formula.
     */
    function pagebolt_contrast_ratio( $a, $b ) {
        $la = pagebolt_relative_luminance( $a );
        $lb = pagebolt_relative_luminance( $b );

        $light = max( $la, $lb );
        $dark  = min( $la, $lb );

        return ( $light + 0.05 ) / ( $dark + 0.05 );
    }
}

if ( ! function_exists( 'pagebolt_relative_luminance' ) ) {
    /** WCAG relative luminance, 0 (black) to 1 (white). */
    function pagebolt_relative_luminance( $hex ) {
        $rgb = pagebolt_hex_rgb( $hex );

        if ( ! $rgb ) {
            return 0.0;
        }

        $channels = array();
        foreach ( $rgb as $value ) {
            $c = $value / 255;
            $channels[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
        }

        return ( 0.2126 * $channels[0] ) + ( 0.7152 * $channels[1] ) + ( 0.0722 * $channels[2] );
    }
}

if ( ! function_exists( 'pagebolt_readable_on' ) ) {
    /**
     * Nudges a colour until it is legible on a background, keeping its hue.
     *
     * A lime-yellow CTA is a fine button and an unreadable heading on white.
     * Rather than refusing the colour or falling back to grey, this walks it
     * toward the opposite end until it clears the ratio, so the heading still
     * reads as the same brand colour — just deep enough to be text.
     *
     * @param string $color Colour to adjust.
     * @param string $bg    Background it has to sit on.
     * @param float  $min   Minimum WCAG ratio (4.5 = body text, 3.0 = large).
     * @return string 6-digit hex.
     */
    function pagebolt_readable_on( $color, $bg, $min = 4.5 ) {
        $rgb = pagebolt_hex_rgb( $color );

        if ( ! $rgb ) {
            return pagebolt_is_dark( $bg ) ? '#ffffff' : '#000000';
        }

        $normalized = sprintf( '#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2] );

        if ( pagebolt_contrast_ratio( $normalized, $bg ) >= $min ) {
            return $normalized;
        }

        // Dark page: brighten the accent. Light page: deepen it.
        $target = pagebolt_is_dark( $bg ) ? '#ffffff' : '#000000';

        for ( $step = 1; $step <= 20; $step++ ) {
            $candidate = pagebolt_color_blend( $color, $target, $step * 0.05 );
            if ( pagebolt_contrast_ratio( $candidate, $bg ) >= $min ) {
                return $candidate;
            }
        }

        return $target;
    }
}

if ( ! function_exists( 'pagebolt_accent_set' ) ) {
    /**
     * The single brand colour, expanded into the roles a template needs.
     *
     * There used to be two brand colours in the wizard, "primary" and "button",
     * and no rule saying which owned what — so a page could be built out of two
     * unrelated hues. Now the button colour IS the accent, and every other role
     * is derived from it against the page background:
     *
     *   accent      surfaces and borders (buttons, icons, badges)
     *   on_accent   text that sits ON those surfaces
     *   ink         the accent used AS text on the page background
     *   ink_strong  the same, one step deeper, for headings
     *   soft        a barely-there accent tint for whole sections
     *
     * @param array  $meta    Presell meta.
     * @param array  $palette Output of pagebolt_theme_palette().
     * @param string $default Accent to use when none is saved.
     * @return array{accent:string,on_accent:string,ink:string,ink_strong:string,soft:string,light:string,dark:string}
     */
    function pagebolt_accent_set( $meta, $palette, $default = '#16a34a' ) {
        $accent = ! empty( $meta['color_button'] ) ? $meta['color_button'] : $default;
        $bg     = $palette['bg'];

        $on_accent = ! empty( $meta['color_button_text'] )
            ? $meta['color_button_text']
            : ( pagebolt_contrast_ratio( $accent, '#ffffff' ) >= pagebolt_contrast_ratio( $accent, '#111111' )
                ? '#ffffff'
                : '#111111' );

        // Accent text has to clear BOTH the page and the alternating band it may
        // land on, so it is corrected against whichever of the two it contrasts
        // with least. Correcting only against the page left a heading at 2.86:1
        // as soon as its section happened to be a banded one.
        $worst = pagebolt_contrast_ratio( $accent, $bg )
            <= pagebolt_contrast_ratio( $accent, $palette['surface_alt'] )
                ? $bg
                : $palette['surface_alt'];

        return array(
            'accent'     => $accent,
            'on_accent'  => $on_accent,
            // 3.0 is the large-text threshold; headings and link text on these
            // pages are all 1.1rem+ and bold.
            'ink'        => pagebolt_readable_on( $accent, $worst, 3.0 ),
            'ink_strong' => pagebolt_readable_on( $accent, $worst, 4.5 ),
            'soft'       => pagebolt_color_blend( $bg, $accent, 0.10 ),
            'light'      => pagebolt_color_blend( $accent, $bg, 0.25 ),
            'dark'       => pagebolt_color_blend( $accent, '#000000', 0.25 ),
        );
    }
}

if ( ! function_exists( 'pagebolt_band' ) ) {
    /**
     * Alternating section shading, so a one-colour page does not read as one
     * flat slab from top to bottom.
     *
     * Counting happens in PHP rather than with :nth-of-type because sections
     * are conditional: when the user turns one off it is never printed, and a
     * CSS-only rhythm would then shade the wrong ones. Sections that paint
     * their own background still advance the counter (pass true) so the
     * alternation stays even around them.
     *
     * @param bool $has_own_background Section paints itself; only keep rhythm.
     * @return string 'pagebolt-band' or ''.
     */
    function pagebolt_band( $has_own_background = false ) {
        static $index = 0;

        $index++;

        if ( $has_own_background ) {
            return '';
        }

        return ( 0 === $index % 2 ) ? 'pagebolt-band' : '';
    }
}

if ( ! function_exists( 'pagebolt_is_dark' ) ) {
    /**
     * Perceived lightness test, so "is this a dark theme?" matches what the eye
     * sees rather than the raw average of the channels.
     */
    function pagebolt_is_dark( $hex ) {
        $hex = ltrim( (string) $hex, '#' );
        if ( strlen( $hex ) === 3 ) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if ( strlen( $hex ) !== 6 ) {
            return false;
        }

        $r = hexdec( substr( $hex, 0, 2 ) );
        $g = hexdec( substr( $hex, 2, 2 ) );
        $b = hexdec( substr( $hex, 4, 2 ) );

        // Rec. 601 luma — cheap and good enough for a light/dark decision.
        return ( ( 0.299 * $r ) + ( 0.587 * $g ) + ( 0.114 * $b ) ) < 140;
    }
}

if ( ! function_exists( 'pagebolt_frameable_url' ) ) {
    /**
     * Returns the URL when the destination allows being embedded in an iframe,
     * or an empty string when it does not.
     *
     * The cookie template renders the offer page behind the consent modal so
     * the banner looks like it belongs to that site. A destination that sends
     * X-Frame-Options or a restrictive CSP frame-ancestors would instead show
     * the browser's "refused to connect" error to the visitor, which is worse
     * than the placeholder skeleton — so the headers are probed server side and
     * the answer cached.
     *
     * @param string $url Destination URL (usually the affiliate link).
     * @return string The URL if embeddable, '' otherwise.
     */
    function pagebolt_frameable_url( $url ) {
        $url = trim( (string) $url );

        if ( '' === $url || '#' === $url || ! preg_match( '#^https?://#i', $url ) ) {
            return '';
        }

        // Browsers block an insecure frame inside a secure page, and no header
        // probe would ever tell us that.
        if ( is_ssl() && 0 === stripos( $url, 'http://' ) ) {
            return '';
        }

        $cache_key = 'pagebolt_frameable_' . md5( $url );
        $cached    = get_transient( $cache_key );

        if ( false !== $cached ) {
            return ( '1' === $cached ) ? $url : '';
        }

        $args = array(
            'timeout'     => 6,
            'redirection' => 5,
            'user-agent'  => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0 Safari/537.36',
        );

        $response = wp_remote_head( $url, $args );

        // Some servers answer HEAD with 4xx/5xx while serving GET fine.
        if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) >= 400 ) {
            $response = wp_remote_get( $url, $args + array( 'limit_response_size' => 4096 ) );
        }

        if ( is_wp_error( $response ) ) {
            // Network hiccup: retry sooner than a real answer would be re-checked.
            set_transient( $cache_key, '0', HOUR_IN_SECONDS );
            return '';
        }

        $allowed = pagebolt_headers_allow_framing(
            wp_remote_retrieve_header( $response, 'x-frame-options' ),
            wp_remote_retrieve_header( $response, 'content-security-policy' )
        );

        set_transient( $cache_key, $allowed ? '1' : '0', 12 * HOUR_IN_SECONDS );

        return $allowed ? $url : '';
    }
}

if ( ! function_exists( 'pagebolt_headers_allow_framing' ) ) {
    /**
     * Reads X-Frame-Options and CSP frame-ancestors and says whether this site
     * may embed the response.
     *
     * @param string|array $xfo Raw X-Frame-Options header.
     * @param string|array $csp Raw Content-Security-Policy header.
     * @return bool
     */
    function pagebolt_headers_allow_framing( $xfo, $csp ) {
        $xfo = is_array( $xfo ) ? implode( ',', $xfo ) : (string) $xfo;
        $csp = is_array( $csp ) ? implode( ';', $csp ) : (string) $csp;

        $xfo = strtolower( trim( $xfo ) );
        if ( '' !== $xfo && ( false !== strpos( $xfo, 'deny' ) || false !== strpos( $xfo, 'sameorigin' ) ) ) {
            return false;
        }

        $csp = strtolower( $csp );
        if ( false !== strpos( $csp, 'frame-ancestors' ) ) {
            if ( ! preg_match( '/frame-ancestors([^;]*)/', $csp, $m ) ) {
                return false;
            }

            $sources = preg_split( '/\s+/', trim( $m[1] ), -1, PREG_SPLIT_NO_EMPTY );

            if ( empty( $sources ) || in_array( "'none'", $sources, true ) ) {
                return false;
            }

            $host  = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
            $match = false;

            foreach ( $sources as $source ) {
                if ( '*' === $source ) {
                    $match = true;
                    break;
                }

                $source_host = strtolower( (string) wp_parse_url(
                    ( false !== strpos( $source, '//' ) ) ? $source : 'https://' . $source,
                    PHP_URL_HOST
                ) );

                if ( '' === $source_host ) {
                    continue;
                }

                if ( $source_host === $host ) {
                    $match = true;
                    break;
                }

                // Wildcard subdomain: *.example.com
                if ( 0 === strpos( $source_host, '*.' ) ) {
                    $suffix = substr( $source_host, 1 ); // ".example.com"
                    if ( substr( $host, -strlen( $suffix ) ) === $suffix ) {
                        $match = true;
                        break;
                    }
                }
            }

            if ( ! $match ) {
                return false;
            }
        }

        return true;
    }
}

if ( ! function_exists( 'pagebolt_favicon_tag' ) ) {
    /**
     * Prints the presell's favicon links.
     *
     * The templates render standalone documents — no wp_head(), so nothing
     * declares an icon unless we do, and the browser falls back to whatever
     * icon the host site serves at /favicon.ico. That is the WordPress site's
     * icon, which is exactly the wrong one for a page pretending to belong to
     * the advertiser.
     *
     * Falls back to the brand logo: a slightly-wrong icon beats the host's.
     *
     * @param array $meta Presell meta.
     */
    function pagebolt_favicon_tag( $meta ) {
        $icon = '';

        if ( ! empty( $meta['favicon'] ) ) {
            $icon = $meta['favicon'];
        } elseif ( ! empty( $meta['brand_logo'] ) ) {
            $icon = $meta['brand_logo'];
        }

        if ( ! $icon ) {
            return;
        }

        $extension = strtolower( (string) pathinfo( (string) wp_parse_url( $icon, PHP_URL_PATH ), PATHINFO_EXTENSION ) );

        $types = array(
            'png'  => 'image/png',
            'gif'  => 'image/gif',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'avif' => 'image/avif',
            'svg'  => 'image/svg+xml',
            'ico'  => 'image/x-icon',
        );

        $type = isset( $types[ $extension ] ) ? ' type="' . esc_attr( $types[ $extension ] ) . '"' : '';

        printf(
            '<link rel="icon" href="%1$s"%2$s>' . "\n" . '<link rel="apple-touch-icon" href="%1$s">' . "\n",
            esc_url( $icon ),
            $type // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from an escaped whitelist above.
        );
    }
}
