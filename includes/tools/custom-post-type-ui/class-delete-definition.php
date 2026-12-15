<?php

namespace Easy_MCP_AI\Tools\Custom_Post_Type_UI;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Registration_Slug;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Delete_Definition extends Base_Tool {

    use Cptui_Tool;

    abstract protected function kind(): string;

    public function get_description() {
        $kind  = $this->kind();
        $label = Registration_Slug::label( $kind );
        $items = 'taxonomy' === $kind ? 'terms' : 'items';
        return sprintf(
            'Removes a %1$s from Custom Post Type UI, by `slug`, through CPT UI\'s own delete function. Only the definition goes: its %2$s stay in the database, no longer registered, so no tool reaches them; creating a %1$s with the same slug again reaches them. Returns { deleted, slug, left_in_database, notice }, where left_in_database counts them%3$s, or is null when counting failed.%4$s Requires Custom Post Type UI and manage_options.',
            $label,
            $items,
            'taxonomy' === $kind ? ' ({ terms })' : ' by status',
            'post_type' === $kind ? ' While Draft mode is Strict, removing a public post type that has published items is refused.' : ''
        );
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'idempotentHint'  => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'slug' => array(
                    'type'        => 'string',
                    'description' => sprintf( 'The %s to remove: its slug in Custom Post Type UI.', Registration_Slug::label( $this->kind() ) ),
                ),
            ),
            'required'   => array( 'slug' ),
        );
    }

    public function execute( array $arguments ) {
        $kind = $this->kind();
        Cptui_Definitions::require_available();
        $basis = Cptui_Definitions::known( $kind, Cptui_Definitions::UNREAD_WRITE );
        $slug  = $arguments['slug'] ?? null;
        $entry = Cptui_Definitions::require_definition( $kind, $slug, $basis );
        Cptui_Definitions::require_current_form( $kind, $slug, $entry, null );
        Cptui_Definitions::require_own_storage( $kind );
        if ( 'post_type' === $kind ) {
            Cptui_Definitions::require_strict_allows( $slug, $entry, null );
        }
        Cptui_Definitions::delete( $kind, $slug, $basis );
        $left   = Cptui_Definitions::content_left( $kind, $slug );
        $notice = sprintf(
            'The %1$s definition was removed from Custom Post Type UI; its %2$s were left in the database and are no longer reachable. Create a %1$s with the slug "%3$s" again to reach them.',
            Registration_Slug::label( $kind ),
            'taxonomy' === $kind ? 'terms' : 'items',
            $slug
        );
        if ( null === $left ) {
            $notice .= sprintf( ' How many %s are left is unknown: counting them failed (the database answered an error), so left_in_database is null, not none.', 'taxonomy' === $kind ? 'terms' : 'items' );
        }
        return array(
            'deleted'          => true,
            'slug'             => $slug,
            'left_in_database' => $left,
            'notice'           => $notice,
        );
    }
}
