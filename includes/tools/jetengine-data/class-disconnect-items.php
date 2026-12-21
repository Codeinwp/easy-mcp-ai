<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Disconnect_Items extends Relation_Tool {

    public function get_name() {
        return 'wp_jetengine_disconnect_items';
    }

    public function get_description() {
        return 'Removes the connection between two objects of a JetEngine relation, through JetEngine itself, as the relation box\'s disconnect does; the objects themselves are kept, and the connection\'s relation meta values are deleted with it. Required: `relation` (its id), `parent_id`, `child_id`. Two objects that are not connected are refused. Returns { disconnected: true, relation, parent_id, child_id }. Requires JetEngine, edit_posts, and edit access to both objects, as JetEngine checks it.';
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
                'relation'  => self::relation_property(),
                'parent_id' => self::object_property( 'The object on the parent side.' ),
                'child_id'  => self::object_property( 'The object on the child side.' ),
            ),
            'required'   => array( 'relation', 'parent_id', 'child_id' ),
        );
    }

    public function execute( array $arguments ) {
        $relation = self::relation( $arguments );
        $parent   = self::object_id( $arguments, 'parent_id' );
        $child    = self::object_id( $arguments, 'child_id' );
        self::require_object( $relation, 'parent_object', $parent );
        self::require_object( $relation, 'child_object', $child );

        if ( ! in_array( $child, self::connected( $relation, 'parent_object', $parent ), true ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( '%1$d and %2$d are not connected through relation %3$s. Nothing was changed.', $parent, $child, (string) $relation->get_id() ) );
        }
        $relation->delete_rows( $parent, $child );
        if ( in_array( $child, self::connected( $relation, 'parent_object', $parent ), true ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine did not remove the connection between %1$d and %2$d of relation %3$s: it still reads back.', $parent, $child, (string) $relation->get_id() ) );
        }
        return array(
            'disconnected' => true,
            'relation'     => self::facts( $relation ),
            'parent_id'    => $parent,
            'child_id'     => $child,
        );
    }
}
