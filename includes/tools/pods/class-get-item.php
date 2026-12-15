<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Item extends Base_Tool {

    use Pods_Tool;

    public function get_name() {
        return 'wp_pods_get_item';
    }

    public function get_description() {
        return 'Reads one item of an Advanced Content Type of the Pods plugin with every field value, as Pods reads it; relationship and file fields as ids. Required: `pod` (its name), `id` (an item id). Returns { item: { id, fields: { name: value } } }. Requires Pods 3.1+ and Pods\' read access to the item.';
    }

    public function get_required_capability() {
        return 'read';
    }

    public function get_annotations() {
        return $this->pods_annotations( 'read' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'pod' => array(
                    'type'        => 'string',
                    'description' => 'The Advanced Content Type\'s name.',
                ),
                'id'  => array(
                    'type'        => 'integer',
                    'description' => 'The item\'s id.',
                ),
            ),
            'required'   => array( 'pod', 'id' ),
        );
    }

    public function execute( array $arguments ) {
        Pods_Api::require_available();
        $pod  = Pods_Api::content_type( self::name_arg( $arguments, 'pod' ) );
        $id   = $this->parse_required_id( $arguments['id'] ?? null, 'id' );
        $item = self::item( $pod, $id );
        Pods_Api::require_item_access( (string) $pod->get_arg( 'name' ), 'read', $id );
        return Pods_Api::masked( self::shown( $item, $pod, $id ), $pod, array( 'item.fields' ) );
    }

    public static function shown( $item, $pod, int $id ): array {
        $access = Pods_Api::readable( $pod, $id );
        $result = array(
            'item' => array(
                'id'     => $id,
                'fields' => Pods_Api::read( $item, $pod, $access['readable'] ),
            ),
        );
        if ( array() !== $access['hidden'] ) {
            $result['hidden_fields'] = $access['hidden'];
        }
        return $result;
    }

    public static function item( $pod, int $id ) {
        $name = (string) $pod->get_arg( 'name' );
        $item = Pods_Api::run(
            static function () use ( $name, $id ) {
                return \pods( $name, $id );
            },
            'load the item'
        );
        if ( ! is_object( $item ) || ! $item->exists() ) {
            throw new \InvalidArgumentException( Refusal_Text::fit( 'Pod "%1$s" has no item %2$d.%3$s', array( $name, (string) $id, Post_Type_Tool_Hint::may_reach( 'wp_pods_list_items' ) ? ' wp_pods_list_items lists them.' : '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $item;
    }
}
