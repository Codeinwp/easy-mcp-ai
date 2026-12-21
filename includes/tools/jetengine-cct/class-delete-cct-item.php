<?php

namespace Easy_MCP_AI\Tools\JetEngine_Cct;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Cct_Item extends Cct_Item_Tool {

    public function get_name() {
        return 'wp_jetengine_delete_cct_item';
    }

    public function get_description() {
        return 'Deletes an item of a JetEngine Custom Content Type for good (JetEngine has no trash for them). Required: `type` (the type\'s slug), `id` (the item\'s _ID). An id the type does not have is refused. When the item has a single page, JetEngine deletes its post for good too. Returns { deleted: true, type, item } with the item as it was. Requires JetEngine\'s Custom Content Types module and the type\'s own access capability (manage_options unless the type names another).';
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
                'type' => self::type_property(),
                'id'   => self::id_property(),
            ),
            'required'   => array( 'type', 'id' ),
        );
    }

    public function execute( array $arguments ) {
        $factory = self::factory( $arguments );
        $id      = self::id( $arguments );
        $stored  = self::require_item( $factory, $id );
        self::require_strict_allows( $factory, $id, (string) ( $stored['cct_status'] ?? '' ), '' );

        $factory->get_item_handler()->raw_delete_item( $id );

        $slug = (string) $factory->get_arg( 'slug' );
        if ( null !== self::stored( $factory, $id ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine did not delete item %1$d of Custom Content Type "%2$s": it is still stored.', $id, $slug ) );
        }
        $item   = self::shaped( $factory, $stored );
        $result = array(
            'deleted' => true,
            'type'    => $slug,
            'item'    => $item,
        );
        if ( ! empty( $item['single_post_id'] ) ) {
            $result['notice'] = null === \get_post( $item['single_post_id'] )
                ? sprintf( 'JetEngine also deleted the item\'s single page, post %d, for good.', $item['single_post_id'] )
                : sprintf( 'The item\'s single page, post %d, is still there: JetEngine did not delete it.', $item['single_post_id'] );
        }
        return $result;
    }
}
