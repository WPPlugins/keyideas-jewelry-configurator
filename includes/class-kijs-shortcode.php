<?php
if (!defined('ABSPATH')) exit;

class KIJS_Shortcode {

    public function __construct() {
        add_shortcode('kijs_configurator', [$this, 'render']);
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
}
