<?php

namespace Easy_MCP_AI\Tools\JetEngine_Cct;

use Easy_MCP_AI\Drafts\Draft_Mode;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Cct_Item extends Cct_Item_Tool {

    public function get_name() {
        return 'wp_jetengine_create_cct_item';
    }

    public function get_description() {
        return 'Adds an item to a JetEngine Custom Content Type, saved by JetEngine itself. Required: `type` (the type\'s slug). Optional: `fields`: field names and values, e.g. { "title": "Spring sale", "price": 20 } (fields not sent are saved empty' . ( Post_Type_Tool_Hint::may_describe( 'wp_jetengine_list_cct_items' ) ? '; wp_jetengine_list_cct_items without a type lists each type\'s fields' : '' ) . '), `status` (publish, the default, or draft). An unknown field name is refused, and so are the item id, author and dates, which JetEngine sets. While Draft mode is on, the item is saved as a draft. When the type has a single page, JetEngine also creates its post. Returns { created: true, type, item: { id, status, author_id, created, modified, single_post_id?, fields }, stored_differently? } where stored_differently lists any field JetEngine saved as another value. Requires JetEngine\'s Custom Content Types module and the type\'s own access capability (manage_options unless the type names another).';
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
        return array(
            'type'       => 'object',
            'properties' => array(
                'type'   => self::type_property(),
                'fields' => self::fields_property( 'A field not sent is saved empty.' ),
                'status' => self::status_property(),
            ),
            'required'   => array( 'type' ),
        );
    }

    public function execute( array $arguments ) {
        $factory = self::factory( $arguments );
        $sent    = self::sent_fields( $factory, $arguments );
        $status  = self::sent_status( $arguments ) ?? 'publish';
        $drafted = 'publish' === $status && Draft_Mode::drafts_new();
        if ( $drafted ) {
            $status = 'draft';
        }

        $id   = self::save( $factory, array_merge( $sent, array( 'cct_status' => $status ) ) );
        $item = self::shaped( $factory, self::require_item( $factory, $id ) );

        $result = array(
            'created' => true,
            'type'    => (string) $factory->get_arg( 'slug' ),
            'item'    => $item,
        );
        $differ = self::stored_differently( $sent, $item['fields'] );
        if ( array() !== $differ ) {
            $result['stored_differently'] = $differ;
        }
        if ( $drafted ) {
            $result['notice'] = 'Draft mode is on, so the item was saved as a draft. A person publishes it in JetEngine.';
        }
        return $result;
    }
}
