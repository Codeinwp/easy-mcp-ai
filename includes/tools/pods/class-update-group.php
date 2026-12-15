<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Group extends Base_Tool {

    use Pods_Tool;

    public function get_name() {
        return 'wp_pods_update_group';
    }

    public function get_description() {
        return 'Changes the label or description of a field group of a pod of the Pods plugin. Required: `pod`, `group` (its name), and `label` or `description`. Returns { updated: true, group: { id, name, label, description, fields } }. Requires Pods 3.1+ and a Pods administrator.';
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
                'group'       => array(
                    'type'        => 'string',
                    'description' => 'The group\'s name.',
                ),
                'label'       => array(
                    'type'        => 'string',
                    'description' => 'The new label.',
                ),
                'description' => array(
                    'type'        => 'string',
                    'description' => 'The new description.',
                ),
            ),
            'required'   => array( 'pod', 'group' ),
        );
    }

    public function execute( array $arguments ) {
        Pods_Api::require_admin();
        $pod     = Pods_Api::pod( self::name_arg( $arguments, 'pod' ) );
        $group   = Pods_Api::group( $pod, self::name_arg( $arguments, 'group' ) );
        $changes = array();
        if ( isset( $arguments['label'] ) ) {
            $changes['label'] = self::name_arg( $arguments, 'label' );
        }
        if ( isset( $arguments['description'] ) ) {
            $changes['description'] = self::markup_arg( $arguments, 'description' );
        }
        if ( array() === $changes ) {
            throw new \InvalidArgumentException( 'Send `label` or `description`. Nothing was changed.' );
        }
        $id = (int) $group->get_arg( 'id' );
        if ( array() === Pods_Api::stored_differently( $changes, Pods_Api::args( $group, array_keys( $changes ) ) ) ) {
            return array(
                'updated' => false,
                'group'   => Create_Group::group_of( $id ),
                'notice'  => 'The group already has every value sent, so nothing was saved.',
            );
        }
        Pods_Api::run(
            static function () use ( $id, $group, $pod, $changes ) {
                return \pods_api()->save_group( array_merge( $changes, array( 'id' => $id, 'group' => $group, 'pod' => $pod ) ) );
            },
            'save the group'
        );
        return array(
            'updated' => true,
            'group'   => Create_Group::group_of( $id ),
        );
    }
}
