<?php
/**
 * SVG uploads in the media library — sanitized, and only for administrators.
 *
 * Brand logos and guarantee seals are very often SVG, and WordPress refuses
 * the format outright. It refuses it for a reason: an SVG is an XML document
 * that can carry <script>, `onload=` handlers and `javascript:` links, and a
 * file in the uploads folder is served from the site's own origin. Opening one
 * is running its author's code as the site.
 *
 * So the format is allowed with three conditions:
 *
 *   1. Only for users who can `manage_options` — the same capability every
 *      PageBolt screen and AJAX handler already requires. Authors and editors
 *      keep WordPress's default (no SVG at all).
 *   2. Every SVG is rewritten by enshrined/svg-sanitize BEFORE WordPress moves
 *      it into uploads: scripts, event handlers, foreign objects and remote
 *      references are stripped. A file the sanitizer cannot parse is refused,
 *      not stored as-is. This runs for uploads and for sideloads alike.
 *   3. Compressed .svgz is not accepted: there is no way to sanitize what is
 *      not inspected first, and no logo needs it.
 *
 * The library is vendored (vendor/enshrined-svg-sanitize, see its VERSION
 * file) because the plugin has no Composer step; a tiny PSR-4 loader below
 * covers only its namespace.
 *
 * WordPress also does not know an SVG's size, which leaves the media grid
 * with a blank tile. Dimensions are read from the file (width/height or the
 * viewBox) into the attachment metadata, and the JS model gets the sizes the
 * grid and the media picker look for.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_SVG {

    const MIME = 'image/svg+xml';

    public static function init() {
        spl_autoload_register( array( __CLASS__, 'autoload' ) );

        add_filter( 'upload_mimes', array( __CLASS__, 'allow_mime' ) );
        add_filter( 'wp_check_filetype_and_ext', array( __CLASS__, 'check_filetype' ), 10, 5 );
        add_filter( 'wp_handle_upload_prefilter', array( __CLASS__, 'sanitize_upload' ) );
        add_filter( 'wp_handle_sideload_prefilter', array( __CLASS__, 'sanitize_upload' ) );
        add_filter( 'wp_generate_attachment_metadata', array( __CLASS__, 'attachment_metadata' ), 10, 2 );
        add_filter( 'wp_prepare_attachment_for_js', array( __CLASS__, 'prepare_for_js' ), 10, 3 );
        add_action( 'admin_head', array( __CLASS__, 'thumbnail_css' ) );
    }

    /** PSR-4 for the vendored sanitizer only. */
    public static function autoload( $class ) {
        $prefix = 'enshrined\\svgSanitize\\';

        if ( 0 !== strpos( $class, $prefix ) ) {
            return;
        }

        $relative = str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) );
        $file     = PAGEBOLT_PLUGIN_DIR . 'vendor/enshrined-svg-sanitize/src/' . $relative . '.php';

        if ( is_readable( $file ) ) {
            require_once $file;
        }
    }

    /** Who may upload an SVG at all. */
    public static function user_can_upload() {
        return current_user_can( 'manage_options' ) && current_user_can( 'upload_files' );
    }

    public static function allow_mime( $mimes ) {
        if ( self::user_can_upload() ) {
            $mimes['svg'] = self::MIME;
        }

        return $mimes;
    }

    /**
     * WordPress compares the extension with what fileinfo detects, and
     * fileinfo reports SVG as image/svg+xml, text/xml or text/plain depending
     * on the server — so the check has to be answered here for .svg files.
     * The content itself is vetted by the sanitizer, not by this filter.
     */
    public static function check_filetype( $data, $file, $filename, $mimes, $real_mime = null ) {
        if ( ! empty( $data['ext'] ) && ! empty( $data['type'] ) ) {
            return $data;
        }

        if ( 'svg' !== strtolower( (string) pathinfo( (string) $filename, PATHINFO_EXTENSION ) ) ) {
            return $data;
        }

        if ( ! self::user_can_upload() ) {
            return $data;
        }

        $data['ext']  = 'svg';
        $data['type'] = self::MIME;

        return $data;
    }

    /**
     * Rewrites the temporary file with its sanitized version, or refuses it.
     *
     * @param array $file Upload array from $_FILES (or a sideload array).
     * @return array The same array, with 'error' set when refused.
     */
    public static function sanitize_upload( $file ) {
        $name = isset( $file['name'] ) ? (string) $file['name'] : '';
        $ext  = strtolower( (string) pathinfo( $name, PATHINFO_EXTENSION ) );
        $type = isset( $file['type'] ) ? (string) $file['type'] : '';

        if ( 'svgz' === $ext ) {
            $file['error'] = 'Arquivos SVGZ (comprimidos) não são aceitos. Envie o SVG sem compressão.';
            return $file;
        }

        if ( 'svg' !== $ext && self::MIME !== $type ) {
            return $file;
        }

        if ( ! self::user_can_upload() ) {
            $file['error'] = 'Apenas administradores podem enviar arquivos SVG.';
            return $file;
        }

        $path  = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
        $clean = self::sanitize_file( $path );

        if ( false === $clean ) {
            $file['error'] = 'Este SVG não pôde ser validado e foi recusado por segurança. Exporte-o novamente (sem scripts ou conteúdo embutido) e tente de novo.';
        }

        return $file;
    }

    /**
     * Sanitizes a file in place.
     *
     * @param string $path Path of the file to rewrite.
     * @return string|false The sanitized markup, or false when it was refused.
     */
    public static function sanitize_file( $path ) {
        if ( ! $path || ! is_readable( $path ) ) {
            return false;
        }

        $dirty = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

        if ( false === $dirty || '' === trim( $dirty ) ) {
            return false;
        }

        // A gzip header behind an .svg extension is an svgz in disguise.
        if ( 0 === strpos( $dirty, "\x1f\x8b" ) ) {
            return false;
        }

        $clean = self::sanitize_markup( $dirty );

        if ( false === $clean ) {
            return false;
        }

        if ( false === file_put_contents( $path, $clean ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
            return false;
        }

        return $clean;
    }

    /**
     * Runs the markup through enshrined/svg-sanitize.
     *
     * Remote references are removed too: an <image href="https://…"> in a
     * logo is a tracking pixel that fires on every page that shows it.
     *
     * @param string $dirty SVG markup as uploaded.
     * @return string|false Clean markup, or false when it cannot be parsed.
     */
    public static function sanitize_markup( $dirty ) {
        if ( ! class_exists( '\\enshrined\\svgSanitize\\Sanitizer' ) ) {
            self::autoload( 'enshrined\\svgSanitize\\Sanitizer' );
        }

        if ( ! class_exists( '\\enshrined\\svgSanitize\\Sanitizer' ) ) {
            // No sanitizer, no SVG: storing it unchecked is the one outcome
            // this class exists to prevent.
            return false;
        }

        $sanitizer = new \enshrined\svgSanitize\Sanitizer();
        $sanitizer->removeRemoteReferences( true );
        $sanitizer->minify( false );

        $clean = $sanitizer->sanitize( $dirty );

        if ( ! is_string( $clean ) || '' === trim( $clean ) || false === stripos( $clean, '<svg' ) ) {
            return false;
        }

        return self::strip_remote_resources( $clean );
    }

    /**
     * Removes resources loaded from another host.
     *
     * The sanitizer's own remote-reference option only catches `url(//…)` in
     * styles; an `<image href="https://…">` is not XSS, so it lets it through.
     * It is still a request to someone else's server every time the logo is
     * shown — a tracking pixel inside the page's own brand mark. Links (<a>)
     * are navigation, not a resource, and stay.
     *
     * @param string $svg Already-sanitized markup.
     * @return string|false
     */
    private static function strip_remote_resources( $svg ) {
        if ( ! class_exists( 'DOMDocument' ) ) {
            return $svg;
        }

        $previous = libxml_use_internal_errors( true );
        $doc      = new DOMDocument();
        $loaded   = $doc->loadXML( $svg, LIBXML_NONET );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );

        if ( ! $loaded ) {
            return false;
        }

        $xpath = new DOMXPath( $doc );

        foreach ( $xpath->query( '//@*[local-name()="href"]' ) as $attribute ) {
            $owner = $attribute->ownerElement;
            if ( 'a' === strtolower( $owner->localName ) ) {
                continue;
            }
            if ( preg_match( '~^\s*((https?|ftp|file):)?//~i', $attribute->value ) ) {
                $owner->removeAttributeNode( $attribute );
            }
        }

        $out = $doc->saveXML( $doc->documentElement );

        return ( is_string( $out ) && '' !== $out ) ? '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $out : false;
    }

    /**
     * Width and height of an SVG, from its attributes or its viewBox.
     *
     * @param string $path File path.
     * @return array{0:int,1:int} 0/0 when nothing usable is declared.
     */
    public static function dimensions( $path ) {
        if ( ! $path || ! is_readable( $path ) ) {
            return array( 0, 0 );
        }

        $markup = file_get_contents( $path, false, null, 0, 8192 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

        if ( ! $markup || ! preg_match( '/<svg\b[^>]*>/i', $markup, $tag ) ) {
            return array( 0, 0 );
        }

        $read = function ( $attr ) use ( $tag ) {
            // Percentages and ems say nothing about pixels; only plain
            // numbers (or px) are a real size.
            if ( preg_match( '/\s' . $attr . '\s*=\s*["\']\s*([0-9.]+)\s*(px)?\s*["\']/i', $tag[0], $m ) ) {
                return (float) $m[1];
            }
            return 0.0;
        };

        $width  = $read( 'width' );
        $height = $read( 'height' );

        if ( ( ! $width || ! $height ) && preg_match( '/\sviewBox\s*=\s*["\']\s*[-0-9.]+[\s,]+[-0-9.]+[\s,]+([0-9.]+)[\s,]+([0-9.]+)\s*["\']/i', $tag[0], $vb ) ) {
            $width  = (float) $vb[1];
            $height = (float) $vb[2];
        }

        return array( (int) round( $width ), (int) round( $height ) );
    }

    public static function attachment_metadata( $metadata, $attachment_id ) {
        if ( self::MIME !== get_post_mime_type( $attachment_id ) ) {
            return $metadata;
        }

        $path = get_attached_file( $attachment_id );
        list( $width, $height ) = self::dimensions( $path );

        $metadata = is_array( $metadata ) ? $metadata : array();
        $metadata['width']  = $width;
        $metadata['height'] = $height;

        $upload_dir = wp_get_upload_dir();
        if ( $path && ! empty( $upload_dir['basedir'] ) && 0 === strpos( $path, $upload_dir['basedir'] ) ) {
            $metadata['file'] = ltrim( substr( $path, strlen( $upload_dir['basedir'] ) ), '/' );
        }

        return $metadata;
    }

    /**
     * Gives the media grid and the picker a "size" to show.
     *
     * Without this the attachment is typed as an image but carries no sizes,
     * and the grid falls back to a generic document icon — which is what
     * "the thumbnail does not appear" looks like.
     */
    public static function prepare_for_js( $response, $attachment, $meta ) {
        if ( empty( $response['mime'] ) || self::MIME !== $response['mime'] ) {
            return $response;
        }

        $width  = ! empty( $meta['width'] ) ? (int) $meta['width'] : 0;
        $height = ! empty( $meta['height'] ) ? (int) $meta['height'] : 0;

        if ( ! $width || ! $height ) {
            list( $width, $height ) = self::dimensions( get_attached_file( $attachment->ID ) );
        }

        // A vector scales to any box; the grid only needs proportions.
        $width  = $width ? $width : 512;
        $height = $height ? $height : 512;
        $url    = $response['url'];

        $size = array(
            'url'         => $url,
            'width'       => $width,
            'height'      => $height,
            'orientation' => $height > $width ? 'portrait' : 'landscape',
        );

        $response['width']  = $width;
        $response['height'] = $height;
        $response['image']  = array( 'src' => $url, 'width' => $width, 'height' => $height );
        $response['icon']   = $url;
        $response['sizes']  = array(
            'thumbnail' => $size,
            'medium'    => $size,
            'large'     => $size,
            'full'      => $size,
        );

        return $response;
    }

    /**
     * An SVG with no intrinsic size renders 0×0 inside the grid's tile, so
     * the thumbnail is told to fill it. Printed on every admin screen: the
     * media modal can open from any of them, and it is three selectors.
     */
    public static function thumbnail_css() {
        ?>
<style id="pagebolt-svg-thumbnails">
.attachment-preview .thumbnail img[src$=".svg"],
.media-modal .attachment-details .thumbnail img[src$=".svg"],
.wp-list-table.media .media-icon img[src$=".svg"] { width: 100%; height: auto; }
</style>
        <?php
    }
}
