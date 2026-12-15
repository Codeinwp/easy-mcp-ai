<?php
namespace Easy_MCP_AI\Admin;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Plugin_Integration_Registry {

    const ABILITY_VENDORS = array(
        'ninjaforms' => 'Ninja Forms',
    );

    public static function get_groups(): array {
        return array(
            array(
                'slug'        => 'woocommerce',
                'name'        => 'WooCommerce',
                'description' => 'Manage products, orders, customers, coupons, reports, webhooks, and store settings via the WooCommerce REST API v3.',
                'status'      => 'stable',
                'requires'    => 'WooCommerce plugin must be active.',
                'detector'    => 'class:WooCommerce',
                'tools'       => array(
                    array( 'name' => 'wp_wc_list_products',           'description' => 'List products with filtering by status, category, price range, and stock level.',           'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_get_product',             'description' => 'Get a single product with all fields including variations and attributes.',                   'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_create_product',          'description' => 'Create a new product (simple, variable, grouped, or external).',                             'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_update_product',          'description' => 'Update an existing product\'s details, price, stock, or status.',                           'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_delete_product',          'description' => 'Delete a product permanently.',                                                               'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_list_product_variations', 'description' => 'List all variations for a variable product.',                                                 'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_create_product_variation', 'description' => 'Create a new variation for a variable product.',                                                 'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_get_product_variation',    'description' => 'Get a single variation for a variable product.',                                              'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_update_product_variation', 'description' => 'Update an existing product variation.',                                                       'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_delete_product_variation', 'description' => 'Delete a product variation permanently.',                                                     'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_list_product_attributes',  'description' => 'List all global product attributes.',                                                         'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_create_product_attribute', 'description' => 'Create a new global product attribute.',                                                      'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_set_product_attributes',   'description' => 'Set the attributes assigned to a specific product.',                                          'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_batch_update_products',    'description' => 'Create, update, or delete multiple products in a single batch request.',                      'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_batch_update_variations',  'description' => 'Create, update, or delete multiple product variations in a single batch request.',            'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_batch_update_orders',      'description' => 'Create, update, or delete multiple orders in a single batch request.',                        'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_list_product_categories', 'description' => 'List all product categories with IDs and slugs.',                                            'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_list_orders',             'description' => 'List orders with filtering by status, customer, and date range.',                            'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_get_order',               'description' => 'Get a single order including line items, billing, and shipping details.',                     'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_create_order',            'description' => 'Create a new order programmatically.',                                                        'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_update_order',            'description' => 'Update an order\'s status, notes, or address.',                                             'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_list_order_notes',        'description' => 'List all notes attached to an order.',                                                        'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_create_order_note',       'description' => 'Add a note (customer-visible or private) to an order.',                                      'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_list_order_refunds',      'description' => 'List refunds issued for an order.',                                                           'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_list_customers',          'description' => 'List customers with filtering by email, role, and date.',                                     'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_get_customer',            'description' => 'Get a single customer with billing and shipping details.',                                    'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_create_customer',         'description' => 'Create a new WooCommerce customer account.',                                                  'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_update_customer',         'description' => 'Update a customer\'s profile, billing, or shipping address.',                               'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_delete_customer',         'description' => 'Delete a WooCommerce customer account.',                                                      'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_list_coupons',            'description' => 'List all coupons with their discount type and usage stats.',                                  'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_get_coupon',              'description' => 'Get a single coupon by ID: code, amount, discount type, expiry, usage limits and restrictions.', 'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_create_coupon',           'description' => 'Create a coupon with discount type, amount, expiry, and usage limits.',                      'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_update_coupon',           'description' => 'Update an existing coupon.',                                                                  'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_delete_coupon',           'description' => 'Delete a coupon.',                                                                            'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_report_sales',            'description' => 'Get sales report for a date range: revenue, orders, items, and refunds.',                    'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_report_top_sellers',      'description' => 'Get top-selling products ranked by quantity sold.',                                           'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_report_orders',           'description' => 'Get order count broken down by status.',                                                      'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_report_products',         'description' => 'Get product count broken down by type.',                                                      'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_report_customers',        'description' => 'Get customer count broken down by type.',                                                     'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_list_webhooks',           'description' => 'List all configured WooCommerce webhooks.',                                                   'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_create_webhook',          'description' => 'Create a webhook that fires on a WooCommerce event topic (e.g. order.created, product.updated).', 'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_update_webhook',          'description' => 'Update a webhook\'s delivery URL, topic, or status.',                                       'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_delete_webhook',          'description' => 'Delete a webhook.',                                                                           'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_list_shipping_zones',     'description' => 'List all shipping zones.',                                                                    'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_list_shipping_methods',   'description' => 'List shipping methods configured in a shipping zone.',                                        'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_list_tax_rates',          'description' => 'List all tax rates with country, state, and tax class.',                                      'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_list_payment_gateways',   'description' => 'List all payment gateways and their enabled/disabled status.',                               'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_list_logs',               'description' => 'List WooCommerce\'s own logs (Status › Logs): fatal errors, gateway and webhook logs.',      'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_wc_get_log',                 'description' => 'Read the newest lines of one WooCommerce log, filtered by day, level or text, secrets redacted.', 'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_wc_get_store_settings',      'description' => 'Read store settings: address, selling countries, currency and its format, tax and shipping options.', 'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_update_store_settings',   'description' => 'Change store settings such as the currency, store address or selling countries.',                   'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_list_countries',          'description' => 'List country and state codes for shipping zones and tax rates.',                                    'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_create_shipping_zone',    'description' => 'Create a shipping zone with its locations.',                                                        'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_update_shipping_zone',    'description' => 'Rename, reorder or change the locations of a shipping zone.',                                       'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_delete_shipping_zone',    'description' => 'Delete a shipping zone with its methods.',                                                          'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_add_shipping_method',     'description' => 'Add flat rate, free shipping or local pickup to a shipping zone.',                                  'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_update_shipping_method',  'description' => 'Change a shipping method\'s cost, settings, order or on/off state.',                                'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_delete_shipping_method',  'description' => 'Remove a shipping method from a zone.',                                                             'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_list_shipping_classes',   'description' => 'List shipping classes.',                                                                            'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_create_shipping_class',   'description' => 'Create a shipping class.',                                                                          'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_update_shipping_class',   'description' => 'Rename or describe a shipping class.',                                                              'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_delete_shipping_class',   'description' => 'Delete a shipping class.',                                                                          'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_update_payment_gateway',  'description' => 'Switch a payment method on or off, or change its checkout title, description or order.',            'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_create_tax_rate',         'description' => 'Create a tax rate.',                                                                                'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_update_tax_rate',         'description' => 'Change a tax rate.',                                                                                'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_delete_tax_rate',         'description' => 'Delete a tax rate.',                                                                                'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_list_tax_classes',        'description' => 'List tax classes.',                                                                                 'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_create_tax_class',        'description' => 'Create a tax class.',                                                                               'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_wc_delete_tax_class',        'description' => 'Delete a tax class and its rates.',                                                                 'type' => 'write', 'api' => 'plugin_rest' ),
                ),
            ),
            array(
                'slug'        => 'acf',
                'name'        => 'ACF / Secure Custom Fields',
                'description' => 'Read and write ACF field values on posts, pages, users, and terms via the native WordPress REST API, and on ACF options pages (ACF PRO or Secure Custom Fields) the way their Save button does.',
                'status'      => 'stable',
                'requires'    => 'ACF or Secure Custom Fields must be active. Field groups must have "Show in REST API" enabled.',
                'detector'    => 'class:ACF',
                'ability_prefixes' => array( 'scf' ),
                'tools'       => array(
                    array( 'name' => 'wp_acf_get_fields',         'description' => 'Get all ACF field values for a post, a page or an options page.',                         'type' => 'read',  'api' => 'wp_rest' ),
                    array( 'name' => 'wp_acf_update_fields',      'description' => 'Update one or more ACF field values on a post, a page or an options page.',               'type' => 'write', 'api' => 'wp_rest' ),
                    array( 'name' => 'wp_acf_get_user_fields',    'description' => 'Get ACF field values attached to a WordPress user.',                                      'type' => 'read',  'api' => 'wp_rest' ),
                    array( 'name' => 'wp_acf_update_user_fields', 'description' => 'Update ACF field values on a WordPress user.',                                            'type' => 'write', 'api' => 'wp_rest' ),
                    array( 'name' => 'wp_acf_get_term_fields',    'description' => 'Get ACF field values attached to a taxonomy term.',                                       'type' => 'read',  'api' => 'wp_rest' ),
                    array( 'name' => 'wp_acf_update_term_fields', 'description' => 'Update ACF field values on a taxonomy term.',                                            'type' => 'write', 'api' => 'wp_rest' ),
                    array( 'name' => 'wp_acf_list_field_groups',  'description' => 'List all registered ACF field groups with keys, labels, and field definitions, and the options pages.', 'type' => 'read',  'api' => 'php' ),
                ),
            ),
            array(
                'slug'        => 'the-events-calendar',
                'name'        => 'The Events Calendar',
                'description' => 'Create and manage events, venues, and organizers via The Events Calendar REST API.',
                'status'      => 'stable',
                'requires'    => 'The Events Calendar (free) must be active.',
                'detector'    => 'class:Tribe__Events__Main',
                'tools'       => array(
                    array( 'name' => 'wp_tec_list_events',      'description' => 'List events with filtering by date range, venue, organizer, category, and search.',  'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_tec_get_event',        'description' => 'Get a single event with full details including venue and organizer info.',            'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_tec_create_event',     'description' => 'Create a new event. Required: title, start_date, end_date (YYYY-MM-DD HH:MM:SS).',   'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_tec_update_event',     'description' => 'Update an existing event\'s details, dates, or venue.',                              'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_tec_delete_event',     'description' => 'Delete an event permanently.',                                                        'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_tec_list_venues',      'description' => 'List all venues with name, address, and coordinates.',                                'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_tec_get_venue',        'description' => 'Get a single venue.',                                                                 'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_tec_list_organizers',  'description' => 'List all organizers with contact details.',                                           'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_tec_create_venue',     'description' => 'Create a new venue.',                                                                 'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_tec_create_organizer', 'description' => 'Create a new organizer.',                                                             'type' => 'write', 'api' => 'plugin_rest' ),
                ),
            ),
            array(
                'slug'        => 'redirection',
                'name'        => 'Redirection',
                'description' => 'Create, update and delete redirects, and read the 404 log, through the Redirection plugin\'s REST API.',
                'status'      => 'stable',
                'requires'    => 'Redirection must be active and its setup (Tools › Redirection) finished.',
                'detector'    => 'class:Red_Item',
                'tools'       => array(
                    array( 'name' => 'wp_redirection_list_redirects',   'description' => 'List redirects, filtered by source, target, group, status or action.',                    'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_redirection_get_redirect',     'description' => 'Get one redirect by id.',                                                                 'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_redirection_create_redirect',  'description' => 'Create a redirect from a path to a target, or an HTTP error for a path.',                'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_redirection_update_redirect',  'description' => 'Change a redirect\'s fields or switch it on or off; unsent fields keep their values.',   'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_redirection_delete_redirects', 'description' => 'Permanently delete redirects by id.',                                                     'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_redirection_list_groups',      'description' => 'List redirect groups with their ids and redirect counts.',                                'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_redirection_list_404s',        'description' => 'Read the 404 log, or the most frequent 404 URLs.',                                        'type' => 'read',  'api' => 'plugin_rest' ),
                ),
            ),
            array(
                'slug'        => 'site-kit',
                'name'        => 'Site Kit by Google',
                'description' => 'Read Google Analytics 4 and Search Console data through Site Kit\'s own Google connection, with Site Kit\'s dashboard sharing deciding who sees what. No Google credentials needed here.',
                'status'      => 'stable',
                'requires'    => 'Site Kit by Google must be active, with Analytics or Search Console connected in it.',
                'detector'    => 'class:Google\\Site_Kit\\Plugin',
                'tools'       => array(
                    array( 'name' => 'wp_sitekit_get_status',            'description' => 'Which Site Kit modules this account can read, and through whose Google connection.', 'type' => 'read', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_sitekit_ga_run_report',         'description' => 'Run a Google Analytics 4 report for the property Site Kit is connected to.',         'type' => 'read', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_sitekit_ga_list_key_events',    'description' => 'List the GA4 property\'s key events.',                                                 'type' => 'read', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_sitekit_gsc_query_performance', 'description' => 'Search Console clicks, impressions, CTR and position for this site.',                  'type' => 'read', 'api' => 'plugin_rest' ),
                ),
            ),
            array(
                'slug'        => 'divi',
                'name'        => 'Divi',
                'description' => 'Divi theme settings an AI can change safely: the performance options of Divi\'s Theme Options, the Theme Builder\'s templates, and each page\'s Divi settings (sidebar layout, title, navigation) through the post meta tools. Divi page and Theme Builder layouts are edited with the page builder tools, which need no switch.',
                'status'      => 'stable',
                'requires'    => 'The Divi theme must be active (Divi 4 or Divi 5).',
                'detector'    => 'function:et_divi_get_content_width',
                'tools'       => array(
                    array( 'name' => 'wp_divi_get_theme_options',    'description' => 'Read Divi\'s performance settings (dynamic CSS, critical CSS, fonts, jQuery loading).', 'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_divi_update_theme_options', 'description' => 'Change Divi\'s performance settings and clear its cached CSS.',                       'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_divi_list_theme_builder',   'description' => 'List Theme Builder templates, where they apply and which layouts they use.',           'type' => 'read',  'api' => 'php' ),
                ),
            ),
            array(
                'slug'        => 'contact-form-7',
                'name'        => 'Contact Form 7',
                'description' => 'List, create, edit and delete contact forms, their emails and their messages, through Contact Form 7\'s REST API.',
                'status'      => 'stable',
                'requires'    => 'Contact Form 7 must be active.',
                'detector'    => 'class:WPCF7_ContactForm',
                'tools'       => array(
                    array( 'name' => 'wp_cf7_list_forms',  'description' => 'List contact forms with their shortcodes.',                                        'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_cf7_get_form',    'description' => 'Get one form: its template, fields, emails, messages and settings.',               'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_cf7_create_form', 'description' => 'Create a form; what is not sent comes from Contact Form 7\'s default form.',      'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_cf7_update_form', 'description' => 'Change a form\'s template, emails or messages; unsent keys keep their values.',    'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_cf7_delete_form', 'description' => 'Permanently delete a form.',                                                       'type' => 'write', 'api' => 'plugin_rest' ),
                ),
            ),
            array(
                'slug'        => 'smart-slider-3',
                'name'        => 'Smart Slider 3',
                'description' => 'Read sliders and slides, change the text and links of heading, button and text layers, rename, show, hide, reorder, duplicate and delete slides, through Smart Slider 3\'s own code and its own permissions.',
                'status'      => 'stable',
                'requires'    => 'Smart Slider 3 must be active. Its permissions need unfiltered_html, which subsite admins on a network and every account under DISALLOW_UNFILTERED_HTML lack.',
                'detector'    => 'class:Nextend\\SmartSlider3\\SmartSlider3Info',
                'tools'       => array(
                    array( 'name' => 'wp_smartslider_list_sliders',    'description' => 'List sliders and groups with their shortcodes.',                                  'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_smartslider_get_slider',      'description' => 'Read a slider and its slides, in their order.',                                   'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_smartslider_get_slide',       'description' => 'Read a slide\'s layers and the text and links of its headings, buttons and texts.', 'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_smartslider_update_slide',    'description' => 'Change layer texts and links, the slide title, or show or hide the slide.',       'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_smartslider_reorder_slides',  'description' => 'Set the order of a slider\'s slides.',                                            'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_smartslider_duplicate_slide', 'description' => 'Copy a slide next to itself.',                                                     'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_smartslider_delete_slide',    'description' => 'Permanently delete a slide.',                                                      'type' => 'write', 'api' => 'php' ),
                ),
            ),
            array(
                'slug'        => 'wpforms',
                'name'        => 'WPForms',
                'description' => 'Delete and move the fields of WPForms forms, and trash, restore or delete forms, through WPForms\' own form handler and its own permissions. WPForms\' own abilities list, read, create and edit forms and fields.',
                'status'      => 'stable',
                'requires'    => 'WPForms (Lite or Pro) must be active.',
                'detector'    => 'class:WPForms_Form_Handler',
                'tools'       => array(
                    array( 'name' => 'wp_wpforms_delete_field', 'description' => 'Delete one field from a form; the other fields keep their IDs.',            'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_wpforms_move_field',   'description' => 'Move a field to another place in its form.',                                 'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_wpforms_delete_form',  'description' => 'Move a form to the trash, or delete it permanently.',                         'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_wpforms_restore_form', 'description' => 'Restore a form from the trash.',                                              'type' => 'write', 'api' => 'php' ),
                ),
            ),
            array(
                'slug'        => 'fluentform',
                'name'        => 'Fluent Forms',
                'description' => 'Read every field of a Fluent Forms form with its settings, change, add, delete or move one field keeping the rest as stored, and change a form\'s title, status and confirmation, through Fluent Forms\' own services and its own permissions. Fluent Forms\' own abilities list, create and style forms, and manage notifications and entries.',
                'status'      => 'stable',
                'requires'    => 'Fluent Forms 6.2.5 or later must be active.',
                'detector'    => 'class:FluentForm\\App\\Modules\\MCP\\MCPInit',
                'tools'       => array(
                    array( 'name' => 'wp_fluentform_get_form_fields',      'description' => 'Read every field of a form with its settings.',                         'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_fluentform_update_field',         'description' => 'Change one field, keeping everything not sent.',                        'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_fluentform_add_field',            'description' => 'Add one field at a chosen place.',                                      'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_fluentform_delete_field',         'description' => 'Delete one field; its stored answers stay in the entries.',             'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_fluentform_move_field',           'description' => 'Move a field to another place in its form.',                            'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_fluentform_get_form_settings',    'description' => 'Read a form\'s title, status, confirmation, restrictions and layout.',  'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_fluentform_update_form_settings', 'description' => 'Change a form\'s title, status and confirmation.',                      'type' => 'write', 'api' => 'php' ),
                ),
            ),
            array(
                'slug'        => 'forminator',
                'name'        => 'Forminator',
                'description' => 'List Forminator forms, read a form\'s rows, fields and settings, and add, change, move or delete one field keeping the rest as stored, through Forminator\'s own form model and its own permission to edit forms.',
                'status'      => 'stable',
                'requires'    => 'Forminator must be active.',
                'detector'    => 'class:Forminator_API',
                'tools'       => array(
                    array( 'name' => 'wp_forminator_list_forms',   'description' => 'List forms with their shortcodes.',                                 'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_forminator_get_form',     'description' => 'Read a form\'s rows, every field\'s settings and the form\'s settings.', 'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_forminator_add_field',    'description' => 'Add one field, such as a required consent box, at a chosen place.',    'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_forminator_update_field', 'description' => 'Change one field, keeping everything not sent.',                    'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_forminator_move_field',   'description' => 'Move a field to a row of its own or into another row.',             'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_forminator_delete_field', 'description' => 'Delete one field; its stored answers stay in the submissions.',     'type' => 'write', 'api' => 'php' ),
                ),
            ),
            array(
                'slug'        => 'loco-translate',
                'name'        => 'Loco Translate',
                'description' => 'Read and translate the interface strings of plugins, themes and WordPress core in the PO files Loco Translate manages, recompiling them as Loco\'s editor does. Translations that would break a page (placeholders past the source\'s, HTML the account may not publish) are refused.',
                'status'      => 'stable',
                'requires'    => 'Loco Translate must be active; writing needs a tested Loco version (2.8.9).',
                'detector'    => 'function:loco_plugin_version',
                'tools'       => array(
                    array( 'name' => 'wp_loco_list_files',          'description' => 'List the PO files Loco knows, with how much of each is translated.',      'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_loco_get_translations',    'description' => 'Read one PO file\'s strings, filtered by untranslated, fuzzy or text.',    'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_loco_update_translations', 'description' => 'Translate strings in a PO file and recompile its MO, JSON and PHP files.', 'type' => 'write', 'api' => 'php' ),
                ),
            ),
            array(
                'slug'        => 'translatepress',
                'name'        => 'TranslatePress',
                'description' => 'Read and translate the strings TranslatePress shows in each language, page content and theme and plugin interface text alike, saved as TranslatePress\'s own translation editor saves them. Translations TranslatePress would store differently, or whose placeholders would break a page, are refused.',
                'status'      => 'stable',
                'requires'    => 'TranslatePress must be active; writing needs a tested TranslatePress version (3.4.2). The tools need the capability TranslatePress requires to translate (manage_options unless a filter changes it).',
                'detector'    => 'class:TRP_Translate_Press',
                'tools'       => array(
                    array( 'name' => 'wp_translatepress_list_strings',        'description' => 'List page content or interface strings with each language\'s translation and status.', 'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_translatepress_update_translations', 'description' => 'Save translations of strings in one language, as TranslatePress\'s editor does.',      'type' => 'write', 'api' => 'php' ),
                ),
            ),
            array(
                'slug'        => 'custom-post-type-ui',
                'name'        => 'Custom Post Type UI',
                'description' => 'List, read, create, change and delete the post types and taxonomies Custom Post Type UI defines, through CPT UI\'s own save and delete functions, so its screens show every change. Deleting a definition leaves its items and terms in the database.',
                'status'      => 'stable',
                'requires'    => 'Custom Post Type UI must be active. The tools need manage_options. CPT UI Extended and Pro store definitions elsewhere: while they do, the write tools refuse. A slug cannot be changed here.',
                'detector'    => 'function:cptui_get_post_type_data',
                'tools'       => array(
                    array( 'name' => 'wp_cptui_list_definitions',  'description' => 'List the post types and taxonomies CPT UI defines, with their main settings.', 'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_cptui_get_post_type',     'description' => 'Read one post type definition, every setting.',                               'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_cptui_get_taxonomy',      'description' => 'Read one taxonomy definition, every setting.',                                'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_cptui_create_post_type',  'description' => 'Add a post type.',                                                            'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_cptui_update_post_type',  'description' => 'Change a post type\'s settings, labels, supports or taxonomies.',             'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_cptui_delete_post_type',  'description' => 'Remove a post type definition; its items stay in the database.',             'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_cptui_create_taxonomy',   'description' => 'Add a taxonomy.',                                                             'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_cptui_update_taxonomy',   'description' => 'Change a taxonomy\'s settings, labels or post types.',                       'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_cptui_delete_taxonomy',   'description' => 'Remove a taxonomy definition; its terms stay in the database.',               'type' => 'write', 'api' => 'php' ),
                ),
            ),
            array(
                'slug'        => 'wp-mail-smtp',
                'name'        => 'WP Mail SMTP',
                'description' => 'Read and change WP Mail SMTP\'s mailer, sender and mailer settings and see how far its setup has got, through WP Mail SMTP\'s own settings store. Passwords and API keys are write-only: never returned or logged.',
                'status'      => 'stable',
                'requires'    => 'WP Mail SMTP 4.9 or later must be active. Gmail, Outlook, Zoho and Amazon SES sign in through wp-admin and cannot be set up here.',
                'detector'    => 'function:wp_mail_smtp',
                'tools'       => array(
                    array( 'name' => 'wp_mailsmtp_get_settings',    'description' => 'Read the mailer, sender and mailer settings (secrets only as set or not) and the setup state.', 'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_mailsmtp_update_settings', 'description' => 'Change the mailer, sender or mailer settings; passwords and API keys are write-only.',            'type' => 'write', 'api' => 'php' ),
                ),
            ),
            array(
                'slug'        => 'wordfence',
                'name'        => 'Wordfence Security',
                'description' => 'Read Wordfence\'s scan results and its Live Traffic log (visits, login attempts, lockouts and firewall blocks) through Wordfence\'s own code, without a Wordfence Central connection. Read only: scans, blocks and settings stay in Wordfence.',
                'status'      => 'stable',
                'requires'    => 'Wordfence must be active. Wordfence shows these only to accounts with manage_options, or manage_network on a network.',
                'detector'    => 'class:wordfence',
                'tools'       => array(
                    array( 'name' => 'wp_wordfence_get_scan_issues', 'description' => 'Read the issues Wordfence\'s last scan found, and the scan\'s state.',                       'type' => 'read', 'api' => 'php' ),
                    array( 'name' => 'wp_wordfence_get_live_traffic', 'description' => 'Read Live Traffic: visits, logins and failed logins, lockouts and firewall blocks.', 'type' => 'read', 'api' => 'php' ),
                ),
            ),
            array(
                'slug'        => 'pods',
                'name'        => 'Pods',
                'description' => 'Create and change pods (custom post types, taxonomies, Advanced Content Types, settings pages and extended WordPress types), their field groups and fields; read and write Advanced Content Type items, which live in their own tables; and read and write a post\'s Pods field values. Everything goes through Pods\' own API, so values are stored where Pods reads them.',
                'status'      => 'stable',
                'requires'    => 'Pods 3.1 or later must be active. Pods, groups and fields need a Pods administrator; items follow Pods\' own content capabilities; field values need permission to edit the post.',
                'detector'    => 'function:pods_api',
                'tools'       => array(
                    array( 'name' => 'wp_pods_list_pods',           'description' => 'List the pods with their groups and fields\' names.',                                 'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_pods_get_pod',             'description' => 'Read one pod in full: settings, groups and fields with their options.',                'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_pods_create_pod',          'description' => 'Create a post type, taxonomy, Advanced Content Type or settings page, or extend a WordPress type.', 'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_pods_update_pod',          'description' => 'Change a pod\'s label or settings.',                                                   'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_pods_delete_pod',          'description' => 'Delete a pod; an Advanced Content Type\'s table goes with it.',                        'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_pods_create_group',        'description' => 'Add a field group to a pod.',                                                          'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_pods_update_group',        'description' => 'Change a field group\'s label or description.',                                         'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_pods_delete_group',        'description' => 'Delete an empty field group.',                                                         'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_pods_create_field',        'description' => 'Add a field to a pod\'s group.',                                                        'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_pods_update_field',        'description' => 'Change a field\'s label, description, group or options.',                               'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_pods_delete_field',        'description' => 'Delete a field; a table-stored pod loses its column.',                                 'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_pods_list_items',          'description' => 'List the items of an Advanced Content Type with their field values.',                  'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_pods_get_item',            'description' => 'Read one Advanced Content Type item.',                                                 'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_pods_create_item',         'description' => 'Add an Advanced Content Type item.',                                                   'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_pods_update_item',         'description' => 'Change an Advanced Content Type item\'s field values.',                                  'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_pods_delete_item',         'description' => 'Permanently delete an Advanced Content Type item.',                                    'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_pods_get_field_values',    'description' => 'Read a post\'s Pods field values as Pods reads them.',                                   'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_pods_update_field_values', 'description' => 'Write a post\'s Pods field values through Pods, where Pods reads them.',                 'type' => 'write', 'api' => 'php' ),
                ),
            ),
            array(
                'slug'        => 'buddypress',
                'name'        => 'BuddyPress',
                'description' => 'Manage community members, activity streams, groups, and private messages via the BuddyPress REST API.',
                'status'      => 'stable',
                'requires'    => 'BuddyPress (free) must be active. Activity, Groups, and Messages components must be enabled in BuddyPress settings for their respective tools.',
                'detector'    => 'class:BuddyPress',
                'tools'       => array(
                    array( 'name' => 'wp_bp_list_members',         'description' => 'List BuddyPress members with filtering by type and search.',                                            'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_bp_get_member',           'description' => 'Get a member\'s BuddyPress profile including extended profile (xprofile) fields.',                    'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_bp_list_activity',        'description' => 'List the activity stream. Requires Activity component enabled in BuddyPress settings.',                'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_bp_create_activity',      'description' => 'Post a new activity item to the stream. Requires Activity component.',                                  'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_bp_delete_activity',      'description' => 'Delete an activity item. Requires Activity component.',                                                 'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_bp_list_groups',          'description' => 'List BuddyPress groups. Requires Groups component enabled.',                                            'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_bp_get_group',            'description' => 'Get a single BuddyPress group with description and member count. Requires Groups component.',          'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_bp_list_group_members',   'description' => 'List members of a BuddyPress group. Requires Groups component.',                                       'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_bp_list_message_threads', 'description' => 'List private message threads. Requires Messages component enabled in BuddyPress settings.',            'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_bp_get_message_thread',   'description' => 'Get a single message thread with all replies. Requires Messages component.',                           'type' => 'read',  'api' => 'plugin_rest' ),
                ),
            ),
            array(
                'slug'        => 'yoast-seo',
                'name'        => 'Yoast SEO',
                'description' => 'Read rendered SEO head tags for any URL, read/update SEO meta (title, description, focus keyword, OG/Twitter) on posts, pages, categories, tags and other terms, and read/update the site-wide title separator, templates and default social image.',
                'status'      => 'stable',
                'requires'    => 'Yoast SEO (free or premium) must be active.',
                'detector'    => 'class:WPSEO_Options',
                'tools'       => array(
                    array( 'name' => 'wp_yoast_get_head',        'description' => 'Get the full rendered SEO head (title, meta, OG, Twitter, schema JSON-LD) for any URL. Useful for auditing or headless CMS rendering.',                               'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_yoast_get_post_seo',    'description' => 'Get structured Yoast SEO metadata for a post or page: title, description, robots, canonical, OG, Twitter, and schema data.',                                          'type' => 'read',  'api' => 'wp_rest' ),
                    array( 'name' => 'wp_yoast_update_post_seo', 'description' => 'Update Yoast SEO fields on a post: seo_title, meta_description, focus_keyword, is_cornerstone, og_title, og_description, twitter_title, twitter_description.',        'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_yoast_get_term_seo',    'description' => 'Get the Yoast SEO values of a category, tag or other term: title, description, focus keyphrase, cornerstone, noindex, canonical, breadcrumb title, OG and X fields.', 'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_yoast_update_term_seo', 'description' => 'Update Yoast SEO values on a category, tag or other term, as Yoast\'s own term editor does: seo_title, meta_description, focus_keyword, noindex, canonical, OG and X fields.', 'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_yoast_get_settings',    'description' => 'Get Yoast SEO\'s site-wide title separator, the title, description and social templates for each content type, and the default social image.', 'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_yoast_update_settings', 'description' => 'Update Yoast SEO\'s site-wide title separator, title, description and social templates, and default social image, as Yoast\'s Settings screen does.', 'type' => 'write', 'api' => 'php' ),
                ),
            ),
            array(
                'slug'        => 'rank-math',
                'name'        => 'Rank Math SEO',
                'description' => 'Read rendered SEO head tags for any URL, read/update SEO meta on posts and pages, manage redirects, and read/update site-wide settings (paginated-page noindex, 404 title, social profiles, Image SEO formats, robots.txt) via Rank Math.',
                'status'      => 'stable',
                'requires'    => 'Rank Math SEO (free or pro) must be active. For wp_rm_get_head, enable Headless CMS Support in Rank Math → General Settings → Others. The redirect tools need Rank Math\'s Redirections module on (Rank Math → Dashboard → Modules) and its Redirections permission (administrators by default).',
                'detector'    => 'function:rank_math',
                'tools'       => array(
                    array( 'name' => 'wp_rm_get_head',        'description' => 'Get rendered SEO head HTML for any URL. Requires Headless CMS Support enabled in Rank Math → General Settings → Others → Headless CMS Support.',        'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_rm_get_post_seo',    'description' => 'Get all Rank Math SEO meta fields for a post: title, description, focus keyword, robots, canonical, OG fields, Twitter fields.',                        'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_rm_update_post_seo', 'description' => 'Update Rank Math SEO fields on a post: rank_math_title, rank_math_description, rank_math_focus_keyword, rank_math_canonical_url, OG and Twitter fields.', 'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_rm_list_redirects',   'description' => 'List Rank Math redirects: sources, target, code, status and hits, with search and status filters.',                                       'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_rm_get_redirect',     'description' => 'Get one Rank Math redirect by id.',                                                                                                        'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_rm_create_redirect',  'description' => 'Create a Rank Math redirect from source paths, a post or a term (its archive URL), with code 301, 302, 307, 410 or 451.',                 'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_rm_update_redirect',  'description' => 'Change a Rank Math redirect\'s sources, target, code or status, keeping every field not sent.',                                           'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_rm_delete_redirects', 'description' => 'Move Rank Math redirects to its trash, or delete them permanently.',                                                                       'type' => 'write', 'api' => 'php' ),
                    array( 'name' => 'wp_rm_get_settings',    'description' => 'Get Rank Math\'s site-wide settings: paginated, search and password-protected noindex switches, 404 title, social profiles, Image SEO formats and robots.txt, with what /robots.txt serves.', 'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_rm_update_settings', 'description' => 'Update those Rank Math site-wide settings as Rank Math\'s settings screen saves them; robots.txt only where Rank Math\'s screen would allow it.',                         'type' => 'write', 'api' => 'plugin_rest' ),
                ),
            ),
            array(
                'slug'        => 'aioseo',
                'name'        => 'All in One SEO (AIOSEO)',
                'description' => 'Read and update AIOSEO SEO metadata on posts and pages via the WordPress REST API using the aioseo_meta_data field, and each post type\'s Search Appearance settings.',
                'status'      => 'stable',
                'requires'    => 'AIOSEO 4.9.8+ — REST API is free in core; pre-4.9.8 free needs the legacy REST addon.',
                'detector'    => 'function:aioseo',
                'ability_prefixes' => array( 'aioseo-audit', 'aioseo-notifications', 'aioseo-posts', 'aioseo-robots', 'aioseo-settings' ),
                'tools'       => array(
                    array( 'name' => 'wp_aioseo_get_post_seo',    'description' => 'Get AIOSEO SEO data for a post: title, description, OG fields, Twitter fields, no_index, canonical_url.',                                                        'type' => 'read',  'api' => 'wp_rest' ),
                    array( 'name' => 'wp_aioseo_update_post_seo', 'description' => 'Update AIOSEO SEO metadata on a post.',                                                                                                                            'type' => 'write', 'api' => 'wp_rest' ),
                    array( 'name' => 'wp_aioseo_get_breadcrumb',  'description' => 'Get the AIOSEO breadcrumb trail (links and labels) for a post or page.',                                                                                            'type' => 'read',  'api' => 'wp_rest' ),
                    array( 'name' => 'wp_aioseo_get_search_appearance',    'description' => 'Get AIOSEO\'s Search Appearance settings per post type: shown in search, title and description templates, default schema type and robots values.', 'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_aioseo_update_search_appearance', 'description' => 'Update one post type\'s AIOSEO Search Appearance settings as AIOSEO\'s settings screen saves them.',                                               'type' => 'write', 'api' => 'plugin_rest' ),
                ),
            ),
            array(
                'slug'        => 'seopress',
                'name'        => 'SEOPress',
                'description' => 'Read and update SEOPress SEO meta (title, description, robots, canonical, OG/Twitter, target keywords) and content analysis via the official seopress/v1 REST API.',
                'status'      => 'stable',
                'requires'    => 'SEOPress (free or PRO) must be active.',
                'detector'    => 'function:seopress_get_service',
                'tools'       => array(
                    array( 'name' => 'wp_seopress_get_post_seo',           'description' => 'Get SEOPress SEO meta for a post: title, description, robots, canonical, OG/Twitter fields, and target keywords.',         'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_seopress_update_post_title_desc', 'description' => 'Update the SEOPress meta title and meta description on a post.',                                                          'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_seopress_update_post_robots',     'description' => 'Update SEOPress robots directives on a post: noindex, nofollow, and other meta robots settings.',                          'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_seopress_update_post_social',     'description' => 'Update SEOPress social meta on a post: OpenGraph and Twitter title, description, and image.',                              'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_seopress_update_post_keywords',   'description' => 'Update the SEOPress target keywords on a post.',                                                                            'type' => 'write', 'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_seopress_get_content_analysis',   'description' => 'Get SEOPress content analysis results for a post (SEO checks and scores).',                                                'type' => 'read',  'api' => 'plugin_rest' ),
                    array( 'name' => 'wp_seopress_get_term_seo',           'description' => 'Get SEOPress SEO meta (title, description, robots) for a taxonomy term.',                                                  'type' => 'read',  'api' => 'plugin_rest' ),
                ),
            ),
            array(
                'slug'        => 'slim-seo',
                'name'        => 'Slim SEO',
                'description' => 'Read and update Slim SEO meta (title, description, OG/Twitter, robots) on posts and pages via the WordPress REST API.',
                'status'      => 'stable',
                'requires'    => 'Slim SEO must be active.',
                'detector'    => 'class:SlimSEO\\Container',
                'tools'       => array(
                    array( 'name' => 'wp_slimseo_get_post_seo',    'description' => 'Get Slim SEO meta for a post: title, description, OG/Twitter fields, and robots settings.', 'type' => 'read',  'api' => 'wp_rest' ),
                    array( 'name' => 'wp_slimseo_update_post_seo', 'description' => 'Update Slim SEO meta on a post: title, description, OG/Twitter fields, and robots settings.', 'type' => 'write', 'api' => 'wp_rest' ),
                ),
            ),
            array(
                'slug'        => 'the-seo-framework',
                'name'        => 'The SEO Framework',
                'description' => 'Read and update The SEO Framework meta (title, description, robots, OG/Twitter) on posts and pages.',
                'status'      => 'stable',
                'requires'    => 'The SEO Framework must be active.',
                'detector'    => 'function:tsf',
                'tools'       => array(
                    array( 'name' => 'wp_tsf_get_post_seo',    'description' => 'Get The SEO Framework meta for a post: title, description, robots, OG/Twitter fields.', 'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_tsf_update_post_seo', 'description' => 'Update The SEO Framework meta on a post: title, description, robots, OG/Twitter fields.', 'type' => 'write', 'api' => 'php' ),
                ),
            ),
            array(
                'slug'        => 'squirrly-seo',
                'name'        => 'Squirrly SEO',
                'description' => 'Read and change Squirrly SEO\'s site-wide JSON-LD identity (Organization or Person: name, description, logo, contact details, address) and its local-business details, through Squirrly\'s own settings store. Per-page SEO and the feature switches are Squirrly\'s own abilities.',
                'status'      => 'stable',
                'requires'    => 'Squirrly SEO must be active.',
                'detector'    => 'class:SQ_Classes_Helpers_Tools',
                'ability_prefixes' => array( 'squirrly' ),
                'tools'       => array(
                    array( 'name' => 'wp_squirrly_get_site_settings',    'description' => 'Read the Organization and Person JSON-LD, the local-business details and what Squirrly prints of them.', 'type' => 'read',  'api' => 'php' ),
                    array( 'name' => 'wp_squirrly_update_site_settings', 'description' => 'Change the Organization or Person JSON-LD, which one the home page prints, and the local-business details.', 'type' => 'write', 'api' => 'php' ),
                ),
            ),
        );
    }

    public static function is_installed( array $group ): bool {
        if ( empty( $group['detector'] ) ) {
            return true;
        }
        $detector = $group['detector'];
        if ( strncmp( $detector, 'class:', 6 ) === 0 ) {
            return class_exists( substr( $detector, 6 ) );
        }
        if ( strncmp( $detector, 'function:', 9 ) === 0 ) {
            return function_exists( substr( $detector, 9 ) );
        }
        return true;
    }

    public static function group_for_ability_prefix( string $prefix ): ?array {
        static $map = null;
        if ( null === $map ) {
            $map = array();
            foreach ( self::get_groups() as $group ) {
                $owned = array_merge( array( $group['slug'] ), (array) ( $group['ability_prefixes'] ?? array() ) );
                foreach ( $owned as $owned_prefix ) {
                    if ( ! isset( $map[ $owned_prefix ] ) ) {
                        $map[ $owned_prefix ] = array( 'slug' => $group['slug'], 'name' => $group['name'] );
                    }
                }
            }
        }
        return $map[ $prefix ] ?? null;
    }

    public static function ability_source_label( string $prefix ): ?string {
        $group = self::group_for_ability_prefix( $prefix );
        if ( null === $group ) {
            return self::ABILITY_VENDORS[ $prefix ] ?? null;
        }
        return $group['slug'] === $prefix ? $group['name'] : $group['name'] . ': ' . $prefix;
    }

    public static function get_all_tool_names(): array {
        $names = array();
        foreach ( self::get_groups() as $group ) {
            foreach ( $group['tools'] as $tool ) {
                $names[] = $tool['name'];
            }
        }
        return $names;
    }

    public static function get_tool_group_map(): array {
        $map = array();
        foreach ( self::get_groups() as $group ) {
            foreach ( $group['tools'] as $tool ) {
                $map[ $tool['name'] ] = $group['slug'];
            }
        }
        return $map;
    }
}
