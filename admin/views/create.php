<?php
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="pagebolt-wrap">
    <div class="pagebolt-header">
        <h1>PageBolt AI</h1>
        <p class="pagebolt-subtitle">Create Page</p>
    </div>

    <div class="pagebolt-create-wizard">
        <div class="pagebolt-steps-bar">
            <div class="pagebolt-step active" data-step="1">
                <span class="pagebolt-step-number">1</span>
                <span class="pagebolt-step-label">Template</span>
            </div>
            <div class="pagebolt-step" data-step="2">
                <span class="pagebolt-step-number">2</span>
                <span class="pagebolt-step-label">Offer Info</span>
            </div>
            <div class="pagebolt-step" data-step="3">
                <span class="pagebolt-step-number">3</span>
                <span class="pagebolt-step-label">Content</span>
            </div>
            <div class="pagebolt-step" data-step="4">
                <span class="pagebolt-step-number">4</span>
                <span class="pagebolt-step-label">Publish</span>
            </div>
        </div>

        <!-- Step 1: Choose Template -->
        <div class="pagebolt-step-content active" data-step="1">
            <h2>Choose a template</h2>
            <p>Select the type of page you want to create.</p>

            <div class="pagebolt-templates-grid">
                <div class="pagebolt-template-card" data-template="simple">
                    <div class="pagebolt-template-preview">
                        <div class="pagebolt-template-icon">&#9889;</div>
                    </div>
                    <h3>Simple Presell</h3>
                    <p>Quick warm-up page with headline, benefits and CTA. Best for direct traffic.</p>
                    <button type="button" class="pagebolt-btn pagebolt-btn-primary pagebolt-select-template">Use this template</button>
                </div>

                <div class="pagebolt-template-card" data-template="cookie">
                    <div class="pagebolt-template-preview">
                        <div class="pagebolt-template-icon">&#127850;</div>
                    </div>
                    <h3>Cookie Consent</h3>
                    <p>Cookie consent page with accept, decline and manage options. For GDPR compliance.</p>
                    <button type="button" class="pagebolt-btn pagebolt-btn-primary pagebolt-select-template">Use this template</button>
                </div>

                <div class="pagebolt-template-card" data-template="age">
                    <div class="pagebolt-template-preview">
                        <div class="pagebolt-template-icon">&#128274;</div>
                    </div>
                    <h3>Age Verification</h3>
                    <p>Age gate page for products that require age confirmation before access.</p>
                    <button type="button" class="pagebolt-btn pagebolt-btn-primary pagebolt-select-template">Use this template</button>
                </div>

                <div class="pagebolt-template-card" data-template="robust">
                    <div class="pagebolt-template-preview">
                        <div class="pagebolt-template-icon">&#128196;</div>
                    </div>
                    <h3>Robust Presell</h3>
                    <p>Full warm-up page with problem, solution, benefits, FAQ and more. For cold traffic.</p>
                    <button type="button" class="pagebolt-btn pagebolt-btn-primary pagebolt-select-template">Use this template</button>
                </div>

                <div class="pagebolt-template-card" data-template="review">
                    <div class="pagebolt-template-preview">
                        <div class="pagebolt-template-icon">&#11088;</div>
                    </div>
                    <h3>Review / Advertorial</h3>
                    <p>Editorial-style review page with pros, cons, comparison and verdict.</p>
                    <button type="button" class="pagebolt-btn pagebolt-btn-primary pagebolt-select-template">Use this template</button>
                </div>
            </div>
        </div>

        <!-- Step 2: Offer Info -->
        <div class="pagebolt-step-content" data-step="2">
            <h2>Offer information</h2>
            <p>Enter your product details and affiliate link.</p>

            <form class="pagebolt-form" id="pagebolt-offer-form">
                <div class="pagebolt-form-highlight">
                    <label for="pagebolt-affiliate-link">Paste your affiliate link</label>
                    <input type="url" id="pagebolt-affiliate-link" name="affiliate_link" placeholder="https://your-affiliate-link.com/..." required>
                </div>

                <div class="pagebolt-form-grid">
                    <div class="pagebolt-form-group">
                        <label for="pagebolt-product-name">Product name</label>
                        <input type="text" id="pagebolt-product-name" name="product_name" placeholder="e.g. Keto Burn Pro" required>
                    </div>

                    <div class="pagebolt-form-group">
                        <label for="pagebolt-product-url">Official product URL <span class="pagebolt-optional">(optional)</span></label>
                        <input type="url" id="pagebolt-product-url" name="product_url" placeholder="https://official-product-page.com">
                    </div>

                    <div class="pagebolt-form-group">
                        <label for="pagebolt-country">Country</label>
                        <select id="pagebolt-country" name="country">
                            <option value="US">United States</option>
                            <option value="GB">United Kingdom</option>
                            <option value="CA">Canada</option>
                            <option value="AU">Australia</option>
                            <option value="BR">Brazil</option>
                            <option value="MX">Mexico</option>
                            <option value="ES">Spain</option>
                            <option value="AR">Argentina</option>
                            <option value="CO">Colombia</option>
                            <option value="CL">Chile</option>
                            <option value="PT">Portugal</option>
                            <option value="DE">Germany</option>
                            <option value="FR">France</option>
                            <option value="IT">Italy</option>
                        </select>
                    </div>

                    <div class="pagebolt-form-group">
                        <label for="pagebolt-language">Language</label>
                        <select id="pagebolt-language" name="language">
                            <option value="en">English</option>
                            <option value="es">Spanish</option>
                            <option value="pt">Portuguese</option>
                        </select>
                    </div>

                    <div class="pagebolt-form-group">
                        <label for="pagebolt-brand-name">Brand / site name</label>
                        <input type="text" id="pagebolt-brand-name" name="brand_name" placeholder="e.g. HealthReviews">
                    </div>

                    <div class="pagebolt-form-group">
                        <label for="pagebolt-brand-logo">Logo <span class="pagebolt-optional">(optional)</span></label>
                        <div class="pagebolt-upload-field">
                            <input type="hidden" id="pagebolt-brand-logo" name="brand_logo" value="">
                            <button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-upload-btn" data-target="pagebolt-brand-logo">Upload logo</button>
                            <span class="pagebolt-upload-preview" id="pagebolt-brand-logo-preview"></span>
                        </div>
                    </div>

                    <div class="pagebolt-form-group">
                        <label for="pagebolt-color-primary">Primary color <span class="pagebolt-optional">(optional)</span></label>
                        <input type="color" id="pagebolt-color-primary" name="color_primary" value="#2563eb">
                    </div>

                    <div class="pagebolt-form-group">
                        <label for="pagebolt-color-button">Button color <span class="pagebolt-optional">(optional)</span></label>
                        <input type="color" id="pagebolt-color-button" name="color_button" value="#16a34a">
                    </div>
                </div>

                <div class="pagebolt-form-actions">
                    <button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-prev-step">Back</button>
                    <button type="button" class="pagebolt-btn pagebolt-btn-primary pagebolt-next-step">Next</button>
                </div>
            </form>
        </div>

        <!-- Step 3: Content -->
        <div class="pagebolt-step-content" data-step="3">
            <h2>Content &amp; review</h2>
            <p>Fill in or edit the content for your page.</p>

            <div id="pagebolt-content-fields">
                <!-- Fields are dynamically injected by JS based on template type -->
            </div>

            <div class="pagebolt-form-actions">
                <button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-prev-step">Back</button>
                <button type="button" class="pagebolt-btn pagebolt-btn-primary pagebolt-next-step">Next</button>
            </div>
        </div>

        <!-- Step 4: Publish -->
        <div class="pagebolt-step-content" data-step="4">
            <h2>Review &amp; publish</h2>

            <div class="pagebolt-form-grid">
                <div class="pagebolt-form-group pagebolt-form-group-full">
                    <label for="pagebolt-slug">Page URL slug</label>
                    <div class="pagebolt-slug-field">
                        <span class="pagebolt-slug-prefix"><?php echo esc_html( home_url( '/' ) ); ?>presell/</span>
                        <input type="text" id="pagebolt-slug" name="slug" placeholder="my-product-review">
                    </div>
                </div>

                <div class="pagebolt-form-group pagebolt-form-group-full">
                    <label>CTA text</label>
                    <input type="text" id="pagebolt-cta-text" name="cta_text" placeholder="e.g. Get It Now, Buy Now, Learn More">
                </div>

                <div class="pagebolt-form-group pagebolt-form-group-full">
                    <label>Main image <span class="pagebolt-optional">(optional)</span></label>
                    <div class="pagebolt-upload-field">
                        <input type="hidden" id="pagebolt-main-image" name="main_image" value="">
                        <button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-upload-btn" data-target="pagebolt-main-image">Upload image</button>
                        <span class="pagebolt-upload-preview" id="pagebolt-main-image-preview"></span>
                    </div>
                </div>
            </div>

            <div class="pagebolt-checklist" id="pagebolt-checklist">
                <h3>Pre-publish checklist</h3>
                <ul>
                    <li id="check-affiliate-link"><span class="pagebolt-check-icon">&#10060;</span> Affiliate link configured</li>
                    <li id="check-cta"><span class="pagebolt-check-icon">&#10060;</span> CTA configured</li>
                    <li id="check-responsive"><span class="pagebolt-check-icon">&#9989;</span> Responsive page</li>
                    <li id="check-disclosure"><span class="pagebolt-check-icon">&#10060;</span> Affiliate disclosure inserted</li>
                </ul>
            </div>

            <div class="pagebolt-form-actions">
                <button type="button" class="pagebolt-btn pagebolt-btn-secondary pagebolt-prev-step">Back</button>
                <button type="button" class="pagebolt-btn pagebolt-btn-secondary" id="pagebolt-save-draft">Save Draft</button>
                <button type="button" class="pagebolt-btn pagebolt-btn-primary" id="pagebolt-publish">Publish Page</button>
            </div>
        </div>
    </div>
</div>
