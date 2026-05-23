<?php
/**
 * Candy Box Builder shortcode template.
 *
 * @var int $product_id
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>

<div class="candy-box-app-container <?php echo is_rtl() ? 'candy-rtl' : 'candy-ltr'; ?>" id="candy-box-builder-wrapper" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
    <div class="candy-glow-bg"></div>

    <form method="post" id="candy-box-builder-form">
        <?php wp_nonce_field( 'cbb_add_to_cart', 'cbb_nonce' ); ?>
        <input type="hidden" name="cbb_action" value="add_to_cart">
        <input type="hidden" name="cbb_composition" id="candy-box-hidden-composition" value="">
        <input type="hidden" name="cbb_target_budget" id="candy-box-hidden-target-budget" value="">

        <header class="candy-app-header">
            <div class="candy-logo">
                <span class="candy-logo-icon" aria-hidden="true">CS</span>
                <h1 id="cbb-brand-title"></h1>
            </div>
            <p class="candy-subtitle" id="cbb-subtitle"></p>
        </header>

        <div class="candy-builder-layout">
            <section class="candy-config-panel candy-card">
                <div class="candy-card-header">
                    <h2 id="cbb-choose-title"></h2>
                    <p class="candy-desc" id="cbb-choose-description"></p>
                </div>

                <div class="candy-budget-selector">
                    <label id="cbb-goal-label"></label>
                    <div class="candy-budget-options" id="candy-budget-options"></div>
                    <div id="candy-budget-progress-container" class="candy-budget-progress-container candy-hidden">
                        <div class="candy-progress-labels">
                            <span><span id="cbb-allocated-label"></span>: <strong id="candy-allocated-budget">0</strong></span>
                            <span><span id="cbb-limit-label"></span>: <strong id="candy-limit-budget">0</strong></span>
                        </div>
                        <div class="candy-progress-bar-bg">
                            <div id="candy-budget-progress-bar" class="candy-progress-bar-fill" style="width: 0%;"></div>
                        </div>
                    </div>
                </div>

                <div class="candy-items-list" id="candy-list-container"></div>
            </section>

            <section class="candy-summary-panel">
                <div class="candy-jar-card candy-card">
                    <h2 id="cbb-jar-title"></h2>
                    <div class="candy-jar-container">
                        <div class="candy-glass-jar">
                            <div class="candy-jar-lid"></div>
                            <div class="candy-jar-neck"></div>
                            <div class="candy-jar-body">
                                <div class="candy-jar-content" id="candy-jar-contents-layers">
                                    <div class="candy-empty-jar-msg" id="candy-empty-jar-message"></div>
                                </div>
                            </div>
                            <div class="candy-jar-reflection"></div>
                        </div>
                    </div>
                </div>

                <div class="candy-stats-card candy-card">
                    <h2 id="cbb-summary-title"></h2>
                    <div class="candy-stats-grid">
                        <div class="candy-stat-item">
                            <span class="candy-stat-label" id="cbb-total-price-label"></span>
                            <span class="candy-stat-value" id="candy-total-price-val">0</span>
                            <span class="candy-stat-unit" id="cbb-currency-unit"></span>
                        </div>
                        <div class="candy-stat-item">
                            <span class="candy-stat-label" id="cbb-total-weight-label"></span>
                            <span class="candy-stat-value" id="candy-total-weight-val">0.0</span>
                            <span class="candy-stat-unit" id="cbb-weight-unit"></span>
                        </div>
                    </div>

                    <button type="submit" class="candy-btn candy-btn-primary candy-btn-add-cart" id="candy-btn-add-to-cart" disabled></button>
                </div>
            </section>
        </div>
    </form>
</div>
