<?php
/**
 * Appearance page, laid out like the Appearance page of the Pro app: Language & Region, General
 * Appearance, Typography, Audio, Configurator Layout, FAQ and Product schema, with Preview in New Tab and a save bar.
 *
 * The controls are drawn by assets/kijs-appearance.js from the store's settings (KIJS_Admin::ajax_ap_load)
 * and saved section by section (KIJS_Admin::ajax_ap_save); languages and translation uploads save at once,
 * as in the Pro app. Included from KIJS_Admin::render_appearance_page().
 */
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template included from inside a method; its variables are local scope.
if (!defined('ABSPATH')) exit;

$kijs_sections = [
    'language'   => [__('Language & Region', 'keyideas-jewelry-configurator'), __('Choose supported language options and manage ring sizes for your app', 'keyideas-jewelry-configurator')],
    'general'    => [__('General Appearance', 'keyideas-jewelry-configurator'), __('Colors should match your theme for a consistent brand experience', 'keyideas-jewelry-configurator')],
    'typography' => [__('Typography', 'keyideas-jewelry-configurator'), __('Manage font families, sizes, and colors across your storefront', 'keyideas-jewelry-configurator')],
    'audio'      => [__('Audio', 'keyideas-jewelry-configurator'), __('Play a short sound when shoppers change an option', 'keyideas-jewelry-configurator')],
    'layout'     => [__('Configurator Layout', 'keyideas-jewelry-configurator'), __("Choose a layout style for the configurator to match your store's theme", 'keyideas-jewelry-configurator')],
    'faq'        => [__('FAQ Section', 'keyideas-jewelry-configurator'), __('Show questions and answers below the configurator (Style 5.1 and Style 5.2)', 'keyideas-jewelry-configurator')],
    'seo'        => [__('Product schema (SEO)', 'keyideas-jewelry-configurator'), __('Add Google product schema and a "Prices from X to Y" line to configurator pages.', 'keyideas-jewelry-configurator')],
];
?>
<div class="wrap kijs-admin kijs-settings-page kijs-appearance-page" data-kijs-ap>
    <div class="kijs-page-header kijs-ap-header">
        <h1><?php esc_html_e('Appearance', 'keyideas-jewelry-configurator'); ?></h1>
        <a class="kijs-btn kijs-btn-outline" href="#" target="_blank" rel="noopener noreferrer" data-kijs-ap-preview hidden>
            <?php esc_html_e('Preview in New Tab', 'keyideas-jewelry-configurator'); ?> <i class="ri-external-link-line" aria-hidden="true"></i>
        </a>
    </div>

    <p class="kijs-ap-notice" role="status" data-kijs-ap-notice hidden></p>

    <div class="kijs-fp-state" data-kijs-ap-state>
        <span class="kijs-fp-dots" aria-hidden="true"><span></span><span></span><span></span></span>
        <p><?php esc_html_e('Loading your appearance settings…', 'keyideas-jewelry-configurator'); ?></p>
    </div>

    <?php $kijs_number = 0; ?>
    <?php foreach ($kijs_sections as $kijs_key => $kijs_section) : ?>
        <?php $kijs_number++; ?>
        <details class="kijs-card kijs-set-section kijs-ap-section" open data-kijs-ap-section="<?php echo esc_attr($kijs_key); ?>" hidden>
            <summary class="kijs-set-section-head">
                <span class="kijs-set-num" aria-hidden="true"><?php echo esc_html((string) $kijs_number); ?></span>
                <span class="kijs-set-section-text">
                    <span class="kijs-set-section-title"><?php echo esc_html($kijs_section[0]); ?></span>
                    <span class="kijs-set-section-desc"><?php echo esc_html($kijs_section[1]); ?></span>
                </span>
                <i class="ri-arrow-up-s-line kijs-set-chevron" aria-hidden="true"></i>
            </summary>
            <div class="kijs-ap-body" data-kijs-ap-body="<?php echo esc_attr($kijs_key); ?>"></div>
        </details>
    <?php endforeach; ?>

    <!-- Save bar: shows while there are unsaved changes, as in the Pro app -->
    <div class="kijs-fp-savebar kijs-ap-savebar" data-kijs-ap-savebar hidden>
        <p role="status" aria-live="polite" data-kijs-ap-status><?php esc_html_e('Unsaved changes', 'keyideas-jewelry-configurator'); ?></p>
        <div>
            <button type="button" class="kijs-btn kijs-btn-outline" data-kijs-ap-discard><?php esc_html_e('Discard', 'keyideas-jewelry-configurator'); ?></button>
            <button type="button" class="kijs-btn" data-kijs-ap-save><i class="ri-save-3-line" aria-hidden="true"></i> <?php esc_html_e('Save', 'keyideas-jewelry-configurator'); ?></button>
        </div>
    </div>
</div>
