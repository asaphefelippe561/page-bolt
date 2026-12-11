<?php
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="pagebolt-wrap">
    <?php PageBolt_Admin::render_header( 'Templates' ); ?>

    <div class="pagebolt-templates-grid" data-reveal>
        <?php foreach ( PageBolt_Admin::templates_catalog() as $key => $template ) : ?>
            <div class="pagebolt-template-card">
                <div class="pagebolt-template-preview">
                    <div class="pagebolt-template-icon"><?php echo PageBolt_Admin::icon( $template['icon'], 22 ); ?></div>
                </div>
                <h3><?php echo esc_html( $template['name'] ); ?></h3>
                <p><?php echo esc_html( $template['description'] ); ?></p>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-create&template=' . $key ) ); ?>" class="pagebolt-btn pagebolt-btn-primary">Usar este template</a>
            </div>
        <?php endforeach; ?>
    </div>
</div>
