<?php
/**
 * AI-13 — Media import for AI-generated pages.
 *
 * Takes the slot => remote URL map produced by the backend and turns it into a
 * slot => local attachment URL map, so a published presell never hotlinks the
 * original advertiser's server (which would break the page the moment they
 * rotate assets, and leak traffic to them).
 *
 * Every download is validated twice: once by WordPress (sideload checks the
 * MIME against the allowed list) and once here, by actual pixel dimensions —
 * a 40x40 file that slipped past the extractor's filters is not a hero image.
 *
 * Downloads use a three-tier fallback: download_url (WordPress native), then
 * cURL, then file_get_contents — cheap hosting often disables one of these.
 *
 * JPEG/PNG files are converted to WebP when the host's GD supports it and the
 * result is actually smaller. Icons and already-modern formats are never touched.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_AI_Media {

    // Minimum usable size per slot, in pixels. Anything smaller is chrome that
    // survived the extractor, and stretching it would look broken.
    const MIN_EDGE = 120;

    // The favicon is the one slot where chrome IS the content: browsers draw it
    // at 16px, so the usual floor would reject every real icon.
    const MIN_EDGE_ICON = 16;

    /** Slots holding an icon rather than a content image. */
    const ICON_SLOTS = array( 'favicon' );

    /** Hard ceiling per file, so one bad URL cannot fill the customer's disk. */
    const MAX_BYTES = 8388608; // 8 MB

    const USER_AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    /**
     * @param array $slots   slot => remote URL (or array of URLs for pricing).
     * @param int   $post_id Presell the attachments belong to.
     * @return array slot => local URL (or array of local URLs). Failed
     *               downloads are dropped, never left as a remote URL.
     */
    public static function import( $slots, $post_id = 0 ) {
        if ( ! is_array( $slots ) || ! $slots ) {
            return array();
        }

        self::load_wp_media_api();

        $imported = array();
        $cache     = array(); // remote URL => local URL, so a reused image downloads once.

        foreach ( $slots as $slot => $value ) {
            $is_icon = in_array( $slot, self::ICON_SLOTS, true );

            if ( is_array( $value ) ) {
                $urls = array();
                foreach ( $value as $remote ) {
                    $local = self::sideload_cached( $remote, $post_id, $cache, $is_icon );
                    $urls[] = $local ? $local : '';
                }
                $imported[ $slot ] = $urls;
                continue;
            }

            $local = self::sideload_cached( $value, $post_id, $cache, $is_icon );
            if ( $local ) {
                $imported[ $slot ] = $local;
            }
        }

        return $imported;
    }

    private static function sideload_cached( $remote_url, $post_id, &$cache, $is_icon = false ) {
        $remote_url = trim( (string) $remote_url );
        if ( '' === $remote_url ) {
            return '';
        }

        // Icons and content images accept different sizes, so the cache key has
        // to carry which rule the answer was decided under.
        $cache_key = ( $is_icon ? 'icon:' : 'img:' ) . $remote_url;

        if ( isset( $cache[ $cache_key ] ) ) {
            return $cache[ $cache_key ];
        }

        $local = self::sideload( $remote_url, $post_id, $is_icon );
        $cache[ $cache_key ] = $local;

        return $local;
    }

    /**
     * Downloads one image into the media library. Returns '' on any failure —
     * a missing image is a cosmetic problem, a fatal error is not.
     */
    private static function sideload( $remote_url, $post_id, $is_icon = false ) {
        $remote_url = esc_url_raw( $remote_url );

        if ( ! $remote_url || ! wp_http_validate_url( $remote_url ) ) {
            return '';
        }

        $tmp = self::download( $remote_url );
        if ( is_wp_error( $tmp ) ) {
            return '';
        }

        if ( filesize( $tmp ) > self::MAX_BYTES || ! self::is_usable_image( $tmp, $is_icon ) ) {
            @unlink( $tmp );
            return '';
        }

        // Convert JPEG/PNG to WebP when the host supports it and it saves bytes.
        $converted = false;
        $tmp       = self::maybe_convert_webp( $tmp, $is_icon, $converted );

        $file = array(
            'name'     => self::filename_for( $remote_url, $is_icon, $converted ),
            'tmp_name' => $tmp,
        );

        $attachment_id = media_handle_sideload( $file, $post_id );

        if ( is_wp_error( $attachment_id ) ) {
            @unlink( $tmp );
            return '';
        }

        $url = wp_get_attachment_url( $attachment_id );

        return $url ? $url : '';
    }

    // --- Download with fallbacks ---------------------------------------------

    /**
     * Three-tier download: download_url → cURL → file_get_contents.
     *
     * Cheap shared hosting regularly disables one of these, and remote servers
     * sometimes block wp_remote_get's default User-Agent while accepting a
     * browser-looking one. Trying all three means an image that can be fetched
     * at all will be fetched.
     *
     * @return string|WP_Error Temp file path on success.
     */
    private static function download( $url ) {
        // Tier 1: WordPress native (wp_remote_get under the hood).
        $tmp = download_url( $url, 30 );
        if ( ! is_wp_error( $tmp ) ) {
            return $tmp;
        }

        // Tier 2: cURL with a browser User-Agent.
        if ( function_exists( 'curl_init' ) ) {
            $tmp = self::download_curl( $url );
            if ( $tmp ) {
                return $tmp;
            }
        }

        // Tier 3: file_get_contents with stream context.
        if ( ini_get( 'allow_url_fopen' ) ) {
            $tmp = self::download_fgc( $url );
            if ( $tmp ) {
                return $tmp;
            }
        }

        return new WP_Error( 'download_failed', 'All download methods failed for ' . $url );
    }

    /** @return string|false Temp file path or false. */
    private static function download_curl( $url ) {
        $tmp = wp_tempnam( $url );
        $fp  = @fopen( $tmp, 'wb' );
        if ( ! $fp ) {
            @unlink( $tmp );
            return false;
        }

        $ch = curl_init( $url );
        curl_setopt_array( $ch, array(
            CURLOPT_FILE           => $fp,
            CURLOPT_USERAGENT      => self::USER_AGENT,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ) );

        curl_exec( $ch );
        $http = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
        $err  = curl_error( $ch );
        curl_close( $ch );
        fclose( $fp );

        if ( $err || $http < 200 || $http >= 400 || ! filesize( $tmp ) ) {
            @unlink( $tmp );
            return false;
        }

        return $tmp;
    }

    /** @return string|false Temp file path or false. */
    private static function download_fgc( $url ) {
        $ctx = stream_context_create( array(
            'http' => array(
                'timeout'         => 30,
                'user_agent'      => self::USER_AGENT,
                'follow_location' => true,
                'max_redirects'   => 5,
            ),
            'ssl' => array(
                'verify_peer' => true,
            ),
        ) );

        $data = @file_get_contents( $url, false, $ctx );
        if ( ! $data ) {
            return false;
        }

        $tmp = wp_tempnam( $url );
        if ( ! @file_put_contents( $tmp, $data ) ) {
            @unlink( $tmp );
            return false;
        }

        return $tmp;
    }

    // --- WebP conversion -----------------------------------------------------

    /**
     * Converts JPEG/PNG to WebP when the host supports it and the result is
     * smaller. Icons, GIFs (animation), and already-modern formats are never
     * touched.
     *
     * @param string $tmp_path  Path to the downloaded temp file.
     * @param bool   $is_icon   Whether the slot is an icon.
     * @param bool   &$converted Set to true when the file was actually converted.
     * @return string Path to the (possibly replaced) temp file.
     */
    private static function maybe_convert_webp( $tmp_path, $is_icon, &$converted ) {
        $converted = false;

        if ( $is_icon ) {
            return $tmp_path;
        }

        if ( ! self::can_make_webp() ) {
            return $tmp_path;
        }

        $size = @getimagesize( $tmp_path );
        if ( ! $size ) {
            return $tmp_path;
        }

        // Only JPEG and PNG benefit from conversion.
        if ( IMAGETYPE_JPEG !== $size[2] && IMAGETYPE_PNG !== $size[2] ) {
            return $tmp_path;
        }

        $src = null;
        if ( IMAGETYPE_JPEG === $size[2] ) {
            $src = @imagecreatefromjpeg( $tmp_path );
        } else {
            $src = @imagecreatefrompng( $tmp_path );
            if ( $src ) {
                imagepalettetotruecolor( $src );
                imagealphablending( $src, true );
                imagesavealpha( $src, true );
            }
        }

        if ( ! $src ) {
            return $tmp_path;
        }

        $webp_path = $tmp_path . '.webp';
        // Quality 82: visually identical to JPEG 90, ~40 % smaller on average.
        $ok = @imagewebp( $src, $webp_path, 82 );
        imagedestroy( $src );

        if ( ! $ok || ! @filesize( $webp_path ) ) {
            @unlink( $webp_path );
            return $tmp_path;
        }

        // Keep the original when WebP is not actually smaller (happens with
        // small images and already-compressed JPEGs).
        if ( filesize( $webp_path ) >= filesize( $tmp_path ) ) {
            @unlink( $webp_path );
            return $tmp_path;
        }

        @unlink( $tmp_path );
        $converted = true;

        return $webp_path;
    }

    /** Whether the host's GD can produce WebP. Checked once per request. */
    private static function can_make_webp() {
        static $can = null;
        if ( null !== $can ) {
            return $can;
        }

        $can = function_exists( 'imagewebp' ) && ( imagetypes() & IMG_WEBP );
        return $can;
    }

    // --- Helpers -------------------------------------------------------------

    private static function is_usable_image( $path, $is_icon = false ) {
        $size = @getimagesize( $path );

        if ( ! $size || empty( $size[0] ) || empty( $size[1] ) ) {
            // getimagesize cannot read .ico at all, so an icon gets judged by
            // its file signature instead of by dimensions it will not report.
            return $is_icon && self::is_ico( $path );
        }

        $min = $is_icon ? self::MIN_EDGE_ICON : self::MIN_EDGE;

        return $size[0] >= $min && $size[1] >= $min;
    }

    /** ICO header: reserved 0, type 1 (icon), then the image count. */
    private static function is_ico( $path ) {
        $handle = @fopen( $path, 'rb' );
        if ( ! $handle ) {
            return false;
        }

        $header = fread( $handle, 6 );
        fclose( $handle );

        if ( ! $header || strlen( $header ) < 6 ) {
            return false;
        }

        $parts = unpack( 'vreserved/vtype/vcount', $header );

        return $parts && 0 === $parts['reserved'] && 1 === $parts['type'] && $parts['count'] > 0;
    }

    /**
     * A sane filename with a real extension. Remote URLs often end in a query
     * string or have no extension at all, and sideload rejects those.
     */
    private static function filename_for( $remote_url, $is_icon = false, $webp_converted = false ) {
        if ( $webp_converted ) {
            $path = wp_parse_url( $remote_url, PHP_URL_PATH );
            $name = $path ? pathinfo( basename( $path ), PATHINFO_FILENAME ) : 'pagebolt-image';
            $name = sanitize_file_name( $name );
            return ( $name ? $name : 'pagebolt-image' ) . '.webp';
        }

        $path = wp_parse_url( $remote_url, PHP_URL_PATH );
        $name = $path ? basename( $path ) : '';
        $name = sanitize_file_name( $name );

        $extension = $name ? strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) : '';
        $allowed   = array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif' );

        if ( $is_icon ) {
            $allowed[] = 'ico';
        }

        if ( ! in_array( $extension, $allowed, true ) ) {
            $base = $name ? pathinfo( $name, PATHINFO_FILENAME ) : 'pagebolt-image';
            // A renamed file has to keep a real extension, or sideload rejects
            // it for a MIME that does not match. Icons are png far more often
            // than they are jpg.
            $name = ( $base ? $base : 'pagebolt-image' ) . ( $is_icon ? '.png' : '.jpg' );
        }

        return $name;
    }

    private static function load_wp_media_api() {
        if ( ! function_exists( 'media_handle_sideload' ) ) {
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }
    }
}
