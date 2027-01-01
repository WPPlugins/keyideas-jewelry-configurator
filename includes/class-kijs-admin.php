<?php
if (!defined('ABSPATH')) exit;

class KIJS_Admin {

    const MENU_SLUG = 'kijs-overview';
    const DEFAULT_API_BASE_URL = 'https://jewelith-central.apps2.keyideasglobal.com';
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
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('admin_init', [$this, 'settings']);
        add_action('admin_init', [$this, 'maybe_switch_api_base'], 5);
        add_action('admin_post_kijs_pricing_action', [$this, 'handle_pricing_action']);
        add_action('admin_post_kijs_create_catalog_page', [$this, 'handle_create_catalog_page']);
        add_action('wp_ajax_kijs_check_page_slug', [$this, 'ajax_check_page_slug']);
        add_action('admin_post_kijs_download_sample_csv', [$this, 'download_sample_csv']);
        add_action('wp_ajax_kijs_fp_load', [$this, 'ajax_fp_load']);
        add_action('wp_ajax_kijs_fp_save', [$this, 'ajax_fp_save']);
        add_action('wp_ajax_kijs_ap_load', [$this, 'ajax_ap_load']);
        add_action('wp_ajax_kijs_ap_save', [$this, 'ajax_ap_save']);
        add_action('wp_ajax_kijs_ap_language', [$this, 'ajax_ap_language']);
        add_action('wp_ajax_kijs_ap_upload', [$this, 'ajax_ap_upload']);
        add_action('wp_ajax_kijs_ap_fonts', [$this, 'ajax_ap_fonts']);
        add_action('wp_ajax_kijs_ap_sync', [$this, 'ajax_ap_sync']);
        add_action('wp_ajax_kijs_ap_viewer', [$this, 'ajax_ap_viewer']);
        add_action('wp_ajax_kijs_ap_step_done', [$this, 'ajax_ap_step_done']);
        add_action('wp_ajax_kijs_pages_step_done', [$this, 'ajax_pages_step_done']);
    }

    /**
     * Menu icon: a faceted gem with a 360° orbit arrow, as a base64 SVG data URI.
     * WordPress recolors the fill to match the admin color scheme.
     */
    private function menu_icon() {
        $svg = file_get_contents(KIJS_PATH . 'assets/kijs-menu-icon.svg'); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
        if (false === $svg) {
            return 'dashicons-admin-customizer';
        }

        return 'data:image/svg+xml;base64,' . base64_encode($svg); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
    }

    /**
     * Dashboard pages, in menu order: key => [label, admin page slug].
     * The first page is the top-level menu. Settings keeps its original kijs-settings slug.
     */
    public static function pages() {
        return [
            'overview'         => ['label' => __('App Overview', 'keyideas-jewelry-configurator'), 'slug' => self::MENU_SLUG],
            'plan'             => ['label' => __('Plan', 'keyideas-jewelry-configurator'), 'slug' => 'kijs-plan'],
            'settings'         => ['label' => __('Settings', 'keyideas-jewelry-configurator'), 'slug' => 'kijs-settings'],
            'appearance'       => ['label' => __('Appearance', 'keyideas-jewelry-configurator'), 'slug' => 'kijs-appearance'],
            'add-ons'          => ['label' => __('Add-Ons & Integrations', 'keyideas-jewelry-configurator'), 'slug' => 'kijs-add-ons'],
            'premium-features' => ['label' => __('Premium Features', 'keyideas-jewelry-configurator'), 'slug' => 'kijs-premium-features'],
            'contact-us'       => ['label' => __('Contact Us', 'keyideas-jewelry-configurator'), 'slug' => 'kijs-contact-us'],
        ];
    }

    public function menu() {
        add_menu_page(
            'Keyideas Jewelry Configurator',
            'Keyideas Jewelry Configurator',
            'manage_options',
            self::MENU_SLUG,
            $this->page_callback('overview'),
            $this->menu_icon(),
            '2.1' // Right after Dashboard (position 2), above the first separator (4).
        );

        foreach (self::pages() as $key => $item) {
            add_submenu_page(
                self::MENU_SLUG,
                $item['label'],
                $item['label'],
                'manage_options',
                $item['slug'],
                // The first submenu shares the top-level slug, whose page is already hooked by add_menu_page().
                $item['slug'] === self::MENU_SLUG ? '' : $this->page_callback($key)
            );
        }
    }

    /**
     * Render callback of a dashboard page. Pages without content yet use the placeholder.
     */
    private function page_callback($key) {
        $callbacks = [
            'overview'         => [$this, 'render_overview_page'],
            'plan'             => [$this, 'render_plan_page'],
            'premium-features' => [$this, 'render_premium_page'],
            'appearance'       => [$this, 'render_appearance_page'],
            'add-ons'          => [$this, 'render_addons_page'],
            'settings'         => [$this, 'page'],
            'contact-us'       => [$this, 'render_contact_page'],
        ];
        $callback = isset($callbacks[$key]) ? $callbacks[$key] : [$this, 'render_placeholder_page'];

        // Every page starts with the plugin header, printed before the page's own markup.
        return function () use ($callback) {
            $this->render_plugin_header();
            call_user_func($callback);
        };
    }

    /**
     * Plugin header shown on top of every dashboard page: icon, name, version, short description
     * and the pricing service connection status.
     */
    public function render_plugin_header() {
        if (!function_exists('get_plugin_data')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $plugin_info = get_plugin_data(KIJS_HOME_FILE, false, true);
        $is_connected = $this->get_saved_token() !== '';
        ?>
        <header class="kijs-plugin-header">
            <span class="kijs-plugin-header-icon"><img src="<?php echo esc_url(KIJS_URL . 'assets/kijs-header-icon.svg'); ?>" alt=""></span>
            <div class="kijs-plugin-header-text">
                <h2 class="kijs-plugin-header-title">
                    <?php echo esc_html($plugin_info['Name']); ?>
                    <?php /* translators: %s: plugin version number */ ?>
                    <span class="kijs-plugin-header-version"><?php echo esc_html(sprintf(__('Version %s', 'keyideas-jewelry-configurator'), $plugin_info['Version'])); ?></span>
                </h2>
                <p><?php esc_html_e('Let shoppers design their own rings, bracelets, and necklaces in a real-time 3D preview, then add the configured piece to the WooCommerce cart.', 'keyideas-jewelry-configurator'); ?></p>
            </div>
            <span class="kijs-plugin-header-status <?php echo $is_connected ? 'is-active' : ''; ?>">
                <?php echo $is_connected ? esc_html__('Connected', 'keyideas-jewelry-configurator') : esc_html__('Not connected', 'keyideas-jewelry-configurator'); ?>
            </span>
        </header>
        <?php
    }

    /**
     * Key of the dashboard page shown in the current admin request, or '' on other screens.
     */
    public static function current_page() {
        $slug = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        foreach (self::pages() as $key => $item) {
            if ($item['slug'] === $slug) {
                return $key;
            }
        }

        return '';
    }

    /** File time, so a changed stylesheet or script is not served from the browser cache. */
    private function asset_ver($relative_path) {
        $path = KIJS_PATH . ltrim($relative_path, '/');
        return file_exists($path) ? (string) filemtime($path) : KIJS_VERSION;
    }

    /**
     * Styles and scripts of the dashboard pages.
     *
     * Every page gets the plugin styles (kijs-admin.css, scoped to .kijs-admin). App Overview, Plan,
     * Settings, Premium Features and Contact Us also get the icon font; Overview, Plan and Settings get
     * their page script; Contact Us gets the forms service loader.
     */
    public function enqueue_assets() {
        $current_page = self::current_page();
        if ($current_page === '') {
            return;
        }

        wp_enqueue_style('kijs-admin-font', 'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap', [], null); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google Fonts URL must not get a ?ver= suffix
        wp_enqueue_style('kijs-admin', KIJS_URL . 'assets/kijs-admin.css', ['kijs-admin-font'], $this->asset_ver('assets/kijs-admin.css'));

        if (!in_array($current_page, ['overview', 'plan', 'settings', 'appearance', 'add-ons', 'premium-features', 'contact-us'], true)) {
            return;
        }

        $this->enqueue_support_widget($current_page);

        wp_enqueue_style('kijs-remixicon', KIJS_URL . 'assets/libs/remixicon.min.css', [], '4.3.0');

        // Toast messages (saved / error notices) on every dashboard page; loaded before the page scripts.
        wp_enqueue_script('kijs-toast', KIJS_URL . 'assets/kijs-toast.js', [], KIJS_VERSION, true);
        wp_localize_script('kijs-toast', 'kijsToastI18n', [
            'success' => __('Success', 'keyideas-jewelry-configurator'),
            'error'   => __('Error', 'keyideas-jewelry-configurator'),
            'warning' => __('Warning', 'keyideas-jewelry-configurator'),
            'info'    => __('Info', 'keyideas-jewelry-configurator'),
            'dismiss' => __('Dismiss', 'keyideas-jewelry-configurator'),
        ]);

        if ($current_page === 'overview') {
            wp_enqueue_script('kijs-overview', KIJS_URL . 'assets/kijs-overview.js', [], KIJS_VERSION, true);
            wp_enqueue_script('kijs-filter-pricing', KIJS_URL . 'assets/kijs-filter-pricing.js', [], KIJS_VERSION, true);
            wp_localize_script('kijs-filter-pricing', 'kijsFilterPricing', [
                'ajaxUrl'  => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('kijs_fp'),
                'iconBase' => KIJS_URL . 'assets/images/catalog/',
                'meta'     => KIJS_Filter_Pricing::meta(),
                'i18n'     => [
                    'loading'     => __('Loading your catalog…', 'keyideas-jewelry-configurator'),
                    'loadFailed'  => __('The catalog could not be loaded.', 'keyideas-jewelry-configurator'),
                    'retry'       => __('Retry', 'keyideas-jewelry-configurator'),
                    'selected'    => __('%d selected', 'keyideas-jewelry-configurator'),
                    'saving'      => __('Saving…', 'keyideas-jewelry-configurator'),
                    'saveContinue' => __('Save & Continue', 'keyideas-jewelry-configurator'),
                    'continue'    => __('Continue', 'keyideas-jewelry-configurator'),
                    'savedBanner' => __('Configurator pricing saved successfully (Ring).', 'keyideas-jewelry-configurator'),
                    'keepOneType' => __('Keep at least one ring type.', 'keyideas-jewelry-configurator'),
                    'ringTypes'   => __('Ring Types', 'keyideas-jewelry-configurator'),
                    'engagement'  => __('Engagement rings', 'keyideas-jewelry-configurator'),
                    'wedding'     => __('Wedding bands', 'keyideas-jewelry-configurator'),
                    'jewelryFailed' => __('The jewelry catalog could not be loaded.', 'keyideas-jewelry-configurator'),
                    // Jewelry groups by the CSV's product_type, named as in the Pro app; other types show their own name.
                    'jewelryGroups' => [
                        'chain'          => [__('Chains', 'keyideas-jewelry-configurator'), __('chains', 'keyideas-jewelry-configurator')],
                        'metal'          => [__('Metals', 'keyideas-jewelry-configurator'), __('metals', 'keyideas-jewelry-configurator')],
                        'chain_length'   => [__('Chain Lengths', 'keyideas-jewelry-configurator'), __('chain lengths', 'keyideas-jewelry-configurator')],
                        'birthstone'     => [__('Birthstones', 'keyideas-jewelry-configurator'), __('birthstones', 'keyideas-jewelry-configurator')],
                        'charm'          => [__('Charms', 'keyideas-jewelry-configurator'), __('charms', 'keyideas-jewelry-configurator')],
                        'initial'        => [__('Initials', 'keyideas-jewelry-configurator'), __('initials', 'keyideas-jewelry-configurator')],
                        'name_pendant'   => [__('Name Pendants', 'keyideas-jewelry-configurator'), __('name pendants', 'keyideas-jewelry-configurator')],
                        'font'           => [__('Fonts', 'keyideas-jewelry-configurator'), __('fonts', 'keyideas-jewelry-configurator')],
                        'charm2d'        => [__('2D Charms', 'keyideas-jewelry-configurator'), __('2d charms', 'keyideas-jewelry-configurator')],
                        'charm3d'        => [__('3D Charms', 'keyideas-jewelry-configurator'), __('3d charms', 'keyideas-jewelry-configurator')],
                        'pendant_charm'  => [__('Pendant Charms', 'keyideas-jewelry-configurator'), __('pendant charms', 'keyideas-jewelry-configurator')],
                        'bracelet_size'  => [__('Bracelet Sizes', 'keyideas-jewelry-configurator'), __('bracelet sizes', 'keyideas-jewelry-configurator')],
                        'string_length'  => [__('String Lengths', 'keyideas-jewelry-configurator'), __('string lengths', 'keyideas-jewelry-configurator')],
                        'style'          => [__('Styles', 'keyideas-jewelry-configurator'), __('styles', 'keyideas-jewelry-configurator')],
                        'bead'           => [__('Beads', 'keyideas-jewelry-configurator'), __('beads', 'keyideas-jewelry-configurator')],
                        'bead_size'      => [__('Bead Sizes', 'keyideas-jewelry-configurator'), __('bead sizes', 'keyideas-jewelry-configurator')],
                        'spacer'         => [__('Spacers', 'keyideas-jewelry-configurator'), __('spacers', 'keyideas-jewelry-configurator')],
                        'metalic_spacer' => [__('Metallic Spacers', 'keyideas-jewelry-configurator'), __('metallic spacers', 'keyideas-jewelry-configurator')],
                        'thread_color'   => [__('Thread Colors', 'keyideas-jewelry-configurator'), __('thread colors', 'keyideas-jewelry-configurator')],
                    ],
                    'catalogs'    => [
                        'necklace' => __('Necklace', 'keyideas-jewelry-configurator'),
                        'bracelet' => __('Bracelet', 'keyideas-jewelry-configurator'),
                        'beaded'   => __('Beaded', 'keyideas-jewelry-configurator'),
                    ],
                    // Pricing URL card of each jewelry catalog, as in the Pro app
                    'catalogUrl'  => [
                        'necklace' => __('Necklace pricing URL', 'keyideas-jewelry-configurator'),
                        'bracelet' => __('Bracelet pricing URL', 'keyideas-jewelry-configurator'),
                        'beaded'   => __('Bead bracelet pricing URL', 'keyideas-jewelry-configurator'),
                    ],
                    'saved'       => __('Saved', 'keyideas-jewelry-configurator'),
                    'unsaved'     => __('Unsaved changes', 'keyideas-jewelry-configurator'),
                    'saveFailed'  => __('Could not save:', 'keyideas-jewelry-configurator'),
                    'discard'     => __('Discard', 'keyideas-jewelry-configurator'),
                    'save'        => __('Save', 'keyideas-jewelry-configurator'),
                    'showAll'     => __('Show all %1$d %2$s', 'keyideas-jewelry-configurator'),
                    'showFewer'   => __('Show fewer %s', 'keyideas-jewelry-configurator'),
                    'shoppersSee' => __('Shoppers see %s', 'keyideas-jewelry-configurator'),
                    /* translators: 1: price shoppers pay for the 18 inch chain, 2: its extra over the 16 inch chain. */
                    'lengthHint'  => __('Shoppers see %1$s (16 inch + %2$s)', 'keyideas-jewelry-configurator'),
                    'lengthAlways' => __('The storefront always offers both chain lengths.', 'keyideas-jewelry-configurator'),
                    'offer'       => __('Offer %s', 'keyideas-jewelry-configurator'),
                    'priceOf'     => __('%s price', 'keyideas-jewelry-configurator'),
                    'priceLocked' => __('Prices follow 1, 2, 3 in order in every section.', 'keyideas-jewelry-configurator'),
                    'show'        => __('Show %s', 'keyideas-jewelry-configurator'),
                    'dragHint'    => __('Drag to reorder', 'keyideas-jewelry-configurator'),
                    'noMatch'     => __('No options match your search.', 'keyideas-jewelry-configurator'),
                    'start'       => __('Start', 'keyideas-jewelry-configurator'),
                    'end'         => __('End', 'keyideas-jewelry-configurator'),
                    'gap'         => __('Gap', 'keyideas-jewelry-configurator'),
                    'rangeHelp'   => __('Lab carat sizes run from Start to End in steps of Gap.', 'keyideas-jewelry-configurator'),
                    'sourceSample' => __('Showing the default catalog. Save to make it your store’s pricing.', 'keyideas-jewelry-configurator'),
                    'sourceStore'  => __('Showing the pricing imported for your store.', 'keyideas-jewelry-configurator'),
                    'sourceSaved'  => __('Showing the filters and prices you saved.', 'keyideas-jewelry-configurator'),
                    'groups'      => [
                        'head'       => [__('Head Styles', 'keyideas-jewelry-configurator'), __('head styles', 'keyideas-jewelry-configurator')],
                        'shank'      => [__('Shank Styles', 'keyideas-jewelry-configurator'), __('shank styles', 'keyideas-jewelry-configurator')],
                        'metal'      => [__('Metals', 'keyideas-jewelry-configurator'), __('metals', 'keyideas-jewelry-configurator')],
                        'labCarat'   => [__('Lab Carat', 'keyideas-jewelry-configurator'), __('lab carats', 'keyideas-jewelry-configurator')],
                        'natCarat'   => [__('Natural Carat', 'keyideas-jewelry-configurator'), __('natural carats', 'keyideas-jewelry-configurator')],
                        'quality'    => [__('Quality Pricing', 'keyideas-jewelry-configurator'), __('quality grades', 'keyideas-jewelry-configurator')],
                        'shape'      => [__('Stone Shapes', 'keyideas-jewelry-configurator'), __('stone shapes', 'keyideas-jewelry-configurator')],
                        'band'       => [__('Bands', 'keyideas-jewelry-configurator'), __('bands', 'keyideas-jewelry-configurator')],
                        'bandWidth'  => [__('Band Widths', 'keyideas-jewelry-configurator'), __('band widths', 'keyideas-jewelry-configurator')],
                        'colored'    => [__('Colored Diamonds', 'keyideas-jewelry-configurator'), __('colored diamonds', 'keyideas-jewelry-configurator')],
                        'gemstone'   => [__('Gemstones', 'keyideas-jewelry-configurator'), __('gemstones', 'keyideas-jewelry-configurator')],
                        'sidestone'  => [__('Side Stones', 'keyideas-jewelry-configurator'), __('side stones', 'keyideas-jewelry-configurator')],
                    ],
                ],
            ]);

            // Appearance step: same settings as the Appearance page, with a live preview (kijs-overview-appearance.js).
            $config_page = $this->get_configurator_page();
            wp_enqueue_script('kijs-overview-appearance', KIJS_URL . 'assets/kijs-overview-appearance.js', [], $this->asset_ver('assets/kijs-overview-appearance.js'), true);
            wp_localize_script('kijs-overview-appearance', 'kijsOverviewAppearance', [
                'ajaxUrl'       => admin_url('admin-ajax.php'),
                'nonce'         => wp_create_nonce('kijs_ap'),
                'stringsUrl'    => KIJS_URL . 'assets/data/storefront-strings.json',
                'imageBase'     => KIJS_URL . 'assets/images/preview/',
                'flagBase'      => KIJS_URL . 'assets/images/flags/',
                'appearanceUrl' => admin_url('admin.php?page=kijs-appearance'),
                'languages'     => KIJS_Appearance::languages(),
                'regions'       => KIJS_Appearance::regions(),
                'presets'       => KIJS_Appearance::presets(),
                'weights'       => KIJS_Appearance::weights(),
                'underlines'    => KIJS_Appearance::underline_styles(),
                'systemFonts'   => KIJS_Appearance::system_fonts(),
                'fields'        => KIJS_Appearance::typography_fields(),
                'viewer'        => KIJS_Appearance::viewer_buttons(),
                'maxCsv'        => KIJS_Appearance::MAX_CSV,
                'previewUrl'    => $config_page ? get_permalink($config_page->ID) : '',
                'i18n'          => [
                    'loading'       => __('Loading your appearance settings…', 'keyideas-jewelry-configurator'),
                    'loadFailed'    => __('The appearance settings could not be loaded.', 'keyideas-jewelry-configurator'),
                    'retry'         => __('Retry', 'keyideas-jewelry-configurator'),
                    'saveFailed'    => __('Could not save:', 'keyideas-jewelry-configurator'),
                    'applied'       => __('%s applied to your configurator.', 'keyideas-jewelry-configurator'),
                    'customTheme'   => __('Custom theme', 'keyideas-jewelry-configurator'),
                    'custom'        => __('Custom', 'keyideas-jewelry-configurator'),
                    'applying'      => __('Applying…', 'keyideas-jewelry-configurator'),
                    'saving'        => __('Saving…', 'keyideas-jewelry-configurator'),
                    'matching'      => __('Matching…', 'keyideas-jewelry-configurator'),
                    'colorsMatched' => __('Colors matched from your live theme. Apply theme to save them.', 'keyideas-jewelry-configurator'),
                    'typeMatched'   => __('Typography matched from your live theme. Save typography to keep them.', 'keyideas-jewelry-configurator'),
                    'noThemeColors' => __('Your theme (%s) has no color palette to match.', 'keyideas-jewelry-configurator'),
                    'noThemeFonts'  => __('Your theme (%s) has no fonts to match.', 'keyideas-jewelry-configurator'),
                    'typeSaved'     => __('Typography saved.', 'keyideas-jewelry-configurator'),
                    'badColor'      => __('Use a hex color such as #262626.', 'keyideas-jewelry-configurator'),
                    'default'       => __('Default', 'keyideas-jewelry-configurator'),
                    'setDefault'    => __('Set default', 'keyideas-jewelry-configurator'),
                    'download'      => __('Download', 'keyideas-jewelry-configurator'),
                    'uploadCsv'     => __('Upload CSV', 'keyideas-jewelry-configurator'),
                    'uploaded'      => __('Uploaded', 'keyideas-jewelry-configurator'),
                    'uploadSaved'   => __('Translations uploaded for %s.', 'keyideas-jewelry-configurator'),
                    'csvTooBig'     => __('Upload a CSV up to 2MB.', 'keyideas-jewelry-configurator'),
                    'csvEmpty'      => __('The CSV is empty. Download the template and try again.', 'keyideas-jewelry-configurator'),
                    'csvColumns'    => __('Use the columns String Key, English Text, and %s.', 'keyideas-jewelry-configurator'),
                    'csvDuplicate'  => __('Duplicate string keys: %s.', 'keyideas-jewelry-configurator'),
                    'csvEmptyRow'   => __('Translation cannot be empty for: %s.', 'keyideas-jewelry-configurator'),
                    'csvTooLong'    => __('Translation is too long for: %s.', 'keyideas-jewelry-configurator'),
                    'csvMissing'    => __('Missing string keys: %s.', 'keyideas-jewelry-configurator'),
                    'andMore'       => __('%1$s and %2$d more', 'keyideas-jewelry-configurator'),
                    'edit'          => __('Edit', 'keyideas-jewelry-configurator'),
                    'done'          => __('Done', 'keyideas-jewelry-configurator'),
                    'sizesSaved'    => __('Ring sizes saved.', 'keyideas-jewelry-configurator'),
                    'enable'        => __('Enable %s', 'keyideas-jewelry-configurator'),
                    'disable'       => __('Disable %s', 'keyideas-jewelry-configurator'),
                ],
            ]);
            return;
        }

        if ($current_page === 'plan') {
            wp_enqueue_script('kijs-plan', KIJS_URL . 'assets/kijs-plan.js', [], KIJS_VERSION, true);
            return;
        }

        if ($current_page === 'settings') {
            wp_enqueue_script('kijs-settings', KIJS_URL . 'assets/kijs-settings.js', [], $this->asset_ver('assets/kijs-settings.js'), true);
            wp_localize_script('kijs-settings', 'kijsSettings', [
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce'   => wp_create_nonce('kijs_check_page_slug'),
                'i18n'    => [
                    'empty'    => __('Enter a page name.', 'keyideas-jewelry-configurator'),
                    'checking' => __('Checking this page address…', 'keyideas-jewelry-configurator'),
                    'failed'   => __('Unable to check this page address right now.', 'keyideas-jewelry-configurator'),
                    'saving'   => __('Saving…', 'keyideas-jewelry-configurator'),
                ],
            ]);
            return;
        }

        if ($current_page === 'appearance') {
            $page = $this->get_configurator_page();
            wp_enqueue_script('kijs-appearance', KIJS_URL . 'assets/kijs-appearance.js', [], $this->asset_ver('assets/kijs-appearance.js'), true);
            wp_localize_script('kijs-appearance', 'kijsAppearance', [
                'ajaxUrl'     => admin_url('admin-ajax.php'),
                'nonce'       => wp_create_nonce('kijs_ap'),
                'stringsUrl'  => KIJS_URL . 'assets/data/storefront-strings.json',
                'previewUrl'  => $page ? get_permalink($page->ID) : '',
                'languages'   => KIJS_Appearance::languages(),
                'regions'     => KIJS_Appearance::regions(),
                'presets'     => KIJS_Appearance::presets(),
                'weights'     => KIJS_Appearance::weights(),
                'underlines'  => KIJS_Appearance::underline_styles(),
                'systemFonts' => KIJS_Appearance::system_fonts(),
                'defaults'    => KIJS_Appearance::defaults(),
                'fields'      => KIJS_Appearance::typography_fields(),
                'maxCsv'      => KIJS_Appearance::MAX_CSV,
                'layouts'     => KIJS_Appearance::layouts(),
                'limits'      => [
                    'shippingText' => KIJS_Appearance::SHIPPING_TEXT_MAX,
                    'faqItems'     => KIJS_Appearance::FAQ_MAX_ITEMS,
                    'faqTitle'     => KIJS_Appearance::FAQ_TITLE_MAX,
                    'faqQuestion'  => KIJS_Appearance::FAQ_QUESTION_MAX,
                    'faqAnswer'    => KIJS_Appearance::FAQ_ANSWER_MAX,
                ],
                'i18n'        => [
                    'loading'      => __('Loading your appearance settings…', 'keyideas-jewelry-configurator'),
                    'loadFailed'   => __('The appearance settings could not be loaded.', 'keyideas-jewelry-configurator'),
                    'retry'        => __('Retry', 'keyideas-jewelry-configurator'),
                    'unsaved'      => __('Unsaved changes', 'keyideas-jewelry-configurator'),
                    'saving'       => __('Saving…', 'keyideas-jewelry-configurator'),
                    'saved'        => __('Appearance saved. Your storefront uses it now.', 'keyideas-jewelry-configurator'),
                    'saveFailed'   => __('Could not save:', 'keyideas-jewelry-configurator'),
                    'default'      => __('Default', 'keyideas-jewelry-configurator'),
                    'setDefault'   => __('Set default', 'keyideas-jewelry-configurator'),
                    'download'     => __('Download', 'keyideas-jewelry-configurator'),
                    'upload'       => __('Upload', 'keyideas-jewelry-configurator'),
                    'uploaded'     => __('Uploaded', 'keyideas-jewelry-configurator'),
                    'languageSaved' => __('Language saved.', 'keyideas-jewelry-configurator'),
                    /* translators: %s: language name, e.g. English (US) */
                    'defaultLocked' => __('%s is the default language, so it stays on. Set another language as default first to remove it.', 'keyideas-jewelry-configurator'),
                    'uploadSaved'  => __('Translations uploaded for %s.', 'keyideas-jewelry-configurator'),
                    'csvTooBig'    => __('Upload a CSV up to 2MB.', 'keyideas-jewelry-configurator'),
                    'csvEmpty'     => __('The CSV is empty. Download the template and try again.', 'keyideas-jewelry-configurator'),
                    'csvColumns'   => __('Use the columns String Key, English Text, and %s.', 'keyideas-jewelry-configurator'),
                    'csvDuplicate' => __('Duplicate string keys: %s.', 'keyideas-jewelry-configurator'),
                    'csvEmptyRow'  => __('Translation cannot be empty for: %s.', 'keyideas-jewelry-configurator'),
                    'csvTooLong'   => __('Translation is too long for: %s.', 'keyideas-jewelry-configurator'),
                    'csvMissing'   => __('Missing string keys: %s.', 'keyideas-jewelry-configurator'),
                    'andMore'      => __('%1$s and %2$d more', 'keyideas-jewelry-configurator'),
                    'edit'         => __('Edit', 'keyideas-jewelry-configurator'),
                    'done'         => __('Done', 'keyideas-jewelry-configurator'),
                    'synced'       => __('Synced from your theme (%s).', 'keyideas-jewelry-configurator'),
                    'syncNone'     => __('Your theme has no colors or fonts to sync.', 'keyideas-jewelry-configurator'),
                    'selectedPreset' => __('Custom', 'keyideas-jewelry-configurator'),
                ],
            ]);
            return;
        }

        if ($current_page === 'premium-features') {
            wp_enqueue_script('kijs-premium', KIJS_URL . 'assets/kijs-premium.js', [], KIJS_VERSION, true);
            return;
        }

        // Contact Us form, rendered by the Keyideas forms service as a <central-form> element.
        if (function_exists('wp_enqueue_script_module')) {
            wp_enqueue_script_module('kijs-central-form', KIJS_FORMS_LOADER_URL, [], null);
        } else {
            // WordPress before 6.5 has no script modules API.
            add_action('admin_print_footer_scripts', function () {
                printf('<script type="module" src="%s"></script>', esc_url(KIJS_FORMS_LOADER_URL)); // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript
            });
        }
    }

    /**
     * Apps Manager support ticket widget ("Need help?") on the plugin's dashboard pages, for admins.
     * Mounted from code with diagnostic context about the site; no secrets are sent.
     *
     * @param string $current_page The plugin page slug.
     */
    private function enqueue_support_widget($current_page) {
        if (!current_user_can('manage_options')) {
            return;
        }

        $user    = wp_get_current_user();
        $prefill = [];
        $context = [
            'platform'         => 'wordpress',
            'store'            => [
                'url'  => home_url('/'),
                'name' => get_bloginfo('name'),
            ],
            'page'             => $current_page,
            'pluginVersion'    => KIJS_VERSION,
            'wordpressVersion' => get_bloginfo('version'),
        ];
        if (defined('WC_VERSION')) {
            $context['woocommerceVersion'] = WC_VERSION;
        }
        if ($user->exists()) {
            $context['user'] = ['id' => $user->ID];
            $name  = trim($user->display_name);
            $email = trim($user->user_email);
            if ($name !== '') {
                $prefill['name'] = $name;
            }
            if (is_email($email)) {
                $prefill['email'] = $email;
            }
        }

        $options = wp_json_encode(
            [
                'appId'   => KIJS_SUPPORT_APP_ID,
                'key'     => KIJS_SUPPORT_WIDGET_KEY,
                'context' => $context,
                'prefill' => (object) $prefill,
            ],
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        if ($options === false) {
            return;
        }

        wp_enqueue_script('kijs-support-widget', KIJS_SUPPORT_WIDGET_URL, [], null, true); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- hosted by Apps Manager, versioned there
        wp_add_inline_script('kijs-support-widget', 'window.AppsManagerSupport && window.AppsManagerSupport.mount(' . $options . ');', 'after');
    }

    /**
     * Filter & Pricing catalog for the App Overview grid: the copy last saved from the grid, else the
     * store's imported V2 pricing, else the sample V2 CSVs of the pricing service.
     *
     * @return array ['source' => saved|store|sample, 'products' => [header, rows], 'stones' => [header, rows]]
     * @throws Exception When the pricing service cannot be reached.
     */
    private function fp_catalog() {
        $saved = get_option(KIJS_Filter_Pricing::OPTION);
        if (is_array($saved) && !empty($saved['products']['rows']) && !empty($saved['stones']['rows'])) {
            return ['source' => 'saved', 'products' => $saved['products'], 'stones' => $saved['stones']];
        }

        $cached = get_transient(KIJS_Filter_Pricing::CACHE);
        if (is_array($cached) && !empty($cached['products']['rows'])) {
            return $cached;
        }

        $catalog = null;
        $token = $this->get_saved_token();

        if ($token !== '') {
            try {
                $parts = [];
                foreach (['products', 'stones'] as $type) {
                    $response = $this->remote_get('/api/wordpress/pricing-v2/export', [
                        'store' => $this->get_store_key(),
                        'token' => $token,
                        'type'  => $type,
                    ]);
                    $parts[$type] = KIJS_Filter_Pricing::parse_csv($response['body']);
                }
                if (!empty($parts['products']['rows']) && !empty($parts['stones']['rows'])) {
                    $catalog = ['source' => 'store'] + $parts;
                }
            } catch (Exception $exception) {
                $catalog = null; // No V2 pricing imported yet: use the samples.
            }
        }

        if (!$catalog) {
            $parts = [];
            foreach (['products', 'stones'] as $type) {
                $response = $this->remote_get('/api/common-admin/settings/sample-csv-v2', ['type' => $type]);
                $parts[$type] = KIJS_Filter_Pricing::parse_csv($response['body']);
            }
            $catalog = ['source' => 'sample'] + $parts;
        }

        set_transient(KIJS_Filter_Pricing::CACHE, $catalog, HOUR_IN_SECONDS);

        return $catalog;
    }

    /**
     * One jewelry catalog for the grid (necklace, bracelet or beaded): the copy saved from the grid, else
     * the catalog's sample products CSV of the pricing service.
     *
     * @param string $catalog A key of KIJS_Filter_Pricing::JEWELRY_CATALOGS.
     * @return array ['source' => saved|sample, 'header' => [...], 'rows' => [...]]
     * @throws Exception When the pricing service cannot be reached.
     */
    private function fp_jewelry_catalog($catalog = 'necklace') {
        $def = KIJS_Filter_Pricing::JEWELRY_CATALOGS[$catalog];

        $saved = get_option($def['option']);
        if (is_array($saved) && !empty($saved['rows'])) {
            return ['source' => 'saved', 'header' => $saved['header'], 'rows' => $saved['rows']];
        }

        $cached = get_transient($def['cache']);
        if (is_array($cached) && !empty($cached['rows'])) {
            return $cached;
        }

        $response = $this->remote_get('/api/common-admin/settings/sample-csv-v2', ['type' => $def['sample']]);
        $parsed = KIJS_Filter_Pricing::parse_csv($response['body']);
        if (empty($parsed['rows'])) {
            throw new Exception(__('The pricing service sent an empty catalog.', 'keyideas-jewelry-configurator'));
        }
        $result = ['source' => 'sample'] + $parsed;
        set_transient($def['cache'], $result, HOUR_IN_SECONDS);

        return $result;
    }

    /**
     * The pricing service's ring-pricing-v2 route, with the store's pricing API key.
     * Returns null when there is no key yet, so callers keep the WordPress-only flow.
     */
    private function pricing_v2_headers() {
        $key = $this->get_pricing_api_key();
        return $key !== '' ? ['X-Pricing-Api-Key' => $key] : null;
    }

    /**
     * Stores connected before the service sent the pricing API key have none: ask the bootstrap route
     * again, at most once an hour, so they pick it up without pressing Connect Store.
     */
    private function maybe_fetch_pricing_api_key() {
        if ($this->get_pricing_api_key() !== '' || $this->get_saved_token() === '' || get_transient('kijs_pricing_key_retry')) {
            return;
        }
        set_transient('kijs_pricing_key_retry', 1, HOUR_IN_SECONDS);
        try {
            $this->bootstrap_remote_store();
        } catch (Exception $exception) {
            // Keep working without it; the next try is in an hour.
        }
    }

    /**
     * Jewelry pricing the store saved in the pricing service (necklace, bracelet, beaded), as grid
     * catalogs keyed by catalog. Catalogs the service has no rows for are left out. Values become
     * strings, as in the CSV catalogs, so the grid compares them the same way.
     *
     * @return array|null Null without a pricing API key.
     * @throws Exception When the service cannot be reached or refuses the request.
     */
    private function fp_remote_jewelry_catalogs() {
        $headers = $this->pricing_v2_headers();
        if (!$headers) {
            return null;
        }

        $response = $this->remote_get('/api/common-admin/settings/ring-pricing-v2', ['store' => $this->get_store_key()], $headers);
        $data = json_decode($response['body'], true);
        if (!is_array($data)) {
            throw new Exception(__('Invalid response received from pricing API.', 'keyideas-jewelry-configurator'));
        }

        $default_header = ['product_type', 'product_id', 'name', 'price', 'currency', 'status'];
        $out = [];
        foreach (array_keys(KIJS_Filter_Pricing::JEWELRY_CATALOGS) as $catalog) {
            $products = isset($data[$catalog]['products']) && is_array($data[$catalog]['products']) ? $data[$catalog]['products'] : [];
            if (!$products) {
                continue;
            }
            $header = $default_header;
            $rows = [];
            foreach ($products as $product) {
                if (!is_array($product)) {
                    continue;
                }
                $row = [];
                foreach ($product as $column => $value) {
                    if (!in_array($column, $header, true)) {
                        $header[] = $column;
                    }
                    $row[$column] = is_scalar($value) ? (string) $value : '';
                }
                $rows[] = $row;
            }
            if ($rows) {
                $out[$catalog] = ['source' => 'remote', 'header' => $header, 'rows' => $rows];
            }
        }

        return $out;
    }

    /**
     * Save jewelry catalogs to the pricing service (ring-pricing-v2), the way the Pro app does:
     * pricingData.necklace / .bracelet / .beaded = { products }.
     *
     * @param array $clean_jewelry [catalog => ['header' => [...], 'rows' => [...]]]
     * @return bool False without a pricing API key (nothing sent).
     * @throws Exception When the service refuses the save.
     */
    private function fp_save_remote_jewelry($clean_jewelry) {
        $headers = $this->pricing_v2_headers();
        if (!$headers || !$clean_jewelry) {
            return false;
        }

        $pricing_data = [];
        foreach ($clean_jewelry as $catalog => $data) {
            $pricing_data[$catalog] = ['products' => KIJS_Filter_Pricing::to_pricing_rows($data['rows'])];
        }

        $this->remote_post_json('/api/common-admin/settings/ring-pricing-v2', [
            'store'       => $this->get_store_key(),
            'pricingData' => $pricing_data,
        ], $headers);

        return true;
    }

    /**
     * Every jewelry catalog for the grid, keyed by catalog: the pricing service's saved pricing when the
     * store has a pricing API key and pricing there, else the copy saved in WordPress, else the sample.
     * A catalog that cannot be loaded comes back with source "error" and a message, so the others still load.
     */
    private function fp_jewelry_catalogs() {
        $this->maybe_fetch_pricing_api_key();

        $remote = [];
        $remote_ok = false;
        try {
            $remote_result = $this->fp_remote_jewelry_catalogs();
            $remote_ok = is_array($remote_result);
            $remote = (array) $remote_result;
        } catch (Exception $exception) {
            $remote = []; // The service is unreachable or refused: use the WordPress copy as before.
        }

        // Catalogs saved in WordPress before the store had a pricing API key never reached the service.
        // Send those once (only ones the merchant saved, never the default sample), so the storefront
        // gets them without the catalog having to be edited again.
        if ($remote_ok) {
            $missing = [];
            foreach (KIJS_Filter_Pricing::JEWELRY_CATALOGS as $catalog => $def) {
                $saved = get_option($def['option']);
                if (!isset($remote[$catalog]) && is_array($saved) && !empty($saved['rows']) && !empty($saved['header'])) {
                    $missing[$catalog] = ['header' => $saved['header'], 'rows' => $saved['rows']];
                }
            }
            if ($missing) {
                try {
                    $this->fp_save_remote_jewelry($missing);
                } catch (Exception $exception) {
                    // Try again on the next load; the grid still shows the WordPress copy.
                }
            }
        }

        $out = [];
        foreach (array_keys(KIJS_Filter_Pricing::JEWELRY_CATALOGS) as $catalog) {
            if (isset($remote[$catalog])) {
                $out[$catalog] = $remote[$catalog];
                continue;
            }
            try {
                $out[$catalog] = $this->fp_jewelry_catalog($catalog);
            } catch (Exception $exception) {
                $out[$catalog] = ['source' => 'error', 'header' => [], 'rows' => [], 'message' => $exception->getMessage()];
            }
        }
        return $out;
    }

    /**
     * Ring types the configurator offers (engagement rings, wedding bands): a store setting of the
     * pricing service (settings.appearancePage.ringCategories), the same one the Pro app saves.
     * Both are on when the setting cannot be read.
     */
    private function fp_ring_types() {
        $types = ['engagement' => true, 'wedding' => true];

        try {
            $response = $this->remote_get('/api/common-admin/settings', ['store' => $this->get_store_key()]);
            $data = json_decode($response['body'], true);
            $saved = isset($data['settings']['appearancePage']['ringCategories']) ? $data['settings']['appearancePage']['ringCategories'] : null;
            if (is_array($saved)) {
                foreach ($types as $key => $default) {
                    if (array_key_exists($key, $saved)) {
                        $types[$key] = (bool) $saved[$key];
                    }
                }
            }
        } catch (Exception $exception) {
            // Keep the defaults; the grid still loads.
        }

        return $types;
    }

    /**
     * AJAX: the catalog for the Filter & Pricing grid.
     */
    public function ajax_fp_load() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('You are not allowed to do this.', 'keyideas-jewelry-configurator')], 403);
        }
        check_ajax_referer('kijs_fp', 'nonce');

        try {
            $catalog = $this->fp_catalog();
        } catch (Exception $exception) {
            wp_send_json_error(['message' => $exception->getMessage()], 502);
        }

        $saved = get_option(KIJS_Filter_Pricing::OPTION);

        wp_send_json_success([
            'jewelry'   => $this->fp_jewelry_catalogs(), // necklace, bracelet, beaded
            'source'    => $catalog['source'],
            'products'  => $catalog['products'],
            'stones'    => $catalog['stones'],
            'ringTypes' => $this->fp_ring_types(),
            'connected' => $this->get_saved_token() !== '',
            'savedAt'   => is_array($saved) && !empty($saved['saved']) ? (int) $saved['saved'] : 0,
        ]);
    }

    /**
     * AJAX: save the Filter & Pricing grid, as the Pro app does: ring types through the store setting
     * (action appearancePageRingCategories), then the catalog, each only when it changed. The catalog
     * becomes the store's products and stones CSVs, sent through pricing-v2/preview and pricing-v2/save
     * like a CSV import.
     */
    public function ajax_fp_save() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('You are not allowed to do this.', 'keyideas-jewelry-configurator')], 403);
        }
        check_ajax_referer('kijs_fp', 'nonce');

        // phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, decoded and checked below.
        $ring_types = isset($_POST['ringTypes']) ? json_decode(wp_unslash($_POST['ringTypes']), true) : null;
        $has_catalog = isset($_POST['products'], $_POST['stones']);
        // Jewelry: {catalog: rows} for each catalog that changed (necklace, bracelet, beaded).
        $jewelry_posted = isset($_POST['jewelry']) ? json_decode(wp_unslash($_POST['jewelry']), true) : null;
        // phpcs:enable

        $jewelry_rows = [];
        if (is_array($jewelry_posted)) {
            foreach (array_keys(KIJS_Filter_Pricing::JEWELRY_CATALOGS) as $catalog) {
                if (isset($jewelry_posted[$catalog]) && is_array($jewelry_posted[$catalog])) {
                    $jewelry_rows[$catalog] = $jewelry_posted[$catalog];
                }
            }
        }

        if (!is_array($ring_types) && !$has_catalog && !$jewelry_rows) {
            wp_send_json_error(['message' => __('There is nothing to save.', 'keyideas-jewelry-configurator')], 400);
        }

        $store = $this->get_store_key();
        $saved_parts = [];
        $preview = [];

        try {
            // Jewelry: checked first, kept in WordPress (the pricing service does not store it yet).
            $clean_jewelry = [];
            foreach ($jewelry_rows as $catalog => $rows) {
                $jewelry_catalog = $this->fp_jewelry_catalog($catalog);
                $rows = KIJS_Filter_Pricing::sanitize_rows('products', $jewelry_catalog['header'], $rows);
                if (is_wp_error($rows)) {
                    throw new Exception($rows->get_error_message());
                }
                $clean_jewelry[$catalog] = ['header' => $jewelry_catalog['header'], 'rows' => $rows];
            }

            // Necklace goes along with the ring pricing (pricingData.necklace), as before.
            $jewelry = null;
            if (isset($clean_jewelry['necklace'])) {
                $jewelry = $clean_jewelry['necklace'];
            } else {
                $stored = get_option(KIJS_Filter_Pricing::JEWELRY_OPTION);
                $jewelry = is_array($stored) && !empty($stored['rows']) ? $stored : null;
            }

            if (is_array($ring_types)) {
                $engagement = !empty($ring_types['engagement']);
                $wedding = !empty($ring_types['wedding']);
                if (!$engagement && !$wedding) {
                    throw new Exception(__('Keep at least one ring type.', 'keyideas-jewelry-configurator'));
                }

                $this->remote_post_json('/api/common-admin/settings', [
                    'store'      => $store,
                    'action'     => 'appearancePageRingCategories',
                    'engagement' => $engagement,
                    'wedding'    => $wedding,
                ]);
                $saved_parts[] = 'ringTypes';
            }

            if ($has_catalog) {
                $catalog = $this->fp_catalog();
                $csv = [];
                $clean = [];

                foreach (['products', 'stones'] as $type) {
                    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, sanitized row by row below.
                    $rows = json_decode(wp_unslash($_POST[$type]), true);
                    $header = $catalog[$type]['header'];
                    $rows = KIJS_Filter_Pricing::sanitize_rows($type, $header, $rows);
                    if (is_wp_error($rows)) {
                        throw new Exception($rows->get_error_message());
                    }
                    $clean[$type] = ['header' => $header, 'rows' => $rows];
                    $csv[$type] = KIJS_Filter_Pricing::build_csv($header, $rows);
                }

                $token = $this->ensure_remote_token();

                $preview = $this->remote_post_json('/api/wordpress/pricing-v2/preview', [
                    'store'           => $store,
                    'token'           => $token,
                    'productsCsvText' => $csv['products'],
                    'stonesCsvText'   => $csv['stones'],
                    'productsUrl'     => '',
                    'stonesUrl'       => '',
                ]);

                if (empty($preview['complete']) || empty($preview['pricingData'])) {
                    throw new Exception(!empty($preview['message']) ? (string) $preview['message'] : __('The pricing could not be validated.', 'keyideas-jewelry-configurator'));
                }

                $pricing_data = $preview['pricingData'];
                if ($jewelry) {
                    // Same shape as the Pro app (pricingData.necklace.products), for when the service stores it.
                    $pricing_data['necklace'] = ['products' => KIJS_Filter_Pricing::to_pricing_rows($jewelry['rows'])];
                }

                $this->remote_post_json('/api/wordpress/pricing-v2/save', [
                    'store'       => $store,
                    'token'       => $token,
                    'pricingData' => $pricing_data,
                    'productsUrl' => '',
                    'stonesUrl'   => '',
                ]);

                update_option(KIJS_Filter_Pricing::OPTION, $clean + ['saved' => time()], false);
                delete_transient(KIJS_Filter_Pricing::CACHE);
                $saved_parts[] = 'catalog';
            }

            foreach ($clean_jewelry as $catalog => $data) {
                $def = KIJS_Filter_Pricing::JEWELRY_CATALOGS[$catalog];
                update_option($def['option'], $data + ['saved' => time()], false);
                delete_transient($def['cache']);
                $saved_parts[] = 'jewelry:' . $catalog;
            }

            // Jewelry also goes to the pricing service (ring-pricing-v2) when the store has a pricing API
            // key. It is already saved in WordPress, so a refusal there is a warning, not a failed save.
            $jewelry_warning = '';
            if ($clean_jewelry) {
                try {
                    if ($this->fp_save_remote_jewelry($clean_jewelry)) {
                        $saved_parts[] = 'jewelry:remote';
                    }
                } catch (Exception $exception) {
                    /* translators: %s: error message from the pricing service */
                    $jewelry_warning = sprintf(__('Jewelry choices were saved in WordPress, but the pricing service did not accept them: %s', 'keyideas-jewelry-configurator'), $exception->getMessage());
                }
            }
        } catch (Exception $exception) {
            wp_send_json_error([
                'message' => $exception->getMessage(),
                'saved'   => $saved_parts, // ring types may already be saved when the catalog fails
            ], 400);
        }

        $ring_saved = array_intersect($saved_parts, ['ringTypes', 'catalog']);
        update_option(KIJS_Overview::PRICING_STEP_OPTION, 1, false); // Filter & Pricing step of App Overview is done
        wp_send_json_success([
            'message' => $ring_saved
                ? __('Configurator pricing saved successfully (Ring).', 'keyideas-jewelry-configurator')
                : __('Jewelry choices saved.', 'keyideas-jewelry-configurator'),
            'saved'   => $saved_parts,
            'savedAt' => time(),
            'summary' => isset($preview['summary']) ? $preview['summary'] : [],
            'warning' => $jewelry_warning,
        ]);
    }

    /** Checks an Appearance AJAX request: admin only, with the kijs_ap nonce. */
    private function ap_guard() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('You are not allowed to do this.', 'keyideas-jewelry-configurator')], 403);
        }
        check_ajax_referer('kijs_ap', 'nonce');
    }

    /** The store's appearance settings on the pricing service (settings.appearancePage). */
    private function ap_settings() {
        $response = $this->remote_get('/api/common-admin/settings', ['store' => $this->get_store_key()]);
        $data = json_decode($response['body'], true);
        if (!is_array($data) || empty($data['settings']['appearancePage'])) {
            throw new Exception(__('The appearance settings could not be read.', 'keyideas-jewelry-configurator'));
        }
        return $data['settings']['appearancePage'];
    }

    /**
     * AJAX: appearance settings for the Appearance page.
     */
    public function ajax_ap_load() {
        $this->ap_guard();

        try {
            $page = $this->ap_settings();
        } catch (Exception $exception) {
            wp_send_json_error(['message' => $exception->getMessage()], 502);
        }

        $translations = isset($page['storefrontTranslations']) ? $page['storefrontTranslations'] : [];
        $viewer = [];
        foreach (array_keys(KIJS_Appearance::VIEWER) as $key) {
            $viewer[$key] = !isset($page[$key]['enabled']) || !empty($page[$key]['enabled']);
        }
        wp_send_json_success([
            'viewer'           => $viewer,
            'colors'           => isset($page['general']['colors']) ? $page['general']['colors'] : KIJS_Appearance::defaults()['colors'],
            'typography'       => isset($page['typography']['cards']) ? $page['typography']['cards'] : KIJS_Appearance::defaults()['typography'],
            'audio'            => ['enabled' => !isset($page['audio']['enabled']) || !empty($page['audio']['enabled'])],
            'ringSizes'        => [
                'region'        => isset($page['ringSizes']['region']) ? $page['ringSizes']['region'] : 'us-mx-ca',
                'sizesByRegion' => isset($page['ringSizes']['sizesByRegion']) ? $page['ringSizes']['sizesByRegion'] : [],
            ],
            'defaultLanguage'  => isset($translations['defaultLanguage']) ? $translations['defaultLanguage'] : 'en-US',
            'selectedLanguages' => isset($translations['selectedLanguages']) ? array_values($translations['selectedLanguages']) : ['en-US'],
            'uploads'          => isset($translations['uploads']) && is_array($translations['uploads']) ? array_keys($translations['uploads']) : [],
            // Kept in WordPress, not on the pricing service (KIJS_Product_Schema).
            'productSchema'    => KIJS_Product_Schema::settings(),
            // Configurator Layout, shipping details and FAQ; null when the pricing service has no such settings yet.
            'layoutSettings'   => KIJS_Appearance::layout_settings($page),
        ]);
    }

    /**
     * AJAX: save the Appearance sections that changed, one store-setting action each (as the Pro app does).
     */
    public function ajax_ap_save() {
        $this->ap_guard();

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, checked per section by KIJS_Appearance::build_request().
        $changes = isset($_POST['changes']) ? json_decode(wp_unslash($_POST['changes']), true) : null;
        if (!is_array($changes) || !$changes) {
            wp_send_json_error(['message' => __('There is nothing to save.', 'keyideas-jewelry-configurator')], 400);
        }

        // Product schema (SEO) is a WordPress setting: saved here, never sent to the pricing service.
        $saved_local = [];
        if (array_key_exists('productSchema', $changes)) {
            $result = KIJS_Product_Schema::save(is_array($changes['productSchema']) ? $changes['productSchema'] : []);
            if (is_wp_error($result)) {
                wp_send_json_error(['message' => $result->get_error_message(), 'saved' => []], 400);
            }
            unset($changes['productSchema']);
            $saved_local[] = 'productSchema';
            if (!$changes) {
                wp_send_json_success(['saved' => $saved_local]);
            }
        }

        $store = $this->get_store_key();
        $requests = [];
        foreach ($changes as $section => $value) {
            $request = KIJS_Appearance::build_request($section, is_array($value) ? $value : [], $store);
            if (is_wp_error($request)) {
                wp_send_json_error(['message' => $request->get_error_message(), 'saved' => []], 400);
            }
            $requests[$section] = $request;
        }

        $saved = $saved_local;
        try {
            foreach ($requests as $section => $request) {
                $this->remote_post_json('/api/common-admin/settings', $request);
                $saved[] = $section;
            }
        } catch (Exception $exception) {
            wp_send_json_error(['message' => $exception->getMessage(), 'saved' => $saved], 400);
        }

        wp_send_json_success(['saved' => $saved]);
    }

    /** Language codes the storefront supports. */
    private function ap_language_codes() {
        return array_column(KIJS_Appearance::languages(), 'code');
    }

    /**
     * AJAX: languages and default language. Saved right away, as in the Pro app.
     */
    public function ajax_ap_language() {
        $this->ap_guard();

        $codes = $this->ap_language_codes();
        $default = isset($_POST['defaultLanguage']) ? sanitize_text_field(wp_unslash($_POST['defaultLanguage'])) : '';
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON list, filtered against the known codes below.
        $selected = isset($_POST['selectedLanguages']) ? json_decode(wp_unslash($_POST['selectedLanguages']), true) : [];
        $selected = is_array($selected) ? array_values(array_unique(array_intersect(array_map('strval', $selected), $codes))) : [];

        if (!in_array($default, $codes, true)) {
            wp_send_json_error(['message' => __('Unsupported language.', 'keyideas-jewelry-configurator')], 400);
        }
        if (!in_array($default, $selected, true)) {
            array_unshift($selected, $default);
        }

        try {
            $this->remote_post_json('/api/common-admin/settings', [
                'store'             => $this->get_store_key(),
                'action'            => 'appearancePageStorefrontTranslations',
                'defaultLanguage'   => $default,
                'selectedLanguages' => $selected,
            ]);
        } catch (Exception $exception) {
            wp_send_json_error(['message' => $exception->getMessage()], 400);
        }

        wp_send_json_success(['defaultLanguage' => $default, 'selectedLanguages' => $selected]);
    }

    /**
     * AJAX: upload a translation CSV for one language (checked in the browser first, as in the Pro app).
     */
    public function ajax_ap_upload() {
        $this->ap_guard();

        $codes = $this->ap_language_codes();
        $language = isset($_POST['languageCode']) ? sanitize_text_field(wp_unslash($_POST['languageCode'])) : '';
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- CSV text, sent as is to the pricing service, which validates it.
        $csv = isset($_POST['csv']) ? (string) wp_unslash($_POST['csv']) : '';
        $default = isset($_POST['defaultLanguage']) ? sanitize_text_field(wp_unslash($_POST['defaultLanguage'])) : 'en-US';
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON list, filtered below.
        $selected = isset($_POST['selectedLanguages']) ? json_decode(wp_unslash($_POST['selectedLanguages']), true) : [];
        $selected = is_array($selected) ? array_values(array_intersect(array_map('strval', $selected), $codes)) : [];

        if (!in_array($language, $codes, true) || !in_array($default, $codes, true)) {
            wp_send_json_error(['message' => __('Unsupported language.', 'keyideas-jewelry-configurator')], 400);
        }
        if ($csv === '' || strlen($csv) > KIJS_Appearance::MAX_CSV) {
            wp_send_json_error(['message' => __('Upload a CSV up to 2MB.', 'keyideas-jewelry-configurator')], 400);
        }

        try {
            $this->remote_post_json('/api/common-admin/settings', [
                'store'             => $this->get_store_key(),
                'action'            => 'appearancePageStorefrontTranslations',
                'languageCode'      => $language,
                'csv'               => $csv,
                'defaultLanguage'   => $default,
                'selectedLanguages' => $selected,
            ]);
        } catch (Exception $exception) {
            wp_send_json_error(['message' => $exception->getMessage()], 400);
        }

        wp_send_json_success(['languageCode' => $language]);
    }

    /**
     * AJAX: Google font families of the pricing service (as listed by the Pro app), cached for a day.
     */
    public function ajax_ap_fonts() {
        $this->ap_guard();

        $fonts = get_transient(KIJS_Appearance::FONTS_CACHE);
        if (!is_array($fonts)) {
            try {
                $response = $this->remote_get('/api/common-admin/fontsource/fonts');
                $data = json_decode($response['body'], true);
                $fonts = [];
                foreach (isset($data['fonts']) && is_array($data['fonts']) ? $data['fonts'] : [] as $font) {
                    if (!empty($font['family'])) {
                        $fonts[] = sanitize_text_field((string) $font['family']);
                    }
                }
                if ($fonts) {
                    set_transient(KIJS_Appearance::FONTS_CACHE, $fonts, DAY_IN_SECONDS);
                }
            } catch (Exception $exception) {
                $fonts = [];
            }
        }

        wp_send_json_success(['fonts' => array_values(array_unique(array_merge(KIJS_Appearance::system_fonts(), $fonts)))]);
    }

    /**
     * AJAX: colors and fonts of the active WordPress theme, for Sync colors / Sync typography.
     */
    public function ajax_ap_sync() {
        $this->ap_guard();
        wp_send_json_success(KIJS_Appearance::theme_values());
    }

    /**
     * AJAX: turn one storefront viewer button on or off. Saved right away, as in the Pro app's Overview.
     */
    public function ajax_ap_viewer() {
        $this->ap_guard();

        $key = isset($_POST['key']) ? sanitize_key(wp_unslash($_POST['key'])) : '';
        $map = array_change_key_case(KIJS_Appearance::VIEWER, CASE_LOWER);
        $keys = array_combine(array_keys($map), array_keys(KIJS_Appearance::VIEWER));
        if (!isset($keys[$key])) {
            wp_send_json_error(['message' => __('Unknown viewer button.', 'keyideas-jewelry-configurator')], 400);
        }
        $enabled = isset($_POST['enabled']) && sanitize_text_field(wp_unslash($_POST['enabled'])) === '1';

        try {
            $this->remote_post_json('/api/common-admin/settings', [
                'store'   => $this->get_store_key(),
                'action'  => $map[$key],
                'enabled' => $enabled,
            ]);
        } catch (Exception $exception) {
            wp_send_json_error(['message' => $exception->getMessage()], 400);
        }

        wp_send_json_success(['key' => $keys[$key], 'enabled' => $enabled]);
    }

    /**
     * AJAX: mark the Appearance step of the Overview wizard as done ("Done"), kept in WordPress.
     */
    public function ajax_ap_step_done() {
        $this->ap_guard();
        update_option(KIJS_Appearance::STEP_OPTION, 1, false);
        wp_send_json_success(['done' => true]);
    }

    /**
     * AJAX: mark the Store pages step of the Overview wizard as done ("Continue" in the step).
     * Refused until a shortcode the merchant placed is on a published page and WooCommerce is active.
     */
    public function ajax_pages_step_done() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('You cannot change the setup steps.', 'keyideas-jewelry-configurator')], 403);
        }
        check_ajax_referer('kijs_pages_step_done', 'nonce');

        if (!KIJS_Overview::can_finish_pages_step(KIJS_Overview::get_configurator_pages())) {
            wp_send_json_error(['message' => __('Add a configurator shortcode to a published page first.', 'keyideas-jewelry-configurator')], 400);
        }

        update_option(KIJS_Overview::PAGES_STEP_OPTION, 1, false);
        wp_send_json_success(['done' => true]);
    }

    public function render_overview_page() {
        // Pricing files form of the Filter & Pricing step (moved from Settings).
        $kijs_notice         = $this->consume_admin_notice();
        $kijs_products_url   = get_option('kijs_products_pricing_url', '');
        $kijs_stones_url     = get_option('kijs_stones_pricing_url', '');
        $kijs_sample_csv_url = $this->get_api_base_url() . '/api/common-admin/settings/sample-csv-v2?type=';
        include KIJS_PATH . 'includes/views/overview.php';
    }

    public function render_plan_page() {
        include KIJS_PATH . 'includes/views/plan.php';
    }

    public function render_appearance_page() {
        include KIJS_PATH . 'includes/views/appearance.php';
    }

    public function render_premium_page() {
        include KIJS_PATH . 'includes/views/premium-features.php';
    }

    public function render_addons_page() {
        include KIJS_PATH . 'includes/views/add-ons.php';
    }

    public function render_contact_page() {
        include KIJS_PATH . 'includes/views/contact-us.php';
    }

    /**
     * Placeholder for dashboard pages whose content is not built yet: page title and a short note.
     */
    public function render_placeholder_page() {
        $slug = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $label = __('Keyideas Jewelry Configurator', 'keyideas-jewelry-configurator');

        foreach (self::pages() as $item) {
            if ($item['slug'] === $slug) {
                $label = $item['label'];
                break;
            }
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html($label); ?></h1>
            <p><?php esc_html_e('This page is coming soon.', 'keyideas-jewelry-configurator'); ?></p>
        </div>
        <?php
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

    public static function catalog_pages() {
        return [
            'engagement' => [
                'title' => __('Engagement Ring', 'keyideas-jewelry-configurator'),
                'slug' => 'engagement-ring',
                'shortcode' => 'kijs_engagement',
                'path' => 'engagement',
            ],
            'wedding' => [
                'title' => __('Wedding Ring', 'keyideas-jewelry-configurator'),
                'slug' => 'wedding-ring',
                'shortcode' => 'kijs_wedding',
                'path' => 'wedding',
            ],
            'necklace' => [
                'title' => __('Necklace', 'keyideas-jewelry-configurator'),
                'slug' => 'necklace-customizer',
                'shortcode' => 'kijs_necklace',
                'path' => 'necklace',
            ],
            'bracelet' => [
                'title' => __('Bracelet', 'keyideas-jewelry-configurator'),
                'slug' => 'bracelet-customizer',
                'shortcode' => 'kijs_bracelet',
                'path' => 'bracelet',
            ],
            'bead-bracelet' => [
                'title' => __('Bead Bracelet', 'keyideas-jewelry-configurator'),
                'slug' => 'bead-bracelet',
                'shortcode' => 'kijs_bead_bracelet',
                'path' => 'beaded-bracelet',
            ],
        ];
    }

    /**
     * Configurator tabs shown in the storefront: one per catalog shortcode the merchant placed on a published page
     * (the Shortcode step's rule). Pages the plugin created on its own do not add a tab.
     *
     * @param string $current_id Catalog id of the page being rendered; always kept so that page shows its configurator.
     */
    public static function enabled_catalog_tabs($current_id = '') {
        static $published = null;
        if ($published === null) {
            $published = [];
            foreach (KIJS_Overview::get_shortcodes(KIJS_Overview::get_configurator_pages()) as $code) {
                if ($code['published']) {
                    $published[$code['tag']] = true;
                }
            }
        }

        $tabs = [];
        foreach (self::catalog_pages() as $id => $config) {
            if (isset($published[$config['shortcode']]) || $id === $current_id) {
                $tabs[] = $id;
            }
        }

        return $tabs;
    }

    /**
     * Settings rows, one per configurator page. A row is "Created" only when the merchant placed its shortcode on a
     * page (created it with "Create page", added it to a page, or saved a plugin page): KIJS_Overview::get_placed_pages(),
     * the same rule as the Shortcode step. Pages the plugin made on its own and nobody saved do not count.
     */
    public static function catalog_page_rows() {
        $placed = KIJS_Overview::get_placed_pages(KIJS_Overview::get_configurator_pages());
        $saved  = get_option('kijs_catalog_page_ids', []);

        $rows = [];
        foreach (self::catalog_pages() as $id => $config) {
            $saved_id = is_array($saved) && !empty($saved[$id]) ? (int) $saved[$id] : 0;
            $page = null;
            $rank = -1;
            foreach ($placed as $candidate) {
                if (!in_array($config['shortcode'], $candidate['shortcodes'], true)) {
                    continue;
                }
                // Prefer a published page, and among those the one saved for this configurator: after a rename
                // in Settings the old page keeps its shortcode until the merchant deletes it.
                $candidate_rank = ($candidate['status'] === 'publish' ? 2 : 0) + ((int) $candidate['id'] === $saved_id ? 1 : 0);
                if ($candidate_rank > $rank) {
                    $page = $candidate;
                    $rank = $candidate_rank;
                }
            }
            $rows[] = [
                'id'     => $id,
                'title'  => $config['title'],
                'slug'   => $page ? (string) get_post_field('post_name', $page['id']) : $config['slug'],
                'exists' => (bool) $page,
                'url'    => $page ? (string) $page['url'] : '',
                'page'   => $page ? $page['title'] : '',
                'status' => $page ? $page['status'] : '',
            ];
        }

        return $rows;
    }

    /**
     * Checks a page name for a configurator page, as the Pro app does. A page that already has this name is used
     * (the shortcode is added to it); a name another configurator uses is refused.
     *
     * @return array status ('ok', 'exists' or 'error'), message, and page (the existing WP_Post or null).
     */
    public static function check_catalog_page_slug($id, $slug) {
        $error = function ($message) {
            return ['status' => 'error', 'message' => $message, 'page' => null];
        };
        if ($slug === '') {
            return $error(__('Enter a page name.', 'keyideas-jewelry-configurator'));
        }

        $taken = __('Another configurator page uses this address. Choose a different one.', 'keyideas-jewelry-configurator');
        $pages = self::catalog_pages();
        foreach ($pages as $other_id => $config) {
            if ($other_id !== $id && $config['slug'] === $slug) {
                return $error($taken);
            }
        }
        foreach (self::catalog_page_rows() as $row) {
            if ($row['id'] !== $id && $row['exists'] && $row['slug'] === $slug) {
                return $error($taken);
            }
        }
        $ring_page = get_post((int) get_option('kijs_page_id'));
        if ($ring_page instanceof WP_Post && $ring_page->post_type === 'page' && $ring_page->post_status !== 'trash'
            && $ring_page->post_name === $slug) {
            return $error($taken);
        }

        $page = get_page_by_path($slug, OBJECT, 'page');
        if (!($page instanceof WP_Post) || $page->post_status === 'trash') {
            return ['status' => 'ok', 'message' => __('This address is available.', 'keyideas-jewelry-configurator'), 'page' => null];
        }
        foreach ($pages as $other_id => $config) {
            if ($other_id !== $id && has_shortcode($page->post_content, $config['shortcode'])) {
                return $error($taken);
            }
        }

        return [
            'status'  => 'exists',
            'message' => has_shortcode($page->post_content, $pages[$id]['shortcode'])
                ? __('This page already exists in your store with this configurator. It will be used.', 'keyideas-jewelry-configurator')
                : __('This page already exists in your store. The configurator will be added to it.', 'keyideas-jewelry-configurator'),
            'page'    => $page,
        ];
    }

    /** Settings: checks a page name while the merchant types it. */
    public function ajax_check_page_slug() {
        check_ajax_referer('kijs_check_page_slug', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('You cannot create configurator pages.', 'keyideas-jewelry-configurator')], 403);
        }

        $id = isset($_POST['catalog_id']) ? sanitize_key(wp_unslash($_POST['catalog_id'])) : '';
        if (!isset(self::catalog_pages()[$id])) {
            wp_send_json_error(['message' => __('Unsupported configurator page.', 'keyideas-jewelry-configurator')], 400);
        }

        $slug = isset($_POST['slug']) ? sanitize_title(wp_unslash($_POST['slug'])) : '';
        $check = self::check_catalog_page_slug($id, $slug);
        wp_send_json_success(['status' => $check['status'], 'message' => $check['message'], 'slug' => $slug]);
    }

    /**
     * Creates the configurator page at the typed name, or adds the configurator to the page that already has it.
     * A renamed page is a new page: the previous one is left in place for the merchant to delete.
     */
    private function create_catalog_page_at($id, $config, $slug, $saved, $renamed) {
        $check = self::check_catalog_page_slug($id, $slug);
        if ($check['status'] === 'error') {
            $this->set_admin_notice('error', $check['message']);
            $this->redirect_to_settings();
        }

        $page = $check['page'];
        if ($page instanceof WP_Post) {
            $update = ['ID' => $page->ID];
            if (!has_shortcode($page->post_content, $config['shortcode'])) {
                $content = trim((string) $page->post_content);
                $update['post_content'] = wp_slash(($content !== '' ? $content . "\n\n" : '') . '[' . $config['shortcode'] . ']');
            }
            if ($page->post_status !== 'publish') {
                $update['post_status'] = 'publish';
            }
            if (count($update) > 1 && is_wp_error(wp_update_post($update, true))) {
                $this->set_admin_notice('error', __('Could not update that page. Please try again.', 'keyideas-jewelry-configurator'));
                $this->redirect_to_settings();
            }
            $page_id = (int) $page->ID;
        } else {
            $page_id = wp_insert_post([
                'post_title' => $config['title'],
                'post_name' => $slug,
                'post_content' => '[' . $config['shortcode'] . ']',
                'post_status' => 'publish',
                'post_type' => 'page',
                'comment_status' => 'closed',
                'ping_status' => 'closed',
            ], true);
            if (is_wp_error($page_id) || (int) $page_id <= 0) {
                $this->set_admin_notice('error', __('Could not create the configurator page. Please try again.', 'keyideas-jewelry-configurator'));
                $this->redirect_to_settings();
            }
            $page_id = (int) $page_id;
            update_post_meta($page_id, '_kijs_managed_page', 1);
        }

        $saved[$id] = $page_id;
        update_option('kijs_catalog_page_ids', $saved, false);
        update_post_meta($page_id, '_kijs_merchant_page', 1); // the merchant's button: counts for the Shortcode step

        $message = $renamed
            ? sprintf(
                /* translators: %s: page title */
                __('%s page saved at the new address. The previous page was not deleted: delete it from Pages after checking the new page works.', 'keyideas-jewelry-configurator'),
                $config['title']
            )
            : sprintf(
                /* translators: %s: page title */
                __('%s page created.', 'keyideas-jewelry-configurator'),
                $config['title']
            );
        $this->set_admin_notice('success', $message);
        $this->redirect_to_settings();
    }

    public function handle_create_catalog_page() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You cannot create configurator pages.', 'keyideas-jewelry-configurator'));
        }

        check_admin_referer('kijs_create_catalog_page');

        $id = isset($_POST['catalog_id']) ? sanitize_key(wp_unslash($_POST['catalog_id'])) : '';
        $pages = self::catalog_pages();
        if (!isset($pages[$id])) {
            $this->set_admin_notice('error', __('Unsupported configurator page.', 'keyideas-jewelry-configurator'));
            $this->redirect_to_settings();
        }

        $config = $pages[$id];
        $saved = get_option('kijs_catalog_page_ids', []);
        if (!is_array($saved)) {
            $saved = [];
        }

        // The page name typed in Settings (the site address before it is fixed). Older forms send none.
        $slug = isset($_POST['page_slug']) ? sanitize_title(wp_unslash($_POST['page_slug'])) : '';
        $existing = null;
        foreach (self::catalog_page_rows() as $row) {
            if ($row['id'] === $id && $row['exists']) {
                $existing = $row;
            }
        }
        if ($existing && ($slug === '' || $slug === $existing['slug'])) {
            $this->set_admin_notice('success', __('That configurator page already exists.', 'keyideas-jewelry-configurator'));
            $this->redirect_to_settings();
        }
        if ($slug !== '') {
            $this->create_catalog_page_at($id, $config, $slug, $saved, (bool) $existing);
        }

        // A page the plugin made earlier (saved id, or the default slug) that already holds this shortcode:
        // the merchant's click makes it theirs instead of creating a duplicate.
        $candidates = [];
        if (!empty($saved[$id])) {
            $candidates[] = get_post((int) $saved[$id]);
        }
        $candidates[] = get_page_by_path($config['slug'], OBJECT, 'page');
        foreach ($candidates as $candidate) {
            if ($candidate instanceof WP_Post && $candidate->post_type === 'page' && $candidate->post_status !== 'trash'
                && has_shortcode($candidate->post_content, $config['shortcode'])) {
                if ($candidate->post_status !== 'publish') {
                    wp_update_post(['ID' => $candidate->ID, 'post_status' => 'publish']);
                }
                $saved[$id] = (int) $candidate->ID;
                update_option('kijs_catalog_page_ids', $saved, false);
                update_post_meta((int) $candidate->ID, '_kijs_merchant_page', 1);
                $this->set_admin_notice('success', sprintf(
                    /* translators: %s: page title */
                    __('%s page created.', 'keyideas-jewelry-configurator'),
                    $config['title']
                ));
                $this->redirect_to_settings();
            }
        }

        // WordPress gives the page a unique slug if the default one is taken by another page.
        $page_id = wp_insert_post([
            'post_title' => $config['title'],
            'post_name' => $config['slug'],
            'post_content' => '[' . $config['shortcode'] . ']',
            'post_status' => 'publish',
            'post_type' => 'page',
            'comment_status' => 'closed',
            'ping_status' => 'closed',
        ], true);

        if (is_wp_error($page_id) || (int) $page_id <= 0) {
            $this->set_admin_notice('error', __('Could not create the configurator page. Please try again.', 'keyideas-jewelry-configurator'));
            $this->redirect_to_settings();
        }

        $saved[$id] = (int) $page_id;
        update_option('kijs_catalog_page_ids', $saved, false);
        update_post_meta((int) $page_id, '_kijs_managed_page', 1);
        update_post_meta((int) $page_id, '_kijs_merchant_page', 1); // created by the merchant's button: counts for the Shortcode step
        $this->set_admin_notice('success', sprintf(
            /* translators: %s: page title */
            __('%s page created.', 'keyideas-jewelry-configurator'),
            $config['title']
        ));
        $this->redirect_to_settings();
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
        $base = defined('KIJS_API_BASE_URL') && is_string(KIJS_API_BASE_URL) && trim(KIJS_API_BASE_URL) !== ''
            ? KIJS_API_BASE_URL
            : self::DEFAULT_API_BASE_URL;

        return untrailingslashit(trim($base));
    }

    /**
     * After the central app address changes (KIJS_API_BASE_URL), the store token and pricing API key of
     * the old address are not valid on the new one, and cached catalogs came from the old one. On the
     * next admin load they are cleared and the store connects again once (Connect Store does the same).
     * Choices saved in WordPress (ring catalog, jewelry catalogs) are kept.
     */
    public function maybe_switch_api_base() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $base = $this->get_api_base_url();
        $last = (string) get_option('kijs_api_base_url', '');
        if ($last === $base) {
            return;
        }

        update_option('kijs_api_base_url', $base, false);
        if ($last === '' && $base === untrailingslashit(self::DEFAULT_API_BASE_URL)) {
            return; // First run on the original address: nothing to switch.
        }

        delete_option('kijs_store_token');
        delete_option('kijs_pricing_api_key');
        delete_transient('kijs_pricing_key_retry');
        delete_transient(KIJS_Filter_Pricing::CACHE);
        foreach (KIJS_Filter_Pricing::JEWELRY_CATALOGS as $def) {
            delete_transient($def['cache']);
        }

        try {
            $this->bootstrap_remote_store();
        } catch (Exception $exception) {
            // Not connected yet: Connect Store (Settings) or the next pricing save connects it.
        }
    }

    private function get_api_url($path) {
        return $this->get_api_base_url() . '/' . ltrim($path, '/');
    }

    private function get_saved_token() {
        return trim((string) get_option('kijs_store_token', ''));
    }

    /**
     * Key for the X-Pricing-Api-Key header of the pricing service's ring-pricing-v2 route (jewelry pricing).
     * It comes with the store token from /api/wordpress/pricing/bootstrap (Connect Store); a site can also
     * set it in wp-config.php (KIJS_PRICING_API_KEY). Empty until the service sends one.
     */
    private function get_pricing_api_key() {
        if (defined('KIJS_PRICING_API_KEY') && is_string(KIJS_PRICING_API_KEY) && trim(KIJS_PRICING_API_KEY) !== '') {
            return trim(KIJS_PRICING_API_KEY);
        }
        return trim((string) get_option('kijs_pricing_api_key', ''));
    }

    private function save_bootstrap_data($payload) {
        if (!empty($payload['token'])) {
            update_option('kijs_store_token', sanitize_text_field((string) $payload['token']));
        }

        // Only set when the service sends it: an older service without the key keeps the saved one.
        if (!empty($payload['pricingApiKey']) && is_string($payload['pricingApiKey'])) {
            update_option('kijs_pricing_api_key', sanitize_text_field($payload['pricingApiKey']), false);
        }

        if (array_key_exists('pricingUrl', $payload)) {
            update_option('kijs_ring_pricing_url', esc_url_raw((string) $payload['pricingUrl']));
        }
    }

    private function remote_post_json($path, $body, $headers = []) {
        $response = wp_remote_post(
            $this->get_api_url($path),
            [
                'timeout' => 45,
                'headers' => array_merge([
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ], $headers),
                'body'    => wp_json_encode($body),
            ]
        );

        return $this->decode_remote_response($response);
    }

    private function remote_get($path, $query = [], $headers = []) {
        $url = add_query_arg($query, $this->get_api_url($path));
        $response = wp_remote_get(
            $url,
            [
                'timeout' => 45,
                'headers' => array_merge([
                    'Accept' => 'application/json,text/csv',
                ], $headers),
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
        // The pricing files form on App Overview → Filter & Pricing returns there (nonce checked by the handler).
        $return = isset($_POST['kijs_return']) ? sanitize_key(wp_unslash($_POST['kijs_return'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if ($return === 'overview') {
            wp_safe_redirect(admin_url('admin.php?page=kijs-overview&kijs_step=pricing'));
            exit;
        }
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

                // The Filter & Pricing grid reloads the imported pricing.
                delete_option(KIJS_Filter_Pricing::OPTION);
                delete_transient(KIJS_Filter_Pricing::CACHE);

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
        $store_key = $this->get_store_key();
        $saved_token = $this->get_saved_token();
        $saved_products_url = get_option('kijs_products_pricing_url', '');
        $saved_stones_url = get_option('kijs_stones_pricing_url', '');
        $api_base_url = $this->get_api_base_url();
        $notice = $this->consume_admin_notice();
        $kijs_catalog_rows = self::catalog_page_rows();

        // Laid out like the Settings page of the Pro app: the five configurator pages, then the pricing service.
        include KIJS_PATH . 'includes/views/settings.php';
    }
}
