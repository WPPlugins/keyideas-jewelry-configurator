<?php
/**
 * Contact Us page: the Keyideas forms service's <central-form>, plus other ways to reach the team.
 *
 * Included from KIJS_Admin::render_contact_page(); its variables are local to that method.
 */
if (!defined('ABSPATH')) exit;

// Prefill the form with the signed-in admin's name and email.
$kijs_cf_user    = wp_get_current_user();
$kijs_cf_prefill = [
    'name'  => $kijs_cf_user->display_name,
    'email' => $kijs_cf_user->user_email,
];
?>
<div class="wrap kijs-admin">
    <div class="kijs-page-header">
        <h1><?php esc_html_e('Contact Us', 'keyideas-jewelry-configurator'); ?></h1>
    </div>

    <div class="kijs-panel kijs-contact-page">
        <div class="kijs-contact">
            <!-- Form -->
            <section class="kijs-contact-form">
                <header class="kijs-contact-form-head">
                    <span class="kijs-contact-form-icon"><i class="ri-mail-send-line" aria-hidden="true"></i></span>
                    <div>
                        <h4><?php esc_html_e('Send us a message', 'keyideas-jewelry-configurator'); ?></h4>
                        <p><?php esc_html_e('Fill in the form and our team will reply to the email address you enter.', 'keyideas-jewelry-configurator'); ?></p>
                    </div>
                </header>
                <central-form
                    id="kijs-contact-form"
                    app-key="<?php echo esc_attr(KIJS_FORMS_APP_KEY); ?>"
                    form-key="contact-free"
                    theme="light"
                    language="en"
                    hide-step-heading
                    hide-heading
                    store-url="<?php echo esc_url(home_url('/')); ?>"
                    prefill="<?php echo esc_attr(wp_json_encode($kijs_cf_prefill)); ?>"
                    success-message="<?php esc_attr_e('Thank you! Your message has been sent. We will get back to you soon.', 'keyideas-jewelry-configurator'); ?>"
                ></central-form>
            </section>

            <!-- Other ways to reach us -->
            <aside class="kijs-contact-side">
                <div class="kijs-contact-card">
                    <h5><?php esc_html_e('Other ways to reach us', 'keyideas-jewelry-configurator'); ?></h5>
                    <a class="kijs-contact-channel" href="mailto:<?php echo esc_attr(KIJS_SUPPORT_EMAIL); ?>">
                        <i class="ri-mail-line" aria-hidden="true"></i>
                        <span><strong><?php esc_html_e('Email', 'keyideas-jewelry-configurator'); ?></strong><?php echo esc_html(KIJS_SUPPORT_EMAIL); ?></span>
                        <i class="ri-arrow-right-up-line kijs-contact-go" aria-hidden="true"></i>
                    </a>
                    <a class="kijs-contact-channel" href="https://calendly.com/keyideas/30min" target="_blank" rel="noopener noreferrer">
                        <i class="ri-calendar-check-line" aria-hidden="true"></i>
                        <span><strong><?php esc_html_e('Book a call', 'keyideas-jewelry-configurator'); ?></strong><?php esc_html_e('Free consultation with our team', 'keyideas-jewelry-configurator'); ?></span>
                        <i class="ri-arrow-right-up-line kijs-contact-go" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="kijs-contact-card kijs-contact-tips">
                    <h5><i class="ri-lightbulb-flash-line" aria-hidden="true"></i> <?php esc_html_e('Get a faster answer', 'keyideas-jewelry-configurator'); ?></h5>
                    <ul>
                        <li><?php esc_html_e('Tell us which page or setting the question is about.', 'keyideas-jewelry-configurator'); ?></li>
                        <li><?php esc_html_e('Describe the steps that lead to the problem.', 'keyideas-jewelry-configurator'); ?></li>
                        <li><?php esc_html_e('Mention the ring, bracelet, or necklace, if one is involved.', 'keyideas-jewelry-configurator'); ?></li>
                    </ul>
                </div>

                <a class="kijs-contact-pro" href="<?php echo esc_url(KIJS_PRO_URL); ?>" target="_blank" rel="noopener noreferrer">
                    <i class="ri-vip-crown-2-line" aria-hidden="true"></i>
                    <span><strong><?php esc_html_e('Thinking about Pro?', 'keyideas-jewelry-configurator'); ?></strong><?php esc_html_e('See what Jewelith Pro adds to your store', 'keyideas-jewelry-configurator'); ?></span>
                    <i class="ri-arrow-right-up-line kijs-contact-go" aria-hidden="true"></i>
                </a>
            </aside>
        </div>
    </div>
</div>
