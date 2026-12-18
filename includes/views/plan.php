<?php
/**
 * Plan page, laid out like the Plan page of the Pro app (Jewelith central app):
 * Free and Paid plan cards, the "Better Than Generic 3D Configurators" card, and the Core Features table.
 *
 * Included from KIJS_Admin::render_plan_page(); its variables are local to that method.
 * The store is on the Free plan. Paid plans are set up by the Keyideas team, so the plan buttons
 * open the Pro page. The Yearly / Monthly switch is handled by assets/kijs-plan.js.
 */
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template included from inside a method; its variables are local scope.
if (!defined('ABSPATH')) exit;

$kijs_free_points = [
    __('Try All Configurators', 'keyideas-jewelry-configurator'),
    __('Customize Designs in 3D', 'keyideas-jewelry-configurator'),
    __('Access the Full Component Library', 'keyideas-jewelry-configurator'),
    __('Multilingual & Multi-Currency Support', 'keyideas-jewelry-configurator'),
    __('No Credit Card Required', 'keyideas-jewelry-configurator'),
];

// Premium is priced per configurator: each one is listed with its own price.
$kijs_paid_configurators = [
    ['label' => __('Ring Configurator', 'keyideas-jewelry-configurator'), 'desc' => __('Engagement & Wedding Bands', 'keyideas-jewelry-configurator')],
    ['label' => __('Necklace & Bracelet Configurator', 'keyideas-jewelry-configurator'), 'desc' => __('Charms', 'keyideas-jewelry-configurator')],
    ['label' => __('Bead Bracelet Configurator', 'keyideas-jewelry-configurator'), 'desc' => __('Gemstones', 'keyideas-jewelry-configurator')],
];

// Included with every configurator.
$kijs_paid_points = [
    __('Pricing Controls & Add to Cart', 'keyideas-jewelry-configurator'),
    __('Customize the Appearance', 'keyideas-jewelry-configurator'),
    __('Shareable URLs for Customized Jewelry', 'keyideas-jewelry-configurator'),
    __('Onboarding & 1:1 Support', 'keyideas-jewelry-configurator'),
];

// Same prices as the Shopify app: $590 a year (shown as $49 a month) or $59 a month.
$kijs_billing = [
    'yearly'  => [
        'label'  => __('Yearly', 'keyideas-jewelry-configurator'),
        'price'  => '$49',
        'per'    => __('/month', 'keyideas-jewelry-configurator'),
        'note'   => __('$590 billed annually per configurator', 'keyideas-jewelry-configurator'),
        'button' => __('Contact Us', 'keyideas-jewelry-configurator'),
    ],
    'monthly' => [
        'label'  => __('Monthly', 'keyideas-jewelry-configurator'),
        'price'  => '$59',
        'per'    => '',
        'note'   => __('$59/month billed monthly per configurator', 'keyideas-jewelry-configurator'),
        'button' => __('Contact Us', 'keyideas-jewelry-configurator'),
    ],
];

$kijs_generic = [
    __('Generic product customization tools', 'keyideas-jewelry-configurator'),
    __('Basic 3D model editing', 'keyideas-jewelry-configurator'),
    __('Limited configuration logic', 'keyideas-jewelry-configurator'),
    __('Not built for jewelry workflows', 'keyideas-jewelry-configurator'),
    __('No support for adding custom products', 'keyideas-jewelry-configurator'),
];

// Core Features table of the Pro app, checked against what this plugin does (shared with the Premium Features page).
$kijs_features = include KIJS_PATH . 'includes/data/plan-features.php';

$kijs_columns = [
    __('Free', 'keyideas-jewelry-configurator'),
    __('Paid', 'keyideas-jewelry-configurator'),
    __('Other 3D Configurators', 'keyideas-jewelry-configurator'),
];

$kijs_yearly = $kijs_billing['yearly'];
?>
<div class="wrap kijs-admin kijs-plan-page">
    <div class="kijs-page-header">
        <h1><?php esc_html_e('Plan', 'keyideas-jewelry-configurator'); ?></h1>
    </div>

    <section class="kijs-card kijs-plans" aria-label="<?php esc_attr_e('Plans', 'keyideas-jewelry-configurator'); ?>">
        <!-- Free plan: the one this store is on, outlined with a "Current plan" tag on its border -->
        <article class="kijs-plan kijs-plan-free kijs-plan-current">
            <span class="kijs-plan-current-tag"><i class="ri-check-line" aria-hidden="true"></i><?php esc_html_e('Current plan', 'keyideas-jewelry-configurator'); ?></span>
            <div class="kijs-plan-head">
                <span class="kijs-plan-tag"><?php esc_html_e('Free', 'keyideas-jewelry-configurator'); ?></span>
            </div>
            <p class="kijs-plan-desc"><?php esc_html_e('Ideal for testing features and exploring the platform', 'keyideas-jewelry-configurator'); ?></p>
            <p class="kijs-plan-price"><span class="kijs-plan-amount">$0</span></p>
            <ul class="kijs-plan-points">
                <?php foreach ($kijs_free_points as $kijs_point) : ?>
                    <li><i class="ri-check-line" aria-hidden="true"></i> <?php echo esc_html($kijs_point); ?></li>
                <?php endforeach; ?>
            </ul>
            <div class="kijs-plan-foot">
                <button type="button" class="kijs-plan-btn kijs-plan-btn-outline" disabled><?php esc_html_e('Current Plan', 'keyideas-jewelry-configurator'); ?></button>
                <p class="kijs-plan-fine"><?php esc_html_e('No Credit card required* • One trial per store/email', 'keyideas-jewelry-configurator'); ?></p>
            </div>
        </article>

        <!-- Paid plan, yearly or monthly -->
        <article class="kijs-plan kijs-plan-paid" data-kijs-plan data-kijs-billing="yearly">
            <span class="kijs-plan-badge" data-kijs-plan-badge><?php esc_html_e('Best Value – Save $118/year', 'keyideas-jewelry-configurator'); ?></span>
            <div class="kijs-plan-head">
                <span class="kijs-plan-tag"><?php esc_html_e('Premium', 'keyideas-jewelry-configurator'); ?></span>
            </div>
            <div class="kijs-plan-switch" role="radiogroup" aria-label="<?php esc_attr_e('Billing', 'keyideas-jewelry-configurator'); ?>">
                <?php foreach ($kijs_billing as $kijs_cycle => $kijs_option) : ?>
                    <button type="button" role="radio" aria-checked="<?php echo $kijs_cycle === 'yearly' ? 'true' : 'false'; ?>"
                            data-kijs-cycle="<?php echo esc_attr($kijs_cycle); ?>"
                            data-price="<?php echo esc_attr($kijs_option['price']); ?>"
                            data-per="<?php echo esc_attr($kijs_option['per']); ?>"
                            data-note="<?php echo esc_attr($kijs_option['note']); ?>"
                            data-button="<?php echo esc_attr($kijs_option['button']); ?>">
                        <?php echo esc_html($kijs_option['label']); ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <p class="kijs-plan-desc"><?php esc_html_e('Ideal for established businesses for maximum value', 'keyideas-jewelry-configurator'); ?></p>
            <p class="kijs-plan-price">
                <span class="kijs-plan-amount" data-kijs-plan-price><?php echo esc_html($kijs_yearly['price']); ?></span><span class="kijs-plan-per" data-kijs-plan-per><?php echo esc_html($kijs_yearly['per']); ?></span>
                <span class="kijs-plan-note" data-kijs-plan-note><?php echo esc_html($kijs_yearly['note']); ?></span>
            </p>
            <h3 class="kijs-plan-points-title"><?php esc_html_e('Any Configurator. Every Feature.', 'keyideas-jewelry-configurator'); ?></h3>
            <ul class="kijs-plan-configurators">
                <?php foreach ($kijs_paid_configurators as $kijs_configurator) : ?>
                    <li>
                        <span class="kijs-plan-configurator-text">
                            <strong><?php echo esc_html($kijs_configurator['label']); ?></strong>
                            <small><?php echo esc_html($kijs_configurator['desc']); ?></small>
                        </span>
                        <!-- The Yearly / Monthly switch sets data-kijs-billing on the card; CSS shows the matching price. -->
                        <span class="kijs-plan-configurator-price" data-kijs-price-cycle="yearly"><?php esc_html_e('$590/yr', 'keyideas-jewelry-configurator'); ?></span>
                        <span class="kijs-plan-configurator-price" data-kijs-price-cycle="monthly"><?php esc_html_e('$59/mo', 'keyideas-jewelry-configurator'); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="kijs-plan-configurators-note"><?php esc_html_e('Price is per configurator. Choose one, two or all three.', 'keyideas-jewelry-configurator'); ?></p>
            <h3 class="kijs-plan-points-title"><?php esc_html_e('Included with every configurator', 'keyideas-jewelry-configurator'); ?></h3>
            <ul class="kijs-plan-points">
                <?php foreach ($kijs_paid_points as $kijs_point) : ?>
                    <li><i class="ri-check-line" aria-hidden="true"></i> <?php echo esc_html($kijs_point); ?></li>
                <?php endforeach; ?>
            </ul>
            <div class="kijs-plan-foot">
                <a class="kijs-plan-btn" href="<?php echo esc_url(KIJS_PLAN_CONTACT_URL); ?>" target="_blank" rel="noopener noreferrer" data-kijs-plan-button><?php echo esc_html($kijs_yearly['button']); ?></a>
                <p class="kijs-plan-fine"><?php esc_html_e('Credit card required*', 'keyideas-jewelry-configurator'); ?></p>
            </div>
        </article>

        <!-- Why a jewelry-specific configurator -->
        <aside class="kijs-plan kijs-plan-why">
            <h2><?php esc_html_e('Better Than Generic 3D Configurators', 'keyideas-jewelry-configurator'); ?></h2>
            <p><?php esc_html_e('What most 3D configurators offer', 'keyideas-jewelry-configurator'); ?></p>
            <ul>
                <?php foreach ($kijs_generic as $kijs_point) : ?>
                    <li><?php echo esc_html($kijs_point); ?></li>
                <?php endforeach; ?>
            </ul>
            <div class="kijs-plan-why-tag">
                <i class="ri-equalizer-line" aria-hidden="true"></i>
                <span><strong><?php esc_html_e('Jewelry-Specific', 'keyideas-jewelry-configurator'); ?></strong> <?php esc_html_e('Configuration', 'keyideas-jewelry-configurator'); ?></span>
            </div>
            <p class="kijs-plan-why-trust"><i class="ri-shield-check-line" aria-hidden="true"></i> <?php esc_html_e('Trusted by 75+ Jewelers', 'keyideas-jewelry-configurator'); ?></p>
        </aside>
    </section>

    <!-- Core Features -->
    <section class="kijs-card kijs-compare" aria-labelledby="kijs-compare-title">
        <table>
            <thead>
                <tr>
                    <th scope="col" id="kijs-compare-title"><?php esc_html_e('Core Features', 'keyideas-jewelry-configurator'); ?></th>
                    <?php foreach ($kijs_columns as $kijs_column) : ?>
                        <th scope="col"><?php echo esc_html($kijs_column); ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($kijs_features as $kijs_feature) : ?>
                    <tr>
                        <th scope="row">
                            <strong><?php echo esc_html($kijs_feature[0]); ?></strong>
                            <span><?php echo esc_html($kijs_feature[1]); ?></span>
                        </th>
                        <?php foreach ($kijs_feature[2] as $kijs_col => $kijs_has) : ?>
                            <td data-label="<?php echo esc_attr($kijs_columns[$kijs_col]); ?>">
                                <?php if ($kijs_has) : ?>
                                    <i class="ri-check-line kijs-yes" aria-hidden="true"></i><span class="screen-reader-text"><?php esc_html_e('Included', 'keyideas-jewelry-configurator'); ?></span>
                                <?php else : ?>
                                    <i class="ri-close-line kijs-no" aria-hidden="true"></i><span class="screen-reader-text"><?php esc_html_e('Not included', 'keyideas-jewelry-configurator'); ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>
