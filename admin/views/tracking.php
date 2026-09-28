<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$tracking = PageBolt_Tracking::get_global_tracking();
?>
<div class="pagebolt-wrap">
    <div class="pagebolt-header">
        <h1>PageBolt AI</h1>
        <p class="pagebolt-subtitle">Rastreamento</p>
    </div>

    <div class="pagebolt-card">
        <h2>IDs de Rastreamento Globais</h2>
        <p>Insira seus IDs de rastreamento abaixo. Eles serão aplicados a todas as suas páginas publicadas.</p>

        <form class="pagebolt-form" id="pagebolt-tracking-form">
            <div class="pagebolt-form-grid">
                <div class="pagebolt-form-group">
                    <label for="pagebolt-meta-pixel">Meta Pixel ID</label>
                    <input type="text" id="pagebolt-meta-pixel" name="meta_pixel_id" value="<?php echo esc_attr( $tracking['meta_pixel_id'] ); ?>" placeholder="e.g. 123456789012345">
                </div>

                <div class="pagebolt-form-group">
                    <label for="pagebolt-gtm">Google Tag Manager ID</label>
                    <input type="text" id="pagebolt-gtm" name="gtm_id" value="<?php echo esc_attr( $tracking['gtm_id'] ); ?>" placeholder="e.g. GTM-XXXXXXX">
                </div>

                <div class="pagebolt-form-group">
                    <label for="pagebolt-gads">Google Ads Conversion ID</label>
                    <input type="text" id="pagebolt-gads" name="gads_id" value="<?php echo esc_attr( $tracking['gads_id'] ); ?>" placeholder="e.g. AW-123456789">
                </div>

                <div class="pagebolt-form-group">
                    <label for="pagebolt-ga4">GA4 Measurement ID</label>
                    <input type="text" id="pagebolt-ga4" name="ga4_id" value="<?php echo esc_attr( $tracking['ga4_id'] ); ?>" placeholder="e.g. G-XXXXXXXXXX">
                </div>

                <div class="pagebolt-form-group">
                    <label for="pagebolt-tiktok">TikTok Pixel ID</label>
                    <input type="text" id="pagebolt-tiktok" name="tiktok_pixel_id" value="<?php echo esc_attr( $tracking['tiktok_pixel_id'] ); ?>" placeholder="e.g. CXXXXXXXXXXXXXXXXX">
                </div>
            </div>

            <div class="pagebolt-form-actions">
                <button type="submit" class="pagebolt-btn pagebolt-btn-primary">Salvar Configurações de Rastreamento</button>
            </div>
        </form>
    </div>
</div>
