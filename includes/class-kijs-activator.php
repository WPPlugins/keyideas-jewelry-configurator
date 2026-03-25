<?php
if (!defined('ABSPATH')) exit;

class KIJS_Activator {

    public static function activate() {

        if (!get_option('kijs_page_id')) {

            $slug = 'kijs_jewelry_configurator';

            $page_id = wp_insert_post([
                'post_title'   => 'Jewelry Configurator',
                'post_name'    => $slug, // UNIQUE & PREFIXED
                'post_content' => '[kijs_configurator]',
                'post_status'  => 'publish',
                'post_type'    => 'page'
            ]);

            if (!is_wp_error($page_id)) {
                update_option('kijs_page_id', $page_id);
                update_option('kijs_page_slug', $slug);
            }
        }
    }
}
