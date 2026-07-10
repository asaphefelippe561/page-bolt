<?php
/**
 * Plugin Name: PageBolt AI
 * Plugin URI: https://pagebolt.ai
 * Description: Create, customize and publish international presell pages in a few clicks, on your own domain.
 * Version: 1.0.0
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

define( 'PAGEBOLT_VERSION', '1.0.0' );
define( 'PAGEBOLT_PLUGIN_FILE', __FILE__ );
define( 'PAGEBOLT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PAGEBOLT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PAGEBOLT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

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
