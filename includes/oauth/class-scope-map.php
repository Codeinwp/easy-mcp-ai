<?php
namespace Easy_MCP_AI\OAuth;

use Easy_MCP_AI\Tools\Dynamic_Tool_Registrar;
use Easy_MCP_AI\Privileged\Privileged_Groups;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Scope_Map {

    const SCOPE_MAP = array(
        'mcp:posts:read'         => array( 'wp_get_post', 'wp_list_posts', 'wp_get_page', 'wp_list_pages', 'wp_list_revisions', 'wp_get_revision', 'wp_get_post_meta', 'wp_get_post_types', 'wp_get_post_statuses', 'wp_count_posts', 'wp_get_post_full', 'wp_get_post_blocks', 'wp_find_in_post', 'wp_find_in_site', 'wp_create_preview_link', 'wp_get_page_layout', 'wp_list_layout_elements', 'wp_list_elementor_addon_templates', 'wp_elementor_get_popup', 'wp_elementor_list_theme_templates', 'wp_oceanwp_get_page_settings', 'wp_list_languages', 'wp_get_translations', 'blocks_execute', 'blocks_schema_get', 'atomic_wind_context', 'blocks_get', 'blocks_list_posts' ),
        'mcp:posts:write'        => array( 'wp_create_post', 'wp_update_post', 'wp_delete_post', 'wp_create_page', 'wp_update_page', 'wp_delete_page', 'wp_delete_revision', 'wp_restore_revision', 'wp_update_post_meta', 'wp_delete_post_meta', 'wp_get_post_statuses', 'wp_add_post_terms', 'wp_replace_in_post', 'wp_update_post_blocks', 'wp_duplicate_post', 'wp_republish_post', 'wp_update_page_layout', 'wp_elementor_update_popup', 'wp_elementor_save_theme_template', 'wp_oceanwp_update_page_settings', 'wp_link_translations', 'blocks_publish', 'blocks_edit' ),
        'mcp:cpt:read'           => array( 'wp_list_cpt_items', 'wp_get_cpt_item' ),
        'mcp:cpt:write'          => array( 'wp_create_cpt_item', 'wp_update_cpt_item', 'wp_delete_cpt_item' ),
        'mcp:media:read'         => array( 'wp_get_media', 'wp_list_media', 'wp_count_media', 'wp_audit_media_sizes', 'wp_list_media_files' ),
        'mcp:media:write'        => array( 'wp_upload_media', 'wp_update_media', 'wp_delete_media', 'wp_upload_media_from_url', 'wp_edit_media_image', 'wp_regenerate_media_sizes' ),
        'mcp:taxonomies:read'    => array( 'wp_get_category', 'wp_list_categories', 'wp_get_tag', 'wp_list_tags', 'wp_get_taxonomies', 'wp_count_terms', 'wp_get_term', 'wp_list_terms' ),
        'mcp:taxonomies:write'   => array( 'wp_create_category', 'wp_update_category', 'wp_delete_category', 'wp_create_tag', 'wp_update_tag', 'wp_delete_tag', 'wp_create_term', 'wp_update_term', 'wp_delete_term' ),
        'mcp:term_meta:read'     => array( 'wp_get_term_meta' ),
        'mcp:term_meta:write'    => array( 'wp_update_term_meta', 'wp_replace_in_term_meta', 'wp_delete_term_meta' ),
        'mcp:user_meta:read'     => array( 'wp_get_user_meta' ),
        'mcp:user_meta:write'    => array( 'wp_update_user_meta', 'wp_delete_user_meta' ),
        'mcp:comments:read'      => array( 'wp_get_comment', 'wp_list_comments' ),
        'mcp:comments:write'     => array(
            'wp_create_comment', 'wp_update_comment', 'wp_delete_comment',
            'wp_approve_comment', 'wp_unapprove_comment', 'wp_spam_comment', 'wp_unspam_comment',
            'wp_trash_comment', 'wp_untrash_comment', 'wp_reply_to_comment', 'wp_bulk_moderate_comments',
        ),
        'mcp:users:read'         => array( 'wp_get_user', 'wp_list_users' ),
        'mcp:user_create:write'  => array( 'wp_create_user' ),
        'mcp:user_update:write'  => array( 'wp_update_user' ),
        'mcp:user_delete:write'  => array( 'wp_delete_user' ),
        'mcp:menus:read'         => array( 'wp_get_menu', 'wp_list_menus', 'wp_list_menu_items' ),
        'mcp:menus:write'        => array( 'wp_create_menu', 'wp_update_menu', 'wp_delete_menu', 'wp_create_menu_item', 'wp_update_menu_item', 'wp_delete_menu_item', 'wp_reorder_menu_items' ),
        'mcp:blocks:read'        => array( 'wp_get_block', 'wp_list_blocks', 'wp_list_patterns', 'wp_get_template', 'wp_list_templates', 'wp_get_global_styles', 'wp_get_active_theme', 'wp_list_themes', 'wp_list_block_types', 'blocks_site_styles' ),
        'mcp:blocks:write'       => array( 'wp_create_block', 'wp_update_block', 'wp_delete_block' ),
        'mcp:appearance:read'    => array( 'wp_get_theme_mods', 'wp_get_custom_css', 'wp_oceanwp_get_modules', 'wp_gp_list_elements', 'wp_gp_get_element' ),
        'mcp:appearance:write'   => array( 'wp_update_template', 'wp_update_global_styles', 'wp_update_theme_mod', 'wp_delete_theme_mod', 'wp_update_custom_css', 'wp_oceanwp_update_modules', 'wp_gp_create_element', 'wp_gp_update_element' ),
        'mcp:widgets:read'       => array( 'wp_list_sidebars', 'wp_list_widgets', 'wp_get_widget', 'wp_list_widget_types' ),
        'mcp:widgets:write'      => array( 'wp_create_widget', 'wp_update_widget', 'wp_delete_widget' ),
        'mcp:plugins:read'       => array( 'wp_list_plugins', 'wp_list_plugin_updates' ),
        'mcp:plugins:write'      => array( 'wp_activate_plugin', 'wp_deactivate_plugin', 'wp_update_plugin' ),
        'mcp:plugin_files:write' => array( 'wp_install_plugin', 'wp_delete_plugin', 'wp_uninstall_plugin' ),
        'mcp:themes:read'        => array( 'wp_list_themes', 'wp_get_active_theme' ),
        'mcp:themes:write'       => array( 'wp_switch_theme', 'wp_update_theme' ),
        'mcp:theme_files:write'  => array( 'wp_install_theme', 'wp_delete_theme' ),
        'mcp:settings:read'      => array( 'wp_get_site_settings', 'wp_get_elementor_addon_modules' ),
        'mcp:settings:write'     => array( 'wp_update_site_settings', 'wp_update_elementor_addon_modules' ),
        'mcp:woocommerce:read'   => array( 'wp_wc_get_product', 'wp_wc_list_products', 'wp_wc_get_order', 'wp_wc_list_orders', 'wp_wc_get_customer', 'wp_wc_list_customers', 'wp_wc_list_coupons', 'wp_wc_get_coupon', 'wp_wc_list_order_notes', 'wp_wc_list_order_refunds', 'wp_wc_list_payment_gateways', 'wp_wc_list_shipping_methods', 'wp_wc_list_shipping_zones', 'wp_wc_list_tax_rates', 'wp_wc_list_webhooks', 'wp_wc_list_product_categories', 'wp_wc_list_product_variations', 'wp_wc_get_product_variation', 'wp_wc_list_product_attributes', 'wp_wc_report_sales', 'wp_wc_report_orders', 'wp_wc_report_products', 'wp_wc_report_customers', 'wp_wc_report_top_sellers', 'wp_wc_list_logs', 'wp_wc_get_log', 'wp_wc_get_store_settings', 'wp_wc_list_countries', 'wp_wc_list_shipping_classes', 'wp_wc_list_tax_classes' ),
        'mcp:woocommerce:write'  => array( 'wp_wc_create_product', 'wp_wc_update_product', 'wp_wc_delete_product', 'wp_wc_create_order', 'wp_wc_update_order', 'wp_wc_create_order_note', 'wp_wc_create_customer', 'wp_wc_update_customer', 'wp_wc_delete_customer', 'wp_wc_create_coupon', 'wp_wc_update_coupon', 'wp_wc_delete_coupon', 'wp_wc_create_product_variation', 'wp_wc_update_product_variation', 'wp_wc_delete_product_variation', 'wp_wc_batch_update_products', 'wp_wc_batch_update_orders', 'wp_wc_batch_update_variations', 'wp_wc_create_product_attribute', 'wp_wc_delete_product_attribute', 'wp_wc_set_product_attributes' ),
        'mcp:wc_webhooks:write'  => array( 'wp_wc_create_webhook', 'wp_wc_update_webhook', 'wp_wc_delete_webhook' ),
        'mcp:wc_store:write'     => array( 'wp_wc_update_store_settings', 'wp_wc_create_shipping_zone', 'wp_wc_update_shipping_zone', 'wp_wc_delete_shipping_zone', 'wp_wc_add_shipping_method', 'wp_wc_update_shipping_method', 'wp_wc_delete_shipping_method', 'wp_wc_create_shipping_class', 'wp_wc_update_shipping_class', 'wp_wc_delete_shipping_class', 'wp_wc_update_payment_gateway', 'wp_wc_create_tax_rate', 'wp_wc_update_tax_rate', 'wp_wc_delete_tax_rate', 'wp_wc_create_tax_class', 'wp_wc_delete_tax_class' ),
        'mcp:acf:read'           => array( 'wp_acf_get_fields', 'wp_acf_get_term_fields', 'wp_acf_get_user_fields', 'wp_acf_list_field_groups', 'wp_acf_get_field_definitions' ),
        'mcp:acf:write'          => array( 'wp_acf_update_fields', 'wp_acf_update_user_fields', 'wp_acf_update_term_fields', 'wp_acf_update_field_definition', 'wp_acf_update_field_group', 'wp_acf_repair_field_keys' ),
        'mcp:acf_posts:write'    => array( 'wp_acf_update_fields' ),
        'mcp:buddypress:read'    => array( 'wp_bp_list_activity', 'wp_bp_list_groups', 'wp_bp_get_group', 'wp_bp_list_group_members', 'wp_bp_list_members', 'wp_bp_get_member', 'wp_bp_list_message_threads', 'wp_bp_get_message_thread' ),
        'mcp:buddypress:write'   => array( 'wp_bp_create_activity', 'wp_bp_delete_activity' ),
        'mcp:events:read'        => array( 'wp_tec_list_events', 'wp_tec_get_event', 'wp_tec_list_venues', 'wp_tec_get_venue', 'wp_tec_list_organizers' ),
        'mcp:events:write'       => array( 'wp_tec_create_event', 'wp_tec_update_event', 'wp_tec_delete_event', 'wp_tec_create_venue', 'wp_tec_create_organizer' ),
        'mcp:redirection:read'   => array( 'wp_redirection_list_redirects', 'wp_redirection_get_redirect', 'wp_redirection_list_groups', 'wp_redirection_list_404s' ),
        'mcp:redirection:write'  => array( 'wp_redirection_create_redirect', 'wp_redirection_update_redirect', 'wp_redirection_delete_redirects' ),
        'mcp:301redirects:read'  => array( 'wp_301_list_redirects', 'wp_301_list_404s' ),
        'mcp:301redirects:write' => array( 'wp_301_create_redirect', 'wp_301_update_redirect', 'wp_301_delete_redirects' ),
        'mcp:sitekit:read'       => array( 'wp_sitekit_get_status', 'wp_sitekit_ga_run_report', 'wp_sitekit_ga_list_key_events', 'wp_sitekit_gsc_query_performance' ),
        'mcp:divi:read'          => array( 'wp_divi_get_theme_options', 'wp_divi_list_theme_builder', 'wp_divi_get_design_data' ),
        'mcp:divi:write'         => array( 'wp_divi_update_theme_options', 'wp_divi_update_global_colors', 'wp_divi_update_global_fonts', 'wp_divi_update_global_variables', 'wp_divi_update_preset' ),
        'mcp:cf7:read'           => array( 'wp_cf7_list_forms', 'wp_cf7_get_form' ),
        'mcp:cf7:write'          => array( 'wp_cf7_create_form', 'wp_cf7_update_form', 'wp_cf7_delete_form' ),
        'mcp:smartslider:read'   => array( 'wp_smartslider_list_sliders', 'wp_smartslider_get_slider', 'wp_smartslider_get_slide' ),
        'mcp:smartslider:write'  => array( 'wp_smartslider_update_slide', 'wp_smartslider_reorder_slides', 'wp_smartslider_duplicate_slide', 'wp_smartslider_delete_slide' ),
        'mcp:revslider:read'     => array( 'wp_revslider_list_sliders', 'wp_revslider_get_slider', 'wp_revslider_get_slide' ),
        'mcp:revslider:write'    => array( 'wp_revslider_update_layers' ),
        'mcp:wpforms:read'       => array( 'wp_wpforms_get_form_fields' ),
        'mcp:wpforms:write'      => array( 'wp_wpforms_add_field', 'wp_wpforms_update_field', 'wp_wpforms_delete_field', 'wp_wpforms_move_field', 'wp_wpforms_delete_form', 'wp_wpforms_restore_form', 'wp_wpforms_update_notification', 'wp_wpforms_set_choice_defaults' ),
        'mcp:rafflepress:read'   => array( 'wp_rafflepress_list_giveaways' ),
        'mcp:rafflepress:write'  => array( 'wp_rafflepress_duplicate_giveaway' ),
        'mcp:linkwhisper:read'   => array( 'wp_linkwhisper_list_autolink_rules', 'wp_linkwhisper_get_autolink_rule' ),
        'mcp:linkwhisper:write'  => array( 'wp_linkwhisper_create_autolink_rules', 'wp_linkwhisper_update_autolink_rules', 'wp_linkwhisper_delete_autolink_rules', 'wp_linkwhisper_run_autolink_rules' ),
        'mcp:fluentform:read'    => array( 'wp_fluentform_get_form_fields', 'wp_fluentform_get_form_settings' ),
        'mcp:fluentform:write'   => array( 'wp_fluentform_update_field', 'wp_fluentform_add_field', 'wp_fluentform_delete_field', 'wp_fluentform_move_field', 'wp_fluentform_update_form_settings' ),
        'mcp:forminator:read'    => array( 'wp_forminator_list_forms', 'wp_forminator_get_form' ),
        'mcp:forminator:write'   => array( 'wp_forminator_add_field', 'wp_forminator_update_field', 'wp_forminator_move_field', 'wp_forminator_delete_field' ),
        'mcp:avadaforms:read'    => array( 'wp_avada_list_forms', 'wp_avada_get_form' ),
        'mcp:avadaforms:write'   => array( 'wp_avada_update_form_settings', 'wp_avada_update_field', 'wp_avada_add_field', 'wp_avada_move_field', 'wp_avada_delete_field' ),
        'mcp:lifterlms:write'    => array( 'wp_lifterlms_duplicate_quiz' ),
        'mcp:loco:read'          => array( 'wp_loco_list_files', 'wp_loco_get_translations' ),
        'mcp:loco:write'         => array( 'wp_loco_update_translations' ),
        'mcp:translatepress:read'  => array( 'wp_translatepress_list_strings' ),
        'mcp:translatepress:write' => array( 'wp_translatepress_update_translations' ),
        'mcp:polylang:read'      => array( 'wp_polylang_get_settings' ),
        'mcp:polylang:write'     => array( 'wp_polylang_update_settings', 'wp_polylang_add_language', 'wp_polylang_update_language', 'wp_polylang_delete_language', 'wp_polylang_set_missing_languages' ),
        'mcp:jobmanager:read'    => array( 'wp_jobmanager_list_listings', 'wp_jobmanager_get_listing', 'wp_jobmanager_get_settings' ),
        'mcp:jobmanager:write'   => array( 'wp_jobmanager_create_listing', 'wp_jobmanager_update_listing', 'wp_jobmanager_duplicate_listing', 'wp_jobmanager_update_settings' ),
        'mcp:givewp:read'        => array( 'wp_givewp_list_campaigns', 'wp_givewp_get_campaign', 'wp_givewp_list_donations', 'wp_givewp_get_donation', 'wp_givewp_list_donors', 'wp_givewp_get_donor', 'wp_givewp_list_subscriptions', 'wp_givewp_list_forms', 'wp_givewp_list_notes' ),
        'mcp:givewp:write'       => array( 'wp_givewp_create_campaign', 'wp_givewp_update_campaign', 'wp_givewp_merge_campaigns', 'wp_givewp_update_donation', 'wp_givewp_refund_donation', 'wp_givewp_update_donor', 'wp_givewp_cancel_subscription', 'wp_givewp_add_note', 'wp_givewp_update_note', 'wp_givewp_delete_note' ),
        'mcp:mailster:read'      => array( 'wp_mailster_list_campaigns', 'wp_mailster_get_campaign', 'wp_mailster_list_lists', 'wp_mailster_list_templates' ),
        'mcp:mailster:write'     => array( 'wp_mailster_create_draft', 'wp_mailster_update_draft', 'wp_mailster_duplicate_campaign', 'wp_mailster_send_test' ),
        'mcp:cptui:read'         => array( 'wp_cptui_list_definitions', 'wp_cptui_get_post_type', 'wp_cptui_get_taxonomy' ),
        'mcp:cptui:write'        => array( 'wp_cptui_create_post_type', 'wp_cptui_update_post_type', 'wp_cptui_delete_post_type', 'wp_cptui_create_taxonomy', 'wp_cptui_update_taxonomy', 'wp_cptui_delete_taxonomy' ),
        'mcp:mailsmtp:read'      => array( 'wp_mailsmtp_get_settings' ),
        'mcp:mailsmtp:write'     => array( 'wp_mailsmtp_update_settings' ),
        'mcp:swatches:read'      => array( 'wp_swatches_get_attribute', 'wp_swatches_get_settings' ),
        'mcp:swatches:write'     => array( 'wp_swatches_update_attribute', 'wp_swatches_update_terms', 'wp_swatches_update_settings' ),
        'mcp:yithwishlist:read'  => array( 'wp_yith_wishlist_list_products', 'wp_yith_wishlist_get_customer_wishlists', 'wp_yith_wishlist_get_settings' ),
        'mcp:yithwishlist:write' => array( 'wp_yith_wishlist_update_settings' ),
        'mcp:wordfence:read'     => array( 'wp_wordfence_get_scan_issues', 'wp_wordfence_get_live_traffic' ),
        'mcp:sgsecurity:read'    => array( 'wp_sgs_get_status', 'wp_sgs_list_blocked', 'wp_sgs_list_activity' ),
        'mcp:sucuri:read'        => array( 'wp_sucuri_get_status', 'wp_sucuri_list_logins', 'wp_sucuri_list_events' ),
        'mcp:siteguard:read'     => array( 'wp_siteguard_get_status', 'wp_siteguard_list_lockouts', 'wp_siteguard_list_logins' ),
        'mcp:akismet:read'       => array( 'wp_akismet_get_comment_verdicts' ),
        'mcp:akismet:write'      => array( 'wp_akismet_check_pending_comments' ),
        'mcp:litespeed:read'     => array( 'wp_litespeed_get_settings' ),
        'mcp:litespeed:write'    => array( 'wp_litespeed_update_settings' ),
        'mcp:w3tc:read'          => array( 'wp_w3tc_get_settings' ),
        'mcp:w3tc:write'         => array( 'wp_w3tc_update_settings' ),
        'mcp:maillog:read'       => array( 'wp_mail_logging_list_emails', 'wp_mail_logging_get_email' ),
        'mcp:activitylog:read'   => array( 'wp_wsal_list_events', 'wp_wsal_get_event', 'wp_wsal_summarize_events', 'wp_wsal_list_event_types' ),
        'mcp:estatik:read'       => array( 'wp_estatik_list_fields', 'wp_estatik_get_property', 'wp_estatik_list_properties' ),
        'mcp:estatik:write'      => array( 'wp_estatik_update_property' ),
        'mcp:tablepress:read'    => array( 'wp_tablepress_list_tables', 'wp_tablepress_get_table' ),
        'mcp:tablepress:write'   => array( 'wp_tablepress_create_table', 'wp_tablepress_update_table', 'wp_tablepress_copy_table', 'wp_tablepress_delete_table' ),
        'mcp:newsletter:read'    => array( 'wp_newsletter_list_newsletters', 'wp_newsletter_get_newsletter', 'wp_newsletter_list_lists' ),
        'mcp:newsletter:write'   => array( 'wp_newsletter_create_draft', 'wp_newsletter_update_draft', 'wp_newsletter_duplicate_newsletter', 'wp_newsletter_send_test' ),
        'mcp:updraftplus:read'   => array( 'wp_updraftplus_list_backups', 'wp_updraftplus_get_backup_status' ),
        'mcp:updraftplus:write'  => array( 'wp_updraftplus_start_backup' ),
        'mcp:wpvivid:read'       => array( 'wp_wpvivid_list_backups', 'wp_wpvivid_get_backup_status' ),
        'mcp:wpvivid:write'      => array( 'wp_wpvivid_start_backup' ),
        'mcp:pods:read'          => array( 'wp_pods_list_pods', 'wp_pods_get_pod', 'wp_pods_list_items', 'wp_pods_get_item', 'wp_pods_get_field_values' ),
        'mcp:pods:write'         => array( 'wp_pods_create_pod', 'wp_pods_update_pod', 'wp_pods_delete_pod', 'wp_pods_create_group', 'wp_pods_update_group', 'wp_pods_delete_group', 'wp_pods_create_field', 'wp_pods_update_field', 'wp_pods_delete_field', 'wp_pods_create_item', 'wp_pods_update_item', 'wp_pods_delete_item', 'wp_pods_update_field_values' ),
        'mcp:ase:read'           => array( 'wp_ase_list_definitions', 'wp_ase_get_definition', 'wp_ase_get_field_values' ),
        'mcp:ase:write'          => array( 'wp_ase_create_definition', 'wp_ase_update_definition', 'wp_ase_delete_definition', 'wp_ase_update_field_values' ),
        'mcp:jetengine:read'     => array( 'wp_jetengine_get_profile_builder', 'wp_jetengine_list_definitions', 'wp_jetengine_get_definition', 'wp_jetengine_list_modules', 'wp_jetengine_list_macros', 'wp_jetengine_list_cct_items', 'wp_jetengine_get_cct_item', 'wp_jetengine_get_options_page', 'wp_jetengine_list_related_items' ),
        'mcp:jetengine:write'    => array( 'wp_jetengine_update_profile_builder', 'wp_jetengine_create_profile_subpage', 'wp_jetengine_update_profile_subpage', 'wp_jetengine_delete_profile_subpage', 'wp_jetengine_create_definition', 'wp_jetengine_update_definition', 'wp_jetengine_delete_definition', 'wp_jetengine_update_modules', 'wp_jetengine_create_cct_item', 'wp_jetengine_update_cct_item', 'wp_jetengine_delete_cct_item', 'wp_jetengine_update_options_page', 'wp_jetengine_connect_items', 'wp_jetengine_disconnect_items' ),
        'mcp:yoast:read'         => array( 'wp_yoast_get_post_seo', 'wp_yoast_get_head', 'wp_yoast_get_term_seo', 'wp_yoast_get_settings', 'wp_yoast_get_llms_txt' ),
        'mcp:yoast:write'        => array( 'wp_yoast_update_post_seo', 'wp_yoast_update_term_seo', 'wp_yoast_update_settings', 'wp_yoast_update_llms_txt' ),
        'mcp:aioseo:read'        => array( 'wp_aioseo_get_post_seo', 'wp_aioseo_get_breadcrumb', 'wp_aioseo_get_search_appearance' ),
        'mcp:aioseo:write'       => array( 'wp_aioseo_update_post_seo', 'wp_aioseo_update_search_appearance' ),
        'mcp:rankmath:read'      => array( 'wp_rm_get_post_seo', 'wp_rm_get_head', 'wp_rm_list_redirects', 'wp_rm_get_redirect', 'wp_rm_get_settings' ),
        'mcp:rankmath:write'     => array( 'wp_rm_update_post_seo', 'wp_rm_update_post_schema', 'wp_rm_create_redirect', 'wp_rm_update_redirect', 'wp_rm_delete_redirects', 'wp_rm_update_settings' ),
        'mcp:seopress:read'      => array( 'wp_seopress_get_post_seo', 'wp_seopress_get_content_analysis', 'wp_seopress_get_term_seo' ),
        'mcp:seopress:write'     => array( 'wp_seopress_update_post_title_desc', 'wp_seopress_update_post_robots', 'wp_seopress_update_post_social', 'wp_seopress_update_post_keywords' ),
        'mcp:slimseo:read'       => array( 'wp_slimseo_get_post_seo' ),
        'mcp:slimseo:write'      => array( 'wp_slimseo_update_post_seo' ),
        'mcp:tsf:read'           => array( 'wp_tsf_get_post_seo' ),
        'mcp:tsf:write'          => array( 'wp_tsf_update_post_seo' ),
        'mcp:squirrly:read'      => array( 'wp_squirrly_get_site_settings' ),
        'mcp:squirrly:write'     => array( 'wp_squirrly_update_site_settings' ),
        'mcp:gsc:read'           => array( 'wp_gsc_list_sites', 'wp_gsc_get_site', 'wp_gsc_query_performance', 'wp_gsc_list_sitemaps', 'wp_gsc_get_sitemap', 'wp_gsc_inspect_url' ),
        'mcp:gsc:write'          => array( 'wp_gsc_submit_sitemap', 'wp_gsc_delete_sitemap' ),
        'mcp:ga:read'            => array( 'wp_ga_list_account_summaries', 'wp_ga_get_property', 'wp_ga_list_data_streams', 'wp_ga_list_custom_dimensions', 'wp_ga_list_custom_metrics', 'wp_ga_list_conversion_events', 'wp_ga_get_metadata', 'wp_ga_run_report', 'wp_ga_run_pivot_report', 'wp_ga_run_realtime_report', 'wp_ga_check_compatibility' ),
        'mcp:ga:write'           => array( 'wp_ga_create_key_event', 'wp_ga_delete_key_event' ),
        'mcp:dfs:read'           => array(
            'wp_dfs_serp_google_organic_live',
            'wp_dfs_keywords_search_volume_live',
            'wp_dfs_labs_keywords_for_site_live',
            'wp_dfs_labs_ranked_keywords_live',
            'wp_dfs_backlinks_summary_live',
            'wp_dfs_backlinks_referring_domains_live',
            'wp_dfs_backlinks_domain_pages_live',
            'wp_dfs_backlinks_live',
            'wp_dfs_on_page_instant_pages',
            'wp_dfs_account_balance',
        ),
        'mcp:rest:read'          => array( 'wp_rest_routes', 'wp_rest_read' ),
        'mcp:rest:write'         => array( 'wp_rest_write' ),
        'mcp:rest_delete:write'  => array( 'wp_rest_delete' ),
        'mcp:history:read'       => array( 'wp_history_list', 'wp_history_get', 'wp_history_diff' ),
        'mcp:history:write'      => array( 'wp_history_apply' ),
        'mcp:audit:read'         => array( 'wp_audit_list' ),
        'mcp:site_health:read'   => array( 'wp_get_site_health', 'wp_list_cron_events', 'wp_get_error_log', 'wp_get_easy_mcp_diagnostics' ),
        'mcp:site_health:write'  => array( 'wp_run_cron_event' ),
        'mcp:cache:write'        => array( 'wp_clear_cache' ),
        'mcp:mail:write'         => array( 'wp_send_email' ),
        'mcp:core_update:write'  => array( 'wp_update_core' ),
        'mcp:cli:write'          => array( 'wp_cli_run' ),
        'mcp:semrush:read'       => array(
            'wp_semrush_domain_overview',
            'wp_semrush_domain_organic_keywords',
            'wp_semrush_competitors_organic',
            'wp_semrush_keyword_overview',
            'wp_semrush_related_keywords',
            'wp_semrush_keyword_difficulty',
            'wp_semrush_phrase_questions',
            'wp_semrush_backlinks_overview',
            'wp_semrush_backlinks',
            'wp_semrush_referring_domains',
            'wp_semrush_anchors',
            'wp_semrush_url_organic_keywords',
            'wp_semrush_api_units_balance',
        ),
        'mcp:ahrefs:read'        => array(
            'wp_ahrefs_domain_rating_free',
        ),
        'mcp:seranking:read'     => array(
            'wp_seranking_account_balance',
            'wp_seranking_domain_overview',
            'wp_seranking_domain_overview_worldwide',
            'wp_seranking_domain_keywords',
            'wp_seranking_domain_competitors',
            'wp_seranking_domain_keyword_comparison',
            'wp_seranking_domain_pages',
            'wp_seranking_keyword_research',
            'wp_seranking_keywords_overview',
            'wp_seranking_backlinks_summary',
            'wp_seranking_backlinks_list',
            'wp_seranking_backlinks_domain_authority',
            'wp_seranking_ai_overview',
            'wp_seranking_ai_discover_brand',
            'wp_seranking_ai_prompts',
        ),
    );

    const CROSS_CATEGORY_READ_TOOLS = array( 'wp_search', 'wp_search_posts' );

    const CROSS_CATEGORY_WRITE_TOOLS = array( 'wp_approve_operation', 'wp_deny_operation' );

    const LEGACY_SCOPE_UPGRADES = array(
        'mcp:users:write' => array( 'mcp:user_create:write', 'mcp:user_update:write', 'mcp:user_delete:write' ),
    );

    const CORE_CATEGORIES = array( 'posts', 'cpt', 'media', 'taxonomies', 'term_meta', 'comments', 'users', 'user_meta', 'menus', 'blocks' );

    const PLUGIN_CATEGORIES = array(
        'woocommerce' => 'WooCommerce',
        'wc_webhooks' => 'WooCommerce',
        'wc_store'    => 'WooCommerce',
        'acf'         => 'Advanced Custom Fields',
        'acf_posts'   => 'Advanced Custom Fields',
        'buddypress'  => 'BuddyPress',
        'events'      => 'The Events Calendar',
        'redirection' => 'Redirection',
        '301redirects' => '301 Redirects',
        'sitekit'     => 'Site Kit by Google',
        'divi'        => 'Divi',
        'cf7'         => 'Contact Form 7',
        'smartslider' => 'Smart Slider 3',
        'revslider'   => 'Slider Revolution',
        'wpforms'     => 'WPForms',
        'rafflepress' => 'RafflePress',
        'linkwhisper' => 'Link Whisper',
        'fluentform'  => 'Fluent Forms',
        'forminator'  => 'Forminator',
        'avadaforms'  => 'Avada Forms',
        'lifterlms'   => 'LifterLMS',
        'loco'        => 'Loco Translate',
        'translatepress' => 'TranslatePress',
        'polylang'    => 'Polylang',
        'jobmanager'  => 'WP Job Manager',
        'givewp'      => 'GiveWP',
        'mailster'    => 'Mailster',
        'mailsmtp'    => 'WP Mail SMTP',
        'swatches'    => 'Variation Swatches for WooCommerce',
        'yithwishlist' => 'YITH WooCommerce Wishlist',
        'wordfence'   => 'Wordfence Security',
        'sgsecurity'  => 'SiteGround Security',
        'sucuri'      => 'Sucuri Security',
        'siteguard'   => 'SiteGuard WP Plugin',
        'akismet'     => 'Akismet Anti-spam',
        'litespeed'   => 'LiteSpeed Cache',
        'w3tc'        => 'W3 Total Cache',
        'maillog'     => 'WP Mail Logging',
        'activitylog' => 'WP Activity Log',
        'estatik'     => 'Estatik',
        'tablepress'  => 'TablePress',
        'newsletter'  => 'The Newsletter Plugin',
        'updraftplus' => 'UpdraftPlus',
        'wpvivid'     => 'WPvivid Backup',
        'pods'        => 'Pods',
        'ase'         => 'Admin and Site Enhancements',
        'jetengine'   => 'JetEngine',
        'cptui'       => 'Custom Post Type UI',
        'yoast'       => 'Yoast SEO',
        'aioseo'      => 'All in One SEO',
        'rankmath'    => 'Rank Math SEO',
        'gsc'         => 'Google Search Console',
        'ga'          => 'Google Analytics',
        'dfs'         => 'DataforSEO',
        'semrush'     => 'Semrush',
        'ahrefs'      => 'Ahrefs (DR)',
        'seranking'   => 'SE Ranking',
        'seopress'    => 'SEOPress',
        'slimseo'     => 'Slim SEO',
        'tsf'         => 'The SEO Framework',
        'squirrly'    => 'Squirrly SEO',
    );

    const PLUGIN_DETECTION_CLASSES = array(
        'woocommerce' => array( 'WooCommerce' ),
        'wc_webhooks' => array( 'WooCommerce' ),
        'wc_store'    => array( 'WooCommerce' ),
        'acf'         => array( 'ACF' ),
        'acf_posts'   => array( 'ACF' ),
        'buddypress'  => array( 'BuddyPress' ),
        'events'      => array( 'Tribe__Events__Main' ),
        'redirection' => array( 'Red_Item' ),
        '301redirects' => array( 'EPS_Redirects' ),
        'sitekit'     => array( 'Google\\Site_Kit\\Plugin' ),
        'divi'        => array(),
        'cf7'         => array( 'WPCF7_ContactForm' ),
        'smartslider' => array( 'Nextend\\SmartSlider3\\SmartSlider3Info' ),
        'revslider'   => array( 'RevSliderFront' ),
        'wpforms'     => array( 'WPForms_Form_Handler' ),
        'rafflepress' => array( 'RafflePress_Notifications' ),
        'linkwhisper' => array( 'Wpil_Keyword' ),
        'fluentform'  => array( 'FluentForm\\App\\Modules\\MCP\\MCPInit' ),
        'forminator'  => array( 'Forminator_API' ),
        'avadaforms'  => array( 'Fusion_Form_Builder' ),
        'lifterlms'   => array( 'LifterLMS' ),
        'loco'        => array( 'Loco_package_Plugin' ),
        'translatepress' => array( 'TRP_Translate_Press' ),
        'polylang'    => array( 'Polylang' ),
        'jobmanager'  => array( 'WP_Job_Manager_Post_Types' ),
        'givewp'      => array( 'Give\\Framework\\Permissions\\UserPermission' ),
        'mailster'    => array( 'Mailster' ),
        'mailsmtp'    => array( 'WPMailSMTP\\Options' ),
        'swatches'    => array(),
        'yithwishlist' => array(),
        'cptui'       => array(),
        'wordfence'   => array( 'wordfence' ),
        'sgsecurity'  => array( 'SG_Security\\Loader\\Loader' ),
        'sucuri'      => array( 'SucuriScan' ),
        'siteguard'   => array( 'SiteGuard_LoginHistory' ),
        'akismet'     => array( 'Akismet' ),
        'litespeed'   => array( 'LiteSpeed\\Core' ),
        'w3tc'        => array( 'W3TC\\Dispatcher' ),
        'maillog'     => array( 'No3x\\WPML\\Model\\WPML_Mail' ),
        'activitylog' => array( 'WSAL\\Entities\\Occurrences_Entity' ),
        'estatik'     => array( 'Es_Property' ),
        'tablepress'  => array( 'TablePress' ),
        'newsletter'  => array( 'NewsletterEmails' ),
        'updraftplus' => array( 'UpdraftPlus' ),
        'wpvivid'     => array( 'WPvivid' ),
        'pods'        => array( 'PodsAPI' ),
        'ase'         => array( 'ASENHA_CCT_Definition_Export_Import' ),
        'jetengine'   => array( 'Jet_Engine' ),
        'yoast'       => array( 'WPSEO_Options' ),
        'aioseo'      => array( 'AIOSEO\\Plugin\\AIOSEO' ),
        'rankmath'    => array( 'RankMath' ),
        'gsc'         => array(),
        'ga'          => array(),
        'dfs'         => array(),
        'semrush'     => array(),
        'ahrefs'      => array(),
        'seranking'   => array(),
        'seopress'    => array(),
        'slimseo'     => array( 'SlimSEO\\Container' ),
        'tsf'         => array(),
        'squirrly'    => array( 'SQ_Classes_Helpers_Tools' ),
    );

    public static function is_plugin_category_active( string $slug ): bool {
        if ( in_array( $slug, array( 'gsc', 'ga', 'dfs', 'semrush', 'seranking' ), true ) ) {
            return \Easy_MCP_AI\Provider_Credentials::is_configured( $slug );
        }
        if ( 'ahrefs' === $slug ) {
            return \Easy_MCP_AI\Provider_Credentials::is_configured( 'ahrefs' )
                && (bool) \get_option( 'easy_mcp_ai_ahrefs_enabled', false );
        }
        if ( 'seopress' === $slug ) {
            return \function_exists( 'seopress_get_service' );
        }
        if ( 'tsf' === $slug ) {
            return \function_exists( 'tsf' );
        }
        if ( 'divi' === $slug ) {
            return \function_exists( \Easy_MCP_AI\Meta\Providers\Divi_Meta_Provider::DETECT_FUNCTION );
        }
        if ( 'cptui' === $slug ) {
            return \function_exists( 'cptui_get_post_type_data' );
        }
        if ( 'swatches' === $slug ) {
            return array() !== \Easy_MCP_AI\Tools\Tool_Directories::variation_swatches();
        }
        if ( 'yithwishlist' === $slug ) {
            return array() !== \Easy_MCP_AI\Tools\Tool_Directories::yith_wishlist();
        }
        if ( ! isset( self::PLUGIN_DETECTION_CLASSES[ $slug ] ) ) {
            return false;
        }
        foreach ( self::PLUGIN_DETECTION_CLASSES[ $slug ] as $class ) {
            if ( class_exists( $class ) ) {
                return true;
            }
        }
        return false;
    }

    public static function get_map(): array {
        return self::SCOPE_MAP;
    }

    public static function apply_legacy_scope_upgrades( array $scopes ): array {
        $result = array();
        foreach ( $scopes as $scope ) {
            if ( isset( self::LEGACY_SCOPE_UPGRADES[ $scope ] ) ) {
                foreach ( self::LEGACY_SCOPE_UPGRADES[ $scope ] as $replacement ) {
                    if ( ! in_array( $replacement, $result, true ) ) {
                        $result[] = $replacement;
                    }
                }
            } elseif ( ! in_array( $scope, $result, true ) ) {
                $result[] = $scope;
            }
        }
        return $result;
    }

    public static function get_all_scopes(): array {
        $scopes     = array( 'mcp' );
        $categories = array();

        foreach ( array_keys( self::SCOPE_MAP ) as $leaf ) {
            $scopes[] = $leaf;
            $parts    = explode( ':', $leaf );
            $category = $parts[0] . ':' . $parts[1];
            $categories[ $category ] = true;
        }

        foreach ( array_keys( $categories ) as $cat ) {
            $scopes[] = $cat;
        }

        $scopes = array_merge( $scopes, self::get_dynamic_ability_scopes() );

        $scopes = array_merge( $scopes, Privileged_Groups::enabled_scopes() );

        return array_values( array_unique( $scopes ) );
    }

    public static function get_public_scopes(): array {
        $scopes     = array( 'mcp' );
        $categories = array();

        foreach ( array_keys( self::SCOPE_MAP ) as $leaf ) {
            $scopes[] = $leaf;
            $parts    = explode( ':', $leaf );
            $category = $parts[0] . ':' . $parts[1];
            $categories[ $category ] = true;
        }

        foreach ( array_keys( $categories ) as $cat ) {
            $scopes[] = $cat;
        }

        if ( array() !== Ability_Scopes::abilities() ) {
            $scopes[] = Ability_Scopes::ALL;
        }

        return array_values( array_unique( $scopes ) );
    }

    public static function get_dynamic_ability_scopes(): array {
        return Ability_Scopes::registered();
    }

    public static function resolve_allowed_tools( string $scope ): array {
        $scope_parts    = array_filter( array_map( 'trim', explode( ' ', $scope ) ) );
        $scope_parts    = self::apply_legacy_scope_upgrades( array_values( $scope_parts ) );
        $has_read_scope  = false;
        $has_write_scope = false;
        $privileged_tools = Privileged_Groups::tools_for_scopes( $scope_parts );
        $tools            = Ability_Scopes::tools_for( $scope_parts );

        foreach ( $scope_parts as $part ) {
            if ( Privileged_Groups::is_privileged_scope( $part ) ) {
                continue;
            }
            if ( 'mcp' === $part ) {
                return array_values( array_unique( array_merge( array( '*' ), $privileged_tools ) ) );
            }

            if ( Ability_Scopes::is_ability_scope( $part ) ) {
                continue;
            }

            if ( isset( self::SCOPE_MAP[ $part ] ) ) {
                $tools = array_merge( $tools, self::SCOPE_MAP[ $part ] );
                if ( substr( $part, -5 ) === ':read' ) {
                    $has_read_scope = true;
                }
                if ( substr( $part, -6 ) === ':write' ) {
                    $has_write_scope = true;
                }
                continue;
            }

            foreach ( self::SCOPE_MAP as $leaf_scope => $leaf_tools ) {
                if ( 0 === strpos( $leaf_scope, $part . ':' ) ) {
                    $tools = array_merge( $tools, $leaf_tools );
                    if ( substr( $leaf_scope, -5 ) === ':read' ) {
                        $has_read_scope = true;
                    }
                    if ( substr( $leaf_scope, -6 ) === ':write' ) {
                        $has_write_scope = true;
                    }
                }
            }
        }

        if ( $has_write_scope ) {
            $tools = array_merge( $tools, self::CROSS_CATEGORY_WRITE_TOOLS );
        }
        if ( $has_read_scope ) {
            $tools = array_merge( $tools, self::CROSS_CATEGORY_READ_TOOLS );
        }
        $tools = array_merge( $tools, $privileged_tools );

        return array_values( array_unique( $tools ) );
    }

    public static function expand_category_scopes( array $scopes ): array {
        $result = array();
        foreach ( Ability_Scopes::expand( $scopes ) as $scope ) {
            $leaves = array();
            if ( 'mcp' !== $scope && ! isset( self::SCOPE_MAP[ $scope ] ) && ! Ability_Scopes::is_ability_scope( $scope ) && ! Privileged_Groups::is_privileged_scope( $scope ) ) {
                foreach ( array_keys( self::SCOPE_MAP ) as $leaf ) {
                    if ( 0 === strpos( $leaf, $scope . ':' ) ) {
                        $leaves[] = $leaf;
                    }
                }
            }
            foreach ( array() === $leaves ? array( $scope ) : $leaves as $kept ) {
                if ( ! in_array( $kept, $result, true ) ) {
                    $result[] = $kept;
                }
            }
        }
        return $result;
    }

    public static function get_read_scopes(): array {
        $scopes = array();
        foreach ( array_keys( self::SCOPE_MAP ) as $scope ) {
            if ( ':read' === substr( $scope, -5 ) ) {
                $scopes[] = $scope;
            }
        }
        return $scopes;
    }

    public static function read_level_scopes(): array {
        return array_merge( self::get_read_scopes(), Ability_Scopes::read_leaves() );
    }

    public static function holds( array $held, string $scope ): bool {
        return in_array( $scope, $held, true ) || Ability_Scopes::holds( $held, $scope );
    }

    public static function missing( array $wanted, array $held ): array {
        $missing = array();
        foreach ( $wanted as $scope ) {
            if ( ! self::holds( $held, (string) $scope ) ) {
                $missing[] = (string) $scope;
            }
        }
        return $missing;
    }

    public static function valid_among( array $scopes ): array {
        $registered = self::get_all_scopes();
        $valid      = array();
        foreach ( $scopes as $scope ) {
            $scope = (string) $scope;
            if ( in_array( $scope, $registered, true ) || Ability_Scopes::is_valid( $scope ) ) {
                $valid[] = $scope;
            }
        }
        return $valid;
    }

    public static function get_default_scope(): string {
        $scopes = array();

        foreach ( self::CORE_CATEGORIES as $cat ) {
            if ( 'users' === $cat ) {
                $scopes[] = 'mcp:users:read';
                continue;
            }
            $scopes[] = "mcp:{$cat}:read";
            $scopes[] = "mcp:{$cat}:write";
        }

        $scopes[] = 'mcp:rest:read';

        $scopes[] = 'mcp:cache:write';

        foreach ( array_keys( self::PLUGIN_CATEGORIES ) as $cat ) {
            if ( ! isset( self::SCOPE_MAP[ "mcp:{$cat}:read" ] ) ) {
                continue;
            }
            $scopes[] = "mcp:{$cat}:read";
        }

        $scopes[] = 'mcp:acf_posts:write';

        return implode( ' ', $scopes );
    }

    public static function scope_permits_tool( string $scope, string $tool_name ): bool {
        $allowed = self::resolve_allowed_tools( $scope );

        if ( Privileged_Groups::is_privileged_tool( $tool_name ) ) {
            return in_array( '*', $allowed, true ) || in_array( $tool_name, $allowed, true );
        }

        if ( in_array( '*', $allowed, true ) ) {
            return true;
        }

        if ( in_array( $tool_name, $allowed, true ) ) {
            return true;
        }

        foreach ( $allowed as $entry ) {
            if ( is_string( $entry ) && false !== strpos( $entry, '*' ) && fnmatch( $entry, $tool_name ) ) {
                return true;
            }
        }

        return false;
    }

    public static function scope_for_tool( string $tool_name ): ?string {
        $scopes = self::scopes_for_tools( array( $tool_name ) );
        return isset( $scopes[ $tool_name ] ) ? $scopes[ $tool_name ] : null;
    }

    public static function scopes_for_tools( array $tool_names, ?array &$abilities = null ): array {
        $leaves = self::leaf_index();
        $out    = array();
        foreach ( $tool_names as $name ) {
            $name = (string) $name;
            if ( Privileged_Groups::is_privileged_tool( $name ) ) {
                $group = Privileged_Groups::group_of_tool( $name );
                if ( null !== $group ) {
                    $out[ $name ] = Privileged_Groups::scope_for_group( $group );
                }
                continue;
            }
            if ( isset( $leaves[ $name ] ) ) {
                $out[ $name ] = $leaves[ $name ];
                continue;
            }
            if ( in_array( $name, self::CROSS_CATEGORY_READ_TOOLS, true ) ) {
                $out[ $name ] = 'mcp:posts:read';
                continue;
            }
            if ( in_array( $name, self::CROSS_CATEGORY_WRITE_TOOLS, true ) ) {
                $out[ $name ] = 'mcp:posts:write';
                continue;
            }
            if ( 0 === strpos( $name, 'wp_ability_' ) ) {
                $abilities = $abilities ?? Ability_Scopes::leaves_by_tool();
                if ( isset( $abilities[ $name ] ) ) {
                    $out[ $name ] = $abilities[ $name ];
                }
            }
        }
        return $out;
    }

    private static function leaf_index(): array {
        static $index = null;
        if ( null === $index ) {
            $index = self::index_leaves( self::SCOPE_MAP );
        }
        return $index;
    }

    private static function index_leaves( array $map ): array {
        $best = array();
        foreach ( $map as $leaf => $tools ) {
            $write = ':read' !== substr( $leaf, -5 );
            $size  = count( $tools );
            foreach ( $tools as $tool ) {
                $held = isset( $best[ $tool ] ) ? $best[ $tool ] : null;
                if ( null === $held
                    || ( $held['write'] && ! $write )
                    || ( $held['write'] === $write && $size < $held['size'] ) ) {
                    $best[ $tool ] = array( 'leaf' => $leaf, 'write' => $write, 'size' => $size );
                }
            }
        }
        return array_map( static function ( $entry ) {
            return $entry['leaf'];
        }, $best );
    }

    private const DEFAULT_OFF_CATEGORIES = array( 'settings', 'plugins', 'themes', 'appearance', 'widgets', 'wc_webhooks', 'wc_store', 'user_create', 'user_update', 'user_delete', 'history', 'audit', 'site_health', 'core_update', 'plugin_files', 'theme_files', 'cli', 'rest_delete', 'mail' );

    public static function get_categories(): array {
        $labels     = self::category_labels();
        $notes      = self::category_notes();
        $categories = array();
        $seen       = array();
        foreach ( array_keys( self::SCOPE_MAP ) as $leaf ) {
            $parts = explode( ':', $leaf );
            $slug  = $parts[1];

            if ( isset( $seen[ $slug ] ) ) {
                continue;
            }
            $seen[ $slug ] = true;
            $categories[]  = self::scope_category( $slug, $labels, $notes );
        }

        return array_merge( $categories, self::ability_categories() );
    }

    private static function category_labels(): array {
        return array(
            'posts'        => __( 'Posts & pages', 'easy-mcp-ai' ),
            'cpt'          => __( 'Custom content types', 'easy-mcp-ai' ),
            'media'        => __( 'Media library', 'easy-mcp-ai' ),
            'taxonomies'   => __( 'Categories, tags & other taxonomies', 'easy-mcp-ai' ),
            'comments'     => __( 'Comments', 'easy-mcp-ai' ),
            'users'        => __( 'User list & profiles', 'easy-mcp-ai' ),
            'menus'        => __( 'Menus', 'easy-mcp-ai' ),
            'blocks'       => __( 'Patterns & reusable blocks', 'easy-mcp-ai' ),
            'plugins'      => __( 'Plugins — turn on, off & update', 'easy-mcp-ai' ),
            'themes'       => __( 'Themes — switch & update', 'easy-mcp-ai' ),
            'settings'     => __( 'Site settings', 'easy-mcp-ai' ),
            'woocommerce'  => 'WooCommerce',
            'acf'          => __( 'Advanced Custom Fields', 'easy-mcp-ai' ),
            'acf_posts'    => __( 'Advanced Custom Fields — post & page fields', 'easy-mcp-ai' ),
            'buddypress'   => 'BuddyPress',
            'events'       => __( 'The Events Calendar', 'easy-mcp-ai' ),
            'redirection'  => 'Redirection',
            '301redirects' => '301 Redirects',
            'sitekit'      => 'Site Kit by Google',
            'divi'         => 'Divi',
            'cf7'          => 'Contact Form 7',
            'smartslider'  => 'Smart Slider 3',
            'revslider'    => 'Slider Revolution',
            'wpforms'      => 'WPForms',
            'rafflepress'  => 'RafflePress',
            'linkwhisper'  => 'Link Whisper',
            'fluentform'   => 'Fluent Forms',
            'forminator'   => 'Forminator',
            'avadaforms'   => 'Avada Forms',
            'lifterlms'    => 'LifterLMS',
            'loco'         => 'Loco Translate',
            'translatepress' => 'TranslatePress',
            'polylang'     => 'Polylang',
            'jobmanager'   => 'WP Job Manager',
            'givewp'       => 'GiveWP',
            'mailster'     => 'Mailster',
            'mailsmtp'     => 'WP Mail SMTP',
            'swatches'     => 'Variation Swatches for WooCommerce',
            'yithwishlist' => 'YITH WooCommerce Wishlist',
            'wordfence'    => 'Wordfence Security',
            'sgsecurity'   => 'SiteGround Security',
            'sucuri'       => 'Sucuri Security',
            'siteguard'    => 'SiteGuard WP Plugin',
            'akismet'      => 'Akismet Anti-spam',
            'litespeed'    => 'LiteSpeed Cache',
            'w3tc'         => 'W3 Total Cache',
            'maillog'      => 'WP Mail Logging',
            'activitylog'  => 'WP Activity Log',
            'estatik'      => 'Estatik',
            'tablepress'   => 'TablePress',
            'newsletter'   => 'The Newsletter Plugin',
            'updraftplus'  => 'UpdraftPlus',
            'wpvivid'      => 'WPvivid Backup',
            'pods'         => 'Pods',
            'ase'          => 'Admin and Site Enhancements',
            'jetengine'    => 'JetEngine',
            'cptui'        => 'Custom Post Type UI',
            'yoast'        => __( 'Yoast SEO', 'easy-mcp-ai' ),
            'aioseo'       => __( 'All in One SEO', 'easy-mcp-ai' ),
            'rankmath'     => __( 'Rank Math SEO', 'easy-mcp-ai' ),
            'gsc'          => __( 'Google Search Console', 'easy-mcp-ai' ),
            'ga'           => __( 'Google Analytics', 'easy-mcp-ai' ),
            'dfs'          => __( 'DataforSEO', 'easy-mcp-ai' ),
            'semrush'      => __( 'Semrush', 'easy-mcp-ai' ),
            'ahrefs'       => __( 'Ahrefs domain rating', 'easy-mcp-ai' ),
            'seranking'    => __( 'SE Ranking', 'easy-mcp-ai' ),
            'seopress'     => __( 'SEOPress', 'easy-mcp-ai' ),
            'slimseo'      => __( 'Slim SEO', 'easy-mcp-ai' ),
            'tsf'          => __( 'The SEO Framework', 'easy-mcp-ai' ),
            'squirrly'     => __( 'Squirrly SEO', 'easy-mcp-ai' ),
            'term_meta'    => __( 'Extra fields on categories, tags & other terms', 'easy-mcp-ai' ),
            'user_meta'    => __( 'Extra profile fields', 'easy-mcp-ai' ),
            'appearance'   => __( 'Site appearance', 'easy-mcp-ai' ),
            'widgets'      => __( 'Widgets & sidebars', 'easy-mcp-ai' ),
            'wc_webhooks'  => __( 'WooCommerce webhooks', 'easy-mcp-ai' ),
            'wc_store'     => __( 'WooCommerce store setup', 'easy-mcp-ai' ),
            'user_create'  => __( 'Users — create', 'easy-mcp-ai' ),
            'user_update'  => __( 'Users — update', 'easy-mcp-ai' ),
            'user_delete'  => __( 'Users — delete', 'easy-mcp-ai' ),
            'history'      => __( 'Change history', 'easy-mcp-ai' ),
            'audit'        => __( 'Audit log', 'easy-mcp-ai' ),
            'site_health'  => __( 'Site Health, scheduled tasks & error log', 'easy-mcp-ai' ),
            'core_update'  => __( 'WordPress core update', 'easy-mcp-ai' ),
            'plugin_files' => __( 'Plugins — install & delete', 'easy-mcp-ai' ),
            'theme_files'  => __( 'Themes — install & delete', 'easy-mcp-ai' ),
            'cli'          => __( 'WP-CLI commands', 'easy-mcp-ai' ),
            'rest'         => __( 'REST API routes', 'easy-mcp-ai' ),
            'rest_delete'  => __( 'REST API routes — delete', 'easy-mcp-ai' ),
            'cache'        => __( 'Clear caches', 'easy-mcp-ai' ),
            'mail'         => __( 'Send email to site users', 'easy-mcp-ai' ),
        );
    }

    private static function category_notes(): array {
        return array(
            'media'        => __( 'Deleting a file can’t be undone', 'easy-mcp-ai' ),
            'users'        => __( 'Names, emails and roles of site accounts', 'easy-mcp-ai' ),
            'user_update'  => __( 'Can change email, password and role', 'easy-mcp-ai' ),
            'user_delete'  => __( 'Account deleted for good; posts move or are deleted', 'easy-mcp-ai' ),
            'menus'        => __( 'Lists block menus too; edits classic menus only', 'easy-mcp-ai' ),
            'blocks'       => __( 'Read also covers templates, global styles and the theme list', 'easy-mcp-ai' ),
            'appearance'   => __( 'Read: Customizer and CSS. Write also: templates and styles', 'easy-mcp-ai' ),
            'plugin_files' => __( 'Also from a ZIP or URL; can replace code. Deletes are final', 'easy-mcp-ai' ),
            'theme_files'  => __( 'Also from a ZIP or URL; can replace code. Deletes are final', 'easy-mcp-ai' ),
            'settings'     => __( 'Title, tagline, dates, language, homepage; reads admin email', 'easy-mcp-ai' ),
            'woocommerce'  => __( 'Products, orders, customers, coupons; reads store settings', 'easy-mcp-ai' ),
            'wc_webhooks'  => __( 'Webhooks send store data to outside URLs', 'easy-mcp-ai' ),
            'wc_store'     => __( 'Address, currency, shipping, payment methods and tax', 'easy-mcp-ai' ),
            'acf_posts'    => __( 'Includes other content types and options pages', 'easy-mcp-ai' ),
            'buddypress'   => __( 'Includes your private messages', 'easy-mcp-ai' ),
            'divi'         => __( 'Divi performance settings and the Theme Builder list', 'easy-mcp-ai' ),
            'cf7'          => __( 'Write can change where form emails go', 'easy-mcp-ai' ),
            'smartslider'  => __( 'Write can delete slides; Smart Slider keeps no trash for them', 'easy-mcp-ai' ),
            'revslider'    => __( 'Write changes layer text, sizes and positions on live sliders', 'easy-mcp-ai' ),
            'wpforms'      => __( 'Write can delete fields and forms and redirect form emails', 'easy-mcp-ai' ),
            'rafflepress'  => __( 'Write adds giveaways, copied from existing ones', 'easy-mcp-ai' ),
            'linkwhisper'  => __( 'Write adds and removes links in published posts', 'easy-mcp-ai' ),
            'fluentform'   => __( 'Write can delete fields and change the message after submitting', 'easy-mcp-ai' ),
            'forminator'   => __( 'Write can delete fields and change what forms ask visitors', 'easy-mcp-ai' ),
            'avadaforms'   => __( 'Write can delete fields and change where form emails go', 'easy-mcp-ai' ),
            'lifterlms'    => __( 'Write copies quizzes, with their correct answers, into lessons', 'easy-mcp-ai' ),
            'loco'         => __( 'Write changes the text plugins and themes show', 'easy-mcp-ai' ),
            'translatepress' => __( 'Write changes what visitors read in each language', 'easy-mcp-ai' ),
            'polylang'     => __( 'Write adds and deletes languages and changes URL settings', 'easy-mcp-ai' ),
            'jobmanager'   => __( 'Job listings; write also changes the job board\'s settings', 'easy-mcp-ai' ),
            'givewp'       => __( 'Donor details; write refunds donations and cancels subscriptions', 'easy-mcp-ai' ),
            'mailster'     => __( 'Write saves drafts and sends tests; it never sends a campaign', 'easy-mcp-ai' ),
            'mailsmtp'     => __( 'Write can change where the site\'s email is sent from and stop it', 'easy-mcp-ai' ),
            'swatches'     => __( 'Write changes how product options look in the shop', 'easy-mcp-ai' ),
            'yithwishlist' => __( 'Read includes the products each customer saved', 'easy-mcp-ai' ),
            'cptui'        => __( 'Write can add, change and remove post types and taxonomies', 'easy-mcp-ai' ),
            'wordfence'    => __( 'Visitors\' IP addresses, login names and the URLs they asked for', 'easy-mcp-ai' ),
            'sgsecurity'   => __( 'Who did what, IP addresses and the URLs visitors asked for', 'easy-mcp-ai' ),
            'sucuri'       => __( 'Login names, IP addresses and what users changed', 'easy-mcp-ai' ),
            'siteguard'    => __( 'Login names and IP addresses, failed logins included', 'easy-mcp-ai' ),
            'akismet'      => __( 'Write sends pending comments to Akismet and moves the spam', 'easy-mcp-ai' ),
            'litespeed'    => __( 'Write changes how pages load and which of them are cached', 'easy-mcp-ai' ),
            'w3tc'         => __( 'Write changes how every page is cached and its server rules', 'easy-mcp-ai' ),
            'maillog'      => __( 'Every email the site sent: who it went to and what it said', 'easy-mcp-ai' ),
            'activitylog'  => __( 'User activity: logins, emails, IP addresses, old and new values', 'easy-mcp-ai' ),
            'estatik'      => __( 'Write can delete property images and files when confirmed', 'easy-mcp-ai' ),
            'tablepress'   => __( 'Write changes tables on live pages and can delete them', 'easy-mcp-ai' ),
            'newsletter'   => __( 'Write saves drafts and sends tests; it never sends a newsletter', 'easy-mcp-ai' ),
            'updraftplus'  => __( 'Write starts backups, after which older ones can be deleted', 'easy-mcp-ai' ),
            'wpvivid'      => __( 'Write starts backups, each of which can cost an older one', 'easy-mcp-ai' ),
            'pods'         => __( 'Write can delete content types, fields and their values', 'easy-mcp-ai' ),
            'ase'          => __( 'Write can delete content types, fields and their values', 'easy-mcp-ai' ),
            'jetengine'    => __( 'Write can delete post types, fields and their values', 'easy-mcp-ai' ),
            'yoast'        => __( 'Write also changes site-wide SEO settings', 'easy-mcp-ai' ),
            'squirrly'     => __( 'Write changes the site-wide JSON-LD identity', 'easy-mcp-ai' ),
            'dfs'          => __( 'Paid lookups, billed to your DataForSEO account', 'easy-mcp-ai' ),
            'semrush'      => __( 'Paid lookups, billed to your Semrush account', 'easy-mcp-ai' ),
            'seranking'    => __( 'Paid lookups, billed to your SE Ranking account', 'easy-mcp-ai' ),
            'rest'         => __( 'Any route your role allows, even areas unticked above', 'easy-mcp-ai' ),
            'rest_delete'  => __( 'Deletes through any route your role allows', 'easy-mcp-ai' ),
            'history'      => __( 'Write: put back AI changes, if that area also has Write', 'easy-mcp-ai' ),
            'audit'        => __( 'Every AI call and failed sign-in, all users. Admins only', 'easy-mcp-ai' ),
            'site_health'  => __( 'Write: run a scheduled task now', 'easy-mcp-ai' ),
            'mail'         => __( 'Other addresses, except the admin email, need a person’s OK', 'easy-mcp-ai' ),
            'cli'          => __( 'Can change options, roles, capabilities and permalinks', 'easy-mcp-ai' ),
        );
    }

    private static function scope_category( string $slug, array $labels, array $notes ): array {
        $plugin_required = isset( self::PLUGIN_CATEGORIES[ $slug ] ) ? self::PLUGIN_CATEGORIES[ $slug ] : null;

        list( $default_read, $default_write ) = self::category_defaults( $slug );

        $read_scope  = isset( self::SCOPE_MAP[ "mcp:{$slug}:read" ] ) ? "mcp:{$slug}:read" : '';
        $write_scope = isset( self::SCOPE_MAP[ "mcp:{$slug}:write" ] ) ? "mcp:{$slug}:write" : '';

        return array(
            'slug'            => $slug,
            'label'           => isset( $labels[ $slug ] ) ? $labels[ $slug ] : ucfirst( $slug ),
            'note'            => isset( $notes[ $slug ] ) ? $notes[ $slug ] : '',
            'read_scope'      => $read_scope,
            'write_scope'     => $write_scope,
            'write_only'      => '' === $read_scope && '' !== $write_scope,
            'default_read'    => $default_read,
            'default_write'   => $default_write,
            'plugin_required' => $plugin_required,
            'is_ability'      => false,
        );
    }

    private static function category_defaults( string $slug ): array {
        if ( in_array( $slug, self::DEFAULT_OFF_CATEGORIES, true ) ) {
            return array( false, false );
        }
        if ( 'users' === $slug ) {
            return array( true, false );
        }
        if ( 'cache' === $slug || 'acf_posts' === $slug ) {
            return array( false, true );
        }
        if ( in_array( $slug, self::CORE_CATEGORIES, true ) ) {
            return array( true, true );
        }
        return array( true, false );
    }

    private static function ability_categories(): array {
        $leaves     = Ability_Scopes::rows();
        $categories = array();
        foreach ( self::ability_prefixes( Ability_Scopes::abilities() ) as $norm_prefix => $display_label ) {
            $categories[] = array(
                'slug'            => "abilities_{$norm_prefix}",
                /* translators: %s: the plugin behind an ability prefix (e.g. "Core", "WPForms", "All in One SEO (AIOSEO): aioseo-posts") */
                'label'           => sprintf( __( 'Abilities — %s', 'easy-mcp-ai' ), $display_label ),
                'note'            => 'core' === $norm_prefix
                    ? __( 'WordPress’s own abilities, and any without a plugin prefix', 'easy-mcp-ai' )
                    : __( 'Read or Write as the plugin declares each ability', 'easy-mcp-ai' ),
                'read_scope'      => $leaves[ $norm_prefix ][ Ability_Scopes::READ ],
                'write_scope'     => $leaves[ $norm_prefix ][ Ability_Scopes::WRITE ],
                'default_read'    => false,
                'default_write'   => false,
                'plugin_required' => null,
                'is_ability'      => true,
                'plugin'          => (string) $norm_prefix,
                'plugin_label'    => (string) $display_label,
            );
        }
        return $categories;
    }

    private static function ability_prefixes( array $abilities ): array {
        $seen_prefixes = array();
        foreach ( $abilities as $ability ) {
            $name = is_object( $ability ) && method_exists( $ability, 'get_name' )
                ? $ability->get_name()
                : (string) ( is_string( $ability ) ? $ability : '' );
            if ( '' === $name ) {
                continue;
            }
            $parts = explode( '/', $name, 2 );
            if ( count( $parts ) > 1 ) {
                $norm_prefix   = Dynamic_Tool_Registrar::normalize_identifier( $parts[0] );
                $display_label = \Easy_MCP_AI\Admin\Plugin_Integration_Registry::ability_source_label( $parts[0] ) ?? ucfirst( $parts[0] );
            } else {
                $norm_prefix   = 'core';
                $display_label = __( 'Core', 'easy-mcp-ai' );
            }
            if ( '' === $norm_prefix || isset( $seen_prefixes[ $norm_prefix ] ) ) {
                continue;
            }
            $seen_prefixes[ $norm_prefix ] = $display_label;
        }
        return $seen_prefixes;
    }
}
