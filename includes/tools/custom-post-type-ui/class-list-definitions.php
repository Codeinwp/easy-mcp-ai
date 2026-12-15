<?php

namespace Easy_MCP_AI\Tools\Custom_Post_Type_UI;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;
use Easy_MCP_AI\Tools\Registration_Slug;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Definitions extends Base_Tool {

    use Cptui_Tool;

    public function get_name() {
        return 'wp_cptui_list_definitions';
    }

    public function get_description() {
        return 'Lists the post types and taxonomies Custom Post Type UI defines, with their main settings: { post_types: [ { slug, label, singular_label, public, show_in_rest, hierarchical, taxonomies, registered, items } ], taxonomies: [ { slug, label, singular_label, public, show_in_rest, hierarchical, post_types, registered, terms } ], overridden: { post_types, taxonomies } }. `items` and `terms` count what the database holds (items by status), null when counting failed. `registered` is whether WordPress registered it on this request; `overridden` true means code replaces CPT UI\'s stored definitions of that kind, so none of them are registered. Optional `kind`: post_type or taxonomy, to list one kind. Types registered by code or other plugins are not listed.'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_cptui_get_post_type' ) ? ' Read a post type in full with wp_cptui_get_post_type.' : '' )
            . ( Post_Type_Tool_Hint::may_describe( 'wp_cptui_get_taxonomy' ) ? ' Read a taxonomy in full with wp_cptui_get_taxonomy.' : '' )
            . ' Requires Custom Post Type UI and manage_options.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'kind' => array(
                    'type'        => 'string',
                    'enum'        => array( 'post_type', 'taxonomy' ),
                    'description' => 'List only post types or only taxonomies. Default: both.',
                ),
            ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        Cptui_Definitions::require_available();
        $only = $arguments['kind'] ?? null;
        if ( null !== $only && ! isset( Cptui_Definitions::KINDS[ $only ] ) ) {
            throw Detailed_Runtime_Error::for_validation( 'kind must be post_type or taxonomy, or left out for both.' );
        }
        $result     = array();
        $overridden = array();
        foreach ( array( 'post_type' => 'post_types', 'taxonomy' => 'taxonomies' ) as $kind => $key ) {
            if ( null !== $only && $only !== $kind ) {
                continue;
            }
            $items = array();
            foreach ( Cptui_Definitions::known( $kind, Cptui_Definitions::UNREAD_READ ) as $slug => $entry ) {
                $slug     = (string) $slug;
                $settings = Cptui_Definitions::present( $kind, $slug, $entry )['settings'];
                $item     = array(
                    'slug'           => $slug,
                    'label'          => $settings['label'],
                    'singular_label' => $settings['singular_label'],
                    'public'         => $settings['public'],
                    'show_in_rest'   => $settings['show_in_rest'],
                    'hierarchical'   => $settings['hierarchical'],
                );
                $attached          = 'post_type' === $kind ? 'taxonomies' : 'post_types';
                $item[ $attached ] = $settings[ $attached ];
                $item['registered'] = Registration_Slug::is_registered( $kind, $slug );
                $left               = Cptui_Definitions::content_left( $kind, $slug );
                if ( 'taxonomy' === $kind ) {
                    $item['terms'] = null === $left ? null : $left['terms'];
                } else {
                    $item['items'] = null === $left ? null : (object) $left;
                }
                $items[] = $item;
            }
            $result[ $key ]     = $items;
            $overridden[ $key ] = Cptui_Definitions::overridden( $kind );
        }
        $result['overridden'] = $overridden;
        return $result;
    }
}
