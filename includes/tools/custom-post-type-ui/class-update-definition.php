<?php

namespace Easy_MCP_AI\Tools\Custom_Post_Type_UI;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Registration_Slug;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Update_Definition extends Base_Tool {

    use Cptui_Tool;

    abstract protected function kind(): string;

    public function get_description() {
        $label = Registration_Slug::label( $this->kind() );
        return sprintf(
            'Changes a %1$s Custom Post Type UI defines, by `slug`, through CPT UI\'s own save function. Send only the settings that change; `labels` changes only the label keys sent. The slug cannot be changed: CPT UI moves items to a new slug only from its own screen. Text is stored as sent or refused (CPT UI drops " from labels and trims text; send characters, not HTML entities, except in a post type\'s description, which is HTML: send & as &amp;).%2$s The change is registered from the next request, and the site\'s rewrite rules are rebuilt then. Returns { updated, changed, definition, notice }; updated is false, with a notice, when every value sent was already stored. Requires Custom Post Type UI and manage_options.',
            $label,
            'post_type' === $this->kind() ? ' While Draft mode is Strict, a change that would make published items public is refused.' : ''
        );
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array_merge(
                array(
                    'slug' => array(
                        'type'        => 'string',
                        'description' => sprintf( 'The %s to change: its slug in Custom Post Type UI.', Registration_Slug::label( $this->kind() ) ),
                    ),
                ),
                Cptui_Definitions::setting_properties( $this->kind() )
            ),
            'required'   => array( 'slug' ),
        );
    }

    public function execute( array $arguments ) {
        $kind = $this->kind();
        Cptui_Definitions::require_available();
        $basis   = Cptui_Definitions::known( $kind, Cptui_Definitions::UNREAD_WRITE );
        $slug    = $arguments['slug'] ?? null;
        $entry   = Cptui_Definitions::require_definition( $kind, $slug, $basis );
        $changes = $arguments;
        unset( $changes['slug'] );
        if ( array() === $changes ) {
            throw Detailed_Runtime_Error::for_validation( 'Send at least one setting to change, e.g. { "slug": "book", "show_in_rest": true }. Nothing was changed.' );
        }
        Cptui_Definitions::check_changes( $kind, $changes );
        Cptui_Definitions::require_current_form( $kind, $slug, $entry, $changes );
        $differ = Cptui_Definitions::differing( $kind, $entry, $changes );
        if ( array() === $differ ) {
            Cptui_Definitions::require_unchanged( $kind, $slug, $basis );
            return array(
                'updated'    => false,
                'changed'    => array(),
                'definition' => Cptui_Definitions::present( $kind, $slug, $entry ),
                'notice'     => 'Every value sent was already stored. Nothing was changed.',
            );
        }
        Cptui_Definitions::require_own_storage( $kind );
        Cptui_Definitions::require_keeps_addon_settings( $kind, $entry );
        if ( 'post_type' === $kind ) {
            Cptui_Definitions::require_strict_allows( $slug, $entry, $changes );
        }
        $after = Cptui_Definitions::save( $kind, $slug, $changes, false, $basis );
        return array(
            'updated'    => true,
            'changed'    => $differ,
            'definition' => Cptui_Definitions::present( $kind, $slug, $after ),
            'notice'     => Cptui_Definitions::notice( $kind ),
        );
    }
}
