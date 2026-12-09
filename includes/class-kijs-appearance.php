<?php
/**
 * Appearance: storefront look and language of the configurator, as on the Appearance page of the Pro app.
 *
 * The settings live with the store on the pricing service (settings.appearancePage) and the storefront
 * configurator reads them from there (its /api/ring-appearance). Each section saves with the same
 * store-setting action the Pro app uses (POST /api/common-admin/settings, no pricing key):
 * - appearancePageStorefrontTranslations: languages, default language, uploaded translation CSV;
 * - appearancePageRingSizes:   ring size region and the sizes of every region;
 * - appearancePageGeneral:     primary, accent and hover colors;
 * - appearancePageTypography:  heading, body, button and link text;
 * - appearancePageAudio:       sound when shoppers change an option.
 *
 * The values below (languages, regions, presets, weights, defaults) are the Pro app's.
 */
if (!defined('ABSPATH')) exit;

class KIJS_Appearance {

    /** Font list of the pricing service, cached for a day. */
    const FONTS_CACHE = 'kijs_ap_fonts';

    /** Largest translation CSV accepted, as in the Pro app (2MB). */
    const MAX_CSV = 2097152;

    /** Store-setting actions a save may send, and the payload key each one carries. */
    const ACTIONS = [
        'general'    => 'appearancePageGeneral',
        'typography' => 'appearancePageTypography',
        'audio'      => 'appearancePageAudio',
        'ringSizes'  => 'appearancePageRingSizes',
    ];

    /** Viewer buttons of the storefront and the store-setting action of each (Overview → Appearance → Theme). */
    const VIEWER = [
        'view360'    => 'appearancePageView360',
        'cameraView' => 'appearancePageCameraView',
        'reset'      => 'appearancePageReset',
        'audio'      => 'appearancePageAudio',
        'randomise'  => 'appearancePageRandomise',
        'addToCart'  => 'appearancePageAddToCart',
        'gridView'   => 'appearancePageGridView',
    ];

    /** WordPress option set when the Appearance step of the Overview is marked Done. */
    const STEP_OPTION = 'kijs_overview_appearance_done';

    /** Labels of the viewer buttons, in the Pro app's order. */
    public static function viewer_buttons() {
        return [
            'view360'    => __('360° view', 'keyideas-jewelry-configurator'),
            'cameraView' => __('Camera view', 'keyideas-jewelry-configurator'),
            'reset'      => __('Reset', 'keyideas-jewelry-configurator'),
            'audio'      => __('Audio', 'keyideas-jewelry-configurator'),
            'randomise'  => __('Randomise', 'keyideas-jewelry-configurator'),
            'addToCart'  => __('Add to cart', 'keyideas-jewelry-configurator'),
            // Grid view button of the preview (the preview still opens in the normal view).
            'gridView'   => __('Grid view', 'keyideas-jewelry-configurator'),
        ];
    }

    public static function languages() {
        return [
            ['code' => 'en-US', 'label' => __('English (US)', 'keyideas-jewelry-configurator'), 'name' => 'English (US)', 'flag' => 'us'],
            ['code' => 'en-GB', 'label' => __('English (UK)', 'keyideas-jewelry-configurator'), 'name' => 'English (UK)', 'flag' => 'gb'],
            ['code' => 'fr', 'label' => __('French', 'keyideas-jewelry-configurator'), 'name' => 'French', 'flag' => 'fr'],
            ['code' => 'de', 'label' => __('German', 'keyideas-jewelry-configurator'), 'name' => 'German', 'flag' => 'de'],
            ['code' => 'he', 'label' => __('Hebrew (RTL)', 'keyideas-jewelry-configurator'), 'name' => 'Hebrew', 'flag' => 'il'],
            ['code' => 'it', 'label' => __('Italian', 'keyideas-jewelry-configurator'), 'name' => 'Italian', 'flag' => 'it'],
            ['code' => 'es', 'label' => __('Spanish', 'keyideas-jewelry-configurator'), 'name' => 'Spanish', 'flag' => 'es'],
        ];
    }

    public static function regions() {
        return [
            'us-mx-ca'             => 'United States-Mexico-Canada',
            'uk-za-nz-au'          => 'United Kingdom-South Africa-New Zealand-Australia',
            'fr'                   => 'France',
            'ua-ru-de-asia'        => 'Ukraine-Russia-Germany-Asia',
            'tr-sa-sg-jp-il-in-cn' => 'Turkey-Saudi Arabia-Singapore-Japan-Israel-India-China',
            'ch-es-nl-it'          => 'Switzerland-Spain-Netherlands-Italy',
        ];
    }

    /** Theme presets: name, description, primary, accent (secondary), hover (secondary border). */
    public static function presets() {
        return [
            ['Jewelith Classic', 'Charcoal · soft gold', '#262626', '#E2E2DE', '#898985'],
            ['Paper', 'Navy · white · silver', '#111827', '#E5E7EB', '#9CA3AF'],
            ['Ivory', 'Ivory · warm brown', '#745D3F', '#E9E0D1', '#BEA77C'],
            ['Warm Stone', 'Sand · bronze', '#795433', '#E8DCCB', '#B59672'],
            ['Blush', 'Rose · soft pink', '#A65365', '#F1D9DD', '#C78390'],
            ['Sage', 'Botanical · calm green', '#49634F', '#DCE6D8', '#819A80'],
            ['Navy', 'Classic · blue slate', '#223F6A', '#D5E0EF', '#7189AA'],
            ['Charcoal', 'Graphite · cool grey', '#34383B', '#D8DBDC', '#828A8F'],
            ['Midnight', 'Deep ink · champagne', '#111827', '#D8DBE4', '#C3A86A'],
            ['Soft Plum', 'Violet · lilac', '#6F2DBD', '#E4D9F0', '#A989C4'],
        ];
    }

    public static function weights() {
        return ['400' => __('Regular', 'keyideas-jewelry-configurator'), '500' => __('Medium', 'keyideas-jewelry-configurator'), '600' => __('Semibold', 'keyideas-jewelry-configurator'), '700' => __('Bold', 'keyideas-jewelry-configurator')];
    }

    public static function underline_styles() {
        return ['Underline on hover', 'Always underline', 'No underline'];
    }

    /** System fonts listed before the Google Fonts, as in the Pro app. */
    public static function system_fonts() {
        return ['Arial', 'Helvetica', 'Verdana', 'Tahoma', 'Trebuchet MS', 'monospace'];
    }

    /** Default colors (Jewelith Classic) and typography, used by Reset. */
    public static function defaults() {
        $card = function ($weight, $line_height, $extra) {
            return array_merge([
                'fontFamily'      => 'Arial',
                'fontSizeDesktop' => '12',
                'fontSizeMobile'  => '12',
                'weight'          => $weight,
                'lineHeight'      => $line_height,
                'letterSpacing'   => '0',
            ], $extra);
        };

        return [
            'colors'     => ['primaryColor' => '#262626', 'secondaryColor' => '#E2E2DE', 'hoverSecondaryColor' => '#898985'],
            'typography' => [
                'heading' => $card('700', '1.45', ['textColor' => '#262626']),
                'body'    => $card('400', '1.5', ['textColor' => '#262626']),
                'button'  => $card('500', '1.3', ['primaryTextColor' => '#262626', 'secondaryTextColor' => '#FFFFFF', 'backgroundColor' => '#F8F8F8']),
                'links'   => $card('400', '1.5', ['textColor' => '#262626', 'hoverTextColor' => '#262626', 'underlineStyle' => 'Underline on hover']),
            ],
        ];
    }

    /**
     * Fields of each typography card and the kind of value they take.
     */
    public static function typography_fields() {
        $common = ['fontFamily' => 'font', 'fontSizeDesktop' => 'number', 'fontSizeMobile' => 'number', 'weight' => 'weight', 'lineHeight' => 'number', 'letterSpacing' => 'number'];

        return [
            'heading' => $common + ['textColor' => 'color'],
            'body'    => $common + ['textColor' => 'color'],
            'button'  => $common + ['primaryTextColor' => 'color', 'secondaryTextColor' => 'color', 'backgroundColor' => 'color'],
            'links'   => $common + ['underlineStyle' => 'underline', 'textColor' => 'color', 'hoverTextColor' => 'color'],
        ];
    }

    /** Name of a typography card, as the Appearance page shows it. */
    public static function typography_card_label($card) {
        $labels = [
            'heading' => __('Heading Text', 'keyideas-jewelry-configurator'),
            'body'    => __('Body Text', 'keyideas-jewelry-configurator'),
            'button'  => __('Button Text', 'keyideas-jewelry-configurator'),
            'links'   => __('Links', 'keyideas-jewelry-configurator'),
        ];
        return isset($labels[$card]) ? $labels[$card] : $card;
    }

    /** Name of a typography field, as the Appearance page shows it. */
    public static function typography_field_label($field) {
        $labels = [
            'fontFamily'         => __('Font Family', 'keyideas-jewelry-configurator'),
            'fontSizeDesktop'    => __('Font Size (Desktop)', 'keyideas-jewelry-configurator'),
            'fontSizeMobile'     => __('Font Size (Mobile)', 'keyideas-jewelry-configurator'),
            'weight'             => __('Weight', 'keyideas-jewelry-configurator'),
            'lineHeight'         => __('Line Height', 'keyideas-jewelry-configurator'),
            'letterSpacing'      => __('Letter Spacing', 'keyideas-jewelry-configurator'),
            'textColor'          => __('Text Color', 'keyideas-jewelry-configurator'),
            'primaryTextColor'   => __('Primary Button Text Color', 'keyideas-jewelry-configurator'),
            'secondaryTextColor' => __('Secondary Button Text Color', 'keyideas-jewelry-configurator'),
            'backgroundColor'    => __('Button Background Color', 'keyideas-jewelry-configurator'),
            'underlineStyle'     => __('Underline Style', 'keyideas-jewelry-configurator'),
            'hoverTextColor'     => __('Text Color on Hover', 'keyideas-jewelry-configurator'),
        ];
        return isset($labels[$field]) ? $labels[$field] : $field;
    }

    public static function is_color($value) {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value);
    }

    /**
     * Checks a section's values before they are sent to the pricing service.
     *
     * @return array|WP_Error The request body for the section's action.
     */
    public static function build_request($section, $value, $store) {
        switch ($section) {
            case 'general':
                $colors = [];
                foreach (['primaryColor', 'secondaryColor', 'hoverSecondaryColor'] as $key) {
                    if (!isset($value[$key]) || !self::is_color($value[$key])) {
                        return new WP_Error('kijs_ap_color', __('Colors must be hex values such as #262626.', 'keyideas-jewelry-configurator'));
                    }
                    $colors[$key] = strtoupper($value[$key]);
                }
                $request = ['store' => $store, 'action' => self::ACTIONS['general'], 'colors' => $colors];
                if (!empty($value['exactColors'])) {
                    $request['exactColors'] = true; // as the Pro app's Overview sends it ("Apply theme")
                }
                return $request;

            case 'typography':
                $cards = [];
                foreach (self::typography_fields() as $card => $fields) {
                    foreach ($fields as $field => $kind) {
                        $raw = isset($value[$card][$field]) ? trim((string) $value[$card][$field]) : '';
                        $ok = ($kind === 'color' && self::is_color($raw))
                            || ($kind === 'number' && is_numeric($raw) && (float) $raw >= ($field === 'letterSpacing' ? -100 : 0) && (float) $raw <= 200)
                            || ($kind === 'weight' && isset(self::weights()[$raw]))
                            || ($kind === 'underline' && in_array($raw, self::underline_styles(), true))
                            || ($kind === 'font' && $raw !== '' && strlen($raw) <= 80 && sanitize_text_field($raw) === $raw);
                        if (!$ok) {
                            /* translators: 1: field name, e.g. Line Height, 2: text card, e.g. Body Text */
                            return new WP_Error('kijs_ap_typography', sprintf(__('Check %1$s in %2$s.', 'keyideas-jewelry-configurator'), self::typography_field_label($field), self::typography_card_label($card)));
                        }
                        $cards[$card][$field] = $kind === 'color' ? strtoupper($raw) : $raw;
                    }
                }
                return ['store' => $store, 'action' => self::ACTIONS['typography'], 'typography' => $cards];

            case 'audio':
                return ['store' => $store, 'action' => self::ACTIONS['audio'], 'enabled' => !empty($value['enabled'])];

            case 'ringSizes':
                $regions = self::regions();
                $region = isset($value['region']) ? (string) $value['region'] : '';
                if (!isset($regions[$region]) || empty($value['sizesByRegion']) || !is_array($value['sizesByRegion'])) {
                    return new WP_Error('kijs_ap_region', __('Choose a ring size region.', 'keyideas-jewelry-configurator'));
                }
                $sizes = [];
                foreach ($regions as $code => $label) {
                    $list = isset($value['sizesByRegion'][$code]) && is_array($value['sizesByRegion'][$code]) ? $value['sizesByRegion'][$code] : [];
                    $list = array_values(array_filter(array_map(function ($size) {
                        return trim(sanitize_text_field((string) $size));
                    }, $list), 'strlen'));
                    if (!$list) {
                        /* translators: %s: ring size region */
                        return new WP_Error('kijs_ap_sizes', sprintf(__('Add at least one ring size for %s.', 'keyideas-jewelry-configurator'), $label));
                    }
                    $sizes[$code] = array_slice($list, 0, 80);
                }
                return ['store' => $store, 'action' => self::ACTIONS['ringSizes'], 'region' => $region, 'sizesByRegion' => $sizes];
        }

        return new WP_Error('kijs_ap_section', __('Unknown appearance section.', 'keyideas-jewelry-configurator'));
    }

    /**
     * Colors and fonts of the active WordPress theme (theme.json / global styles), for Sync.
     * Primary: the theme's primary (or contrast / foreground) color; accent: its secondary (or base /
     * background) color; hover: a mix of the two. Fonts: the theme's heading and body font families.
     */
    public static function theme_values() {
        $out = ['colors' => null, 'fonts' => null, 'theme' => wp_get_theme()->get('Name')];

        if (!function_exists('wp_get_global_settings')) {
            return $out;
        }

        // Only the theme's own palette and the site's custom one. WordPress's core "default" palette
        // (black, white, greys…) is not the theme's, so a theme without a palette syncs nothing.
        $palette = [];
        $settings = wp_get_global_settings(['color', 'palette']);
        foreach (['theme', 'custom'] as $origin) {
            if (!empty($settings[$origin]) && is_array($settings[$origin])) {
                foreach ($settings[$origin] as $entry) {
                    if (!empty($entry['slug']) && !empty($entry['color']) && self::is_color($entry['color']) && !isset($palette[$entry['slug']])) {
                        $palette[$entry['slug']] = strtoupper($entry['color']);
                    }
                }
            }
        }

        $pick = function ($slugs) use ($palette) {
            foreach ($slugs as $slug) {
                if (isset($palette[$slug])) {
                    return $palette[$slug];
                }
            }
            return null;
        };

        $primary = $pick(['primary', 'contrast', 'foreground', 'black']);
        $accent = $pick(['secondary', 'base', 'background', 'tertiary', 'white']);
        if ($primary && $accent) {
            $mix = '#';
            for ($i = 1; $i < 7; $i += 2) {
                $mix .= sprintf('%02X', (int) round((hexdec(substr($primary, $i, 2)) + hexdec(substr($accent, $i, 2))) / 2));
            }
            $out['colors'] = ['primaryColor' => $primary, 'secondaryColor' => $accent, 'hoverSecondaryColor' => $mix];
        }

        $families = [];
        $fonts = wp_get_global_settings(['typography', 'fontFamilies']);
        foreach (['theme', 'custom'] as $origin) {
            if (!empty($fonts[$origin]) && is_array($fonts[$origin])) {
                foreach ($fonts[$origin] as $font) {
                    if (!empty($font['name'])) {
                        $families[] = trim(explode(',', (string) $font['name'])[0], " '\"");
                    }
                }
            }
        }
        if ($families) {
            $out['fonts'] = ['heading' => $families[count($families) > 1 ? 1 : 0], 'body' => $families[0]];
        }

        return $out;
    }
}
