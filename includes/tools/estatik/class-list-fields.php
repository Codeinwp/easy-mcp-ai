<?php

namespace Easy_MCP_AI\Tools\Estatik;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Fields extends Base_Tool {

    use Estatik_Tool;

    public function get_name() {
        return 'wp_estatik_list_fields';
    }

    public function get_description() {
        return 'Lists the fields of an Estatik real estate property (price, area, bedrooms, address, features …): Estatik\'s own and those added in its Fields Builder. Each: { name, label, kind, type, section, writable, note?, options? (key => label, for a choice), taxonomy?, multiple?, terms? ([{ id, name }], for a taxonomy field), date_format?, row_fields? (for a repeater) }. kind says what a value is: text, number, boolean, choice, choices, date, terms (term IDs or names), location (a place name), media (attachment IDs), repeater (a list of rows), or system/internal (not written here).' . ( Post_Type_Tool_Hint::may_describe( 'wp_estatik_update_property' ) ? ' Write values with wp_estatik_update_property.' : '' ) . ' Requires Estatik active and its property editing capability.';
    }

    public function get_covers(): string {
        return 'real estate listing fields, property price area rooms address';
    }

    public function get_annotations() {
        return $this->estatik_annotations( 'read' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => new \stdClass(),
        );
    }

    public function execute( array $arguments ) {
        Property_Fields::require_available();
        $fields = array();
        foreach ( Property_Fields::fields() as $name => $info ) {
            $fields[] = Property_Fields::describe( $name, $info );
        }
        return array(
            'post_type' => Property_Fields::POST_TYPE,
            'fields'    => $fields,
        );
    }
}
