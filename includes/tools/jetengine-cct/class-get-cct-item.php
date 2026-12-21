<?php

namespace Easy_MCP_AI\Tools\JetEngine_Cct;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Cct_Item extends Cct_Item_Tool {

    public function get_name() {
        return 'wp_jetengine_get_cct_item';
    }

    public function get_description() {
        return 'Reads one item of a JetEngine Custom Content Type. Required: `type` (the type\'s slug), `id` (the item\'s _ID). Returns { type, item: { id, status, author_id, created, modified, single_post_id?, fields } } with every field of the type under fields. Requires JetEngine\'s Custom Content Types module and the type\'s own access capability (manage_options unless the type names another).';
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
                'type' => self::type_property(),
                'id'   => self::id_property(),
            ),
            'required'   => array( 'type', 'id' ),
        );
    }

    public function execute( array $arguments ) {
        $factory = self::factory( $arguments );
        $id      = self::id( $arguments );
        return array(
            'type' => (string) $factory->get_arg( 'slug' ),
            'item' => self::shaped( $factory, self::require_item( $factory, $id ) ),
        );
    }
}
