<?php

namespace Easy_MCP_AI\Rest_Routes;

use Easy_MCP_AI\Meta\Meta_Exposure;
use Easy_MCP_AI\Meta\Meta_Key_Fold;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Dedicated_Tools {

    const MAP = array(
        'GET /wp/v2/posts'                           => 'wp_list_posts',
        'GET /wp/v2/posts/{id}'                      => 'wp_get_post',
        'POST /wp/v2/posts'                          => 'wp_create_post',
        'WRITE /wp/v2/posts/{id}'                    => 'wp_update_post',
        'DELETE /wp/v2/posts/{id}'                   => 'wp_delete_post',
        'GET /wp/v2/posts/{parent}/revisions'        => 'wp_list_revisions',
        'GET /wp/v2/posts/{parent}/revisions/{id}'   => 'wp_get_revision',
        'DELETE /wp/v2/posts/{parent}/revisions/{id}' => 'wp_delete_revision',
        'GET /wp/v2/pages'                           => 'wp_list_pages',
        'GET /wp/v2/pages/{id}'                      => 'wp_get_page',
        'POST /wp/v2/pages'                          => 'wp_create_page',
        'WRITE /wp/v2/pages/{id}'                    => 'wp_update_page',
        'DELETE /wp/v2/pages/{id}'                   => 'wp_delete_page',
        'GET /wp/v2/pages/{parent}/revisions'        => 'wp_list_revisions',
        'GET /wp/v2/pages/{parent}/revisions/{id}'   => 'wp_get_revision',
        'DELETE /wp/v2/pages/{parent}/revisions/{id}' => 'wp_delete_revision',
        'GET /wp/v2/navigation/{parent}/revisions'   => 'wp_list_revisions',
        'GET /wp/v2/navigation/{parent}/revisions/{id}' => 'wp_get_revision',
        'DELETE /wp/v2/navigation/{parent}/revisions/{id}' => 'wp_delete_revision',
        'GET /wp/v2/posts/{id}/autosaves'            => 'wp_list_revisions',
        'GET /wp/v2/posts/{parent}/autosaves/{id}'   => 'wp_get_revision',
        'GET /wp/v2/pages/{id}/autosaves'            => 'wp_list_revisions',
        'GET /wp/v2/pages/{parent}/autosaves/{id}'   => 'wp_get_revision',
        'GET /wp/v2/blocks/{id}/autosaves'           => 'wp_list_revisions',
        'GET /wp/v2/blocks/{parent}/autosaves/{id}'  => 'wp_get_revision',
        'GET /wp/v2/navigation/{id}/autosaves'       => 'wp_list_revisions',
        'GET /wp/v2/navigation/{parent}/autosaves/{id}' => 'wp_get_revision',
        'GET /wp/v2/menu-items/{id}/autosaves'       => 'wp_list_revisions',
        'GET /wp/v2/menu-items/{parent}/autosaves/{id}' => 'wp_get_revision',
        'GET /wp/v2/media'                           => 'wp_list_media',
        'GET /wp/v2/media/{id}'                      => 'wp_get_media',
        'POST /wp/v2/media'                          => 'wp_upload_media',
        'WRITE /wp/v2/media/{id}'                    => 'wp_update_media',
        'DELETE /wp/v2/media/{id}'                   => 'wp_delete_media',
        'POST /wp/v2/media/{id}/edit'                => 'wp_edit_media_image',
        'POST /wp/v2/media/{id}/post-process'        => 'wp_regenerate_media_sizes',
        'GET /wp/v2/categories'                      => 'wp_list_categories',
        'GET /wp/v2/categories/{id}'                 => 'wp_get_category',
        'POST /wp/v2/categories'                     => 'wp_create_category',
        'WRITE /wp/v2/categories/{id}'               => 'wp_update_category',
        'DELETE /wp/v2/categories/{id}'              => 'wp_delete_category',
        'GET /wp/v2/tags'                            => 'wp_list_tags',
        'GET /wp/v2/tags/{id}'                       => 'wp_get_tag',
        'POST /wp/v2/tags'                           => 'wp_create_tag',
        'WRITE /wp/v2/tags/{id}'                     => 'wp_update_tag',
        'DELETE /wp/v2/tags/{id}'                    => 'wp_delete_tag',
        'GET /wp/v2/comments'                        => 'wp_list_comments',
        'GET /wp/v2/comments/{id}'                   => 'wp_get_comment',
        'POST /wp/v2/comments'                       => 'wp_create_comment',
        'WRITE /wp/v2/comments/{id}'                 => 'wp_update_comment',
        'DELETE /wp/v2/comments/{id}'                => 'wp_delete_comment',
        'GET /wp/v2/users'                           => 'wp_list_users',
        'GET /wp/v2/users/{id}'                      => 'wp_get_user',
        'POST /wp/v2/users'                          => 'wp_create_user',
        'WRITE /wp/v2/users/{id}'                    => 'wp_update_user',
        'DELETE /wp/v2/users/{id}'                   => 'wp_delete_user',
        'GET /wp/v2/users/me'                        => 'wp_get_user',
        'WRITE /wp/v2/users/me'                      => 'wp_update_user',
        'DELETE /wp/v2/users/me'                     => 'wp_delete_user',
        'GET /wp/v2/menus'                           => 'wp_list_menus',
        'GET /wp/v2/menus/{id}'                      => 'wp_get_menu',
        'POST /wp/v2/menus'                          => 'wp_create_menu',
        'WRITE /wp/v2/menus/{id}'                    => 'wp_update_menu',
        'DELETE /wp/v2/menus/{id}'                   => 'wp_delete_menu',
        'GET /wp/v2/menu-items'                      => 'wp_list_menu_items',
        'POST /wp/v2/menu-items'                     => 'wp_create_menu_item',
        'WRITE /wp/v2/menu-items/{id}'               => 'wp_update_menu_item',
        'DELETE /wp/v2/menu-items/{id}'              => 'wp_delete_menu_item',
        'GET /wp/v2/blocks'                          => 'wp_list_blocks',
        'GET /wp/v2/blocks/{id}'                     => 'wp_get_block',
        'POST /wp/v2/blocks'                         => 'wp_create_block',
        'WRITE /wp/v2/blocks/{id}'                   => 'wp_update_block',
        'DELETE /wp/v2/blocks/{id}'                  => 'wp_delete_block',
        'GET /wp/v2/blocks/{parent}/revisions'       => 'wp_list_revisions',
        'GET /wp/v2/blocks/{parent}/revisions/{id}'  => 'wp_get_revision',
        'DELETE /wp/v2/blocks/{parent}/revisions/{id}' => 'wp_delete_revision',
        'GET /wp/v2/templates'                       => 'wp_list_templates',
        'GET /wp/v2/templates/{id}'                  => 'wp_get_template',
        'WRITE /wp/v2/templates/{id}'                => 'wp_update_template',
        'POST /wp/v2/templates'                      => 'wp_update_template',
        'DELETE /wp/v2/templates/{id}'               => 'wp_update_template',
        'GET /wp/v2/template-parts'                  => 'wp_list_templates',
        'GET /wp/v2/template-parts/{id}'             => 'wp_get_template',
        'WRITE /wp/v2/template-parts/{id}'           => 'wp_update_template',
        'POST /wp/v2/template-parts'                 => 'wp_update_template',
        'DELETE /wp/v2/template-parts/{id}'          => 'wp_update_template',
        'GET /wp/v2/global-styles/{id}'              => 'wp_get_global_styles',
        'WRITE /wp/v2/global-styles/{id}'            => 'wp_update_global_styles',
        'GET /wp/v2/widgets'                         => 'wp_list_widgets',
        'GET /wp/v2/widgets/{id}'                    => 'wp_get_widget',
        'POST /wp/v2/widgets'                        => 'wp_create_widget',
        'WRITE /wp/v2/widgets/{id}'                  => 'wp_update_widget',
        'DELETE /wp/v2/widgets/{id}'                 => 'wp_delete_widget',
        'GET /wp/v2/sidebars'                        => 'wp_list_sidebars',
        'WRITE /wp/v2/sidebars/{id}'                 => 'wp_update_widget',
        'GET /wp/v2/widget-types'                    => 'wp_list_widget_types',
        'GET /wp/v2/settings'                        => 'wp_get_site_settings',
        'WRITE /wp/v2/settings'                      => 'wp_update_site_settings',
        'GET /wp/v2/plugins'                         => 'wp_list_plugins',
        'POST /wp/v2/plugins'                        => 'wp_install_plugin',
        'DELETE /wp/v2/plugins/{plugin}'             => 'wp_uninstall_plugin',
        'GET /wp/v2/themes'                          => 'wp_list_themes',
        'GET /wp/v2/search'                          => 'wp_search',
        'GET /wp/v2/types'                           => 'wp_get_post_types',
        'GET /wp/v2/statuses'                        => 'wp_get_post_statuses',
        'GET /wp/v2/taxonomies'                      => 'wp_get_taxonomies',
        'GET /wp/v2/block-types'                     => 'wp_list_block_types',
        'GET /wp/v2/block-types/{namespace}'         => 'wp_list_block_types',
        'GET /wp/v2/block-types/{namespace}/{name}'  => 'wp_list_block_types',
        'GET /wp/v2/templates/lookup'                => 'wp_get_template',
        'GET /wp/v2/template-parts/lookup'           => 'wp_get_template',
        'GET /wp/v2/block-patterns/patterns'         => 'wp_list_patterns',
        'GET /contact-form-7/v1/contact-forms'       => 'wp_cf7_list_forms',
        'POST /contact-form-7/v1/contact-forms'      => 'wp_cf7_create_form',
        'GET /contact-form-7/v1/contact-forms/{id}'  => 'wp_cf7_get_form',
        'WRITE /contact-form-7/v1/contact-forms/{id}' => 'wp_cf7_update_form',
        'DELETE /contact-form-7/v1/contact-forms/{id}' => 'wp_cf7_delete_form',
    );

    const PLUGIN_MAP = array(
        'GET /wc/v3/orders'                          => 'wp_wc_list_orders',
        'POST /wc/v3/orders'                         => 'wp_wc_create_order',
        'GET /wc/v3/orders/{id}'                     => 'wp_wc_get_order',
        'WRITE /wc/v3/orders/{id}'                   => 'wp_wc_update_order',
        'WRITE /wc/v3/orders/batch'                  => 'wp_wc_batch_update_orders',
        'GET /wc/v3/orders/{order_id}/notes'         => 'wp_wc_list_order_notes',
        'GET /wc/v3/orders/{order_id}/notes/{id}'    => 'wp_wc_list_order_notes',
        'POST /wc/v3/orders/{order_id}/notes'        => 'wp_wc_create_order_note',
        'GET /wc/v3/orders/{order_id}/refunds'       => 'wp_wc_list_order_refunds',
        'GET /wc/v3/orders/{order_id}/refunds/{id}'  => 'wp_wc_list_order_refunds',
        'GET /wc/v3/refunds'                         => 'wp_wc_list_order_refunds',
        'GET /wc/v3/customers'                       => 'wp_wc_list_customers',
        'POST /wc/v3/customers'                      => 'wp_wc_create_customer',
        'GET /wc/v3/customers/{id}'                  => 'wp_wc_get_customer',
        'WRITE /wc/v3/customers/{id}'                => 'wp_wc_update_customer',
        'DELETE /wc/v3/customers/{id}'               => 'wp_wc_delete_customer',
        'GET /wc/v3/coupons'                         => 'wp_wc_list_coupons',
        'POST /wc/v3/coupons'                        => 'wp_wc_create_coupon',
        'GET /wc/v3/coupons/{id}'                    => 'wp_wc_get_coupon',
        'WRITE /wc/v3/coupons/{id}'                  => 'wp_wc_update_coupon',
        'DELETE /wc/v3/coupons/{id}'                 => 'wp_wc_delete_coupon',
        'GET /wc/v3/products'                        => 'wp_wc_list_products',
        'POST /wc/v3/products'                       => 'wp_wc_create_product',
        'GET /wc/v3/products/{id}'                   => 'wp_wc_get_product',
        'GET /wc/v3/products/{id}/related'           => 'wp_wc_get_product',
        'GET /wc/v3/products/suggested-products'     => 'wp_wc_list_products',
        'POST /wc/v3/products/{id}/duplicate'        => 'wp_wc_create_product',
        'WRITE /wc/v3/products/{id}'                 => 'wp_wc_update_product',
        'DELETE /wc/v3/products/{id}'                => 'wp_wc_delete_product',
        'WRITE /wc/v3/products/batch'                => 'wp_wc_batch_update_products',
        'GET /wc/v3/products/{product_id}/variations' => 'wp_wc_list_product_variations',
        'GET /wc/v3/variations'                      => 'wp_wc_list_product_variations',
        'POST /wc/v3/products/{product_id}/variations' => 'wp_wc_create_product_variation',
        'POST /wc/v3/products/{product_id}/variations/generate' => 'wp_wc_create_product_variation',
        'GET /wc/v3/products/{product_id}/variations/{id}' => 'wp_wc_get_product_variation',
        'WRITE /wc/v3/products/{product_id}/variations/{id}' => 'wp_wc_update_product_variation',
        'DELETE /wc/v3/products/{product_id}/variations/{id}' => 'wp_wc_delete_product_variation',
        'WRITE /wc/v3/products/{product_id}/variations/batch' => 'wp_wc_batch_update_variations',
        'GET /wc/v3/products/attributes'             => 'wp_wc_list_product_attributes',
        'POST /wc/v3/products/attributes'            => 'wp_wc_create_product_attribute',
        'GET /wc/v3/products/attributes/{id}'        => 'wp_wc_list_product_attributes',
        'DELETE /wc/v3/products/attributes/{id}'     => 'wp_wc_delete_product_attribute',
        'GET /wc/v3/products/attributes/{attribute_id}/terms' => 'wp_swatches_get_attribute',
        'POST /wc/v3/products/attributes/{attribute_id}/terms' => 'wp_swatches_update_terms',
        'WRITE /wc/v3/products/attributes/{attribute_id}/terms/{id}' => 'wp_swatches_update_terms',
        'GET /wc/v3/products/categories'             => 'wp_wc_list_product_categories',
        'GET /wc/v3/products/categories/{id}'        => 'wp_wc_list_product_categories',
        'POST /wc/v3/products/categories'            => 'wp_create_term',
        'WRITE /wc/v3/products/categories/{id}'      => 'wp_update_term',
        'GET /wc/v3/products/tags'                   => 'wp_list_terms',
        'POST /wc/v3/products/tags'                  => 'wp_create_term',
        'GET /wc/v3/products/tags/{id}'              => 'wp_get_term',
        'WRITE /wc/v3/products/tags/{id}'            => 'wp_update_term',
        'GET /wc/v3/products/brands'                 => 'wp_list_terms',
        'POST /wc/v3/products/brands'                => 'wp_create_term',
        'GET /wc/v3/products/brands/{id}'            => 'wp_get_term',
        'WRITE /wc/v3/products/brands/{id}'          => 'wp_update_term',
        'GET /wc/v3/products/reviews'                => 'wp_list_comments',
        'POST /wc/v3/products/reviews'               => 'wp_create_comment',
        'GET /wc/v3/products/reviews/{id}'           => 'wp_get_comment',
        'GET /wc/v2/products/{product_id}/reviews'   => 'wp_list_comments',
        'POST /wc/v2/products/{product_id}/reviews'  => 'wp_create_comment',
        'GET /wc/v2/products/{product_id}/reviews/{id}' => 'wp_get_comment',
        'WRITE /wc/v2/products/{product_id}/reviews/{id}' => 'wp_update_comment',
        'GET /wc/v3/data/currencies/current'         => 'wp_wc_get_store_settings',
        'POST /wc/v3/orders/{id}/actions/send_email' => 'wp_send_email',
        'POST /wc/v3/orders/{id}/actions/send_order_details' => 'wp_send_email',
        'GET /wc/v3/marketplace/subscriptions'       => 'wp_list_plugins',
        'POST /wc/v3/marketplace/subscriptions/activate-plugin' => 'wp_activate_plugin',
        'POST /wc/v3/marketplace/subscriptions/activate' => 'wp_activate_plugin',
        'POST /wc/v3/paypal-buttons/create-order'    => 'wp_wc_update_order',
        'POST /wc/v3/paypal-buttons/cancel-payment'  => 'wp_wc_update_order',
        'POST /wc/v3/paypal-standard/update-shipping' => 'wp_wc_update_order',
        'POST /wc/v3/paypal-webhooks'                => 'wp_wc_update_order',
        'GET /wc/v3/products/shipping_classes'       => 'wp_wc_list_shipping_classes',
        'POST /wc/v3/products/shipping_classes'      => 'wp_wc_create_shipping_class',
        'GET /wc/v3/products/shipping_classes/{id}'  => 'wp_wc_list_shipping_classes',
        'WRITE /wc/v3/products/shipping_classes/{id}' => 'wp_wc_update_shipping_class',
        'DELETE /wc/v3/products/shipping_classes/{id}' => 'wp_wc_delete_shipping_class',
        'GET /wc/v3/shipping/zones'                  => 'wp_wc_list_shipping_zones',
        'POST /wc/v3/shipping/zones'                 => 'wp_wc_create_shipping_zone',
        'GET /wc/v3/shipping/zones/{id}'             => 'wp_wc_list_shipping_zones',
        'WRITE /wc/v3/shipping/zones/{id}'           => 'wp_wc_update_shipping_zone',
        'DELETE /wc/v3/shipping/zones/{id}'          => 'wp_wc_delete_shipping_zone',
        'WRITE /wc/v3/shipping/zones/{id}/locations' => 'wp_wc_update_shipping_zone',
        'GET /wc/v3/shipping/zones/{id}/locations'   => 'wp_wc_list_shipping_zones',
        'GET /wc/v3/shipping/zones/{zone_id}/methods' => 'wp_wc_list_shipping_methods',
        'POST /wc/v3/shipping/zones/{zone_id}/methods' => 'wp_wc_add_shipping_method',
        'GET /wc/v3/shipping/zones/{zone_id}/methods/{instance_id}' => 'wp_wc_list_shipping_methods',
        'WRITE /wc/v3/shipping/zones/{zone_id}/methods/{instance_id}' => 'wp_wc_update_shipping_method',
        'DELETE /wc/v3/shipping/zones/{zone_id}/methods/{instance_id}' => 'wp_wc_delete_shipping_method',
        'GET /wc/v3/taxes'                           => 'wp_wc_list_tax_rates',
        'POST /wc/v3/taxes'                          => 'wp_wc_create_tax_rate',
        'GET /wc/v3/taxes/{id}'                      => 'wp_wc_list_tax_rates',
        'WRITE /wc/v3/taxes/{id}'                    => 'wp_wc_update_tax_rate',
        'DELETE /wc/v3/taxes/{id}'                   => 'wp_wc_delete_tax_rate',
        'GET /wc/v3/taxes/classes'                   => 'wp_wc_list_tax_classes',
        'POST /wc/v3/taxes/classes'                  => 'wp_wc_create_tax_class',
        'GET /wc/v3/taxes/classes/{slug}'            => 'wp_wc_list_tax_classes',
        'DELETE /wc/v3/taxes/classes/{slug}'         => 'wp_wc_delete_tax_class',
        'GET /wc/v3/webhooks'                        => 'wp_wc_list_webhooks',
        'POST /wc/v3/webhooks'                       => 'wp_wc_create_webhook',
        'GET /wc/v3/webhooks/{id}'                   => 'wp_wc_list_webhooks',
        'WRITE /wc/v3/webhooks/{id}'                 => 'wp_wc_update_webhook',
        'DELETE /wc/v3/webhooks/{id}'                => 'wp_wc_delete_webhook',
        'GET /wc/v3/payment_gateways'                => 'wp_wc_list_payment_gateways',
        'GET /wc/v3/payment_gateways/{id}'           => 'wp_wc_list_payment_gateways',
        'WRITE /wc/v3/payment_gateways/{id}'         => 'wp_wc_update_payment_gateway',
        'GET /wc/v3/data/countries'                  => 'wp_wc_list_countries',
        'GET /wc/v3/data/countries/{location}'       => 'wp_wc_list_countries',
        'GET /wc/v3/data/continents'                 => 'wp_wc_list_countries',
        'GET /wc/v3/data/continents/{location}'      => 'wp_wc_list_countries',
        'GET /wc/v3/reports/sales'                   => 'wp_wc_report_sales',
        'GET /wc/v3/reports/top_sellers'             => 'wp_wc_report_top_sellers',
        'GET /wc/v3/reports/orders/totals'           => 'wp_wc_report_orders',
        'GET /wc/v3/reports/products/totals'         => 'wp_wc_report_products',
        'GET /wc/v3/reports/customers/totals'        => 'wp_wc_report_customers',
        'GET /buddypress/v1/activity'                => 'wp_bp_list_activity',
        'GET /buddypress/v1/activity/{id}'           => 'wp_bp_list_activity',
        'POST /buddypress/v1/activity'               => 'wp_bp_create_activity',
        'DELETE /buddypress/v1/activity/{id}'        => 'wp_bp_delete_activity',
        'GET /buddypress/v1/groups'                  => 'wp_bp_list_groups',
        'GET /buddypress/v1/groups/{id}'             => 'wp_bp_get_group',
        'GET /buddypress/v1/groups/me'               => 'wp_bp_list_groups',
        'GET /buddypress/v1/groups/{group_id}/members' => 'wp_bp_list_group_members',
        'GET /buddypress/v1/members'                 => 'wp_bp_list_members',
        'GET /buddypress/v1/members/{id}'            => 'wp_bp_get_member',
        'GET /buddypress/v1/members/me'              => 'wp_bp_get_member',
        'POST /buddypress/v1/members'                => 'wp_create_user',
        'WRITE /buddypress/v1/members/{id}'          => 'wp_update_user',
        'DELETE /buddypress/v1/members/{id}'         => 'wp_delete_user',
        'WRITE /buddypress/v1/members/me'            => 'wp_update_user',
        'DELETE /buddypress/v1/members/me'           => 'wp_delete_user',
        'GET /buddypress/v1/xprofile/{field_id}/data/{user_id}' => 'wp_bp_get_member',
        'GET /buddypress/v1/messages'                => 'wp_bp_list_message_threads',
        'GET /buddypress/v1/messages/{id}'           => 'wp_bp_get_message_thread',
        'GET /tribe/events/v1/events'                => 'wp_tec_list_events',
        'POST /tribe/events/v1/events'               => 'wp_tec_create_event',
        'GET /tribe/events/v1/events/{id}'           => 'wp_tec_get_event',
        'WRITE /tribe/events/v1/events/{id}'         => 'wp_tec_update_event',
        'DELETE /tribe/events/v1/events/{id}'        => 'wp_tec_delete_event',
        'GET /tribe/events/v1/venues'                => 'wp_tec_list_venues',
        'POST /tribe/events/v1/venues'               => 'wp_tec_create_venue',
        'GET /tribe/events/v1/venues/{id}'           => 'wp_tec_get_venue',
        'GET /tribe/events/v1/organizers'            => 'wp_tec_list_organizers',
        'POST /tribe/events/v1/organizers'           => 'wp_tec_create_organizer',
        'GET /tribe/events/v1/organizers/{id}'       => 'wp_tec_list_organizers',
        'GET /tribe/events/v1/categories'            => 'wp_list_terms',
        'POST /tribe/events/v1/categories'           => 'wp_create_term',
        'GET /tribe/events/v1/categories/{id}'       => 'wp_get_term',
        'WRITE /tribe/events/v1/categories/{id}'     => 'wp_update_term',
        'DELETE /tribe/events/v1/categories/{id}'    => 'wp_delete_term',
        'GET /tribe/events/v1/tags'                  => 'wp_list_tags',
        'POST /tribe/events/v1/tags'                 => 'wp_create_tag',
        'GET /tribe/events/v1/tags/{id}'             => 'wp_get_tag',
        'WRITE /tribe/events/v1/tags/{id}'           => 'wp_update_tag',
        'DELETE /tribe/events/v1/tags/{id}'          => 'wp_delete_tag',
        'GET /redirection/v1/redirect'               => 'wp_redirection_list_redirects',
        'WRITE /redirection/v1/redirect'             => 'wp_redirection_create_redirect',
        'WRITE /redirection/v1/redirect/{id}'        => 'wp_redirection_update_redirect',
        'GET /redirection/v1/group'                  => 'wp_redirection_list_groups',
        'WRITE /redirection/v1/group'                => 'wp_redirection_list_groups',
        'GET /redirection/v1/group/dropdown'         => 'wp_redirection_list_groups',
        'GET /redirection/v1/404'                    => 'wp_redirection_list_404s',
        'WRITE /redirection/v1/bulk/group/{bulk}'    => 'wp_redirection_list_groups',
        'WRITE /redirection/v1/bulk/404/{bulk}'      => 'wp_redirection_list_404s',
        'GET /redirection/v1/setting'                => 'wp_redirection_list_groups',
        'WRITE /redirection/v1/setting'              => 'wp_redirection_list_groups',
        'WRITE /redirection/v1/plugin/delete'        => 'wp_uninstall_plugin',
        'WRITE /redirection/v1/import/file/{group_id}' => 'wp_redirection_create_redirect',
        'GET /redirection/v1/export/{module}/{format}' => 'wp_redirection_list_redirects',
        'GET /redirection/v1/export/redirect'        => 'wp_redirection_list_redirects',
        'GET /redirection/v1/export/group/{format}'  => 'wp_redirection_list_groups',
        'GET /redirection/v1/export/404/{format}'    => 'wp_redirection_list_404s',
        'GET /seopress/v1/posts/{id}/content-analysis' => 'wp_seopress_get_content_analysis',
        'POST /seopress/v1/posts/{id}/content-analysis/analyze' => 'wp_seopress_get_content_analysis',
        'POST /seopress/v1/content-analysis'         => 'wp_seopress_get_content_analysis',
        'GET /seopress/v1/posts/{id}/page-preview'   => 'wp_seopress_get_content_analysis',
        'POST /seopress/v1/posts/{id}/page-preview/analyze' => 'wp_seopress_get_content_analysis',
        'GET /seopress/v1/posts/{id}'                => 'wp_seopress_get_post_seo',
        'GET /seopress/v1/posts/by-url'              => 'wp_seopress_get_post_seo',
        'GET /seopress/v1/terms/{id}'                => 'wp_seopress_get_term_seo',
        'GET /seopress/v1/posts/{id}/title-description-metas' => 'wp_seopress_get_post_seo',
        'GET /seopress/v1/posts/{id}/target-keywords' => 'wp_seopress_get_post_seo',
        'GET /seopress/v1/posts/{id}/meta-robot-settings' => 'wp_seopress_get_post_seo',
        'GET /seopress/v1/posts/{id}/social-settings' => 'wp_seopress_get_post_seo',
        'GET /seopress/v1/posts/{id}/redirection-settings' => 'wp_seopress_get_post_seo',
        'GET /seopress/v1/posts/{id}/redirection-test' => 'wp_seopress_get_post_seo',
        'GET /aioseo/v1/post'                        => 'wp_aioseo_get_post_seo',
        'POST /aioseo/v1/post'                       => 'wp_aioseo_update_post_seo',
        'POST /aioseo/v1/posts-list/load-details-column' => 'wp_aioseo_get_post_seo',
        'POST /aioseo/v1/posts-list/update-details-column' => 'wp_aioseo_update_post_seo',
        'POST /aioseo/v1/keyphrases'                 => 'wp_aioseo_update_post_seo',
        'POST /aioseo/v1/truseo/posts/{postId}'      => 'wp_aioseo_update_post_seo',
        'POST /aioseo/v1/plugins/deactivate'         => 'wp_deactivate_plugin',
        'POST /aioseo/v1/plugins/install'            => 'wp_install_plugin',
        'POST /aioseo/v1/plugins/upgrade'            => 'wp_update_plugin',
        'POST /aioseo/v1/sitemap/deactivate-conflicting-plugins' => 'wp_deactivate_plugin',
        'POST /aioseo/v1/email-debug-info'           => 'wp_send_email',
        'POST /aioseo/v1/seo-alerts/test-email'      => 'wp_send_email',
        'POST /aioseo/v1/email-summary/send'         => 'wp_send_email',
        'POST /aioseo/v1/search-statistics/sitemap/delete' => 'wp_gsc_delete_sitemap',
        'POST /aioseo/v1/ai-agents/install-mcp-adapter' => 'wp_install_plugin',
        'POST /aioseo/v1/connect-pro'                => 'wp_install_plugin',
        'POST /aioseo/v1/settings/import'            => 'wp_aioseo_update_search_appearance',
        'POST /aioseo/v1/settings/import/{siteId}'   => 'wp_aioseo_update_search_appearance',
        'GET /aioseo/v1/ai/image-generator'          => 'wp_list_media',
        'POST /aioseo/v1/ai/image-generator'         => 'wp_upload_media',
        'DELETE /aioseo/v1/ai/image-generator'       => 'wp_delete_media',
        'PUT /seopress/v1/posts/{id}/title-description-metas' => 'wp_seopress_update_post_title_desc',
        'PUT /seopress/v1/posts/{id}/meta-robot-settings' => 'wp_seopress_update_post_robots',
        'PUT /seopress/v1/posts/{id}/social-settings' => 'wp_seopress_update_post_social',
        'PUT /seopress/v1/posts/{id}/target-keywords' => 'wp_seopress_update_post_keywords',
        'GET /rankmath/v1/gethead'                   => 'wp_rm_get_head',
        'WRITE /rankmath/v1/updatesettings'          => 'wp_rm_update_settings',
        'GET /yoast/v1/get_head'                     => 'wp_yoast_get_head',
        'GET /yoast/v1/bulk_editor/posts'            => 'wp_yoast_get_post_seo',
        'POST /yoast/v1/bulk_editor/update_search'   => 'wp_yoast_update_post_seo',
        'POST /yoast/v1/bulk_editor/update_social'   => 'wp_yoast_update_post_seo',
        'GET /yoast/v1/meta/search'                  => 'wp_get_post_meta',
        'POST /divi/v1/global-data/global-colors'    => 'wp_divi_update_global_colors',
        'POST /divi/v1/global-data/global-fonts'     => 'wp_divi_update_global_fonts',
        'POST /divi/v1/global-data/global-variables' => 'wp_divi_update_global_variables',
        'POST /divi/v1/global-data/global-preset/sync' => 'wp_divi_update_preset',
        'GET /divi/v1/page-manager' => 'wp_list_pages',
        'GET /divi/v1/page-manager/search' => 'wp_list_pages',
        'GET /divi/v1/ai-agent/context-posts' => 'wp_list_pages',
        'GET /divi/v1/page-manager/show' => 'wp_get_page',
        'POST /divi/v1/page-manager/create' => 'wp_create_page',
        'POST /divi/v1/page-manager/duplicate' => 'wp_duplicate_post',
        'POST /divi/v1/page-manager/trash' => 'wp_delete_page',
        'POST /divi/v1/page-manager/update' => 'wp_update_page',
        'POST /divi/v1/page-manager/update-status' => 'wp_update_page',
        'POST /divi/v1/menu-manager/create' => 'wp_create_menu',
        'POST /divi/v1/menu-manager/delete' => 'wp_delete_menu',
        'POST /divi/v1/menu-manager/assign-location' => 'wp_update_menu',
        'POST /divi/v1/menu-manager/unassign-location' => 'wp_update_menu',
        'POST /divi/v1/menu-manager/resolve' => 'wp_list_menus',
        'POST /divi/v1/menu-manager/items/batch-create' => 'wp_create_menu_item',
        'POST /divi/v1/menu-manager/items/batch-delete' => 'wp_delete_menu_item',
        'POST /divi/v1/menu-manager/items/reorder' => 'wp_reorder_menu_items',
        'POST /divi/v1/menu-manager/items/list' => 'wp_list_menu_items',
        'GET /divi/v1/media-library/item' => 'wp_get_media',
        'GET /divi/v1/media-library/search' => 'wp_list_media',
        'POST /divi/v1/media-library/sideload-from-url' => 'wp_upload_media_from_url',
        'POST /divi/v1/divi-library/upload-image' => 'wp_upload_media_from_url',
        'POST /divi/v1/ai-agent/import-to-media-library' => 'wp_upload_media',
        'POST /divi/v1/ai-agent/prepare-icon-font' => 'wp_upload_media',
        'POST /divi/v1/ai-agent/upload-icon' => 'wp_upload_media',
        'GET /divi/v1/option-data/conditions/post-meta-fields' => 'wp_get_post_meta',
        'POST /divi/v1/divi-library/item' => 'wp_get_page_layout',
        'POST /divi/v1/portability/export' => 'wp_get_page_layout',
        'POST /divi/v1/divi-library/load' => 'wp_get_page_layout',
        'POST /divi/v1/outside-vb/export-layout' => 'wp_get_page_layout',
        'POST /divi/v1/divi-library/save' => 'wp_update_page_layout',
        'POST /divi/v1/outside-vb/theme-builder/upsert-layout' => 'wp_update_page_layout',
        'POST /divi/v1/outside-vb/posts/set-layout' => 'wp_update_page_layout',
        'POST /divi/v1/sync-to-server' => 'wp_update_page_layout',
        'POST /divi/v1/divi-library/update-item' => 'wp_update_post',
        'POST /divi/v1/divi-library/create-item' => 'wp_divi_update_global_colors',
        'POST /divi/v1/portability/import' => 'wp_divi_update_global_colors',
        'POST /divi/v1/outside-vb/theme-builder/list-templates' => 'wp_divi_list_theme_builder',
        'POST /divi/v1/outside-vb/theme-options/get' => 'wp_divi_get_design_data',
        'POST /divi/v1/outside-vb/theme-options/update' => 'wp_divi_update_global_fonts',
        'POST /divi/v1/outside-vb/custom-code/get' => 'wp_get_custom_css',
        'GET /google-site-kit/v1/core/modules/data/list' => 'wp_sitekit_get_status',
        'GET /google-site-kit/v1/core/site/data/connection' => 'wp_sitekit_get_status',
        'WRITE /google-site-kit/v1/core/site/data/consent-api-activate' => 'wp_activate_plugin',
        'GET /google-site-kit/v1/core/site/data/email-reporting-eligible-subscribers' => 'wp_list_users',
        'GET /google-site-kit/v1/core/site/data/email-reporting-subscribed-users' => 'wp_list_users',
        'WRITE /google-site-kit/v1/core/site/data/email-reporting-invite-user' => 'wp_send_email',
        'WRITE /google-site-kit/v1/core/site/data/reset' => 'wp_clear_cache',
        'WRITE /google-site-kit/v1/core/site/data/reset-persistent' => 'wp_clear_cache',
        'WRITE /element-pack/v1/modules'             => 'wp_update_elementor_addon_modules',
        'GET /element-pack/v1/modules'               => 'wp_get_elementor_addon_modules',
        'GET /element-pack/v1/other-plugins'         => 'wp_list_plugins',
        'POST /element-pack/v1/other-plugins/install' => 'wp_install_plugin',
        'POST /element-pack/v1/other-plugins/activate' => 'wp_activate_plugin',
        'POST /contact-form-7/v1/contact-forms/{id}/feedback' => 'wp_send_email',
        'GET /pll/v1/settings'                       => 'wp_polylang_get_settings',
        'WRITE /pll/v1/settings'                     => 'wp_polylang_update_settings',
        'GET /pll/v1/languages'                      => 'wp_polylang_get_settings',
        'POST /pll/v1/languages'                     => 'wp_polylang_add_language',
        'GET /pll/v1/languages/{term_id}'            => 'wp_polylang_get_settings',
        'GET /pll/v1/languages/{slug}'               => 'wp_polylang_get_settings',
        'WRITE /pll/v1/languages/{term_id}'          => 'wp_polylang_update_language',
        'DELETE /pll/v1/languages/{term_id}'         => 'wp_polylang_delete_language',
        'GET /givewp/v3/campaigns'                   => 'wp_givewp_list_campaigns',
        'POST /givewp/v3/campaigns'                  => 'wp_givewp_create_campaign',
        'GET /givewp/v3/campaigns/list-table'        => 'wp_givewp_list_campaigns',
        'GET /givewp/v3/campaigns/list-table/count'  => 'wp_givewp_list_campaigns',
        'GET /givewp/v3/campaigns/{id}'              => 'wp_givewp_get_campaign',
        'WRITE /givewp/v3/campaigns/{id}'            => 'wp_givewp_update_campaign',
        'GET /givewp/v3/campaigns/{id}/statistics'   => 'wp_givewp_get_campaign',
        'WRITE /givewp/v3/campaigns/{id}/merge'      => 'wp_givewp_merge_campaigns',
        'GET /givewp/v3/donations'                   => 'wp_givewp_list_donations',
        'GET /givewp/v3/donations/{id}'              => 'wp_givewp_get_donation',
        'WRITE /givewp/v3/donations/{id}'            => 'wp_givewp_update_donation',
        'WRITE /givewp/v3/donations/{id}/refund'     => 'wp_givewp_refund_donation',
        'GET /givewp/v3/donors'                      => 'wp_givewp_list_donors',
        'GET /givewp/v3/donors/{id}'                 => 'wp_givewp_get_donor',
        'WRITE /givewp/v3/donors/{id}'               => 'wp_givewp_update_donor',
        'GET /givewp/v3/donors/{id}/statistics'      => 'wp_givewp_get_donor',
        'GET /givewp/v3/subscriptions'               => 'wp_givewp_list_subscriptions',
        'GET /givewp/v3/subscriptions/{id}'          => 'wp_givewp_list_subscriptions',
        'WRITE /givewp/v3/subscriptions/{id}/cancel' => 'wp_givewp_cancel_subscription',
        'GET /givewp/v3/forms'                       => 'wp_givewp_list_forms',
        'GET /givewp/v3/donations/{id}/notes'        => 'wp_givewp_list_notes',
        'POST /givewp/v3/donations/{id}/notes'       => 'wp_givewp_add_note',
        'GET /givewp/v3/donations/{id}/notes/{id}'   => 'wp_givewp_list_notes',
        'WRITE /givewp/v3/donations/{id}/notes/{id}' => 'wp_givewp_update_note',
        'DELETE /givewp/v3/donations/{id}/notes/{id}' => 'wp_givewp_delete_note',
        'GET /givewp/v3/donors/{id}/notes'           => 'wp_givewp_list_notes',
        'POST /givewp/v3/donors/{id}/notes'          => 'wp_givewp_add_note',
        'GET /givewp/v3/donors/{id}/notes/{id}'      => 'wp_givewp_list_notes',
        'WRITE /givewp/v3/donors/{id}/notes/{id}'    => 'wp_givewp_update_note',
        'DELETE /givewp/v3/donors/{id}/notes/{id}'   => 'wp_givewp_delete_note',
        'GET /givewp/v3/subscriptions/{id}/notes'    => 'wp_givewp_list_notes',
        'POST /givewp/v3/subscriptions/{id}/notes'   => 'wp_givewp_add_note',
        'GET /givewp/v3/subscriptions/{id}/notes/{id}' => 'wp_givewp_list_notes',
        'WRITE /givewp/v3/subscriptions/{id}/notes/{id}' => 'wp_givewp_update_note',
        'DELETE /givewp/v3/subscriptions/{id}/notes/{id}' => 'wp_givewp_delete_note',
        'GET /jet-engine/v2/get-post-types' => 'wp_jetengine_list_definitions',
        'GET /jet-engine/v2/get-post-type/{id}' => 'wp_jetengine_get_definition',
        'POST /jet-engine/v2/add-post-type' => 'wp_jetengine_create_definition',
        'POST /jet-engine/v2/edit-post-type/{id}' => 'wp_jetengine_update_definition',
        'DELETE /jet-engine/v2/delete-post-type/{id}' => 'wp_jetengine_delete_definition',
        'GET /jet-engine/v2/get-taxonomies' => 'wp_jetengine_list_definitions',
        'GET /jet-engine/v2/get-taxonomy/{id}' => 'wp_jetengine_get_definition',
        'POST /jet-engine/v2/add-taxonomy' => 'wp_jetengine_create_definition',
        'POST /jet-engine/v2/edit-taxonomy/{id}' => 'wp_jetengine_update_definition',
        'DELETE /jet-engine/v2/delete-taxonomy/{id}' => 'wp_jetengine_delete_definition',
        'GET /jet-engine/v2/get-meta-boxes' => 'wp_jetengine_list_definitions',
        'GET /jet-engine/v2/get-meta-box/{id}' => 'wp_jetengine_get_definition',
        'POST /jet-engine/v2/add-meta-box' => 'wp_jetengine_create_definition',
        'POST /jet-engine/v2/edit-meta-box/{id}' => 'wp_jetengine_update_definition',
        'DELETE /jet-engine/v2/delete-meta-box/{id}' => 'wp_jetengine_delete_definition',
        'GET /jet-engine/v2/get-options-pages' => 'wp_jetengine_list_definitions',
        'GET /jet-engine/v2/get-options-page/{id}' => 'wp_jetengine_get_definition',
        'POST /jet-engine/v2/add-options-page' => 'wp_jetengine_create_definition',
        'POST /jet-engine/v2/edit-options-page/{id}' => 'wp_jetengine_update_definition',
        'DELETE /jet-engine/v2/delete-options-page/{id}' => 'wp_jetengine_delete_definition',
        'GET /jet-engine/v2/get-relations' => 'wp_jetengine_list_definitions',
        'GET /jet-engine/v2/get-relation/{id}' => 'wp_jetengine_get_definition',
        'POST /jet-engine/v2/add-relation' => 'wp_jetengine_create_definition',
        'POST /jet-engine/v2/edit-relation/{id}' => 'wp_jetengine_update_definition',
        'DELETE /jet-engine/v2/delete-relation/{id}' => 'wp_jetengine_delete_definition',
        'GET /jet-engine/v2/get-queries' => 'wp_jetengine_list_definitions',
        'GET /jet-engine/v2/get-query/{id}' => 'wp_jetengine_get_definition',
        'POST /jet-engine/v2/add-query' => 'wp_jetengine_create_definition',
        'POST /jet-engine/v2/edit-query/{id}' => 'wp_jetengine_update_definition',
        'DELETE /jet-engine/v2/delete-query/{id}' => 'wp_jetengine_delete_definition',
        'GET /jet-engine/v2/get-content-types' => 'wp_jetengine_list_definitions',
        'GET /jet-engine/v2/get-content-type/{id}' => 'wp_jetengine_get_definition',
        'POST /jet-engine/v2/add-content-type' => 'wp_jetengine_create_definition',
        'POST /jet-engine/v2/edit-content-type/{id}' => 'wp_jetengine_update_definition',
        'DELETE /jet-engine/v2/delete-content-type/{id}' => 'wp_jetengine_delete_definition',
        'GET /jet-engine/v2/get-admin-pages' => 'wp_jetengine_list_definitions',
        'GET /jet-engine/v2/get-admin-page/{id}' => 'wp_jetengine_get_definition',
        'POST /jet-engine/v2/add-admin-page' => 'wp_jetengine_create_definition',
        'POST /jet-engine/v2/edit-admin-page/{id}' => 'wp_jetengine_update_definition',
        'DELETE /jet-engine/v2/delete-admin-page/{id}' => 'wp_jetengine_delete_definition',
        'GET /jet-engine/v2/get-built-in-post-type/{post_type}' => 'wp_jetengine_get_definition',
        'POST /jet-engine/v2/edit-built-in-post-type/{post_type}' => 'wp_jetengine_update_definition',
        'DELETE /jet-engine/v2/reset-built-in-post-type/{post_type}' => 'wp_jetengine_delete_definition',
        'GET /jet-engine/v2/get-built-in-tax/{tax}' => 'wp_jetengine_get_definition',
        'POST /jet-engine/v2/edit-built-in-tax/{tax}' => 'wp_jetengine_update_definition',
        'DELETE /jet-engine/v2/reset-built-in-tax/{tax}' => 'wp_jetengine_delete_definition',
        'POST /jet-engine/v2/copy-post-type/{id}' => 'wp_jetengine_create_definition',
        'POST /jet-engine/v2/copy-taxonomy/{id}' => 'wp_jetengine_create_definition',
        'GET /jet-engine/v2/get-content-type-fields' => 'wp_jetengine_get_definition',
        'GET /jet-engine/v2/search-glossary-fields' => 'wp_jetengine_get_definition',
    );

    const PLUGIN_MIRRORS = array(
        '/wc/v1/' => '/wc/v3/',
        '/wc/v2/' => '/wc/v3/',
    );

    const PLUGIN_UNHINTED = array(
        'GET /wc/v3/variations',
        'GET /wc/v3/refunds',
        'GET /wc/v3/orders/{order_id}/refunds/{id}',
        'GET /wc/v3/orders/{order_id}/notes/{id}',
        'GET /buddypress/v1/activity/{id}',
        'GET /tribe/events/v1/organizers/{id}',
        'GET /wc/v3/products/suggested-products',
        'GET /wc/v3/data/continents',
        'GET /wc/v3/data/continents/{location}',
        'POST /wc/v3/products/{id}/duplicate',
        'POST /wc/v3/products/{product_id}/variations/generate',
        'GET /buddypress/v1/members/me',
        'GET /buddypress/v1/groups/me',
        'POST /aioseo/v1/posts-list/load-details-column',
        'POST /seopress/v1/posts/{id}/content-analysis/analyze',
        'POST /seopress/v1/content-analysis',
        'POST /aioseo/v1/plugins/deactivate',
        'POST /aioseo/v1/plugins/install',
        'POST /aioseo/v1/plugins/upgrade',
        'POST /aioseo/v1/sitemap/deactivate-conflicting-plugins',
        self::AIOSEO_WIZARD,
        self::AIOSEO_RESET,
        self::AIOSEO_IMPORT,
        self::AIOSEO_TASK,
        self::AIOSEO_EXPORT,
        self::AIOSEO_EXPORT_CONTENT,
        'GET /wc/v3/products/reviews',
        'POST /wc/v3/products/reviews',
        'GET /wc/v3/products/reviews/{id}',
        'GET /wc/v2/products/{product_id}/reviews',
        'POST /wc/v2/products/{product_id}/reviews',
        'GET /wc/v2/products/{product_id}/reviews/{id}',
        'WRITE /wc/v2/products/{product_id}/reviews/{id}',
        'POST /wc/v3/orders/{id}/actions/send_email',
        'POST /wc/v3/orders/{id}/actions/send_order_details',
        'GET /wc/v3/marketplace/subscriptions',
        'POST /wc/v3/marketplace/subscriptions/activate-plugin',
        'POST /wc/v3/marketplace/subscriptions/activate',
        'POST /wc/v3/paypal-buttons/create-order',
        'POST /wc/v3/paypal-buttons/cancel-payment',
        'POST /wc/v3/paypal-standard/update-shipping',
        'POST /wc/v3/paypal-webhooks',
        'POST /buddypress/v1/members',
        'WRITE /buddypress/v1/members/{id}',
        'DELETE /buddypress/v1/members/{id}',
        'WRITE /buddypress/v1/members/me',
        'DELETE /buddypress/v1/members/me',
        'GET /buddypress/v1/xprofile/{field_id}/data/{user_id}',
        'WRITE /redirection/v1/group',
        'WRITE /redirection/v1/bulk/group/{bulk}',
        'WRITE /redirection/v1/bulk/404/{bulk}',
        'GET /redirection/v1/setting',
        'WRITE /redirection/v1/setting',
        'WRITE /redirection/v1/plugin/delete',
        'WRITE /redirection/v1/import/file/{group_id}',
        'GET /redirection/v1/export/{module}/{format}',
        'GET /redirection/v1/export/redirect',
        'GET /redirection/v1/export/group/{format}',
        'GET /redirection/v1/export/404/{format}',
        'GET /seopress/v1/posts/{id}/page-preview',
        'POST /seopress/v1/posts/{id}/page-preview/analyze',
        'GET /seopress/v1/posts/{id}/redirection-test',
        'POST /aioseo/v1/email-debug-info',
        'POST /aioseo/v1/seo-alerts/test-email',
        'POST /aioseo/v1/email-summary/send',
        'POST /aioseo/v1/search-statistics/sitemap/delete',
        'POST /aioseo/v1/ai-agents/install-mcp-adapter',
        'POST /aioseo/v1/connect-pro',
        'POST /aioseo/v1/settings/import',
        'POST /aioseo/v1/settings/import/{siteId}',
        'GET /aioseo/v1/ai/image-generator',
        'POST /aioseo/v1/ai/image-generator',
        'DELETE /aioseo/v1/ai/image-generator',
        'GET /yoast/v1/bulk_editor/posts',
        'POST /yoast/v1/bulk_editor/update_search',
        'POST /yoast/v1/bulk_editor/update_social',
        'WRITE /google-site-kit/v1/core/site/data/consent-api-activate',
        'GET /google-site-kit/v1/core/site/data/email-reporting-eligible-subscribers',
        'GET /google-site-kit/v1/core/site/data/email-reporting-subscribed-users',
        'WRITE /google-site-kit/v1/core/site/data/email-reporting-invite-user',
        'WRITE /google-site-kit/v1/core/site/data/reset',
        'WRITE /google-site-kit/v1/core/site/data/reset-persistent',
        'GET /element-pack/v1/other-plugins',
        'POST /element-pack/v1/other-plugins/install',
        'POST /element-pack/v1/other-plugins/activate',
        'POST /contact-form-7/v1/contact-forms/{id}/feedback',
        'GET /givewp/v3/campaigns/list-table',
        'GET /givewp/v3/campaigns/list-table/count',
        'GET /divi/v1/page-manager',
        'GET /divi/v1/page-manager/search',
        'GET /divi/v1/ai-agent/context-posts',
        'GET /divi/v1/page-manager/show',
        'POST /divi/v1/page-manager/create',
        'POST /divi/v1/page-manager/duplicate',
        'POST /divi/v1/page-manager/trash',
        'POST /divi/v1/page-manager/update',
        'POST /divi/v1/page-manager/update-status',
        'POST /divi/v1/menu-manager/create',
        'POST /divi/v1/menu-manager/delete',
        'POST /divi/v1/menu-manager/assign-location',
        'POST /divi/v1/menu-manager/unassign-location',
        'POST /divi/v1/menu-manager/resolve',
        'POST /divi/v1/menu-manager/items/batch-create',
        'POST /divi/v1/menu-manager/items/batch-delete',
        'POST /divi/v1/menu-manager/items/reorder',
        'POST /divi/v1/menu-manager/items/list',
        'GET /divi/v1/media-library/item',
        'GET /divi/v1/media-library/search',
        'POST /divi/v1/media-library/sideload-from-url',
        'POST /divi/v1/divi-library/upload-image',
        'POST /divi/v1/ai-agent/import-to-media-library',
        'POST /divi/v1/ai-agent/prepare-icon-font',
        'POST /divi/v1/ai-agent/upload-icon',
        'GET /divi/v1/option-data/conditions/post-meta-fields',
        'POST /divi/v1/divi-library/item',
        'POST /divi/v1/portability/export',
        'POST /divi/v1/divi-library/load',
        'POST /divi/v1/outside-vb/export-layout',
        'POST /divi/v1/divi-library/save',
        'POST /divi/v1/outside-vb/theme-builder/upsert-layout',
        'POST /divi/v1/outside-vb/posts/set-layout',
        'POST /divi/v1/sync-to-server',
        'POST /divi/v1/divi-library/update-item',
        'POST /divi/v1/divi-library/create-item',
        'POST /divi/v1/portability/import',
        'POST /divi/v1/outside-vb/theme-builder/list-templates',
        'POST /divi/v1/outside-vb/theme-options/get',
        'POST /divi/v1/outside-vb/theme-options/update',
        'POST /divi/v1/outside-vb/custom-code/get',
    );

    const PLUGIN_ALSO_TOOLS = array(
        'POST /wc/v3/products/{id}/duplicate' => array( 'wp_wc_create_product_variation' ),
        'POST /aioseo/v1/plugins/install'     => array( 'wp_activate_plugin' ),
        'POST /aioseo/v1/ai-agents/install-mcp-adapter' => array( 'wp_activate_plugin' ),
        'POST /aioseo/v1/connect-pro'         => array( 'wp_activate_plugin' ),
        'POST /aioseo/v1/settings/import'     => array( 'wp_aioseo_update_post_seo' ),
        'POST /aioseo/v1/settings/import/{siteId}' => array( 'wp_aioseo_update_post_seo' ),
        'POST /wc/v2/products/{product_id}/reviews' => array( 'wp_approve_comment' ),
        'WRITE /wc/v2/products/{product_id}/reviews/{id}' => array( 'wp_approve_comment' ),
        'POST /wc/v3/orders/{id}/actions/send_email' => array( 'wp_wc_create_order_note' ),
        'POST /wc/v3/orders/{id}/actions/send_order_details' => array( 'wp_wc_create_order_note' ),
        'GET /wc/v3/marketplace/subscriptions' => array( 'wp_list_themes', 'wp_list_plugin_updates' ),
        'POST /wc/v3/marketplace/subscriptions/activate' => array( 'wp_switch_theme' ),
        'POST /wc/v3/paypal-webhooks'         => array( 'wp_wc_create_order_note' ),
        'GET /wc/v3/products/categories'      => array( 'wp_list_terms' ),
        'GET /wc/v3/products/categories/{id}' => array( 'wp_get_term' ),
        'WRITE /redirection/v1/redirect'      => array( 'wp_redirection_list_redirects' ),
        'WRITE /redirection/v1/bulk/redirect/{bulk}' => array( 'wp_redirection_list_redirects' ),
        'WRITE /redirection/v1/plugin/delete' => array( 'wp_deactivate_plugin', 'wp_redirection_delete_redirects' ),
        'WRITE /redirection/v1/import/file/{group_id}' => array( 'wp_redirection_update_redirect' ),
        'GET /divi/v1/page-manager' => array( 'wp_list_posts', 'wp_list_cpt_items' ),
        'GET /divi/v1/page-manager/search' => array( 'wp_list_posts', 'wp_list_cpt_items' ),
        'GET /divi/v1/ai-agent/context-posts' => array( 'wp_list_posts', 'wp_list_cpt_items' ),
        'GET /divi/v1/page-manager/show' => array( 'wp_get_post', 'wp_get_cpt_item' ),
        'POST /divi/v1/page-manager/create' => array( 'wp_create_post', 'wp_create_cpt_item' ),
        'POST /divi/v1/page-manager/trash' => array( 'wp_delete_post', 'wp_delete_cpt_item' ),
        'POST /divi/v1/page-manager/update' => array( 'wp_update_post', 'wp_update_cpt_item' ),
        'POST /divi/v1/page-manager/update-status' => array( 'wp_update_post', 'wp_update_cpt_item' ),
        'POST /divi/v1/menu-manager/assign-location' => array( 'wp_list_menus' ),
        'POST /divi/v1/menu-manager/unassign-location' => array( 'wp_list_menus' ),
        'POST /divi/v1/divi-library/upload-image' => array( 'wp_update_post', 'wp_update_page', 'wp_update_cpt_item' ),
        'POST /divi/v1/divi-library/item' => array( 'wp_divi_get_design_data' ),
        'POST /divi/v1/portability/export' => array( 'wp_divi_get_design_data' ),
        'POST /divi/v1/sync-to-server' => array( 'wp_update_page', 'wp_update_post', 'wp_update_cpt_item' ),
        'POST /divi/v1/divi-library/update-item' => array( 'wp_update_page', 'wp_update_cpt_item' ),
        'POST /divi/v1/divi-library/create-item' => array( 'wp_divi_update_global_variables', 'wp_divi_update_preset', 'wp_upload_media' ),
        'POST /divi/v1/portability/import' => array( 'wp_divi_update_global_fonts', 'wp_divi_update_global_variables', 'wp_divi_update_preset', 'wp_upload_media' ),
        'POST /divi/v1/outside-vb/theme-options/update' => array( 'wp_divi_update_global_colors' ),
    );

    const PLUGIN_ANALYTICS_ROUTE = '#^/wc-analytics/((?:orders|products|variations|coupons|taxes|settings|data/countries)(?:/.*)?)$#';

    const PLUGIN_SLUG_ROUTE = '#^(/tribe/events/v1/[a-z]+)/by-slug/\{\}$#';

    const STORE_SETTINGS_READ = array(
        'general'  => 'wp_wc_get_store_settings',
        'tax'      => 'wp_wc_get_store_settings',
        'shipping' => 'wp_wc_get_store_settings',
    );

    const STORE_SETTINGS_WRITE = array(
        'general'  => 'wp_wc_update_store_settings',
        'tax'      => 'wp_wc_update_store_settings',
        'shipping' => 'wp_wc_update_store_settings',
    );

    const PLUGIN_CAPTURE_TOOLS = array(
        'WRITE /redirection/v1/bulk/redirect/{bulk}' => array(
            'bulk',
            array(
                'enable'  => 'wp_redirection_update_redirect',
                'disable' => 'wp_redirection_update_redirect',
                'delete'  => 'wp_redirection_delete_redirects',
            ),
        ),
        'WRITE /redirection/v1/bulk/group/{bulk}'    => array(
            'bulk',
            array(
                'enable'  => 'wp_redirection_update_redirect',
                'disable' => 'wp_redirection_update_redirect',
                'delete'  => 'wp_redirection_delete_redirects',
            ),
        ),
        'GET /wc/v3/settings/{group_id}'             => array( 'group_id', self::STORE_SETTINGS_READ ),
        'GET /wc/v3/settings/{group_id}/{id}'        => array( 'group_id', self::STORE_SETTINGS_READ ),
        'WRITE /wc/v3/settings/{group_id}/{id}'      => array( 'group_id', self::STORE_SETTINGS_WRITE ),
        'GET /google-site-kit/v1/modules/{slug}/data/settings' => array(
            'slug',
            array(
                'analytics-4'    => 'wp_sitekit_get_status',
                'search-console' => 'wp_sitekit_get_status',
            ),
        ),
    );

    const PLUGIN_BODY_TOOLS = array(
        'WRITE /wc/v3/products/{id}'   => array( 'attributes' => 'wp_wc_set_product_attributes' ),
        'GET /redirection/v1/redirect' => array( 'filterBy.id' => 'wp_redirection_get_redirect' ),
    );

    const REDIRECTION_REDIRECT_FILTERS = array( 'status', 'url-match', 'match', 'action', 'http', 'access', 'url', 'target', 'title', 'group', 'id' );

    const PLUGIN_ALSO_BODY_TOOLS = array(
        'WRITE /redirection/v1/redirect'             => array( 'filterBy.id' => 'wp_redirection_get_redirect' ),
        'WRITE /redirection/v1/bulk/redirect/{bulk}' => array( 'filterBy.id' => 'wp_redirection_get_redirect' ),
    );

    const PLUGIN_VALUE_TOOLS = array(
        'POST /wc/v3/products/{product_id}/variations/generate' => array( 'delete' => array( 'flag_on', 'wp_wc_delete_product_variation' ) ),
        'WRITE /tribe/events/v1/venues/{id}'     => array( 'image' => array( 'image_url', 'wp_upload_media_from_url' ) ),
        'WRITE /tribe/events/v1/organizers/{id}' => array( 'image' => array( 'image_url', 'wp_upload_media_from_url' ) ),
        'POST /aioseo/v1/options'                => array( 'dynamicOptions' => array( 'post_types_replaced', 'wp_aioseo_update_search_appearance' ) ),
        'DELETE /wc/v3/products/categories/{id}' => array( 'force' => array( 'flag_on', 'wp_delete_term' ) ),
        'DELETE /wc/v3/products/tags/{id}'       => array( 'force' => array( 'flag_on', 'wp_delete_term' ) ),
        'DELETE /wc/v3/products/brands/{id}'     => array( 'force' => array( 'flag_on', 'wp_delete_term' ) ),
        'DELETE /wc/v3/orders/{id}'              => array( 'force' => array( 'flag_on', 'wp_wc_batch_update_orders' ) ),
        'DELETE /wc/v3/orders/{order_id}/notes/{id}' => array( 'force' => array( 'flag_on', 'wp_delete_comment' ) ),
        'POST /element-pack/v1/other-plugins/install' => array( 'activate' => array( 'flag_default_on', 'wp_activate_plugin' ) ),
    );

    const SITE_KIT_DATAPOINT_TOOLS = array(
        'analytics-4/key-events'        => 'wp_sitekit_ga_list_key_events',
        'analytics-4/report'            => 'wp_sitekit_ga_run_report',
        'analytics-4/batch-report'      => 'wp_sitekit_ga_run_report',
        'search-console/searchanalytics' => 'wp_sitekit_gsc_query_performance',
    );

    const SITE_KIT_DATAPOINT_ROUTE = 'GET /google-site-kit/v1/modules/{slug}/data/{datapoint}';

    const AIOSEO_MEDIA_COLUMN = 'POST /aioseo/v1/posts-list/update-details-column';

    const AIOSEO_WIZARD = 'POST /aioseo/v1/wizard';

    const AIOSEO_RESET = 'POST /aioseo/v1/reset-settings';

    const AIOSEO_IMPORT = 'POST /aioseo/v1/settings/import-plugins';

    const AIOSEO_TASK = 'POST /aioseo/v1/settings/do-task';

    const AIOSEO_EXPORT = 'POST /aioseo/v1/settings/export';

    const AIOSEO_EXPORT_CONTENT = 'POST /aioseo/v1/settings/export-content';

    const CATEGORY_IMAGE_ROUTES = array(
        'POST /wc/v3/products/categories',
        'WRITE /wc/v3/products/categories/{id}',
        'POST /wc/v3/products/brands',
        'WRITE /wc/v3/products/brands/{id}',
    );

    const PLUGIN_RULE_TOOLS = array(
        'POST /wc/v3/products/reviews'                 => array( 'wp_approve_comment', 'wp_unapprove_comment', 'wp_spam_comment', 'wp_unspam_comment', 'wp_trash_comment', 'wp_untrash_comment' ),
        'WRITE /wc/v3/products/reviews/{id}'           => array( 'wp_update_comment', 'wp_approve_comment', 'wp_unapprove_comment', 'wp_spam_comment', 'wp_unspam_comment', 'wp_trash_comment', 'wp_untrash_comment' ),
        'DELETE /wc/v3/products/reviews/{id}'          => array( 'wp_delete_comment', 'wp_trash_comment' ),
        'DELETE /wc/v2/products/{product_id}/reviews/{id}' => array( 'wp_delete_comment', 'wp_trash_comment' ),
        'GET /wc/v3/system_status'                     => array( 'wp_list_plugins', 'wp_get_active_theme', 'wp_wc_get_store_settings', 'wp_wc_list_logs' ),
        'WRITE /wc/v3/system_status/tools/{id}'        => array( 'wp_wc_delete_tax_rate', 'wp_create_page', 'wp_update_page', 'wp_regenerate_media_sizes', 'wp_clear_cache', 'wp_delete_user_meta' ),
        'WRITE /wc/v3/products/attributes/{id}'        => array( 'wp_wc_set_product_attributes', 'wp_wc_update_product_variation', 'wp_swatches_update_attribute' ),
        'POST /wc/v3/orders/{id}/actions/send_email'   => array( 'wp_wc_update_order' ),
        'POST /wc/v3/orders/{id}/actions/send_order_details' => array( 'wp_wc_update_order' ),
        'POST /aioseo/v1/seo-checklist/action'         => array( 'wp_delete_post', 'wp_delete_page', 'wp_delete_media', 'wp_delete_block', 'wp_delete_menu_item', 'wp_update_template', 'wp_delete_cpt_item', 'wp_wc_delete_product', 'wp_install_plugin', 'wp_activate_plugin' ),
        'POST /aioseo/v1/post/{postId}/process-content' => array( 'wp_get_post', 'wp_get_page', 'wp_get_media', 'wp_get_block', 'wp_get_template', 'wp_get_global_styles', 'wp_get_cpt_item', 'wp_wc_get_product', 'wp_gp_get_element', 'wp_jobmanager_get_listing' ),
        'WRITE /redirection/v1/plugin'                 => array( 'wp_redirection_update_redirect' ),
        'WRITE /redirection/v1/import/plugin'          => array( 'wp_redirection_create_redirect', 'wp_redirection_update_redirect', 'wp_rm_list_redirects', 'wp_seopress_get_post_seo', 'wp_seopress_get_term_seo', 'wp_delete_post_meta' ),
        'GET /redirection/v1/import/plugin/{plugin}/preview' => array( 'wp_rm_list_redirects', 'wp_seopress_get_post_seo', 'wp_seopress_get_term_seo' ),
        'GET /redirection/v1/export/redirect'          => array( 'wp_redirection_get_redirect' ),
        'GET /redirection/v1/export/bundle'            => array( 'wp_redirection_list_redirects', 'wp_redirection_list_groups', 'wp_redirection_list_404s' ),
        'GET /buddypress/v1/xprofile/fields'           => array( 'wp_bp_get_member' ),
        'GET /buddypress/v1/xprofile/fields/{id}'      => array( 'wp_bp_get_member' ),
        'GET /buddypress/v1/xprofile/groups'           => array( 'wp_bp_get_member' ),
        'GET /buddypress/v1/xprofile/groups/{id}'      => array( 'wp_bp_get_member' ),
        'POST /rankmath/v1/updateschemas'              => array( 'wp_rm_update_post_schema' ),
        'POST /rankmath/v1/updatemeta'                 => array( 'wp_rm_update_post_seo', 'wp_rm_update_post_schema' ),
        'GET /yoast/v1/bulk_editor/posts_content'      => array( 'wp_get_post', 'wp_get_page', 'wp_get_media', 'wp_get_block', 'wp_get_template', 'wp_get_global_styles', 'wp_get_cpt_item', 'wp_wc_get_product', 'wp_gp_get_element', 'wp_jobmanager_get_listing' ),
        'GET /yoast/v1/meta/search'                    => array( 'wp_yoast_get_post_seo' ),
        'GET /yoast/v1/time_based_seo_metrics'         => array( 'wp_sitekit_gsc_query_performance', 'wp_sitekit_ga_run_report' ),
        'POST /yoast/v1/import/{plugin}/{type}'        => array( 'wp_yoast_update_post_seo', 'wp_yoast_update_settings', 'wp_aioseo_update_post_seo', 'wp_delete_post_meta', 'wp_deactivate_plugin' ),
        'POST /yoast/v1/complete_task'                 => array( 'wp_delete_post', 'wp_delete_page', 'wp_delete_media', 'wp_delete_block', 'wp_delete_menu_item', 'wp_update_template', 'wp_delete_cpt_item', 'wp_wc_delete_product' ),
        'GET /google-site-kit/v1/core/modules/data/info' => array( 'wp_sitekit_get_status' ),
        'WRITE /google-site-kit/v1/modules/{slug}/data/{datapoint}' => array( 'wp_sitekit_gsc_query_performance' ),
        'WRITE /google-site-kit/v1/core/user/data/email-reporting-settings' => array( 'wp_send_email' ),
    );

    const WC_STATUS_TOOL_TOOLS = array(
        'delete_taxes'          => array( 'wp_wc_delete_tax_rate' ),
        'install_pages'         => array( 'wp_create_page', 'wp_update_page' ),
        'regenerate_thumbnails' => array( 'wp_regenerate_media_sizes' ),
        'clear_sessions'        => array( 'wp_clear_cache', 'wp_delete_user_meta' ),
    );

    const WC_STATUS_SECTIONS = array(
        'active_plugins'     => 'wp_list_plugins',
        'inactive_plugins'   => 'wp_list_plugins',
        'dropins_mu_plugins' => 'wp_list_plugins',
        'theme'              => 'wp_get_active_theme',
        'settings'           => 'wp_wc_get_store_settings',
        'logging'            => 'wp_wc_list_logs',
    );

    const YOAST_IMPORTERS = array(
        'aioseo/posts'                     => array( 'wp_yoast_update_post_seo' ),
        'aioseo/general_settings'          => array( 'wp_yoast_update_settings' ),
        'aioseo/posttype_default_settings' => array( 'wp_yoast_update_settings' ),
        'aioseo/taxonomy_settings'         => array( 'wp_yoast_update_settings' ),
        'aioseo/custom_archive_settings'   => array( 'wp_yoast_update_settings' ),
        'aioseo/default_archive_settings'  => array( 'wp_yoast_update_settings' ),
        'aioseo/validate_data'             => array(),
        'aioseo/cleanup'                   => array( 'wp_aioseo_update_post_seo', 'wp_delete_post_meta' ),
        'conflicting-plugins/deactivation' => array( 'wp_deactivate_plugin' ),
    );

    const YOAST_BULK_STATUSES = array( 'publish', 'draft', 'pending', 'future' );

    const YOAST_BULK_MAX_IDS = 20;

    const REDIRECTION_IMPORTERS = array( 'wp-simple-redirect', 'seo-redirection', 'safe-redirect-manager', 'wordpress-old-slugs', 'rank-math', 'quick-redirects', 'pretty-links', 'seopress', 'slim-seo', 'eps-301-redirects', 'yoast-seo', 'fake-redirection' );

    const AIOSEO_WIZARD_INSTALLS = array( 'analytics', 'conversion-tools', 'broken-link-checker', 'translation' );

    private static $call_content_map = null;

    const BATCH_ACTIONS = array(
        'create' => 'POST',
        'update' => 'PUT',
        'delete' => 'DELETE',
    );

    const INTEGRATION_POST_TYPES = array(
        'product' => array(
            'GET {base}'         => 'wp_wc_list_products',
            'POST {base}'        => 'wp_wc_create_product',
            'GET {base}/{id}'    => 'wp_wc_get_product',
            'WRITE {base}/{id}'  => 'wp_wc_update_product',
            'DELETE {base}/{id}' => 'wp_wc_delete_product',
        ),
        'gp_elements' => array(
            'GET {base}'        => 'wp_gp_list_elements',
            'POST {base}'       => 'wp_gp_create_element',
            'GET {base}/{id}'   => 'wp_gp_get_element',
            'WRITE {base}/{id}' => 'wp_gp_update_element',
        ),
        'job_listing' => array(
            'GET {base}'        => 'wp_jobmanager_list_listings',
            'POST {base}'       => 'wp_jobmanager_create_listing',
            'GET {base}/{id}'   => 'wp_jobmanager_get_listing',
            'WRITE {base}/{id}' => 'wp_jobmanager_update_listing',
        ),
    );

    const INTEGRATION_COPY_TOOLS = array(
        'job_listing' => 'wp_jobmanager_duplicate_listing',
    );

    public static function copy_refusal( object $post ): ?string {
        $tool = self::INTEGRATION_COPY_TOOLS[ $post->post_type ] ?? null;
        return null === $tool ? null : self::refusal( array( $tool ) );
    }

    const INTEGRATION_TAXONOMIES = array(
        'product_cat' => array(
            'GET {base}'      => 'wp_wc_list_product_categories',
            'GET {base}/{id}' => 'wp_wc_list_product_categories',
        ),
    );

    const INTEGRATION_FIELDS = array(
        'post'    => array(
            'acf'                  => 'wp_acf_update_fields',
            'aioseo_meta_data'     => 'wp_aioseo_update_post_seo',
            '_aioseop_title'       => 'wp_aioseo_update_post_seo',
            '_aioseop_description' => 'wp_aioseo_update_post_seo',
        ),
        'product' => array(
            'aioseo_meta_data'     => 'wp_aioseo_update_post_seo',
            '_aioseop_title'       => 'wp_aioseo_update_post_seo',
            '_aioseop_description' => 'wp_aioseo_update_post_seo',
        ),
        'wc_object' => array(),
        'term'    => array( 'acf' => 'wp_acf_update_term_fields' ),
        'user'    => array( 'acf' => 'wp_acf_update_user_fields' ),
    );

    const FIELDS_EMPTY_WRITE_NOTHING = array( 'acf', 'aioseo_meta_data' );

    const INTEGRATION_META_KEYS = array(
        'slim_seo' => 'wp_slimseo_update_post_seo',
    );

    const PLUGIN_STATUS_TOOLS = array(
        'active'         => 'wp_activate_plugin',
        'network-active' => 'wp_activate_plugin',
        'inactive'       => 'wp_deactivate_plugin',
    );

    const COMMENT_STATUS_TOOLS = array(
        'approved' => 'wp_approve_comment',
        'approve'  => 'wp_approve_comment',
        '1'        => 'wp_approve_comment',
        'hold'     => 'wp_unapprove_comment',
        '0'        => 'wp_unapprove_comment',
        'spam'     => 'wp_spam_comment',
        'unspam'   => 'wp_unspam_comment',
        'trash'    => 'wp_trash_comment',
        'untrash'  => 'wp_untrash_comment',
    );

    const POST_UPDATE_TOOLS = array(
        'post'                => 'wp_update_post',
        'page'                => 'wp_update_page',
        'attachment'          => 'wp_update_media',
        'wp_block'            => 'wp_update_block',
        'nav_menu_item'       => 'wp_update_menu_item',
        'wp_template'         => 'wp_update_template',
        'wp_template_part'    => 'wp_update_template',
        'customize_changeset' => 'wp_update_theme_mod',
        'wp_global_styles'    => 'wp_update_global_styles',
        'custom_css'          => 'wp_update_custom_css',
    );

    const STORED_POST_TOOLS = array(
        'post'             => array( 'get' => 'wp_get_post', 'delete' => 'wp_delete_post' ),
        'page'             => array( 'get' => 'wp_get_page', 'delete' => 'wp_delete_page' ),
        'attachment'       => array( 'get' => 'wp_get_media', 'delete' => 'wp_delete_media' ),
        'wp_block'         => array( 'get' => 'wp_get_block', 'delete' => 'wp_delete_block' ),
        'nav_menu_item'    => array( 'get' => 'wp_get_cpt_item', 'delete' => 'wp_delete_menu_item' ),
        'wp_template'      => array( 'get' => 'wp_get_template', 'delete' => 'wp_update_template' ),
        'wp_template_part' => array( 'get' => 'wp_get_template', 'delete' => 'wp_update_template' ),
        'wp_global_styles' => array( 'get' => 'wp_get_global_styles' ),
    );

    const SITE_CSS_TYPES = array( 'wp_global_styles', 'custom_css' );

    const TERM_TOOLS = array(
        'category' => array(
            'get'    => 'wp_get_category',
            'create' => 'wp_create_category',
        ),
        'post_tag' => array(
            'get'    => 'wp_get_tag',
            'create' => 'wp_create_tag',
        ),
        'nav_menu' => array(
            'get'    => 'wp_get_menu',
            'create' => 'wp_create_menu',
        ),
    );

    const CREATE_MODERATION_TOOLS = array( 'wp_approve_comment', 'wp_spam_comment', 'wp_trash_comment' );

    const MODERATION_TOOLS = array(
        'approve'   => 'wp_approve_comment',
        'unapprove' => 'wp_unapprove_comment',
        'spam'      => 'wp_spam_comment',
        'unspam'    => 'wp_unspam_comment',
        'trash'     => 'wp_trash_comment',
        'untrash'   => 'wp_untrash_comment',
    );

    const META_TOOLS = array(
        'post' => array( 'wp_update_post_meta', 'wp_delete_post_meta' ),
        'term' => array( 'wp_update_term_meta', 'wp_delete_term_meta' ),
        'user' => array( 'wp_update_user_meta', 'wp_delete_user_meta' ),
    );

    const META_WRITES = array(
        'wp_upload_media'     => 'post',
        'wp_update_media'     => 'post',
        'wp_update_block'     => 'post',
        'wp_create_menu_item' => 'post',
        'wp_create_category'  => 'term',
        'wp_update_category'  => 'term',
        'wp_create_tag'       => 'term',
        'wp_update_tag'       => 'term',
        'wp_create_term'      => 'term',
        'wp_update_term'      => 'term',
        'wp_create_menu'      => 'term',
        'wp_update_menu'      => 'term',
        'wp_create_user'      => 'user',
        'wp_update_user'      => 'user',
    );

    const OBJECT_WRITES = array(
        'wp_wc_create_product'           => 'product',
        'wp_wc_update_product'           => 'product',
        'wp_wc_create_product_variation' => 'wc_object',
        'wp_wc_update_product_variation' => 'wc_object',
        'wp_wc_create_coupon'            => 'wc_object',
        'wp_wc_update_coupon'            => 'wc_object',
        'wp_wc_create_order'             => 'wc_object',
        'wp_wc_update_order'             => 'wc_object',
        'wp_create_post'     => 'post',
        'wp_update_post'     => 'post',
        'wp_create_page'     => 'post',
        'wp_update_page'     => 'post',
        'wp_create_block'    => 'post',
        'wp_create_cpt_item' => 'post',
        'wp_update_cpt_item' => 'post',
        'wp_update_menu_item' => 'post',
    );

    const META_DATA_WRITES = array( 'POST /wc/v3/orders/{order_id}/refunds', 'POST /wc/v3/products/{id}/duplicate', 'POST /wc/v3/products/{product_id}/variations/generate' );

    const CONTENT_ROUTES = array(
        'post_type' => array(
            'GET {base}'                          => 'wp_list_cpt_items',
            'POST {base}'                         => 'wp_create_cpt_item',
            'GET {base}/{id}'                     => 'wp_get_cpt_item',
            'WRITE {base}/{id}'                   => 'wp_update_cpt_item',
            'DELETE {base}/{id}'                  => 'wp_delete_cpt_item',
            'GET {base}/{parent}/revisions'       => 'wp_list_revisions',
            'GET {base}/{parent}/revisions/{id}'  => 'wp_get_revision',
            'DELETE {base}/{parent}/revisions/{id}' => 'wp_delete_revision',
            'GET {base}/{id}/autosaves'           => 'wp_list_revisions',
            'GET {base}/{parent}/autosaves/{id}'  => 'wp_get_revision',
        ),
        'taxonomy'  => array(
            'GET {base}'         => 'wp_list_terms',
            'POST {base}'        => 'wp_create_term',
            'GET {base}/{id}'    => 'wp_get_term',
            'WRITE {base}/{id}'  => 'wp_update_term',
            'DELETE {base}/{id}' => 'wp_delete_term',
        ),
    );

    const REVISION_TOOLS = array( 'wp_list_revisions', 'wp_get_revision', 'wp_delete_revision' );

    const BUILTIN_UNREACHED = array(
        'wp_template'      => null,
        'wp_template_part' => null,
        'wp_font_family'   => array( 'WRITE {base}/{id}' ),
    );

    const AUTOSAVE_UPDATES = array(
        '/wp/v2/posts/{id}/autosaves'          => 'wp_update_post',
        '/wp/v2/pages/{id}/autosaves'          => 'wp_update_page',
        '/wp/v2/blocks/{id}/autosaves'         => 'wp_update_block',
        '/wp/v2/menu-items/{id}/autosaves'     => 'wp_update_menu_item',
        '/wp/v2/templates/{id}/autosaves'      => 'wp_update_template',
        '/wp/v2/template-parts/{id}/autosaves' => 'wp_update_template',
    );

    const TEMPLATE_AUTOSAVES = array(
        '/wp/v2/templates/{id}/autosaves'      => 'wp_template',
        '/wp/v2/template-parts/{id}/autosaves' => 'wp_template_part',
    );

    public static function refusal( array $tools, string $subject = 'This call' ): ?string {
        foreach ( $tools as $tool ) {
            $status = \Easy_MCP_AI\MCP\Server::current_call_switched_off( $tool );
            if ( null !== $status ) {
                return sprintf( '%1$s does what the %2$s tool does, and %2$s %3$s', $subject, $tool, \Easy_MCP_AI\MCP\Tool_Status::predicate( $status ) );
            }
        }
        return null;
    }

    public static function route_refusal( string $method, string $route ): ?string {
        $tools = self::with_content_map(
            static function () use ( $method, $route ): array {
                $tool = self::tool_for( $method, $route );
                $own  = self::integration_post_type_tools( $method, strtolower( Route_Catalogue::display( $route ) ) );
                return null === $tool ? $own : array_merge( array( $tool ), $own );
            }
        );
        return self::refusal( $tools );
    }

    public static function post_update_tool( string $post_type, object $type ): ?string {
        if ( isset( self::POST_UPDATE_TOOLS[ $post_type ] ) ) {
            return self::POST_UPDATE_TOOLS[ $post_type ];
        }
        $found = \Easy_MCP_AI\Tools\Post_Type_Rest_Base::inspect( $post_type, $type );
        return in_array( $found['reason'], array( \Easy_MCP_AI\Tools\Post_Type_Rest_Base::OK, \Easy_MCP_AI\Tools\Post_Type_Rest_Base::HIDDEN ), true ) ? 'wp_update_cpt_item' : null;
    }

    public static function term_tool( string $taxonomy, object $object, string $action ): ?string {
        if ( isset( self::TERM_TOOLS[ $taxonomy ] ) ) {
            return self::TERM_TOOLS[ $taxonomy ][ $action ];
        }
        if ( empty( $object->show_in_rest ) && ! \Easy_MCP_AI\Tools\Hidden_Post_Types::reaches_taxonomy( $taxonomy, $object ) ) {
            return null;
        }
        return 'get' === $action ? 'wp_get_term' : 'wp_create_term';
    }

    public static function cpt_refusal( string $caller, string $rest_base ): ?string {
        $template = array_search( $caller, self::CONTENT_ROUTES['post_type'], true );
        if ( false === $template ) {
            return null;
        }
        $served = \Easy_MCP_AI\Tools\Post_Type_Rest_Base::served_type( $rest_base );
        $type   = ( $served ?? \Easy_MCP_AI\Tools\Hidden_Post_Types::open_type( $rest_base ) )[0] ?? null;
        if ( null === $type ) {
            return null;
        }
        $key   = str_replace( '{base}', '/wp/v2/' . strtolower( $rest_base ), $template );
        $tools = array(
            null !== $served && \Easy_MCP_AI\Tools\Post_Type_Rest_Base::is_builtin( $type ) ? ( self::MAP[ $key ] ?? null ) : null,
            self::INTEGRATION_POST_TYPES[ $type ][ $template ] ?? null,
        );
        return self::refusal( array_values( array_filter( $tools ) ) );
    }

    public static function for_call( string $method, string $pattern, array $params = array(), array $url_params = array() ): ?string {
        $named = self::with_content_map(
            static function () use ( $method, $pattern, $params, $url_params ): array {
                $route = strtolower( Route_Catalogue::display( $pattern ) );
                $rules = self::plugin_rule_tools( $method, $route, $params, $url_params );
                if ( 'GET' === strtoupper( $method ) && array() !== $rules ) {
                    return array_values( array_unique( $rules ) );
                }
                $plugin_route = self::plugin_route( $route );
                foreach ( self::PLUGIN_UNHINTED as $key ) {
                    if ( self::plugin_key_matches( $key, $method, $plugin_route ) ) {
                        return array();
                    }
                }
                if ( isset( $params['isMedia'] ) && self::plugin_key_matches( self::AIOSEO_MEDIA_COLUMN, $method, $plugin_route ) ) {
                    return array();
                }
                $mapped = self::tool_for( $method, $pattern );
                if ( null !== $mapped ) {
                    return array( $mapped );
                }
                $items = self::batch_item_lists( $route, $params, $url_params );
                if ( in_array( array(), $items, true ) ) {
                    return array();
                }
                return array_values( array_unique( array_merge( $rules, ...$items ) ) );
            }
        );
        $tool  = 1 === count( $named ) ? $named[0] : null;
        if ( null === $tool ) {
            return null;
        }
        if ( class_exists( '\\Easy_MCP_AI\\MCP\\Server' ) && method_exists( '\\Easy_MCP_AI\\MCP\\Server', 'current_call_may_use' ) ) {
            return true === \Easy_MCP_AI\MCP\Server::current_call_may_use( $tool ) ? $tool : null;
        }
        return null;
    }

    public static function tools_for_action( string $method, string $pattern, array $params, array $url_params = array(), ?array $body = null ): array {
        return self::with_content_map(
            static function () use ( $method, $pattern, $params, $url_params, $body ): array {
                return self::actions_of( $method, $pattern, $params, $url_params, $body );
            }
        );
    }

    private static function with_content_map( callable $read ): array {
        $outer                  = self::$call_content_map;
        self::$call_content_map = null;
        self::$call_content_map = self::content_map();
        try {
            return $read();
        } finally {
            self::$call_content_map = $outer;
        }
    }

    private static function actions_of( string $method, string $pattern, array $params, array $url_params, ?array $body = null ): array {
        $tools  = array();
        $mapped = self::tool_for( $method, $pattern );
        if ( null !== $mapped ) {
            $tools[] = $mapped;
        }
        $route  = strtolower( Route_Catalogue::display( $pattern ) );
        $status = isset( $params['status'] ) && is_string( $params['status'] ) ? $params['status'] : '';
        $writes = in_array( strtoupper( $method ), array( 'POST', 'PUT', 'PATCH' ), true );
        if ( $writes && isset( self::PLUGIN_STATUS_TOOLS[ $status ] ) ) {
            $installs_active = 'POST' === strtoupper( $method ) && '/wp/v2/plugins' === $route && 'inactive' !== $status;
            if ( $installs_active || '/wp/v2/plugins/{plugin}' === $route ) {
                $tools[] = self::PLUGIN_STATUS_TOOLS[ $status ];
            }
        }
        $comment_status = isset( $params['status'] ) && is_scalar( $params['status'] ) ? \sanitize_key( (string) $params['status'] ) : '';
        if ( $writes && '/wp/v2/comments/{id}' === $route && isset( self::COMMENT_STATUS_TOOLS[ $comment_status ] ) ) {
            $tools[] = self::COMMENT_STATUS_TOOLS[ $comment_status ];
        }
        if ( 'POST' === strtoupper( $method ) && '/wp/v2/comments' === $route && isset( self::COMMENT_STATUS_TOOLS[ $comment_status ] ) && in_array( self::COMMENT_STATUS_TOOLS[ $comment_status ], self::CREATE_MODERATION_TOOLS, true ) ) {
            $tools[] = self::COMMENT_STATUS_TOOLS[ $comment_status ];
        }
        if ( 'DELETE' === strtoupper( $method ) && '/wp/v2/comments/{id}' === $route && ( ! isset( $params['force'] ) || ! \rest_sanitize_boolean( $params['force'] ) ) ) {
            $tools[] = 'wp_trash_comment';
        }
        if ( isset( $params['meta'] ) && is_array( $params['meta'] ) && null !== $mapped && isset( self::META_WRITES[ $mapped ] ) ) {
            foreach ( $params['meta'] as $value ) {
                $pair = self::META_TOOLS[ self::META_WRITES[ $mapped ] ];
                $tools = array_merge( $tools, null === $value ? array( $pair[1] ) : ( array() === $value ? $pair : array( $pair[0] ) ) );
            }
        }
        $autosaves = self::AUTOSAVE_UPDATES;
        if ( 'POST' === strtoupper( $method ) && ! isset( $autosaves[ $route ] ) && preg_match( '#^(.+)/autosaves$#', $route, $parent ) && 'wp_update_cpt_item' === self::tool_for( 'PUT', $parent[1] ) ) {
            $autosaves[ $route ] = 'wp_update_cpt_item';
        }
        if ( 'POST' === strtoupper( $method ) && isset( $autosaves[ $route ], $url_params['id'] ) ) {
            $post_id = self::autosave_post_id( $route, $url_params['id'] );
            if ( self::autosave_updates_post( $post_id ) ) {
                $tools[] = $autosaves[ $route ];
                $own   = self::INTEGRATION_POST_TYPES[ (string) \get_post_type( $post_id ) ]['WRITE {base}/{id}'] ?? null;
                $tools = array_merge( $tools, array_intersect( array( $own ), self::integration_post_type_tools( 'PUT', substr( $route, 0, -strlen( '/autosaves' ) ) ) ) );
            }
        }
        $tools = array_merge( $tools, self::integration_field_tools( $mapped, $method, $route, $params ), self::plugin_rule_tools( $method, $route, $params, $url_params ), self::also_tools( $method, $route, $params ), self::category_image_tools( $method, $route, $params ), self::vendor_rule_tools( $method, $route, $params, $url_params, $body ?? $params ), self::batch_item_tools( $route, $params, $url_params ), self::integration_post_type_tools( $method, $route ) );
        return array_values( array_unique( $tools ) );
    }

    private static function category_image_tools( string $method, string $route, array $params ): array {
        $image = $params['image'] ?? null;
        if ( ! self::plugin_keys_match( self::CATEGORY_IMAGE_ROUTES, $method, self::plugin_route( $route ) ) ) {
            return array();
        }
        $tools = array();
        $id    = self::declared_integer( $image['id'] ?? null ) ?? ( $image['id'] ?? null );
        if ( empty( $id ) && ! empty( $image['src'] ) ) {
            $tools[] = 'wp_upload_media_from_url';
        }
        $title = preg_match( '#^/wc/v[12]/#', $route ) ? 'title' : 'name';
        if ( ! empty( $image['alt'] ) || ! empty( $image[ $title ] ) ) {
            $tools[] = 'wp_update_media';
        }
        return $tools;
    }

    private static function body_tools( array $table, string $method, string $route, array $params ): array {
        $tools = array();
        foreach ( $table as $key => $by_path ) {
            if ( ! self::plugin_key_matches( $key, $method, $route ) ) {
                continue;
            }
            foreach ( $by_path as $path => $tool ) {
                if ( 'filterBy.id' === $path ? self::redirection_filters_by_id( $params, true ) : self::sends( $params, explode( '.', $path ) ) ) {
                    $tools[] = $tool;
                }
            }
        }
        return $tools;
    }

    private static function also_tools( string $method, string $route, array $params ): array {
        $route = self::plugin_route( $route );
        $tools = array();
        foreach ( self::PLUGIN_ALSO_TOOLS as $key => $also ) {
            if ( self::plugin_key_matches( $key, $method, $route ) ) {
                $tools = array_merge( $tools, $also );
            }
        }
        return array_merge( $tools, self::body_tools( self::PLUGIN_ALSO_BODY_TOOLS, $method, $route, $params ) );
    }

    private static function vendor_rule_tools( string $method, string $route, array $params, array $url_params, array $body ): array {
        $plugin = self::plugin_route( $route );
        foreach ( array_keys( self::PLUGIN_RULE_TOOLS ) as $key ) {
            if ( self::plugin_key_matches( $key, $method, $plugin ) ) {
                return self::rule_tools( $key, $params, $url_params, $body );
            }
        }
        return array();
    }

    private static function rule_tools( string $key, array $params, array $url_params, array $body ): array {
        $force = self::value_does( 'flag_on', $params['force'] ?? null );
        switch ( $key ) {
            case 'POST /wc/v3/products/reviews':
            case 'WRITE /wc/v3/products/reviews/{id}':
                $create = 'POST /wc/v3/products/reviews' === $key;
                $status = $params['status'] ?? ( $create ? 'approved' : null );
                $tools  = is_string( $status ) && isset( self::COMMENT_STATUS_TOOLS[ $status ] ) ? array( self::COMMENT_STATUS_TOOLS[ $status ] ) : array();
                if ( ! $create && array() !== array_diff( array_keys( $params ), array( 'id', 'status', 'context', '_fields' ) ) ) {
                    $tools[] = 'wp_update_comment';
                }
                return $tools;
            case 'DELETE /wc/v3/products/reviews/{id}':
            case 'DELETE /wc/v2/products/{product_id}/reviews/{id}':
                return array( $force ? 'wp_delete_comment' : 'wp_trash_comment' );
            case 'GET /wc/v3/system_status':
                return self::system_status_tools( $params['_fields'] ?? null );
            case 'WRITE /wc/v3/system_status/tools/{id}':
                return self::WC_STATUS_TOOL_TOOLS[ $url_params['id'] ?? '' ] ?? array();
            case 'WRITE /wc/v3/products/attributes/{id}':
                $tools = isset( $params['slug'] ) ? array( 'wp_wc_set_product_attributes', 'wp_wc_update_product_variation' ) : array();
                return isset( $params['type'] ) ? array_merge( $tools, array( 'wp_swatches_update_attribute' ) ) : $tools;
            case 'POST /wc/v3/orders/{id}/actions/send_email':
            case 'POST /wc/v3/orders/{id}/actions/send_order_details':
                return empty( $params['email'] ) ? array() : array( 'wp_wc_update_order' );
            case 'POST /aioseo/v1/seo-checklist/action':
                $check    = isset( $body['check'] ) ? \sanitize_text_field( $body['check'] ) : '';
                $callback = isset( $body['callback'] ) ? \sanitize_text_field( $body['callback'] ) : '';
                if ( empty( $check ) ) {
                    return array();
                }
                if ( 'deleteHelloWorld' === $callback ) {
                    return self::stored_post_tools( 1, 'delete' );
                }
                return 'installBrokenLinkChecker' === $callback ? array( 'wp_install_plugin', 'wp_activate_plugin' ) : array();
            case 'POST /aioseo/v1/post/{postId}/process-content':
                return empty( $body['content'] ) ? self::stored_post_tools( $url_params['postId'] ?? null, 'get' ) : array();
            case 'WRITE /redirection/v1/plugin':
                return isset( $params['name'], $params['value'] ) ? array() : array( 'wp_redirection_update_redirect' );
            case 'WRITE /redirection/v1/import/plugin':
            case 'GET /redirection/v1/import/plugin/{plugin}/preview':
                return self::redirection_import_tools( $key, $params, $url_params );
            case 'GET /redirection/v1/export/redirect':
                return self::redirection_export_reads_by_id( $params ) ? array( 'wp_redirection_get_redirect' ) : array();
            case 'GET /redirection/v1/export/bundle':
                $types = is_array( $params['types'] ?? null ) ? array_map( 'strval', array_filter( $params['types'], 'is_string' ) ) : array();
                $types = array_map( 'sanitize_text_field', $types );
                $tools = array( 'redirect' => 'wp_redirection_list_redirects', 'group' => 'wp_redirection_list_groups', '404' => 'wp_redirection_list_404s' );
                return array_values( array_intersect_key( $tools, array_flip( $types ) ) );
            case 'GET /buddypress/v1/xprofile/fields':
            case 'GET /buddypress/v1/xprofile/fields/{id}':
            case 'GET /buddypress/v1/xprofile/groups':
            case 'GET /buddypress/v1/xprofile/groups/{id}':
                return self::bp_xprofile_reads_member_values( $key, $params ) ? array( 'wp_bp_get_member' ) : array();
            case 'POST /rankmath/v1/updateschemas':
                return 'post' === ( $params['objectType'] ?? null ) ? array( 'wp_rm_update_post_schema' ) : array();
            case 'POST /rankmath/v1/updatemeta':
                return 'post' === ( $params['objectType'] ?? null ) ? self::rank_math_meta_tools( $params['meta'] ?? null ) : array();
            case 'GET /yoast/v1/bulk_editor/posts_content':
                return self::yoast_bulk_tools( $params['ids'] ?? null );
            case 'GET /yoast/v1/meta/search':
                $query = is_string( $params['query'] ?? null ) ? $params['query'] : '';
                return '' !== $query && ( 0 === strpos( '_yoast_wpseo_', $query ) || 0 === strpos( $query, '_yoast_wpseo_' ) ) ? array( 'wp_yoast_get_post_seo' ) : array();
            case 'GET /yoast/v1/time_based_seo_metrics':
                $widget = $params['options']['widget'] ?? null;
                if ( in_array( $widget, array( 'query', 'page', 'searchRankingCompare' ), true ) ) {
                    return array( 'wp_sitekit_gsc_query_performance' );
                }
                return in_array( $widget, array( 'organicSessionsDaily', 'organicSessionsCompare' ), true ) ? array( 'wp_sitekit_ga_run_report' ) : array();
            case 'POST /yoast/v1/import/{plugin}/{type}':
                return self::yoast_import_tools( $url_params['plugin'] ?? '', $url_params['type'] ?? '' );
            case 'POST /yoast/v1/complete_task':
                $task = $params['options']['task'] ?? null;
                if ( 'delete-hello-world' === $task ) {
                    return self::stored_post_tools( 1, 'delete' );
                }
                return 'delete-sample-page' === $task ? array( 'wp_delete_page' ) : array();
            case 'GET /google-site-kit/v1/core/modules/data/info':
                $slug = is_string( $params['slug'] ?? null ) ? \sanitize_key( $params['slug'] ) : '';
                return in_array( $slug, array( 'analytics-4', 'search-console' ), true ) ? array( 'wp_sitekit_get_status' ) : array();
            case 'WRITE /google-site-kit/v1/modules/{slug}/data/{datapoint}':
                return 'search-console' === ( $url_params['slug'] ?? '' ) && 'searchanalytics-batch' === ( $url_params['datapoint'] ?? '' ) ? array( 'wp_sitekit_gsc_query_performance' ) : array();
            case 'WRITE /google-site-kit/v1/core/user/data/email-reporting-settings':
                return self::value_does( 'flag_on', $params['data']['settings']['subscribed'] ?? null ) ? array( 'wp_send_email' ) : array();
        }
        return array();
    }

    private static function rank_math_meta_tools( $meta ): array {
        $provider = new \Easy_MCP_AI\Meta\Providers\Rank_Math_Meta_Provider();
        $tools    = array();
        foreach ( is_array( $meta ) ? array_keys( $meta ) : array() as $key ) {
            $key   = wp_unslash( (string) $key );
            $tools = array_merge( $tools, Meta_Key_Fold::is_ascii( $key ) ? array( $provider->write_tool_for( Meta_Key_Fold::fold( $key ) ) ) : $provider->write_tools() );
        }
        return array_values( array_unique( array_filter( $tools ) ) );
    }

    private static function system_status_tools( $fields ): array {
        $named = array_map(
            static function ( $field ): string {
                return explode( '.', trim( (string) $field ) )[0];
            },
            null === $fields ? array() : \wp_parse_list( $fields )
        );
        $tools = array();
        foreach ( self::WC_STATUS_SECTIONS as $section => $tool ) {
            if ( array() === $named || in_array( $section, $named, true ) ) {
                $tools[] = $tool;
            }
        }
        return array_values( array_unique( $tools ) );
    }

    private static function redirection_import_tools( string $key, array $params, array $url_params ): array {
        $preview = 0 === strpos( $key, 'GET ' );
        $sent    = $preview ? ( $url_params['plugin'] ?? '' ) : ( $params['plugin'] ?? null );
        $plugins = array_map( 'sanitize_text_field', array_map( 'strval', is_array( $sent ) ? $sent : ( null === $sent ? array() : array( $sent ) ) ) );
        $plugins = array_values( array_intersect( $plugins, self::REDIRECTION_IMPORTERS ) );
        $tools   = array();
        if ( ! $preview && array() !== $plugins ) {
            $tools[] = 'wp_redirection_create_redirect';
            if ( 'update' === ( $params['duplicate_mode'] ?? null ) ) {
                $tools[] = 'wp_redirection_update_redirect';
            }
            $delete = $params['delete_source'] ?? false;
            $delete = is_bool( $delete ) ? $delete : ( ( is_int( $delete ) || is_string( $delete ) ) && in_array( strtolower( (string) $delete ), array( '1', 'true' ), true ) );
            if ( $delete && array() !== array_intersect( $plugins, array( 'wordpress-old-slugs', 'safe-redirect-manager' ) ) ) {
                $tools[] = 'wp_delete_post_meta';
            }
        }
        if ( in_array( 'rank-math', $plugins, true ) ) {
            $tools[] = 'wp_rm_list_redirects';
        }
        if ( in_array( 'seopress', $plugins, true ) ) {
            $tools[] = 'wp_seopress_get_post_seo';
            $tools[] = 'wp_seopress_get_term_seo';
        }
        return $tools;
    }

    private static function yoast_import_tools( string $plugin, string $type ): array {
        $found = array_filter(
            self::YOAST_IMPORTERS,
            static function ( string $import ) use ( $plugin, $type ): bool {
                list( $own_plugin, $own_type ) = explode( '/', $import );
                return ( empty( $plugin ) || $plugin === $own_plugin ) && ( empty( $type ) || $type === $own_type );
            },
            ARRAY_FILTER_USE_KEY
        );
        return 1 === count( $found ) ? current( $found ) : array();
    }

    private static function yoast_bulk_tools( $ids ): array {
        $tools = array();
        $list  = is_scalar( $ids ) ? \wp_parse_list( $ids ) : $ids;
        if ( ! \wp_is_numeric_array( $list ) || count( $list ) > self::YOAST_BULK_MAX_IDS ) {
            return array();
        }
        foreach ( $list as $id ) {
            if ( ! is_numeric( $id ) || round( (float) $id ) !== (float) $id || (float) $id < 1 ) {
                return array();
            }
            $post = \get_post( (int) $id );
            if ( is_object( $post ) && '' === ( $post->post_password ?? '' ) && in_array( $post->post_status ?? '', self::YOAST_BULK_STATUSES, true ) ) {
                $tools = array_merge( $tools, self::stored_post_tools( (int) $id, 'get' ) );
            }
        }
        return array_values( array_unique( $tools ) );
    }

    private static function bp_xprofile_reads_member_values( string $key, array $params ): bool {
        $user = $params['user_id'] ?? null;
        if ( 'GET /buddypress/v1/xprofile/groups/{id}' === $key ) {
            return ! empty( $params['fetch_fields'] ) && ! empty( $user ) && true === \wp_validate_boolean( $params['fetch_field_data'] ?? false );
        }
        $fields = 'GET /buddypress/v1/xprofile/groups' !== $key || self::value_does( 'flag_on', $params['fetch_fields'] ?? null );
        $id     = self::declared_integer( $user );
        $member = null === $user ? 'GET /buddypress/v1/xprofile/fields/{id}' !== $key : null !== $id && 0 !== \absint( $id );
        return $fields && $member && self::value_does( 'flag_on', $params['fetch_field_data'] ?? null );
    }

    private static function redirection_export_reads_by_id( array $params ): bool {
        $items = $params['items'] ?? null;
        if ( is_array( $items ) && array() !== $items ) {
            return array() !== array_filter(
                array_map( 'intval', $items ),
                static function ( int $item ): bool {
                    return $item > 0;
                }
            );
        }
        return self::redirection_filters_by_id( $params, false );
    }

    private static function redirection_filters_by_id( array $params, bool $exact_keys ): bool {
        $filter = $params['filterBy'] ?? null;
        $found  = null;
        foreach ( is_array( $filter ) ? $filter : array() as $key => $value ) {
            if ( $exact_keys && ! in_array( $key, self::REDIRECTION_REDIRECT_FILTERS, true ) ) {
                return false;
            }
            if ( 'id' !== \sanitize_text_field( (string) $key ) ) {
                continue;
            }
            $id = is_scalar( $value ) ? intval( trim( \sanitize_text_field( (string) $value ) ), 10 ) : 0;
            if ( $id < 0 || ( null !== $found && $id !== $found ) ) {
                return false;
            }
            $found = $id;
        }
        return null !== $found;
    }

    private static function stored_post_tools( $post_id, string $action ): array {
        $id   = is_scalar( $post_id ) ? (int) $post_id : 0;
        $post = $id > 0 ? \get_post( $id ) : null;
        if ( ! is_object( $post ) || ! isset( $post->post_type ) ) {
            return array();
        }
        $type = (string) $post->post_type;
        if ( isset( self::POST_UPDATE_TOOLS[ $type ] ) ) {
            $core = self::STORED_POST_TOOLS[ $type ][ $action ] ?? null;
            return null === $core ? array() : array( $core );
        }
        $method = 'get' === $action ? 'GET' : 'DELETE';
        $object = \get_post_type_object( $type );
        if ( ! is_object( $object ) ) {
            return array();
        }
        $loads   = ! method_exists( $object, 'get_rest_controller' ) || is_object( $object->get_rest_controller() );
        $reached = 'wp_update_cpt_item' === self::post_update_tool( $type, $object ) && ( empty( $object->show_in_rest ) || $loads );
        $tools   = $reached ? array( 'get' === $action ? 'wp_get_cpt_item' : 'wp_delete_cpt_item' ) : array();
        $own     = self::INTEGRATION_POST_TYPES[ $type ][ $method . ' {base}/{id}' ] ?? null;
        return null === $own ? $tools : array_merge( $tools, array( $own ) );
    }

    private static function integration_field_tools( ?string $mapped, string $method, string $route, array $params ): array {
        $kind = null;
        foreach ( self::META_DATA_WRITES as $key ) {
            if ( self::plugin_key_matches( $key, $method, self::plugin_route( $route ) ) ) {
                $kind = 'wc_object';
            }
        }
        if ( null === $kind && null !== $mapped ) {
            $kind = self::META_WRITES[ $mapped ] ?? self::OBJECT_WRITES[ $mapped ] ?? null;
        }
        if ( null === $kind ) {
            return array();
        }
        $tools = array();
        foreach ( self::INTEGRATION_FIELDS[ $kind ] as $field => $tool ) {
            if ( in_array( $field, self::FIELDS_EMPTY_WRITE_NOTHING, true ) ? ! empty( $params[ $field ] ) : isset( $params[ $field ] ) ) {
                $tools[] = $tool;
            }
        }
        foreach ( self::sent_meta_keys( $kind, $route, $params ) as $key ) {
            $tools = array_merge( $tools, self::meta_key_tools( $key ) );
        }
        return $tools;
    }

    private static function meta_key_tools( string $key ): array {
        if ( Meta_Key_Fold::is_ascii( $key ) ) {
            $key      = Meta_Key_Fold::fold( $key );
            $provider = Meta_Exposure::provider_for_key( $key );
            $tool     = self::INTEGRATION_META_KEYS[ $key ] ?? ( null === $provider ? '' : $provider->write_tool_for( $key ) );
            return '' === $tool ? array() : array( $tool );
        }
        $table = Meta_Key_Fold::table( 'post' );
        foreach ( Meta_Exposure::all_providers() as $provider ) {
            foreach ( $provider->get_key_prefixes() as $prefix ) {
                if ( Meta_Key_Fold::begins_with( $key, $prefix, $table ) ) {
                    return $provider->write_tools();
                }
            }
        }
        return array();
    }

    private static function sent_meta_keys( string $kind, string $route, array $params ): array {
        if ( 'post' === $kind && isset( $params['meta'] ) && is_array( $params['meta'] ) ) {
            return array_map( 'strval', array_keys( $params['meta'] ) );
        }
        $keys = array();
        if ( in_array( $kind, array( 'product', 'wc_object' ), true ) && 0 !== strpos( $route, '/wc/v1/' ) && isset( $params['meta_data'] ) && is_array( $params['meta_data'] ) ) {
            foreach ( $params['meta_data'] as $item ) {
                if ( is_array( $item ) && isset( $item['key'] ) && is_scalar( $item['key'] ) ) {
                    $keys[] = (string) $item['key'];
                    $stored = self::stored_meta_key( $item['id'] ?? null );
                    if ( null !== $stored ) {
                        $keys[] = $stored;
                    }
                }
            }
        }
        return $keys;
    }

    private static function stored_meta_key( $id ): ?string {
        $id = self::declared_integer( $id );
        if ( null === $id ) {
            return null;
        }
        $row = \get_metadata_by_mid( 'post', $id );
        return is_object( $row ) && isset( $row->meta_key ) ? (string) $row->meta_key : null;
    }

    private static function declared_integer( $value ): ?int {
        return is_numeric( $value ) && \rest_is_integer( $value ) ? (int) $value : null;
    }

    private static function batch_item_tools( string $route, array $params, array $url_params ): array {
        $item_tools = array();
        foreach ( self::batch_item_lists( $route, $params, $url_params ) as $one ) {
            $item_tools += array_fill_keys( $one, true );
        }
        return array_keys( $item_tools );
    }

    private static function batch_item_lists( string $route, array $params, array $url_params ): array {
        $collection = self::batch_collection( self::plugin_route( $route ) );
        return null === $collection ? array() : self::batch_items( $collection, substr( $route, 0, -strlen( '/batch' ) ), $params, $url_params );
    }

    private static function plugin_rule_tools( string $method, string $route, array $params, array $url_params ): array {
        $route = self::plugin_route( $route );
        $tools = array();
        $unused = isset( \Easy_MCP_AI\Tools\WooCommerce\Get_Store_Settings::UNUSED[ $url_params['id'] ?? '' ] );
        foreach ( self::PLUGIN_CAPTURE_TOOLS as $key => list( $capture, $by_value ) ) {
            $value = (string) ( $url_params[ $capture ] ?? '' );
            if ( self::plugin_key_matches( $key, $method, $route ) && isset( $by_value[ $value ] ) && ! ( $unused && 'group_id' === $capture ) ) {
                $tools[] = $by_value[ $value ];
            }
        }
        $tools = array_merge( $tools, self::body_tools( self::PLUGIN_BODY_TOOLS, $method, $route, $params ) );
        foreach ( self::PLUGIN_VALUE_TOOLS as $key => $by_param ) {
            foreach ( $by_param as $param => list( $test, $tool ) ) {
                if ( self::plugin_key_matches( $key, $method, $route ) && self::value_does( $test, $params[ $param ] ?? null ) ) {
                    $tools[] = $tool;
                }
            }
        }
        if ( isset( $params['isMedia'] ) && self::plugin_key_matches( self::AIOSEO_MEDIA_COLUMN, $method, $route ) ) {
            $tools = array_merge( $tools, self::media_column_tools( $params['postId'] ?? null ) );
        }
        $tools = array_merge( $tools, self::aioseo_admin_tools( $method, $route, $params ) );
        $datapoint = ( $url_params['slug'] ?? '' ) . '/' . ( $url_params['datapoint'] ?? '' );
        if ( self::plugin_key_matches( self::SITE_KIT_DATAPOINT_ROUTE, $method, $route ) && isset( self::SITE_KIT_DATAPOINT_TOOLS[ $datapoint ] ) ) {
            $tools[] = self::SITE_KIT_DATAPOINT_TOOLS[ $datapoint ];
        }
        return $tools;
    }

    private static function media_column_tools( $post_id ): array {
        $id = is_scalar( $post_id ) || is_array( $post_id ) ? (int) $post_id : 0;
        if ( $id <= 0 ) {
            return array();
        }
        $post = \get_post( $id );
        if ( ! is_object( $post ) || ! isset( $post->post_type ) ) {
            return array( 'wp_update_media' );
        }
        $type  = \get_post_type_object( (string) $post->post_type );
        $tools = is_object( $type ) ? array( self::post_update_tool( (string) $post->post_type, $type ) ) : array();
        $tools[] = self::INTEGRATION_POST_TYPES[ (string) $post->post_type ]['WRITE {base}/{id}'] ?? null;
        return array_values( array_filter( $tools ) );
    }

    private static function aioseo_admin_tools( string $method, string $route, array $params ): array {
        $settings = $params['settings'] ?? null;
        if ( self::plugin_key_matches( self::AIOSEO_RESET, $method, $route ) ) {
            return is_array( $settings ) && in_array( 'searchAppearance', $settings, true ) ? array( 'wp_aioseo_update_search_appearance' ) : array();
        }
        if ( self::plugin_key_matches( self::AIOSEO_TASK, $method, $route ) ) {
            $action = $params['action'] ?? null;
            if ( 'reset-data' === $action ) {
                return array( 'wp_aioseo_update_post_seo', 'wp_aioseo_update_search_appearance' );
            }
            return 'unescape-data' === $action ? array( 'wp_aioseo_update_post_seo' ) : array();
        }
        if ( self::plugin_key_matches( self::AIOSEO_IMPORT, $method, $route ) ) {
            return self::aioseo_import_tools( $params['plugins'] ?? null );
        }
        if ( self::plugin_key_matches( self::AIOSEO_EXPORT, $method, $route ) ) {
            return is_array( $settings ) && in_array( 'searchAppearance', $settings, true ) ? array( 'wp_aioseo_get_search_appearance' ) : array();
        }
        if ( self::plugin_key_matches( self::AIOSEO_EXPORT_CONTENT, $method, $route ) ) {
            return ! empty( $params['postOptions'] ) && in_array( $params['typeFile'] ?? null, array( 'csv', 'json' ), true ) ? array( 'wp_aioseo_get_post_seo' ) : array();
        }
        $wizard = $params['wizard'] ?? null;
        if ( ! self::plugin_key_matches( self::AIOSEO_WIZARD, $method, $route ) || ! is_array( $wizard ) ) {
            return array();
        }
        $section = is_string( $params['section'] ?? null ) ? \sanitize_text_field( $params['section'] ) : '';
        $tools   = array();
        if ( 'importers' === $section && ! empty( $wizard['importers'] ) ) {
            $tools[] = 'wp_aioseo_update_post_seo';
            $tools[] = 'wp_aioseo_update_search_appearance';
        }
        $category = $wizard['category'] ?? null;
        if ( in_array( $section, array( 'category', 'searchAppearance' ), true ) && is_array( $category ) && ( ! empty( $category['siteTitle'] ) || ! empty( $category['metaDescription'] ) )
            && 'page' === \get_option( 'show_on_front' ) && is_object( \get_post( (int) \get_option( 'page_on_front' ) ) ) ) {
            $tools[] = 'wp_aioseo_update_post_seo';
        }
        if ( 'searchAppearance' === $section && is_array( $wizard['searchAppearance'] ?? null ) && ! empty( $wizard['searchAppearance']['postTypes']['postTypes'] ) ) {
            $tools[] = 'wp_aioseo_update_search_appearance';
        }
        $installs = static function ( string $feature ) use ( $wizard ): bool {
            return in_array( $feature, $wizard['features'], true );
        };
        if ( 'features' === $section && is_array( $wizard['features'] ?? null ) && array() !== array_filter( self::AIOSEO_WIZARD_INSTALLS, $installs ) ) {
            $tools[] = 'wp_install_plugin';
            $tools[] = 'wp_activate_plugin';
        }
        return $tools;
    }

    private static function aioseo_import_tools( $plugins ): array {
        $tools = array();
        foreach ( is_array( $plugins ) ? $plugins : array() as $plugin ) {
            if ( ! is_array( $plugin ) || empty( $plugin['plugin'] ) ) {
                continue;
            }
            $parts = empty( $plugin['settings'] ) ? array( 'settings' ) : ( is_array( $plugin['settings'] ) ? $plugin['settings'] : array() );
            foreach ( $parts as $part ) {
                switch ( $part ) {
                    case 'settings':
                        $tools[] = 'wp_aioseo_update_post_seo';
                        $tools[] = 'wp_aioseo_update_search_appearance';
                        break;
                    case 'postMeta':
                        $tools[] = 'wp_aioseo_update_post_seo';
                        break;
                }
            }
        }
        return $tools;
    }

    private static function value_does( string $test, $value ): bool {
        if ( 'image_url' === $test ) {
            return is_string( $value ) && '' !== $value && ! is_numeric( $value );
        }
        if ( 'flag_default_on' === $test ) {
            return null === $value || self::value_does( 'flag_on', $value );
        }
        if ( 'flag_on' === $test ) {
            return in_array( is_string( $value ) ? strtolower( $value ) : $value, array( true, 1, 1.0, '1', 'true' ), true );
        }
        if ( ! is_array( $value ) || ! array_key_exists( 'searchAppearance', $value ) ) {
            return false;
        }
        $appearance = $value['searchAppearance'];
        return ! is_array( $appearance ) || array() === $appearance || array_key_exists( 'postTypes', $appearance );
    }

    private static function batch_collection( string $route ): ?string {
        return 1 === preg_match( '#^(/wc/v3/.+)/batch$#', $route, $collection ) ? $collection[1] : null;
    }

    private static function batch_items( string $collection, string $sent, array $params, array $url_params ): array {
        $settings = 1 === preg_match( '#^/wc/v3/settings(/\{\})?$#', $collection );
        $items    = array();
        foreach ( $settings ? array( 'update' => 'PUT' ) : self::BATCH_ACTIONS as $key => $item_method ) {
            if ( ! is_array( $params[ $key ] ?? null ) ) {
                continue;
            }
            foreach ( $params[ $key ] as $item ) {
                $item     = is_array( $item ) ? $item : array();
                $item     = 'DELETE' === $item_method ? array( 'force' => true ) + $item : $item;
                $captures = $url_params;
                if ( $settings ) {
                    $group      = array_key_exists( 'group_id', $item ) ? $item['group_id'] : ( $url_params['group_id'] ?? null );
                    $item_route = '/wc/v3/settings/{}/{}';
                    $captures   = array(
                        'group_id' => is_scalar( $group ) ? (string) $group : '',
                        'id'       => is_scalar( $item['id'] ?? null ) ? (string) $item['id'] : '',
                    );
                } else {
                    $item_route = 'POST' === $item_method ? $sent : $sent . '/{}';
                    $item       = 'POST' === $item_method ? self::with_batch_parameters( $item, $params ) : $item;
                }
                $items[] = self::actions_of( $item_method, $item_route, $item, $captures );
            }
        }
        return $items;
    }

    private static function with_batch_parameters( array $item, array $params ): array {
        foreach ( $params as $name => $value ) {
            if ( ! isset( $item[ $name ] ) ) {
                $item[ $name ] = $value;
            }
        }
        return $item;
    }

    private static function plugin_keys_match( array $keys, string $method, string $route ): bool {
        foreach ( $keys as $key ) {
            if ( self::plugin_key_matches( $key, $method, $route ) ) {
                return true;
            }
        }
        return false;
    }

    private static function plugin_key_matches( string $key, string $method, string $route ): bool {
        list( $key_method, $key_route ) = explode( ' ', $key, 2 );
        return in_array( strtoupper( $method ) . ' ' . $route, self::method_keys( $key_method . ' ' . self::plugin_route( $key_route ) ), true );
    }

    private static function sends( array $params, array $path ): bool {
        $value = $params;
        foreach ( $path as $step ) {
            if ( ! is_array( $value ) || ! isset( $value[ $step ] ) ) {
                return false;
            }
            $value = $value[ $step ];
        }
        return true;
    }

    private static function integration_post_type_tools( string $method, string $route ): array {
        $entry = self::content_map()[ strtoupper( $method ) . ' ' . $route ] ?? null;
        if ( null === $entry ) {
            return array();
        }
        $tool = '' !== $entry['post_type'] ? ( self::INTEGRATION_POST_TYPES[ $entry['post_type'] ][ $entry['template'] ] ?? null ) : ( self::INTEGRATION_TAXONOMIES[ $entry['taxonomy'] ][ $entry['template'] ] ?? null );
        return null === $tool ? array() : array( $tool );
    }

    private static function plugin_route( string $route ): string {
        $route = (string) preg_replace( '/\{[^}]*\}/', '{}', $route );
        foreach ( self::PLUGIN_MIRRORS as $mirror => $served ) {
            if ( 0 === strpos( $route, $mirror ) ) {
                $route = $served . substr( $route, strlen( $mirror ) );
            }
        }
        $route = (string) preg_replace( self::PLUGIN_ANALYTICS_ROUTE, '/wc/v3/$1', $route );
        return (string) preg_replace( self::PLUGIN_SLUG_ROUTE, '$1/{}', $route );
    }

    private static function plugin_tool_for( string $method, string $route ): ?string {
        static $index = null;
        if ( null === $index ) {
            $index = array();
            foreach ( self::PLUGIN_MAP as $key => $tool ) {
                list( $key_method, $key_route ) = explode( ' ', $key, 2 );
                $index += array_fill_keys( self::method_keys( $key_method . ' ' . self::plugin_route( $key_route ) ), $tool );
            }
        }
        return $index[ strtoupper( $method ) . ' ' . self::plugin_route( $route ) ] ?? null;
    }

    private static function autosave_post_id( string $route, string $id ): int {
        if ( ! isset( self::TEMPLATE_AUTOSAVES[ $route ] ) ) {
            return (int) $id;
        }
        $template = \get_block_template( self::template_id( $id ), self::TEMPLATE_AUTOSAVES[ $route ] );
        return is_object( $template ) && ! empty( $template->wp_id ) ? (int) $template->wp_id : 0;
    }

    private static function template_id( string $id ): string {
        $id   = urldecode( $id );
        $last = strrpos( $id, '/' );
        if ( false === $last || '/' === substr( $id, $last - 1, 1 ) ) {
            return $id;
        }
        return substr( $id, 0, $last ) . '/' . substr( $id, $last );
    }

    private static function autosave_updates_post( int $post_id ): bool {
        $post = \get_post( $post_id );
        if ( ! is_object( $post ) || ! in_array( $post->post_status, array( 'draft', 'auto-draft' ), true ) || (int) $post->post_author !== \get_current_user_id() ) {
            return false;
        }
        if ( ! function_exists( 'wp_check_post_lock' ) ) {
            require_once ABSPATH . 'wp-admin/includes/post.php';
        }
        return ! \wp_check_post_lock( $post->ID );
    }

    public static function tool_for( string $method, string $pattern ): ?string {
        $route = strtolower( Route_Catalogue::display( $pattern ) );
        $keys  = array( strtoupper( $method ) . ' ' . $route );
        if ( in_array( strtoupper( $method ), array( 'POST', 'PUT', 'PATCH' ), true ) ) {
            $keys[] = 'WRITE ' . $route;
        }
        $content = self::content_map();
        foreach ( $keys as $key ) {
            if ( isset( self::MAP[ $key ] ) ) {
                return self::MAP[ $key ];
            }
            if ( isset( $content[ $key ] ) ) {
                return $content[ $key ]['tool'];
            }
        }
        return self::plugin_tool_for( $method, $route );
    }

    private static function content_map(): array {
        if ( null !== self::$call_content_map ) {
            return self::$call_content_map;
        }
        $map     = array();
        $claimed = array();
        foreach ( array_keys( self::MAP ) as $key ) {
            $claimed += array_fill_keys( self::method_keys( $key ), true );
        }
        $objects = array(
            'post_type' => function_exists( 'get_post_types' ) ? (array) \get_post_types( array(), 'objects' ) : array(),
            'taxonomy'  => function_exists( 'get_taxonomies' ) ? (array) \get_taxonomies( array(), 'objects' ) : array(),
        );
        foreach ( $objects as $kind => $registered ) {
            foreach ( $registered as $name => $object ) {
                if ( ! is_object( $object ) || empty( $object->show_in_rest ) || ( method_exists( $object, 'get_rest_controller' ) && ! is_object( $object->get_rest_controller() ) ) ) {
                    continue;
                }
                $namespace = ! empty( $object->rest_namespace ) && is_string( $object->rest_namespace ) ? trim( $object->rest_namespace, '/' ) : 'wp/v2';
                $base      = ! empty( $object->rest_base ) && is_string( $object->rest_base ) ? $object->rest_base : (string) $name;
                $route     = strtolower( Route_Catalogue::display( '/' . $namespace . '/' . $base ) );
                foreach ( self::CONTENT_ROUTES[ $kind ] as $template => $tool ) {
                    $reaches = 'taxonomy' === $kind || self::post_type_reaches( (string) $name, $namespace, $base, $template );
                    foreach ( self::method_keys( str_replace( '{base}', $route, $template ) ) as $key ) {
                        if ( $reaches && ! isset( $claimed[ $key ] ) ) {
                            $map[ $key ] = array(
                                'tool'      => $tool,
                                'post_type' => 'post_type' === $kind ? (string) $name : '',
                                'taxonomy'  => 'taxonomy' === $kind ? (string) $name : '',
                                'template'  => $template,
                            );
                        }
                        $claimed[ $key ] = true;
                    }
                }
            }
        }
        return $map;
    }

    private static function method_keys( string $key ): array {
        list( $method, $route ) = explode( ' ', $key, 2 );
        if ( 'WRITE' !== $method ) {
            return array( $key );
        }
        return array( 'POST ' . $route, 'PUT ' . $route, 'PATCH ' . $route );
    }

    private static function post_type_reaches( string $name, string $namespace, string $base, string $template ): bool {
        if ( 1 !== preg_match( '/^[A-Za-z0-9_-]+\z/', $base ) ) {
            return false;
        }
        if ( ! in_array( $namespace, array( 'wp/v2', \Easy_MCP_AI\Tools\Hidden_Post_Types::POST_TYPE_NAMESPACE ), true ) && ! in_array( self::CONTENT_ROUTES['post_type'][ $template ], self::REVISION_TOOLS, true ) ) {
            return false;
        }
        if ( ! \Easy_MCP_AI\Tools\Post_Type_Rest_Base::is_builtin( $name ) ) {
            return true;
        }
        if ( 'POST {base}' === $template ) {
            return false;
        }
        return ! array_key_exists( $name, self::BUILTIN_UNREACHED ) || ( null !== self::BUILTIN_UNREACHED[ $name ] && ! in_array( $template, self::BUILTIN_UNREACHED[ $name ], true ) );
    }
}
