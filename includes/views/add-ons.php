<?php
/**
 * Add-Ons & Integrations page, laid out like the same page of the Pro app (Shopify and the Pro WordPress plugin):
 * Recommended Add-Ons (Add Custom Products, Remove Logo) and Contact Sales to Activate Add-ons.
 *
 * As in the design and the Pro app: Add Custom Products is set up with our team, so its card is never locked;
 * Remove Logo is not part of the Free plan, so its card is locked (grey text and a lock; the image stays in colour). The Pro app's Action Required / updates bars come from its plan and billing; the
 * Free plan has neither, so they are not shown here.
 *
 * Included from KIJS_Admin::render_addons_page(); its variables are local to that method.
 */
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template included from inside a method; its variables are local scope.
if (!defined('ABSPATH')) exit;

$kijs_contact_url  = admin_url('admin.php?page=kijs-contact-us');
$kijs_settings_url = admin_url('admin.php?page=kijs-settings');

// Same add-ons, texts and order as the Pro app (central /api/common-admin/add-ons).
$kijs_addons = [
    [
        'title' => __('Add Custom Products', 'keyideas-jewelry-configurator'),
        'text'  => __('Add your own shank styles, head styles, matching bands, metal types, bracelet chains, charms, and more by sharing your 3D models in .glb format.', 'keyideas-jewelry-configurator'),
        'image' => 'custom-products.gif', // animated, as in the design
        'locked' => false,
    ],
    [
        'title' => __('Remove Logo', 'keyideas-jewelry-configurator'),
        'text'  => __('Remove the Keyideas logo from your storefront for a seamless, white-label brand experience.', 'keyideas-jewelry-configurator'),
        'image' => 'remove-logo.png',
        'locked' => true,
    ],
];
?>
<div class="wrap kijs-admin">
    <div class="kijs-page-header">
        <h1><?php esc_html_e('Add-Ons & Integrations', 'keyideas-jewelry-configurator'); ?></h1>
    </div>

    <section class="kijs-addons" aria-labelledby="kijs-addons-title">
        <h2 class="kijs-addons-title" id="kijs-addons-title"><?php esc_html_e('Recommended Add-Ons', 'keyideas-jewelry-configurator'); ?></h2>
        <p class="kijs-addons-desc">
            <?php
            printf(
                /* translators: 1: "Contact Us" link, 2: "Settings" link */
                esc_html__('To purchase the add-ons please %1$s. You can manage the purchased add-ons through %2$s.', 'keyideas-jewelry-configurator'),
                '<a href="' . esc_url($kijs_contact_url) . '">' . esc_html__('Contact Us', 'keyideas-jewelry-configurator') . '</a>',
                '<a href="' . esc_url($kijs_settings_url) . '">' . esc_html__('Settings', 'keyideas-jewelry-configurator') . '</a>'
            );
            ?>
        </p>

        <div class="kijs-addons-grid">
            <?php foreach ($kijs_addons as $kijs_addon) : ?>
                <article class="kijs-addon<?php echo $kijs_addon['locked'] ? ' is-locked' : ''; ?>">
                    <div class="kijs-addon-image">
                        <img src="<?php echo esc_url(KIJS_URL . 'assets/images/addons/' . $kijs_addon['image']); ?>"
                             alt="<?php echo esc_attr(sprintf(/* translators: %s: add-on name */ __('%s preview', 'keyideas-jewelry-configurator'), $kijs_addon['title'])); ?>"
                             loading="lazy">
                    </div>
                    <div class="kijs-addon-body">
                        <div class="kijs-addon-title-row">
                            <h3 class="kijs-addon-title"><?php echo esc_html($kijs_addon['title']); ?></h3>
                            <?php if ($kijs_addon['locked']) : // Lock of the Add-Ons design (same icon as the Pro app): round shackle, rounded body, keyhole bar. ?>
                            <svg class="kijs-addon-lock" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="<?php esc_attr_e('Locked add-on', 'keyideas-jewelry-configurator'); ?>">
                                <path d="M8.75 10.25V7.75a3.25 3.25 0 0 1 6.5 0v2.5"/>
                                <rect x="5" y="10.25" width="14" height="10.75" rx="4"/>
                                <path d="M12 14.75v1.75"/>
                            </svg>
                            <?php endif; ?>
                        </div>
                        <p class="kijs-addon-text"><?php echo esc_html($kijs_addon['text']); ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="kijs-addons-footer">
            <a class="kijs-btn" href="<?php echo esc_url($kijs_contact_url); ?>"><?php esc_html_e('Contact Sales to Activate Add-ons', 'keyideas-jewelry-configurator'); ?></a>
        </div>
    </section>
</div>
