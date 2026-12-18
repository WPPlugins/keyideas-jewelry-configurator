<?php
/**
 * Keyideas Jewelry Configurator
 *
 * @package       KeyideasJewelryConfigurator
 * @author        Keyideas Infotech Pvt. Ltd.
 * @version       2.0.10
 *
 * @wordpress-plugin
 * Plugin Name:          Keyideas Jewelry Configurator
 * Description:          <code><strong>Keyideas Jewelry Configurator</strong></code> A 3D jewelry configurator for WooCommerce: customers design rings, bracelets, and necklaces with a real-time 3D preview, then add the configured piece to the cart.
 * Version:              2.0.10
 * Author:               Keyideas
 * Author URI:           https://www.keyideasinfotech.com/
 * Text Domain:          keyideas-jewelry-configurator
 * Requires at least:    5.8
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 9.0
 * WC tested up to:      11.3
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 */


if (!defined('ABSPATH')) exit;

define('KIJS_PATH', plugin_dir_path(__FILE__));
define('KIJS_URL', plugin_dir_url(__FILE__));
define('KIJS_HOME_FILE', __FILE__);
define('KIJS_VERSION', '2.0.10');

// Keyideas contact details and links.
define('KIJS_SUPPORT_EMAIL', 'sales@keyideasinfotech.com');
define('KIJS_PRO_URL', 'https://www.keyideasinfotech.com/industries/retail-ecommerce/jewelry/3d-configurator-design-studio/');
// Contact Us button on the Premium plan card (Plan page).
define('KIJS_PLAN_CONTACT_URL', 'https://apps.keyideasinfotech.com/pages/jewelith');

// Central Jewelith app (pricing service) the plugin connects to: Connect Store, pricing, appearance.
// Set KIJS_API_BASE_URL in wp-config.php to use another one; without it this one is used.
if (!defined('KIJS_API_BASE_URL')) {
    define('KIJS_API_BASE_URL', 'https://jewelith-central.apps.keyideasglobal.com');
    // define('KIJS_API_BASE_URL', 'https://jewelith-central-dev-omega.vercel.app');
}

// Keyideas forms service (Contact Us form). The app key must be registered with the service.
define('KIJS_FORMS_LOADER_URL', 'https://apps-manager.apps.keyideasglobal.com/forms/loader.js');
define('KIJS_FORMS_APP_KEY', 'app_ring_builder');

// Apps Manager support ticket widget ("Need help?" button) on the plugin's admin pages.
// The widget key is a public embed key; it is the Jewelith app's key, shared with the Shopify app.
define('KIJS_SUPPORT_WIDGET_URL', 'https://apps-manager.apps.keyideasglobal.com/support/widget.js');
define('KIJS_SUPPORT_APP_ID', 'app_5bf2929f9c304c569d2808ddebbd9f6b');
define('KIJS_SUPPORT_WIDGET_KEY', 'am_support_embed_K8ZRFG47sAIBb1d7wyQYaSzjH75YU33Ewm8XsKUfQBk');

/**
 * Declare compatibility with WooCommerce features.
 *
 * - custom_order_tables (HPOS): orders are only touched through WC_Order_Item APIs.
 * - cart_checkout_blocks: cart item data and line item meta hooks run under Store API checkout.
 */
function kijs_declare_wc_compatibility() {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', KIJS_HOME_FILE, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', KIJS_HOME_FILE, true);
    }
}
add_action('before_woocommerce_init', 'kijs_declare_wc_compatibility');

require_once KIJS_PATH . 'includes/class-kijs-activator.php';
require_once KIJS_PATH . 'includes/class-kijs-deactivator.php';
require_once KIJS_PATH . 'includes/class-kijs-shortcode.php';
require_once KIJS_PATH . 'includes/class-kijs-admin.php';
require_once KIJS_PATH . 'includes/class-kijs-overview.php';
require_once KIJS_PATH . 'includes/class-kijs-filter-pricing.php';
require_once KIJS_PATH . 'includes/class-kijs-appearance.php';
require_once KIJS_PATH . 'includes/class-kijs-deactivation-feedback.php';
require_once KIJS_PATH . 'includes/class-kijs-product-schema.php';

register_activation_hook(__FILE__, ['KIJS_Activator', 'activate']);
register_deactivation_hook(__FILE__, ['KIJS_Deactivator', 'deactivate']);

new KIJS_Shortcode();
new KIJS_Admin();
new KIJS_Product_Schema(); // noindex + sitemap exclusion of the configurator's products
if (is_admin()) {
    new KIJS_Deactivation_Feedback(); // feedback dialog when deactivating on the Plugins screen
}

/**
 * Show page link after deactivation
 */
add_action('admin_notices', function () {
    if (!isset($_GET['deactivated'])) return;

    $page_id = get_option('kijs_page_id');
    if (!$page_id) return;

    echo '<div class="notice notice-warning">
        <p>
            Keyideas Jewelry Configurator plugin is deactivated. 
            <a href="' . esc_url(get_permalink($page_id)) . '" target="_blank">
                Open Configurator Page
            </a>
        </p>
    </div>';
});

/**
 * Add "Settings" (before Deactivate) and "Go Pro" links to the plugin row on the Plugins screen.
 *
 * Settings opens the plugin settings page; Go Pro is a plain link to the vendor site.
 *
 * @param array $links Plugin action links.
 * @return array Action links including the Settings and Go Pro links.
 */
function kijs_plugin_action_links($links) {
    if (current_user_can('manage_options')) {
        array_unshift($links, sprintf(
            '<a href="%s" target="_blank">%s</a>',
            esc_url(admin_url('admin.php?page=kijs-settings')),
            esc_html__('Settings', 'keyideas-jewelry-configurator')
        ));
    }

    $links[] = sprintf(
        '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
        esc_url(KIJS_PRO_URL),
        esc_html__('Go Pro', 'keyideas-jewelry-configurator')
    );

    return $links;
}
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'kijs_plugin_action_links');

/**
 * Add "Documentation", "Support" and "Services" links after "View details" in the plugin row on the Plugins screen.
 *
 * @param array  $links Plugin row meta links (version, author, view details).
 * @param string $file  Plugin basename of the row.
 * @return array Row meta links, with the extra links for this plugin's row.
 */
function kijs_plugin_row_meta($links, $file) {
    if (plugin_basename(KIJS_HOME_FILE) !== $file) {
        return $links;
    }

    $extra = [
        ['https://www.keyideasinfotech.com/industries/retail-ecommerce/jewelry/3d-configurator-design-studio/', 'dashicons-media-document', __('Documentation', 'keyideas-jewelry-configurator')],
        ['https://www.keyideasinfotech.com/contact-us/', 'dashicons-sos', __('Support', 'keyideas-jewelry-configurator')],
        ['https://www.keyideasinfotech.com/ecommerce-development/', 'dashicons-admin-tools', __('Services', 'keyideas-jewelry-configurator')],
    ];

    foreach ($extra as $link) {
        $links[] = sprintf(
            '<a href="%s" target="_blank" rel="noopener noreferrer"><span class="dashicons %s" aria-hidden="true" style="font-size:16px;width:16px;height:16px;margin-right:3px;vertical-align:text-bottom;"></span>%s</a>',
            esc_url($link[0]),
            esc_attr($link[1]),
            esc_html($link[2])
        );
    }

    return $links;
}
add_filter('plugin_row_meta', 'kijs_plugin_row_meta', 10, 2);
