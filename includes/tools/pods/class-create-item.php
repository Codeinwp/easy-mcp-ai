<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Item extends Base_Tool {

    use Pods_Tool;

    public function get_name() {
        return 'wp_pods_create_item';
    }

    public function get_description() {
        return 'Adds an item to an Advanced Content Type of the Pods plugin, validated and saved by Pods. Required: `pod` (its name), `values`: field names and values, e.g. { "name": "Dune", "isbn": "978-0441013593", "pages": 412, "genres": [3, 7] } (relationship and file fields take a list of ids of existing items or attachments' . ( Post_Type_Tool_Hint::may_describe( 'wp_pods_get_pod' ) ? '; wp_pods_get_pod lists the fields and which are required' : '' ) . '). An unknown field name is refused, and so is a field Pods\' own forms do not let this account edit (its access settings, a read-only field, a heading). Returns { created: true, item: { id, fields? }, hidden_fields?, stored_differently? } where hidden_fields names the fields Pods\' access settings hide from this account and stored_differently lists any field Pods saved as another value (its field types clean what they save); fields is left out, with a notice, when Pods lets this account add the item but not read it. Requires Pods 3.1+ and Pods\' add access to the pod (pods_add_<pod>).';
    }

    public function get_required_capability() {
        return 'read';
    }

    public function get_annotations() {
        return $this->pods_annotations( 'write' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'pod'    => array(
                    'type'        => 'string',
                    'description' => 'The Advanced Content Type\'s name.',
                ),
                'values' => array(
                    'type'        => 'object',
                    'description' => 'Field name => value. Text, numbers, true/false, null, or a list of ids for relationship and file fields.',
                ),
            ),
            'required'   => array( 'pod', 'values' ),
        );
    }

    public function execute( array $arguments ) {
        Pods_Api::require_available();
        $pod    = Pods_Api::content_type( self::name_arg( $arguments, 'pod' ) );
        $name   = (string) $pod->get_arg( 'name' );
        $values = Pods_Api::values( $arguments, $pod, 'an item\'s id is assigned by Pods' );
        Pods_Api::require_item_access( $name, 'add', null );
        $id = (int) Pods_Api::save(
            static function () use ( $name, $values ) {
                return \pods( $name )->add( $values );
            },
            'save the item',
            $pod,
            $values
        );
        if ( $id < 1 ) {
            throw new \RuntimeException( 'Pods did not add the item and gave no reason. Nothing was changed.' );
        }
        return Update_Item::saved( 'created', $pod, $id, $values );
    }
}
