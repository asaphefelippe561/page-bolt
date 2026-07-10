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
            <h3>Simple Presell</h3>
            <p>Quick warm-up page with headline, benefits and CTA. Best for direct traffic.</p>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-create&template=simple' ) ); ?>" class="pagebolt-btn pagebolt-btn-primary">Use this template</a>
        </div>

        <div class="pagebolt-template-card">
            <div class="pagebolt-template-preview">
                <div class="pagebolt-template-icon">&#127850;</div>
            </div>
            <h3>Cookie Consent</h3>
            <p>Cookie consent page with accept, decline and manage options. For GDPR compliance.</p>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-create&template=cookie' ) ); ?>" class="pagebolt-btn pagebolt-btn-primary">Use this template</a>
        </div>

        <div class="pagebolt-template-card">
            <div class="pagebolt-template-preview">
                <div class="pagebolt-template-icon">&#128274;</div>
            </div>
            <h3>Age Verification</h3>
            <p>Age gate page for products that require age confirmation before access.</p>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-create&template=age' ) ); ?>" class="pagebolt-btn pagebolt-btn-primary">Use this template</a>
        </div>

        <div class="pagebolt-template-card">
            <div class="pagebolt-template-preview">
                <div class="pagebolt-template-icon">&#128196;</div>
            </div>
            <h3>Robust Presell</h3>
            <p>Full warm-up page with problem, solution, benefits, FAQ and more. For cold traffic.</p>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-create&template=robust' ) ); ?>" class="pagebolt-btn pagebolt-btn-primary">Use this template</a>
        </div>

        <div class="pagebolt-template-card">
            <div class="pagebolt-template-preview">
                <div class="pagebolt-template-icon">&#11088;</div>
            </div>
            <h3>Review / Advertorial</h3>
            <p>Editorial-style review page with pros, cons, comparison and verdict.</p>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-create&template=review' ) ); ?>" class="pagebolt-btn pagebolt-btn-primary">Use this template</a>
        </div>
    </div>
</div>
