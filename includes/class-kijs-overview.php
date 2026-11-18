<?php
/**
 * App Overview data: the setup wizard's steps and the configurator pages.
 *
 * Every state is read from data the plugin already stores:
 * - options: kijs_page_id, kijs_store_token;
 * - pages that hold the [kijs_configurator] or [kijs_necklace_configurator] shortcode;
 * - whether WooCommerce is active.
 */
if (!defined('ABSPATH')) exit;

class KIJS_Overview {

    /** Shortcodes that render a configurator, with the label shown for each. */
    const SHORTCODES = [
        'kijs_configurator'          => 'Ring',
        'kijs_necklace_configurator' => 'Jewelry',
    ];

    /**
     * Whether WooCommerce is active. Add to cart needs it.
     */
    public static function has_woocommerce() {
        return class_exists('WooCommerce');
    }

    /**
     * Published or draft pages that contain a configurator shortcode.
     *
     * @return array[] Each: id, title, status, type, shortcodes, url, edit_url, in_menu, is_primary.
     */
    public static function get_configurator_pages() {
        global $wpdb;

        $primary_id = (int) get_option('kijs_page_id');
        $pages      = [];

        foreach (self::SHORTCODES as $shortcode => $type) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin-only read of page content.
            $ids = $wpdb->get_col($wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts}
                 WHERE post_type = 'page' AND post_status IN ('publish', 'draft', 'pending', 'private', 'future')
                   AND post_content LIKE %s
                 ORDER BY ID ASC",
                '%' . $wpdb->esc_like('[' . $shortcode) . '%'
            ));

            foreach ($ids as $id) {
                $id   = (int) $id;
                $post = get_post($id);
                // LIKE also matches longer shortcode names; confirm the exact shortcode.
                if (!$post || !has_shortcode($post->post_content, $shortcode)) {
                    continue;
                }

                // A page can hold both configurators.
                if (isset($pages[$id])) {
                    $pages[$id]['shortcodes'][] = $shortcode;
                    continue;
                }

                $pages[$id] = [
                    'id'         => $id,
                    'title'      => get_the_title($post),
                    'status'     => $post->post_status,
                    'type'       => $type,
                    'shortcodes' => [$shortcode],
                    'url'        => get_permalink($post),
                    'edit_url'   => get_edit_post_link($id, 'raw'),
                    'in_menu'    => self::is_page_in_menu($id),
                    'is_primary' => $id === $primary_id,
                ];
            }
        }

        // The page managed in Settings comes first.
        uasort($pages, function ($a, $b) {
            return (int) $b['is_primary'] - (int) $a['is_primary'];
        });

        return array_values($pages);
    }

    /**
     * Whether a page is linked from a classic menu or a block theme Navigation menu.
     */
    public static function is_page_in_menu($page_id) {
        global $wpdb;

        $page_id = (int) $page_id;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin-only read.
        $in_classic_menu = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->postmeta} object_id
             INNER JOIN {$wpdb->postmeta} object_type
                ON object_type.post_id = object_id.post_id AND object_type.meta_key = '_menu_item_object' AND object_type.meta_value = 'page'
             INNER JOIN {$wpdb->posts} item ON item.ID = object_id.post_id AND item.post_type = 'nav_menu_item' AND item.post_status = 'publish'
             WHERE object_id.meta_key = '_menu_item_object_id' AND object_id.meta_value = %s",
            (string) $page_id
        ));

        if ($in_classic_menu > 0) {
            return true;
        }

        // Block themes: page links in wp_navigation posts carry the page ID, e.g. {"id":61,...}.
        $navigations = get_posts([
            'post_type'      => 'wp_navigation',
            'post_status'    => 'publish',
            'posts_per_page' => 50,
            'no_found_rows'  => true,
        ]);

        foreach ($navigations as $navigation) {
            if (preg_match('/"id"\s*:\s*' . $page_id . '\b/', $navigation->post_content)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The configurator shortcodes and the pages each one is placed on.
     *
     * @param array $pages Result of get_configurator_pages().
     * @return array[] Each: tag, type, pages (pages holding it), published (whether one of them is published).
     */
    public static function get_shortcodes($pages) {
        $shortcodes = [];

        foreach (self::SHORTCODES as $tag => $type) {
            $used = array_values(array_filter($pages, function ($page) use ($tag) {
                return in_array($tag, $page['shortcodes'], true);
            }));

            $shortcodes[] = [
                'tag'       => $tag,
                'type'      => $type,
                'pages'     => $used,
                'published' => (bool) array_filter($used, function ($page) {
                    return $page['status'] === 'publish';
                }),
            ];
        }

        return $shortcodes;
    }

    /**
     * Pricing service connection.
     */
    public static function get_pricing_status() {
        return [
            'connected' => trim((string) get_option('kijs_store_token', '')) !== '',
        ];
    }

    /**
     * The setup steps of the Pro app's Home page, with the state each one has in this plugin.
     * The Shopify app's first step, "App embed", is "Shortcode" here: the shortcode is what loads the configurator.
     *
     * Shortcode, Plan and Store pages are required. Filter & Pricing (store-wise pricing service; the Pro filters show as a preview) and Appearance are optional;
     * Appearance is set in its step (or on the Appearance page) and is complete once marked Done.
     *
     * @param array $pages   Result of get_configurator_pages().
     * @param array $pricing Result of get_pricing_status().
     * @return array[] Each: key, title, done, optional, pro.
     */
    public static function get_setup_steps($pages, $pricing) {
        $published = array_filter($pages, function ($page) {
            return $page['status'] === 'publish';
        });

        return [
            [
                'key'      => 'shortcode',
                'title'    => __('Shortcode', 'keyideas-jewelry-configurator'),
                'done'     => !empty($pages), // A shortcode is placed on at least one page.
                'optional' => false,
                'pro'      => false,
            ],
            [
                'key'      => 'plan',
                'title'    => __('Plan', 'keyideas-jewelry-configurator'),
                'done'     => true, // The Free plan is always active and has no end date.
                'optional' => false,
                'pro'      => false,
            ],
            [
                'key'      => 'pages',
                'title'    => __('Store pages', 'keyideas-jewelry-configurator'),
                // Shoppers need a published page, and WooCommerce for add to cart.
                'done'     => !empty($published) && self::has_woocommerce(),
                'optional' => false,
                'pro'      => false,
            ],
            [
                'key'      => 'pricing',
                'title'    => __('Filter & Pricing', 'keyideas-jewelry-configurator'),
                'done'     => $pricing['connected'],
                'optional' => true,
                'pro'      => false,
            ],
            [
                'key'      => 'appearance',
                'title'    => __('Appearance', 'keyideas-jewelry-configurator'),
                'done'     => (bool) get_option(KIJS_Appearance::STEP_OPTION, false), // set by Done in the step
                'optional' => true,
                'pro'      => false,
            ],
        ];
    }

    /**
     * Index of the step the wizard opens on: the first required step left to do,
     * then the first optional one, as in the Pro app.
     *
     * @param array $steps Result of get_setup_steps().
     */
    public static function get_initial_step($steps) {
        foreach ([false, true] as $optional) {
            foreach ($steps as $index => $step) {
                if ($step['optional'] === $optional && !$step['done']) {
                    return $index;
                }
            }
        }

        return 0;
    }
}
