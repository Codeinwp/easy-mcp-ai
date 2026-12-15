<?php
namespace Easy_MCP_AI\Tools\CPT;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Rest_Taxonomies {

    public static function bases( string $post_type ): array {
        $map = array();
        foreach ( (array) get_object_taxonomies( $post_type, 'objects' ) as $key => $tax ) {
            if ( ! is_object( $tax ) || empty( $tax->show_in_rest ) ) {
                continue;
            }
            $slug         = ! empty( $tax->name ) ? (string) $tax->name : (string) $key;
            $map[ $slug ] = ! empty( $tax->rest_base ) ? (string) $tax->rest_base : $slug;
        }
        return $map;
    }
}
