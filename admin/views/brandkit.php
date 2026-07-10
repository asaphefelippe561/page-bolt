<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$brandkit = get_option( 'pagebolt_brandkit', array(
    'brand_name'    => '',
    'brand_logo'    => '',
    'color_primary' => '#2563eb',
    'color_button'  => '#16a34a',
) );
?>
<div class="pagebolt-wrap">
    <div class="pagebolt-header">
        <h1>PageBolt AI</h1>
        <p class="pagebolt-subtitle">Brand Kit</p>
    </div>

    <div class="pagebolt-card">
        <h2>Default Brand Settings</h2>
        <p>Set your default brand options. New pages will inherit these settings automatically.</p>

        <form class="pagebolt-form" id="pagebolt-brandkit-form">
            <div class="pagebolt-form-grid">
                <div class="pagebolt-form-group">
                    <label for="pagebolt-bk-brand-name">Brand / site name</label>
                    <input type="text" id="pagebolt-bk-brand-name" name="brand_name" value="<?php echo esc_attr( $brandkit['brand_name'] ); ?>" placeholder="e.g. HealthReviews">
                </div>

                <div class="pagebolt-form-group">
                    <label for="pagebolt-bk-brand-logo">Default logo</label>
                    <div class="pagebolt-upload-field">
                        <input type="hidden" id="pagebolt-bk-brand-logo" name="brand_logo" value="<?php echo esc_attr( $brandkit['brand_logo'] ); ?>">
                        <button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-upload-btn" data-target="pagebolt-bk-brand-logo">Upload logo</button>
                        <span class="pagebolt-upload-preview" id="pagebolt-bk-brand-logo-preview">
                            <?php if ( $brandkit['brand_logo'] ) : ?>
                                <img src="<?php echo esc_url( $brandkit['brand_logo'] ); ?>" alt="Logo" style="max-height: 40px;">
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <div class="pagebolt-form-group">
                    <label for="pagebolt-bk-color-primary">Primary color</label>
                    <input type="color" id="pagebolt-bk-color-primary" name="color_primary" value="<?php echo esc_attr( $brandkit['color_primary'] ); ?>">
                </div>

                <div class="pagebolt-form-group">
                    <label for="pagebolt-bk-color-button">Button color</label>
                    <input type="color" id="pagebolt-bk-color-button" name="color_button" value="<?php echo esc_attr( $brandkit['color_button'] ); ?>">
                </div>
            </div>

            <div class="pagebolt-form-actions">
                <button type="submit" class="pagebolt-btn pagebolt-btn-primary">Save Brand Kit</button>
            </div>
        </form>
    </div>
</div>
