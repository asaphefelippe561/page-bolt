<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_UTM {

    public static function get_preserved_params() {
        return array(
            'utm_source',
            'utm_medium',
            'utm_campaign',
            'utm_content',
            'utm_term',
            'gclid',
            'gbraid',
            'wbraid',
            'fbclid',
            'ttclid',
        );
    }
}
