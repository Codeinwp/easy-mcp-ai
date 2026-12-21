<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Definition extends Definition_Tool {

    public function get_name() {
        return 'wp_jetengine_get_definition';
    }

    public function get_description() {
        return 'Reads one JetEngine definition (a post type, taxonomy, meta box, options page, relation, query, Custom Content Type, admin page or glossary, or JetEngine\'s changes to a type it did not register) through JetEngine\'s own route. Returns { kind, id, settings }: settings is JetEngine\'s own form of it, with JetEngine\'s key names (general_settings, labels, advanced_settings, meta_fields, fields, args, …), the shape '
            . ( Post_Type_Tool_Hint::may_describe( 'wp_jetengine_update_definition' ) ? 'wp_jetengine_update_definition' : 'the update tool' )
            . ' takes. For built_in_post_type and built_in_taxonomy the settings are WordPress\'s registration with JetEngine\'s changes applied. Requires JetEngine and manage_options.';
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
                'kind' => self::kind_property( array_keys( self::KINDS ) ),
                'id'   => self::id_property(),
            ),
            'required'   => array( 'kind', 'id' ),
        );
    }

    public function execute( array $arguments ) {
        $kind = self::kind( $arguments, array_keys( self::KINDS ) );
        $id   = self::require_definition( $kind, $arguments['id'] ?? null );
        return array(
            'kind'     => $kind,
            'id'       => $id,
            'settings' => $this->read( $kind, $id ),
        );
    }
}
