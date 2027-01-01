<?php
/**
 * Product schema (SEO) for the configurator pages, and noindex for the products Add to cart creates.
 *
 * Google does not read the configurator inside its iframe, so when the merchant turns this on (Appearance →
 * Product schema (SEO)) each configurator shortcode also prints, in the page HTML: a JSON-LD Product with an
 * AggregateOffer (lowest and highest price, in the WooCommerce currency) and a visible "Prices from X to Y"
 * line. The price range comes from the store's price lists on the Jewelith pricing service
 * (/api/wordpress/product-schema, cached 12 hours); a starting / highest price entered here is used instead
 * when set, and is the only source when the service has no prices for the site.
 *
 * Products created by the configurator (meta _kijs_configurator, or the KIJS- SKU of older ones) get
 * noindex and are left out of the Yoast SEO and Rank Math sitemaps. They stay purchasable.
 */
if (!defined('ABSPATH')) exit;

class KIJS_Product_Schema {

    /** WordPress option: ['enabled' => bool, 'prices' => [kind => ['low' => float|null, 'high' => float|null]]]. */
    const OPTION = 'kijs_product_schema';

    /** Transient prefix of the pricing service's answer per configurator (12 hours; 10 minutes after a failure). */
    const TRANSIENT = 'kijs_schema_';

    /** Meta key set on every product the configurator creates. */
    const PRODUCT_META = '_kijs_configurator';

    /** SKU prefix of the configurator's products (older ones have no PRODUCT_META). */
    const SKU_PREFIX = 'KIJS-';

    /** Configurators, as the catalog pages name them. */
    public static function kinds() {
        return [
            'engagement'    => __('Engagement', 'keyideas-jewelry-configurator'),
            'wedding'       => __('Wedding', 'keyideas-jewelry-configurator'),
            'necklace'      => __('Necklace', 'keyideas-jewelry-configurator'),
            'bracelet'      => __('Bracelet', 'keyideas-jewelry-configurator'),
            'bead-bracelet' => __('Bead Bracelet', 'keyideas-jewelry-configurator'),
        ];
    }

    /** Configurators shown by a page: the older ring and jewelry pages show several. */
    public static function kinds_of($page_kind) {
        if ($page_kind === 'ring') {
            return ['engagement', 'wedding'];
        }
        if ($page_kind === 'jewelry') {
            return ['necklace', 'bracelet', 'bead-bracelet'];
        }
        return isset(self::kinds()[$page_kind]) ? [$page_kind] : [];
    }

    private static function price_or_null($value) {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }
        $number = round((float) $value, 2);
        return $number > 0 ? $number : null;
    }

    /** Saved setting (off until the merchant turns it on). */
    public static function settings() {
        $saved = get_option(self::OPTION, []);
        $saved = is_array($saved) ? $saved : [];
        $prices = [];
        foreach (array_keys(self::kinds()) as $kind) {
            $row = isset($saved['prices'][$kind]) && is_array($saved['prices'][$kind]) ? $saved['prices'][$kind] : [];
            $prices[$kind] = [
                'low'  => self::price_or_null(isset($row['low']) ? $row['low'] : null),
                'high' => self::price_or_null(isset($row['high']) ? $row['high'] : null),
            ];
        }
        return [
            'enabled' => !empty($saved['enabled']),
            'prices'  => $prices,
        ];
    }

    /**
     * Checks and saves the Appearance page's Product schema section.
     *
     * @return true|WP_Error
     */
    public static function save($value) {
        $value = is_array($value) ? $value : [];
        $prices = [];
        foreach (array_keys(self::kinds()) as $kind) {
            $row = isset($value['prices'][$kind]) && is_array($value['prices'][$kind]) ? $value['prices'][$kind] : [];
            foreach (['low', 'high'] as $field) {
                $raw = isset($row[$field]) ? trim((string) $row[$field]) : '';
                if ($raw !== '' && (!is_numeric($raw) || (float) $raw < 0)) {
                    return new WP_Error('kijs_schema_price', __('Prices must be numbers of 0 or more.', 'keyideas-jewelry-configurator'));
                }
            }
            $low = self::price_or_null(isset($row['low']) ? $row['low'] : null);
            $high = self::price_or_null(isset($row['high']) ? $row['high'] : null);
            if ($low !== null && $high !== null && $high < $low) {
                return new WP_Error('kijs_schema_range', __('The highest price must not be below the starting price.', 'keyideas-jewelry-configurator'));
            }
            $prices[$kind] = ['low' => $low, 'high' => $high];
        }
        update_option(self::OPTION, ['enabled' => !empty($value['enabled']), 'prices' => $prices], false);
        return true;
    }

    /* ---------- price range ---------- */

    private static function store_key() {
        $host = wp_parse_url(home_url(), PHP_URL_HOST);
        $host = is_string($host) ? strtolower(trim($host)) : '';
        return preg_replace('/^www\./', '', $host);
    }

    private static function api_base() {
        $base = defined('KIJS_API_BASE_URL') && is_string(KIJS_API_BASE_URL) && trim(KIJS_API_BASE_URL) !== ''
            ? KIJS_API_BASE_URL
            : 'https://jewelith-central.apps2.keyideasglobal.com';
        return untrailingslashit(trim($base));
    }

    private static function api_key() {
        if (defined('KIJS_PRICING_API_KEY') && is_string(KIJS_PRICING_API_KEY) && trim(KIJS_PRICING_API_KEY) !== '') {
            return trim(KIJS_PRICING_API_KEY);
        }
        return trim((string) get_option('kijs_pricing_api_key', ''));
    }

    /**
     * Pricing service answer for a page kind (schema + pageMeta). Cached 12 hours.
     *
     * @return array{schema: ?array, pageMeta: ?array, centralEnabled: bool}
     */
    public static function remote_seo($page_kind) {
        $key = self::TRANSIENT . md5(self::api_base() . '|' . self::store_key() . '|' . $page_kind);
        $cached = get_transient($key);
        if (is_array($cached)) {
            return [
                'schema' => isset($cached['schema']) && is_array($cached['schema']) ? $cached['schema'] : null,
                'pageMeta' => isset($cached['pageMeta']) && is_array($cached['pageMeta']) ? $cached['pageMeta'] : null,
                'centralEnabled' => !empty($cached['centralEnabled']),
            ];
        }

        $api_key = self::api_key();
        if ($api_key === '') {
            set_transient($key, ['schema' => null, 'pageMeta' => null, 'centralEnabled' => false], 10 * MINUTE_IN_SECONDS);
            return ['schema' => null, 'pageMeta' => null, 'centralEnabled' => false];
        }

        $response = wp_remote_get(
            add_query_arg(['store' => self::store_key(), 'kind' => $page_kind], self::api_base() . '/api/wordpress/product-schema'),
            [
                'timeout' => 5,
                'headers' => ['Accept' => 'application/json', 'X-Pricing-Api-Key' => $api_key],
            ]
        );
        $status = is_wp_error($response) ? 0 : (int) wp_remote_retrieve_response_code($response);
        if ($status !== 200) {
            set_transient($key, ['schema' => null, 'pageMeta' => null, 'centralEnabled' => false], 10 * MINUTE_IN_SECONDS);
            return ['schema' => null, 'pageMeta' => null, 'centralEnabled' => false];
        }

        $payload = json_decode((string) wp_remote_retrieve_body($response), true);
        $schema = is_array($payload) && isset($payload['schema']) && is_array($payload['schema']) ? $payload['schema'] : null;
        $page_meta = is_array($payload) ? self::sanitize_page_meta($payload['pageMeta'] ?? null) : null;
        $central_enabled = is_array($payload) && !empty($payload['centralEnabled']);
        set_transient(
            $key,
            ['schema' => $schema, 'pageMeta' => $page_meta, 'centralEnabled' => $central_enabled],
            12 * HOUR_IN_SECONDS
        );
        return ['schema' => $schema, 'pageMeta' => $page_meta, 'centralEnabled' => $central_enabled];
    }

    /** @deprecated Use remote_seo(). */
    public static function remote_schema($page_kind) {
        return self::remote_seo($page_kind)['schema'];
    }

    /** @param mixed $page_meta */
    public static function sanitize_page_meta($page_meta) {
        if (!is_array($page_meta)) {
            return null;
        }
        $title = sanitize_text_field(isset($page_meta['title']) ? (string) $page_meta['title'] : '');
        if ($title === '') {
            return null;
        }
        $image_width = isset($page_meta['imageWidth']) && is_numeric($page_meta['imageWidth']) ? (int) $page_meta['imageWidth'] : 1200;
        $image_height = isset($page_meta['imageHeight']) && is_numeric($page_meta['imageHeight']) ? (int) $page_meta['imageHeight'] : 630;

        return [
            'title' => $title,
            'metaDescription' => sanitize_text_field(isset($page_meta['metaDescription']) ? (string) $page_meta['metaDescription'] : ''),
            'ogTitle' => sanitize_text_field(isset($page_meta['ogTitle']) ? (string) $page_meta['ogTitle'] : $title),
            'ogDescription' => sanitize_text_field(isset($page_meta['ogDescription']) ? (string) $page_meta['ogDescription'] : ''),
            'image' => isset($page_meta['image']) ? esc_url_raw((string) $page_meta['image'], ['https']) : '',
            'imageWidth' => $image_width > 0 ? $image_width : 1200,
            'imageHeight' => $image_height > 0 ? $image_height : 630,
            'imageType' => sanitize_text_field(isset($page_meta['imageType']) ? (string) $page_meta['imageType'] : 'image/jpeg'),
            'imageAlt' => sanitize_text_field(isset($page_meta['imageAlt']) ? (string) $page_meta['imageAlt'] : $title),
            'ogType' => sanitize_text_field(isset($page_meta['ogType']) ? (string) $page_meta['ogType'] : 'website'),
        ];
    }

    /** Default og:image from the Jewelith central host (same assets as Shopify SEO). */
    public static function default_share_image($page_kind) {
        $jewelry_kinds = ['necklace', 'bracelet', 'bead-bracelet', 'jewelry'];
        $path = in_array($page_kind, $jewelry_kinds, true) ? '/seo/preview-jewelry.webp' : '/seo/preview-ring.webp';
        return esc_url_raw(untrailingslashit(self::api_base()) . $path, ['https']);
    }

    /** Local defaults when central has not sent pageMeta (Appearance SEO off on central). */
    public static function default_page_meta($page_kind) {
        $defaults = [
            'engagement' => ['title' => 'Diamond Engagement Rings', 'metaDescription' => 'Explore our exclusive collection of diamond engagement rings.', 'ogTitle' => 'Diamond Engagement Rings', 'ogDescription' => 'Discover and customize your perfect diamond engagement ring.', 'imageAlt' => 'Diamond Engagement Ring'],
            'wedding' => ['title' => 'Wedding Rings & Bands', 'metaDescription' => 'Explore our collection of custom wedding rings and bands.', 'ogTitle' => 'Wedding Rings & Bands', 'ogDescription' => 'Design and customize your perfect wedding ring in 3D.', 'imageAlt' => 'Wedding Ring'],
            'necklace' => ['title' => 'Custom Necklaces', 'metaDescription' => 'Design a custom necklace with charms and metals in 3D.', 'ogTitle' => 'Custom Necklaces', 'ogDescription' => 'Create your perfect necklace with our 3D jewelry configurator.', 'imageAlt' => 'Custom Necklace'],
            'bracelet' => ['title' => 'Custom Bracelets', 'metaDescription' => 'Design a custom bracelet with charms in 3D.', 'ogTitle' => 'Custom Bracelets', 'ogDescription' => 'Customize your bracelet with our interactive 3D builder.', 'imageAlt' => 'Custom Bracelet'],
            'bead-bracelet' => ['title' => 'Bead Bracelet Customizer', 'metaDescription' => 'Design a custom bead bracelet with gemstones in 3D.', 'ogTitle' => 'Bead Bracelet Customizer', 'ogDescription' => 'Build your bead bracelet with our 3D configurator.', 'imageAlt' => 'Bead Bracelet'],
            'ring' => ['title' => 'Custom Rings', 'metaDescription' => 'Design engagement and wedding rings in 3D.', 'ogTitle' => 'Custom Rings', 'ogDescription' => 'Customize your ring with our 3D jewelry studio.', 'imageAlt' => 'Custom Ring'],
            'jewelry' => ['title' => 'Custom Jewelry', 'metaDescription' => 'Design necklaces and bracelets in 3D.', 'ogTitle' => 'Custom Jewelry', 'ogDescription' => 'Create custom jewelry with our 3D configurator.', 'imageAlt' => 'Custom Jewelry'],
        ];
        $row = isset($defaults[$page_kind]) ? $defaults[$page_kind] : $defaults['engagement'];
        return self::sanitize_page_meta(array_merge($row, ['ogType' => 'website', 'image' => '', 'imageWidth' => 1200, 'imageHeight' => 630, 'imageType' => 'image/jpeg']));
    }

    /** @param array $meta sanitize_page_meta() shape */
    public static function render_page_meta_tags($meta, $canonical, $brand) {
        if (class_exists('Jewelith_Storefront')) {
            return Jewelith_Storefront::render_page_meta_tags($meta, $canonical, $brand);
        }
        $brand = sanitize_text_field((string) $brand);
        $title_base = $meta['title'];
        $document_title = $brand ? $title_base . ' | ' . $brand : $title_base;
        $canonical = esc_url($canonical);
        $og_title = $meta['ogTitle'] ?: $title_base;
        $og_description = $meta['ogDescription'] ?: $meta['metaDescription'];
        $tags = ['<title>' . esc_html($document_title) . '</title>'];
        if ($meta['metaDescription'] !== '') {
            $tags[] = '<meta name="description" content="' . esc_attr($meta['metaDescription']) . '">';
        }
        if ($canonical) {
            $tags[] = '<link rel="canonical" href="' . esc_attr($canonical) . '">';
            $tags[] = '<meta property="og:url" content="' . esc_attr($canonical) . '">';
        }
        if ($brand !== '') {
            $tags[] = '<meta property="og:site_name" content="' . esc_attr($brand) . '">';
        }
        $tags[] = '<meta property="og:type" content="' . esc_attr($meta['ogType'] ?: 'website') . '">';
        $tags[] = '<meta property="og:title" content="' . esc_attr($og_title) . '">';
        if ($og_description !== '') {
            $tags[] = '<meta property="og:description" content="' . esc_attr($og_description) . '">';
        }
        if ($meta['image'] !== '') {
            $tags[] = '<meta property="og:image" content="' . esc_attr($meta['image']) . '">';
            $tags[] = '<meta property="og:image:width" content="' . esc_attr((string) $meta['imageWidth']) . '">';
            $tags[] = '<meta property="og:image:height" content="' . esc_attr((string) $meta['imageHeight']) . '">';
            $tags[] = '<meta property="og:image:type" content="' . esc_attr($meta['imageType'] ?: 'image/webp') . '">';
            $tags[] = '<meta property="og:image:alt" content="' . esc_attr($meta['imageAlt'] ?: $meta['title']) . '">';
        }
        $tags[] = '<meta name="twitter:card" content="summary_large_image">';
        $tags[] = '<meta name="twitter:title" content="' . esc_attr($og_title) . '">';
        if ($og_description !== '') {
            $tags[] = '<meta name="twitter:description" content="' . esc_attr($og_description) . '">';
        }
        if ($meta['image'] !== '') {
            $tags[] = '<meta name="twitter:image" content="' . esc_attr($meta['image']) . '">';
        }
        return implode("\n", $tags) . "\n";
    }

    /** Map a page slug to a configurator kind (custom slugs like engagement-configurator). */
    public static function page_kind_from_slug($slug) {
        $slug = sanitize_title((string) $slug);
        if ($slug === '') {
            return '';
        }
        if (class_exists('KIJS_Admin')) {
            foreach (KIJS_Admin::catalog_pages() as $kind => $config) {
                $catalog_slug = isset($config['slug']) ? sanitize_title((string) $config['slug']) : '';
                if ($catalog_slug !== '' && ($slug === $catalog_slug || $slug === $catalog_slug . '-configurator')) {
                    return (string) $kind;
                }
            }
        }
        $hints = [
            'engagement' => 'engagement',
            'wedding' => 'wedding',
            'necklace' => 'necklace',
            'bracelet' => 'bracelet',
            'bead-bracelet' => 'bead-bracelet',
            'beaded-bracelet' => 'bead-bracelet',
        ];
        foreach ($hints as $needle => $kind) {
            if (strpos($slug, $needle) !== false) {
                return $kind;
            }
        }
        return '';
    }

    public static function page_kind_for_post($post) {
        if (!($post instanceof WP_Post)) {
            return '';
        }
        $shortcodes = [
            'kijs_engagement' => 'engagement',
            'kijs_wedding' => 'wedding',
            'kijs_necklace' => 'necklace',
            'kijs_bracelet' => 'bracelet',
            'kijs_bead_bracelet' => 'bead-bracelet',
            'kijs_configurator' => 'ring',
            'kijs_necklace_configurator' => 'jewelry',
        ];
        $content = (string) $post->post_content;
        foreach ($shortcodes as $tag => $kind) {
            if (has_shortcode($content, $tag) || strpos($content, '[' . $tag) !== false) {
                return $kind;
            }
        }
        return self::page_kind_from_slug($post->post_name);
    }

    public function wp_head_page_meta() {
        if (!is_page()) {
            return;
        }
        $settings = self::settings();
        if (!$settings['enabled']) {
            return;
        }
        $post = get_queried_object();
        if (!($post instanceof WP_Post)) {
            return;
        }
        $page_kind = self::page_kind_for_post($post);
        if ($page_kind === '') {
            return;
        }
        static $printed = false;
        if ($printed) {
            return;
        }
        $remote = self::remote_seo($page_kind);
        $page_meta = $remote['pageMeta'];
        if (!$page_meta) {
            $page_meta = self::default_page_meta($page_kind);
        }
        if (!$page_meta) {
            return;
        }
        if (empty($page_meta['image']) && !empty($remote['schema']['image'])) {
            $page_meta['image'] = esc_url_raw((string) $remote['schema']['image'], ['https']);
        }
        if (empty($page_meta['image'])) {
            $page_meta['image'] = self::default_share_image($page_kind);
        }
        if (empty($page_meta['image'])) {
            return;
        }
        if (empty($page_meta['imageType'])) {
            $page_meta['imageType'] = 'image/webp';
        }
        $printed = true;
        $url = get_permalink($post);
        echo self::render_page_meta_tags($page_meta, $url, get_bloginfo('name')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /**
     * Schema fields for a page: the pricing service's range and image, with the prices entered on the
     * Appearance page used instead when set. Null without a starting price above 0.
     *
     * @param array|null $remote   the pricing service's schema (or null)
     * @param array      $settings settings()
     */
    public static function resolve($page_kind, $remote, $settings) {
        $kinds = self::kinds_of($page_kind);
        if (!$kinds) {
            return null;
        }
        $remote = is_array($remote) ? $remote : [];
        $remote_low = isset($remote['lowPrice']) ? self::price_or_null($remote['lowPrice']) : null;
        $remote_high = isset($remote['highPrice']) ? self::price_or_null($remote['highPrice']) : null;

        $lows = [];
        $highs = [];
        foreach ($kinds as $kind) {
            $entered = isset($settings['prices'][$kind]) ? $settings['prices'][$kind] : ['low' => null, 'high' => null];
            if ($entered['low'] !== null) {
                $lows[] = $entered['low'];
            }
            if ($entered['high'] !== null) {
                $highs[] = $entered['high'];
            }
        }
        $low = $lows ? min($lows) : $remote_low;
        $high = $highs ? max($highs) : $remote_high;
        if ($low === null || $low <= 0) {
            return null;
        }
        if ($high === null || $high < $low) {
            $high = $low;
        }

        $labels = self::kinds();
        $default_name = count($kinds) === 1
            ? sprintf(/* translators: %s: configurator, e.g. Necklace */ __('Custom %s', 'keyideas-jewelry-configurator'), $labels[$kinds[0]] . ($kinds[0] === 'engagement' || $kinds[0] === 'wedding' ? ' ' . __('Ring', 'keyideas-jewelry-configurator') : ''))
            : ($page_kind === 'ring' ? __('Custom Ring', 'keyideas-jewelry-configurator') : __('Custom Jewelry', 'keyideas-jewelry-configurator'));

        return [
            'name'        => !empty($remote['name']) ? sanitize_text_field((string) $remote['name']) : $default_name,
            'description' => !empty($remote['description'])
                ? sanitize_text_field((string) $remote['description'])
                : __('Design your own piece in 3D, see it from every angle, then order it.', 'keyideas-jewelry-configurator'),
            'image'       => !empty($remote['image']) ? esc_url_raw((string) $remote['image'], ['https']) : '',
            'lowPrice'    => round((float) $low, 2),
            'highPrice'   => round((float) $high, 2),
        ];
    }

    /** JSON-LD Product (AggregateOffer); the same shape as the Shopify theme block's. */
    public static function build_json_ld($schema, $url, $currency, $brand) {
        $product = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Product',
            'name'        => $schema['name'],
            'description' => $schema['description'],
            'brand'       => ['@type' => 'Brand', 'name' => $brand],
            'url'         => $url,
            'offers'      => [
                '@type'         => 'AggregateOffer',
                'priceCurrency' => $currency,
                'lowPrice'      => $schema['lowPrice'],
                'highPrice'     => $schema['highPrice'],
                'availability'  => 'https://schema.org/InStock',
            ],
        ];
        if ($schema['image'] !== '') {
            $product['image'] = $schema['image'];
        }
        return $product;
    }

    /** "Prices from X to Y" in the store's currency format. */
    public static function price_range_text($schema) {
        $format = function ($amount) {
            // wc_price() gives HTML with the symbol as an entity (&#36;); plain text here, escaped once when printed.
            return function_exists('wc_price') ? html_entity_decode(wp_strip_all_tags(wc_price($amount)), ENT_QUOTES, 'UTF-8') : number_format_i18n($amount, 2);
        };
        /* translators: 1: lowest price, 2: highest price */
        return sprintf(__('Prices from %1$s to %2$s', 'keyideas-jewelry-configurator'), $format($schema['lowPrice']), $format($schema['highPrice']));
    }

    /**
     * JSON-LD and the price line for a configurator page; empty when the setting is off, no price is known,
     * or it was already printed on this page.
     */
    public static function markup($page_kind) {
        static $printed = false;
        if ($printed || !function_exists('get_woocommerce_currency')) {
            return '';
        }
        $settings = self::settings();
        if (!$settings['enabled']) {
            return '';
        }
        $schema = self::resolve($page_kind, self::remote_seo($page_kind)['schema'], $settings);
        if (!$schema) {
            return '';
        }
        $printed = true;

        $post = get_queried_object();
        $url = $post instanceof WP_Post ? get_permalink($post) : home_url(add_query_arg([]));
        $json_ld = self::build_json_ld($schema, $url, get_woocommerce_currency(), get_bloginfo('name'));

        return '<script type="application/ld+json">' . wp_json_encode($json_ld, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>'
            . '<p class="kijs-price-range">' . esc_html(self::price_range_text($schema)) . '</p>';
    }

    /* ---------- keep the configurator's products out of search ---------- */

    public function __construct() {
        add_action('wp_head', [$this, 'wp_head_page_meta'], 1);
        add_filter('wp_robots', [$this, 'noindex_configurator_products']);
        add_filter('wpseo_exclude_from_sitemap_by_post_ids', [$this, 'exclude_from_yoast']);
        add_filter('rank_math/sitemap/exclude_post', [$this, 'exclude_from_rank_math'], 10, 2);
    }

    public static function is_configurator_product($post_id) {
        $post_id = (int) $post_id;
        if ($post_id <= 0 || get_post_type($post_id) !== 'product') {
            return false;
        }
        if ((string) get_post_meta($post_id, self::PRODUCT_META, true) === '1') {
            return true;
        }
        return strpos((string) get_post_meta($post_id, '_sku', true), self::SKU_PREFIX) === 0;
    }

    public function noindex_configurator_products($robots) {
        if (is_singular('product') && self::is_configurator_product(get_queried_object_id())) {
            unset($robots['index'], $robots['follow'], $robots['max-image-preview']);
            $robots['noindex'] = true;
            $robots['nofollow'] = true;
        }
        return $robots;
    }

    public function exclude_from_yoast($ids) {
        $ids = is_array($ids) ? $ids : [];
        $found = get_posts([
            'post_type'     => 'product',
            'post_status'   => 'any',
            'fields'        => 'ids',
            'numberposts'   => -1,
            'no_found_rows' => true,
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- sitemap build only.
            'meta_query'    => [
                'relation' => 'OR',
                ['key' => self::PRODUCT_META, 'value' => '1'],
                ['key' => '_sku', 'value' => self::SKU_PREFIX, 'compare' => 'LIKE'],
            ],
        ]);
        $found = array_filter(array_map('intval', $found), [__CLASS__, 'is_configurator_product']);
        return array_values(array_unique(array_merge(array_map('intval', $ids), $found)));
    }

    public function exclude_from_rank_math($exclude, $post) {
        $post_id = is_object($post) && isset($post->ID) ? (int) $post->ID : (int) $post;
        return self::is_configurator_product($post_id) ? true : $exclude;
    }
}
