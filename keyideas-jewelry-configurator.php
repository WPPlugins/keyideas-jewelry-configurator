<?php
/*
* Plugin Name: Keyideas Jewelry Configurator
* Author URI: https://www.keyideasinfotech.com/
* Description: 3D jewelry configurator for WordPress and WooCommerce with ring and bracelet customization.
* Version: 1.0.10
* Author:      Keyideas
* License: GPL v2 or later
* License URI: https://www.gnu.org/licenses/gpl-2.0.html
* Text Domain: keyideas-jewelry-configurator
*/


if (!defined('ABSPATH')) exit;

define('KIJS_PATH', plugin_dir_path(__FILE__));
define('KIJS_URL', plugin_dir_url(__FILE__));

require_once KIJS_PATH . 'includes/class-kijs-activator.php';
require_once KIJS_PATH . 'includes/class-kijs-deactivator.php';
require_once KIJS_PATH . 'includes/class-kijs-shortcode.php';
require_once KIJS_PATH . 'includes/class-kijs-admin.php';

register_activation_hook(__FILE__, ['KIJS_Activator', 'activate']);
register_deactivation_hook(__FILE__, ['KIJS_Deactivator', 'deactivate']);

new KIJS_Shortcode();
new KIJS_Admin();

/**
 * Show page link after deactivation
 */
add_action('admin_notices', function () {
    if (!isset($_GET['deactivated'])) return;

    $page_id = get_option('kijs_page_id');
    if (!$page_id) return;

    echo '<div class="notice notice-warning">
        <p>
            Jewelry Configurator plugin is deactivated. 
            <a href="' . esc_url(get_permalink($page_id)) . '" target="_blank">
                Open Configurator Page
            </a>
        </p>
    </div>';
});

add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {

    $settings_link = '<a href="' . admin_url('admin.php?page=kijs-settings') . '">Settings</a>';

    $page_id = get_option('kijs_page_id');
    if ($page_id) {
        $page_link = '<a href="' . get_permalink($page_id) . '" target="_blank">Open Page</a>';
        array_unshift($links, $page_link);
    }

    array_unshift($links, $settings_link);

    return $links;
});



