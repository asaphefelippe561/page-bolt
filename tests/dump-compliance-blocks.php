<?php
/**
 * Fixture for the backend: each v2 template's sample content and the block ids
 * the PLUGIN extracts from it. The backend's collectBlocks() must find the same
 * ids (supabase/tests/compliance_generate_test.ts) — the generation loop and
 * the editor badges have to agree on what a block is.
 *
 *   php tests/dump-compliance-blocks.php > <backend>/supabase/tests/compliance_blocks.json
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'PAGEBOLT_TESTING', true );
function wp_json_encode( $v ) {
    return json_encode( $v );
}

$root = dirname( __DIR__ );
require $root . '/includes/class-pagebolt-templates-v2.php';
require $root . '/includes/class-pagebolt-compliance-blocks.php';

$out = array();
foreach ( PageBolt_Templates_V2::ids() as $tpl ) {
    $content = PageBolt_Templates_V2::defaults( $tpl );
    $x       = PageBolt_Compliance_Blocks::extract( $tpl, $content );
    $out[ $tpl ] = array(
        'content' => $content,
        'blocks'  => array_map( function ( $b ) {
            return array( 'id' => $b['id'], 'kind' => $b['kind'] );
        }, $x['blocks'] ),
    );
}
echo json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n";
