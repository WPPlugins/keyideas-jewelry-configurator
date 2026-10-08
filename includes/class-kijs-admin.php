<?php
if (!defined('ABSPATH')) exit;

class KIJS_Admin {

    const DEFAULT_API_BASE_URL = 'https://jewelry-configurator-app-44j3g.kinsta.app';
    const DEFAULT_PAGE_SLUG = 'ring-customizer';
    const DEFAULT_PAGE_TITLE = 'Ring Customizer';
    const NOTICE_TRANSIENT_PREFIX = 'kijs_admin_notice_';
    const MAX_CSV_UPLOAD_SIZE = 2097152;
    const RING_PRICING_SAMPLE_CSV = "Category,Key/Carat,Quality,Price\n"
        . "metalPrices,14K Yellow Gold,,450\n"
        . "metalPrices,14K White Gold,,450\n"
        . "metalPrices,18K Yellow Gold,,650\n"
        . "metalPrices,Platinum,,900\n"
        . "shankPrices,Plain,,700\n"
        . "shankPrices,Pave,,950\n"
        . "headPrices,Classic 4 Prong,,250\n"
        . "headPrices,Classic 6 Prong,,320\n"
        . "matchingBandPrices,None,,0\n"
        . "matchingBandPrices,Plain Matching Band,,400\n"
        . "coloredDiamondExtraPrices,Blue,,300\n"
        . "gemstoneExtraPrices,Sapphire,,280\n"
        . "ringSizePrices,US 5,,0\n"
        . "ringSizePrices,US 6,,0\n"
        . "ringSizePrices,US 7,,25\n"
        . "labDiamondPrices,1,Standard,600\n"
        . "labDiamondPrices,1,Premium,750\n"
        . "labDiamondPrices,1,High-End,1100\n"
        . "labDiamondPrices,2,Standard,1500\n"
        . "labDiamondPrices,2,Premium,1700\n"
        . "labDiamondPrices,2,High-End,2400\n"
        . "naturalDiamondPrices,1,Standard,900\n"
        . "naturalDiamondPrices,1,Premium,1200\n"
        . "naturalDiamondPrices,1,High-End,1800\n"
        . "naturalDiamondPrices,2,Standard,2400\n"
        . "naturalDiamondPrices,2,Premium,2900\n"
        . "naturalDiamondPrices,2,High-End,4200\n"
        . "engravingPrice,default,,80\n";

    public function __construct() {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_init', [$this, 'settings']);
        add_action('admin_post_kijs_pricing_action', [$this, 'handle_pricing_action']);
        add_action('admin_post_kijs_download_sample_csv', [$this, 'download_sample_csv']);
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
                'default'           => self::DEFAULT_PAGE_SLUG,
            ]
        );
    }

    public static function get_default_page_slug() {
        return self::DEFAULT_PAGE_SLUG;
    }

    public static function get_default_page_title() {
        return self::DEFAULT_PAGE_TITLE;
    }

    public static function build_page_title_from_slug($slug) {
        $normalized = trim(str_replace(['-', '_'], ' ', (string) $slug));
        if ($normalized === '') {
            return self::DEFAULT_PAGE_TITLE;
        }

        return ucwords($normalized);
    }

    public static function build_configurator_page_args($slug) {
        $slug = sanitize_title((string) $slug);
        if ($slug === '') {
            $slug = self::DEFAULT_PAGE_SLUG;
        }

        return [
            'post_title'   => self::build_page_title_from_slug($slug),
            'post_name'    => $slug,
            'post_content' => '[kijs_configurator]',
            'post_status'  => 'publish',
            'post_type'    => 'page',
        ];
    }

    public static function create_configurator_page($slug) {
        $page_args = self::build_configurator_page_args($slug);
        $page_id = wp_insert_post($page_args, true);

        if (is_wp_error($page_id)) {
            return $page_id;
        }

        update_post_meta((int) $page_id, '_kijs_managed_page', 1);

        return (int) $page_id;
    }

    public function sanitize_page_slug($input) {
        if (!is_string($input)) {
            return self::DEFAULT_PAGE_SLUG;
        }

        $sanitized = sanitize_title($input);

        return $sanitized !== '' ? $sanitized : self::DEFAULT_PAGE_SLUG;
    }

    private function get_configurator_page() {
        $page_id = (int) get_option('kijs_page_id');
        if ($page_id <= 0) {
            return null;
        }

        $page = get_post($page_id);
        if (!$page || $page->post_type !== 'page') {
            return null;
        }

        return $page;
    }

    private function get_saved_page_slug() {
        $saved_slug = trim((string) get_option('kijs_page_slug', ''));

        if ($saved_slug !== '') {
            return $saved_slug;
        }

        $page = $this->get_configurator_page();
        if ($page) {
            return (string) $page->post_name;
        }

        return self::DEFAULT_PAGE_SLUG;
    }

    private function get_page_status_label($page) {
        if (!$page) {
            return 'Missing';
        }

        $status = isset($page->post_status) ? (string) $page->post_status : 'unknown';

        return ucfirst($status);
    }

    private function find_existing_page_by_slug($slug) {
        $page = get_page_by_path($slug, OBJECT, 'page');

        return ($page && $page->post_type === 'page') ? $page : null;
    }

    public function update_page_slug($input) {
        $slug = $this->sanitize_page_slug($input);
        $current_slug = $this->get_saved_page_slug();
        $current_page = $this->get_configurator_page();
        $current_page_id = $current_page ? (int) $current_page->ID : 0;

        if ($current_page && $current_page->post_name === $slug) {
            return $slug;
        }

        $existing_page = $this->find_existing_page_by_slug($slug);
        if ($existing_page && (int) $existing_page->ID !== $current_page_id) {
            add_settings_error(
                'kijs_page_slug',
                'kijs_page_slug_collision_saved',
                sprintf(
                    __('A page with the slug "%1$s" already exists. The slug was saved without changing that page content.', 'keyideas-jewelry-configurator'),
                    $slug
                ),
                'updated'
            );

            return $slug;
        }

        $new_page_id = self::create_configurator_page($slug);
        if (is_wp_error($new_page_id)) {
            add_settings_error(
                'kijs_page_slug',
                'kijs_page_slug_create_failed',
                __('Could not create the configurator page. Please try again.', 'keyideas-jewelry-configurator'),
                'error'
            );

            return $current_slug;
        }

        update_option('kijs_page_id', $new_page_id);
        flush_rewrite_rules(false);

        if ($current_page) {
            add_settings_error(
                'kijs_page_slug',
                'kijs_page_slug_created',
                sprintf(
                    __('New configurator page created successfully. The previous page was kept unchanged.', 'keyideas-jewelry-configurator')
                ),
                'updated'
            );
        } else {
            add_settings_error(
                'kijs_page_slug',
                'kijs_page_slug_restored',
                __('Configurator page created successfully.', 'keyideas-jewelry-configurator'),
                'updated'
            );
        }

        return $slug;
    }

    private function get_notice_transient_key() {
        return self::NOTICE_TRANSIENT_PREFIX . get_current_user_id();
    }

    private function set_admin_notice($type, $message) {
        set_transient(
            $this->get_notice_transient_key(),
            [
                'type'    => $type,
                'message' => $message,
            ],
            MINUTE_IN_SECONDS * 5
        );
    }

    private function consume_admin_notice() {
        $key = $this->get_notice_transient_key();
        $notice = get_transient($key);

        if ($notice) {
            delete_transient($key);
        }

        return is_array($notice) ? $notice : null;
    }

    private function get_store_key() {
        $home = home_url();
        $host = wp_parse_url($home, PHP_URL_HOST);
        $host = is_string($host) ? strtolower(trim($host)) : '';

        return preg_replace('/^www\./', '', $host);
    }

    private function get_api_base_url() {
        return untrailingslashit(self::DEFAULT_API_BASE_URL);
    }

    private function get_api_url($path) {
        return $this->get_api_base_url() . '/' . ltrim($path, '/');
    }

    private function get_saved_token() {
        return trim((string) get_option('kijs_store_token', ''));
    }

    private function save_bootstrap_data($payload) {
        if (!empty($payload['token'])) {
            update_option('kijs_store_token', sanitize_text_field((string) $payload['token']));
        }

        if (array_key_exists('pricingUrl', $payload)) {
            update_option('kijs_ring_pricing_url', esc_url_raw((string) $payload['pricingUrl']));
        }
    }

    private function remote_post_json($path, $body) {
        $response = wp_remote_post(
            $this->get_api_url($path),
            [
                'timeout' => 45,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ],
                'body'    => wp_json_encode($body),
            ]
        );

        return $this->decode_remote_response($response);
    }

    private function remote_get($path, $query = []) {
        $url = add_query_arg($query, $this->get_api_url($path));
        $response = wp_remote_get(
            $url,
            [
                'timeout' => 45,
                'headers' => [
                    'Accept' => 'application/json,text/csv',
                ],
            ]
        );

        return $this->decode_remote_response($response, false);
    }

    private function decode_remote_response($response, $expect_json = true) {
        if (is_wp_error($response)) {
            throw new Exception($response->get_error_message());
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        $body = (string) wp_remote_retrieve_body($response);
        $content_type = (string) wp_remote_retrieve_header($response, 'content-type');

        if ($status < 200 || $status >= 300) {
            $decoded_error = json_decode($body, true);
            $message = is_array($decoded_error) && !empty($decoded_error['message'])
                ? (string) $decoded_error['message']
                : ('Remote request failed with status ' . $status . '.');
            throw new Exception($message);
        }

        if (!$expect_json || stripos($content_type, 'text/csv') !== false) {
            return [
                'status'       => $status,
                'body'         => $body,
                'content_type' => $content_type,
                'headers'      => wp_remote_retrieve_headers($response),
            ];
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new Exception('Invalid response received from pricing API.');
        }

        return $decoded;
    }

    private function bootstrap_remote_store() {
        $store = $this->get_store_key();

        if (!$store) {
            throw new Exception('Unable to detect the current WordPress site domain.');
        }

        $payload = $this->remote_post_json('/api/wordpress/pricing/bootstrap', [
            'store' => $store,
        ]);

        $this->save_bootstrap_data($payload);

        return $payload;
    }

    private function ensure_remote_token() {
        $token = $this->get_saved_token();
        if ($token !== '') {
            return $token;
        }

        $payload = $this->bootstrap_remote_store();
        $token = !empty($payload['token']) ? trim((string) $payload['token']) : '';

        if ($token === '') {
            throw new Exception('Unable to connect the pricing service for this store.');
        }

        return $token;
    }

    private function redirect_to_settings() {
        wp_safe_redirect(admin_url('admin.php?page=kijs-settings'));
        exit;
    }

    private function validate_pricing_url($pricing_url) {
        $pricing_url = esc_url_raw(trim((string) $pricing_url));

        if ($pricing_url === '') {
            throw new Exception('Pricing CSV URL is required.');
        }

        if (!wp_http_validate_url($pricing_url)) {
            throw new Exception('Please enter a valid http or https pricing CSV URL.');
        }

        return $pricing_url;
    }

    private function validate_uploaded_csv_file($field_name, $label) {
        if (empty($_FILES[$field_name]['tmp_name'])) {
            throw new Exception('Please choose the ' . $label . ' CSV file.');
        }

        $error_code = isset($_FILES[$field_name]['error']) ? (int) $_FILES[$field_name]['error'] : UPLOAD_ERR_OK;
        if ($error_code !== UPLOAD_ERR_OK) {
            throw new Exception('The ' . $label . ' CSV upload failed. Please try again.');
        }

        $tmp_file = (string) $_FILES[$field_name]['tmp_name'];
        $file_name = isset($_FILES[$field_name]['name'])
            ? sanitize_file_name(wp_unslash($_FILES[$field_name]['name']))
            : strtolower($label) . '.csv';
        $file_size = isset($_FILES[$field_name]['size']) ? (int) $_FILES[$field_name]['size'] : 0;

        if ($file_size <= 0) {
            throw new Exception('The uploaded CSV file is empty.');
        }

        if ($file_size > self::MAX_CSV_UPLOAD_SIZE) {
            throw new Exception('The uploaded CSV file is too large. Please keep it under 2 MB.');
        }

        $file_type = wp_check_filetype_and_ext($tmp_file, $file_name);
        $extension = !empty($file_type['ext']) ? strtolower((string) $file_type['ext']) : strtolower((string) pathinfo($file_name, PATHINFO_EXTENSION));
        if ($extension !== 'csv') {
            throw new Exception('Only CSV files are allowed for pricing import.');
        }

        $csv_text = file_get_contents($tmp_file);
        if ($csv_text === false || trim($csv_text) === '') {
            throw new Exception('Unable to read the uploaded CSV file.');
        }

        return [
            'fileName' => $file_name,
            'csvText'  => $csv_text,
        ];
    }

    private function has_uploaded_csv_file($field_name) {
        return !empty($_FILES[$field_name]['tmp_name']);
    }

    private function build_preview_summary_message($summary) {
        if (!is_array($summary) || empty($summary)) {
            return '';
        }

        $parts = [];
        foreach ($summary as $key => $value) {
            if (is_scalar($value) && $value !== '') {
                $label = ucwords(str_replace(['_', '-'], ' ', (string) $key));
                $parts[] = $label . ': ' . $value;
            }
        }

        if (empty($parts)) {
            return '';
        }

        return ' Summary: ' . implode(', ', $parts) . '.';
    }

    public function download_sample_csv() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to perform this action.', 'keyideas-jewelry-configurator'));
        }

        check_admin_referer('kijs_download_sample_csv', 'kijs_sample_csv_nonce');

        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="ring-pricing-sample.csv"');
        echo self::RING_PRICING_SAMPLE_CSV;
        exit;
    }

    public function handle_pricing_action() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to perform this action.', 'keyideas-jewelry-configurator'));
        }

        check_admin_referer('kijs_pricing_action', 'kijs_pricing_nonce');

        $pricing_action = isset($_POST['kijs_pricing_action'])
            ? sanitize_key(wp_unslash($_POST['kijs_pricing_action']))
            : '';

        try {
            if ($pricing_action === 'connect') {
                $payload = $this->bootstrap_remote_store();
                $pricing_url = isset($payload['pricingUrl']) ? (string) $payload['pricingUrl'] : '';
                $message = 'Pricing service connected successfully.';

                if ($pricing_url !== '') {
                    $message .= ' Existing pricing URL loaded.';
                }

                $this->set_admin_notice('success', $message);
                $this->redirect_to_settings();
            }

            if (false && $pricing_action === 'save_pricing_url') {
                $pricing_url = isset($_POST['kijs_ring_pricing_url'])
                    ? $this->validate_pricing_url(wp_unslash($_POST['kijs_ring_pricing_url']))
                    : '';

                $store = $this->get_store_key();
                $token = $this->ensure_remote_token();
                $preview = $this->remote_post_json('/api/wordpress/pricing/preview', [
                    'store'      => $store,
                    'token'      => $token,
                    'pricingUrl' => $pricing_url,
                ]);

                if (empty($preview['pricing'])) {
                    throw new Exception('Pricing preview did not return any pricing data.');
                }

                $this->remote_post_json('/api/wordpress/pricing/save', [
                    'store'       => $store,
                    'token'       => $token,
                    'pricingUrl'  => $pricing_url,
                    'pricingData' => $preview['pricing'],
                ]);

                update_option('kijs_ring_pricing_url', $pricing_url);
                $message = 'Pricing URL validated and saved successfully.';
                $message .= $this->build_preview_summary_message(isset($preview['summary']) ? $preview['summary'] : []);
                $this->set_admin_notice('success', $message);
                $this->redirect_to_settings();
            }

            if (false && $pricing_action === 'import_csv') {
                $upload = $this->validate_uploaded_csv_file();
                $store = $this->get_store_key();
                $token = $this->ensure_remote_token();
                $pricing_url = '';

                if (isset($_POST['kijs_ring_pricing_url']) && trim((string) wp_unslash($_POST['kijs_ring_pricing_url'])) !== '') {
                    $pricing_url = $this->validate_pricing_url(wp_unslash($_POST['kijs_ring_pricing_url']));
                } else {
                    $pricing_url = trim((string) get_option('kijs_ring_pricing_url', ''));
                }

                $preview = $this->remote_post_json('/api/wordpress/pricing/preview', [
                    'store'    => $store,
                    'token'    => $token,
                    'csvText'  => $upload['csvText'],
                    'fileName' => $upload['fileName'],
                ]);

                if (empty($preview['pricing'])) {
                    throw new Exception('CSV preview did not return any pricing data.');
                }

                $this->remote_post_json('/api/wordpress/pricing/save', [
                    'store'       => $store,
                    'token'       => $token,
                    'pricingUrl'  => $pricing_url,
                    'pricingData' => $preview['pricing'],
                ]);

                if ($pricing_url !== '') {
                    update_option('kijs_ring_pricing_url', $pricing_url);
                }

                $message = 'CSV pricing imported successfully.';
                $message .= $this->build_preview_summary_message(isset($preview['summary']) ? $preview['summary'] : []);
                $this->set_admin_notice('success', $message);
                $this->redirect_to_settings();
            }

            if ($pricing_action === 'import_v2_csv' || $pricing_action === 'import_v2_products' || $pricing_action === 'import_v2_stones') {
                $import_type = $pricing_action === 'import_v2_products'
                    ? 'products'
                    : ($pricing_action === 'import_v2_stones' ? 'stones' : 'both');
                $products_url_input = isset($_POST['kijs_products_csv_url'])
                    ? trim((string) wp_unslash($_POST['kijs_products_csv_url']))
                    : '';
                $stones_url_input = isset($_POST['kijs_stones_csv_url'])
                    ? trim((string) wp_unslash($_POST['kijs_stones_csv_url']))
                    : '';
                $products_url = $products_url_input !== ''
                    ? $this->validate_pricing_url($products_url_input)
                    : '';
                $stones_url = $stones_url_input !== ''
                    ? $this->validate_pricing_url($stones_url_input)
                    : '';
                if ($import_type === 'products') {
                    $stones_url = '';
                } elseif ($import_type === 'stones') {
                    $products_url = '';
                }
                $products = $this->has_uploaded_csv_file('kijs_products_csv')
                    ? $this->validate_uploaded_csv_file('kijs_products_csv', 'products')
                    : null;
                $stones = $this->has_uploaded_csv_file('kijs_stones_csv')
                    ? $this->validate_uploaded_csv_file('kijs_stones_csv', 'stones')
                    : null;

                if ($import_type === 'products') {
                    $stones = null;
                } elseif ($import_type === 'stones') {
                    $products = null;
                }

                if ($import_type !== 'stones' && !$products && $products_url === '') {
                    throw new Exception('Provide a products CSV URL or upload the products CSV file.');
                }

                if ($import_type !== 'products' && !$stones && $stones_url === '') {
                    throw new Exception('Provide a stones CSV URL or upload the stones CSV file.');
                }

                $store = $this->get_store_key();
                $token = $this->ensure_remote_token();

                $preview = $this->remote_post_json('/api/wordpress/pricing-v2/preview', [
                    'store'           => $store,
                    'token'           => $token,
                    'productsCsvText' => $products ? $products['csvText'] : '',
                    'stonesCsvText'   => $stones ? $stones['csvText'] : '',
                    'productsUrl'     => $products_url,
                    'stonesUrl'       => $stones_url,
                ]);

                if (empty($preview['complete']) || empty($preview['pricingData'])) {
                    throw new Exception(!empty($preview['message']) ? (string) $preview['message'] : 'Both V2 CSV files must pass validation.');
                }

                $this->remote_post_json('/api/wordpress/pricing-v2/save', [
                    'store'       => $store,
                    'token'       => $token,
                    'pricingData' => $preview['pricingData'],
                    'productsUrl' => $products_url,
                    'stonesUrl'   => $stones_url,
                ]);

                if ($products_url !== '') {
                    update_option('kijs_products_pricing_url', $products_url);
                }

                if ($stones_url !== '') {
                    update_option('kijs_stones_pricing_url', $stones_url);
                }

                $message = 'Products and stones pricing imported successfully.';
                $message .= $this->build_preview_summary_message(isset($preview['summary']) ? $preview['summary'] : []);
                $this->set_admin_notice('success', $message);
                $this->redirect_to_settings();
            }

            if ($pricing_action === 'export_v2_products' || $pricing_action === 'export_v2_stones') {
                $store = $this->get_store_key();
                $token = $this->ensure_remote_token();
                $type = $pricing_action === 'export_v2_products' ? 'products' : 'stones';
                $response = $this->remote_get('/api/wordpress/pricing-v2/export', [
                    'store' => $store,
                    'token' => $token,
                    'type'  => $type,
                ]);

                $filename = $store !== '' ? $store . '-ring-pricing-' . $type . '.csv' : 'ring-pricing-' . $type . '.csv';
                $content_type = !empty($response['content_type']) ? (string) $response['content_type'] : 'text/csv; charset=utf-8';

                nocache_headers();
                header('Content-Type: ' . $content_type);
                header('Content-Disposition: attachment; filename="' . sanitize_file_name($filename) . '"');
                echo $response['body'];
                exit;
            }

            if (false && $pricing_action === 'export_csv') {
                $store = $this->get_store_key();
                $token = $this->ensure_remote_token();
                $response = $this->remote_get('/api/wordpress/pricing/export', [
                    'store' => $store,
                    'token' => $token,
                ]);

                $filename = $store !== '' ? $store . '-ring-pricing.csv' : 'ring-pricing.csv';
                $content_type = !empty($response['content_type']) ? (string) $response['content_type'] : 'text/csv; charset=utf-8';

                nocache_headers();
                header('Content-Type: ' . $content_type);
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                echo $response['body'];
                exit;
            }

            throw new Exception('Unsupported pricing action.');
        } catch (Exception $exception) {
            $this->set_admin_notice('error', $exception->getMessage());
            $this->redirect_to_settings();
        }
    }

    public function page() {
        $page = $this->get_configurator_page();
        $page_id = $page ? (int) $page->ID : 0;
        $page_slug = $page ? (string) $page->post_name : $this->get_saved_page_slug();
        $page_url = $page_id ? get_permalink($page_id) : '';
        $page_title = $page ? get_the_title($page_id) : self::build_page_title_from_slug($page_slug);
        $page_status = $this->get_page_status_label($page);
        $store_key = $this->get_store_key();
        $saved_token = $this->get_saved_token();
        $saved_products_url = get_option('kijs_products_pricing_url', '');
        $saved_stones_url = get_option('kijs_stones_pricing_url', '');
        $api_base_url = $this->get_api_base_url();
        $notice = $this->consume_admin_notice();
        ?>

        <div class="wrap">
            <h1>Jewelry Configurator Settings</h1>

            <?php if ($notice) : ?>
                <div class="notice notice-<?php echo esc_attr($notice['type'] === 'success' ? 'success' : 'error'); ?> is-dismissible">
                    <p><?php echo esc_html($notice['message']); ?></p>
                </div>
            <?php endif; ?>

            <?php settings_errors('kijs_page_slug'); ?>

            <form method="post" action="options.php">
                <?php settings_fields('kijs_settings'); ?>

                <table class="form-table">
                    <tr>
                        <th>Page Slug</th>
                        <td>
                            <input type="text"
                                   name="kijs_page_slug"
                                   value="<?php echo esc_attr($page_slug); ?>"
                                   class="regular-text"
                                   placeholder="<?php echo esc_attr(self::DEFAULT_PAGE_SLUG); ?>">
                            <p class="description">Default slug is <code><?php echo esc_html(self::DEFAULT_PAGE_SLUG); ?></code>. Saving a free slug creates a new configurator page with the shortcode. If that slug is already taken, the plugin saves that same slug without changing the existing page content.</p>
                        </td>
                    </tr>

                    <tr>
                        <th>Active Page</th>
                        <td>
                            <strong><?php echo esc_html($page_title); ?></strong>
                            <?php if ($page_id > 0) : ?>
                                <p class="description">
                                    ID: <?php echo esc_html((string) $page_id); ?> |
                                    Status: <?php echo esc_html($page_status); ?>
                                </p>
                            <?php else : ?>
                                <p class="description">No active configurator page found yet. Saving the slug will create one.</p>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <tr>
                        <th>Configurator Page</th>
                        <td>
                            <?php if ($page_url !== '') : ?>
                                <a href="<?php echo esc_url($page_url); ?>" target="_blank" rel="noreferrer">
                                    Open Page
                                </a>
                            <?php else : ?>
                                <span>No page available yet.</span>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <tr>
                        <th>Plan</th>
                        <td><strong>Free</strong></td>
                    </tr>

                    <tr>
                        <th>Contact</th>
                        <td>
                            <a href="https://www.keyideasinfotech.com/contact-us/" target="_blank" rel="noreferrer">
                                Contact Keyideas
                            </a>
                        </td>
                    </tr>
                </table>

                <?php submit_button('Save General Settings'); ?>
            </form>

            <hr>

            <h2>Ring Pricing</h2>
            <p>Import Products and Stones pricing separately. Each CSV URL is checked against the required V2 format before it is saved.</p>

            <style>
                .kijs-pricing-import-grid { display: flex; gap: 20px; max-width: 900px; margin-top: 20px; }
                .kijs-pricing-import-card { flex: 1 1 0; min-width: 320px; padding: 22px; border: 1px solid #dcdcde; border-radius: 6px; background: #fff; box-sizing: border-box; }
                .kijs-pricing-import-card h3 { margin: 0 0 8px; font-size: 16px; }
                .kijs-pricing-import-card p { margin: 0 0 14px; }
                .kijs-pricing-import-card .kijs-pricing-step { color: #50575e; font-size: 13px; }
                .kijs-pricing-import-card label { display: block; margin: 18px 0 6px; font-weight: 600; }
                .kijs-pricing-import-card input[type="url"] { width: 100%; }
                .kijs-pricing-import-card .description { margin-top: 7px; margin-bottom: 16px; }
                @media (max-width: 782px) { .kijs-pricing-import-grid { display: block; } .kijs-pricing-import-card { margin-bottom: 16px; } }
            </style>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="kijs_pricing_action">
                <?php wp_nonce_field('kijs_pricing_action', 'kijs_pricing_nonce'); ?>

                <table class="form-table">
                    <tr>
                        <th>Store Domain</th>
                        <td>
                            <code><?php echo esc_html($store_key !== '' ? $store_key : home_url()); ?></code>
                        </td>
                    </tr>

                    <tr>
                        <th>Connection Status</th>
                        <td>
                            <strong><?php echo esc_html($saved_token !== '' ? 'Connected' : 'Not Connected'); ?></strong>
                            <p class="description">
                                <?php echo esc_html($saved_token !== '' ? 'Pricing token is already saved for this WordPress store.' : 'Connect once before managing store-wise pricing data.'); ?>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th>Pricing Import</th>
                        <td>
                            <div class="kijs-pricing-import-grid">
                                <section class="kijs-pricing-import-card" aria-labelledby="kijs-products-pricing-title">
                                    <h3 id="kijs-products-pricing-title">Products pricing</h3>
                                    <p class="kijs-pricing-step">1. Download the sample. 2. Host your completed CSV. 3. Paste its public URL.</p>
                                    <p><a class="button button-secondary" href="<?php echo esc_url($api_base_url . '/api/common-admin/settings/sample-csv-v2?type=products'); ?>">Download sample CSV</a></p>
                                    <label for="kijs_products_csv_url">Products CSV URL</label>
                                    <input type="url" id="kijs_products_csv_url" name="kijs_products_csv_url" value="<?php echo esc_attr($saved_products_url); ?>" placeholder="https://example.com/products.csv">
                                    <p class="description">The URL and Products CSV columns are validated before import.</p>
                                    <button type="submit" class="button button-primary" name="kijs_pricing_action" value="import_v2_products">Import products</button>
                                </section>

                                <section class="kijs-pricing-import-card" aria-labelledby="kijs-stones-pricing-title">
                                    <h3 id="kijs-stones-pricing-title">Stones pricing</h3>
                                    <p class="kijs-pricing-step">1. Download the sample. 2. Host your completed CSV. 3. Paste its public URL.</p>
                                    <p><a class="button button-secondary" href="<?php echo esc_url($api_base_url . '/api/common-admin/settings/sample-csv-v2?type=stones'); ?>">Download sample CSV</a></p>
                                    <label for="kijs_stones_csv_url">Stones CSV URL</label>
                                    <input type="url" id="kijs_stones_csv_url" name="kijs_stones_csv_url" value="<?php echo esc_attr($saved_stones_url); ?>" placeholder="https://example.com/stones.csv">
                                    <p class="description">The URL and Stones CSV columns are validated before import.</p>
                                    <button type="submit" class="button button-primary" name="kijs_pricing_action" value="import_v2_stones">Import stones</button>
                                </section>
                            </div>
                        </td>
                    </tr>
                </table>

                <p class="submit">
                    <button type="submit" class="button button-secondary" name="kijs_pricing_action" value="connect">Connect Store</button>
                </p>
            </form>
        </div>
        <?php
    }
}
