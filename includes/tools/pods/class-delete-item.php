<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Item extends Base_Tool {

    use Pods_Tool;

    public function get_name() {
        return 'wp_pods_delete_item';
    }

    public function get_description() {
        return 'Permanently deletes an item of an Advanced Content Type of the Pods plugin (there is no trash), with its relationships. Required: `pod`, `id`. Returns { deleted: true, item: { id } }. Requires Pods 3.1+ and Pods\' delete access to the item (pods_delete_<pod>, and pods_delete_others_<pod> for an item another user authored). Posts of a post-type pod are deleted with the post and CPT tools.';
    }

    public function get_required_capability() {
        return 'read';
    }

    public function get_annotations() {
        return $this->pods_annotations( 'delete' );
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

    public function describe( array $arguments ) {
        $id = isset( $arguments['id'] ) && is_numeric( $arguments['id'] ) ? (int) $arguments['id'] : 0;
        /* translators: 1: item id, 2: pod name */
        return sprintf( __( 'Permanently delete item %1$d of pod "%2$s"', 'easy-mcp-ai' ), $id, self::text_arg( $arguments, 'pod' ) );
    }

    public function execute( array $arguments ) {
        Pods_Api::require_available();
        $pod  = Pods_Api::content_type( self::name_arg( $arguments, 'pod' ) );
        $name = (string) $pod->get_arg( 'name' );
        $id   = $this->parse_required_id( $arguments['id'] ?? null, 'id' );
        $item = Get_Item::item( $pod, $id );
        Pods_Api::require_item_access( $name, 'delete', $id );
        Pods_Api::run(
            static function () use ( $item ) {
                return $item->delete();
            },
            'delete the item'
        );
        $still = Pods_Api::run(
            static function () use ( $name, $id ) {
                return \pods( $name, $id )->exists();
            },
            'check the delete'
        );
        if ( $still ) {
            throw new \RuntimeException( sprintf( 'Pods did not delete item %1$d of pod "%2$s": it is still there.', $id, $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'deleted' => true,
            'item'    => array( 'id' => $id ),
        );
    }
}
