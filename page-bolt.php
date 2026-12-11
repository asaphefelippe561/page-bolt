<?php
/**
 * Plugin Name: PageBolt AI
 * Plugin URI: https://pagebolt.ai
 * Description: Crie, personalize e publique páginas de presell internacionais com poucos cliques, no seu próprio domínio.
 * Version: 1.7.5
 * Author: PageBolt
 * Author URI: https://pagebolt.ai
 * Text Domain: page-bolt
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PAGEBOLT_VERSION', '1.7.9' );
define( 'PAGEBOLT_PLUGIN_FILE', __FILE__ );
define( 'PAGEBOLT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PAGEBOLT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PAGEBOLT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Licensing backend (Supabase Edge Functions). Only the public base URL and the
// product slug live in the plugin — never the anon/service_role keys. The
// functions run with verify_jwt=false and need no apikey header, so no secret
// is ever shipped to the client (PLG-10). Overridable via wp-config for staging.
if ( ! defined( 'PAGEBOLT_LICENSE_API_BASE' ) ) {
    define( 'PAGEBOLT_LICENSE_API_BASE', 'https://pwqxkmjcfmskuiciyobx.functions.supabase.co' );
}
if ( ! defined( 'PAGEBOLT_PRODUCT_SLUG' ) ) {
    define( 'PAGEBOLT_PRODUCT_SLUG', 'pagebolt-ai' );
}

// AI generation (AI-06 / AI-07) runs on the same Edge Function host as the
// license endpoints. Kept as its own constant so a staging backend can be
// pointed at independently from wp-config.
if ( ! defined( 'PAGEBOLT_AI_API_BASE' ) ) {
    define( 'PAGEBOLT_AI_API_BASE', PAGEBOLT_LICENSE_API_BASE );
}

// Jina Reader API key for rendering JS-only pages (Svelte, React, Framer).
// The free tier gives 1M tokens/month. Overridable via wp-config.
if ( ! defined( 'PAGEBOLT_JINA_API_KEY' ) ) {
    define( 'PAGEBOLT_JINA_API_KEY', 'jina_4fe7bfbd047c453abc16ea5dbcf0cc82p0gbGjcogrff_tJ_sSkBXvLOsOeh' );
}

require_once PAGEBOLT_PLUGIN_DIR . 'includes/class-pagebolt.php';

function pagebolt_activate() {
    PageBolt::activate();
}

function pagebolt_deactivate() {
    PageBolt::deactivate();
}

register_activation_hook( __FILE__, 'pagebolt_activate' );
register_deactivation_hook( __FILE__, 'pagebolt_deactivate' );

function pagebolt_init() {
    return PageBolt::instance();
}

pagebolt_init();
