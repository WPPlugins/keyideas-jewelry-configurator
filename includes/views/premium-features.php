<?php
/**
 * Premium Features page: what the Pro plan adds to this free plugin.
 *
 * Laid out like the Premium Features tab of the Keyideas ring builder plugin: a hero with the plan,
 * then numbered sections (Free vs Pro, Explore Premium Features, See Premium in Action) and a
 * closing call to action.
 *
 * Every feature, count and list is this plugin's own data: the features come from the Pro app
 * (Jewelith central app, used by the Pro WordPress plugin and the Shopify app), the Free vs Pro rows
 * are the Plan page's Core Features (includes/data/plan-features.php), the prices are the Plan page's,
 * and the gallery uses the plugin's configurator previews and the stores on the App Overview.
 * Tabs, the Free vs Pro filter and the gallery are handled by assets/kijs-premium.js.
 *
 * Included from KIJS_Admin::render_premium_page(); its variables are local to that method.
 */
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template included from inside a method; its variables are local scope.
if (!defined('ABSPATH')) exit;

$kijs_contact_url = admin_url('admin.php?page=kijs-contact-us');

// Same prices as the Plan page (and the Shopify app).
$kijs_price_from = '$49';
$kijs_price_note = __('$590 billed annually, or $59 billed monthly, per configurator', 'keyideas-jewelry-configurator');

// The paid plan's points, as on the Plan page.
$kijs_paid_points = [
    __('Set your own prices for every style, stone and metal', 'keyideas-jewelry-configurator'),
    __('Start selling in 1-2 business days', 'keyideas-jewelry-configurator'),
    __('Built for real customer orders', 'keyideas-jewelry-configurator'),
];

/*
 * Groups of features, one tab each. Each feature: icon (Remix Icon), title, text, where (place in
 * the plugin or the Pro app), optional chips (values shown as tags) and optional tag (badge; Pro by default).
 *
 * Checked against this plugin's code, so nothing free is sold as Pro:
 * - Free: show, hide and reorder options (assets/kijs-filter-pricing.js: 12 ring and 8 jewelry groups)
 *   and the Appearance page (KIJS_Appearance: 7 languages, 6 ring size regions, 10 theme presets,
 *   4 typography cards).
 * - Pro: prices (the grid shows them, fixed at 1, 2, 3, without editing), the pricing file imports
 *   (locked on App Overview → Filter & Pricing and Settings) and the Remove Logo add-on (locked in Settings).
 */
$kijs_groups = [
    [
        'tab'   => __('Pricing', 'keyideas-jewelry-configurator'),
        'title' => __('Your own prices', 'keyideas-jewelry-configurator'),
        'icon'  => 'ri-price-tag-3-line',
        'desc'  => __('Sell every configured piece at the price you set.', 'keyideas-jewelry-configurator'),
        'items' => [
            [
                'icon'  => 'ri-price-tag-3-line',
                'title' => __('A price for every option', 'keyideas-jewelry-configurator'),
                'text'  => __('Set a fixed price for each style, metal, band, carat, shape and stone, and a markup for each quality grade. In the free plugin prices are shown but not edited, and follow a 1, 2, 3 pattern.', 'keyideas-jewelry-configurator'),
                'chips' => ['$ ' . __('fixed', 'keyideas-jewelry-configurator'), '% ' . __('quality grades', 'keyideas-jewelry-configurator')],
                'where' => __('Home → Filter & Pricing', 'keyideas-jewelry-configurator'),
            ],
            [
                'icon'  => 'ri-file-list-3-line',
                'title' => __('Pricing file imports', 'keyideas-jewelry-configurator'),
                'text'  => __('Import your prices from hosted CSV files, one per catalog. These imports are locked in the free plugin.', 'keyideas-jewelry-configurator'),
                'chips' => [
                    __('Products', 'keyideas-jewelry-configurator'),
                    __('Stones', 'keyideas-jewelry-configurator'),
                    __('Necklace', 'keyideas-jewelry-configurator'),
                    __('Bracelet', 'keyideas-jewelry-configurator'),
                    __('Bead Bracelet', 'keyideas-jewelry-configurator'),
                ],
                'where' => __('Settings → Pricing', 'keyideas-jewelry-configurator'),
            ],
        ],
    ],
    [
        'tab'   => __('Branding & Support', 'keyideas-jewelry-configurator'),
        'title' => __('Branding and support', 'keyideas-jewelry-configurator'),
        'icon'  => 'ri-store-3-line',
        'desc'  => __('A storefront that carries only your brand, set up with our team.', 'keyideas-jewelry-configurator'),
        'items' => [
            [
                'icon'  => 'ri-eraser-line',
                'title' => __('Remove Logo', 'keyideas-jewelry-configurator'),
                'text'  => __('Remove the Keyideas logo from your storefront to present a clean, fully branded shopping experience.', 'keyideas-jewelry-configurator'),
                'where' => __('Settings → Addons & Integration', 'keyideas-jewelry-configurator'),
                'tag'   => 'addon',
            ],
            [
                'icon'  => 'ri-rocket-2-line',
                'title' => __('Selling in 1-2 business days', 'keyideas-jewelry-configurator'),
                'text'  => __('Our team sets up your Pro plan and pricing with you, with a guided setup in the app for everything else.', 'keyideas-jewelry-configurator'),
                'where' => __('Plan', 'keyideas-jewelry-configurator'),
            ],
            [
                'icon'  => 'ri-store-3-line',
                'title' => __('Built for real customer orders', 'keyideas-jewelry-configurator'),
                'text'  => __('Pricing controls built for a live store, so every configured piece goes to the cart at the price you set.', 'keyideas-jewelry-configurator'),
                'where' => __('Plan', 'keyideas-jewelry-configurator'),
            ],
        ],
    ],
    [
        'tab'   => __('In your Free plan', 'keyideas-jewelry-configurator'),
        'title' => __('Already in your Free plan', 'keyideas-jewelry-configurator'),
        'icon'  => 'ri-checkbox-circle-line',
        'desc'  => __('These work in the free plugin today, and stay the same in Pro.', 'keyideas-jewelry-configurator'),
        'items' => [
            [
                'icon'  => 'ri-checkbox-multiple-line',
                'title' => __('Show, hide and reorder options', 'keyideas-jewelry-configurator'),
                'text'  => __('Tick options on or off, drag them into order and switch whole groups on or off.', 'keyideas-jewelry-configurator'),
                'chips' => [
                    /* translators: %d: number of ring option groups */
                    sprintf(__('%d ring groups', 'keyideas-jewelry-configurator'), 12),
                    /* translators: %d: number of jewelry option groups */
                    sprintf(__('%d jewelry groups', 'keyideas-jewelry-configurator'), 8),
                ],
                'where' => __('App Overview → Filter & Pricing', 'keyideas-jewelry-configurator'),
                'tag'   => 'free',
            ],
            [
                'icon'  => 'ri-translate-2',
                'title' => __('Seven languages', 'keyideas-jewelry-configurator'),
                'text'  => __('Edit the storefront text in each language. Hebrew reads right to left.', 'keyideas-jewelry-configurator'),
                'chips' => [
                    'English (US)',
                    'Hebrew (RTL)',
                    /* translators: %d: number of further languages */
                    sprintf(__('+%d more', 'keyideas-jewelry-configurator'), 5),
                ],
                'where' => __('Appearance → Language & Region', 'keyideas-jewelry-configurator'),
                'tag'   => 'free',
            ],
            [
                'icon'  => 'ri-ruler-line',
                'title' => __('Ring sizes by region', 'keyideas-jewelry-configurator'),
                'text'  => __('Show the ring size scale your shoppers know, in six regions.', 'keyideas-jewelry-configurator'),
                'chips' => [
                    'United States-Mexico-Canada',
                    'France',
                    /* translators: %d: number of further regions */
                    sprintf(__('+%d more', 'keyideas-jewelry-configurator'), 4),
                ],
                'where' => __('Appearance → Language & Region', 'keyideas-jewelry-configurator'),
                'tag'   => 'free',
            ],
            [
                'icon'  => 'ri-palette-line',
                'title' => __('Ten theme presets', 'keyideas-jewelry-configurator'),
                'text'  => __('Pick a palette, then fine-tune its colors.', 'keyideas-jewelry-configurator'),
                'chips' => [
                    'Jewelith Classic',
                    'Paper',
                    /* translators: %d: number of further theme presets */
                    sprintf(__('+%d more', 'keyideas-jewelry-configurator'), 8),
                ],
                'where' => __('Appearance → General Appearance', 'keyideas-jewelry-configurator'),
                'tag'   => 'free',
            ],
            [
                'icon'  => 'ri-font-size',
                'title' => __('Typography', 'keyideas-jewelry-configurator'),
                'text'  => __('Font, size, weight and color for each kind of text.', 'keyideas-jewelry-configurator'),
                'chips' => [
                    __('Headings', 'keyideas-jewelry-configurator'),
                    __('Body', 'keyideas-jewelry-configurator'),
                    __('Buttons', 'keyideas-jewelry-configurator'),
                    __('Links', 'keyideas-jewelry-configurator'),
                ],
                'where' => __('Appearance → Typography', 'keyideas-jewelry-configurator'),
                'tag'   => 'free',
            ],
        ],
    ],
];

$kijs_badges = [
    'pro'   => __('Pro', 'keyideas-jewelry-configurator'),
    'addon' => __('Add-on', 'keyideas-jewelry-configurator'),
    'free'  => __('Free', 'keyideas-jewelry-configurator'),
];

// Premium features only: the cards tagged Pro or Add-on (the Free tab is not counted).
$kijs_feature_count = 0;
foreach ($kijs_groups as $kijs_group) {
    foreach ($kijs_group['items'] as $kijs_item) {
        if ((isset($kijs_item['tag']) ? $kijs_item['tag'] : 'pro') !== 'free') {
            $kijs_feature_count++;
        }
    }
}

// Free vs Pro: the Plan page's Core Features, Free and Paid columns only.
$kijs_compare = include KIJS_PATH . 'includes/data/plan-features.php';

// Gallery: the four configurators (Settings preview carousel), the Remove Logo preview and the live stores (App Overview).
$kijs_gallery = [
    [KIJS_URL . 'assets/images/settings/preview-ring.webp', __('Ring Configurator', 'keyideas-jewelry-configurator')],
    [KIJS_URL . 'assets/images/settings/preview-necklace.webp', __('Necklace Configurator', 'keyideas-jewelry-configurator')],
    [KIJS_URL . 'assets/images/settings/preview-bracelet.webp', __('Bracelet Configurator', 'keyideas-jewelry-configurator')],
    [KIJS_URL . 'assets/images/settings/preview-bead-bracelet.webp', __('Bead Bracelet Configurator', 'keyideas-jewelry-configurator')],
    [KIJS_URL . 'assets/images/settings/remove-logo-preview.webp', __('Storefront with Powered by Keyideas branding (Remove Logo add-on)', 'keyideas-jewelry-configurator')],
    [KIJS_URL . 'assets/images/showcase/elite-jewelers-hover.jpg', __('Elite Jewelers, United States', 'keyideas-jewelry-configurator')],
    [KIJS_URL . 'assets/images/showcase/diamond-wise-hover.jpg', __('Diamond Wise, United States', 'keyideas-jewelry-configurator')],
];

// Live stores, as on the App Overview.
$kijs_stores = [
    ['name' => 'Elite Jewelers', 'url' => 'https://www.elitejewelers.com/pages/keyideas-jewelith'],
    ['name' => 'Diamond Wise', 'url' => 'https://jdemo364.wpenginepowered.com/ring-customizer/'],
];
?>
<div class="wrap kijs-admin kijs-premium-page">
    <div class="kijs-page-header kijs-pro-header">
        <h1><?php esc_html_e('Premium Features', 'keyideas-jewelry-configurator'); ?></h1>
        <div class="kijs-pro-header-actions">
            <a class="kijs-btn" href="<?php echo esc_url($kijs_contact_url); ?>"><?php esc_html_e('Contact Sales', 'keyideas-jewelry-configurator'); ?></a>
        </div>
    </div>

    <!-- Hero: the pitch and the plan side by side -->
    <section class="kijs-pro-hero" aria-labelledby="kijs-pro-hero-title">
        <div class="kijs-pro-hero-pitch">
            <span class="kijs-pro-eyebrow"><i class="ri-vip-crown-2-line" aria-hidden="true"></i> <?php esc_html_e('Pro', 'keyideas-jewelry-configurator'); ?></span>
            <h2 id="kijs-pro-hero-title"><?php esc_html_e('Everything the Pro plan adds', 'keyideas-jewelry-configurator'); ?></h2>
            <p>
                <?php
                /* translators: %d: number of premium features listed on the page */
                echo esc_html(sprintf(__('%d features on top of the free plugin: set your own price for every option, import your pricing files, remove our logo, and get set up by our team.', 'keyideas-jewelry-configurator'), $kijs_feature_count));
                ?>
            </p>
            <ul class="kijs-pro-stats">
                <li><strong><?php echo esc_html((string) $kijs_feature_count); ?></strong><span><?php esc_html_e('premium features & add-ons', 'keyideas-jewelry-configurator'); ?></span></li>
                <li><strong><?php esc_html_e('1-2 days', 'keyideas-jewelry-configurator'); ?></strong><span><?php esc_html_e('to start selling, set up with our team', 'keyideas-jewelry-configurator'); ?></span></li>
                <li><strong><?php esc_html_e('75+', 'keyideas-jewelry-configurator'); ?></strong><span><?php esc_html_e('jewelers trust Keyideas', 'keyideas-jewelry-configurator'); ?></span></li>
            </ul>
        </div>

        <aside class="kijs-pro-plan">
            <span class="kijs-pro-plan-tag"><?php esc_html_e('Pro plan', 'keyideas-jewelry-configurator'); ?></span>
            <p class="kijs-pro-plan-from"><?php esc_html_e('Plans from', 'keyideas-jewelry-configurator'); ?></p>
            <p class="kijs-pro-plan-price"><strong><?php echo esc_html($kijs_price_from); ?></strong><span><?php esc_html_e('/ month', 'keyideas-jewelry-configurator'); ?></span></p>
            <p class="kijs-pro-plan-note"><?php echo esc_html($kijs_price_note); ?></p>
            <p class="kijs-pro-plan-includes"><?php esc_html_e('The Pro plan includes', 'keyideas-jewelry-configurator'); ?></p>
            <ul>
                <?php foreach ($kijs_paid_points as $kijs_point) : ?>
                    <li><i class="ri-check-line" aria-hidden="true"></i><?php echo esc_html($kijs_point); ?></li>
                <?php endforeach; ?>
            </ul>
            <a class="kijs-pro-btn-light" href="<?php echo esc_url(KIJS_PRO_URL); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Go Pro', 'keyideas-jewelry-configurator'); ?> <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
            <p class="kijs-pro-plan-fine"><?php esc_html_e('Pro upgrades are set up by our team.', 'keyideas-jewelry-configurator'); ?></p>
        </aside>
    </section>

    <!-- 1. Free vs Pro -->
    <details class="kijs-card kijs-set-section" open>
        <summary class="kijs-set-section-head">
            <span class="kijs-set-num" aria-hidden="true">1</span>
            <span class="kijs-set-section-text">
                <span class="kijs-set-section-title"><?php esc_html_e('Free vs Pro', 'keyideas-jewelry-configurator'); ?></span>
                <span class="kijs-set-section-desc"><?php esc_html_e('Keep everything you use today and set your own prices with Pro', 'keyideas-jewelry-configurator'); ?></span>
            </span>
            <i class="ri-arrow-up-s-line kijs-set-chevron" aria-hidden="true"></i>
        </summary>
        <div class="kijs-pro-section-body" data-kijs-compare>
            <div class="kijs-pro-segment" role="group" aria-label="<?php esc_attr_e('Rows to show', 'keyideas-jewelry-configurator'); ?>">
                <button type="button" class="is-active" aria-pressed="true" data-kijs-compare-filter="all"><?php esc_html_e('All features', 'keyideas-jewelry-configurator'); ?></button>
                <button type="button" aria-pressed="false" data-kijs-compare-filter="pro"><?php esc_html_e('What Pro adds', 'keyideas-jewelry-configurator'); ?></button>
            </div>
            <div class="kijs-pro-table-wrap">
                <table class="kijs-pro-table">
                    <thead>
                        <tr>
                            <th scope="col"><?php esc_html_e('Feature', 'keyideas-jewelry-configurator'); ?></th>
                            <th scope="col"><?php esc_html_e('Free', 'keyideas-jewelry-configurator'); ?></th>
                            <th scope="col" class="is-pro"><span><i class="ri-vip-crown-2-line" aria-hidden="true"></i> <?php esc_html_e('Pro', 'keyideas-jewelry-configurator'); ?></span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kijs_compare as $kijs_row) : ?>
                            <tr<?php echo $kijs_row[2][0] ? '' : ' data-pro-only'; ?>>
                                <th scope="row">
                                    <strong><?php echo esc_html($kijs_row[0]); ?></strong>
                                    <span><?php echo esc_html($kijs_row[1]); ?></span>
                                </th>
                                <?php foreach ([0, 1] as $kijs_col) : ?>
                                    <td class="<?php echo 1 === $kijs_col ? 'is-pro' : ''; ?>">
                                        <?php if ($kijs_row[2][$kijs_col]) : ?>
                                            <span class="kijs-pro-yes"><i class="ri-check-line" aria-hidden="true"></i><span class="screen-reader-text"><?php esc_html_e('Included', 'keyideas-jewelry-configurator'); ?></span></span>
                                        <?php else : ?>
                                            <span class="kijs-pro-no"><i class="ri-subtract-line" aria-hidden="true"></i><span class="screen-reader-text"><?php esc_html_e('Not included', 'keyideas-jewelry-configurator'); ?></span></span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </details>

    <!-- 2. Feature catalogue, one group at a time -->
    <details class="kijs-card kijs-set-section" open>
        <summary class="kijs-set-section-head">
            <span class="kijs-set-num" aria-hidden="true">2</span>
            <span class="kijs-set-section-text">
                <span class="kijs-set-section-title"><?php esc_html_e('Explore Premium Features', 'keyideas-jewelry-configurator'); ?></span>
                <span class="kijs-set-section-desc"><?php esc_html_e('What the Pro plan and add-ons bring to your store, and what your Free plan already includes', 'keyideas-jewelry-configurator'); ?></span>
            </span>
            <i class="ri-arrow-up-s-line kijs-set-chevron" aria-hidden="true"></i>
        </summary>
        <div class="kijs-pro-section-body" data-kijs-tabs>
            <div class="kijs-pro-tabs" role="tablist" aria-label="<?php esc_attr_e('Feature groups', 'keyideas-jewelry-configurator'); ?>">
                <?php foreach ($kijs_groups as $kijs_index => $kijs_group) : ?>
                    <button type="button" role="tab" id="kijs-pro-tab-<?php echo esc_attr((string) $kijs_index); ?>" aria-controls="kijs-pro-panel-<?php echo esc_attr((string) $kijs_index); ?>" aria-selected="<?php echo 0 === $kijs_index ? 'true' : 'false'; ?>" tabindex="<?php echo 0 === $kijs_index ? '0' : '-1'; ?>" class="<?php echo 0 === $kijs_index ? 'is-active' : ''; ?>">
                        <i class="<?php echo esc_attr($kijs_group['icon']); ?>" aria-hidden="true"></i>
                        <?php echo esc_html($kijs_group['tab']); ?>
                        <span class="kijs-pro-tabs-count"><?php echo esc_html((string) count($kijs_group['items'])); ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <?php foreach ($kijs_groups as $kijs_index => $kijs_group) : ?>
                <div class="kijs-pro-panel" role="tabpanel" id="kijs-pro-panel-<?php echo esc_attr((string) $kijs_index); ?>" aria-labelledby="kijs-pro-tab-<?php echo esc_attr((string) $kijs_index); ?>"<?php echo 0 === $kijs_index ? '' : ' hidden'; ?>>
                    <p class="kijs-pro-panel-intro"><strong><?php echo esc_html($kijs_group['title']); ?></strong> · <?php echo esc_html($kijs_group['desc']); ?></p>
                    <div class="kijs-pro-grid">
                        <?php foreach ($kijs_group['items'] as $kijs_item) : ?>
                            <?php $kijs_tag = isset($kijs_item['tag']) ? $kijs_item['tag'] : 'pro'; ?>
                            <article class="kijs-pro-card">
                                <div class="kijs-pro-card-top">
                                    <span class="kijs-pro-card-icon"><i class="<?php echo esc_attr($kijs_item['icon']); ?>" aria-hidden="true"></i></span>
                                    <em class="kijs-pro-badge kijs-pro-badge-<?php echo esc_attr($kijs_tag); ?>"><?php echo esc_html($kijs_badges[$kijs_tag]); ?></em>
                                </div>
                                <h3><?php echo esc_html($kijs_item['title']); ?></h3>
                                <p><?php echo esc_html($kijs_item['text']); ?></p>
                                <?php if (!empty($kijs_item['chips'])) : ?>
                                    <ul class="kijs-pro-chips">
                                        <?php foreach ($kijs_item['chips'] as $kijs_chip) : ?>
                                            <li><?php echo esc_html($kijs_chip); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                                <p class="kijs-pro-card-where">
                                    <?php
                                    if ('free' === $kijs_tag) {
                                        /* translators: %s: page of this plugin, e.g. Appearance → Typography */
                                        echo esc_html(sprintf(__('In this plugin: %s', 'keyideas-jewelry-configurator'), $kijs_item['where']));
                                    } else {
                                        /* translators: %s: place in the Pro app, e.g. Settings → Pricing */
                                        echo esc_html(sprintf(__('In Pro: %s', 'keyideas-jewelry-configurator'), $kijs_item['where']));
                                    }
                                    ?>
                                </p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- Badge key, below the cards -->
            <div class="kijs-pro-legend kijs-pro-legend-bottom">
                <span><em class="kijs-pro-badge kijs-pro-badge-pro"><?php echo esc_html($kijs_badges['pro']); ?></em> <?php esc_html_e('In the Pro plan', 'keyideas-jewelry-configurator'); ?></span>
                <span><em class="kijs-pro-badge kijs-pro-badge-addon"><?php echo esc_html($kijs_badges['addon']); ?></em> <?php esc_html_e('Pro add-on, locked in Settings → Addons & Integration', 'keyideas-jewelry-configurator'); ?></span>
                <span><em class="kijs-pro-badge kijs-pro-badge-free"><?php echo esc_html($kijs_badges['free']); ?></em> <?php esc_html_e('Already in your Free plan', 'keyideas-jewelry-configurator'); ?></span>
            </div>
        </div>
    </details>

    <!-- 3. Gallery: featured image and thumbnails -->
    <details class="kijs-card kijs-set-section" open>
        <summary class="kijs-set-section-head">
            <span class="kijs-set-num" aria-hidden="true">3</span>
            <span class="kijs-set-section-text">
                <span class="kijs-set-section-title"><?php esc_html_e('See Premium in Action', 'keyideas-jewelry-configurator'); ?></span>
                <span class="kijs-set-section-desc"><?php esc_html_e('The configurators and live stores. Pick a thumbnail, click the image to enlarge it', 'keyideas-jewelry-configurator'); ?></span>
            </span>
            <i class="ri-arrow-up-s-line kijs-set-chevron" aria-hidden="true"></i>
        </summary>
        <div class="kijs-pro-section-body">
            <div class="kijs-pro-gallery" data-kijs-gallery>
                <button type="button" class="kijs-pro-gallery-stage" data-kijs-gallery-stage aria-label="<?php esc_attr_e('Enlarge image', 'keyideas-jewelry-configurator'); ?>">
                    <img src="<?php echo esc_url($kijs_gallery[0][0]); ?>" alt="<?php echo esc_attr($kijs_gallery[0][1]); ?>">
                    <span class="kijs-pro-gallery-zoom"><i class="ri-zoom-in-line" aria-hidden="true"></i> <?php esc_html_e('Enlarge', 'keyideas-jewelry-configurator'); ?></span>
                </button>
                <div class="kijs-pro-gallery-side">
                    <p class="kijs-pro-gallery-caption"><span data-kijs-gallery-index>1</span> / <?php echo esc_html((string) count($kijs_gallery)); ?> · <strong data-kijs-gallery-caption><?php echo esc_html($kijs_gallery[0][1]); ?></strong></p>
                    <div class="kijs-pro-gallery-thumbs">
                        <?php foreach ($kijs_gallery as $kijs_i => $kijs_shot) : ?>
                            <button type="button" class="kijs-pro-gallery-thumb<?php echo 0 === $kijs_i ? ' is-active' : ''; ?>" data-src="<?php echo esc_url($kijs_shot[0]); ?>" data-caption="<?php echo esc_attr($kijs_shot[1]); ?>" data-index="<?php echo esc_attr((string) ($kijs_i + 1)); ?>" aria-label="<?php echo esc_attr($kijs_shot[1]); ?>" aria-pressed="<?php echo 0 === $kijs_i ? 'true' : 'false'; ?>">
                                <img src="<?php echo esc_url($kijs_shot[0]); ?>" alt="" loading="lazy">
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </details>

    <!-- Closing call to action, with the stores that already use it -->
    <section class="kijs-pro-cta">
        <div class="kijs-pro-cta-text">
            <h2><?php esc_html_e('Ready for Pro?', 'keyideas-jewelry-configurator'); ?></h2>
            <p><?php esc_html_e('Pro upgrades are set up by our team. Tell us about your store and we will get you selling in 1-2 business days.', 'keyideas-jewelry-configurator'); ?></p>
            <div class="kijs-pro-cta-actions">
                <a class="kijs-pro-btn-light" href="<?php echo esc_url($kijs_contact_url); ?>"><i class="ri-mail-send-line" aria-hidden="true"></i> <?php esc_html_e('Contact us to upgrade', 'keyideas-jewelry-configurator'); ?></a>
            </div>
        </div>
        <div class="kijs-pro-cta-stores">
            <p><i class="ri-shield-check-line" aria-hidden="true"></i> <?php esc_html_e('Trusted by 75+ Jewelers', 'keyideas-jewelry-configurator'); ?></p>
            <ul>
                <?php foreach ($kijs_stores as $kijs_store) : ?>
                    <li><a href="<?php echo esc_url($kijs_store['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($kijs_store['name']); ?> <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>

    <!-- Enlarged gallery image -->
    <div class="kijs-pro-lightbox" data-kijs-lightbox hidden>
        <button type="button" class="kijs-pro-lightbox-close" aria-label="<?php esc_attr_e('Close', 'keyideas-jewelry-configurator'); ?>">&times;</button>
        <img src="" alt="">
    </div>
</div>
