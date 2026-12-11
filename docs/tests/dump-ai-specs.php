<?php
/**
 * The v2 specs exactly as the plugin sends them to ai-generate.
 *
 * The backend tests read a copy of this output (supabase/tests/v2_specs.json)
 * so they exercise the real field lists, not a hand-made imitation. Refresh
 * that copy whenever a v2 field changes:
 *
 *   php docs/tests/dump-ai-specs.php > ../../../../../../pagebolt-backend/supabase/tests/v2_specs.json
 */
define( 'ABSPATH', '/' );
function wp_json_encode( $d ) { return json_encode( $d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); }
require dirname( __DIR__, 2 ) . '/includes/class-pagebolt-templates-v2.php';

$out = array();
foreach ( PageBolt_Templates_V2::ids() as $id ) {
    $out[ $id ] = PageBolt_Templates_V2::ai_spec( $id );
}
echo json_encode( $out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ), "\n";
