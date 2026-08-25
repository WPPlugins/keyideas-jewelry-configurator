<?php
if (!defined('ABSPATH')) exit;

class KIJS_Shortcode {

    const THEME_CHROME_VISIBLE_SITES = [
        'jdemo364.wpenginepowered.com',
    ];

    public function __construct() {
        add_shortcode('kijs_configurator', [$this, 'render']);
        add_action('template_redirect', [$this, 'maybe_render_standalone_page']);
        add_filter('show_admin_bar', [$this, 'maybe_hide_admin_bar']);
    }

    private function is_plugin_page() {
        if (is_admin() || !is_page()) {
            return false;
        }

        $page_id = (int) get_option('kijs_page_id');
        if ($page_id > 0 && is_page($page_id)) {
            return true;
        }

        $post = get_post(get_queried_object_id());
        if (!$post || $post->post_type !== 'page') {
            return false;
        }

        $saved_slug = sanitize_title((string) get_option('kijs_page_slug', ''));
        if ($saved_slug !== '' && $post->post_name === $saved_slug) {
            return true;
        }

        return has_shortcode((string) $post->post_content, 'kijs_configurator');
    }

    private function get_site_host() {
        $host = wp_parse_url(home_url(), PHP_URL_HOST);
        $host = is_string($host) ? strtolower(trim($host)) : '';

        return preg_replace('/^www\./', '', $host);
    }

    private function should_render_with_theme_chrome() {
        $host = $this->get_site_host();

        return $host !== '' && in_array($host, self::THEME_CHROME_VISIBLE_SITES, true);
    }

    private function get_iframe_url() {

        $token = wp_create_nonce('kijs_access');

        $query_args = [
            'kijs_token' => $token,
            'site'       => home_url(),
        ];

        if (isset($_GET['config']) && $_GET['config'] !== '') {
            $query_args['config'] = sanitize_text_field(wp_unslash($_GET['config']));
        }

        return add_query_arg($query_args, 'https://keyideas-ring-configurator-rb.projects.apps.keyideasglobal.com/');
    }

    private function get_iframe_markup() {
        $iframe_url = $this->get_iframe_url();

        return '<div class="kijs-configurator-shell">
            <iframe
                class="kijs-configurator-frame"
                src="' . esc_url($iframe_url) . '"
                title="Jewelry Configurator"
                loading="lazy"
                referrerpolicy="strict-origin"
                sandbox="allow-forms allow-modals allow-popups allow-presentation allow-same-origin allow-scripts allow-top-navigation-by-user-activation"
                allow="fullscreen; clipboard-read; clipboard-write">
            </iframe>
        </div>';
    }

    public function render() {
        return '<style>
            .kijs-configurator-shell{
                position:relative;
                width:100%;
                min-height:100dvh;
                overflow:hidden;
                isolation:isolate;
                z-index:1;
            }
            .kijs-configurator-frame{
                display:block;
                width:100%;
                min-height:100dvh;
                border:0;
                background:#fff;
            }
            @supports not (height: 100dvh){
                .kijs-configurator-shell,
                .kijs-configurator-frame{
                    min-height:100vh;
                }
            }
        </style>' . $this->get_iframe_markup();
    }

    public function maybe_render_standalone_page() {
        if (!$this->is_plugin_page() || $this->should_render_with_theme_chrome()) {
            return;
        }

        $page_id = (int) get_option('kijs_page_id');

        status_header(200);
        nocache_headers();
        ?>
        <!DOCTYPE html>
        <html <?php language_attributes(); ?>>
        <head>
            <meta charset="<?php bloginfo('charset'); ?>">
            <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
            <title><?php echo esc_html(get_the_title($page_id)); ?></title>
            <style>
                html, body{
                    margin:0;
                    padding:0;
                    width:100%;
                    min-height:100%;
                    background:#fff;
                }
                body{
                    overflow:hidden;
                }
                .kijs-standalone-page{
                    width:100%;
                    height:100dvh;
                    height:100vh;
                }
                .kijs-standalone-page .kijs-configurator-shell,
                .kijs-standalone-page .kijs-configurator-frame{
                    width:100%;
                    height:100%;
                    min-height:100%;
                }
            </style>
        </head>
        <body>
            <main class="kijs-standalone-page">
                <?php echo $this->get_iframe_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </main>
        </body>
        </html>
        <?php
        exit;
    }

    public function maybe_hide_admin_bar($show) {
        if ($this->is_plugin_page() && !$this->should_render_with_theme_chrome()) {
            return false;
        }

        return $show;
    }
}
