<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$total_published = wp_count_posts( 'pagebolt_presell' )->publish ?? 0;
$total_draft     = wp_count_posts( 'pagebolt_presell' )->draft ?? 0;
$total_pages     = $total_published + $total_draft;
?>
<div class="pagebolt-wrap">
    <?php PageBolt_Admin::render_header( 'Painel' ); ?>

    <div class="pagebolt-stats-grid" data-reveal>
        <div class="pagebolt-stat-card">
            <span class="pagebolt-stat-number"><?php echo esc_html( $total_pages ); ?></span>
            <span class="pagebolt-stat-label">Total de Páginas</span>
        </div>
        <div class="pagebolt-stat-card">
            <span class="pagebolt-stat-number"><?php echo esc_html( $total_published ); ?></span>
            <span class="pagebolt-stat-label">Publicadas</span>
        </div>
        <div class="pagebolt-stat-card">
            <span class="pagebolt-stat-number"><?php echo esc_html( $total_draft ); ?></span>
            <span class="pagebolt-stat-label">Rascunhos</span>
        </div>
    </div>

    <div class="pagebolt-quick-actions" data-reveal>
        <h2>Ações Rápidas</h2>
        <div class="pagebolt-actions-grid">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-create' ) ); ?>" class="pagebolt-action-card">
                <span class="pagebolt-action-icon"><?php echo PageBolt_Admin::icon( 'plus', 21 ); ?></span>
                <span class="pagebolt-action-label">Criar Nova Página</span>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-pages' ) ); ?>" class="pagebolt-action-card">
                <span class="pagebolt-action-icon"><?php echo PageBolt_Admin::icon( 'layers', 21 ); ?></span>
                <span class="pagebolt-action-label">Minhas Páginas</span>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-templates' ) ); ?>" class="pagebolt-action-card">
                <span class="pagebolt-action-icon"><?php echo PageBolt_Admin::icon( 'layout', 21 ); ?></span>
                <span class="pagebolt-action-label">Templates</span>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-tracking' ) ); ?>" class="pagebolt-action-card">
                <span class="pagebolt-action-icon"><?php echo PageBolt_Admin::icon( 'target', 21 ); ?></span>
                <span class="pagebolt-action-label">Rastreamento</span>
            </a>
        </div>
    </div>
</div>
