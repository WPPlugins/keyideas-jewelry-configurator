<?php
if (!defined('ABSPATH')) exit;

class KIJS_Activator {

    public static function activate() {
        if (get_option('kijs_page_id')) {
            return;
        }

        $slug = class_exists('KIJS_Admin')
            ? KIJS_Admin::get_default_page_slug()
            : 'ring-customizer';

        $existing_page = get_page_by_path($slug, OBJECT, 'page');
        if ($existing_page && $existing_page->post_type === 'page') {
            update_option('kijs_page_id', (int) $existing_page->ID);
            update_option('kijs_page_slug', $slug);
            update_post_meta((int) $existing_page->ID, '_kijs_managed_page', 1);
            return;
        }

        if (class_exists('KIJS_Admin')) {
            $page_id = KIJS_Admin::create_configurator_page($slug);
        } else {
            $page_id = wp_insert_post([
                'post_title'   => 'Ring Customizer',
                'post_name'    => $slug,
                'post_content' => '[kijs_configurator]',
                'post_status'  => 'publish',
                'post_type'    => 'page',
            ], true);
        }

        if (!is_wp_error($page_id) && (int) $page_id > 0) {
            update_option('kijs_page_id', (int) $page_id);
            update_option('kijs_page_slug', $slug);
            update_post_meta((int) $page_id, '_kijs_managed_page', 1);
        }
    }
}
