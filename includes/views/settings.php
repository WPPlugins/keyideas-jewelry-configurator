<?php
/**
 * Settings page, laid out like the Settings page of the Pro app:
 * 1. Manage Configurators & Pricing (configurator page, pricing files, pricing service) with a preview carousel;
 * 2. Addons & Integration (Remove Logo, a Pro add-on).
 *
 * Included from KIJS_Admin::page(), which prepares the variables used here. Forms:
 * - admin-post.php, action kijs_create_catalog_page (nonce kijs_create_catalog_page): one per configurator page
 *   (Engagement Ring, Wedding Ring, Necklace, Bracelet, Bead Bracelet), with its page name (page_slug). The name
 *   can be changed at any time and is checked while typing (kijs-settings.js, ajax kijs_check_page_slug);
 * - admin-post.php, action kijs_pricing_action (nonce kijs_pricing_nonce): the connect button.
 * The old single Ring page (kijs_page_slug) and Jewelry shortcode are no longer offered here; sites that already
 * use them keep working ([kijs_configurator], [kijs_necklace_configurator] stay registered).
 * The Products / Stone pricing URL fields and their import buttons are on App Overview → Filter & Pricing.
 * Pro-only fields render disabled and are never submitted.
 */
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template included from inside a method; its variables are local scope.
if (!defined('ABSPATH')) exit;

$kijs_is_connected  = $saved_token !== '';
$kijs_premium_url   = admin_url('admin.php?page=kijs-premium-features');
$kijs_plan_url      = admin_url('admin.php?page=kijs-plan');
$kijs_contact_url   = admin_url('admin.php?page=kijs-contact-us');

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
                <!-- Configurator pages: one per configurator. Each "Create page" is its own form (forms cannot be nested). -->
                <section class="kijs-set-box" aria-labelledby="kijs-pages-title">
                    <h2 class="kijs-set-box-title" id="kijs-pages-title"><?php esc_html_e('Configurator pages', 'keyideas-jewelry-configurator'); ?></h2>
                    <p class="kijs-set-box-desc"><?php esc_html_e('Create a page for each configurator you want in the store. A page that is not created does not show its tab. Use the suggested page name or enter your own: the site address is fixed, and we check the page before creating it.', 'keyideas-jewelry-configurator'); ?></p>

                    <div class="kijs-set-base">
                        <span><?php esc_html_e('Base URL', 'keyideas-jewelry-configurator'); ?></span>
                        <code><?php echo esc_html(trailingslashit(home_url())); ?></code>
                    </div>

                    <?php foreach ($kijs_catalog_rows as $kijs_row) : ?>
                        <?php $kijs_name_id = 'kijs-page-name-' . $kijs_row['id']; ?>
                        <form class="kijs-set-config kijs-set-page" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                              data-kijs-page-row data-catalog-id="<?php echo esc_attr($kijs_row['id']); ?>"
                              data-saved-slug="<?php echo esc_attr($kijs_row['exists'] ? $kijs_row['slug'] : ''); ?>">
                            <input type="hidden" name="action" value="kijs_create_catalog_page">
                            <input type="hidden" name="catalog_id" value="<?php echo esc_attr($kijs_row['id']); ?>">
                            <?php wp_nonce_field('kijs_create_catalog_page'); ?>
                            <div class="kijs-set-page-main">
                                <span class="kijs-set-config-name"><?php echo esc_html($kijs_row['title']); ?></span>
                                <?php // Only the page name is editable; the site address is in the Base URL box above. ?>
                                <div class="kijs-set-pagename">
                                    <input type="text" id="<?php echo esc_attr($kijs_name_id); ?>" name="page_slug" value="<?php echo esc_attr($kijs_row['slug']); ?>"
                                           maxlength="60" required spellcheck="false" autocomplete="off" data-kijs-page-name
                                           aria-label="<?php echo esc_attr(sprintf(/* translators: %s: configurator page, e.g. Engagement Ring */ __('%s page address', 'keyideas-jewelry-configurator'), $kijs_row['title'])); ?>">
                                    <?php if ($kijs_row['exists']) : ?>
                                        <?php // Small Preview icon, as App Overview → Store pages. ?>
                                        <a class="kijs-set-pagename-action" href="<?php echo esc_url($kijs_row['url']); ?>" target="_blank" rel="noopener noreferrer" data-kijs-page-view
                                           title="<?php esc_attr_e('Preview', 'keyideas-jewelry-configurator'); ?>"
                                           aria-label="<?php echo esc_attr(sprintf(/* translators: %s: configurator page, e.g. Engagement Ring */ __('Preview %s page', 'keyideas-jewelry-configurator'), $kijs_row['title'])); ?>">
                                            <i class="ri-eye-line" aria-hidden="true"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <small class="kijs-set-pagename-hint" data-kijs-page-hint role="status" aria-live="polite" hidden></small>
                                <?php if ($kijs_row['exists']) : ?>
                                    <small class="kijs-set-pagename-warning" data-kijs-page-warning hidden>
                                        <?php esc_html_e('The previous page will not be deleted. Delete the old unused page from your store after confirming the new page works.', 'keyideas-jewelry-configurator'); ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                            <div class="kijs-set-page-actions">
                                <?php if ($kijs_row['exists']) : ?>
                                    <?php // Created = the merchant created it or placed its shortcode (KIJS_Admin::catalog_page_rows()). ?>
                                    <span class="kijs-pill<?php echo $kijs_row['status'] === 'publish' ? ' is-done' : ''; ?>" title="<?php echo esc_attr($kijs_row['page']); ?>" data-kijs-page-view>
                                        <?php echo $kijs_row['status'] === 'publish' ? esc_html__('Created', 'keyideas-jewelry-configurator') : esc_html(ucfirst($kijs_row['status'])); ?>
                                    </span>
                                    <?php // Shown by kijs-settings.js once the page name is changed. ?>
                                    <button type="button" class="kijs-btn kijs-btn-outline" data-kijs-page-cancel hidden><?php esc_html_e('Cancel', 'keyideas-jewelry-configurator'); ?></button>
                                    <button type="submit" class="kijs-btn" data-kijs-page-submit hidden><?php esc_html_e('Save page', 'keyideas-jewelry-configurator'); ?></button>
                                <?php else : ?>
                                    <button type="submit" class="kijs-btn" data-kijs-page-submit><?php esc_html_e('Create page', 'keyideas-jewelry-configurator'); ?></button>
                                <?php endif; ?>
                            </div>
                        </form>
                    <?php endforeach; ?>

                    <div class="kijs-set-box-foot">
                        <p class="kijs-set-meta">
                            <?php esc_html_e('Plan:', 'keyideas-jewelry-configurator'); ?> <strong><?php esc_html_e('Free', 'keyideas-jewelry-configurator'); ?></strong>
                            &middot; <a href="<?php echo esc_url($kijs_contact_url); ?>"><?php esc_html_e('Contact Keyideas', 'keyideas-jewelry-configurator'); ?></a>
                        </p>
                    </div>
                </section>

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
