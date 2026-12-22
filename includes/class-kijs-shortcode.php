<?php
if (!defined('ABSPATH')) exit;

class KIJS_Shortcode {
    const APP_ORIGIN = 'https://keyideas-ring-configurator-rb.projects.apps.keyideasglobal.com';
    const RING_APP_URL = 'https://keyideas-ring-configurator-rb.projects.apps.keyideasglobal.com/';
    const NECKLACE_APP_URL = 'https://keyideas-ring-configurator-rb.projects.apps.keyideasglobal.com/Jewelery-customizer';
    /** RB app with one route per catalog configurator: <url>/engagement, /wedding, /necklace, /bracelet, /beaded-bracelet. Override with KIJS_CATALOG_APP_URL. */
    const CATALOG_APP_URL = 'https://keyideas-ring-configurator-rb.projects.apps.keyideasglobal.com/3d-jewelry-configurator/';

    /**
     * Origin of the Ring / Jewelry RB (Add to cart messages come from it). A site can set KIJS_APP_ORIGIN
     * (wp-config.php); without it the plugin's own APP_ORIGIN is used, so a missing constant cannot break a page.
     */
    private static function app_origin() {
        $origin = defined('KIJS_APP_ORIGIN') ? (string) KIJS_APP_ORIGIN : self::APP_ORIGIN;
        return untrailingslashit($origin);
    }

    /** Base URL of the catalog configurators (no trailing slash). */
    public static function catalog_app_url() {
        $url = defined('KIJS_CATALOG_APP_URL') ? (string) KIJS_CATALOG_APP_URL : self::CATALOG_APP_URL;
        return untrailingslashit($url);
    }

    /** Origin of the catalog RB, so its Add to cart messages are accepted. */
    private static function catalog_app_origin() {
        $parts = wp_parse_url(self::catalog_app_url());
        if (empty($parts['scheme']) || empty($parts['host'])) {
            return '';
        }
        return $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }

    public function __construct() {
        add_shortcode('kijs_configurator', [$this, 'render']);
        add_shortcode('kijs_necklace_configurator', [$this, 'render_necklace']);
        foreach (KIJS_Admin::catalog_pages() as $config) {
            add_shortcode($config['shortcode'], [$this, 'render_catalog']);
        }
        add_action('wp_ajax_kijs_add_to_cart', [$this, 'handle_add_to_cart']);
        add_action('wp_ajax_nopriv_kijs_add_to_cart', [$this, 'handle_add_to_cart']);
        add_filter('woocommerce_get_item_data', [$this, 'render_cart_item_data'], 10, 2);
        add_action('woocommerce_checkout_create_order_line_item', [$this, 'save_order_item_meta'], 10, 4);
        add_filter('woocommerce_order_item_display_meta_value', [$this, 'render_order_item_meta_value'], 10, 3);
    }

    private function get_preview_link_markup($url) {
        $validated_url = esc_url_raw((string) $url);

        if ($validated_url === '') {
            return '';
        }

        return sprintf(
            '<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
            esc_url($validated_url),
            esc_html__('View Preview', 'keyideas-jewelry-configurator')
        );
    }

    private function get_iframe_url($base_url = self::RING_APP_URL) {
        $token = wp_create_nonce('kijs_access');

        $query_args = [];

        foreach (['config', 'preview'] as $key) {
            if (!isset($_GET[$key]) || $_GET[$key] === '') {
                continue;
            }

            // add_query_arg() does not encode values: a "+" in a shared design (Base64) would reach the
            // configurator as a space and break the design.
            $query_args[$key] = rawurlencode(sanitize_text_field(wp_unslash($_GET[$key])));
        }

        $query_args['kijs_token'] = $token;
        $query_args['site'] = home_url();

        return add_query_arg($query_args, $base_url);
    }

    private function get_iframe_markup($base_url = self::RING_APP_URL, $frame_id = 'kijs-configurator-frame', $title = 'Jewelry Configurator') {
        $iframe_url = $this->get_iframe_url($base_url);

        return '<div class="kijs-configurator-shell">
            <iframe
                id="' . esc_attr($frame_id) . '"
                class="kijs-configurator-frame"
                src="' . esc_url($iframe_url) . '"
                title="' . esc_attr($title) . '"
                loading="lazy"
                referrerpolicy="strict-origin"
                sandbox="allow-forms allow-modals allow-popups allow-presentation allow-same-origin allow-scripts allow-top-navigation-by-user-activation"
                allow="fullscreen; clipboard-read; clipboard-write">
            </iframe>
        </div>';
    }

    /**
     * Published page of each catalog tab (engagement, necklace, ...), so the bridge can show the tab's own page
     * in the address bar when the shopper switches tabs - as the Shopify app does.
     */
    private function catalog_tab_pages() {
        $pages = [];
        foreach (KIJS_Admin::catalog_page_rows() as $row) {
            if (!empty($row['url']) && $row['status'] === 'publish') {
                $pages[$row['id']] = $row['url'];
            }
        }
        return $pages;
    }

    private function get_bridge_script($category_pages = []) {
        $config = [
            'ajaxUrl'   => admin_url('admin-ajax.php'),
            'nonce'     => wp_create_nonce('kijs_add_to_cart'),
            'origin'    => self::app_origin(),
            'origins'   => array_values(array_unique(array_filter([self::app_origin(), self::catalog_app_origin()]))),
            'parentUrl' => '',
            'categoryPages' => (object) $category_pages,
        ];

        return '<script>
            window.KIJSBridgeConfig = ' . wp_json_encode($config) . ';
            (function () {
                if (window.__kijsBridgeInitialized) {
                    return;
                }
                window.__kijsBridgeInitialized = true;

                var bridge = window.KIJSBridgeConfig || {};
                var pending = false;
                var bridgeReady = false;

                function getBridgeFrame() {
                    return document.getElementById("kijs-configurator-frame")
                        || document.getElementById("kijs-necklace-configurator-frame");
                }

                function postParentUrl() {
                    var frame = getBridgeFrame();
                    if (!frame || !frame.contentWindow) {
                        return;
                    }

                    try {
                        frame.contentWindow.postMessage({
                            parentUrl: bridge.parentUrl || window.location.href,
                            site: window.location.origin,
                            platform: "woocommerce"
                        }, "*");
                        bridgeReady = true;
                    } catch (error) {
                        console.warn("KIJS parentUrl postMessage failed", error);
                    }
                }

                function bindFrameLoad() {
                    var frame = getBridgeFrame();
                    if (!frame) {
                        return false;
                    }

                    frame.addEventListener("load", function () {
                        postParentUrl();
                        window.setTimeout(postParentUrl, 1000);
                    });

                    return true;
                }

                async function handleAddToCart(payload) {
                    if (pending) {
                        return;
                    }

                    pending = true;

                    try {
                        var response = await fetch(bridge.ajaxUrl, {
                            method: "POST",
                            credentials: "same-origin",
                            headers: {
                                "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8"
                            },
                            body: new URLSearchParams({
                                action: "kijs_add_to_cart",
                                nonce: bridge.nonce,
                                payload: JSON.stringify(payload || {})
                            }).toString()
                        });

                        var result = await response.json();
                        if (!response.ok || !result || !result.success) {
                            throw new Error(result && result.data && result.data.message ? result.data.message : "Add to cart failed.");
                        }

                        window.top.location.href = result.data.cartUrl;
                    } catch (error) {
                        pending = false;
                        console.error("KIJS WordPress add to cart failed", error);
                        window.alert(error && error.message ? error.message : "Add to cart failed.");
                    }
                }

                // The configurator reports tab switches ("jewelith:category-change"). Show the page of that tab in
                // the address bar without reloading, so a reload or a copied address opens the same tab.
                // The address is not sent to the configurator again: that reloads its settings and resets
                // the design (a shared link still opens its own tab, the configurator reads the design type).
                window.addEventListener("message", function (event) {
                    var frame = getBridgeFrame();
                    if (!event || !event.data || event.data.type !== "jewelith:category-change" || !frame || event.source !== frame.contentWindow) {
                        return;
                    }
                    var pageUrl = (bridge.categoryPages || {})[event.data.category];
                    if (!pageUrl) {
                        return;
                    }
                    try {
                        var path = new URL(pageUrl, window.location.origin).pathname;
                        if (path && path !== window.location.pathname) {
                            history.replaceState(history.state, "", path + window.location.search + window.location.hash);
                        }
                    } catch (error) {
                        // an unusable page address: leave the address bar as it is
                    }
                });

                window.addEventListener("message", function (event) {
                    if (!event || (bridge.origins || [bridge.origin]).indexOf(event.origin) === -1 || !event.data || event.data.type !== "ADD_TO_CART") {
                        return;
                    }

                    handleAddToCart(event.data);
                });

                // Size the configurator to the screen space left below the site header, so the whole app
                // (price and Add to cart included) is visible without scrolling. Measured at load and when the
                // window width changes; the CSS keeps its old vh heights when there is too little room.
                function fitShells() {
                    var shells = document.querySelectorAll(".kijs-configurator-shell");
                    var minHeight = window.innerWidth <= 767 ? 520 : 600;
                    for (var i = 0; i < shells.length; i++) {
                        var top = shells[i].getBoundingClientRect().top + window.scrollY;
                        var available = Math.floor(window.innerHeight - top - 8);
                        if (available >= minHeight) {
                            shells[i].style.setProperty("--kijs-fit-h", available + "px");
                        } else {
                            shells[i].style.removeProperty("--kijs-fit-h");
                        }
                    }
                }

                var lastWidth = window.innerWidth;
                var fitTimer = 0;
                fitShells();
                document.addEventListener("DOMContentLoaded", fitShells);
                window.addEventListener("load", fitShells);
                window.addEventListener("resize", function () {
                    // Phones fire resize while the address bar slides in and out; only refit on a real width change.
                    if (window.innerWidth === lastWidth) {
                        return;
                    }
                    lastWidth = window.innerWidth;
                    window.clearTimeout(fitTimer);
                    fitTimer = window.setTimeout(fitShells, 150);
                });

                if (!bindFrameLoad()) {
                    document.addEventListener("DOMContentLoaded", function () {
                        bindFrameLoad();
                        postParentUrl();
                    });
                }

                window.addEventListener("load", function () {
                    if (!bridgeReady) {
                        postParentUrl();
                    }
                });
            })();
        </script>';
    }

    private function sanitize_cart_payload($payload) {
        $payload = is_array($payload) ? $payload : [];

        $text_fields = [
            'type',
            'Title',
            'Description',
            'Category',
            'DiamondCategory',
            'DiamondCarat',
            'MetalType',
            'Purity',
            'Engraving',
            'EngravingFont',
            'RingSize',
            'ModelPreviewUrl',
        ];

        $sanitized = [];
        foreach ($text_fields as $field) {
            $value = isset($payload[$field]) ? wp_unslash($payload[$field]) : '';
            $sanitized[$field] = $field === 'ModelPreviewUrl'
                ? esc_url_raw((string) $value)
                : sanitize_text_field((string) $value);
        }

        $sanitized['Price'] = isset($payload['Price']) ? round((float) $payload['Price'], 2) : 0.0;
        $sanitized['quantity'] = max(1, isset($payload['quantity']) ? (int) $payload['quantity'] : 1);
        $sanitized['Media'] = isset($payload['Media']) ? (string) $payload['Media'] : '';

        return $sanitized;
    }

    private function create_product_description($payload) {
        $lines = [];

        if ($payload['Description'] !== '') {
            $lines[] = wp_kses_post($payload['Description']);
        }

        $details = [
            'Category'       => $payload['Category'],
            'Diamond Type'   => $payload['DiamondCategory'],
            'Diamond Carat'  => $payload['DiamondCarat'],
            'Metal Type'     => $payload['MetalType'],
            'Purity'         => $payload['Purity'],
            'Ring Size'      => $payload['RingSize'],
            'Engraving'      => $payload['Engraving'],
            'Engraving Font' => $payload['EngravingFont'],
        ];

        foreach ($details as $label => $value) {
            if ($value === '') {
                continue;
            }

            $lines[] = sprintf('%s: %s', $label, $value);
        }

        if ($payload['ModelPreviewUrl'] !== '') {
            $lines[] = sprintf('Model Preview: %s', $payload['ModelPreviewUrl']);
        }

        return implode("\n", $lines);
    }

    private function maybe_attach_product_image($product_id, $base64_image, $title) {
        if (!is_string($base64_image) || strpos($base64_image, 'data:image') !== 0) {
            return;
        }

        if (!function_exists('media_handle_sideload')) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
        }

        if (!preg_match('/^data:(image\/[a-zA-Z0-9.+-]+);base64,(.+)$/', $base64_image, $matches)) {
            return;
        }

        $extension_map = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        $mime = strtolower($matches[1]);
        $extension = isset($extension_map[$mime]) ? $extension_map[$mime] : 'png';
        $binary = base64_decode($matches[2], true);

        if ($binary === false) {
            return;
        }

        $upload = wp_upload_bits(
            sanitize_file_name('kijs-configurator-' . $product_id . '-' . time() . '.' . $extension),
            null,
            $binary
        );

        if (!empty($upload['error']) || empty($upload['file'])) {
            return;
        }

        $attachment = [
            'post_mime_type' => $mime,
            'post_title'     => sanitize_text_field($title),
            'post_content'   => '',
            'post_status'    => 'inherit',
        ];

        $attachment_id = wp_insert_attachment($attachment, $upload['file'], $product_id);
        if (!$attachment_id || is_wp_error($attachment_id)) {
            return;
        }

        $metadata = wp_generate_attachment_metadata($attachment_id, $upload['file']);
        if (!is_wp_error($metadata)) {
            wp_update_attachment_metadata($attachment_id, $metadata);
        }

        set_post_thumbnail($product_id, $attachment_id);
    }

    private function create_cart_product($payload) {
        if (!class_exists('WC_Product_Simple')) {
            throw new Exception('WooCommerce is required for add to cart.');
        }

        $product = new WC_Product_Simple();
        $product->set_name($payload['Title'] !== '' ? $payload['Title'] : 'Jewelith Configured Ring');
        $product->set_status('publish');
        $product->set_catalog_visibility('hidden');
        $product->set_virtual(false);
        $product->set_downloadable(false);
        $product->set_stock_status('instock');
        $product->set_sold_individually(false);
        $product->set_regular_price((string) $payload['Price']);
        $product->set_price((string) $payload['Price']);
        $product->set_description($this->create_product_description($payload));
        $product->set_short_description($payload['Description']);
        $product->set_sku('KIJS-' . time() . '-' . wp_rand(1000, 9999));
        // Marks it as a configurator product: noindex, out of sitemaps (KIJS_Product_Schema).
        $product->update_meta_data(KIJS_Product_Schema::PRODUCT_META, '1');
        $product_id = $product->save();

        if (!$product_id) {
            throw new Exception('Could not create the WooCommerce product.');
        }

        $meta_map = [
            '_kijs_category'          => $payload['Category'],
            '_kijs_diamond_category'  => $payload['DiamondCategory'],
            '_kijs_diamond_carat'     => $payload['DiamondCarat'],
            '_kijs_metal_type'        => $payload['MetalType'],
            '_kijs_purity'            => $payload['Purity'],
            '_kijs_engraving'         => $payload['Engraving'],
            '_kijs_engraving_font'    => $payload['EngravingFont'],
            '_kijs_ring_size'         => $payload['RingSize'],
            '_kijs_model_preview_url' => $payload['ModelPreviewUrl'],
        ];

        foreach ($meta_map as $meta_key => $meta_value) {
            if ($meta_value !== '') {
                update_post_meta($product_id, $meta_key, $meta_value);
            }
        }

        $this->maybe_attach_product_image($product_id, $payload['Media'], $payload['Title']);

        return $product_id;
    }

    public function handle_add_to_cart() {
        try {
            if (!class_exists('WooCommerce') || !function_exists('WC')) {
                throw new Exception('WooCommerce is not active on this store.');
            }

            check_ajax_referer('kijs_add_to_cart', 'nonce');

            $raw_payload = isset($_POST['payload']) ? wp_unslash($_POST['payload']) : '';
            $decoded_payload = json_decode($raw_payload, true);
            if (!is_array($decoded_payload) || ($decoded_payload['type'] ?? '') !== 'ADD_TO_CART') {
                throw new Exception('Invalid add to cart payload.');
            }

            $payload = $this->sanitize_cart_payload($decoded_payload);
            if ($payload['Price'] < 0) {
                throw new Exception('Invalid product price.');
            }

            $product_id = $this->create_cart_product($payload);

            if (null === WC()->session) {
                WC()->initialize_session();
            }

            if (null === WC()->cart) {
                wc_load_cart();
            }

            $cart_item_data = [
                'kijs_config' => [
                    'Category'       => $payload['Category'],
                    'Diamond Type'   => $payload['DiamondCategory'],
                    'Diamond Carat'  => $payload['DiamondCarat'],
                    'Metal Type'     => $payload['MetalType'],
                    'Purity'         => $payload['Purity'],
                    'Engraving'      => $payload['Engraving'],
                    'Engraving Font' => $payload['EngravingFont'],
                    'Ring Size'      => $payload['RingSize'],
                    'Model Preview'  => $payload['ModelPreviewUrl'],
                ],
                'kijs_unique_key' => wp_generate_uuid4(),
            ];

            $cart_item_key = WC()->cart->add_to_cart($product_id, $payload['quantity'], 0, [], $cart_item_data);
            if (!$cart_item_key) {
                throw new Exception('Could not add the configured product to cart.');
            }

            wp_send_json_success([
                'cartUrl'   => wc_get_cart_url(),
                'productId' => $product_id,
            ]);
        } catch (Exception $exception) {
            wp_send_json_error([
                'message' => $exception->getMessage(),
            ], 400);
        }
    }

    public function render_cart_item_data($item_data, $cart_item) {
        $config = isset($cart_item['kijs_config']) && is_array($cart_item['kijs_config'])
            ? $cart_item['kijs_config']
            : [];

        foreach ($config as $label => $value) {
            if (!is_scalar($value) || $value === '') {
                continue;
            }

            $sanitized_label = wc_clean($label);
            $sanitized_value = (string) $value;

            if ($sanitized_label === 'Model Preview') {
                $preview_markup = $this->get_preview_link_markup($sanitized_value);
                if ($preview_markup !== '') {
                    $item_data[] = [
                        'key'     => $sanitized_label,
                        'value'   => esc_html__('View Preview', 'keyideas-jewelry-configurator'),
                        'display' => wp_kses_post($preview_markup),
                    ];
                    continue;
                }
            }

            $item_data[] = [
                'key'   => $sanitized_label,
                'value' => wc_clean($sanitized_value),
            ];
        }

        return $item_data;
    }

    public function save_order_item_meta($item, $cart_item_key, $values, $order) {
        $config = isset($values['kijs_config']) && is_array($values['kijs_config'])
            ? $values['kijs_config']
            : [];

        foreach ($config as $label => $value) {
            if (!is_scalar($value) || $value === '') {
                continue;
            }

            $item->add_meta_data(wc_clean($label), wc_clean((string) $value), true);
        }
    }

    public function render_order_item_meta_value($display_value, $meta, $item) {
        unset($item);

        if (!is_object($meta) || !isset($meta->key) || $meta->key !== 'Model Preview') {
            return $display_value;
        }

        $preview_markup = $this->get_preview_link_markup($meta->value ?? '');

        return $preview_markup !== '' ? wp_kses_post($preview_markup) : $display_value;
    }

    /**
     * Lets the configurator scroll the page once its options panel reaches an end, as on the Pro plugin's
     * storefront pages. Printed in the footer; WordPress prints it once even with both shortcodes on a page.
     */
    private function enqueue_scroll_passthrough() {
        $path = KIJS_PATH . 'assets/kijs-scroll-passthrough.js';

        wp_enqueue_script(
            'kijs-scroll-passthrough',
            KIJS_URL . 'assets/kijs-scroll-passthrough.js',
            [],
            file_exists($path) ? (string) filemtime($path) : KIJS_VERSION,
            true
        );
    }

    public function render_catalog($atts, $content, $tag) {
        $match = null;
        $match_id = '';
        foreach (KIJS_Admin::catalog_pages() as $id => $config) {
            if ($config['shortcode'] === $tag) {
                $match = $config;
                $match_id = $id;
                break;
            }
        }
        if (!$match) {
            return '';
        }

        // Each catalog page loads its own route on the catalog RB, e.g. /3d-jewelry-configurator/necklace.
        $base = self::catalog_app_url() . '/' . $match['path'];
        $tabs = KIJS_Admin::enabled_catalog_tabs($match_id);
        if ($tabs) {
            $base = add_query_arg('tabs', implode(',', $tabs), $base);
        }

        $this->enqueue_scroll_passthrough();

        return KIJS_Product_Schema::markup($match_id) . $this->configurator_styles() . $this->get_iframe_markup($base, 'kijs-configurator-frame', $match['title']) . $this->get_bridge_script($this->catalog_tab_pages());
    }

    private function configurator_styles() {
        return '<style>
            .kijs-price-range{ margin:10px auto 16px; padding:0 24px; font-size:12px; line-height:1.4; text-align:center; color:transparent; -webkit-text-fill-color:transparent; }
            @media (max-width: 767px){ .kijs-price-range{ padding:0 16px; } }
            .kijs-configurator-shell{
                position:relative;
                box-sizing:border-box;
                width:100vw;
                max-width:100vw;
                margin-left:calc(50% - 50vw);
                margin-right:calc(50% - 50vw);
                padding-left:24px;
                padding-right:24px;
                min-height:0;
                overflow:hidden;
                isolation:isolate;
                z-index:1;
            }
            @media (max-width: 767px){
                .kijs-configurator-shell{ padding-left:16px; padding-right:16px; }
            }
            body:has(.kijs-configurator-shell){ overflow-x:hidden; }
            .kijs-configurator-frame{
                display:block;
                height:var(--kijs-fit-h, 85vh);
                min-height:0;
                width:100%;
                position:relative;
                border:0;
                background:#fff;
            }
            @media (max-width: 1024px){
                .kijs-configurator-frame{ height:var(--kijs-fit-h, 90vh); }
            }
            @media (max-width: 767px){
                .kijs-configurator-frame{ height:var(--kijs-fit-h, calc(100vh - 70px)); }
            }
        </style>';
    }

    public function render() {
        $this->enqueue_scroll_passthrough();

        return KIJS_Product_Schema::markup('ring') . '<style>
            .kijs-price-range{ margin:10px auto 16px; padding:0 24px; font-size:12px; line-height:1.4; text-align:center; color:transparent; -webkit-text-fill-color:transparent; }
            @media (max-width: 767px){ .kijs-price-range{ padding:0 16px; } }
            /* Full width, as in the Pro plugin: a narrow theme content column clips the option rows (Metal, Collection). */
            .kijs-configurator-shell{
                position:relative;
                box-sizing:border-box;
                width:100vw;
                max-width:100vw;
                margin-left:calc(50% - 50vw);
                margin-right:calc(50% - 50vw);
                /* Space between the screen edges and the configurator (the 3D viewer sits on its left edge). */
                padding-left:24px;
                padding-right:24px;
                min-height:0;
                overflow:hidden;
                isolation:isolate;
                z-index:1;
            }
            @media (max-width: 767px){
                .kijs-configurator-shell{
                    padding-left:16px;
                    padding-right:16px;
                }
            }
            body:has(.kijs-configurator-shell){
                overflow-x:hidden;
            }
            /* Same sizing as the Shopify embed (kirb-css.css). */
            .kijs-configurator-frame{
                display:block;
                height:var(--kijs-fit-h, 85vh);
                min-height:0;
                width:100%;
                position:relative;
                border:0;
                background:#fff;
            }
            @media (max-width: 1024px){
                .kijs-configurator-frame{
                    height:var(--kijs-fit-h, 90vh);
                }
            }
            @media (max-width: 767px){
                .kijs-configurator-frame{
                    height:var(--kijs-fit-h, calc(100vh - 70px));
                }
            }
        </style>' . $this->get_iframe_markup() . $this->get_bridge_script();
    }

    public function render_necklace() {
        $this->enqueue_scroll_passthrough();

        return KIJS_Product_Schema::markup('jewelry') . '<style>
            .kijs-price-range{ margin:10px auto 16px; padding:0 24px; font-size:12px; line-height:1.4; text-align:center; color:transparent; -webkit-text-fill-color:transparent; }
            @media (max-width: 767px){ .kijs-price-range{ padding:0 16px; } }
            /* Full width, as in the Pro plugin: a narrow theme content column clips the option rows (Metal, Collection). */
            .kijs-configurator-shell{
                position:relative;
                box-sizing:border-box;
                width:100vw;
                max-width:100vw;
                margin-left:calc(50% - 50vw);
                margin-right:calc(50% - 50vw);
                /* Space between the screen edges and the configurator (the 3D viewer sits on its left edge). */
                padding-left:24px;
                padding-right:24px;
                min-height:0;
                overflow:hidden;
                isolation:isolate;
                z-index:1;
            }
            @media (max-width: 767px){
                .kijs-configurator-shell{
                    padding-left:16px;
                    padding-right:16px;
                }
            }
            body:has(.kijs-configurator-shell){
                overflow-x:hidden;
            }
            /* Same sizing as the Shopify embed (kirb-css.css). */
            .kijs-configurator-frame{
                display:block;
                height:var(--kijs-fit-h, 85vh);
                min-height:0;
                width:100%;
                position:relative;
                border:0;
                background:#fff;
            }
            @media (max-width: 1024px){
                .kijs-configurator-frame{
                    height:var(--kijs-fit-h, 90vh);
                }
            }
            @media (max-width: 767px){
                .kijs-configurator-frame{
                    height:var(--kijs-fit-h, calc(100vh - 70px));
                }
            }
        </style>' . $this->get_iframe_markup(self::NECKLACE_APP_URL, 'kijs-necklace-configurator-frame', 'Necklace Configurator') . $this->get_bridge_script();
    }
}
