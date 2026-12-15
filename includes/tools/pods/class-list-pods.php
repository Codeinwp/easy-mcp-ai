<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Pods extends Base_Tool {

    use Pods_Tool;

    const TYPES = array( 'post_type', 'taxonomy', 'pod', 'settings', 'user', 'media', 'comment', 'table' );

    public function get_name() {
        return 'wp_pods_list_pods';
    }

    public function get_description() {
        return 'Lists the pods of the Pods plugin: custom post types and taxonomies it created, Advanced Content Types (type "pod", items in their own table), settings pages, and the WordPress types it extends (post, page, user, media, comment). Optional `type` filter. Returns { pods: [ { id, name, label, type, storage, object, groups: [ { name, label, fields: [names] } ] } ], total }.' . ( Post_Type_Tool_Hint::may_describe( 'wp_pods_get_pod' ) ? ' Read one pod in full with wp_pods_get_pod.' : '' ) . ' Requires Pods 3.1+ and a Pods administrator.';
    }

    public function get_required_capability() {
        return Pods_Api::admin_capability();
    }

    public function get_annotations() {
        return $this->pods_annotations( 'read' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'type' => array(
                    'type'        => 'string',
                    'enum'        => self::TYPES,
                    'description' => 'Only pods of this type. "pod" is an Advanced Content Type.',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        Pods_Api::require_admin();
        $type = self::text_arg( $arguments, 'type' );
        if ( isset( $arguments['type'] ) ) {
            $this->refuse_unless_one_of( 'type', $type, self::TYPES, $arguments['type'], implode( ', ', self::TYPES ) );
        }
        $loaded = Pods_Api::run(
            static function () {
                return \pods_api()->load_pods( array() );
            },
            'list the pods'
        );
        $pods = array();
        foreach ( is_array( $loaded ) ? $loaded : array() as $pod ) {
            if ( is_object( $pod ) && ( '' === $type || (string) $pod->get_arg( 'type' ) === $type ) ) {
                $pods[] = self::summary( $pod );
            }
        }
        return array(
            'pods'  => $pods,
            'total' => count( $pods ),
        );
    }

    public static function summary( $pod ): array {
        $groups = array();
        foreach ( $pod->get_groups() as $group ) {
            $fields = array();
            foreach ( $group->get_fields() as $field ) {
                $fields[] = (string) $field->get_arg( 'name' );
            }
            $groups[] = array(
                'name'   => (string) $group->get_arg( 'name' ),
                'label'  => (string) $group->get_arg( 'label' ),
                'fields' => $fields,
            );
        }
        return array(
            'id'      => (int) $pod->get_arg( 'id' ),
            'name'    => (string) $pod->get_arg( 'name' ),
            'label'   => (string) $pod->get_arg( 'label' ),
            'type'    => (string) $pod->get_arg( 'type' ),
            'storage' => (string) $pod->get_arg( 'storage' ),
            'object'  => (string) $pod->get_arg( 'object' ),
            'groups'  => $groups,
        );
    }
}
