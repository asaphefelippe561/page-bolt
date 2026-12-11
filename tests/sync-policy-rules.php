<?php
/**
 * Copies compliance/policy-rules.json into the backend as a TypeScript module.
 *
 *   php tests/sync-policy-rules.php [path-to-pagebolt-backend]
 *
 * The plugin's JSON is the only place a rule is written. The backend needs the
 * same rules to build the AI prompt, so it gets a generated copy — and refuses
 * to evaluate when the plugin's `rules_version` differs from the copy's, which
 * is what tells you to run this and deploy.
 *
 * A .ts module instead of importing the .json: no import attributes to depend
 * on in the Edge runtime, and `deno check` types it.
 */

$root    = dirname( __DIR__ );
$backend = isset( $argv[1] ) ? rtrim( $argv[1], '/' ) : dirname( $root, 5 ) . '/pagebolt-backend';
$target  = $backend . '/supabase/functions/_shared/policy-rules.ts';

$data = json_decode( file_get_contents( $root . '/compliance/policy-rules.json' ), true );
if ( ! is_array( $data ) || empty( $data['rules'] ) ) {
    fwrite( STDERR, "policy-rules.json unreadable\n" );
    exit( 1 );
}
if ( ! is_dir( dirname( $target ) ) ) {
    fwrite( STDERR, "backend not found: $backend\n" );
    exit( 1 );
}

$json = json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
$ts   = "// GENERATED from page-bolt/compliance/policy-rules.json by tests/sync-policy-rules.php.\n"
      . "// Do not edit here: change the plugin's JSON, bump its version, run the script, deploy.\n"
      . "// deno-fmt-ignore-file\n\n"
      . "export const POLICY_RULES = " . $json . " as const;\n";

file_put_contents( $target, $ts );
printf( "wrote %s (version %s, %d rules)\n", $target, $data['version'], count( $data['rules'] ) );
