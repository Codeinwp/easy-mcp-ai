<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Pod extends Base_Tool {

    use Pods_Tool;

    public function get_name() {
        return 'wp_pods_get_pod';
    }

    public function get_description() {
        return 'Reads one pod of the Pods plugin in full: its settings, its field groups and every field with its type and options, as Pods exports it. Required: `pod` (its name). Returns { pod: { id, name, label, type, storage, …settings, groups: [ { id, name, label, fields: [ { id, name, label, type, …options } ] } ] } }. Requires Pods 3.1+ and a Pods administrator.';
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
                'pod' => array(
                    'type'        => 'string',
                    'description' => 'The pod\'s name.',
                ),
            ),
            'required'   => array( 'pod' ),
        );
    }

    public function execute( array $arguments ) {
        Pods_Api::require_admin();
        $pod = Pods_Api::pod( self::name_arg( $arguments, 'pod' ) );
        return array( 'pod' => self::export( $pod ) );
    }

    public static function export( $pod ): array {
        return (array) Pods_Api::run(
            static function () use ( $pod ) {
                return $pod->export(
                    array(
                        'include_groups'       => true,
                        'include_group_fields' => true,
                        'include_fields'       => false,
                    )
                );
            },
            'read the pod'
        );
    }
}
