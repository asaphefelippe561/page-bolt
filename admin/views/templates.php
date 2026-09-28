<?php
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="pagebolt-wrap">
    <div class="pagebolt-header">
        <h1>PageBolt AI</h1>
        <p class="pagebolt-subtitle">Templates</p>
    </div>

    <div class="pagebolt-templates-grid">
        <div class="pagebolt-template-card">
            <div class="pagebolt-template-preview">
                <div class="pagebolt-template-icon">&#9889;</div>
            </div>
            <h3>Presell Simples</h3>
            <p>Página rápida de aquecimento com título, benefícios e CTA. Ideal para tráfego direto.</p>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-create&template=simple' ) ); ?>" class="pagebolt-btn pagebolt-btn-primary">Usar este template</a>
        </div>

        <div class="pagebolt-template-card">
            <div class="pagebolt-template-preview">
                <div class="pagebolt-template-icon">&#127850;</div>
            </div>
            <h3>Consentimento de Cookies</h3>
            <p>Página de consentimento de cookies com opções de aceitar, recusar e gerenciar. Para conformidade com LGPD/GDPR.</p>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-create&template=cookie' ) ); ?>" class="pagebolt-btn pagebolt-btn-primary">Usar este template</a>
        </div>

        <div class="pagebolt-template-card">
            <div class="pagebolt-template-preview">
                <div class="pagebolt-template-icon">&#128274;</div>
            </div>
            <h3>Verificação de Idade</h3>
            <p>Página de verificação de idade para produtos que exigem confirmação de maioridade.</p>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-create&template=age' ) ); ?>" class="pagebolt-btn pagebolt-btn-primary">Usar este template</a>
        </div>

        <div class="pagebolt-template-card">
            <div class="pagebolt-template-preview">
                <div class="pagebolt-template-icon">&#128196;</div>
            </div>
            <h3>Presell Robusta</h3>
            <p>Página completa de aquecimento com problema, solução, benefícios, FAQ e mais. Para tráfego frio.</p>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-create&template=robust' ) ); ?>" class="pagebolt-btn pagebolt-btn-primary">Usar este template</a>
        </div>

        <div class="pagebolt-template-card">
            <div class="pagebolt-template-preview">
                <div class="pagebolt-template-icon">&#11088;</div>
            </div>
            <h3>Review / Advertorial</h3>
            <p>Página de review estilo editorial com prós, contras, comparação e veredito.</p>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-create&template=review' ) ); ?>" class="pagebolt-btn pagebolt-btn-primary">Usar este template</a>
        </div>
    </div>
</div>
