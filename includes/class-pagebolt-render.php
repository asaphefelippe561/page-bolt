<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_Render {

    public static function init() {
        add_filter( 'template_include', array( __CLASS__, 'load_template' ) );
    }

    public static function load_template( $template ) {
        if ( is_singular( 'pagebolt_presell' ) ) {
            $post_id = get_the_ID();
            $template_type = get_post_meta( $post_id, '_pagebolt_template', true );

            $custom_template = PAGEBOLT_PLUGIN_DIR . 'public/templates/template-' . $template_type . '.php';

            if ( file_exists( $custom_template ) ) {
                return $custom_template;
            }

            return PAGEBOLT_PLUGIN_DIR . 'public/templates/template-simple.php';
        }

        return $template;
    }
}
