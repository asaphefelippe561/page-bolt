<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_CPT {

    public static function init() {
        add_action( 'init', array( __CLASS__, 'register_post_type' ) );
    }

    public static function register_post_type() {
        $labels = array(
            'name'               => 'Presells',
            'singular_name'      => 'Presell',
            'add_new'            => 'Add New',
            'add_new_item'       => 'Add New Presell',
            'edit_item'          => 'Edit Presell',
            'new_item'           => 'New Presell',
            'view_item'          => 'View Presell',
            'search_items'       => 'Search Presells',
            'not_found'          => 'No presells found',
            'not_found_in_trash' => 'No presells found in trash',
        );

        $args = array(
            'labels'              => $labels,
            'public'              => true,
            'publicly_queryable'  => true,
            'show_ui'             => false,
            'show_in_menu'        => false,
            'query_var'           => true,
            'rewrite'             => array( 'slug' => 'presell', 'with_front' => false ),
            'capability_type'     => 'post',
            'has_archive'         => false,
            'hierarchical'        => false,
            'supports'            => array( 'title', 'author' ),
            'show_in_rest'        => false,
        );

        register_post_type( 'pagebolt_presell', $args );
    }

    public static function get_meta_fields() {
        return array(
            '_pagebolt_template',
            '_pagebolt_affiliate_link',
            '_pagebolt_product_name',
            '_pagebolt_product_url',
            '_pagebolt_country',
            '_pagebolt_language',
            '_pagebolt_brand_name',
            '_pagebolt_brand_logo',
            '_pagebolt_color_primary',
            '_pagebolt_color_button',
            '_pagebolt_cta_text',
            '_pagebolt_main_image',
            '_pagebolt_content',
            '_pagebolt_tracking',
            '_pagebolt_utm_passthrough',
            '_pagebolt_checklist',
        );
    }

    public static function save_presell_meta( $post_id, $data ) {
        foreach ( self::get_meta_fields() as $field ) {
            $key = str_replace( '_pagebolt_', '', $field );
            if ( isset( $data[ $key ] ) ) {
                $value = $data[ $key ];
                if ( is_array( $value ) ) {
                    $value = wp_json_encode( $value );
                }
                update_post_meta( $post_id, $field, sanitize_meta_value( $field, $value ) );
            }
        }
    }

    public static function get_template_defaults( $template_type ) {
        if ( $template_type === 'simple' ) {
            return array(
                'hero' => array(
                    'title'    => 'ProDentim',
                    'subtitle' => 'Advanced Oral Probiotics for Healthy Teeth & Gums',
                    'rating'   => 5,
                ),
                'product_image' => '',
                'cta' => array(
                    'text'  => 'Click here now to access',
                    'link'  => '',
                ),
                'badges' => array(
                    array( 'line1' => 'GOOD MANUFACTURING', 'line2' => 'GMP CERTIFIED', 'line3' => 'PRACTICE' ),
                    array( 'line1' => 'MADE IN A', 'line2' => 'FDA', 'line3' => 'REGISTERED FACILITY' ),
                    array( 'line1' => '', 'line2' => '100% NATURAL', 'line3' => 'INGREDIENTS' ),
                    array( 'line1' => 'MADE IN USA', 'line2' => "\xe2\x98\x85 \xe2\x98\x85 \xe2\x98\x85", 'line3' => 'MADE IN USA' ),
                    array( 'line1' => '', 'line2' => 'GMO FREE', 'line3' => '' ),
                ),
                'footer' => array(
                    'copyright' => 'All Rights Reserved',
                ),
                'disclosure' => 'This page contains affiliate links. If you click on a link and make a purchase, we may receive a commission at no additional cost to you.',
            );
        }

        if ( $template_type === 'robust' ) {
            return array(
                'hero' => array(
                    'badge'       => 'Brand New Probiotics',
                    'headline'    => 'Specially Designed For The Health Of Your Teeth And Gums',
                    'subheadline' => 'Try ProDentim: a unique blend of 3.5 billion probiotic strains and nutrients backed by clinical research.',
                ),
                'problem' => array(
                    'label'         => 'May 2022 — New Scientific Discovery',
                    'text'          => 'A recent study put out in the Springer Nature publication found that people who have good teeth have a high population of good bacteria in the mouth.',
                    'hint'          => '(Hint — No Toothpaste or Mouthwash Involved)',
                    'detail'        => 'As it turns out, many common dental products (such as toothpaste and mouthwash) contain toxic ingredients that can destroy the microbiome in the mouth. This explains why teeth can thrive for hundreds of years outside the mouth (in fossils), while in our mouth they get ruined by something so simple as chocolate.',
                    'ref_link_text' => 'Reference Link',
                ),
                'solution' => array(
                    'banner'   => "That's why we created",
                    'headline' => "ProDentim is unlike anything you've ever tried or experienced in your life before.",
                    'text'     => "It's the only product in the world with a unique blend of 3.5 billion probiotics and nutrients, specially designed to repopulate your mouth with good bacteria.",
                    'extra'    => 'Every ProDentim you chew will support the good health of your gums and teeth.',
                ),
                'trust' => array(
                    'text'  => 'Recommended by dental professionals who trust the science behind a healthier oral microbiome.',
                    'image' => '',
                ),
                'ingredients' => array(
                    'headline'    => "Inside every ProDentim you'll find:",
                    'description' => '3.5 billion probiotics, along with 3 unique ingredients that are clinically proven to support the health of your teeth and gums.',
                    'items'       => array(
                        array( 'name' => 'Lactobacillus Paracasei', 'benefits' => array( 'Supports the health of your gums', 'Helps your sinuses stay free and open' ) ),
                        array( 'name' => 'B.lactis BL-04®', 'benefits' => array( 'Supports the balance of mouth bacteria', 'Supports respiratory tract', 'Maintains a healthy immune system' ) ),
                        array( 'name' => 'Lactobacillus Reuteri', 'benefits' => array( 'Helps with inflammation', 'Supports a healthy mouth environment' ) ),
                        array( 'name' => 'Proprietary Blend of 4 Plants and Minerals', 'benefits' => array( 'Inulin supports the good bacteria', 'Malic acid in strawberries helps maintain tooth whiteness', 'Tricalcium Phosphate supports tooth health', 'Peppermint is a natural anti-inflammatory' ) ),
                    ),
                ),
                'checklist' => array( 'Natural Formula', 'Easy To Use', 'Non-GMO', 'No Stimulants', 'Non-Habit Forming', 'Gluten Free' ),
                'bonuses' => array(
                    'headline'  => 'Order 6 Bottles and Get 3 FREE Bonuses!',
                    'rrp_label' => 'RRP',
                    'free_label' => 'FREE',
                    'items'    => array(
                        array( 'title' => 'Bad Breath Gone. One Day Detox', 'description' => 'Kickstart your ProDentim journey and enjoy fresh breath naturally with 7 unexpected spice and herb mixes from your kitchen that can do wonders.', 'original_price' => 55 ),
                        array( 'title' => 'Hollywood White Teeth at Home', 'description' => "Find out everything about the simple 10 second \"Bright Teeth\" method you can do right now. You'll also discover one little-known brushing trick that's very popular among celebrities and more!", 'original_price' => 54 ),
                        array( 'title' => 'At-Home Oral Reset', 'description' => 'Discover the 10-second mouth swish and fruit peel trick that instantly brightens teeth and erases plaque. Plus, get a powerful 3-ingredient rinse and tongue exercise that strengthens your smile.', 'original_price' => 54 ),
                    ),
                    'footer' => '<strong>Every 6 Bottles Order Gets FREE Shipping Too!</strong><br>*97% Of Customers Order 6 Bottles (Our Recommended Option)',
                ),
                'testimonials' => array(
                    'banner' => 'Real ProDentim Users. Real Life-Changing Results.',
                    'items'  => array(
                        array( 'name' => 'Sam Perkin', 'location' => 'Dallas, USA', 'headline' => 'Sam Perkin is enjoying better oral health…', 'quote' => "I've always taken such good care of my teeth but it always felt like I wasn't doing enough. Now, for the first time in decades, my teeth feel amazing.", 'rating' => 5 ),
                        array( 'name' => 'Portia Thompson', 'location' => 'Florida, USA', 'headline' => 'Portia Thompson loves her fresh breath…', 'quote' => "It's just unbelievable how much I like ProDentim. I'm so glad my dentist recommended it to me!", 'rating' => 5 ),
                        array( 'name' => 'Theo Franklin', 'location' => 'Chicago, USA', 'headline' => "Theo Franklin doesn't spend fortunes on dentists…", 'quote' => "My gums have never looked better. It feels so good to not have to worry about my teeth. I simply love it!", 'rating' => 5 ),
                    ),
                ),
                'pricing' => array(
                    'headline'       => 'Claim Your Discounted ProDentim Below While Stocks Last!',
                    'currency'       => '$',
                    'per_unit_label'  => '/bottle',
                    'supply_label'   => 'Day Supply',
                    'total_label'    => 'Total:',
                    'best_value_badge' => 'Best Value',
                    'popular_badge'  => 'Most Popular',
                    'options'  => array(
                        array( 'variant' => 'basic', 'label' => '2 BOTTLES', 'supply_days' => 60, 'price_per_unit' => 79, 'total_price' => 158, 'original_price' => 358, 'shipping' => '+ $9.99', 'image' => '', 'link' => '' ),
                        array( 'variant' => 'best-value', 'label' => '3 + 3 BOTTLES', 'supply_days' => 180, 'price_per_unit' => 49, 'total_price' => 294, 'original_price' => 1074, 'shipping' => 'FREE', 'image' => '', 'link' => '' ),
                        array( 'variant' => 'popular', 'label' => '2 + 1 BOTTLES', 'supply_days' => 90, 'price_per_unit' => 69, 'total_price' => 207, 'original_price' => 537, 'shipping' => 'FREE', 'image' => '', 'link' => '' ),
                    ),
                    'reviews_text' => 'Our customers say ★★★★★ based on 95,000 reviews!',
                ),
                'guarantee' => array(
                    'title'       => '100% Satisfaction 60-Day Money Back Guarantee',
                    'description' => "Your order today is covered by our iron-clad 60-day 100% money-back guarantee. If you are not impressed by the transformation of your gums and teeth or you don't admire your Hollywood-star smile, then at any time in the next 60 days write to us and we'll refund every single cent.",
                    'image'       => '',
                ),
                'faq' => array(
                    array( 'question' => 'How and why does ProDentim work?', 'answer' => 'ProDentim uses a unique blend of 3.5 billion probiotics and nutrients that work together to repopulate the mouth with good bacteria, supporting healthy teeth and gums from within.' ),
                    array( 'question' => 'Are there any side effects?', 'answer' => 'ProDentim is made with natural ingredients and is generally well tolerated. As with any supplement, consult your physician if you have a medical condition or are pregnant or nursing.' ),
                    array( 'question' => 'When and how should I take ProDentim?', 'answer' => 'Chew one ProDentim tablet every morning to help support the health of your teeth and gums throughout the day.' ),
                    array( 'question' => 'Can you tell me about the guarantee again?', 'answer' => 'Every order is backed by a 60-day 100% money-back guarantee. If you are not satisfied, contact us within 60 days for a full refund.' ),
                    array( 'question' => 'How can I get started?', 'answer' => 'Simply choose a package below and place your order — your ProDentim supply will be on its way shortly.' ),
                ),
                'references' => array(
                    'Booth S. Bacteria in your mouth can affect your brain. Healthline. 2019, May 5',
                    'Burhenne M. The oral microbiome & its impact on every other system in the body. Ask the Dentist. 2020, April 9',
                    'Burhenne M. How to avoid toxins in your toothpaste: 12 ingredients to ditch now. Experience Life. 2022, January 14',
                    'Schlagenhauf U, Jockel-Schneider Y. Probiotics in the management of gingivitis and periodontitis. A review. Frontiers in Dental Medicine. 2021: 2',
                    'Daniells S. Probiotic lactobacillus paracasei shows oral health benefits: Study. nutraingredients.com. 2014, September 2',
                    'Daniells S. Live or dead reuteri bacteria may offer oral health benefits: Study. nutraingredients-latam.com. 2019, December 12',
                    'Invernici MM, Salvador SL, Silva PH, et al. Effects of Bifidobacterium probiotic on the treatment of chronic periodontitis. Journal of Clinical Periodontology. 2012;45(10):1198-1210',
                    'Mu Q, Tavella VJ, Luo XM. Role of lactobacillus reuteri in human health and diseases. Frontiers in Microbiology. 2018;9',
                    'Campbell K. Oral microbiome findings challenge dentistry dogma. Nature. 2021.',
                ),
                'faq_headline'    => 'Frequently Asked Questions',
                'references_title' => 'Scientific References',
                'footer' => array(
                    'disclaimer' => 'Statements on this website have not been evaluated by the Food and Drug Administration. Products are not intended to diagnose, treat, cure or prevent any disease. If you are pregnant, nursing, taking medication, or have a medical condition, consult your physician before using our products. *For international shipping (outside of the United States), shipping fees will apply.',
                    'copyright'  => 'All Rights Reserved',
                ),
                'disclosure' => 'This page contains affiliate links. If you click on a link and make a purchase, we may receive a commission at no additional cost to you.',
            );
        }
        if ( $template_type === 'cookie' ) {
            return array(
                'consent_text'      => 'This website uses cookies to personalize content and ads, provide social media features, and analyze our traffic. By clicking "Accept", you agree to the use of cookies. For more information, visit our Cookie Policy.',
                'accept_text'       => 'Accept All Cookies',
                'decline_text'      => 'Decline',
                'manage_text'       => 'Manage Preferences',
                'cookie_policy_url' => '',
                'footer' => array(
                    'copyright' => 'All Rights Reserved',
                ),
                'disclosure' => 'This page contains affiliate links. If you click on a link and make a purchase, we may receive a commission at no additional cost to you.',
            );
        }

        if ( $template_type === 'age' ) {
            return array(
                'badge_text'        => '18+',
                'title'             => 'Age Confirmation',
                'description'       => 'This content is intended for people 18 years or older. Please confirm your age to continue browsing.',
                'confirm_text'      => 'Yes, I am 18+',
                'decline_text'      => 'No',
                'underage_message'  => 'Sorry, you must be 18 years or older to access this site.',
                'terms_text'        => 'By confirming, you agree to our Terms of Use and Privacy Policy.',
                'footer' => array(
                    'copyright' => 'All Rights Reserved',
                ),
                'disclosure' => 'This page contains affiliate links. If you click on a link and make a purchase, we may receive a commission at no additional cost to you.',
            );
        }

        return array();
    }

    public static function get_presell_meta( $post_id ) {
        $meta = array();
        foreach ( self::get_meta_fields() as $field ) {
            $key = str_replace( '_pagebolt_', '', $field );
            $value = get_post_meta( $post_id, $field, true );

            if ( in_array( $key, array( 'content', 'tracking', 'checklist' ), true ) && is_string( $value ) ) {
                $decoded = json_decode( $value, true );
                if ( json_last_error() === JSON_ERROR_NONE ) {
                    $value = $decoded;
                }
            }

            $meta[ $key ] = $value;
        }
        return $meta;
    }
}

function sanitize_meta_value( $field, $value ) {
    if ( in_array( $field, array( '_pagebolt_affiliate_link', '_pagebolt_product_url' ), true ) ) {
        return esc_url_raw( $value );
    }
    if ( $field === '_pagebolt_content' || $field === '_pagebolt_tracking' || $field === '_pagebolt_checklist' ) {
        return $value;
    }
    return sanitize_text_field( $value );
}
