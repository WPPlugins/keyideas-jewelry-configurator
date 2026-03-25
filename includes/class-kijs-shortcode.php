<?php
if (!defined('ABSPATH')) exit;

class KIJS_Shortcode {

    public function __construct() {
        add_shortcode('kijs_configurator', [$this, 'render']);
    }

    public function render() {

        $token = wp_create_nonce('kijs_access');

        $iframe_url = add_query_arg([
            'kijs_token' => $token,
            'site'       => home_url(),
        ], 'https://jewelry-configurator-app-44j3g.kinsta.app/');

        return '<iframe
            src="' . esc_url($iframe_url) . '"
            style="width:100%;height:100vh;border:0;"
            loading="lazy"
            referrerpolicy="strict-origin">
        </iframe>';
    }
}
