<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$brandkit = get_option( 'pagebolt_brandkit', array(
    'brand_name'    => '',
    'brand_logo'    => '',
    'color_button'  => '#16a34a',
) );
?>
<div class="pagebolt-wrap">
    <div class="pagebolt-header">
        <h1>PageBolt AI</h1>
        <p class="pagebolt-subtitle">Kit da Marca</p>
    </div>

    <div class="pagebolt-card">
        <h2>Configurações Padrão da Marca</h2>
        <p>Defina as opções padrão da sua marca. Novas páginas herdarão essas configurações automaticamente.</p>

        <form class="pagebolt-form" id="pagebolt-brandkit-form">
            <div class="pagebolt-form-grid">
                <div class="pagebolt-form-group">
                    <label for="pagebolt-bk-brand-name">Nome da marca / site</label>
                    <input type="text" id="pagebolt-bk-brand-name" name="brand_name" value="<?php echo esc_attr( $brandkit['brand_name'] ); ?>" placeholder="e.g. HealthReviews">
                </div>

                <div class="pagebolt-form-group">
                    <label for="pagebolt-bk-brand-logo">Logo padrão</label>
                    <div class="pagebolt-upload-field">
                        <input type="hidden" id="pagebolt-bk-brand-logo" name="brand_logo" value="<?php echo esc_attr( $brandkit['brand_logo'] ); ?>">
                        <button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-upload-btn" data-target="pagebolt-bk-brand-logo">Enviar logo</button>
                        <span class="pagebolt-upload-preview" id="pagebolt-bk-brand-logo-preview">
                            <?php if ( $brandkit['brand_logo'] ) : ?>
                                <img src="<?php echo esc_url( $brandkit['brand_logo'] ); ?>" alt="Logo" style="max-height: 40px;">
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <div class="pagebolt-form-group">
                    <label for="pagebolt-bk-color-button">Botões e destaques</label>
                    <input type="color" id="pagebolt-bk-color-button" name="color_button" value="<?php echo esc_attr( $brandkit['color_button'] ); ?>">
                </div>
            </div>

            <div class="pagebolt-form-actions">
                <button type="submit" class="pagebolt-btn pagebolt-btn-primary">Salvar Kit da Marca</button>
            </div>
        </form>
    </div>
</div>
