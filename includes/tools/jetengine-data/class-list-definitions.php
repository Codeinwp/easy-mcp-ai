<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Definitions extends Definition_Tool {

    public function get_name() {
        return 'wp_jetengine_list_definitions';
    }

    public function get_description() {
        return 'Lists what JetEngine defines of one kind: post types, taxonomies, meta boxes, options pages, relations, queries, Custom Content Types, admin pages or glossaries, or the types JetEngine did not register that its screens let you change (built_in_post_type, built_in_taxonomy; `modified` is true where JetEngine stores changes to one). Returns { kind, definitions: [ { id, name, slug?, … } ] }, with the kind\'s main facts (a taxonomy\'s post types, a relation\'s objects and type, a query\'s type, a meta box\'s object type).'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_jetengine_get_definition' ) ? ' Read one in full with wp_jetengine_get_definition.' : '' )
            . ' Requires JetEngine and manage_options.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array( 'kind' => self::kind_property( array_keys( self::KINDS ) ) ),
            'required'   => array( 'kind' ),
        );
    }

    public function execute( array $arguments ) {
        $kind = self::kind( $arguments, array_keys( self::KINDS ) );
        self::clear_caches();
        return array(
            'kind'        => $kind,
            'definitions' => self::summaries( $kind ),
        );
    }

    private static function summaries( string $kind ): array {
        $spec = self::KINDS[ $kind ];
        if ( ! empty( $spec['by_slug'] ) ) {
            $modified = array();
            foreach ( self::jet_engine()->db->query( (string) $spec['table'], array( 'status' => 'built-in' ), null, false ) as $row ) {
                if ( is_array( $row ) && is_string( $row['slug'] ?? null ) ) {
                    $modified[ $row['slug'] ] = true;
                }
            }
            $list = array();
            foreach ( self::built_in_types( $kind ) as $slug => $label ) {
                $list[] = array(
                    'id'       => $slug,
                    'name'     => $label,
                    'slug'     => $slug,
                    'modified' => isset( $modified[ $slug ] ),
                );
            }
            return $list;
        }
        if ( isset( $spec['option'] ) ) {
            $list  = array();
            $boxes = \get_option( $spec['option'], array() );
            foreach ( is_array( $boxes ) ? $boxes : array() as $id => $box ) {
                $args   = is_array( $box['args'] ?? null ) ? $box['args'] : array();
                $list[] = array(
                    'id'          => (string) $id,
                    'name'        => self::text( $args['name'] ?? '' ),
                    'object_type' => self::text( $args['object_type'] ?? '' ),
                    'fields'      => is_array( $box['meta_fields'] ?? null ) ? count( $box['meta_fields'] ) : 0,
                );
            }
            return $list;
        }
        $list = array();
        foreach ( self::jet_engine()->db->query( (string) $spec['table'], array( 'status' => $spec['status'] ), null, false ) as $row ) {
            if ( ! is_array( $row ) ) {
                continue;
            }
            $labels = self::unserialized( $row['labels'] ?? null );
            $args   = self::unserialized( $row['args'] ?? null );
            $item   = array(
                'id'   => (string) ( $row['id'] ?? '' ),
                'name' => self::text( $labels['name'] ?? ( $args['name'] ?? '' ) ),
            );
            if ( is_string( $row['slug'] ?? null ) && '' !== $row['slug'] ) {
                $item['slug'] = $row['slug'];
            }
            $list[] = $item + self::facts( $kind, $row, $args );
        }
        return $list;
    }

    private static function facts( string $kind, array $row, array $args ): array {
        switch ( $kind ) {
            case 'taxonomy':
                return array( 'post_types' => array_values( array_map( 'strval', self::unserialized( $row['object_type'] ?? null ) ) ) );
            case 'relation':
                return array(
                    'parent_object' => self::text( $args['parent_object'] ?? '' ),
                    'child_object'  => self::text( $args['child_object'] ?? '' ),
                    'type'          => self::text( $args['type'] ?? '' ),
                );
            case 'query':
                return array( 'query_type' => self::text( $args['query_type'] ?? '' ) );
            case 'content_type':
                return array( 'fields' => count( self::unserialized( $row['meta_fields'] ?? null ) ) );
        }
        return array();
    }

    private static function unserialized( $value ): array {
        if ( is_array( $value ) ) {
            return $value;
        }
        if ( ! is_string( $value ) || ! \is_serialized( $value ) ) {
            return array();
        }
        $data = @unserialize( $value, array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- a JetEngine column, no object allowed.
        return is_array( $data ) ? $data : array();
    }

    private static function text( $value ): string {
        return is_scalar( $value ) ? (string) $value : '';
    }
}
