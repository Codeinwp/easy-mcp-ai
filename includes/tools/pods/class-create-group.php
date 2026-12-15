<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Group extends Base_Tool {

    use Pods_Tool;

    public function get_name() {
        return 'wp_pods_create_group';
    }

    public function get_description() {
        return 'Adds a field group to a pod of the Pods plugin (every Pods field belongs to a group; on an edit screen each group is a box). Required: `pod`, `name` (lowercase letters, digits and underscores). Optional: `label`, `description`. Returns { created: true, group: { id, name, label, description, fields: [] } }.' . ( Post_Type_Tool_Hint::may_describe( 'wp_pods_create_field' ) ? ' Add fields to it with wp_pods_create_field.' : '' ) . ' Requires Pods 3.1+ and a Pods administrator.';
    }

    public function get_required_capability() {
        return Pods_Api::admin_capability();
    }

    public function get_annotations() {
        return $this->pods_annotations( 'write' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'pod'         => array(
                    'type'        => 'string',
                    'description' => 'The pod\'s name.',
                ),
                'name'        => array(
                    'type'        => 'string',
                    'description' => 'The group\'s name, unique in the pod.',
                ),
                'label'       => array(
                    'type'        => 'string',
                    'description' => 'The group\'s label (the box title); defaults to the name.',
                ),
                'description' => array(
                    'type'        => 'string',
                    'description' => 'The group\'s description.',
                ),
            ),
            'required'   => array( 'pod', 'name' ),
        );
    }

    public function execute( array $arguments ) {
        Pods_Api::require_admin();
        $pod  = Pods_Api::pod( self::name_arg( $arguments, 'pod' ) );
        $name = self::name_arg( $arguments, 'name' );
        foreach ( $pod->get_groups() as $group ) {
            if ( (string) $group->get_arg( 'name' ) === $name ) {
                throw new \InvalidArgumentException( Refusal_Text::fit( 'The pod already has a group named "%1$s"%2$s. Nothing was changed.', array( $name, Post_Type_Tool_Hint::may_reach( 'wp_pods_update_group' ) ? '; change it with wp_pods_update_group' : '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        $params = array(
            'pod'   => $pod,
            'name'  => $name,
            'label' => '' !== self::text_arg( $arguments, 'label' ) ? self::text_arg( $arguments, 'label' ) : $name,
        );
        if ( isset( $arguments['description'] ) ) {
            $params['description'] = self::markup_arg( $arguments, 'description' );
        }
        $id = (int) Pods_Api::run(
            static function () use ( $params ) {
                return \pods_api()->add_group( $params );
            },
            'create the group'
        );
        if ( $id < 1 ) {
            throw new \RuntimeException( 'Pods did not create the group and gave no reason. Nothing was changed.' );
        }
        return array(
            'created' => true,
            'group'   => self::group_of( $id ),
        );
    }

    public static function group_of( int $id ): array {
        $group = Pods_Api::run(
            static function () use ( $id ) {
                return \pods_api()->load_group( array( 'id' => $id, 'bypass_cache' => true ), false );
            },
            'read the group'
        );
        if ( ! is_object( $group ) ) {
            return array( 'id' => $id );
        }
        $fields = array();
        foreach ( $group->get_fields() as $field ) {
            $fields[] = (string) $field->get_arg( 'name' );
        }
        return array(
            'id'          => $id,
            'name'        => (string) $group->get_arg( 'name' ),
            'label'       => (string) $group->get_arg( 'label' ),
            'description' => (string) $group->get_arg( 'description' ),
            'fields'      => $fields,
        );
    }
}
