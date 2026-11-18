<?php
/**
 * Settings page, laid out like the Settings page of the Pro app:
 * 1. Manage Configurators & Pricing (configurator page, pricing files, pricing service) with a preview carousel;
 * 2. Addons & Integration (Remove Logo, a Pro add-on).
 *
 * Included from KIJS_Admin::page(), which prepares the variables used here. The two forms post exactly
 * what they did before:
 * - options.php, settings group kijs_settings: kijs_page_slug;
 * - admin-post.php, action kijs_pricing_action (nonce kijs_pricing_nonce): the connect button.
 * The Products / Stone pricing URL fields and their import buttons are on App Overview → Filter & Pricing.
 * Pro-only fields render disabled and are never submitted.
 */
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template included from inside a method; its variables are local scope.
if (!defined('ABSPATH')) exit;

$kijs_is_connected  = $saved_token !== '';
$kijs_premium_url   = admin_url('admin.php?page=kijs-premium-features');
$kijs_plan_url      = admin_url('admin.php?page=kijs-plan');

// Preview carousel, the same four configurators as the Pro app.
$kijs_previews = [
    ['image' => 'preview-ring.webp', 'title' => __('Ring Configurator', 'keyideas-jewelry-configurator')],
    ['image' => 'preview-necklace.webp', 'title' => __('Necklace Configurator', 'keyideas-jewelry-configurator')],
    ['image' => 'preview-bracelet.webp', 'title' => __('Bracelet Configurator', 'keyideas-jewelry-configurator')],
    ['image' => 'preview-bead-bracelet.webp', 'title' => __('Bead Bracelet Configurator', 'keyideas-jewelry-configurator')],
];
?>
<div class="wrap kijs-admin kijs-settings-page">
    <div class="kijs-page-header">
        <h1><?php esc_html_e('Settings', 'keyideas-jewelry-configurator'); ?></h1>
    </div>

    <?php
    // Messages after a save or an action (Connect Store, imports, "Settings saved.") show as toasts
    // (kijs-toast.js). Without JavaScript they show as regular notices.
    $kijs_toasts = [];
    if ($notice) {
        $kijs_toasts[] = ['type' => $notice['type'] === 'success' ? 'success' : 'error', 'message' => $notice['message']];
    }
    foreach (get_settings_errors() as $kijs_error) {
        $kijs_type = isset($kijs_error['type']) ? $kijs_error['type'] : 'error';
        $kijs_toasts[] = [
            'type'    => in_array($kijs_type, ['updated', 'success'], true) ? 'success' : (in_array($kijs_type, ['warning', 'info'], true) ? $kijs_type : 'error'),
            'message' => wp_strip_all_tags($kijs_error['message']),
        ];
    }
    foreach ($kijs_toasts as $kijs_toast) :
        ?>
        <div data-kijs-toast="<?php echo esc_attr($kijs_toast['type']); ?>" hidden><?php echo esc_html($kijs_toast['message']); ?></div>
        <noscript><div class="notice notice-<?php echo esc_attr($kijs_toast['type'] === 'success' ? 'success' : ($kijs_toast['type'] === 'error' ? 'error' : $kijs_toast['type'])); ?>"><p><?php echo esc_html($kijs_toast['message']); ?></p></div></noscript>
    <?php endforeach; ?>

    <!-- 1. Manage Configurators & Pricing -->
    <details class="kijs-card kijs-set-section" open>
        <summary class="kijs-set-section-head">
            <span class="kijs-set-num" aria-hidden="true">1</span>
            <span class="kijs-set-section-text">
                <span class="kijs-set-section-title">
                    <?php esc_html_e('Manage Configurators & Pricing', 'keyideas-jewelry-configurator'); ?>
                    <span class="kijs-set-required"><?php esc_html_e('Required', 'keyideas-jewelry-configurator'); ?></span>
                </span>
                <span class="kijs-set-section-desc"><?php esc_html_e('Select the configurators you want to enable and set their pricing through CSV', 'keyideas-jewelry-configurator'); ?></span>
            </span>
            <i class="ri-arrow-up-s-line kijs-set-chevron" aria-hidden="true"></i>
        </summary>

        <div class="kijs-set-body">
            <div class="kijs-set-main">
                <!-- Configurator page (form 1, unchanged fields) -->
                <form method="post" action="options.php" class="kijs-set-box">
                    <?php settings_fields('kijs_settings'); ?>

                    <h2 class="kijs-set-box-title"><?php esc_html_e('Select Configurators to Enable', 'keyideas-jewelry-configurator'); ?></h2>
                    <p class="kijs-set-box-desc">
                        <?php
                        printf(
                            /* translators: %s: default page slug */
                            esc_html__('Use the suggested slug (%s) or enter your own. Saving a free slug creates a new configurator page with the shortcode. If that slug is already taken, the plugin saves that same slug without changing the existing page content.', 'keyideas-jewelry-configurator'),
                            '<code>' . esc_html(self::DEFAULT_PAGE_SLUG) . '</code>'
                        );
                        ?>
                    </p>

                    <div class="kijs-set-base">
                        <span><?php esc_html_e('Base URL', 'keyideas-jewelry-configurator'); ?></span>
                        <code><?php echo esc_html(trailingslashit(home_url())); ?></code>
                    </div>

                    <div class="kijs-set-config">
                        <span class="kijs-set-config-check" aria-hidden="true"><i class="ri-check-line"></i></span>
                        <span class="kijs-set-config-name"><?php esc_html_e('1. Ring', 'keyideas-jewelry-configurator'); ?></span>
                        <?php if ($page_id > 0) : ?>
                            <span class="kijs-pill is-done"><?php echo esc_html($page_status); ?></span>
                        <?php endif; ?>
                    </div>
                    <label class="screen-reader-text" for="kijs_page_slug"><?php esc_html_e('Page Slug', 'keyideas-jewelry-configurator'); ?></label>
                    <div class="kijs-set-slug">
                        <input type="text"
                               id="kijs_page_slug"
                               name="kijs_page_slug"
                               value="<?php echo esc_attr($page_slug); ?>"
                               placeholder="<?php echo esc_attr(self::DEFAULT_PAGE_SLUG); ?>">
                        <?php if ($page_url !== '') : ?>
                            <a href="<?php echo esc_url($page_url); ?>" target="_blank" rel="noreferrer" aria-label="<?php esc_attr_e('Open Page', 'keyideas-jewelry-configurator'); ?>" title="<?php esc_attr_e('Open Page', 'keyideas-jewelry-configurator'); ?>"><i class="ri-external-link-line" aria-hidden="true"></i></a>
                        <?php endif; ?>
                    </div>
                    <p class="kijs-set-slug-note">
                        <?php if ($page_id > 0) : ?>
                            <?php
                            /* translators: 1: page title, 2: page ID */
                            echo esc_html(sprintf(__('Active page: %1$s (ID %2$d)', 'keyideas-jewelry-configurator'), $page_title, $page_id));
                            ?>
                        <?php else : ?>
                            <?php esc_html_e('No active configurator page found yet. Saving the slug will create one.', 'keyideas-jewelry-configurator'); ?>
                        <?php endif; ?>
                    </p>

                    <div class="kijs-set-config">
                        <span class="kijs-set-config-check" aria-hidden="true"><i class="ri-check-line"></i></span>
                        <span class="kijs-set-config-name"><?php esc_html_e('2. Jewelry', 'keyideas-jewelry-configurator'); ?></span>
                        <span class="kijs-set-free-tag"><?php esc_html_e('Shortcode', 'keyideas-jewelry-configurator'); ?></span>
                    </div>
                    <p class="kijs-set-slug-note">
                        <?php
                        printf(
                            /* translators: %s: jewelry configurator shortcode */
                            esc_html__('Add %s to any page to show the jewelry configurator.', 'keyideas-jewelry-configurator'),
                            '<code>[kijs_necklace_configurator]</code>'
                        );
                        ?>
                    </p>

                    <div class="kijs-set-box-foot">
                        <p class="kijs-set-meta">
                            <?php esc_html_e('Plan:', 'keyideas-jewelry-configurator'); ?> <strong><?php esc_html_e('Free', 'keyideas-jewelry-configurator'); ?></strong>
                            &middot; <a href="https://www.keyideasinfotech.com/contact-us/" target="_blank" rel="noreferrer"><?php esc_html_e('Contact Keyideas', 'keyideas-jewelry-configurator'); ?></a>
                        </p>
                        <button type="submit" name="submit" class="kijs-btn"><?php esc_html_e('Save General Settings', 'keyideas-jewelry-configurator'); ?></button>
                    </div>
                </form>

                <!-- Pricing (form 2): the pricing service -->
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="kijs-set-pricing">
                    <input type="hidden" name="action" value="kijs_pricing_action">
                    <?php wp_nonce_field('kijs_pricing_action', 'kijs_pricing_nonce'); ?>

                    <!-- Pricing service: connect this store once -->
                    <section class="kijs-set-box kijs-set-service" aria-labelledby="kijs-service-title">
                        <div class="kijs-set-service-text">
                            <h2 class="kijs-set-box-title" id="kijs-service-title">
                                <?php esc_html_e('Pricing service', 'keyideas-jewelry-configurator'); ?>
                                <span class="kijs-pill <?php echo $kijs_is_connected ? 'is-done' : ''; ?>"><?php echo esc_html($kijs_is_connected ? __('Connected', 'keyideas-jewelry-configurator') : __('Not Connected', 'keyideas-jewelry-configurator')); ?></span>
                            </h2>
                            <p class="kijs-set-slug-note">
                                <?php echo esc_html($kijs_is_connected ? __('Pricing token is already saved for this WordPress store.', 'keyideas-jewelry-configurator') : __('Connect once before managing store-wise pricing data.', 'keyideas-jewelry-configurator')); ?>
                                <?php esc_html_e('Store domain:', 'keyideas-jewelry-configurator'); ?> <code><?php echo esc_html($store_key !== '' ? $store_key : home_url()); ?></code>
                            </p>
                        </div>
                        <button type="submit" class="kijs-btn kijs-btn-outline" name="kijs_pricing_action" value="connect"><?php esc_html_e('Connect Store', 'keyideas-jewelry-configurator'); ?></button>
                    </section>
                </form>
            </div>

            <!-- Preview carousel (kijs-settings.js); without JavaScript the slides scroll sideways -->
            <aside class="kijs-set-preview" aria-label="<?php esc_attr_e('Configurator previews', 'keyideas-jewelry-configurator'); ?>" data-kijs-carousel>
                <div class="kijs-set-slides">
                    <?php foreach ($kijs_previews as $kijs_index => $kijs_preview) : ?>
                        <figure class="kijs-set-slide<?php echo $kijs_index === 0 ? ' is-current' : ''; ?>">
                            <img src="<?php echo esc_url(KIJS_URL . 'assets/images/settings/' . $kijs_preview['image']); ?>" alt="<?php echo esc_attr($kijs_preview['title']); ?>" width="1028" height="1028" loading="<?php echo $kijs_index === 0 ? 'eager' : 'lazy'; ?>">
                            <figcaption><?php echo esc_html($kijs_preview['title']); ?></figcaption>
                        </figure>
                    <?php endforeach; ?>
                </div>
                <div class="kijs-set-dots">
                    <?php foreach ($kijs_previews as $kijs_index => $kijs_preview) : ?>
                        <button type="button" data-kijs-slide="<?php echo esc_attr((string) $kijs_index); ?>" aria-label="<?php echo esc_attr($kijs_preview['title']); ?>" aria-current="<?php echo $kijs_index === 0 ? 'true' : 'false'; ?>"></button>
                    <?php endforeach; ?>
                </div>
            </aside>
        </div>
    </details>

    <!-- 2. Addons & Integration -->
    <details class="kijs-card kijs-set-section" open>
        <summary class="kijs-set-section-head">
            <span class="kijs-set-num" aria-hidden="true">2</span>
            <span class="kijs-set-section-text">
                <span class="kijs-set-section-title"><?php esc_html_e('Addons & Integration', 'keyideas-jewelry-configurator'); ?></span>
                <span class="kijs-set-section-desc">
                    <?php esc_html_e('Add-ons come with the Pro plan.', 'keyideas-jewelry-configurator'); ?>
                </span>
            </span>
            <i class="ri-arrow-up-s-line kijs-set-chevron" aria-hidden="true"></i>
        </summary>

        <div class="kijs-set-body">
            <div class="kijs-set-main">
                <div class="kijs-set-box is-locked kijs-set-addon" aria-disabled="true">
                    <div class="kijs-set-price-head">
                        <h2 class="kijs-set-box-title"><?php esc_html_e('Remove Logo', 'keyideas-jewelry-configurator'); ?></h2>
                        <span class="kijs-set-lock" title="<?php esc_attr_e('Pro add-on', 'keyideas-jewelry-configurator'); ?>"><i class="ri-lock-line" aria-hidden="true"></i><span class="screen-reader-text"><?php esc_html_e('Pro add-on', 'keyideas-jewelry-configurator'); ?></span></span>
                    </div>
                    <p class="kijs-set-box-desc"><?php esc_html_e('Remove the Keyideas logo from your storefront to present a clean, fully branded shopping experience.', 'keyideas-jewelry-configurator'); ?></p>
                    <p class="kijs-set-addon-links">
                        <a href="<?php echo esc_url($kijs_premium_url); ?>"><?php esc_html_e('See all Premium Features', 'keyideas-jewelry-configurator'); ?></a>
                        &middot;
                        <a href="<?php echo esc_url($kijs_plan_url); ?>"><?php esc_html_e('Compare plans', 'keyideas-jewelry-configurator'); ?></a>
                    </p>
                </div>
            </div>
            <figure class="kijs-set-preview kijs-set-addon-preview">
                <img src="<?php echo esc_url(KIJS_URL . 'assets/images/settings/remove-logo-preview.webp'); ?>" alt="<?php esc_attr_e('Storefront ring configurator with Powered by Keyideas branding', 'keyideas-jewelry-configurator'); ?>" width="514" height="514" loading="lazy">
            </figure>
        </div>
    </details>
</div>
