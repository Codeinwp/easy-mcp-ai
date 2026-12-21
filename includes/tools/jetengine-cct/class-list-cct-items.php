<?php

namespace Easy_MCP_AI\Tools\JetEngine_Cct;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Cct_Items extends Cct_Item_Tool {

    const LIMIT     = 20;
    const MAX_LIMIT = 100;

    public function get_name() {
        return 'wp_jetengine_list_cct_items';
    }

    public function get_description() {
        return 'Lists the items of a JetEngine Custom Content Type, newest first. Without `type`, lists the Custom Content Types your account can use, each with its fields (name, title, type and, for a choice field, its option keys). Optional: `search` (text matched in any of the type\'s fields), `where`: field names and exact values, e.g. { "city": "Paris" }, `status` (publish or draft), `orderby` (a field, or _ID, cct_created, cct_modified), `order` (asc or desc), `limit` (default 20, at most 100), `offset`. Returns { type, total, limit, offset, items: [{ id, status, author_id, created, modified, single_post_id?, fields }] }. Requires JetEngine\'s Custom Content Types module and the type\'s own access capability (manage_options unless the type names another).';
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
            'properties' => array(
                'type'    => self::type_property(),
                'search'  => array(
                    'type'        => 'string',
                    'description' => 'Text to find in any of the type\'s fields.',
                ),
                'where'   => array(
                    'type'        => 'object',
                    'description' => 'Field names and the exact value each must hold, e.g. { "city": "Paris" }.',
                ),
                'status'  => self::status_property(),
                'orderby' => array(
                    'type'        => 'string',
                    'description' => 'A field name, or _ID, cct_created or cct_modified. Default _ID.',
                ),
                'order'   => array(
                    'type' => 'string',
                    'enum' => array( 'asc', 'desc' ),
                ),
                'limit'   => array(
                    'type'    => 'integer',
                    'minimum' => 1,
                    'maximum' => self::MAX_LIMIT,
                ),
                'offset'  => array(
                    'type'    => 'integer',
                    'minimum' => 0,
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        if ( ! isset( $arguments['type'] ) || '' === $arguments['type'] ) {
            return self::types();
        }
        $factory = self::factory( $arguments );
        $fields  = self::fields( $factory );
        $query   = self::query( $factory, $fields, $arguments );
        $limit   = min( self::MAX_LIMIT, max( 1, (int) ( $arguments['limit'] ?? self::LIMIT ) ) );
        $offset  = max( 0, (int) ( $arguments['offset'] ?? 0 ) );
        $order   = self::order( $factory, $arguments );

        $db   = $factory->db;
        $flag = $db->get_format_flag();
        $db->set_format_flag( \ARRAY_A );
        try {
            $rows  = $db->query( $query, $limit, $offset, $order );
            $total = $db->count( $query );
        } finally {
            $db->set_format_flag( $flag );
        }
        if ( null === $total ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'The items of Custom Content Type "%s" could not be counted (the database answered an error). Nothing was changed.', (string) $factory->get_arg( 'slug' ) ) );
        }
        $items = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row ) {
            if ( is_array( $row ) ) {
                $items[] = self::shaped( $factory, $row );
            }
        }
        return array(
            'type'   => (string) $factory->get_arg( 'slug' ),
            'total'  => (int) $total,
            'limit'  => $limit,
            'offset' => $offset,
            'items'  => $items,
        );
    }

    private static function types(): array {
        if ( null === self::manager() ) {
            throw Detailed_Runtime_Error::fitted( 'JetEngine\'s Custom Content Types module is not active on this site. Nothing was read or changed.' );
        }
        $types = array();
        foreach ( self::usable_types() as $slug => $factory ) {
            $fields = array();
            foreach ( self::fields( $factory ) as $name => $field ) {
                $entry = array(
                    'name'  => $name,
                    'title' => (string) ( $field['title'] ?? $name ),
                    'type'  => (string) ( $field['type'] ?? '' ),
                );
                $options = self::option_keys( $field );
                if ( array() !== $options ) {
                    $entry['options'] = $options;
                }
                $fields[] = $entry;
            }
            $types[] = array(
                'slug'        => $slug,
                'name'        => (string) $factory->get_arg( 'name' ),
                'has_single'  => (bool) $factory->get_arg( 'has_single' ),
                'fields'      => $fields,
            );
        }
        return array( 'types' => $types );
    }

    private static function option_keys( array $field ): array {
        $keys = array();
        foreach ( is_array( $field['options'] ?? null ) ? $field['options'] : array() as $option ) {
            if ( is_array( $option ) && isset( $option['key'] ) && is_scalar( $option['key'] ) ) {
                $keys[] = (string) $option['key'];
            }
        }
        return $keys;
    }

    private static function query( object $factory, array $fields, array $arguments ): array {
        $query = array();
        $where = $arguments['where'] ?? array();
        if ( ! is_array( $where ) ) {
            throw Detailed_Runtime_Error::for_validation( 'where must be an object of field names and values. Nothing was read.' );
        }
        foreach ( $where as $name => $value ) {
            if ( ! isset( $fields[ $name ] ) ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( 'where names "%1$s", which is not a field of Custom Content Type "%2$s" (its fields: %3$s). Nothing was read.', $name, (string) $factory->get_arg( 'slug' ), implode( ', ', array_keys( $fields ) ) ) );
            }
            if ( ! is_scalar( $value ) ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( 'where.%s must be text or a number. Nothing was read.', $name ) );
            }
            $query[] = array(
                'field' => (string) $name,
                'value' => is_bool( $value ) ? (string) (int) $value : (string) $value,
            );
        }
        $status = self::sent_status( $arguments );
        if ( null !== $status ) {
            $query[] = array(
                'field' => 'cct_status',
                'value' => $status,
            );
        }
        $search = isset( $arguments['search'] ) && is_string( $arguments['search'] ) ? $arguments['search'] : '';
        if ( '' !== $search && array() !== $fields ) {
            global $wpdb;
            $like = array( 'relation' => 'OR' );
            foreach ( array_keys( $fields ) as $name ) {
                $like[] = array(
                    'field'    => $name,
                    'operator' => 'LIKE',
                    'value'    => '%' . $wpdb->esc_like( $search ) . '%',
                );
            }
            $query[] = $like;
        }
        return $query;
    }

    private static function order( object $factory, array $arguments ): array {
        $orderby = isset( $arguments['orderby'] ) && is_string( $arguments['orderby'] ) && '' !== $arguments['orderby'] ? $arguments['orderby'] : '_ID';
        $columns = array_keys( (array) $factory->get_formatted_fields() );
        if ( ! in_array( $orderby, $columns, true ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'orderby must be one of %1$s, not "%2$s". Nothing was read.', implode( ', ', $columns ), $orderby ) );
        }
        return array(
            array(
                'orderby' => $orderby,
                'order'   => 'asc' === ( $arguments['order'] ?? 'desc' ) ? 'asc' : 'desc',
            ),
        );
    }
}
