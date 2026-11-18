<?php
/**
 * Deactivation feedback form, as in the Keyideas Jewelry Customizer (RB) plugin.
 *
 * Clicking "Deactivate" for this plugin on the Plugins screen opens a dialog with the Keyideas
 * forms service's deactivation feedback form (the same service as the Contact Us form).
 * Submitting the form deactivates the plugin; "Skip and deactivate now" deactivates without
 * sending anything and the close button closes the dialog.
 */
if (!defined('ABSPATH')) exit;

class KIJS_Deactivation_Feedback {

    /** Form of the forms service, published for the app key KIJS_FORMS_APP_KEY. */
    const FORM_KEY = 'deactivation-feedback';

    public function __construct() {
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('admin_footer', [$this, 'render_modal']);
    }

    /**
     * Whether the current user may deactivate this plugin.
     */
    private function can_deactivate() {
        return current_user_can('deactivate_plugin', plugin_basename(KIJS_HOME_FILE));
    }

    /**
     * Version of an asset: the plugin version plus the file's modification time, so a changed file
     * is fetched again.
     */
    private function asset_version($relative_path) {
        return KIJS_VERSION . '.' . (int) @filemtime(KIJS_PATH . $relative_path); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
    }

    /**
     * Styles and script on the Plugins screen.
     *
     * The forms service loader is not enqueued here: the script loads it the first time the dialog
     * opens, so nothing is requested from the service unless the plugin is being deactivated.
     */
    public function enqueue_assets($hook_suffix) {
        if ('plugins.php' !== $hook_suffix || !$this->can_deactivate()) {
            return;
        }

        wp_enqueue_style('kijs-deactivation-feedback', KIJS_URL . 'assets/kijs-deactivation-feedback.css', [], $this->asset_version('assets/kijs-deactivation-feedback.css'));
        wp_enqueue_script('kijs-deactivation-feedback', KIJS_URL . 'assets/kijs-deactivation-feedback.js', [], $this->asset_version('assets/kijs-deactivation-feedback.js'), true);

        $config = [
            'plugin'    => plugin_basename(KIJS_HOME_FILE),
            'loaderUrl' => KIJS_FORMS_LOADER_URL,
            'appKey'    => KIJS_FORMS_APP_KEY,
            'formKey'   => self::FORM_KEY,
            'storeUrl'  => home_url('/'),

            // Prefill and visibility of the form fields, keyed by their published field IDs.
            'fields' => [
                'reason' => [
                    // Uncomment to preselect a reason:
                    // 'value' => 'option_1',
                    'hidden' => false,
                ],
                'email' => [
                    'value'  => wp_get_current_user()->user_email,
                    'hidden' => true,
                ],
                'other_reason' => [
                    'value'  => '',
                    'hidden' => false,
                ],
            ],

            'i18n' => [
                'loading'        => __('Loading feedback form…', 'keyideas-jewelry-configurator'),
                'success'        => __('Thank you. Your feedback has been saved.', 'keyideas-jewelry-configurator'),
                'submitFailed'   => __('Unable to submit feedback. Please try again or skip.', 'keyideas-jewelry-configurator'),
                'loadFailed'     => __('Unable to load the feedback form.', 'keyideas-jewelry-configurator'),
                'initFailed'     => __('The feedback form did not initialize.', 'keyideas-jewelry-configurator'),
                'callbackFailed' => __('Feedback was saved, but the success callback failed. Use Skip and deactivate now to continue.', 'keyideas-jewelry-configurator'),
            ],
        ];

        // JSON keeps the booleans in the field config (wp_localize_script would turn them into strings).
        wp_add_inline_script(
            'kijs-deactivation-feedback',
            'window.KIJS_DEACTIVATION = ' . wp_json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';',
            'before'
        );
    }

    /**
     * The (closed) deactivation feedback dialog on the Plugins screen.
     */
    public function render_modal() {
        global $pagenow;

        if ('plugins.php' !== $pagenow || !$this->can_deactivate()) {
            return;
        }
        ?>
        <dialog id="kijs-deactivation-dialog" aria-labelledby="kijs-deactivation-title">
            <button type="button" class="kijs-deactivation-close" id="kijs-deactivation-cancel" aria-label="<?php esc_attr_e('Close', 'keyideas-jewelry-configurator'); ?>">
                <span aria-hidden="true">&times;</span>
            </button>

            <h2 id="kijs-deactivation-title"><?php esc_html_e('Keyideas Jewelry Configurator Feedback', 'keyideas-jewelry-configurator'); ?></h2>

            <div id="kijs-deactivation-form"></div>

            <p id="kijs-deactivation-status" role="status" aria-live="polite"></p>

            <div class="kijs-deactivation-actions">
                <button type="button" class="kijs-deactivation-skip" id="kijs-deactivation-skip">
                    <?php esc_html_e('Skip and deactivate now', 'keyideas-jewelry-configurator'); ?>
                </button>
            </div>
        </dialog>
        <?php
    }
}
