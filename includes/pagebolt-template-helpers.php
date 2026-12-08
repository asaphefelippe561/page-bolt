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

if ( ! function_exists( 'pagebolt_cta_plan' ) ) {
    /**
     * Which CTA format each section gets.
     *
     * Every section carries a CTA, and the format varies down the page: an
     * underlined link inside a sentence, a line of accent text, a button. A
     * button under every block reads as an ad; the same link twice in a row
     * reads as a template. The rule is the one the operator set: no two
     * neighbouring sections share a format.
     *
     * Sections that already own a fixed CTA (the hero button, the pricing
     * cards) are passed with their format so their neighbours avoid it. Only
     * the sections that will actually render go in — a section switched off
     * is not a neighbour of anything, which is the same reason the band
     * rhythm is counted in PHP (see pagebolt_band()).
     *
     * @param array $slots Ordered section key => fixed format, or null to assign.
     * @return array<string, string> Section key => 'link' | 'accent' | 'button'.
     */
    function pagebolt_cta_plan( $slots ) {
        $rotation = array( 'link', 'accent', 'button' );
        $keys     = array_keys( $slots );
        $plan     = array();
        $pointer  = 0;
        $previous = null;

        foreach ( $keys as $i => $key ) {
            if ( ! empty( $slots[ $key ] ) ) {
                $plan[ $key ] = $slots[ $key ];
                $previous     = $slots[ $key ];
                continue;
            }

            // Only a fixed neighbour is known ahead of time; an open one is
            // assigned next and avoids this one on its own turn.
            $next = isset( $keys[ $i + 1 ] ) && ! empty( $slots[ $keys[ $i + 1 ] ] ) ? $slots[ $keys[ $i + 1 ] ] : null;

            $choice = $rotation[ $pointer ];
            for ( $step = 0; $step < 3; $step++ ) {
                $candidate = $rotation[ ( $pointer + $step ) % 3 ];
                if ( $candidate !== $previous && $candidate !== $next ) {
                    $choice = $candidate;
                    break;
                }
            }

            $plan[ $key ] = $choice;
            $pointer      = ( array_search( $choice, $rotation, true ) + 1 ) % 3;
            $previous     = $choice;
        }

        return $plan;
    }
}

if ( ! function_exists( 'pagebolt_cta' ) ) {
    /**
     * Prints one CTA in the given format, pointing at the affiliate link.
     *
     * The wording of the link and accent formats is UI furniture from the
     * i18n table, in the page's language — the AI writes the page, not the
     * small "visit the official site" lines between its sections. The two
     * accent phrasings alternate so a long page does not repeat itself.
     *
     * Tracking parameters are appended in the browser by
     * pagebolt_tracking_script(), which finds these by `data-pb-cta`.
     *
     * @param string $format 'link' | 'accent' | 'button'.
     * @param array  $args {
     *     @type string $link         Affiliate link.
     *     @type string $language     Page language.
     *     @type string $button_text  Label for the button format.
     *     @type string $button_class The template's own button class.
     * }
     */
    function pagebolt_cta( $format, $args ) {
        static $accent_turn = 0;

        $link     = isset( $args['link'] ) ? $args['link'] : '#';
        $language = isset( $args['language'] ) ? $args['language'] : '';

        if ( 'button' === $format ) {
            $text = isset( $args['button_text'] ) ? trim( (string) $args['button_text'] ) : '';
            $text = $text ?: pagebolt_ui_string( 'buy_now', $language );
            $class = isset( $args['button_class'] ) ? $args['button_class'] : 'pb-cta-btn';

            printf(
                '<p class="pb-cta pb-cta--button"><a href="%1$s" class="%2$s" data-pb-cta>%3$s</a></p>',
                esc_url( $link ),
                esc_attr( $class ),
                esc_html( $text )
            );
            return;
        }

        if ( 'accent' === $format ) {
            $key = ( 0 === $accent_turn % 2 ) ? 'cta_accent' : 'cta_accent_alt';
            $accent_turn++;

            printf(
                '<p class="pb-cta pb-cta--accent"><a href="%1$s" data-pb-cta>%2$s</a></p>',
                esc_url( $link ),
                esc_html( pagebolt_ui_string( $key, $language ) )
            );
            return;
        }

        // 'link': the anchor sits inside a sentence, which is the whole point
        // of this format. The sentence carries a %s where the link goes, so
        // each language puts it where its own word order wants it.
        $sentence = pagebolt_ui_string( 'cta_inline', $language );
        $parts    = explode( '%s', $sentence, 2 );

        printf(
            '<p class="pb-cta pb-cta--link">%1$s<a href="%2$s" data-pb-cta>%3$s</a>%4$s</p>',
            esc_html( $parts[0] ),
            esc_url( $link ),
            esc_html( pagebolt_ui_string( 'cta_inline_link', $language ) ),
            esc_html( isset( $parts[1] ) ? $parts[1] : '' )
        );
    }
}

if ( ! function_exists( 'pagebolt_cta_styles' ) ) {
    /**
     * CSS for the link and accent formats, printed inside a template's <style>.
     *
     * Colour comes from the template's own palette variables: `ink_strong`
     * (or `ink`), never the raw button colour, because these are TEXT — a lime
     * CTA colour is unreadable as a link on white (see pagebolt_accent_set()).
     * The button format reuses the template's own button class.
     */
    function pagebolt_cta_styles() {
        ?>
.pb-cta { margin: 18px 0 0; line-height: 1.6; }
.pb-cta--link { color: inherit; }
.pb-cta--link a {
    color: var(--color-accent-ink-strong, var(--color-accent-ink));
    font-weight: 700;
    text-decoration: underline;
    text-decoration-thickness: 2px;
    text-underline-offset: 3px;
}
.pb-cta--accent a {
    color: var(--color-accent-ink-strong, var(--color-accent-ink));
    font-weight: 700;
    text-decoration: none;
}
.pb-cta--accent a::after { content: " \2192"; }
[dir="rtl"] .pb-cta--accent a::after { content: " \2190"; }
.pb-cta--accent a:hover,
.pb-cta--link a:hover { text-decoration-thickness: 3px; }
.pb-cta--accent a:hover { text-decoration: underline; }
.pb-cta--button { text-align: center; }
        <?php
    }
}

if ( ! function_exists( 'pagebolt_tracking_script' ) ) {
    /**
     * Carries the visitor's tracking parameters onto every CTA.
     *
     * Paid traffic lands on the presell with utm_* and a click id (gclid,
     * fbclid, ttclid...). Without passing them on, the click that reaches the
     * offer arrives with none of them and the campaign loses its attribution
     * at the one hop it cannot afford to. The page setting `utm_passthrough`
     * existed and was saved for every presell, but no template ever read it.
     *
     * Runs in the browser because the parameters belong to the visit, not to
     * the page: a server-side rewrite would be cached with the first visitor's
     * ids. Only the preserved list travels, and a parameter the affiliate link
     * already sets is never overwritten — the operator's own value wins.
     *
     * @param array $meta Presell meta.
     */
    function pagebolt_tracking_script( $meta ) {
        if ( isset( $meta['utm_passthrough'] ) && 'off' === $meta['utm_passthrough'] ) {
            return;
        }

        $link = isset( $meta['affiliate_link'] ) ? (string) $meta['affiliate_link'] : '';

        $config = array(
            'link'   => $link,
            'params' => PageBolt_UTM::get_preserved_params(),
        );
        ?>
<script>
(function(cfg) {
    var search = new URLSearchParams(window.location.search);
    var carry = [];
    cfg.params.forEach(function(name) {
        if (search.has(name)) carry.push([name, search.get(name)]);
    });
    if (!carry.length) return;

    var base = '';
    try { var u = new URL(cfg.link, window.location.href); base = u.origin + u.pathname; } catch (e) {}

    document.querySelectorAll('a[href]').forEach(function(a) {
        var url;
        try { url = new URL(a.getAttribute('href'), window.location.href); } catch (e) { return; }
        var isCta = a.hasAttribute('data-pb-cta') || (base && url.origin + url.pathname === base);
        if (!isCta || url.origin === window.location.origin && url.pathname === window.location.pathname) return;
        carry.forEach(function(pair) {
            if (!url.searchParams.has(pair[0])) url.searchParams.set(pair[0], pair[1]);
        });
        a.setAttribute('href', url.toString());
    });
})(<?php echo wp_json_encode( $config ); ?>);
</script>
        <?php
    }
}

if ( ! function_exists( 'pagebolt_guarantee_seal' ) ) {
    /**
     * Inline SVG guarantee seal — no image file, no external request.
     *
     * With a window in days the seal prints that number, read off the source
     * page by the brief (never written by the copy call). Without one it says
     * "satisfaction guaranteed" around a check mark: a seal with an invented
     * "30 days" on it would be a promise the advertiser never made.
     *
     * Colours come from CSS classes the template styles with its palette, so
     * the seal follows the page in light and dark themes.
     *
     * @param int    $days     Guarantee window; 0 for none stated.
     * @param string $language Page language.
     */
    function pagebolt_guarantee_seal( $days, $language ) {
        static $instance = 0;
        $instance++;

        $days    = max( 0, (int) $days );
        $ring    = $days ? pagebolt_ui_string( 'guarantee_heading', $language ) : pagebolt_ui_string( 'guarantee_seal_generic', $language );
        $ring    = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $ring, 'UTF-8' ) : strtoupper( $ring );
        $path_id = 'pb-seal-arc-' . $instance;

        // The ring text runs on a 240° arc (~300px). Long phrasings — "Garanzia
        // soddisfatti o rimborsati" — shrink to fit instead of overrunning it.
        $length    = function_exists( 'mb_strlen' ) ? mb_strlen( $ring, 'UTF-8' ) : strlen( $ring );
        $ring_size = (int) max( 9, min( 13, floor( ( 300 / max( 1, $length ) - 1.5 ) / 0.68 ) ) );
        $label   = $days
            ? sprintf( '%d %s — %s', $days, pagebolt_ui_string( 'guarantee_seal_days', $language ), pagebolt_ui_string( 'guarantee_heading', $language ) )
            : pagebolt_ui_string( 'guarantee_seal_generic', $language );
        ?>
<svg class="pb-seal" viewBox="0 0 200 200" role="img" aria-label="<?php echo esc_attr( $label ); ?>" xmlns="http://www.w3.org/2000/svg">
    <defs><path id="<?php echo esc_attr( $path_id ); ?>" d="M 35.9,137 A 74,74 0 1,1 164.1,137"/></defs>
    <circle class="pb-seal-outer" cx="100" cy="100" r="98"/>
    <circle class="pb-seal-ring" cx="100" cy="100" r="90" fill="none" stroke-width="2" stroke-dasharray="3 4"/>
    <circle class="pb-seal-inner" cx="100" cy="100" r="62"/>
    <text class="pb-seal-ring-text" font-size="<?php echo (int) $ring_size; ?>" font-weight="700" letter-spacing="1.5"><textPath href="#<?php echo esc_attr( $path_id ); ?>" startOffset="50%" text-anchor="middle"><?php echo esc_html( $ring ); ?></textPath></text>
    <?php if ( $days ) : ?>
    <text class="pb-seal-number" x="100" y="110" text-anchor="middle" font-size="<?php echo $days > 99 ? 40 : 54; ?>" font-weight="700"><?php echo (int) $days; ?></text>
    <text class="pb-seal-unit" x="100" y="136" text-anchor="middle" font-size="15" font-weight="700" letter-spacing="2"><?php echo esc_html( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( pagebolt_ui_string( 'guarantee_seal_days', $language ), 'UTF-8' ) : pagebolt_ui_string( 'guarantee_seal_days', $language ) ); ?></text>
    <?php else : ?>
    <path class="pb-seal-check" d="M72 102 L92 122 L130 82" fill="none" stroke-width="12" stroke-linecap="round" stroke-linejoin="round"/>
    <?php endif; ?>
    <text class="pb-seal-stars" x="100" y="184" text-anchor="middle" font-size="14" letter-spacing="3">&#9733;&#9733;&#9733;</text>
</svg>
        <?php
    }
}

// ── v2 templates ────────────────────────────────────────────────────────────
//
// The six v2 templates (see PageBolt_Templates_V2) render content[section][key]
// straight from a field spec, so they share one small vocabulary: text with a
// handful of inline tags, `lines` fields split per line, repeatables filtered
// of blank rows, images that fall back to the page's main image, links that
// fall back to the affiliate link.

if ( ! function_exists( 'pagebolt_v2_ctx' ) ) {
    /**
     * Per-render context: language, the page's dates, main image and link.
     *
     * Set once at the top of a v2 template; read by every helper below. A
     * static instead of globals because a test run renders many pages in one
     * process.
     */
    function pagebolt_v2_ctx( $set = null ) {
        static $ctx = array();

        if ( is_array( $set ) ) {
            $ctx = $set;
        }

        return $ctx;
    }
}

if ( ! function_exists( 'pagebolt_v2_setup' ) ) {
    /**
     * Reads the presell, merges its content and primes the context.
     *
     * @return array{meta:array,content:array,se:array,language:string}
     */
    function pagebolt_v2_setup( $template ) {
        $post_id  = get_the_ID();
        $meta     = PageBolt_CPT::get_presell_meta( $post_id );
        $language = ! empty( $meta['language'] ) ? $meta['language'] : 'en';

        // The colours a v2 page was designed in stand in for any the operator
        // never saved, so a draft renders as the template does in the catalogue.
        foreach ( PageBolt_Templates_V2::colors( $template ) as $role => $hex ) {
            if ( empty( $meta[ 'color_' . $role ] ) ) {
                $meta[ 'color_' . $role ] = $hex;
            }
        }

        $modified = function_exists( 'get_post_modified_time' ) ? (int) get_post_modified_time( 'U', true, $post_id ) : 0;

        pagebolt_v2_ctx( array(
            'language'  => $language,
            'timestamp' => $modified ? $modified : time(),
            'main'      => ! empty( $meta['main_image'] ) ? $meta['main_image'] : '',
            'link'      => ! empty( $meta['affiliate_link'] ) ? $meta['affiliate_link'] : '#',
            'cta'       => ! empty( $meta['cta_text'] ) ? $meta['cta_text'] : pagebolt_ui_string( 'buy_now', $language ),
        ) );

        $content = pagebolt_merge_content( $meta, $template );
        $se      = isset( $content['sections_enabled'] ) && is_array( $content['sections_enabled'] ) ? $content['sections_enabled'] : array();

        return array( 'meta' => $meta, 'content' => $content, 'se' => $se, 'language' => $language );
    }
}

if ( ! function_exists( 'pagebolt_v2_date' ) ) {
    /** A long-form date in the page's language ("March 14, 2026"). */
    function pagebolt_v2_date( $timestamp, $language ) {
        if ( class_exists( 'IntlDateFormatter' ) ) {
            $locale    = str_replace( '-', '_', $language ? $language : 'en' );
            $formatter = new IntlDateFormatter( $locale, IntlDateFormatter::LONG, IntlDateFormatter::NONE, 'UTC' );
            $out       = $formatter->format( (int) $timestamp );
            if ( is_string( $out ) && '' !== $out ) {
                return $out;
            }
        }

        return gmdate( 'F j, Y', (int) $timestamp );
    }
}

if ( ! function_exists( 'pagebolt_v2_tokens' ) ) {
    /**
     * Replaces {year} and {date} — the two things that go stale on a page left
     * running for months. {ano} and {data} are the same tokens in Portuguese,
     * for the operator who types them in the wizard.
     */
    function pagebolt_v2_tokens( $text ) {
        $text = (string) $text;

        if ( false === strpos( $text, '{' ) ) {
            return $text;
        }

        $ctx  = pagebolt_v2_ctx();
        $ts   = isset( $ctx['timestamp'] ) ? $ctx['timestamp'] : time();
        $date = pagebolt_v2_date( $ts, isset( $ctx['language'] ) ? $ctx['language'] : 'en' );
        $year = gmdate( 'Y' );

        return str_replace( array( '{year}', '{ano}', '{date}', '{data}' ), array( $year, $year, $date, $date ), $text );
    }
}

if ( ! function_exists( 'pagebolt_v2_html' ) ) {
    /**
     * Copy as HTML: tokens replaced, and only inline emphasis survives.
     *
     * The sample copy bolds phrases mid-paragraph and the price lines strike
     * the old price, so a handful of tags are allowed — none with attributes,
     * so nothing a field holds can carry a script or a link of its own.
     */
    function pagebolt_v2_html( $text ) {
        $allowed = array( 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'u' => array(), 's' => array(), 'small' => array(), 'br' => array() );

        return wp_kses( pagebolt_v2_tokens( $text ), $allowed );
    }
}

if ( ! function_exists( 'pagebolt_v2_plain' ) ) {
    /** Copy for an attribute or a place markup cannot go: tags stripped, escaped. */
    function pagebolt_v2_plain( $text ) {
        return esc_attr( trim( wp_strip_all_tags( pagebolt_v2_tokens( $text ) ) ) );
    }
}

if ( ! function_exists( 'pagebolt_v2_has' ) ) {
    /** Whether a text field has anything to print. */
    function pagebolt_v2_has( $text ) {
        return is_scalar( $text ) && '' !== trim( (string) $text );
    }
}

if ( ! function_exists( 'pagebolt_v2_lines' ) ) {
    /** A `lines` field (string or array) as a list of non-blank strings. */
    function pagebolt_v2_lines( $value ) {
        if ( is_string( $value ) ) {
            $value = preg_split( '/\r\n|\r|\n/', $value );
        }
        if ( ! is_array( $value ) ) {
            return array();
        }

        $out = array();
        foreach ( $value as $line ) {
            if ( is_scalar( $line ) && '' !== trim( (string) $line ) ) {
                $out[] = trim( (string) $line );
            }
        }
        return $out;
    }
}

if ( ! function_exists( 'pagebolt_v2_items' ) ) {
    /**
     * A repeatable as a list of rows, dropping rows with nothing in them.
     *
     * The wizard's "+ add" leaves an empty row behind if the operator never
     * fills it; printing it would be a card with no text.
     */
    function pagebolt_v2_items( $value ) {
        if ( ! is_array( $value ) ) {
            return array();
        }

        $out = array();
        foreach ( $value as $row ) {
            if ( ! is_array( $row ) ) {
                continue;
            }
            $filled = false;
            foreach ( $row as $key => $cell ) {
                // A select always has a value; it does not make a row real.
                if ( in_array( $key, array( 'highlight', 'best', 'country' ), true ) ) {
                    continue;
                }
                if ( pagebolt_v2_has( $cell ) ) {
                    $filled = true;
                    break;
                }
            }
            if ( $filled ) {
                $out[] = $row;
            }
        }
        return $out;
    }
}

if ( ! function_exists( 'pagebolt_v2_get' ) ) {
    /** content[section][key], or '' when missing. */
    function pagebolt_v2_get( $content, $section, $key ) {
        return isset( $content[ $section ][ $key ] ) ? $content[ $section ][ $key ] : '';
    }
}

if ( ! function_exists( 'pagebolt_v2_image' ) ) {
    /**
     * An image field, falling back to the page's main image and then to the
     * neutral product placeholder — so a v2 page never prints an empty frame.
     */
    function pagebolt_v2_image( $value ) {
        if ( pagebolt_v2_has( $value ) ) {
            return (string) $value;
        }

        $ctx = pagebolt_v2_ctx();
        if ( ! empty( $ctx['main'] ) ) {
            return $ctx['main'];
        }

        return PAGEBOLT_PLUGIN_URL . 'assets/images/placeholder-product.svg';
    }
}

if ( ! function_exists( 'pagebolt_v2_link' ) ) {
    /** A link field, falling back to the affiliate link. */
    function pagebolt_v2_link( $value = '' ) {
        if ( pagebolt_v2_has( $value ) ) {
            return (string) $value;
        }

        $ctx = pagebolt_v2_ctx();
        return isset( $ctx['link'] ) ? $ctx['link'] : '#';
    }
}

if ( ! function_exists( 'pagebolt_v2_a' ) ) {
    /**
     * A link to the offer, or nothing when it has no text.
     *
     * Every offer link carries data-pb-cta so pagebolt_tracking_script()
     * forwards the visit's utm_* to it. $fallback = true makes a structural
     * button (hero, buy, sticky) use the Step 4 CTA text instead of vanishing.
     *
     * @param string $text     Link text.
     * @param string $class    Class attribute.
     * @param string $url      Own URL; empty = affiliate link.
     * @param bool   $fallback Use the page CTA text when $text is blank.
     * @param string $rel      rel attribute.
     */
    function pagebolt_v2_a( $text, $class = '', $url = '', $fallback = false, $rel = 'nofollow sponsored' ) {
        if ( ! pagebolt_v2_has( $text ) ) {
            if ( ! $fallback ) {
                return '';
            }
            $ctx  = pagebolt_v2_ctx();
            $text = isset( $ctx['cta'] ) ? $ctx['cta'] : '';
            if ( ! pagebolt_v2_has( $text ) ) {
                return '';
            }
        }

        return sprintf(
            '<a%s href="%s" rel="%s" data-pb-cta>%s</a>',
            $class ? ' class="' . esc_attr( $class ) . '"' : '',
            esc_url( pagebolt_v2_link( $url ) ),
            esc_attr( $rel ),
            pagebolt_v2_html( $text )
        );
    }
}

if ( ! function_exists( 'pagebolt_v2_links' ) ) {
    /**
     * label/url rows as offer links, joined by $glue.
     *
     * A row named after a policy or contact page ("Privacy Policy", "Terms Of
     * Use", "Contact") with no URL of its own points at the advertiser data
     * from the Conformidade screen when there is one, instead of the offer:
     * a "Privacy Policy" link that opens the sales page is exactly what the
     * Google Ads "misleading elements" rule describes. With no advertiser data
     * the row keeps falling back to the offer, as before.
     */
    function pagebolt_v2_links( $rows, $glue = ' · ', $rel = 'nofollow' ) {
        $out = array();
        foreach ( pagebolt_v2_items( $rows ) as $row ) {
            $label = isset( $row['label'] ) ? $row['label'] : '';
            $own   = isset( $row['url'] ) ? $row['url'] : '';
            $page  = pagebolt_v2_has( $own ) ? '' : pagebolt_advertiser_url_for( $label );
            if ( '' !== $page && pagebolt_v2_has( $label ) ) {
                $out[] = sprintf( '<a href="%s" rel="nofollow">%s</a>', esc_url( $page ), pagebolt_v2_html( $label ) );
                continue;
            }
            $link = pagebolt_v2_a( $label, '', $own, false, $rel );
            if ( '' !== $link ) {
                $out[] = $link;
            }
        }
        return implode( $glue, $out );
    }
}

if ( ! function_exists( 'pagebolt_v2_initials' ) ) {
    /** "Rachel M., Austin, TX" → "RM"; the avatar circles print these. */
    function pagebolt_v2_initials( $name, $max = 2 ) {
        $name  = trim( preg_replace( '/[,—–-].*$/u', '', wp_strip_all_tags( (string) $name ) ) );
        $parts = preg_split( '/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY );
        $out   = '';

        foreach ( $parts as $part ) {
            $out .= function_exists( 'mb_substr' ) ? mb_substr( $part, 0, 1, 'UTF-8' ) : substr( $part, 0, 1 );
            if ( ( function_exists( 'mb_strlen' ) ? mb_strlen( $out, 'UTF-8' ) : strlen( $out ) ) >= $max ) {
                break;
            }
        }

        return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $out, 'UTF-8' ) : strtoupper( $out );
    }
}

if ( ! function_exists( 'pagebolt_v2_number' ) ) {
    /** "9.4", "4,7" or "60" as a float; 0 when it is not a number. */
    function pagebolt_v2_number( $value ) {
        $value = str_replace( ',', '.', trim( (string) $value ) );
        return is_numeric( $value ) ? (float) $value : 0.0;
    }
}

if ( ! function_exists( 'pagebolt_v2_stars' ) ) {
    /** A 0–5 score as five stars ("★★★★☆"). */
    function pagebolt_v2_stars( $score ) {
        $full = (int) max( 0, min( 5, round( pagebolt_v2_number( $score ) ) ) );
        return str_repeat( '★', $full ) . str_repeat( '☆', 5 - $full );
    }
}

if ( ! function_exists( 'pagebolt_v2_style' ) ) {
    /**
     * The template's stylesheet, inline (presell traffic is one visit per
     * person, so a separate request would never be cached), followed by the
     * colour bridge that ties its tokens to the wizard's four colours.
     *
     * @param string $template Template id; its CSS lives in public/templates/v2/<id>/.
     * @param array  $vars     Custom property => value, printed after the sheet.
     * @param string $extra    Rules after the bridge: selectors where the sheet
     *                         uses one token both as text and as a surface, and
     *                         the two roles have to split.
     */
    function pagebolt_v2_style( $template, $vars, $extra = '' ) {
        $dir = PAGEBOLT_PLUGIN_DIR . 'public/templates/v2/' . $template . '/';
        $css = '';
        foreach ( array( 'variables.css', 'style.css' ) as $file ) {
            if ( is_readable( $dir . $file ) ) {
                $css .= file_get_contents( $dir . $file ) . "\n"; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
            }
        }

        $bridge = ":root{\n";
        foreach ( $vars as $name => $value ) {
            $bridge .= '  --' . $name . ': ' . $value . ";\n";
        }
        $bridge .= "}\n" . $extra . "\n";

        echo "<style>\n" . $css . $bridge . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- our own stylesheet and computed colours.
    }
}

if ( ! function_exists( 'pagebolt_v2_script' ) ) {
    /** The template's behaviour script, inline. */
    function pagebolt_v2_script( $template ) {
        $file = PAGEBOLT_PLUGIN_DIR . 'public/templates/v2/' . $template . '/main.js';
        if ( is_readable( $file ) ) {
            echo "<script>\n" . file_get_contents( $file ) . "\n</script>\n"; // phpcs:ignore -- our own script.
        }
    }
}

if ( ! function_exists( 'pagebolt_v2_rgb' ) ) {
    /** "r g b" for a hex, for `rgb(var / alpha)`-style glows. */
    function pagebolt_v2_rgb( $hex ) {
        $rgb = pagebolt_hex_rgb( $hex );
        return $rgb ? implode( ' ', $rgb ) : '0 0 0';
    }
}

if ( ! function_exists( 'pagebolt_v2_roles' ) ) {
    /**
     * The four wizard colours, expanded into the roles the v2 sheets use.
     *
     * The pages were drawn with two brand colours — a near-black brown for
     * bands and headings and a gold for buttons — and the wizard has one. The
     * dark one is derived from it (the button colour pushed toward black), so
     * the default gold reproduces the original page and any other colour
     * repaints all of it coherently.
     *
     * `heading` is that dark colour corrected to read on the card surface: on a
     * light page it IS the dark brand colour, on a dark page it is brightened —
     * a brown heading on a brown page would vanish.
     */
    function pagebolt_v2_roles( $meta ) {
        $palette = pagebolt_theme_palette( $meta, '#272727' );
        $accent  = pagebolt_accent_set( $meta, $palette, '#ba801f' );
        $a       = $accent['accent'];
        $bg      = $palette['bg'];

        $dark  = pagebolt_color_blend( $a, '#000000', 0.82 );
        $dark2 = pagebolt_color_blend( $a, '#000000', 0.62 );

        return array_merge( $palette, $accent, array(
            'dark'          => $dark,
            'dark2'         => $dark2,
            'dark3'         => pagebolt_color_blend( $a, '#000000', 0.42 ),
            'heading'       => pagebolt_readable_on( $dark, $palette['surface'], 4.5 ),
            'heading2'      => pagebolt_readable_on( $dark2, $palette['surface'], 4.5 ),
            'accent_hi'     => pagebolt_color_blend( $a, '#ffffff', 0.22 ),
            'accent_lite'   => pagebolt_color_blend( $a, '#ffffff', 0.5 ),
            'accent_rgb'    => pagebolt_v2_rgb( $a ),
            'on_dark'       => '#ffffff',
            'on_dark_soft'  => pagebolt_color_blend( '#ffffff', $dark, 0.18 ),
            'on_dark_muted' => pagebolt_color_blend( '#ffffff', $dark, 0.32 ),
            'tint'          => pagebolt_color_blend( $bg, $a, 0.05 ),
            'tint2'         => pagebolt_color_blend( $bg, $a, 0.16 ),
            'strike'        => pagebolt_color_blend( $palette['muted'], $bg, 0.35 ),
            'faint'         => pagebolt_color_blend( $palette['muted'], $bg, 0.25 ),
        ) );
    }
}

if ( ! function_exists( 'pagebolt_v2_head' ) ) {
    /** The shared <head> lines: charset, viewport, title, favicon, custom head script. */
    function pagebolt_v2_head( $meta, $title ) {
        ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?php echo pagebolt_v2_plain( $title ); ?></title>
<meta name="robots" content="noindex, nofollow">
<?php pagebolt_favicon_tag( $meta ); ?>
<script>document.documentElement.classList.add("js");</script>
        <?php
        pagebolt_custom_script( get_the_ID(), 'head' );
    }
}

if ( ! function_exists( 'pagebolt_v2_foot' ) ) {
    /** Behaviour script, utm passthrough and the custom body script. */
    function pagebolt_v2_foot( $template, $meta ) {
        pagebolt_v2_script( $template );
        pagebolt_advertiser_block( $meta );
        pagebolt_tracking_script( $meta );
        pagebolt_custom_script( get_the_ID(), 'body' );
    }
}

if ( ! function_exists( 'pagebolt_advertiser' ) ) {
    /**
     * Who publishes the presells: the "Dados do anunciante" of the Conformidade
     * screen (option pagebolt_advertiser). Google Ads asks a destination to
     * say who is behind it — contact, address where relevant, a privacy
     * policy for pages carrying Google tags — and the templates had no field
     * for any of it, so every page failed those checks.
     */
    function pagebolt_advertiser() {
        $data = function_exists( 'get_option' ) ? get_option( 'pagebolt_advertiser', array() ) : array();
        $data = is_array( $data ) ? $data : array();
        $out  = array();
        foreach ( array( 'name', 'document', 'address', 'email', 'phone', 'privacy_url', 'terms_url', 'disclosure' ) as $key ) {
            $out[ $key ] = isset( $data[ $key ] ) ? trim( (string) $data[ $key ] ) : '';
        }

        // Auto-fill with built-in legal pages when no custom URL is set.
        if ( '' === $out['privacy_url'] && class_exists( 'PageBolt_Legal' ) ) {
            $out['privacy_url'] = PageBolt_Legal::privacy_url();
        }
        if ( '' === $out['terms_url'] && class_exists( 'PageBolt_Legal' ) ) {
            $out['terms_url'] = PageBolt_Legal::terms_url();
        }

        // Append ?ref= so the legal page can link back to this presell.
        if ( function_exists( 'is_singular' ) && is_singular( 'pagebolt_presell' ) ) {
            $ref = get_permalink();
            if ( $ref ) {
                foreach ( array( 'privacy_url', 'terms_url' ) as $k ) {
                    if ( '' !== $out[ $k ] ) {
                        $out[ $k ] = add_query_arg( 'ref', rawurlencode( $ref ), $out[ $k ] );
                    }
                }
            }
        }

        return $out;
    }
}

if ( ! function_exists( 'pagebolt_advertiser_url_for' ) ) {
    /** The advertiser page a footer link label refers to, or ''. */
    function pagebolt_advertiser_url_for( $label ) {
        $a     = pagebolt_advertiser();
        $label = function_exists( 'mb_strtolower' ) ? mb_strtolower( wp_strip_all_tags( (string) $label ), 'UTF-8' ) : strtolower( (string) $label );
        if ( preg_match( '~privac|privat|datenschutz|confidencial|confidential|lgpd|gdpr|cookie~u', $label ) ) {
            return $a['privacy_url'];
        }
        if ( preg_match( '~term|condi|nutzungs|vilkår|villkor~u', $label ) ) {
            return $a['terms_url'];
        }
        if ( preg_match( '~contat|contact|kontakt|contacto|contatti~u', $label ) && '' !== $a['email'] ) {
            return 'mailto:' . $a['email'];
        }
        return '';
    }
}

if ( ! function_exists( 'pagebolt_advertiser_block' ) ) {
    /**
     * The advertiser footer, printed at the end of every template (before the
     * tracking script). Nothing is printed while every field is empty, so a
     * site that never filled the data renders exactly as before.
     *
     * Colours inherit from the page — no hex here, per the template rules.
     */
    function pagebolt_advertiser_block( $meta ) {
        $a = pagebolt_advertiser();
        $language = isset( $meta['language'] ) ? $meta['language'] : '';
        $lines    = array();

        if ( '' !== $a['disclosure'] ) {
            $lines[] = esc_html( $a['disclosure'] );
        } else {
            $lines[] = esc_html( pagebolt_ui_string( 'affiliate_disclosure_note', $language ) );
        }
        $who = array_filter( array( $a['name'], $a['document'] ) );
        if ( $who ) {
            $lines[] = esc_html( implode( ' · ', $who ) );
        }
        if ( '' !== $a['address'] ) {
            $lines[] = esc_html( $a['address'] );
        }
        $contact = array();
        if ( '' !== $a['email'] ) {
            $contact[] = '<a href="mailto:' . esc_attr( $a['email'] ) . '">' . esc_html( $a['email'] ) . '</a>';
        }
        if ( '' !== $a['phone'] ) {
            $contact[] = '<a href="tel:' . esc_attr( preg_replace( '~[^\d+]~', '', $a['phone'] ) ) . '">' . esc_html( $a['phone'] ) . '</a>';
        }
        if ( $contact ) {
            $lines[] = esc_html( pagebolt_ui_string( 'contact', $language ) ) . ': ' . implode( ' · ', $contact );
        }
        $policies = array();
        if ( '' !== $a['privacy_url'] ) {
            $policies[] = '<a href="' . esc_url( $a['privacy_url'] ) . '" rel="nofollow">' . esc_html( pagebolt_ui_string( 'privacy_policy', $language ) ) . '</a>';
        }
        if ( '' !== $a['terms_url'] ) {
            $policies[] = '<a href="' . esc_url( $a['terms_url'] ) . '" rel="nofollow">' . esc_html( pagebolt_ui_string( 'terms_of_use', $language ) ) . '</a>';
        }
        if ( $policies ) {
            $lines[] = implode( ' · ', $policies );
        }

        echo '<footer class="pb-advertiser" style="padding:20px 16px 28px;text-align:center;font-size:12px;line-height:1.7;opacity:.8">';
        foreach ( $lines as $line ) {
            echo '<p style="margin:0 0 4px">' . $line . '</p>';
        }
        echo '</footer>' . "\n";
    }
}

if ( ! function_exists( 'pagebolt_footer_legal_links' ) ) {
    /**
     * Output privacy/terms links for use in template footers.
     *
     * @param string $language Language code for the labels.
     */
    function pagebolt_footer_legal_links( $language = '' ) {
        $a     = pagebolt_advertiser();
        $links = array();
        if ( '' !== $a['privacy_url'] ) {
            $links[] = '<a href="' . esc_url( $a['privacy_url'] ) . '" rel="nofollow" style="color:inherit;text-decoration:underline">'
                     . esc_html( pagebolt_ui_string( 'privacy_policy', $language ) ) . '</a>';
        }
        if ( '' !== $a['terms_url'] ) {
            $links[] = '<a href="' . esc_url( $a['terms_url'] ) . '" rel="nofollow" style="color:inherit;text-decoration:underline">'
                     . esc_html( pagebolt_ui_string( 'terms_of_use', $language ) ) . '</a>';
        }
        if ( $links ) {
            echo implode( ' &middot; ', $links );
        }
    }
}
