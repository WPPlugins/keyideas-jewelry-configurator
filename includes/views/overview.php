<?php
/**
 * App Overview page, laid out like the Home page of the Pro app: a setup wizard
 * (Shortcode, Plan, Store pages, Filter & Pricing, Appearance), recommended apps and trusted jewelers.
 *
 * Included from KIJS_Admin::render_overview_page(); its variables are local to that method.
 * Step states come from KIJS_Overview, which reads the data the plugin already stores.
 */
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template included from inside a method; its variables are local scope.
if (!defined('ABSPATH')) exit;

$kijs_pages    = KIJS_Overview::get_configurator_pages();
$kijs_pricing  = KIJS_Overview::get_pricing_status();
$kijs_steps    = KIJS_Overview::get_setup_steps($kijs_pages, $kijs_pricing);
$kijs_current  = KIJS_Overview::get_initial_step($kijs_steps);
$kijs_has_wc   = KIJS_Overview::has_woocommerce();
$kijs_codes    = KIJS_Overview::get_shortcodes($kijs_pages);
// Configurators shown in Filter & Pricing: only those whose shortcode the merchant placed on a published page.
// Ring covers Engagement and Wedding (same options); Jewelry lists only the catalogs that are on a page.
$kijs_live_tags = [];
foreach ($kijs_codes as $kijs_code_row) {
    if ($kijs_code_row['published']) {
        $kijs_live_tags[$kijs_code_row['tag']] = true;
    }
}
$kijs_fp_ring    = isset($kijs_live_tags['kijs_engagement']) || isset($kijs_live_tags['kijs_wedding']);
$kijs_fp_jewelry = array_filter([
    'necklace' => isset($kijs_live_tags['kijs_necklace']) ? __('Necklace', 'keyideas-jewelry-configurator') : '',
    'bracelet' => isset($kijs_live_tags['kijs_bracelet']) ? __('Bracelet', 'keyideas-jewelry-configurator') : '',
    'beaded'   => isset($kijs_live_tags['kijs_bead_bracelet']) ? __('Beaded', 'keyideas-jewelry-configurator') : '',
]);
unset($kijs_code_row);

// Pages the plugin created on its own stay out of the wizard until the merchant places a shortcode.
$kijs_pages    = KIJS_Overview::get_placed_pages($kijs_pages);

$kijs_required      = array_filter($kijs_steps, function ($step) {
    return !$step['optional'];
});
$kijs_required_done = count(array_filter($kijs_required, function ($step) {
    return $step['done'];
}));
$kijs_is_ready      = $kijs_required_done === count($kijs_required);
$kijs_all_done      = !array_filter($kijs_steps, function ($step) {
    return !$step['done'];
});
if ($kijs_all_done) {
    $kijs_current = -1; // the wizard opens on "You're all set"; a tab opens its step
}
$kijs_step_count    = count($kijs_steps);

$kijs_published = array_values(array_filter($kijs_pages, function ($page) {
    return $page['status'] === 'publish';
}));
$kijs_unlinked = array_filter($kijs_published, function ($page) {
    return !$page['in_menu'];
});

$kijs_settings_url = admin_url('admin.php?page=kijs-settings');
$kijs_plan_url     = admin_url('admin.php?page=kijs-plan');
$kijs_contact_url  = admin_url('admin.php?page=kijs-contact-us');

// Import result of the pricing files form (Filter & Pricing step), as Settings showed it.
if (isset($_GET['kijs_step']) && sanitize_key(wp_unslash($_GET['kijs_step'])) === 'pricing') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the open step
    $kijs_current = array_search('pricing', array_column($kijs_steps, 'key'), true);
}

$kijs_status_labels = [
    'publish' => __('Active', 'keyideas-jewelry-configurator'),
    'draft'   => __('Draft', 'keyideas-jewelry-configurator'),
    'pending' => __('Pending review', 'keyideas-jewelry-configurator'),
    'private' => __('Private', 'keyideas-jewelry-configurator'),
    'future'  => __('Scheduled', 'keyideas-jewelry-configurator'),
];

// Status line under a step name in the wizard tabs, as in the Pro app.
$kijs_step_state = function ($step, $is_current) {
    if ($step['done']) {
        return __('Complete', 'keyideas-jewelry-configurator');
    }
    if ($is_current) {
        return __('In progress', 'keyideas-jewelry-configurator');
    }
    return $step['pro'] ? __('Pro plan', 'keyideas-jewelry-configurator') : __('Up next', 'keyideas-jewelry-configurator');
};

// "Step 2 of 4 • Required" line on top of a step panel.
$kijs_step_eyebrow = function ($index, $step) use ($kijs_step_count) {
    return sprintf(
        /* translators: 1: step number, 2: number of steps, 3: Required or Optional */
        __('Step %1$d of %2$d • %3$s', 'keyideas-jewelry-configurator'),
        $index + 1,
        $kijs_step_count,
        $step['optional'] ? __('Optional', 'keyideas-jewelry-configurator') : __('Required', 'keyideas-jewelry-configurator')
    );
};

// Same apps, texts and icons as the Recommended Apps section of the Shopify (Pro) app.
$kijs_recommended_apps = [
    [
        'name'        => __('Jewelry Customizer', 'keyideas-jewelry-configurator'),
        'description' => __('Build and customize your own rings', 'keyideas-jewelry-configurator'),
        'image'       => 'jewelry-customizer.png',
    ],
    [
        'name'        => __('Ring Sizer', 'keyideas-jewelry-configurator'),
        'description' => __('Ring size measurement and international size conversion', 'keyideas-jewelry-configurator'),
        'image'       => 'ring-sizer-app.png',
    ],
    [
        'name'        => __('Vizora Try-On', 'keyideas-jewelry-configurator'),
        'description' => __('Let customers try jewelry on their photos with previews', 'keyideas-jewelry-configurator'),
        'image'       => 'vizora-try-on-app.png',
    ],
];

// "Trusted by" section, as in the Shopify (Pro) app: jewelers shown six at a time, and live stores.
$kijs_jewelers = [
    '99 Cents', 'AD Diamonds', 'Adamand', 'AG & CO Jewellery', 'Alder Paris', 'Aurika Gems',
    'Bare Diamond', "Barkev's", 'Bon Gioielli', 'Carat Perfect', 'Chow Tai Seng', 'Diamondport Jewellers',
    'Dimend Scaasi', 'Emmi & Co.', 'Fascinating Diamonds', 'Gem Noir', 'Gemini Diamond', 'Gems and Gold',
    'Gendora', 'Green Glam', 'G.W. Cox My Jeweller', 'Hatton Garden Diamond', 'L & L Jewelry', 'Lavender Creek Gems',
    'Lucarat', 'Maison', 'Mars Jewelry', 'MER Jewelry', 'Necessities', 'Neptunes Jewelry',
    'Nobilara', 'Private Jeweler', 'Proper Diamonds', 'Ralph Jacobs', 'Ramzi & Co.', 'Ring Premier',
    'Robert Cliff Master Jewellers', 'Seagull Diamonds & So Forth', 'Shiree Odiz', 'SkyDiamond', 'Tate Diamonds',
    'Terradiam', 'Tiamond', 'The Diamond Art', 'Vahe', 'Virabyani',
];
$kijs_jeweler_groups = array_chunk($kijs_jewelers, 6);

$kijs_showcase = [
    [
        'name'    => 'Elite Jewelers',
        'country' => __('United States', 'keyideas-jewelry-configurator'),
        'url'     => 'https://www.elitejewelers.com/pages/keyideas-jewelith',
        'image'   => 'elite-jewelers',
    ],
    [
        'name'    => 'Diamond Wise',
        'country' => __('United States', 'keyideas-jewelry-configurator'),
        'url'     => 'https://jdemo364.wpenginepowered.com/ring-customizer/',
        'image'   => 'diamond-wise',
    ],
    [
        'name'    => 'Raquel Rosalie',
        'country' => __('Canada', 'keyideas-jewelry-configurator'),
        'url'     => 'https://raquelrosalie.com/pages/ring-customizer',
        'image'   => 'raquel-rosalie',
    ],
];

?>
<div class="wrap kijs-admin kijs-overview">
    <div class="kijs-page-header">
        <h1><?php esc_html_e('App Overview', 'keyideas-jewelry-configurator'); ?></h1>
    </div>

    <?php if ($kijs_notice) : ?>
        <!-- Shown as a toast (kijs-toast.js); a regular notice without JavaScript -->
        <div data-kijs-toast="<?php echo esc_attr($kijs_notice['type'] === 'success' ? 'success' : 'error'); ?>" hidden><?php echo esc_html($kijs_notice['message']); ?></div>
        <noscript><div class="notice notice-<?php echo esc_attr($kijs_notice['type'] === 'success' ? 'success' : 'error'); ?>"><p><?php echo esc_html($kijs_notice['message']); ?></p></div></noscript>
    <?php endif; ?>

    <!-- Setup wizard: one tab per step, one panel open at a time (kijs-overview.js). Without JavaScript every panel shows. -->
    <section class="kijs-card kijs-wizard" data-kijs-wizard aria-labelledby="kijs-wizard-title"
             data-kijs-complete-title="<?php esc_attr_e('Setup complete', 'keyideas-jewelry-configurator'); ?>"
             data-kijs-complete-desc="<?php esc_attr_e('Select a step to review or change it.', 'keyideas-jewelry-configurator'); ?>"
             data-kijs-complete-state="<?php esc_attr_e('Complete', 'keyideas-jewelry-configurator'); ?>">
        <div class="kijs-wizard-head">
            <div>
                <h2 class="kijs-card-title" id="kijs-wizard-title">
                    <?php
                    if ($kijs_all_done) {
                        esc_html_e('Setup complete', 'keyideas-jewelry-configurator');
                    } else {
                        echo $kijs_is_ready ? esc_html__('Your configurator is ready', 'keyideas-jewelry-configurator') : esc_html__('Set up your configurator', 'keyideas-jewelry-configurator');
                    }
                    ?>
                </h2>
                <p class="kijs-card-desc">
                    <?php
                    echo $kijs_all_done
                        ? esc_html__('Select a step to review or change it.', 'keyideas-jewelry-configurator')
                        : ($kijs_is_ready
                        ? esc_html__('Required setup is complete. You can now use the configurator.', 'keyideas-jewelry-configurator')
                        : esc_html__('Finish the required steps so shoppers can design their piece and add it to the cart.', 'keyideas-jewelry-configurator'));
                    ?>
                </p>
            </div>
            <p class="kijs-wizard-count">
                <span>
                    <?php
                    if ($kijs_all_done) {
                        esc_html_e('Setup complete', 'keyideas-jewelry-configurator');
                    } elseif ($kijs_is_ready) {
                        /* translators: %d: number of required steps */
                        echo esc_html(sprintf(_n('%d required step complete', '%d required steps complete', $kijs_required_done, 'keyideas-jewelry-configurator'), $kijs_required_done));
                    } else {
                        /* translators: 1: completed required steps, 2: number of required steps */
                        echo esc_html(sprintf(__('%1$d of %2$d required steps complete', 'keyideas-jewelry-configurator'), $kijs_required_done, count($kijs_required)));
                    }
                    ?>
                </span>
                <?php /* translators: %d: number of the step that is open, kept as "%d" for the script */ ?>
                <span data-kijs-wizard-viewing data-label="<?php esc_attr_e('Viewing step %d', 'keyideas-jewelry-configurator'); ?>" hidden></span>
            </p>
        </div>

        <div class="kijs-wizard-tabs" role="tablist" aria-label="<?php esc_attr_e('Setup steps', 'keyideas-jewelry-configurator'); ?>">
            <?php foreach ($kijs_steps as $kijs_index => $kijs_step) : ?>
                <?php $kijs_is_current = $kijs_index === $kijs_current; ?>
                <button type="button" role="tab" class="kijs-wizard-tab<?php echo $kijs_step['done'] ? ' is-done' : ''; ?><?php echo $kijs_is_current ? ' is-current' : ''; ?>"
                        id="kijs-step-tab-<?php echo esc_attr($kijs_step['key']); ?>"
                        aria-controls="kijs-step-<?php echo esc_attr($kijs_step['key']); ?>"
                        aria-selected="<?php echo $kijs_is_current ? 'true' : 'false'; ?>"
                        tabindex="<?php echo $kijs_is_current || ($kijs_current === -1 && $kijs_index === 0) ? '0' : '-1'; ?>"
                        data-kijs-step="<?php echo esc_attr((string) $kijs_index); ?>"
                        data-kijs-state-done="<?php echo $kijs_step['done'] ? '1' : '0'; ?>"
                        data-kijs-state-current="<?php esc_attr_e('In progress', 'keyideas-jewelry-configurator'); ?>"
                        data-kijs-state-idle="<?php echo esc_attr($kijs_step_state($kijs_step, false)); ?>">
                    <span class="kijs-wizard-tab-icon" aria-hidden="true">
                        <?php if ($kijs_step['done']) : ?>
                            <i class="ri-check-line"></i>
                        <?php else : ?>
                            <?php echo esc_html((string) ($kijs_index + 1)); ?>
                        <?php endif; ?>
                    </span>
                    <span class="kijs-wizard-tab-text">
                        <?php if (!empty($kijs_step['pro_feature'])) : ?>
                            <span class="kijs-wizard-tab-name kijs-wizard-tab-name-pro">
                                <span class="kijs-wizard-tab-name-text"><?php echo esc_html($kijs_step['title']); ?></span>
                                <i class="ri-vip-crown-2-line kijs-wizard-tab-pro" aria-hidden="true" title="<?php esc_attr_e('Pro feature', 'keyideas-jewelry-configurator'); ?>"></i>
                                <span class="screen-reader-text"><?php esc_html_e('Pro feature', 'keyideas-jewelry-configurator'); ?></span>
                            </span>
                        <?php else : ?>
                            <span class="kijs-wizard-tab-name"><?php echo esc_html($kijs_step['title']); ?></span>
                        <?php endif; ?>
                        <span class="kijs-wizard-tab-state" data-kijs-tab-state><?php echo esc_html($kijs_step_state($kijs_step, $kijs_is_current)); ?></span>
                    </span>
                    <?php if ($kijs_step['optional']) : ?>
                        <span class="kijs-wizard-tab-tag"><?php esc_html_e('Optional', 'keyideas-jewelry-configurator'); ?></span>
                    <?php endif; ?>
                </button>
            <?php endforeach; ?>
        </div>

        <?php
        // Panel index of each step, so Back / Next follow the order of KIJS_Overview::get_setup_steps().
        $kijs_at = array_flip(array_column($kijs_steps, 'key'));

        $kijs_code_step  = $kijs_steps[$kijs_at['shortcode']];
        $kijs_plan_step  = $kijs_steps[$kijs_at['plan']];
        $kijs_pages_step = $kijs_steps[$kijs_at['pages']];
        $kijs_price_step = $kijs_steps[$kijs_at['pricing']];
        $kijs_look_step  = $kijs_steps[$kijs_at['appearance']];

        $kijs_code_live  = (bool) array_filter($kijs_codes, function ($code) {
            return $code['published'];
        });
        ?>

        <!-- Step: Shortcode (the Shopify app's "App embed" step) -->
        <div class="kijs-wizard-panel<?php echo $kijs_current === $kijs_at['shortcode'] ? ' is-current' : ''; ?>" role="tabpanel" id="kijs-step-shortcode" aria-labelledby="kijs-step-tab-shortcode" tabindex="-1">
            <div class="kijs-wizard-panel-head">
                <div>
                    <p class="kijs-wizard-eyebrow"><?php echo esc_html($kijs_step_eyebrow($kijs_at['shortcode'], $kijs_code_step)); ?></p>
                    <h3 class="kijs-wizard-panel-title">
                        <?php echo $kijs_code_step['done'] ? esc_html__('The configurator shortcode is on your site', 'keyideas-jewelry-configurator') : esc_html__('Add the configurator shortcode', 'keyideas-jewelry-configurator'); ?>
                    </h3>
                    <p class="kijs-wizard-panel-desc">
                        <?php
                        echo $kijs_code_step['done']
                            ? esc_html__('The shortcode loads the configurator on your storefront. Nothing to do here.', 'keyideas-jewelry-configurator')
                            : esc_html__('Paste a shortcode into any page, in a Shortcode block, to load the configurator there.', 'keyideas-jewelry-configurator');
                        ?>
                    </p>
                </div>
                <?php if ($kijs_code_live) : ?>
                    <span class="kijs-live"><span aria-hidden="true"></span><?php esc_html_e('Live', 'keyideas-jewelry-configurator'); ?></span>
                <?php endif; ?>
            </div>

            <ul class="kijs-store-pages kijs-shortcodes">
                <?php foreach ($kijs_codes as $kijs_code) : ?>
                    <?php
                    $kijs_code_text = '[' . $kijs_code['tag'] . ']';
                    $kijs_code_page = $kijs_code['pages'] ? $kijs_code['pages'][0] : null;
                    ?>
                    <li class="kijs-store-page">
                        <span class="kijs-shortcode-icon" aria-hidden="true"><i class="ri-code-s-slash-line"></i></span>
                        <div class="kijs-store-page-main">
                            <p class="kijs-store-page-title"><code class="kijs-shortcode"><?php echo str_replace('_', '_<wbr>', esc_html($kijs_code_text)); // break long tags after underscores, not mid-word ?></code></p>
                            <p class="kijs-store-page-url">
                                <?php
                                /* translators: %s: configurator type, e.g. Ring */
                                echo esc_html(sprintf(__('%s configurator', 'keyideas-jewelry-configurator'), $kijs_code['type']));
                                echo ' · ';
                                if (!$kijs_code_page) {
                                    esc_html_e('Not on a page yet', 'keyideas-jewelry-configurator');
                                } elseif (count($kijs_code['pages']) === 1) {
                                    $kijs_code_page_title = $kijs_code_page['title'] !== '' ? $kijs_code_page['title'] : __('(no title)', 'keyideas-jewelry-configurator');
                                    echo esc_html(
                                        $kijs_code_page['status'] === 'publish'
                                            /* translators: %s: page title */
                                            ? sprintf(__('On %s', 'keyideas-jewelry-configurator'), $kijs_code_page_title)
                                            /* translators: 1: page title, 2: page status, e.g. Draft */
                                            : sprintf(__('On %1$s (%2$s)', 'keyideas-jewelry-configurator'), $kijs_code_page_title, isset($kijs_status_labels[$kijs_code_page['status']]) ? $kijs_status_labels[$kijs_code_page['status']] : $kijs_code_page['status'])
                                    );
                                } else {
                                    /* translators: %d: number of pages */
                                    // Name every page, so a page holding this shortcode by mistake is easy to spot.
                                    $kijs_code_titles = array_map(function ($page) {
                                        return $page['title'] !== '' ? $page['title'] : __('(no title)', 'keyideas-jewelry-configurator');
                                    }, $kijs_code['pages']);
                                    // Two pages with the same title: add each page's address so they can be told apart.
                                    if (count(array_unique($kijs_code_titles)) < count($kijs_code_titles)) {
                                        foreach ($kijs_code['pages'] as $kijs_code_i => $kijs_code_p) {
                                            $kijs_code_titles[$kijs_code_i] .= ' (/' . get_post_field('post_name', $kijs_code_p['id']) . '/)';
                                        }
                                    }
                                    /* translators: %s: page titles, comma separated */
                                    echo esc_html(sprintf(__('On %s', 'keyideas-jewelry-configurator'), implode(', ', $kijs_code_titles)));
                                }
                                ?>
                            </p>
                        </div>
                        <div class="kijs-store-page-actions">
                            <button type="button" class="kijs-btn kijs-btn-outline kijs-btn-icon" data-kijs-copy="<?php echo esc_attr($kijs_code_text); ?>"
                                    aria-label="<?php echo esc_attr(sprintf(/* translators: %s: shortcode */ __('Copy %s', 'keyideas-jewelry-configurator'), $kijs_code_text)); ?>"
                                    title="<?php esc_attr_e('Copy shortcode', 'keyideas-jewelry-configurator'); ?>"
                                    data-kijs-copied="<?php esc_attr_e('Shortcode copied', 'keyideas-jewelry-configurator'); ?>">
                                <i class="ri-file-copy-line" aria-hidden="true"></i>
                            </button>
                            <?php if ($kijs_code_page && $kijs_code_page['edit_url']) : ?>
                                <a class="kijs-btn kijs-btn-outline" href="<?php echo esc_url($kijs_code_page['edit_url']); ?>">
                                    <i class="ri-edit-line" aria-hidden="true"></i> <?php esc_html_e('Edit page', 'keyideas-jewelry-configurator'); ?>
                                </a>
                            <?php else : ?>
                                <?php
                                // The page editor fills the title and content from these query args (get_default_post_to_edit()).
                                $kijs_new_page_url = add_query_arg([
                                    'post_type'  => 'page',
                                    /* translators: %s: configurator type, e.g. Ring */
                                    'post_title' => rawurlencode(sprintf(__('%s Configurator', 'keyideas-jewelry-configurator'), $kijs_code['type'])),
                                    'content'    => rawurlencode($kijs_code_text),
                                ], admin_url('post-new.php'));
                                ?>
                                <a class="kijs-btn kijs-btn-outline" href="<?php echo esc_url($kijs_new_page_url); ?>">
                                    <i class="ri-add-line" aria-hidden="true"></i> <?php esc_html_e('Add to a new page', 'keyideas-jewelry-configurator'); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="kijs-wizard-nav">
                <button type="button" class="kijs-btn kijs-btn-outline" disabled><i class="ri-arrow-left-line" aria-hidden="true"></i> <?php esc_html_e('Back', 'keyideas-jewelry-configurator'); ?></button>
                <div class="kijs-wizard-nav-end">
                    <button type="button" class="kijs-btn" data-kijs-goto="<?php echo esc_attr((string) $kijs_at['plan']); ?>"><?php esc_html_e('Continue to Plan', 'keyideas-jewelry-configurator'); ?> <i class="ri-arrow-right-line" aria-hidden="true"></i></button>
                </div>
            </div>
        </div>

        <!-- Step: Plan -->
        <div class="kijs-wizard-panel<?php echo $kijs_current === $kijs_at['plan'] ? ' is-current' : ''; ?>" role="tabpanel" id="kijs-step-plan" aria-labelledby="kijs-step-tab-plan" tabindex="-1">
            <div class="kijs-wizard-panel-head">
                <div>
                    <p class="kijs-wizard-eyebrow"><?php echo esc_html($kijs_step_eyebrow($kijs_at['plan'], $kijs_plan_step)); ?></p>
                    <h3 class="kijs-wizard-panel-title"><?php esc_html_e('Your Free plan is active', 'keyideas-jewelry-configurator'); ?></h3>
                    <p class="kijs-wizard-panel-desc"><?php esc_html_e('Your Free plan has no end date. Contact us any time to upgrade to Pro for custom pricing and filters.', 'keyideas-jewelry-configurator'); ?></p>
                </div>
            </div>

            <div class="kijs-wizard-cols">
                <div class="kijs-plan-card">
                    <span class="kijs-plan-ribbon"><?php esc_html_e('Active', 'keyideas-jewelry-configurator'); ?></span>
                    <p class="kijs-plan-card-name"><?php esc_html_e('Free', 'keyideas-jewelry-configurator'); ?></p>
                    <p class="kijs-plan-card-desc"><?php esc_html_e('Ideal for testing features and exploring the platform', 'keyideas-jewelry-configurator'); ?></p>
                    <p class="kijs-plan-card-price">$0</p>
                    <a class="kijs-btn kijs-btn-outline" href="<?php echo esc_url($kijs_plan_url); ?>"><?php esc_html_e('Change plan', 'keyideas-jewelry-configurator'); ?></a>
                </div>

                <div class="kijs-billing">
                    <h4><?php esc_html_e('Billing', 'keyideas-jewelry-configurator'); ?></h4>
                    <dl>
                        <div><dt><?php esc_html_e('Plan', 'keyideas-jewelry-configurator'); ?></dt><dd><?php esc_html_e('Free', 'keyideas-jewelry-configurator'); ?></dd></div>
                        <div><dt><?php esc_html_e('Price', 'keyideas-jewelry-configurator'); ?></dt><dd>$0</dd></div>
                        <div><dt><?php esc_html_e('Billing cycle', 'keyideas-jewelry-configurator'); ?></dt><dd><?php esc_html_e('Free', 'keyideas-jewelry-configurator'); ?></dd></div>
                    </dl>
                    <p>
                        <?php esc_html_e('Pro upgrades are set up by our team.', 'keyideas-jewelry-configurator'); ?>
                        <a href="<?php echo esc_url($kijs_contact_url); ?>"><?php esc_html_e('Contact us to upgrade', 'keyideas-jewelry-configurator'); ?></a>.
                    </p>
                </div>
            </div>

            <div class="kijs-wizard-nav">
                <button type="button" class="kijs-btn kijs-btn-outline" data-kijs-goto="<?php echo esc_attr((string) $kijs_at['shortcode']); ?>"><i class="ri-arrow-left-line" aria-hidden="true"></i> <?php esc_html_e('Back', 'keyideas-jewelry-configurator'); ?></button>
                <div class="kijs-wizard-nav-end">
                    <button type="button" class="kijs-btn" data-kijs-goto="<?php echo esc_attr((string) $kijs_at['pages']); ?>"><?php esc_html_e('Next', 'keyideas-jewelry-configurator'); ?> <i class="ri-arrow-right-line" aria-hidden="true"></i></button>
                </div>
            </div>
        </div>

        <!-- Step: Store pages -->
        <div class="kijs-wizard-panel<?php echo $kijs_current === $kijs_at['pages'] ? ' is-current' : ''; ?>" role="tabpanel" id="kijs-step-pages" aria-labelledby="kijs-step-tab-pages" tabindex="-1">
            <div class="kijs-wizard-panel-head">
                <div>
                    <p class="kijs-wizard-eyebrow"><?php echo esc_html($kijs_step_eyebrow($kijs_at['pages'], $kijs_pages_step)); ?></p>
                    <h3 class="kijs-wizard-panel-title">
                        <?php
                        if (!$kijs_code_step['done']) {
                            esc_html_e('Add a shortcode first', 'keyideas-jewelry-configurator');
                        } elseif ($kijs_pages_step['done']) {
                            echo esc_html(_n('Your configurator page is ready', 'Your configurator pages are ready', count($kijs_published), 'keyideas-jewelry-configurator'));
                        } elseif (empty($kijs_published)) {
                            esc_html_e('Publish your configurator page', 'keyideas-jewelry-configurator');
                        } elseif (!$kijs_has_wc) {
                            esc_html_e('Turn on add to cart', 'keyideas-jewelry-configurator');
                        } else {
                            esc_html_e('Check your configurator pages', 'keyideas-jewelry-configurator');
                        }
                        ?>
                    </h3>
                    <p class="kijs-wizard-panel-desc">
                        <?php
                        if (!$kijs_code_step['done']) {
                            esc_html_e('Store pages open once a configurator shortcode is on one of your pages.', 'keyideas-jewelry-configurator');
                        } elseif ($kijs_pages_step['done']) {
                            echo esc_html(_n('Your configurator page is available in your store. Continue to optional pricing and appearance setup.', 'Your configurator pages are available in your store. Continue to optional pricing and appearance setup.', count($kijs_published), 'keyideas-jewelry-configurator'));
                        } elseif (empty($kijs_published)) {
                            esc_html_e('Shoppers design their piece on a page that holds the configurator. Publish the page that holds your shortcode.', 'keyideas-jewelry-configurator');
                        } elseif (!$kijs_has_wc) {
                            esc_html_e('Your configurator page is published. Activate WooCommerce so shoppers can add the piece they design to the cart.', 'keyideas-jewelry-configurator');
                        } else {
                            esc_html_e('Preview the pages that hold your configurator, then continue to finish this step.', 'keyideas-jewelry-configurator');
                        }
                        ?>
                    </p>
                </div>
                <?php if ($kijs_pages_step['done']) : ?>
                    <span class="kijs-live"><span aria-hidden="true"></span><?php esc_html_e('Live', 'keyideas-jewelry-configurator'); ?></span>
                <?php endif; ?>
            </div>

            <?php if (!$kijs_code_step['done']) : ?>
                <!-- Store pages opens once the merchant has placed a shortcode (Shortcode step). -->
                <div class="kijs-wizard-notice">
                    <i class="ri-error-warning-line" aria-hidden="true"></i>
                    <p><?php esc_html_e('Add a configurator shortcode to a page first. Your store pages show here once a shortcode is on a page.', 'keyideas-jewelry-configurator'); ?></p>
                    <button type="button" class="kijs-btn kijs-btn-outline kijs-btn-sm" data-kijs-goto="<?php echo esc_attr((string) $kijs_at['shortcode']); ?>"><?php esc_html_e('Go to Shortcode', 'keyideas-jewelry-configurator'); ?></button>
                </div>
            <?php else : ?>
            <?php if (!$kijs_has_wc) : ?>
                <div class="kijs-wizard-notice">
                    <i class="ri-error-warning-line" aria-hidden="true"></i>
                    <p><?php esc_html_e('WooCommerce is not active. Add to cart, cart details and order line items run on WooCommerce.', 'keyideas-jewelry-configurator'); ?></p>
                    <a class="kijs-btn kijs-btn-outline kijs-btn-sm" href="<?php echo esc_url(admin_url('plugins.php')); ?>"><?php esc_html_e('Go to Plugins', 'keyideas-jewelry-configurator'); ?></a>
                </div>
            <?php endif; ?>

            <div class="kijs-wizard-cols kijs-wizard-cols-aside">
                <div>
                    <?php if (empty($kijs_pages)) : ?>
                        <div class="kijs-empty">
                            <i class="ri-pages-line" aria-hidden="true"></i>
                            <p><?php esc_html_e('No page holds the configurator yet.', 'keyideas-jewelry-configurator'); ?></p>
                            <a class="kijs-btn kijs-btn-sm" href="<?php echo esc_url($kijs_settings_url); ?>"><?php esc_html_e('Go to Settings', 'keyideas-jewelry-configurator'); ?></a>
                        </div>
                    <?php else : ?>
                        <ul class="kijs-store-pages">
                            <?php foreach ($kijs_pages as $kijs_page) : ?>
                                <li class="kijs-store-page">
                                    <div class="kijs-store-page-main">
                                        <p class="kijs-store-page-title">
                                            <?php
                                            // The page's own title, so a page holding another configurator's shortcode is easy to spot.
                                            echo esc_html($kijs_page['title'] !== '' ? $kijs_page['title'] : __('(no title)', 'keyideas-jewelry-configurator'));
                                            ?>
                                            <span class="kijs-pill <?php echo $kijs_page['status'] === 'publish' ? 'is-done' : ''; ?>">
                                                <?php echo esc_html(isset($kijs_status_labels[$kijs_page['status']]) ? $kijs_status_labels[$kijs_page['status']] : ucfirst($kijs_page['status'])); ?>
                                            </span>
                                        </p>
                                        <p class="kijs-store-page-url">
                                            <?php
                                            // Which configurators the page loads: the shortcodes really in its content.
                                            $kijs_page_types = array_map(function ($tag) {
                                                return isset(KIJS_Overview::SHORTCODES[$tag]) ? KIJS_Overview::SHORTCODES[$tag] : $tag;
                                            }, array_unique($kijs_page['shortcodes']));
                                            /* translators: %s: configurator names, e.g. "Engagement" or "Engagement, Wedding" */
                                            echo esc_html(sprintf(__('%s configurator', 'keyideas-jewelry-configurator'), implode(', ', $kijs_page_types)) . ' · ' . $kijs_page['url']);
                                            ?>
                                        </p>
                                    </div>
                                    <div class="kijs-store-page-actions">
                                        <button type="button" class="kijs-btn kijs-btn-outline kijs-btn-icon" data-kijs-copy="<?php echo esc_attr($kijs_page['url']); ?>"
                                                aria-label="<?php esc_attr_e('Copy page link', 'keyideas-jewelry-configurator'); ?>" title="<?php esc_attr_e('Copy page link', 'keyideas-jewelry-configurator'); ?>"
                                                data-kijs-copied="<?php esc_attr_e('Link copied', 'keyideas-jewelry-configurator'); ?>">
                                            <i class="ri-file-copy-line" aria-hidden="true"></i>
                                        </button>
                                        <a class="kijs-btn kijs-btn-outline" href="<?php echo esc_url($kijs_page['url']); ?>" target="_blank" rel="noopener noreferrer">
                                            <i class="ri-eye-line" aria-hidden="true"></i> <?php esc_html_e('Preview', 'keyideas-jewelry-configurator'); ?>
                                        </a>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <aside class="kijs-wizard-aside">
                    <p class="kijs-wizard-eyebrow"><?php esc_html_e('Help shoppers find them', 'keyideas-jewelry-configurator'); ?></p>
                    <p class="kijs-wizard-aside-lead"><?php esc_html_e("Add your configurator pages to your store's main menu, or link them from product pages.", 'keyideas-jewelry-configurator'); ?></p>
                    <?php if (!empty($kijs_published)) : ?>
                        <p class="kijs-wizard-aside-status">
                            <?php if (empty($kijs_unlinked)) : ?>
                                <span class="kijs-ok"><i class="ri-checkbox-circle-line" aria-hidden="true"></i> <?php esc_html_e('Linked from a menu', 'keyideas-jewelry-configurator'); ?></span>
                            <?php else : ?>
                                <span class="kijs-warn"><i class="ri-error-warning-line" aria-hidden="true"></i>
                                    <?php
                                    /* translators: %d: number of published configurator pages not linked from a menu */
                                    echo esc_html(sprintf(_n('%d page is not in a menu yet', '%d pages are not in a menu yet', count($kijs_unlinked), 'keyideas-jewelry-configurator'), count($kijs_unlinked)));
                                    ?>
                                </span>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>
                    <p><?php esc_html_e('Want a different URL or page title? Change it in Settings.', 'keyideas-jewelry-configurator'); ?></p>
                    <a class="kijs-btn kijs-btn-outline" href="<?php echo esc_url($kijs_settings_url); ?>"><?php esc_html_e('Manage pages in Settings', 'keyideas-jewelry-configurator'); ?></a>
                </aside>
            </div>
            <?php endif; ?>

            <div class="kijs-wizard-nav">
                <button type="button" class="kijs-btn kijs-btn-outline" data-kijs-goto="<?php echo esc_attr((string) $kijs_at['plan']); ?>"><i class="ri-arrow-left-line" aria-hidden="true"></i> <?php esc_html_e('Back', 'keyideas-jewelry-configurator'); ?></button>
                <div class="kijs-wizard-nav-end">
                    <?php if (!$kijs_code_step['done']) : ?>
                        <button type="button" class="kijs-btn" data-kijs-goto="<?php echo esc_attr((string) $kijs_at['shortcode']); ?>"><i class="ri-arrow-left-line" aria-hidden="true"></i> <?php esc_html_e('Go to Shortcode', 'keyideas-jewelry-configurator'); ?></button>
                    <?php elseif (!$kijs_pages_step['done'] && KIJS_Overview::can_finish_pages_step(KIJS_Overview::get_configurator_pages())) : ?>
                        <?php // Finishes this step on its own (KIJS_Admin::ajax_pages_step_done()), then opens the next step left. ?>
                        <button type="button" class="kijs-btn" data-kijs-pages-done data-key="pages"
                                data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
                                data-nonce="<?php echo esc_attr(wp_create_nonce('kijs_pages_step_done')); ?>"><?php esc_html_e('Continue to Filter & Pricing', 'keyideas-jewelry-configurator'); ?> <i class="ri-arrow-right-line" aria-hidden="true"></i></button>
                    <?php else : ?>
                        <button type="button" class="kijs-btn" data-kijs-goto="<?php echo esc_attr((string) $kijs_at['pricing']); ?>"><?php esc_html_e('Continue to Filter & Pricing', 'keyideas-jewelry-configurator'); ?> <i class="ri-arrow-right-line" aria-hidden="true"></i></button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Step: Filter & Pricing. The grid edits the store's V2 pricing (kijs-filter-pricing.js, KIJS_Filter_Pricing). -->
        <div class="kijs-wizard-panel<?php echo $kijs_current === $kijs_at['pricing'] ? ' is-current' : ''; ?>" role="tabpanel" id="kijs-step-pricing" aria-labelledby="kijs-step-tab-pricing" tabindex="-1">
            <div class="kijs-wizard-panel-head">
                <div>
                    <p class="kijs-wizard-eyebrow<?php echo !empty($kijs_price_step['pro_feature']) ? ' kijs-wizard-eyebrow-pro' : ''; ?>">
                        <?php echo esc_html($kijs_step_eyebrow($kijs_at['pricing'], $kijs_price_step)); ?>
                        <?php if (!empty($kijs_price_step['pro_feature'])) : ?>
                            <i class="ri-vip-crown-2-line kijs-wizard-tab-pro" aria-hidden="true" title="<?php esc_attr_e('Pro feature', 'keyideas-jewelry-configurator'); ?>"></i>
                            <span class="screen-reader-text"><?php esc_html_e('Pro feature', 'keyideas-jewelry-configurator'); ?></span>
                        <?php endif; ?>
                    </p>
                    <h3 class="kijs-wizard-panel-title"><?php esc_html_e('Choose what shoppers can pick, and what it costs', 'keyideas-jewelry-configurator'); ?></h3>
                    <p class="kijs-wizard-panel-desc"><?php esc_html_e('Grouped and ordered exactly like your storefront: Setting, Stone, Finish. Untick to hide an option.', 'keyideas-jewelry-configurator'); ?></p>
                </div>
            </div>

            <!-- Back / next on top, as in the Pro app: the grid below is long -->
            <div class="kijs-wizard-nav kijs-wizard-nav-top">
                <button type="button" class="kijs-btn kijs-btn-outline" data-kijs-goto="<?php echo esc_attr((string) $kijs_at['pages']); ?>"><i class="ri-arrow-left-line" aria-hidden="true"></i> <?php esc_html_e('Back', 'keyideas-jewelry-configurator'); ?></button>
                <div class="kijs-wizard-nav-end">
                    <button type="button" class="kijs-btn kijs-btn-outline" data-kijs-goto="<?php echo esc_attr((string) $kijs_at['appearance']); ?>"><?php esc_html_e('Skip', 'keyideas-jewelry-configurator'); ?></button>
                    <button type="button" class="kijs-btn" data-kijs-goto="<?php echo esc_attr((string) $kijs_at['appearance']); ?>" data-kijs-fp-continue><i class="ri-save-3-line" aria-hidden="true"></i> <span data-kijs-fp-continue-label><?php esc_html_e('Continue', 'keyideas-jewelry-configurator'); ?></span></button>
                </div>
            </div>

            <?php if (!$kijs_fp_ring && !$kijs_fp_jewelry) : ?>
                <!-- No configurator on a published page yet: nothing to set filters and prices for. -->
                <div class="kijs-wizard-notice">
                    <i class="ri-error-warning-line" aria-hidden="true"></i>
                    <p><?php esc_html_e('Add a configurator shortcode to a published page first. Its filters and prices show here once it is on a page.', 'keyideas-jewelry-configurator'); ?></p>
                    <button type="button" class="kijs-btn kijs-btn-outline kijs-btn-sm" data-kijs-goto="<?php echo esc_attr((string) $kijs_at['shortcode']); ?>"><?php esc_html_e('Go to Shortcode', 'keyideas-jewelry-configurator'); ?></button>
                </div>
            <?php endif; ?>
            <div class="kijs-fp" data-kijs-fp<?php echo (!$kijs_fp_ring && !$kijs_fp_jewelry) ? ' hidden' : ''; ?>>
                <!-- Toolbar: configurator, search, layout, visibility (kijs-filter-pricing.js) -->
                <div class="kijs-fp-toolbar">
                    <?php // The Ring / Jewelry switch shows only when both are on a published page; with one, the step opens on it (kijs-filter-pricing.js). ?>
                    <span class="kijs-fp-seg" role="group" aria-label="<?php esc_attr_e('Configurator', 'keyideas-jewelry-configurator'); ?>"<?php echo ($kijs_fp_ring && $kijs_fp_jewelry) ? '' : ' hidden'; ?>>
                        <button type="button" class="is-active" aria-pressed="true" data-kijs-fp-config="ring"<?php echo $kijs_fp_ring ? '' : ' hidden'; ?>><?php esc_html_e('Ring', 'keyideas-jewelry-configurator'); ?></button>
                        <button type="button" aria-pressed="false" data-kijs-fp-config="jewelry"<?php echo $kijs_fp_jewelry ? '' : ' hidden'; ?>><?php esc_html_e('Jewelry', 'keyideas-jewelry-configurator'); ?></button>
                    </span>
                    <label class="kijs-fp-search">
                        <i class="ri-search-line" aria-hidden="true"></i>
                        <span class="screen-reader-text"><?php esc_html_e('Search filter options by name or code', 'keyideas-jewelry-configurator'); ?></span>
                        <input type="search" placeholder="<?php esc_attr_e('Search name or code', 'keyideas-jewelry-configurator'); ?>" data-kijs-fp-search>
                    </label>
                    <span class="kijs-fp-seg" role="group" aria-label="<?php esc_attr_e('Layout', 'keyideas-jewelry-configurator'); ?>">
                        <button type="button" class="is-active" aria-pressed="true" data-kijs-fp-view="cards"><i class="ri-layout-grid-line" aria-hidden="true"></i> <?php esc_html_e('Cards', 'keyideas-jewelry-configurator'); ?></button>
                        <button type="button" aria-pressed="false" data-kijs-fp-view="list"><i class="ri-list-unordered" aria-hidden="true"></i> <?php esc_html_e('List', 'keyideas-jewelry-configurator'); ?></button>
                    </span>
                    <span class="kijs-fp-seg" role="group" aria-label="<?php esc_attr_e('Show', 'keyideas-jewelry-configurator'); ?>">
                        <button type="button" class="is-active" aria-pressed="true" data-kijs-fp-filter="all"><?php esc_html_e('All', 'keyideas-jewelry-configurator'); ?></button>
                        <button type="button" aria-pressed="false" data-kijs-fp-filter="shown"><?php esc_html_e('Shown', 'keyideas-jewelry-configurator'); ?></button>
                        <button type="button" aria-pressed="false" data-kijs-fp-filter="hidden"><?php esc_html_e('Hidden', 'keyideas-jewelry-configurator'); ?></button>
                    </span>
                </div>

                <!-- Jewelry catalog, as in the Pro app: shown for Jewelry only; each catalog keeps its own saved options and prices -->
                <div class="kijs-fp-catalog" data-kijs-fp-jewelry-only hidden>
                    <label for="kijs-fp-catalog"><?php esc_html_e('Jewelry catalog', 'keyideas-jewelry-configurator'); ?></label>
                    <span class="kijs-fp-catalog-select">
                        <select id="kijs-fp-catalog" data-kijs-fp-catalog>
                            <?php $kijs_fp_first = true; ?>
                            <?php foreach ($kijs_fp_jewelry as $kijs_fp_value => $kijs_fp_label) : ?>
                                <option value="<?php echo esc_attr($kijs_fp_value); ?>"<?php echo $kijs_fp_first ? ' selected' : ''; ?>><?php echo esc_html($kijs_fp_label); ?></option>
                                <?php $kijs_fp_first = false; ?>
                            <?php endforeach; ?>
                        </select>
                        <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                    </span>
                    <span class="kijs-fp-catalog-note"><?php esc_html_e('Each catalog keeps its own saved options and prices.', 'keyideas-jewelry-configurator'); ?></span>
                </div>

                <div class="kijs-fp-body">
                    <div class="kijs-fp-body-head">
                        <div>
                            <h4><?php esc_html_e('Filters and prices', 'keyideas-jewelry-configurator'); ?></h4>
                            <p><?php esc_html_e('Check an option to offer it, then set its price on the same row.', 'keyideas-jewelry-configurator'); ?></p>
                        </div>
                        <span class="kijs-fp-count" data-kijs-fp-count></span>
                    </div>

                    <!-- Pricing files: the same form Settings had (admin-post.php, kijs_pricing_action), in the same order,
                         so Enter in a URL field still triggers "Import products". kijs_return brings you back here.
                         Both cards are disabled for now: their fields and buttons cannot be used or submitted.
                         Shown under the Ring configurator only; kijs-filter-pricing.js hides it for Jewelry. -->
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="kijs-set-pricing kijs-fp-files" data-kijs-fp-ring-only>
                        <input type="hidden" name="action" value="kijs_pricing_action">
                        <input type="hidden" name="kijs_return" value="overview">
                        <?php wp_nonce_field('kijs_pricing_action', 'kijs_pricing_nonce'); ?>

                        <section class="kijs-set-box is-locked" aria-disabled="true" aria-labelledby="kijs-products-pricing-title">
                            <div class="kijs-set-price-head">
                                <h2 class="kijs-set-box-title" id="kijs-products-pricing-title"><?php esc_html_e('Enter Products Pricing URL', 'keyideas-jewelry-configurator'); ?></h2>
                                <span class="kijs-set-sample-off"><?php esc_html_e('Download sample CSV', 'keyideas-jewelry-configurator'); ?></span>
                            </div>
                            <label class="screen-reader-text" for="kijs_products_csv_url"><?php esc_html_e('Products CSV URL', 'keyideas-jewelry-configurator'); ?></label>
                            <div class="kijs-set-price-row">
                                <input type="url" id="kijs_products_csv_url" name="kijs_products_csv_url" value="<?php echo esc_attr($kijs_products_url); ?>" placeholder="https://example.com/products.csv" disabled>
                                <button type="submit" class="kijs-btn" name="kijs_pricing_action" value="import_v2_products" disabled><?php esc_html_e('Import products', 'keyideas-jewelry-configurator'); ?></button>
                            </div>
                            <p class="kijs-set-slug-note"><?php esc_html_e('Host your completed CSV and paste its public URL. The URL and Products CSV columns are validated before import.', 'keyideas-jewelry-configurator'); ?></p>
                        </section>

                        <section class="kijs-set-box is-locked" aria-disabled="true" aria-labelledby="kijs-stones-pricing-title">
                            <div class="kijs-set-price-head">
                                <h2 class="kijs-set-box-title" id="kijs-stones-pricing-title"><?php esc_html_e('Enter Stone Pricing URL', 'keyideas-jewelry-configurator'); ?></h2>
                                <span class="kijs-set-sample-off"><?php esc_html_e('Download sample CSV', 'keyideas-jewelry-configurator'); ?></span>
                            </div>
                            <label class="screen-reader-text" for="kijs_stones_csv_url"><?php esc_html_e('Stones CSV URL', 'keyideas-jewelry-configurator'); ?></label>
                            <div class="kijs-set-price-row">
                                <input type="url" id="kijs_stones_csv_url" name="kijs_stones_csv_url" value="<?php echo esc_attr($kijs_stones_url); ?>" placeholder="https://example.com/stones.csv" disabled>
                                <button type="submit" class="kijs-btn" name="kijs_pricing_action" value="import_v2_stones" disabled><?php esc_html_e('Import stones', 'keyideas-jewelry-configurator'); ?></button>
                            </div>
                            <p class="kijs-set-slug-note"><?php esc_html_e('Host your completed CSV and paste its public URL. The URL and Stones CSV columns are validated before import.', 'keyideas-jewelry-configurator'); ?></p>
                        </section>
                    </form>

                    <!-- Pricing URL of the selected jewelry catalog, as in the Pro app; disabled like the ring cards.
                         kijs-filter-pricing.js sets the title (Necklace / Bracelet / Bead bracelet pricing URL). -->
                    <div class="kijs-set-pricing kijs-fp-files kijs-fp-files-single" data-kijs-fp-jewelry-only hidden>
                        <section class="kijs-set-box is-locked" aria-disabled="true" aria-labelledby="kijs-jewelry-pricing-title">
                            <div class="kijs-set-price-head">
                                <h2 class="kijs-set-box-title" id="kijs-jewelry-pricing-title" data-kijs-fp-catalog-url><?php esc_html_e('Necklace pricing URL', 'keyideas-jewelry-configurator'); ?></h2>
                                <span class="kijs-set-sample-off"><?php esc_html_e('Download sample CSV', 'keyideas-jewelry-configurator'); ?></span>
                            </div>
                            <label class="screen-reader-text" for="kijs_jewelry_csv_url"><?php esc_html_e('Jewelry pricing URL', 'keyideas-jewelry-configurator'); ?></label>
                            <div class="kijs-set-price-row">
                                <input type="url" id="kijs_jewelry_csv_url" placeholder="<?php esc_attr_e('Available on a paid plan', 'keyideas-jewelry-configurator'); ?>" disabled>
                            </div>
                            <p class="kijs-set-slug-note"><?php esc_html_e('A paid plan is required to enter a pricing URL.', 'keyideas-jewelry-configurator'); ?></p>
                        </section>
                    </div>

                    <p class="kijs-fp-banner" role="status" data-kijs-fp-banner hidden><i class="ri-checkbox-circle-line" aria-hidden="true"></i> <span></span></p>

                    <!-- Ring types and the pricing groups, drawn from the store's settings and catalog -->
                    <div data-kijs-fp-groups>
                        <div class="kijs-fp-state" data-kijs-fp-state>
                            <span class="kijs-fp-dots" aria-hidden="true"><span></span><span></span><span></span></span>
                            <p><?php esc_html_e('Loading your catalog…', 'keyideas-jewelry-configurator'); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Save bar: shows while there are unsaved changes -->
                <div class="kijs-fp-savebar" data-kijs-fp-savebar hidden>
                    <p role="status" aria-live="polite" data-kijs-fp-status><?php esc_html_e('Unsaved changes', 'keyideas-jewelry-configurator'); ?></p>
                    <div>
                        <button type="button" class="kijs-btn kijs-btn-outline" data-kijs-fp-discard><?php esc_html_e('Discard', 'keyideas-jewelry-configurator'); ?></button>
                        <button type="button" class="kijs-btn" data-kijs-fp-save><i class="ri-save-3-line" aria-hidden="true"></i> <?php esc_html_e('Save', 'keyideas-jewelry-configurator'); ?></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Step: Appearance, as in the Pro app: Language & region, Theme and Typography beside a live preview (kijs-overview-appearance.js) -->
        <div class="kijs-wizard-panel<?php echo $kijs_current === $kijs_at['appearance'] ? ' is-current' : ''; ?>" role="tabpanel" id="kijs-step-appearance" aria-labelledby="kijs-step-tab-appearance" tabindex="-1">
            <div class="kijs-wizard-panel-head">
                <div>
                    <p class="kijs-wizard-eyebrow"><?php echo esc_html($kijs_step_eyebrow($kijs_at['appearance'], $kijs_look_step)); ?></p>
                    <h3 class="kijs-wizard-panel-title"><?php esc_html_e('How your configurator looks', 'keyideas-jewelry-configurator'); ?></h3>
                    <p class="kijs-wizard-panel-desc"><?php esc_html_e('Colors, fonts, language and viewer buttons. The preview shows what shoppers will see.', 'keyideas-jewelry-configurator'); ?></p>
                </div>
                <span class="kijs-ova-live"><span aria-hidden="true"></span><?php esc_html_e('Live', 'keyideas-jewelry-configurator'); ?></span>
            </div>

            <?php ob_start(); ?>
            <div class="kijs-wizard-nav">
                <button type="button" class="kijs-btn kijs-btn-outline" data-kijs-goto="<?php echo esc_attr((string) $kijs_at['pricing']); ?>"><i class="ri-arrow-left-line" aria-hidden="true"></i> <?php esc_html_e('Back', 'keyideas-jewelry-configurator'); ?></button>
                <div class="kijs-wizard-nav-end">
                    <button type="button" class="kijs-btn" data-kijs-ova-done><?php esc_html_e('Done', 'keyideas-jewelry-configurator'); ?> <i class="ri-arrow-right-line" aria-hidden="true"></i></button>
                </div>
            </div>
            <?php $kijs_look_nav = ob_get_clean(); ?>
            <?php echo str_replace('kijs-wizard-nav"', 'kijs-wizard-nav kijs-wizard-nav-top"', $kijs_look_nav); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built above with escaped values ?>

            <div class="kijs-ova" data-kijs-ova>
                <div class="kijs-fp-state" data-kijs-ova-state>
                    <span class="kijs-fp-dots" aria-hidden="true"><span></span><span></span><span></span></span>
                    <p><?php esc_html_e('Loading your appearance settings…', 'keyideas-jewelry-configurator'); ?></p>
                </div>

                <div class="kijs-ova-layout" data-kijs-ova-layout hidden>
                    <div class="kijs-ova-settings">
                        <div class="kijs-ova-tabs" role="tablist" aria-label="<?php esc_attr_e('Appearance settings', 'keyideas-jewelry-configurator'); ?>">
                            <button type="button" role="tab" class="kijs-ova-tab is-on" aria-selected="true" data-kijs-ova-tab="language"><?php esc_html_e('Language & region', 'keyideas-jewelry-configurator'); ?></button>
                            <button type="button" role="tab" class="kijs-ova-tab" aria-selected="false" tabindex="-1" data-kijs-ova-tab="theme"><?php esc_html_e('Theme', 'keyideas-jewelry-configurator'); ?></button>
                            <button type="button" role="tab" class="kijs-ova-tab" aria-selected="false" tabindex="-1" data-kijs-ova-tab="typography"><?php esc_html_e('Typography', 'keyideas-jewelry-configurator'); ?></button>
                        </div>
                        <div class="kijs-ova-panel" role="tabpanel" data-kijs-ova-panel="language"></div>
                        <div class="kijs-ova-panel" role="tabpanel" data-kijs-ova-panel="theme" hidden></div>
                        <div class="kijs-ova-panel" role="tabpanel" data-kijs-ova-panel="typography" hidden></div>
                    </div>

                    <!-- What shoppers see: a sample of the ring page, drawn with the colors, fonts, language and buttons above -->
                    <div class="kijs-ova-preview-panel">
                        <div class="kijs-ova-preview-top">
                            <span><?php esc_html_e('What shoppers see · Ring page', 'keyideas-jewelry-configurator'); ?></span>
                            <span data-kijs-pv="preset">Jewelith Classic</span>
                        </div>
                        <div class="kijs-ova-preview" data-kijs-ova-preview aria-label="<?php esc_attr_e('Ring configurator theme preview', 'keyideas-jewelry-configurator'); ?>">
                            <div class="kijs-pv-main">
                                <div class="kijs-pv-model">
                                    <div class="kijs-pv-model-top">
                                        <div class="kijs-pv-chips"><span>Round · 0.50 ct</span><span>Plain</span></div>
                                        <div class="kijs-pv-tools">
                                            <span data-kijs-pv-tool="view360">360°</span>
                                            <span data-kijs-pv-tool="reset" aria-label="<?php esc_attr_e('Reset', 'keyideas-jewelry-configurator'); ?>"><i class="ri-reset-left-line" aria-hidden="true"></i></span>
                                            <span data-kijs-pv-tool="audio" aria-label="<?php esc_attr_e('Audio', 'keyideas-jewelry-configurator'); ?>"><i class="ri-volume-up-line" aria-hidden="true"></i></span>
                                            <span data-kijs-pv-tool="randomise" aria-label="<?php esc_attr_e('Randomise', 'keyideas-jewelry-configurator'); ?>"><i class="ri-shuffle-line" aria-hidden="true"></i></span>
                                        </div>
                                    </div>
                                    <div class="kijs-pv-stage"><img src="<?php echo esc_url(KIJS_URL . 'assets/images/preview/ring.png'); ?>" alt="" width="383" height="575"></div>
                                </div>
                                <div class="kijs-pv-options">
                                    <div class="kijs-pv-switch"><span data-kijs-pv-text="ringType.engagement">Engagement</span><span data-kijs-pv-text="ringType.wedding">Wedding</span></div>
                                    <?php
                                    // Sample options of the Pro preview: string key and label of the group, its price, then image, label, extra price, selected.
                                    $kijs_preview_groups = [
                                        ['summary.ring', 'Ring', '$700', [['4-prong.webp', '4 Prong', '', true], ['hidden-halo.webp', 'Hidden Halo', '+$300', false], ['halo.webp', 'Halo', '+$600', false]]],
                                        ['summary.band', 'Band', '', [['plain.webp', 'Plain', '', true], ['channel.webp', 'Channel', '', false], ['cathedral.webp', 'Cathedral', '', false]]],
                                    ];
                                    foreach ($kijs_preview_groups as $kijs_group) :
                                        ?>
                                        <div class="kijs-pv-heading"><strong data-kijs-pv-text="<?php echo esc_attr($kijs_group[0]); ?>"><?php echo esc_html($kijs_group[1]); ?></strong><?php if ($kijs_group[2]) : ?><span><?php echo esc_html($kijs_group[2]); ?></span><?php endif; ?></div>
                                        <div class="kijs-pv-grid">
                                            <?php foreach ($kijs_group[3] as $kijs_option) : ?>
                                                <div class="kijs-pv-option<?php echo $kijs_option[3] ? ' is-selected' : ''; ?>">
                                                    <img src="<?php echo esc_url(KIJS_URL . 'assets/images/preview/' . $kijs_option[0]); ?>" alt="" width="52" height="42">
                                                    <small><?php echo esc_html($kijs_option[1]); ?></small>
                                                    <?php if ($kijs_option[2]) : ?><em><?php echo esc_html($kijs_option[2]); ?></em><?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                    <div class="kijs-pv-heading"><strong data-kijs-pv-text="option.ringSize">Ring size</strong></div>
                                    <div class="kijs-pv-size-row">
                                        <span class="kijs-pv-size"><span data-kijs-pv="size">US 6</span><i class="ri-arrow-down-s-line" aria-hidden="true"></i></span>
                                        <span class="kijs-pv-link" data-kijs-pv-text="sizes.sizeGuideLink">Size Guide</span>
                                    </div>
                                    <div class="kijs-pv-footer">
                                        <span class="kijs-pv-link kijs-pv-details"><span data-kijs-pv-text="summary.viewDetails">View details</span><i class="ri-arrow-up-s-line" aria-hidden="true"></i></span>
                                        <strong>$1,000</strong>
                                        <div class="kijs-pv-actions">
                                            <span class="kijs-pv-primary" data-kijs-pv-tool="addToCart" data-kijs-pv-text="beaded.cart.addToCart">Add to cart</span>
                                            <span class="kijs-pv-secondary">Share</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p class="kijs-ova-note"><?php esc_html_e('Sample view. Changes show here instantly; the 3D viewer isn\'t loaded.', 'keyideas-jewelry-configurator'); ?></p>
                    </div>
                </div>
            </div>

            <?php echo $kijs_look_nav; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built above with escaped values ?>
        </div>

        <!-- Every step complete ("Done" on the last step), as in the Pro app -->
        <div class="kijs-wizard-panel kijs-wizard-complete<?php echo $kijs_current === -1 ? ' is-current' : ''; ?>" id="kijs-step-complete" data-kijs-wizard-complete tabindex="-1">
            <span class="kijs-wizard-complete-icon" aria-hidden="true"><i class="ri-check-line"></i></span>
            <p class="kijs-wizard-complete-title"><?php esc_html_e('You\'re all set', 'keyideas-jewelry-configurator'); ?></p>
            <p><?php esc_html_e('Select a step above to review or change it.', 'keyideas-jewelry-configurator'); ?></p>
            <?php if ($kijs_published) : ?>
                <a class="kijs-btn" href="<?php echo esc_url($kijs_published[0]['url']); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Preview storefront', 'keyideas-jewelry-configurator'); ?> <i class="ri-external-link-line" aria-hidden="true"></i></a>
            <?php endif; ?>
        </div>
    </section>

    <!-- Recommended Apps -->
    <section class="kijs-card kijs-rec-apps">
        <h2 class="kijs-card-title"><?php esc_html_e('Recommended Apps', 'keyideas-jewelry-configurator'); ?></h2>
        <p class="kijs-card-desc"><?php esc_html_e('Essential apps to enhance your jewelry stores', 'keyideas-jewelry-configurator'); ?></p>

        <div class="kijs-rec-apps-list">
            <?php foreach ($kijs_recommended_apps as $kijs_app) : ?>
                <div class="kijs-rec-app">
                    <img src="<?php echo esc_url(KIJS_URL . 'assets/images/recommended-apps/' . $kijs_app['image']); ?>" alt="" width="68" height="68">
                    <div>
                        <p class="kijs-rec-app-name"><?php echo esc_html($kijs_app['name']); ?></p>
                        <p class="kijs-rec-app-desc"><?php echo esc_html($kijs_app['description']); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="kijs-card-actions">
            <a class="kijs-btn kijs-btn-outline" href="https://apps.keyideasinfotech.com/pages/jewelry-apps" target="_blank" rel="noopener noreferrer">
                <?php esc_html_e('View All Apps', 'keyideas-jewelry-configurator'); ?> <i class="ri-external-link-line" aria-hidden="true"></i>
            </a>
        </div>
    </section>

    <!-- Trusted jewelers -->
    <section class="kijs-card kijs-trusted">
        <h2 class="kijs-card-title"><?php esc_html_e('Trusted by 75+ Jewelers Worldwide', 'keyideas-jewelry-configurator'); ?></h2>
        <p class="kijs-card-desc">
            <?php esc_html_e('Explore how the configurator works in a live store.', 'keyideas-jewelry-configurator'); ?>
            <a href="https://www.keyideasinfotech.com/industries/retail-ecommerce/jewelry/3d-configurator-design-studio/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Learn more about the Jewelith app', 'keyideas-jewelry-configurator'); ?></a>.
            <i class="ri-external-link-line kijs-ext-icon" aria-hidden="true"></i>
        </p>

        <ul class="kijs-jewelers" aria-label="<?php esc_attr_e('Jewelers using the configurator', 'keyideas-jewelry-configurator'); ?>">
            <?php foreach ($kijs_jeweler_groups as $kijs_group_index => $kijs_group) : ?>
                <li class="kijs-jewelers-group<?php echo $kijs_group_index === 0 ? ' is-active' : ''; ?>">
                    <?php foreach ($kijs_group as $kijs_jeweler) : ?>
                        <span><?php echo esc_html($kijs_jeweler); ?></span>
                    <?php endforeach; ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="kijs-showcase">
            <?php foreach ($kijs_showcase as $kijs_store) : ?>
                <article class="kijs-showcase-card">
                    <a class="kijs-showcase-media" href="<?php echo esc_url($kijs_store['url']); ?>" target="_blank" rel="noopener noreferrer">
                        <img src="<?php echo esc_url(KIJS_URL . 'assets/images/showcase/' . $kijs_store['image'] . '.jpg'); ?>" alt="<?php echo esc_attr(sprintf(/* translators: 1: store name, 2: country */ __('%1$s, %2$s', 'keyideas-jewelry-configurator'), $kijs_store['name'], $kijs_store['country'])); ?>" width="344" height="342" loading="lazy">
                        <img class="kijs-showcase-live" src="<?php echo esc_url(KIJS_URL . 'assets/images/showcase/' . $kijs_store['image'] . '-hover.jpg'); ?>" alt="" width="344" height="342" loading="lazy" aria-hidden="true">
                    </a>
                    <a class="kijs-showcase-link" href="<?php echo esc_url($kijs_store['url']); ?>" target="_blank" rel="noopener noreferrer">
                        <?php esc_html_e('Ring Configurator', 'keyideas-jewelry-configurator'); ?>
                        <i class="ri-external-link-line" aria-hidden="true"></i>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>

        <p class="kijs-trusted-foot">
            <?php esc_html_e('We also offer', 'keyideas-jewelry-configurator'); ?>
            <a href="https://www.keyideasinfotech.com/industries/retail-ecommerce/jewelry/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Jewelry Website Design', 'keyideas-jewelry-configurator'); ?></a>
            <i class="ri-external-link-line kijs-ext-icon" aria-hidden="true"></i>
            <?php esc_html_e('services.', 'keyideas-jewelry-configurator'); ?>
        </p>
    </section>
</div>
