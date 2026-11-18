<?php
/**
 * Core Features of the Pro app, checked against what this free plugin does.
 * Used by the Plan page (Core Features table) and the Premium Features page (Free vs Pro).
 *
 * Each row: title, description, [Free, Paid, Other 3D Configurators].
 */
if (!defined('ABSPATH')) exit;

// Free: add to cart (WooCommerce), filters (App Overview → Filter & Pricing) and appearance (Appearance page and step) work;
// the store's own prices do not (prices are fixed at 1, 2, 3 and the pricing files import is disabled).
return [
    [__('Fast Setup Within 1-2 Business Days', 'keyideas-jewelry-configurator'), __('Get your configurator up and running quickly with guided setup and onboarding.', 'keyideas-jewelry-configurator'), [true, true, false]],
    [__('Real-Time 3D Preview & Interactive Controls', 'keyideas-jewelry-configurator'), __('Explore jewelry designs in real time with intuitive rotate and zoom controls.', 'keyideas-jewelry-configurator'), [true, true, true]],
    [__('Engagement & Wedding Rings', 'keyideas-jewelry-configurator'), __('Explore a range of engagement and wedding ring styles with interactive 360° viewing.', 'keyideas-jewelry-configurator'), [true, true, true]],
    [__('Diamond & Gemstone Selection', 'keyideas-jewelry-configurator'), __('Customize rings with diamonds, colored diamonds, and a variety of gemstones.', 'keyideas-jewelry-configurator'), [true, true, true]],
    [__('Metal & Purity Options', 'keyideas-jewelry-configurator'), __('Choose silver, white, yellow, or rose gold, or platinum, with gold purity options of 9K, 10K, 14K, and 18K.', 'keyideas-jewelry-configurator'), [true, true, true]],
    [__('Bracelet Chains & Charms', 'keyideas-jewelry-configurator'), __('Customize bracelets with a selection of chain styles and charms, including options to integrate your existing charm collection.', 'keyideas-jewelry-configurator'), [true, true, true]],
    [__('Necklace Chains & Charms', 'keyideas-jewelry-configurator'), __('Create personalized necklaces with chains, name pendants, and charms, or integrate your existing charm collection.', 'keyideas-jewelry-configurator'), [true, true, true]],
    [__('Bead Bracelet & Charms', 'keyideas-jewelry-configurator'), __('Design unique bead bracelets with a variety of beads, decorative spacers, and charms.', 'keyideas-jewelry-configurator'), [true, true, true]],
    [__('Add Custom Engraving', 'keyideas-jewelry-configurator'), __('Let customers personalize their jewelry with engraving options.', 'keyideas-jewelry-configurator'), [true, true, true]],
    [__('Choose the Options You Offer', 'keyideas-jewelry-configurator'), __('Show or hide ring types, styles, stones, metals and carats, and set their order.', 'keyideas-jewelry-configurator'), [true, true, false]],
    [__('Custom Pricing for Styles & Stones', 'keyideas-jewelry-configurator'), __('Set pricing rules for different styles, metals, and stone variations using CSV files.', 'keyideas-jewelry-configurator'), [false, true, false]],
    [__('Add to Cart', 'keyideas-jewelry-configurator'), __('Let customers add their customized jewelry designs directly to their cart.', 'keyideas-jewelry-configurator'), [true, true, false]],
    [__('Shareable Design Links', 'keyideas-jewelry-configurator'), __('Enable customers to share a unique URL for their customized jewelry designs.', 'keyideas-jewelry-configurator'), [true, true, false]],
    [__("Customize App's Appearance", 'keyideas-jewelry-configurator'), __('Match colors, fonts and viewer buttons to the theme of your website.', 'keyideas-jewelry-configurator'), [true, true, false]],
    // The Pro app says "Shopify themes" here; this is the WordPress plugin.
    [__('Theme Compatibility', 'keyideas-jewelry-configurator'), __('Works seamlessly with all WordPress themes', 'keyideas-jewelry-configurator'), [true, true, true]],
    [__('Multilingual Support', 'keyideas-jewelry-configurator'), __('Seven storefront languages with your own translations, and ring sizes by region.', 'keyideas-jewelry-configurator'), [true, true, true]],
];
