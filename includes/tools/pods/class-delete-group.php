<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Group extends Base_Tool {

    use Pods_Tool;

    public function get_name() {
        return 'wp_pods_delete_group';
    }

    public function get_description() {
        return 'Deletes an empty field group of a pod of the Pods plugin. A group that still holds fields is refused' . ( Post_Type_Tool_Hint::may_describe( 'wp_pods_update_field' ) && Post_Type_Tool_Hint::may_describe( 'wp_pods_delete_field' ) ? ': move each field to another group (wp_pods_update_field with `group`) or delete it (wp_pods_delete_field) first' : '' ) . '. Required: `pod`, `group` (its name). Returns { deleted: true, group: { id, name, label } }. Requires Pods 3.1+ and a Pods administrator.';
    }

    public function get_required_capability() {
        return Pods_Api::admin_capability();
    }

    public function get_annotations() {
        return $this->pods_annotations( 'delete' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'pod'   => array(
                    'type'        => 'string',
                    'description' => 'The pod\'s name.',
                ),
                'group' => array(
                    'type'        => 'string',
                    'description' => 'The group\'s name.',
                ),
            ),
            'required'   => array( 'pod', 'group' ),
        );
    }

    public function describe( array $arguments ) {
        /* translators: 1: group name, 2: pod name */
        return sprintf( __( 'Delete the empty field group "%1$s" of pod "%2$s"', 'easy-mcp-ai' ), self::text_arg( $arguments, 'group' ), self::text_arg( $arguments, 'pod' ) );
    }

    public function execute( array $arguments ) {
        Pods_Api::require_admin();
        $pod    = Pods_Api::pod( self::name_arg( $arguments, 'pod' ) );
        $group  = Pods_Api::group( $pod, self::name_arg( $arguments, 'group' ) );
        $fields = $group->get_fields();
        if ( array() !== $fields ) {
            throw new \Easy_MCP_AI\MCP\Detailed_Tool_Error( Refusal_Text::fit( 'Group "%s" still holds fields, so it was not deleted. Nothing was changed.', array( (string) $group->get_arg( 'name' ) ) ), sprintf( 'Its fields: %1$s.%2$s', Pods_Api::names_or_none( $fields ), Post_Type_Tool_Hint::may_reach( 'wp_pods_update_field' ) && Post_Type_Tool_Hint::may_reach( 'wp_pods_delete_field' ) ? ' Move each to another group with wp_pods_update_field (`group`), or delete it with wp_pods_delete_field, then delete the group.' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $id      = (int) $group->get_arg( 'id' );
        $deleted = Pods_Api::run(
            static function () use ( $id ) {
                return \pods_api()->delete_group( array( 'id' => $id ), true, false );
            },
            'delete the group'
        );
        if ( true !== $deleted ) {
            throw new \RuntimeException( sprintf( 'Pods did not delete group "%s" and gave no reason.', $group->get_arg( 'name' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        Pods_Api::require_deleted( $id, sprintf( 'group "%s"', $group->get_arg( 'name' ) ), '' );
        return array(
            'deleted' => true,
            'group'   => array(
                'id'    => $id,
                'name'  => (string) $group->get_arg( 'name' ),
                'label' => (string) $group->get_arg( 'label' ),
            ),
        );
    }
}
