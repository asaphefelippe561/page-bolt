<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PageBolt_Ajax {

    public static function init() {
        add_action( 'wp_ajax_pagebolt_save_presell', array( __CLASS__, 'save_presell' ) );
        add_action( 'wp_ajax_pagebolt_delete_presell', array( __CLASS__, 'delete_presell' ) );
        add_action( 'wp_ajax_pagebolt_duplicate_presell', array( __CLASS__, 'duplicate_presell' ) );
        add_action( 'wp_ajax_pagebolt_update_link', array( __CLASS__, 'update_link' ) );
        add_action( 'wp_ajax_pagebolt_toggle_status', array( __CLASS__, 'toggle_status' ) );
        add_action( 'wp_ajax_pagebolt_get_presell', array( __CLASS__, 'get_presell' ) );
    }

    private static function verify_request() {
        if ( ! check_ajax_referer( 'pagebolt_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => 'Token de segurança inválido.' ), 403 );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Permissão negada.' ), 403 );
        }
    }

    public static function save_presell() {
        self::verify_request();

        // PLG-07 restricted mode: block creating/publishing presells when the
        // license is inactive. Non-destructive — existing pages are untouched.
        if ( ! PageBolt_License::can_use_premium() ) {
            wp_send_json_error( array(
                'message'    => 'Licença inativa. Ative sua licença do PageBolt AI para salvar ou publicar páginas.',
                'restricted' => true,
            ), 403 );
        }

        $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
        $status  = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : 'draft';

        if ( ! in_array( $status, array( 'draft', 'publish' ), true ) ) {
            $status = 'draft';
        }

        $post_data = array(
            'post_type'   => 'pagebolt_presell',
            'post_status' => $status,
            'post_title'  => sanitize_text_field( $_POST['product_name'] ?? 'Presell sem título' ),
            'post_name'   => sanitize_title( $_POST['slug'] ?? '' ),
        );

        if ( $post_id > 0 ) {
            $post_data['ID'] = $post_id;
            $result = wp_update_post( $post_data, true );
        } else {
            $result = wp_insert_post( $post_data, true );
        }

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        $post_id = $result;

        $meta_fields = array(
            'template'        => sanitize_text_field( $_POST['template'] ?? 'simple' ),
            'affiliate_link'  => esc_url_raw( $_POST['affiliate_link'] ?? '' ),
            'product_name'    => sanitize_text_field( $_POST['product_name'] ?? '' ),
            'product_url'     => esc_url_raw( $_POST['product_url'] ?? '' ),
            'country'         => sanitize_text_field( $_POST['country'] ?? '' ),
            'language'        => sanitize_text_field( $_POST['language'] ?? 'en' ),
            'brand_name'      => sanitize_text_field( $_POST['brand_name'] ?? '' ),
            'brand_logo'      => esc_url_raw( $_POST['brand_logo'] ?? '' ),
            'favicon'         => esc_url_raw( $_POST['favicon'] ?? '' ),
            'color_button'    => sanitize_hex_color( $_POST['color_button'] ?? '#16a34a' ),
            'color_background' => sanitize_hex_color( $_POST['color_background'] ?? '#ffffff' ),
            'color_text'       => sanitize_hex_color( $_POST['color_text'] ?? '#1f2937' ),
            'color_button_text' => sanitize_hex_color( $_POST['color_button_text'] ?? '#ffffff' ),
            'cta_text'        => sanitize_text_field( $_POST['cta_text'] ?? '' ),
            'main_image'      => esc_url_raw( $_POST['main_image'] ?? '' ),
            'utm_passthrough' => sanitize_text_field( $_POST['utm_passthrough'] ?? 'on' ),
        );

        foreach ( $meta_fields as $key => $value ) {
            update_post_meta( $post_id, '_pagebolt_' . $key, $value );
        }

        // Compliance niche: only a known value is stored; anything else is
        // dropped rather than guessed (the default niche then applies).
        if ( isset( $_POST['niche'] ) && class_exists( 'PageBolt_Compliance_Rules' ) ) {
            $niche = sanitize_key( wp_unslash( $_POST['niche'] ) );
            if ( in_array( $niche, PageBolt_Compliance_Rules::load()->niches(), true ) ) {
                update_post_meta( $post_id, '_pagebolt_niche', $niche );
            } elseif ( '' === $niche ) {
                delete_post_meta( $post_id, '_pagebolt_niche' );
            }
        }

        // Phase 6: what the compliance pass changed in the generated copy
        // (shown in the editor as "origem → trocado por"), and the hashes of
        // the page it was imported from (rule IO-004, copied content).
        if ( class_exists( 'PageBolt_Compliance' ) && PageBolt_Compliance::enabled() ) {
            if ( isset( $_POST['compliance_changes'] ) ) {
                $changes = json_decode( wp_unslash( $_POST['compliance_changes'] ), true );
                if ( is_array( $changes ) ) {
                    update_post_meta( $post_id, '_pagebolt_compliance_changes', PageBolt_Compliance::clean_changes( $changes ) );
                }
            }
            $shingles_key = 'pagebolt_src_shingles_' . get_current_user_id();
            $shingles     = get_transient( $shingles_key );
            if ( is_array( $shingles ) && $shingles && 'ai' === ( $_POST['content_source'] ?? '' ) ) {
                update_post_meta( $post_id, '_pagebolt_source_shingles', array_map( 'intval', $shingles ) );
                delete_transient( $shingles_key );
            }
        }

        // Which merge base the templates use at render time: 'ai' pages start
        // from a blank skeleton so no sample copy can reach them, hand-built
        // ones keep the sample defaults. See pagebolt_merge_content().
        if ( isset( $_POST['content_source'] ) ) {
            $source = 'ai' === sanitize_text_field( wp_unslash( $_POST['content_source'] ) ) ? 'ai' : 'manual';
            update_post_meta( $post_id, '_pagebolt_content_source', $source );
        }

        if ( isset( $_POST['content'] ) ) {
            $content = $_POST['content'];
            if ( is_string( $content ) ) {
                $content = json_decode( stripslashes( $content ), true );
            }
            if ( is_array( $content ) ) {
                update_post_meta( $post_id, '_pagebolt_content', wp_slash( wp_json_encode( $content ) ) );
            }
        }

        // Custom scripts (head/body). Storing raw markup is the point of the
        // feature, so it is gated on unfiltered_html — the same capability
        // WordPress requires to put a <script> in a post.
        if ( current_user_can( 'unfiltered_html' ) ) {
            foreach ( array( 'custom_script_head', 'custom_script_body' ) as $script_field ) {
                if ( isset( $_POST[ $script_field ] ) ) {
                    update_post_meta(
                        $post_id,
                        '_pagebolt_' . $script_field,
                        wp_slash( wp_unslash( $_POST[ $script_field ] ) )
                    );
                }
            }
        }

        if ( isset( $_POST['tracking'] ) ) {
            $tracking = $_POST['tracking'];
            if ( is_string( $tracking ) ) {
                $tracking = json_decode( stripslashes( $tracking ), true );
            }
            if ( is_array( $tracking ) ) {
                update_post_meta( $post_id, '_pagebolt_tracking', wp_slash( wp_json_encode( $tracking ) ) );
            }
        }

        wp_send_json_success( array(
            'post_id'   => $post_id,
            'permalink' => get_permalink( $post_id ),
            'message'   => $status === 'publish' ? 'Página publicada!' : 'Rascunho salvo!',
        ) );
    }

    public static function delete_presell() {
        self::verify_request();

        $post_id = absint( $_POST['post_id'] ?? 0 );
        if ( ! $post_id || get_post_type( $post_id ) !== 'pagebolt_presell' ) {
            wp_send_json_error( array( 'message' => 'Presell inválido.' ) );
        }

        wp_trash_post( $post_id );
        wp_send_json_success( array( 'message' => 'Página excluída.' ) );
    }

    public static function duplicate_presell() {
        self::verify_request();

        $post_id = absint( $_POST['post_id'] ?? 0 );
        if ( ! $post_id || get_post_type( $post_id ) !== 'pagebolt_presell' ) {
            wp_send_json_error( array( 'message' => 'Presell inválido.' ) );
        }

        $original = get_post( $post_id );
        $meta = PageBolt_CPT::get_presell_meta( $post_id );

        $new_post = array(
            'post_type'   => 'pagebolt_presell',
            'post_status' => 'draft',
            'post_title'  => sanitize_text_field( $_POST['product_name'] ?? $original->post_title . ' (Cópia)' ),
            'post_name'   => sanitize_title( $_POST['slug'] ?? '' ),
        );

        $new_id = wp_insert_post( $new_post, true );
        if ( is_wp_error( $new_id ) ) {
            wp_send_json_error( array( 'message' => $new_id->get_error_message() ) );
        }

        foreach ( PageBolt_CPT::get_meta_fields() as $field ) {
            $value = get_post_meta( $post_id, $field, true );
            if ( $value !== '' ) {
                // update_post_meta() unslashes what it receives, so any field
                // that can legitimately contain backslashes (JSON blobs, raw
                // script markup) has to be re-slashed or it gets corrupted.
                $raw_fields = array(
                    '_pagebolt_content',
                    '_pagebolt_tracking',
                    '_pagebolt_custom_script_head',
                    '_pagebolt_custom_script_body',
                );
                $save_value = in_array( $field, $raw_fields, true )
                    ? wp_slash( $value )
                    : $value;
                update_post_meta( $new_id, $field, $save_value );
            }
        }

        if ( ! empty( $_POST['affiliate_link'] ) ) {
            update_post_meta( $new_id, '_pagebolt_affiliate_link', esc_url_raw( $_POST['affiliate_link'] ) );
        }
        if ( ! empty( $_POST['product_name'] ) ) {
            update_post_meta( $new_id, '_pagebolt_product_name', sanitize_text_field( $_POST['product_name'] ) );
        }
        if ( ! empty( $_POST['language'] ) ) {
            update_post_meta( $new_id, '_pagebolt_language', sanitize_text_field( $_POST['language'] ) );
        }
        if ( ! empty( $_POST['country'] ) ) {
            update_post_meta( $new_id, '_pagebolt_country', sanitize_text_field( $_POST['country'] ) );
        }

        wp_send_json_success( array(
            'post_id' => $new_id,
            'message' => 'Página duplicada!',
        ) );
    }

    public static function update_link() {
        self::verify_request();

        $post_id = absint( $_POST['post_id'] ?? 0 );
        $new_link = esc_url_raw( $_POST['affiliate_link'] ?? '' );

        if ( ! $post_id || get_post_type( $post_id ) !== 'pagebolt_presell' ) {
            wp_send_json_error( array( 'message' => 'Presell inválido.' ) );
        }

        update_post_meta( $post_id, '_pagebolt_affiliate_link', $new_link );
        wp_send_json_success( array( 'message' => 'Link de afiliado atualizado!' ) );
    }

    public static function toggle_status() {
        self::verify_request();

        $post_id = absint( $_POST['post_id'] ?? 0 );
        if ( ! $post_id || get_post_type( $post_id ) !== 'pagebolt_presell' ) {
            wp_send_json_error( array( 'message' => 'Presell inválido.' ) );
        }

        $current = get_post_status( $post_id );
        $new_status = $current === 'publish' ? 'draft' : 'publish';

        wp_update_post( array(
            'ID'          => $post_id,
            'post_status' => $new_status,
        ) );

        wp_send_json_success( array(
            'status'  => $new_status,
            'message' => $new_status === 'publish' ? 'Página publicada!' : 'Página despublicada.',
        ) );
    }

    public static function get_presell() {
        self::verify_request();

        $post_id = absint( $_GET['post_id'] ?? $_POST['post_id'] ?? 0 );
        if ( ! $post_id || get_post_type( $post_id ) !== 'pagebolt_presell' ) {
            wp_send_json_error( array( 'message' => 'Presell inválido.' ) );
        }

        $post = get_post( $post_id );
        $meta = PageBolt_CPT::get_presell_meta( $post_id );

        wp_send_json_success( array(
            'post_id'        => $post_id,
            'status'         => $post->post_status,
            'slug'           => $post->post_name,
            'template'       => $meta['template'] ?: 'simple',
            'affiliate_link' => $meta['affiliate_link'],
            'product_name'   => $meta['product_name'],
            'product_url'    => $meta['product_url'],
            'country'        => $meta['country'],
            'language'       => $meta['language'],
            'brand_name'     => $meta['brand_name'],
            'brand_logo'     => $meta['brand_logo'],
            'favicon'        => $meta['favicon'],
            'color_button'   => $meta['color_button'],
            'color_background' => $meta['color_background'],
            'color_text'       => $meta['color_text'],
            'color_button_text' => $meta['color_button_text'],
            'cta_text'       => $meta['cta_text'],
            'main_image'     => $meta['main_image'],
            'utm_passthrough' => $meta['utm_passthrough'],
            'content'        => $meta['content'],
            'content_source' => $meta['content_source'],
            'niche'          => $meta['niche'],
            'compliance_changes' => class_exists( 'PageBolt_Compliance' ) && PageBolt_Compliance::enabled()
                ? ( get_post_meta( $post_id, '_pagebolt_compliance_changes', true ) ?: null )
                : null,
            // Last compliance report, so the editor shows it on load.
            'compliance_report' => class_exists( 'PageBolt_Compliance' ) && PageBolt_Compliance::enabled()
                ? ( get_post_meta( $post_id, '_pagebolt_compliance_report', true ) ?: null )
                : null,
            // Only returned to users who could have written them in the first
            // place — the wizard hides the fields for everyone else.
            'custom_script_head' => current_user_can( 'unfiltered_html' ) ? $meta['custom_script_head'] : '',
            'custom_script_body' => current_user_can( 'unfiltered_html' ) ? $meta['custom_script_body'] : '',
        ) );
    }
}
