<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Connect_Items extends Relation_Tool {

    public function get_name() {
        return 'wp_jetengine_connect_items';
    }

    public function get_description() {
        return 'Connects two objects through a JetEngine relation, saved by JetEngine itself as the relation box on the parent\'s edit screen saves it. Required: `relation` (its id), `parent_id` (the object on the parent side), `child_id` (the object on the child side). In a one-to-one or one-to-many relation JetEngine replaces a connection the new one leaves no room for (the parent\'s other child in one-to-one, the child\'s other parent in either), and the reply names it. Returns { connected, relation, parent_id, child_id, replaced: [{ parent_id, child_id }] }: connected is false and nothing changes when the two are already connected. Relation meta fields are not written. Requires JetEngine, edit_posts, and edit access to both objects, as JetEngine checks it.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'idempotentHint'  => true,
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

        $children = self::connected( $relation, 'parent_object', $parent );
        $parents  = self::connected( $relation, 'child_object', $child );
        $result   = array(
            'connected' => false,
            'relation'  => self::facts( $relation ),
            'parent_id' => $parent,
            'child_id'  => $child,
            'replaced'  => array(),
        );
        if ( in_array( $child, $children, true ) ) {
            $result['notice'] = 'The two are already connected, so nothing was changed.';
            return $result;
        }

        $relation->set_update_context( 'child' );
        $saved = $relation->update( $parent, $child );
        if ( empty( $saved ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine did not connect %1$d and %2$d through relation %3$s: its update answered nothing (a jet-engine/relation/update/allow_update filter can refuse it). Nothing was changed.', $parent, $child, (string) $relation->get_id() ) );
        }

        $now_children = self::connected( $relation, 'parent_object', $parent );
        $now_parents  = self::connected( $relation, 'child_object', $child );
        if ( ! in_array( $child, $now_children, true ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine answered that it connected %1$d and %2$d through relation %3$s, but the connection does not read back.', $parent, $child, (string) $relation->get_id() ) );
        }
        foreach ( array_diff( $children, $now_children ) as $gone ) {
            $result['replaced'][] = array(
                'parent_id' => $parent,
                'child_id'  => (int) $gone,
            );
        }
        foreach ( array_diff( $parents, $now_parents ) as $gone ) {
            $result['replaced'][] = array(
                'parent_id' => (int) $gone,
                'child_id'  => $child,
            );
        }
        $result['connected'] = true;
        return $result;
    }
}
