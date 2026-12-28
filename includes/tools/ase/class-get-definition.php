<?php

namespace Easy_MCP_AI\Tools\Ase;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Definition extends Base_Tool {

    use Ase_Tool;

    public function get_name() {
        return 'wp_ase_get_definition';
    }

    public function get_description() {
        return 'Reads one definition of Admin and Site Enhancements (ASE) Pro: a field group, custom post type, custom taxonomy or options page. Required: `id`'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_ase_list_definitions' ) ? ', from wp_ase_list_definitions' : '' )
            . '. Returns { id, kind, title, status, settings }. The settings of a post type, taxonomy or options page carry ASE\'s own names (cpt_…, ctax_…, options_page_…), one not stored yet with ASE\'s default. A field group\'s are title, fields (each with its id, name, label, type, parent_id, options and conditional_logic), rules (where it shows) and extras. Requires ASE Pro with Custom Content Types on, and manage_options.';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    public function get_annotations() {
        return $this->ase_annotations( 'read' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'id' => array(
                    'type'        => 'integer',
                    'description' => 'The definition\'s ID.',
                ),
            ),
            'required'   => array( 'id' ),
        );
    }

    public function execute( array $arguments ) {
        Ase::require_available();
        list( $kind, $post ) = Definitions::find( $this->parse_required_id( $arguments['id'] ?? null, 'id' ) );
        return Definitions::read( $kind, $post );
    }
}
