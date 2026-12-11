<?php
/**
 * AI-09 — Source page fetch.
 *
 * Runs from the customer's own hosting on purpose: offer pages routinely cloak
 * datacenter IPs, and the shared host's address looks far more like a real
 * visitor than our Edge Function does. When this fails the backend retries
 * from its side — see ai-generate.
 *
 * The HTML is pre-cleaned here only to cut transfer size (script/style blocks
 * are most of a page's bytes). All structural parsing happens in the backend
 * extractor, so there is exactly one place that decides what a page "says".
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_AI_Fetch {

    const TIMEOUT   = 25;
    const MAX_BYTES = 2097152; // 2 MB of HTML is far more than any offer page needs.

    // A meta-refresh chain is followed, but never in circles: two pages that
    // point at each other would otherwise loop until PHP is killed, and every
    // hop costs a full TIMEOUT.
    const MAX_REDIRECTS = 3;

    /**
     * Below this many characters of visible text, a 200 OK is still a page we
     * cannot generate from. A Framer/React page answers 200 with a few KB of
     * shell and nothing to read, which used to travel all the way to the
     * backend before coming back as the generic "page_unreadable".
     */
    const MIN_TEXT = 400;

    /** Answers that mean "there is nothing here", from any IP, forever. */
    const GONE_CODES = array( 400, 401, 404, 410 );

    const USER_AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    /**
     * Follows the affiliate hoplink to the real page and returns its HTML.
     *
     * @return array {
     *   @type string $html      Cleaned HTML ('' when unusable).
     *   @type string $final_url URL after redirects.
     *   @type string $status    plugin_ok | empty | blocked | failed
     *   @type string $error     Human-readable reason, when not ok.
     *   @type int    $http      HTTP status code (0 when the request failed).
     *   @type int    $bytes     Size of the cleaned HTML.
     *   @type int    $text_len  Characters of visible text in it.
     *   @type string $excerpt   First words of that text, for error messages.
     *   @type int    $hops      Meta-refresh hops followed.
     *   @type string $favicon   Absolute URL of the page's icon ('' when none).
     *   @type bool   $retryable Whether the backend retrying from its own IP
     *                           could plausibly do better than we just did.
     * }
     */
    public static function fetch( $url, $depth = 0 ) {
        $url = esc_url_raw( trim( $url ) );

        if ( ! $url || ! wp_http_validate_url( $url ) ) {
            return self::result( '', $url, 'failed', 'URL inválida.', 0, 0, '', false );
        }

        $response = wp_remote_get( $url, array(
            'timeout'     => self::TIMEOUT,
            'redirection' => 10,
            'sslverify'   => true,
            'user-agent'  => self::USER_AGENT,
            'headers'     => array(
                'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.9',
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            return self::result( '', $url, 'failed', $response->get_error_message(), 0, $depth );
        }

        $code = (int) wp_remote_retrieve_response_code( $response );

        if ( 403 === $code || 429 === $code ) {
            // The page answered, but not with content: this is cloaking, and
            // the backend's IP is worth a try precisely because ours was not.
            return self::result( '', $url, 'blocked', 'A página bloqueou o acesso automático (HTTP ' . $code . ').', $code, $depth );
        }

        // A missing page is missing from every IP. Single-page sites do serve
        // real content under a 404 though (the route exists only client side),
        // so the body gets a look before we give up on it.
        if ( in_array( $code, self::GONE_CODES, true ) ) {
            $body = wp_remote_retrieve_body( $response );

            if ( $body && self::visible_text_length( self::clean( $body ) ) >= self::MIN_TEXT ) {
                $final_url = self::final_url( $response, $url );

                return self::result(
                    self::clean( $body ),
                    $final_url,
                    'plugin_ok',
                    '',
                    $code,
                    $depth,
                    self::favicon( $body, $final_url )
                );
            }

            return self::result(
                '',
                $url,
                'failed',
                sprintf( 'Essa URL não existe mais no servidor da oferta (HTTP %d).', $code ),
                $code,
                $depth,
                '',
                false
            );
        }

        if ( $code < 200 || $code >= 400 ) {
            // 5xx is the server having a bad minute; the rest is our request
            // being wrong, and repeating it from another IP changes nothing.
            $retryable = ( $code >= 500 );

            return self::result( '', $url, 'failed', 'A página respondeu HTTP ' . $code . '.', $code, $depth, '', $retryable );
        }

        $content_type = wp_remote_retrieve_header( $response, 'content-type' );
        if ( $content_type && false === stripos( $content_type, 'html' ) ) {
            return self::result( '', $url, 'failed', 'O endereço não retornou uma página HTML.', $code, $depth, '', false );
        }

        $html = wp_remote_retrieve_body( $response );
        if ( ! $html ) {
            return self::result( '', $url, 'empty', 'A página retornou vazia.', $code, $depth );
        }

        $final_url = self::final_url( $response, $url );

        // A meta refresh is a redirect wp_remote_get does not follow.
        if ( $depth < self::MAX_REDIRECTS ) {
            $refresh_url = self::meta_refresh_target( $html, $final_url );
            if ( $refresh_url && $refresh_url !== $final_url ) {
                $followed = self::fetch( $refresh_url, $depth + 1 );
                if ( '' !== $followed['html'] ) {
                    return $followed;
                }
            }
        }

        // Read the icon from the raw HTML: clean() truncates long pages, and
        // the <head> is the first thing a truncation would keep but not the
        // last thing it could cut.
        $favicon = self::favicon( $html, $final_url );

        $cleaned = self::clean( $html );

        // JS-rendered page: the HTML came back but carries almost no visible
        // text (Svelte, React, Framer shells). Try a rendering service that
        // executes the page's scripts and returns the visible content.
        if ( self::visible_text_length( $cleaned ) < self::MIN_TEXT ) {
            $render_result = self::fetch_rendered( $final_url );
            if ( '' !== $render_result['html'] ) {
                $r = self::result( $render_result['html'], $final_url, 'plugin_ok', '', $code, $depth, $favicon );
                $r['render_debug'] = $render_result['debug'];
                return $r;
            }
            $r = self::result( $cleaned, $final_url, 'plugin_ok', '', $code, $depth, $favicon );
            $r['render_debug'] = $render_result['debug'];
            return $r;
        }

        return self::result( $cleaned, $final_url, 'plugin_ok', '', $code, $depth, $favicon );
    }

    /**
     * Strips the parts that are pure bytes: scripts, styles, comments, inline
     * SVG. Keeps every tag the extractor reads, including <img> attributes.
     */
    public static function clean( $html ) {
        $patterns = array(
            '#<script\b[^>]*>.*?</script>#is',
            '#<style\b[^>]*>.*?</style>#is',
            '#<svg\b[^>]*>.*?</svg>#is',
            '#<!--.*?-->#s',
        );

        $cleaned = preg_replace( $patterns, '', $html );

        // preg_replace returns null when it hits the backtrack limit on a huge
        // page — keep the original rather than sending nothing.
        if ( null === $cleaned ) {
            $cleaned = $html;
        }

        if ( strlen( $cleaned ) > self::MAX_BYTES ) {
            $cleaned = substr( $cleaned, 0, self::MAX_BYTES );
        }

        return $cleaned;
    }

    private static function final_url( $response, $fallback ) {
        // WP exposes the redirect chain only through the http_response object.
        if ( isset( $response['http_response'] ) && is_object( $response['http_response'] ) ) {
            $wp_response = $response['http_response'];
            if ( method_exists( $wp_response, 'get_response_object' ) ) {
                $raw = $wp_response->get_response_object();
                if ( isset( $raw->url ) && $raw->url ) {
                    return $raw->url;
                }
            }
        }
        return $fallback;
    }

    private static function meta_refresh_target( $html, $base_url ) {
        if ( ! preg_match( '#<meta[^>]+http-equiv=["\']?refresh["\']?[^>]*>#i', $html, $tag ) ) {
            return '';
        }
        if ( ! preg_match( '#content=["\']?\s*\d+\s*;\s*url=([^"\'>\s]+)#i', $tag[0], $target ) ) {
            return '';
        }

        $url = html_entity_decode( trim( $target[1] ) );

        // Relative target: resolve against the page we just loaded.
        if ( ! preg_match( '#^https?://#i', $url ) ) {
            $parts = wp_parse_url( $base_url );
            if ( ! $parts || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
                return '';
            }
            $url = $parts['scheme'] . '://' . $parts['host'] . '/' . ltrim( $url, '/' );
        }

        return esc_url_raw( $url );
    }

    /**
     * Picks the best <link rel="...icon"> on the page, as an absolute URL.
     *
     * The favicon never goes through the model: the extractor drops everything
     * under 200px precisely because icons are not content, so an icon would
     * never reach it. It is declared markup, so reading it here is both cheaper
     * and more reliable than asking.
     *
     * @param string $html     Raw HTML of the offer page.
     * @param string $base_url URL the HTML was loaded from.
     * @return string Absolute URL, or '' when the page declares none.
     */
    public static function favicon( $html, $base_url ) {
        $best       = '';
        $best_score = -1;

        if ( preg_match_all( '#<link\b[^>]*>#i', $html, $tags ) ) {
            foreach ( $tags[0] as $tag ) {
                if ( ! preg_match( '#\brel\s*=\s*["\']?([^"\'>]+)#i', $tag, $rel ) ) {
                    continue;
                }

                $rel = strtolower( trim( $rel[1] ) );
                if ( false === strpos( $rel, 'icon' ) ) {
                    continue;
                }

                if ( ! preg_match( '#\bhref\s*=\s*["\']([^"\']+)["\']#i', $tag, $href ) ) {
                    continue;
                }

                $url = self::absolute_url( html_entity_decode( trim( $href[1] ) ), $base_url );
                if ( ! $url ) {
                    continue;
                }

                $extension = strtolower( (string) pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );

                // WordPress refuses SVG uploads by default, so downloading one
                // would only fail later. Skip it and let another candidate win.
                if ( 'svg' === $extension ) {
                    continue;
                }

                $score = self::icon_score( $tag, $rel, $extension );

                if ( $score > $best_score ) {
                    $best_score = $score;
                    $best       = $url;
                }
            }
        }

        if ( $best ) {
            return $best;
        }

        // Nothing declared: every browser still probes this path, so we do too.
        $parts = wp_parse_url( $base_url );
        if ( $parts && ! empty( $parts['scheme'] ) && ! empty( $parts['host'] ) ) {
            return esc_url_raw( $parts['scheme'] . '://' . $parts['host'] . '/favicon.ico' );
        }

        return '';
    }

    /**
     * Ranks icon candidates by the pixel size they claim. Bigger is better: the
     * file is resized for display anyway, and a 16px source looks like mud.
     */
    private static function icon_score( $tag, $rel, $extension ) {
        $size = 0;

        if ( preg_match( '#\bsizes\s*=\s*["\']?([^"\'>]+)#i', $tag, $sizes ) ) {
            if ( preg_match_all( '#(\d+)\s*[x×]\s*(\d+)#i', $sizes[1], $pairs, PREG_SET_ORDER ) ) {
                foreach ( $pairs as $pair ) {
                    $size = max( $size, (int) $pair[1], (int) $pair[2] );
                }
            } elseif ( false !== stripos( $sizes[1], 'any' ) ) {
                // "any" means a vector, which scales to whatever we need.
                $size = 256;
            }
        }

        if ( ! $size ) {
            // Undeclared: assume the convention for the rel it used.
            $size = ( false !== strpos( $rel, 'apple-touch' ) ) ? 180 : 64;
        }

        // .ico is usually a 16/32px relic, and getimagesize cannot even read it.
        // Only let it win when nothing better is on the page.
        return ( 'ico' === $extension ) ? $size - 48 : $size;
    }

    /**
     * Resolves a href against the page URL: absolute, protocol-relative,
     * root-relative and path-relative all end up as a usable URL.
     */
    private static function absolute_url( $url, $base_url ) {
        if ( '' === $url || 0 === stripos( $url, 'data:' ) ) {
            return '';
        }

        if ( preg_match( '#^https?://#i', $url ) ) {
            return esc_url_raw( $url );
        }

        $parts = wp_parse_url( $base_url );
        if ( ! $parts || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
            return '';
        }

        if ( 0 === strpos( $url, '//' ) ) {
            return esc_url_raw( $parts['scheme'] . ':' . $url );
        }

        $root = $parts['scheme'] . '://' . $parts['host'];

        if ( 0 === strpos( $url, '/' ) ) {
            return esc_url_raw( $root . $url );
        }

        $dir = isset( $parts['path'] ) ? rtrim( dirname( $parts['path'] ), '/' ) : '';

        return esc_url_raw( $root . $dir . '/' . $url );
    }

    /**
     * How much readable text the cleaned HTML actually carries.
     *
     * Byte count alone says nothing: a page can be 9 KB of markup wrapping 181
     * characters that read "This event is over." This is what tells a real
     * offer page apart from a JavaScript shell.
     *
     * @param string $html Cleaned HTML.
     * @return int Characters of visible text, whitespace collapsed.
     */
    public static function visible_text_length( $html ) {
        $text = strip_tags( (string) $html );
        $text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
        $text = preg_replace( '/\s+/u', ' ', $text );

        return ( null === $text ) ? 0 : mb_strlen( trim( $text ) );
    }

    /**
     * The first sentence of the page, for an error the operator can act on.
     *
     * @param string $html  Cleaned HTML.
     * @param int    $limit Maximum characters.
     * @return string
     */
    public static function text_excerpt( $html, $limit = 120 ) {
        $text = strip_tags( (string) $html );
        $text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
        $text = preg_replace( '/\s+/u', ' ', $text );
        $text = trim( (string) $text );

        return ( mb_strlen( $text ) > $limit ) ? mb_substr( $text, 0, $limit ) . '…' : $text;
    }

    /**
     * Rendering fallback for JS-only pages (Svelte, React, Framer, etc.).
     *
     * Uses Jina Reader to load the page in a headless browser, wait for the
     * DOM to settle, and return the rendered content as markdown, which is
     * then converted to minimal HTML. Runs from the customer's hosting —
     * not the backend — so the entire fetch-to-generate pipeline sees good
     * HTML from the start, with no extra phases or timing pressure.
     *
     * @param string $url The page URL to render.
     * @return string HTML with the rendered content, or '' on failure.
     */
    private static function fetch_rendered( $url ) {
        $headers = array(
            'X-Timeout' => '15',
        );

        if ( defined( 'PAGEBOLT_JINA_API_KEY' ) && PAGEBOLT_JINA_API_KEY ) {
            $headers['Authorization'] = 'Bearer ' . PAGEBOLT_JINA_API_KEY;
        }

        // Encode the target URL's query string so it stays as part of the
        // Jina Reader path rather than being parsed as r.jina.ai's own query.
        $jina_url = 'https://r.jina.ai/' . self::encode_nested_url( $url );

        $response = wp_remote_get( $jina_url, array(
            'timeout'    => 45,
            'user-agent' => self::USER_AGENT,
            'headers'    => $headers,
        ) );

        if ( is_wp_error( $response ) ) {
            return array(
                'html'  => '',
                'debug' => 'wp_error:' . $response->get_error_message(),
            );
        }

        $code = (int) wp_remote_retrieve_response_code( $response );
        if ( 200 !== $code ) {
            return array(
                'html'  => '',
                'debug' => 'http_' . $code,
            );
        }

        $markdown = wp_remote_retrieve_body( $response );
        if ( ! $markdown ) {
            return array(
                'html'  => '',
                'debug' => 'empty_body',
            );
        }

        $html = self::markdown_to_html( $markdown, $url );
        return array(
            'html'  => $html,
            'debug' => 'ok:md=' . strlen( $markdown ) . ',html=' . strlen( $html ),
        );
    }

    /**
     * Encodes a target URL so its query string stays in the path component
     * when wrapped inside another URL (e.g. https://r.jina.ai/<target>).
     *
     * Without this, PHP's parse_url (used by wp_remote_get) treats the
     * target's ?params as belonging to the outer URL.
     */
    private static function encode_nested_url( $url ) {
        $pos = strpos( $url, '?' );
        if ( false === $pos ) {
            return $url;
        }
        // Encode ? and & in the query portion so they stay in the path.
        $base  = substr( $url, 0, $pos );
        $query = substr( $url, $pos );
        return $base . str_replace(
            array( '?', '&', '=' ),
            array( '%3F', '%26', '%3D' ),
            $query
        );
    }

    /**
     * Converts Jina Reader markdown into minimal HTML that the backend
     * extractor can process: headings, images, paragraphs, lists and links.
     *
     * @param string $md      Jina Reader output.
     * @param string $base_url Page URL for resolving relative image paths.
     * @return string HTML document.
     */
    private static function markdown_to_html( $md, $base_url ) {
        // Strip the Jina header lines.
        $start = strpos( $md, 'Markdown Content:' );
        $body  = ( false !== $start ) ? trim( substr( $md, $start + 17 ) ) : trim( $md );

        // Extract title from the header.
        $title = '';
        if ( preg_match( '/^Title:\s*(.+)/m', $md, $m ) ) {
            $title = trim( $m[1] );
        }

        $lines = explode( "\n", $body );
        $out   = array();

        foreach ( $lines as $raw ) {
            $line = rtrim( $raw );

            // Headings: ## Text
            if ( preg_match( '/^(#{1,6})\s+(.+)/', $line, $m ) ) {
                $level = strlen( $m[1] );
                $out[] = '<h' . $level . '>' . esc_html( $m[2] ) . '</h' . $level . '>';
                continue;
            }

            // Images: ![alt](url)
            if ( preg_match( '/^!\[([^\]]*)\]\(([^)]+)\)/', $line, $m ) ) {
                $src = self::resolve_url( $m[2], $base_url );
                $out[] = '<img src="' . esc_attr( $src ) . '" alt="' . esc_attr( $m[1] ) . '">';
                continue;
            }

            // List items: * text, - text, 1. text
            if ( preg_match( '/^[\*\-]\s+(.+)/', $line, $m ) ) {
                $out[] = '<li>' . esc_html( $m[1] ) . '</li>';
                continue;
            }
            if ( preg_match( '/^\d+[.)]\s+(.+)/', $line, $m ) ) {
                $out[] = '<li>' . esc_html( $m[1] ) . '</li>';
                continue;
            }

            // Blank line.
            if ( '' === trim( $line ) ) {
                continue;
            }

            // Everything else is a paragraph.
            $out[] = '<p>' . esc_html( $line ) . '</p>';
        }

        return '<html><head><title>' . esc_html( $title ) . '</title></head><body>'
            . implode( "\n", $out )
            . '</body></html>';
    }

    /**
     * Resolves a URL against a base. Absolute URLs pass through unchanged.
     */
    private static function resolve_url( $url, $base_url ) {
        if ( preg_match( '#^https?://#i', $url ) ) {
            return $url;
        }
        $parts = wp_parse_url( $base_url );
        if ( ! $parts || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
            return $url;
        }
        $root = $parts['scheme'] . '://' . $parts['host'];
        if ( 0 === strpos( $url, '/' ) ) {
            return $root . $url;
        }
        return $root . '/' . ltrim( $url, '/' );
    }

    private static function result( $html, $final_url, $status, $error, $http = 0, $hops = 0, $favicon = '', $retryable = true ) {
        return array(
            'html'      => $html,
            'final_url' => $final_url,
            'status'    => $status,
            'error'     => $error,
            'http'      => (int) $http,
            'bytes'     => strlen( $html ),
            'text_len'  => self::visible_text_length( $html ),
            'excerpt'   => self::text_excerpt( $html ),
            'hops'      => (int) $hops,
            'favicon'   => $favicon,
            'retryable' => (bool) $retryable,
        );
    }
}
