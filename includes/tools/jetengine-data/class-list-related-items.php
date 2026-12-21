<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Related_Items extends Relation_Tool {

    public function get_name() {
        return 'wp_jetengine_list_related_items';
    }

    public function get_description() {
        return 'Lists what a JetEngine relation connects to one object (a post, term, user or Custom Content Type item), as JetEngine\'s relation box on its edit screen shows it. Without `relation`, lists the active relations: { relations: [{ id, name, parent_object, child_object, type }] } (parent_object and child_object as JetEngine names them: posts::<post type>, terms::<taxonomy>, mix::users, cct::<slug>). Otherwise required: `relation` (its id), and `parent_id` (the object on the parent side, to list its children) or `child_id` (to list its parents). Returns { relation, parent_id | child_id, related: [{ id, title }] }. Requires JetEngine, edit_posts, and edit access to the object named, as JetEngine checks it.';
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
                'relation'  => self::relation_property(),
                'parent_id' => self::object_property( 'An object on the parent side: list its children.' ),
                'child_id'  => self::object_property( 'An object on the child side: list its parents.' ),
            ),
        );
    }

    public function execute( array $arguments ) {
        if ( ! isset( $arguments['relation'] ) || '' === $arguments['relation'] ) {
            return array( 'relations' => array_values( array_map( array( self::class, 'facts' ), self::active() ) ) );
        }
        $relation = self::relation( $arguments );
        if ( isset( $arguments['parent_id'] ) === isset( $arguments['child_id'] ) ) {
            throw Detailed_Runtime_Error::for_validation( 'Send parent_id to list an object\'s children, or child_id to list its parents, not both. Nothing was read.' );
        }
        $side  = isset( $arguments['parent_id'] ) ? 'parent_object' : 'child_object';
        $key   = 'parent_object' === $side ? 'parent_id' : 'child_id';
        $id    = self::object_id( $arguments, $key );
        self::require_object( $relation, $side, $id );
        $other   = 'parent_object' === $side ? 'child_object' : 'parent_object';
        $type    = (string) $relation->get_args( $other );
        $helper  = self::relations()->types_helper;
        $related = array();
        foreach ( self::connected( $relation, $side, $id ) as $related_id ) {
            $related[] = array(
                'id'    => $related_id,
                'title' => (string) $helper->get_type_item_title( $type, $related_id, $relation ),
            );
        }
        return array(
            'relation' => self::facts( $relation ),
            $key       => $id,
            'related'  => $related,
        );
    }
}
