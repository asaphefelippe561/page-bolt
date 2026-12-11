<?php
/**
 * SVG upload: sanitization, capability gate and dimensions, outside WordPress.
 *
 * Every case is a file an attacker could actually upload. The test passes the
 * temp file through PageBolt_SVG::sanitize_upload() — the same prefilter
 * WordPress calls — and inspects what would be stored.
 *
 * Usage:  php docs/tests/svg-upload.php        (exit 1 on any failure)
 */

define( 'ABSPATH', '/' );
define( 'PAGEBOLT_PLUGIN_DIR', dirname( __DIR__, 2 ) . '/' );

$GLOBALS['pb_caps'] = array( 'manage_options' => true, 'upload_files' => true );

function add_filter() {}
function add_action() {}
function current_user_can( $cap ) { return ! empty( $GLOBALS['pb_caps'][ $cap ] ); }

require PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt-svg.php';
spl_autoload_register( array( 'PageBolt_SVG', 'autoload' ) );

$failures = array();
$checked  = 0;

function pb_svg_check( $label, $ok, &$failures ) {
    global $checked;
    $checked++;
    if ( ! $ok ) {
        $failures[] = $label;
    }
}

/** Uploads $markup as $name and returns [file array, stored markup]. */
function pb_upload( $markup, $name = 'logo.svg' ) {
    $tmp = tempnam( sys_get_temp_dir(), 'pbsvg' );
    file_put_contents( $tmp, $markup );

    $file   = PageBolt_SVG::sanitize_upload( array( 'name' => $name, 'type' => 'image/svg+xml', 'tmp_name' => $tmp ) );
    $stored = file_get_contents( $tmp );
    unlink( $tmp );

    return array( $file, $stored );
}

// --- A clean logo survives intact --------------------------------------------

$logo = '<svg xmlns="http://www.w3.org/2000/svg" width="240" height="60" viewBox="0 0 240 60"><rect width="240" height="60" fill="#16a34a"/><text x="10" y="40">Brand</text></svg>';
list( $file, $stored ) = pb_upload( $logo );
pb_svg_check( 'logo limpo é aceito', empty( $file['error'] ), $failures );
pb_svg_check( 'logo limpo mantém o desenho', false !== strpos( $stored, '<rect' ) && false !== strpos( $stored, 'Brand' ), $failures );

// --- XSS vectors are stripped ------------------------------------------------

$attacks = array(
    'script'        => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(document.cookie)</script><circle r="5"/></svg>',
    'onload'        => '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><circle r="5" onmouseover="alert(2)"/></svg>',
    'javascript'    => '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><a xlink:href="javascript:alert(1)"><circle r="5"/></a><a href="javascript:alert(2)"><rect width="1" height="1"/></a></svg>',
    'foreignObject' => '<svg xmlns="http://www.w3.org/2000/svg"><foreignObject><iframe xmlns="http://www.w3.org/1999/xhtml" src="javascript:alert(1)"></iframe></foreignObject></svg>',
    'remote'        => '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><image xlink:href="https://tracker.example/p.gif" width="1" height="1"/><use href="https://evil.example/x.svg#a"/></svg>',
    'entity'        => '<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><svg xmlns="http://www.w3.org/2000/svg"><text>&xxe;</text></svg>',
);

foreach ( $attacks as $name => $markup ) {
    list( $file, $stored ) = pb_upload( $markup );
    $lower = strtolower( $stored );

    $clean = false === strpos( $lower, '<script' )
        && ! preg_match( '/\son[a-z]+\s*=/', $lower )
        && false === strpos( $lower, 'javascript:' )
        && false === strpos( $lower, 'foreignobject' )
        && false === strpos( $lower, 'tracker.example' )
        && false === strpos( $lower, 'evil.example' )
        && false === strpos( $lower, 'root:' );

    // Refused outright is as safe as stripped; stored dirty is the failure.
    pb_svg_check( "ataque '$name' não chega ao arquivo salvo", ! empty( $file['error'] ) || $clean, $failures );
}

// --- Things that are refused, not stored --------------------------------------

list( $file ) = pb_upload( 'this is not xml at all <<<' );
pb_svg_check( 'arquivo que não é SVG é recusado', ! empty( $file['error'] ), $failures );

list( $file ) = pb_upload( gzencode( $logo ) );
pb_svg_check( 'svgz disfarçado de .svg é recusado', ! empty( $file['error'] ), $failures );

list( $file ) = pb_upload( $logo, 'logo.svgz' );
pb_svg_check( 'extensão .svgz é recusada', ! empty( $file['error'] ), $failures );

// --- Capability gate ------------------------------------------------------------

$GLOBALS['pb_caps'] = array( 'upload_files' => true );
list( $file ) = pb_upload( $logo );
pb_svg_check( 'editor sem manage_options não envia SVG', ! empty( $file['error'] ), $failures );
pb_svg_check( 'mime svg some do upload_mimes de quem não é admin', ! isset( PageBolt_SVG::allow_mime( array() )['svg'] ), $failures );

$GLOBALS['pb_caps'] = array( 'manage_options' => true, 'upload_files' => true );
pb_svg_check( 'admin recebe o mime svg', 'image/svg+xml' === ( PageBolt_SVG::allow_mime( array() )['svg'] ?? '' ), $failures );

// Non-SVG uploads are left alone.
$png  = array( 'name' => 'photo.png', 'type' => 'image/png', 'tmp_name' => '/nonexistent' );
pb_svg_check( 'upload que não é SVG passa intocado', PageBolt_SVG::sanitize_upload( $png ) === $png, $failures );

// --- Dimensions for the media grid ---------------------------------------------

$tmp = tempnam( sys_get_temp_dir(), 'pbsvg' );
file_put_contents( $tmp, $logo );
pb_svg_check( 'dimensões lidas de width/height', array( 240, 60 ) === PageBolt_SVG::dimensions( $tmp ), $failures );
file_put_contents( $tmp, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 80" width="100%"><rect width="1" height="1"/></svg>' );
pb_svg_check( 'dimensões lidas do viewBox quando width é %', array( 120, 80 ) === PageBolt_SVG::dimensions( $tmp ), $failures );
unlink( $tmp );

// --- Report ----------------------------------------------------------------------

echo "\n";
if ( empty( $failures ) ) {
    printf( "OK — %d verificações de upload de SVG\n", $checked );
    exit( 0 );
}

printf( "FALHOU — %d de %d verificações\n\n", count( $failures ), $checked );
foreach ( $failures as $f ) {
    echo '  - ' . $f . "\n";
}
exit( 1 );
