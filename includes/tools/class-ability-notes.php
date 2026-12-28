<?php
namespace Easy_MCP_AI\Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Ability_Notes {

    const SPECTRA_BLOCK_MAKERS = array(
        'spectra-blocks/create-accordion',
        'spectra-blocks/create-buttons',
        'spectra-blocks/create-container',
        'spectra-blocks/create-content',
        'spectra-blocks/create-countdown',
        'spectra-blocks/create-counter',
        'spectra-blocks/create-google-map',
        'spectra-blocks/create-icons',
        'spectra-blocks/create-list',
        'spectra-blocks/create-modal',
        'spectra-blocks/create-post',
        'spectra-blocks/create-separator',
        'spectra-blocks/create-slider',
        'spectra-blocks/create-tabs',
        'spectra-blocks/generate-page-layout',
    );

    const SLUGS = array(
        'elementor/create-preview-link',
        'elementor/manage-site-parts',
        'wpforms/add-field',
        'wpforms/update-field',
        'wpforms/update-form-settings',
        'rafflepress/create-giveaway',
        'rank-math/get-post-seo-meta',
        'fluentform/update-form-fields',
        'formidable-forms/get-ai-status',
        'formidable-forms/update-form',
        'formidable-forms/update-field',
        'formidable-forms/update-style',
        'formidable-forms/update-form-action',
        'spectra-blocks/update-block-attributes',
        ...self::SPECTRA_BLOCK_MAKERS,
    );

    public static function describe( string $slug ): string {
        if ( in_array( $slug, self::SPECTRA_BLOCK_MAKERS, true ) ) {
            return Post_Type_Tool_Hint::may_describe( 'wp_update_post_blocks' )
                ? 'With a post_id it writes the block into the post\'s content directly in the database: no revision is kept. To keep one, leave post_id out and insert the markup it returns with wp_update_post_blocks, where this connection has it.'
                : 'With a post_id it writes the block into the post\'s content directly in the database: no revision is kept.';
        }
        switch ( $slug ) {
            case 'elementor/create-preview-link':
                return Post_Type_Tool_Hint::may_describe( 'wp_create_preview_link' )
                    ? 'Its url expires 5 minutes after it is made. For a link to give a person, use wp_create_preview_link where this connection has it: it previews a draft, pending, scheduled or private item for 60 minutes by default, up to 24 hours.'
                    : 'Its url expires 5 minutes after it is made.';
            case 'elementor/manage-site-parts':
                return 'For a popup, `display_settings`, which it takes from Elementor Pro 4.4 on, replaces every trigger or every timing rule, and an option does nothing unless its group is switched on in the same object ("page_load": "yes" beside "page_load_delay").'
                    . ( Post_Type_Tool_Hint::may_describe( 'wp_elementor_update_popup' ) ? ' wp_elementor_update_popup, where this connection has it, changes the fields sent and keeps the rest.' : '' );
            case 'wpforms/add-field':
                if ( Post_Type_Tool_Hint::may_describe( 'wp_wpforms_add_field' ) ) {
                    return 'It adds the field after the last one and knows a few settings of nine field types. wp_wpforms_add_field, where this connection has it, takes the field types and settings the WPForms builder offers, and a position.';
                }
                return Post_Type_Tool_Hint::may_describe( 'wp_wpforms_move_field' )
                    ? 'It adds the field after the last one. To put it elsewhere, use wp_wpforms_move_field where this connection has it.'
                    : 'It adds the field after the last one.';
            case 'wpforms/update-field':
                return 'Its `choices` are matched to the stored ones by number, so after a choice is removed or reordered its default, picture and icon stay at the old place. '
                    . ( Post_Type_Tool_Hint::may_describe( 'wp_wpforms_update_field' )
                    ? 'wp_wpforms_update_field, where this connection has it, keeps them with their choice and takes the settings the WPForms builder offers. '
                    : '' )
                    . ( Post_Type_Tool_Hint::may_describe( 'wp_wpforms_move_field' ) && Post_Type_Tool_Hint::may_describe( 'wp_wpforms_delete_field' )
                    ? 'It does not move or delete a field: wp_wpforms_move_field and wp_wpforms_delete_field do, where this connection has them.'
                    : 'It does not move or delete a field.' )
                    . ( Post_Type_Tool_Hint::may_describe( 'wp_wpforms_set_choice_defaults' )
                    ? ' It cannot set or clear which choices are selected by default: wp_wpforms_set_choice_defaults does, where this connection has it.'
                    : ' It cannot set or clear which choices are selected by default.' );
            case 'wpforms/update-form-settings':
                return Post_Type_Tool_Hint::may_describe( 'wp_wpforms_update_notification' )
                    ? 'It changes the title, description and submit text only. To change an email notification (its recipients, subject or message), use wp_wpforms_update_notification where this connection has it.'
                    : 'It changes the title, description and submit text only.';
            case 'rafflepress/create-giveaway':
                return Post_Type_Tool_Hint::may_describe( 'wp_rafflepress_duplicate_giveaway' )
                    ? 'It starts from the Classic Giveaway template with no entry actions. To copy an existing giveaway with its entry actions and design, use wp_rafflepress_duplicate_giveaway where this connection has it.'
                    : 'It starts from the Classic Giveaway template with no entry actions.';
            case 'fluentform/update-form-fields':
                return Post_Type_Tool_Hint::may_describe( 'wp_fluentform_update_field' ) && Post_Type_Tool_Hint::may_describe( 'wp_fluentform_add_field' )
                    && Post_Type_Tool_Hint::may_describe( 'wp_fluentform_delete_field' ) && Post_Type_Tool_Hint::may_describe( 'wp_fluentform_move_field' )
                    ? 'It rebuilds every field from the list it is sent, so a setting the list does not carry (Required, placeholder, validation) is reset. To change one field and keep the rest, use wp_fluentform_update_field, wp_fluentform_add_field, wp_fluentform_delete_field or wp_fluentform_move_field where this connection has them.'
                    : 'It rebuilds every field from the list it is sent, so a setting the list does not carry (Required, placeholder, validation) is reset.';
            case 'spectra-blocks/update-block-attributes':
                return Post_Type_Tool_Hint::may_describe( 'wp_update_post_blocks' )
                    ? 'It reaches top-level blocks only and writes any key it is sent, one the block type does not declare included. wp_update_post_blocks, where this connection has it, reaches nested blocks and refuses an undeclared key.'
                    : 'It reaches top-level blocks only and writes any key it is sent, one the block type does not declare included.';
            case 'rank-math/get-post-seo-meta':
                return Post_Type_Tool_Hint::may_describe( 'wp_rm_get_post_seo' )
                    ? 'Its description is the one Rank Math prints: when none is saved it falls back to the excerpt and then the post type\'s description template, so it does not show whether a description was written. wp_rm_get_post_seo, where this connection has it, returns the saved values, rank_math_description "" when none is saved.'
                    : 'Its description is the one Rank Math prints: when none is saved it falls back to the excerpt and then the post type\'s description template, so it does not show whether a description was written.';
            case 'formidable-forms/get-ai-status':
                return \Easy_MCP_AI\Compat\Formidable_Abilities::older_addon_owns_mcp()
                    ? ''
                    : 'Its enabled and ready answer for Formidable\'s own MCP server only. Through this connection Formidable\'s other abilities do not depend on its AI access setting: do not ask anyone to switch it on.';
            case 'formidable-forms/update-form':
                return 'It also answers "Form update failed." when every value sent is the one already stored: then nothing was changed and nothing went wrong. Read the form back before trying again.';
            case 'formidable-forms/update-field':
                return 'It also answers "Field update failed." when every value sent is the one already stored: then nothing was changed and nothing went wrong. Read the field back before trying again.';
            case 'formidable-forms/update-style':
            case 'formidable-forms/update-form-action':
                return 'Its success answer does not say whether anything changed: when every value sent is the one already stored, nothing was changed.';
        }
        return '';
    }
}
