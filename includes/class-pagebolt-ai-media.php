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

        $tmp = download_url( $remote_url, 30 );
        if ( is_wp_error( $tmp ) ) {
            return '';
        }

        if ( filesize( $tmp ) > self::MAX_BYTES || ! self::is_usable_image( $tmp, $is_icon ) ) {
            @unlink( $tmp );
            return '';
        }

        $file = array(
            'name'     => self::filename_for( $remote_url, $is_icon ),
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
    private static function filename_for( $remote_url, $is_icon = false ) {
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
