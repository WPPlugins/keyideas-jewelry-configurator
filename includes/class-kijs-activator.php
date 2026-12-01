<?php
if (!defined('ABSPATH')) exit;

class KIJS_Activator {

    /**
     * Activation creates no pages. The merchant creates each configurator page from Settings ("Create page") or
     * adds a shortcode to a page of their own (App Overview → Shortcode).
     *
     * Pages an earlier version created on its own (the old ring-customizer page and the five catalog pages) are left
     * as they are, and so are their options and shortcodes.
     */
    public static function activate() {
    }
}
