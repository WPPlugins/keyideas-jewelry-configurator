<?php
if (!defined('WP_UNINSTALL_PLUGIN')) exit;

delete_option('kijs_page_id');
delete_option('kijs_project_url');

// Pricing service key received with the store token (Connect Store); not kept after uninstall.
delete_option('kijs_pricing_api_key');
delete_option('kijs_api_base_url');
delete_option('kijs_product_schema');
delete_transient('kijs_pricing_key_retry');
