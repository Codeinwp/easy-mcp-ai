<?php

namespace Easy_MCP_AI\Tools\Custom_Post_Type_UI;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;
use Easy_MCP_AI\Tools\Registration_Slug;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Create_Definition extends Base_Tool {

    use Cptui_Tool;

    abstract protected function kind(): string;

    public function get_description() {
        $kind  = $this->kind();
        $label = Registration_Slug::label( $kind );
        $need  = 'taxonomy' === $kind ? ' `post_types` is required: the post types it attaches to.' : '';
        return sprintf(
            'Adds a %1$s to Custom Post Type UI, saved by CPT UI\'s own save function, so its screen shows it. `slug`: lowercase letters, digits, _ or -, at most %2$d characters, not reserved and not already registered.%3$s Every setting left out takes the default CPT UI\'s add screen offers; read them back with the get tool. Text is stored as sent or refused: CPT UI drops " from labels and trims text, so such values are refused, as is an HTML entity (send the character itself), except in a post type\'s description, which is HTML (send & as &amp;). The %1$s is registered from the next request, and the site\'s rewrite rules are rebuilt then. PHP callback and REST controller class settings cannot be set here. Returns { created, definition, notice }. Requires Custom Post Type UI and manage_options.',
            $label,
            Registration_Slug::MAX_LENGTH[ $kind ],
            $need
        );
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        $required = array( 'slug' );
        if ( 'taxonomy' === $this->kind() ) {
            $required[] = 'post_types';
        }
        return array(
            'type'       => 'object',
            'properties' => array_merge(
                array(
                    'slug' => array(
                        'type'        => 'string',
                        'description' => sprintf( 'The new %1$s\'s slug: lowercase letters, digits, _ or -, at most %2$d characters.', Registration_Slug::label( $this->kind() ), Registration_Slug::MAX_LENGTH[ $this->kind() ] ),
                    ),
                ),
                Cptui_Definitions::setting_properties( $this->kind() )
            ),
            'required'   => $required,
        );
    }

    public function execute( array $arguments ) {
        $kind = $this->kind();
        Cptui_Definitions::require_available();
        $basis    = Cptui_Definitions::known( $kind, Cptui_Definitions::UNREAD_WRITE );
        $slug     = $arguments['slug'] ?? null;
        if ( is_string( $slug ) && isset( $basis[ $slug ] ) ) {
            $update = 'taxonomy' === $kind ? 'wp_cptui_update_taxonomy' : 'wp_cptui_update_post_type';
            throw Detailed_Runtime_Error::for_validation( sprintf( 'Custom Post Type UI already holds a %1$s named "%2$s"%3$s. Nothing was changed.', Registration_Slug::label( $kind ), $slug, Post_Type_Tool_Hint::may_reach( $update ) ? '; change it with ' . $update : '' ) );
        }
        if ( is_string( $slug ) && '' !== $slug && Registration_Slug::is_registered( $kind, $slug ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( "Refused: a %s named '%s' is already registered on this site. Nothing was changed.", Registration_Slug::label( $kind ), $slug ) );
        }
        $reserved = \function_exists( Cptui_Definitions::KINDS[ $kind ]['reserved'] ) ? (array) \call_user_func( Cptui_Definitions::KINDS[ $kind ]['reserved'] ) : array();
        $refusal  = Registration_Slug::shape_violation( $kind, $slug, 'slug', array_values( array_filter( $reserved, 'is_string' ) ) );
        if ( null !== $refusal ) {
            throw Detailed_Runtime_Error::for_validation( $refusal . ' Nothing was changed.' );
        }
        Cptui_Definitions::require_own_storage( $kind );
        $changes = $arguments;
        unset( $changes['slug'] );
        if ( 'taxonomy' === $kind && ! isset( $changes['post_types'] ) ) {
            throw Detailed_Runtime_Error::for_validation( 'post_types is required: the post types the taxonomy attaches to. Nothing was changed.' );
        }
        Cptui_Definitions::check_changes( $kind, $changes );
        if ( 'post_type' === $kind ) {
            $flags = array();
            foreach ( array( 'public', 'publicly_queryable', 'exclude_from_search' ) as $key ) {
                $flags[ $key ] = $changes[ $key ] ?? Cptui_Definitions::BOOLEANS['post_type'][ $key ];
            }
            Cptui_Definitions::require_strict_allows( $slug, array( 'publicly_queryable' => 'false' ), $flags );
        }
        $entry = Cptui_Definitions::save( $kind, $slug, $changes, true, $basis );
        return array(
            'created'    => true,
            'definition' => Cptui_Definitions::present( $kind, $slug, $entry ),
            'notice'     => Cptui_Definitions::notice( $kind ),
        );
    }
}
