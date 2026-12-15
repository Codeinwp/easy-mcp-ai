<?php

namespace Easy_MCP_AI\Tools\Forminator;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Form extends Base_Tool {

    use Forminator_Tool;

    public function get_name() {
        return 'wp_forminator_get_form';
    }

    public function get_description() {
        return 'Reads a Forminator form as Forminator stores it: its rows in the order the form shows them, each field with every setting (element_id, the key its answers are stored under; type; field_label; required, which Forminator\'s editor saves as the text "true" or "false" (a form made from one of its templates holds true or false until then); placeholder; options; and the rest), and the form\'s settings (submission behaviour, messages, layout). Required: `form_id`. Returns { form_id, title, status, shortcode, rows, settings }: each row { position, row, parent_group, fields }, position counting from 1 the rows outside a group (the place the other Forminator field tools take), row its wrapper_id. Requires Forminator\'s permission to edit forms.';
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
                'form_id' => array(
                    'type'        => 'integer',
                    'description' => 'The form ID.',
                ),
            ),
            'required'   => array( 'form_id' ),
        );
    }

    public function execute( array $arguments ) {
        $form     = Forminator_Store::require_form( $this->form_id_argument( $arguments ) );
        $rows     = array();
        $position = 0;
        foreach ( Forminator_Store::rows( $form['fields'] ) as $row ) {
            $rows[] = array(
                'position'     => '' === $row['parent_group'] ? ++$position : null,
                'row'          => $row['wrapper_id'],
                'parent_group' => $row['parent_group'],
                'fields'       => array_map(
                    static function ( array $field ): array {
                        return array( 'element_id' => Forminator_Store::id_of( $field ) ) + $field;
                    },
                    $row['fields']
                ),
            );
        }
        return array(
            'form_id'   => $form['id'],
            'title'     => $form['title'],
            'status'    => $form['status'],
            'shortcode' => sprintf( '[forminator_form id="%d"]', $form['id'] ),
            'rows'      => $rows,
            'settings'  => array() === $form['settings'] ? new \stdClass() : $form['settings'],
        );
    }
}
