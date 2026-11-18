<?php
/**
 * Filter & Pricing: the ring catalog shown in the App Overview step, built on the store's V2 pricing.
 *
 * The catalog is the two V2 pricing CSVs the plugin already imports in Settings
 * (products: heads, shanks, metals, bands, band widths; stones: carats, quality grades, shapes,
 * colored diamonds, gemstones, side stones). Each row has a price and a status (active / inactive)
 * and the pricing service keeps the row order, so the grid can show or hide an option, change its
 * price and reorder it. Saving rebuilds both CSVs and sends them through the same
 * pricing-v2/preview → pricing-v2/save calls as an import (see KIJS_Admin::ajax_fp_save()).
 *
 * Jewelry choices come in three catalogs (Necklace, Bracelet, Beaded; see JEWELRY_CATALOGS), each from its
 * products CSV of the pricing service. That service does not store jewelry pricing for the free plugin yet,
 * so each catalog is kept in WordPress (options kijs_fp_jewelry, kijs_fp_bracelet, kijs_fp_beaded); the
 * necklace one is also sent as pricingData.necklace with each ring pricing save, ready for when it does.
 *
 * Where the ring catalog comes from, first match wins:
 * 1. the catalog last saved from the grid (option kijs_fp_catalog);
 * 2. the store's imported V2 pricing (pricing-v2/export);
 * 3. the sample V2 CSVs of the pricing service.
 */
if (!defined('ABSPATH')) exit;

class KIJS_Filter_Pricing {

    /** Catalog last saved from the grid: ['products' => [header, rows], 'stones' => [...], 'saved' => time]. */
    const OPTION = 'kijs_fp_catalog';

    /** Short-lived cache of the catalog loaded from the pricing service. */
    const CACHE = 'kijs_fp_source';

    /** Jewelry (necklace) catalog saved from the grid: ['header' => [...], 'rows' => [...], 'saved' => time]. */
    const JEWELRY_OPTION = 'kijs_fp_jewelry';

    /** Short-lived cache of the default jewelry catalog. */
    const JEWELRY_CACHE = 'kijs_fp_jewelry_source';

    /**
     * Jewelry catalogs of the "Jewelry catalog" dropdown, as in the Pro app: each keeps its own saved
     * options and prices. option: copy saved from the grid; cache: default catalog; sample: the pricing
     * service's sample CSV type. Necklace keeps the original option names, so choices saved before stay.
     */
    const JEWELRY_CATALOGS = [
        'necklace' => ['option' => 'kijs_fp_jewelry', 'cache' => 'kijs_fp_jewelry_source', 'sample' => 'necklace_products'],
        'bracelet' => ['option' => 'kijs_fp_bracelet', 'cache' => 'kijs_fp_bracelet_source', 'sample' => 'bracelet_products'],
        'beaded'   => ['option' => 'kijs_fp_beaded', 'cache' => 'kijs_fp_beaded_source', 'sample' => 'beaded_products'],
    ];

    /** Price column of each CSV. */
    const PRICE_COLUMN = [
        'products' => 'price',
        'stones'   => 'value',
    ];

    /**
     * Rows of a CSV text: ['header' => [...], 'rows' => [[column => value], ...]].
     */
    public static function parse_csv($text) {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', (string) $text); // UTF-8 BOM
        $lines = preg_split('/\r\n|\r|\n/', trim($text));
        $header = [];
        $rows = [];

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $cells = str_getcsv($line, ',', '"', '\\');
            if (!$header) {
                $header = array_map('trim', $cells);
                continue;
            }
            $row = [];
            foreach ($header as $i => $column) {
                $row[$column] = isset($cells[$i]) ? trim((string) $cells[$i]) : '';
            }
            $rows[] = $row;
        }

        return ['header' => $header, 'rows' => $rows];
    }

    /**
     * CSV text from a header and rows; columns follow the header, missing values are empty.
     */
    public static function build_csv($header, $rows) {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, $header, ',', '"', '\\');
        foreach ($rows as $row) {
            $line = [];
            foreach ($header as $column) {
                $line[] = isset($row[$column]) ? (string) $row[$column] : '';
            }
            fputcsv($handle, $line, ',', '"', '\\');
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return (string) $csv;
    }

    /**
     * Rows sent back by the grid, checked against the stored header: only known columns are kept,
     * prices must be numbers of 0 or more, status is active or inactive.
     *
     * @return array[]|WP_Error
     */
    public static function sanitize_rows($type, $header, $rows) {
        if (!is_array($rows) || empty($rows)) {
            return new WP_Error('kijs_fp_rows', __('The catalog is empty.', 'keyideas-jewelry-configurator'));
        }

        $price_column = self::PRICE_COLUMN[$type];
        $clean = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $out = [];
            foreach ($header as $column) {
                $value = isset($row[$column]) ? (string) $row[$column] : '';
                $out[$column] = sanitize_text_field($value);
            }

            if (isset($out[$price_column])) {
                $price = str_replace(',', '.', $out[$price_column]);
                if ($price === '' || !is_numeric($price) || (float) $price < 0) {
                    return new WP_Error('kijs_fp_price', __('Every price must be a number of 0 or more.', 'keyideas-jewelry-configurator'));
                }
                $out[$price_column] = (string) (0 + $price);
            }

            if (isset($out['status'])) {
                $out['status'] = strtolower($out['status']) === 'inactive' ? 'inactive' : 'active';
            }

            $clean[] = $out;
        }

        return $clean;
    }

    /**
     * Rows as the pricing service stores them: prices as numbers (pricingData).
     */
    public static function to_pricing_rows($rows, $price_column = 'price') {
        return array_map(function ($row) use ($price_column) {
            if (isset($row[$price_column]) && is_numeric($row[$price_column])) {
                $row[$price_column] = 0 + $row[$price_column];
            }
            return $row;
        }, $rows);
    }

    /**
     * Labels and icons the grid shows for the pricing rows (names as the storefront configurator shows them).
     * Icons are paths under assets/images/catalog/.
     */
    public static function meta() {
        $by_name = [
            // Heads
            '4 prong' => 'heads/4-prongs.webp', '6 prong' => 'heads/6-prongs.webp', 'hidden halo' => 'heads/hidden-halo.webp',
            'hidden halo 2' => 'heads/hidden-halo-2.webp', 'single halo' => 'heads/single-halo.webp', 'bezel' => 'heads/bezel.webp',
            'halo' => 'heads/single-halo.webp', 'three stone' => 'heads/three-stone.webp', 'tulip' => 'heads/tulip.webp',
            'two stone' => 'heads/two-stone.webp', 'claw set' => 'heads/claw-set.webp',
            // Shanks
            'plain' => 'bands/plain.webp', 'plate prong' => 'bands/plate-prong.webp', 'knife edge' => 'bands/knife-edge.webp',
            'channel' => 'bands/channel.webp', 'cathedral' => 'bands/cathedral.webp', 'split' => 'bands/split.webp',
            'twisted' => 'bands/twisted.webp', 'wide plain' => 'bands/wide-plain.webp', 'french pave' => 'bands/french-pave.webp',
            'pave stones' => 'bands/pave-stones.webp', '8 stones' => 'bands/8-stones.webp', 'multi row' => 'bands/multi-row.webp',
            'cathedral stones' => 'bands/cathedral-side-stone.webp', 'side bezel stones' => 'bands/side-bezel-stones.webp',
            'twisted 2' => 'bands/twisted2.webp', 'fluted' => 'bands/fluted.webp', 'braided' => 'bands/braided.webp',
            'tapered 3s' => 'bands/tapered-baguette.webp', 'pear 3s' => 'bands/pear-sidestone.webp', 'half moon 3s' => 'bands/half-moon.webp',
            // Bands
            'plain band' => 'bands/plain.webp', 'channel band' => 'bands/channel.webp', 'plate prong band' => 'bands/plate-prong.webp',
        ];

        // Codes of the stones CSV, named as the storefront configurator reads them (its own code map).
        // The Pro app labels these codes in a different order, so its names point at the wrong
        // shape / color; these follow the storefront. Colored diamonds use the storefront's names
        // (Orange → Cognac, Brown → Chocolate, Peach → Champagne).
        $shapes = [
            'SH01' => 'Round', 'SH02' => 'Princess', 'SH03' => 'Cushion', 'SH04' => 'Oval', 'SH05' => 'Radiant', 'SH06' => 'Pear',
            'SH07' => 'Emerald', 'SH08' => 'Marquise', 'SH09' => 'Heart', 'SH10' => 'Asscher', 'SH11' => 'Moval',
        ];
        $colored = [
            'CD01' => ['Yellow', 'Yellow'], 'CD02' => ['Blue', 'Blue'], 'CD03' => ['Red', 'Red'], 'CD04' => ['Green', 'Green'],
            'CD05' => ['Cognac', 'Orange'], 'CD06' => ['Pink', 'Pink'], 'CD07' => ['Chocolate', 'Brown'], 'CD08' => ['Purple', 'Purple'],
            'CD09' => ['Black', 'Black'], 'CD10' => ['Champagne', 'Peach'],
        ];

        $meta = [
            'names'   => $by_name,
            'shapes'  => [],
            'colored' => [],
        ];
        foreach ($shapes as $code => $label) {
            $meta['shapes'][$code] = ['label' => $label, 'icon' => 'shapes/shape-' . $label . '.webp'];
        }
        foreach ($colored as $code => $pair) {
            $meta['colored'][$code] = ['label' => $pair[0], 'icon' => 'fancy-diamonds/' . $pair[1] . '.webp'];
        }

        return $meta;
    }
}
