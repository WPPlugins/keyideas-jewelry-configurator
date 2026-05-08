<?php
if (!defined('ABSPATH')) exit;

class KIJS_Admin {

    public function __construct() {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_init', [$this, 'settings']);
    }

    public function menu() {
        add_menu_page(
            'Jewelry Configurator',
            'Jewelry Configurator',
            'manage_options',
            'kijs-settings',
            [$this, 'page'],
            'dashicons-admin-customizer'
        );
    }

    public function settings() {
        register_setting(
            'kijs_settings',
            'kijs_page_slug',
            [
                'type'              => 'string',
                'sanitize_callback' => [$this, 'update_page_slug'],
                'show_in_rest'      => false,
            ]
        );
    }
    /*
     * Sanitize the page slug input
     */
    public function sanitize_page_slug($input) {
        if (!is_string($input)) {
            return 'kijs_jewelry_configurator';
        }
        
        // Remove special characters and convert to lowercase
        $sanitized = sanitize_text_field($input);
        $sanitized = strtolower($sanitized);
        $sanitized = preg_replace('/[^a-z0-9_-]/', '', $sanitized);
        
        return !empty($sanitized) ? $sanitized : 'kijs_jewelry_configurator';
    }

    public function update_page_slug($input) {
        $slug = $this->sanitize_page_slug($input);
        $page_id = (int) get_option('kijs_page_id');

        if (!$page_id) {
            return $slug;
        }

        $page = get_post($page_id);
        if (!$page || $page->post_type !== 'page') {
            return $slug;
        }

        $unique_slug = wp_unique_post_slug($slug, $page_id, $page->post_status, $page->post_type, (int) $page->post_parent);

        $result = wp_update_post([
            'ID'        => $page_id,
            'post_name' => $unique_slug,
        ], true);

        if (is_wp_error($result)) {
            add_settings_error(
                'kijs_page_slug',
                'kijs_page_slug_update_failed',
                __('Could not update the configurator page slug.', 'keyideas-jewelry-configurator'),
                'error'
            );

            return get_option('kijs_page_slug', 'kijs_jewelry_configurator');
        }

        flush_rewrite_rules(false);

        return $unique_slug;
    }

    public function page() {

        $page_id   = get_option('kijs_page_id');
        $page_slug = get_option('kijs_page_slug', 'kijs_jewelry_configurator');
        $page_url  = $page_id ? get_permalink($page_id) : '#';
        ?>

        <div class="wrap">
            <h1>Jewelry Configurator Settings</h1>

            <form method="post" action="options.php">
                <?php settings_fields('kijs_settings'); ?>

                <table class="form-table">

                    <tr>
                        <th>Page Slug</th>
                        <td>
                            <input type="text"
                                   name="kijs_page_slug"
                                   value="<?php echo esc_attr($page_slug); ?>"
                                   class="regular-text">
                        </td>
                    </tr>

                    <tr>
                        <th>Configurator Page</th>
                        <td>
                            <a href="<?php echo esc_url($page_url); ?>" target="_blank">
                                Open Page
                            </a>
                        </td>
                    </tr>

                    <tr>
                        <th>Plan</th>
                        <td><strong>Free</strong></td>
                    </tr>

                    <tr>
                        <th>Contact</th>
                        <td>
                            <a href="https://www.keyideasinfotech.com/contact-us/" target="_blank">
                                Contact Keyideas
                            </a>
                        </td>
                    </tr>

                </table>

                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}

