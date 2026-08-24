<?php
if (!defined('ABSPATH')) exit;

class KIJS_Admin {

    const DEFAULT_API_BASE_URL = 'https://jewelry-configurator-app-44j3g.kinsta.app';
    const NOTICE_TRANSIENT_PREFIX = 'kijs_admin_notice_';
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
            ]
        );
    }

    public function sanitize_page_slug($input) {
        if (!is_string($input)) {
            return 'kijs_jewelry_configurator';
        }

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

            if ($pricing_action === 'save_pricing_url') {
                $pricing_url = isset($_POST['kijs_ring_pricing_url'])
                    ? esc_url_raw(wp_unslash($_POST['kijs_ring_pricing_url']))
                    : '';

                if ($pricing_url === '') {
                    throw new Exception('Pricing CSV URL is required.');
                }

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
                    'store'      => $store,
                    'token'      => $token,
                    'pricingUrl' => $pricing_url,
                    'pricingData'=> $preview['pricing'],
                ]);

                update_option('kijs_ring_pricing_url', $pricing_url);
                $this->set_admin_notice('success', 'Pricing URL validated and saved successfully.');
                $this->redirect_to_settings();
            }

            if ($pricing_action === 'import_csv') {
                if (empty($_FILES['kijs_pricing_csv']['tmp_name'])) {
                    throw new Exception('Please choose a CSV file to import.');
                }

                $tmp_file = (string) $_FILES['kijs_pricing_csv']['tmp_name'];
                $file_name = isset($_FILES['kijs_pricing_csv']['name'])
                    ? sanitize_file_name(wp_unslash($_FILES['kijs_pricing_csv']['name']))
                    : 'pricing.csv';

                $csv_text = file_get_contents($tmp_file);
                if ($csv_text === false || trim($csv_text) === '') {
                    throw new Exception('Unable to read the uploaded CSV file.');
                }

                $store = $this->get_store_key();
                $token = $this->ensure_remote_token();
                $pricing_url = isset($_POST['kijs_ring_pricing_url'])
                    ? esc_url_raw(wp_unslash($_POST['kijs_ring_pricing_url']))
                    : trim((string) get_option('kijs_ring_pricing_url', ''));

                $preview = $this->remote_post_json('/api/wordpress/pricing/preview', [
                    'store'    => $store,
                    'token'    => $token,
                    'csvText'  => $csv_text,
                    'fileName' => $file_name,
                ]);

                if (empty($preview['pricing'])) {
                    throw new Exception('CSV preview did not return any pricing data.');
                }

                $this->remote_post_json('/api/wordpress/pricing/save', [
                    'store'      => $store,
                    'token'      => $token,
                    'pricingUrl' => $pricing_url,
                    'pricingData'=> $preview['pricing'],
                ]);

                if ($pricing_url !== '') {
                    update_option('kijs_ring_pricing_url', $pricing_url);
                }

                $message = 'CSV pricing imported successfully.';
                if (!empty($preview['summary']) && is_array($preview['summary'])) {
                    $message .= ' Preview generated and pricing synced to the configurator.';
                }

                $this->set_admin_notice('success', $message);
                $this->redirect_to_settings();
            }

            if ($pricing_action === 'export_csv') {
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
        $page_id = get_option('kijs_page_id');
        $page_slug = get_option('kijs_page_slug', 'kijs_jewelry_configurator');
        $page_url = $page_id ? get_permalink($page_id) : '#';
        $store_key = $this->get_store_key();
        $saved_token = $this->get_saved_token();
        $pricing_url = trim((string) get_option('kijs_ring_pricing_url', ''));
        $sample_csv_url = wp_nonce_url(
            admin_url('admin-post.php?action=kijs_download_sample_csv'),
            'kijs_download_sample_csv',
            'kijs_sample_csv_nonce'
        );
        $notice = $this->consume_admin_notice();
        ?>

        <div class="wrap">
            <h1>Jewelry Configurator Settings</h1>

            <?php if ($notice) : ?>
                <div class="notice notice-<?php echo esc_attr($notice['type'] === 'success' ? 'success' : 'error'); ?> is-dismissible">
                    <p><?php echo esc_html($notice['message']); ?></p>
                </div>
            <?php endif; ?>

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
                            <a href="<?php echo esc_url($page_url); ?>" target="_blank" rel="noreferrer">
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
            <p>Manage ring pricing for this WordPress store using the same backend pricing logic as the app.</p>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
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
                            <?php if ($saved_token !== '') : ?>
                                <p class="description">Pricing token saved for this WordPress store.</p>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <tr>
                        <th>Pricing CSV URL</th>
                        <td>
                            <input type="url"
                                   name="kijs_ring_pricing_url"
                                   value="<?php echo esc_attr($pricing_url); ?>"
                                   class="regular-text"
                                   placeholder="https://docs.google.com/... or https://example.com/ring-pricing.csv">
                            <p class="description">Paste the live CSV or Google Sheet export URL used for ring pricing.</p>
                        </td>
                    </tr>

                    <tr>
                        <th>Import CSV</th>
                        <td>
                            <input type="file" name="kijs_pricing_csv" accept=".csv,text/csv">
                            <p class="description">Upload a CSV file to preview and save pricing directly for this WordPress store.</p>
                        </td>
                    </tr>

                    <tr>
                        <th>Sample CSV</th>
                        <td>
                            <a href="<?php echo esc_url($sample_csv_url); ?>" target="_blank" rel="noreferrer">Download sample CSV</a>
                        </td>
                    </tr>
                </table>

                <p class="submit">
                    <button type="submit" class="button button-secondary" name="kijs_pricing_action" value="connect">Connect Pricing</button>
                    <button type="submit" class="button button-primary" name="kijs_pricing_action" value="save_pricing_url">Save Pricing URL</button>
                    <button type="submit" class="button button-secondary" name="kijs_pricing_action" value="import_csv">Import CSV</button>
                    <button type="submit" class="button button-secondary" name="kijs_pricing_action" value="export_csv">Export Current CSV</button>
                </p>
            </form>
        </div>
        <?php
    }
}
