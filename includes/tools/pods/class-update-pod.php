<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Pod extends Base_Tool {

    use Pods_Tool;

    public function get_name() {
        return 'wp_pods_update_pod';
    }

    public function get_description() {
        return 'Changes the label or settings of a pod of the Pods plugin, as its Edit Pod screen does. Required: `pod` (its name). Optional: `label`, and `options`: Pods settings by their Pods names (e.g. { "label_singular": "Book", "public": 1, "rest_enable": 1, "supports_thumbnail": 1, "hierarchical": 0 }' . ( Post_Type_Tool_Hint::may_describe( 'wp_pods_get_pod' ) ? '; wp_pods_get_pod shows the current ones' : '' ) . '). A pod cannot be renamed, retyped or moved to other storage here; `update_count_callback` is refused. Groups and fields have their own tools. Returns { updated: true, pod: { … }, stored_differently? } where stored_differently lists any setting Pods saved as another value. Requires Pods 3.1+ and a Pods administrator.';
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
                'pod'     => array(
                    'type'        => 'string',
                    'description' => 'The pod\'s name.',
                ),
                'label'   => array(
                    'type'        => 'string',
                    'description' => 'The new (plural) label.',
                ),
                'options' => array(
                    'type'        => 'object',
                    'description' => 'Pods settings of the pod by their Pods names. update_count_callback, name, type, storage, object, groups and fields are refused.',
                ),
            ),
            'required'   => array( 'pod' ),
        );
    }

    public function execute( array $arguments ) {
        Pods_Api::require_admin();
        $pod     = Pods_Api::pod( self::name_arg( $arguments, 'pod' ) );
        $changes = Pods_Api::options( $arguments, Pods_Api::REFUSED_POD_OPTIONS );
        if ( isset( $arguments['label'] ) ) {
            $changes['label'] = self::name_arg( $arguments, 'label' );
        }
        if ( array() === $changes ) {
            throw new \InvalidArgumentException( 'Send `label` or `options` with at least one setting. Nothing was changed.' );
        }
        $before = Pods_Api::args( $pod, array_keys( $changes ) );
        if ( array() === Pods_Api::stored_differently( $changes, $before ) ) {
            return array(
                'updated' => false,
                'pod'     => List_Pods::summary( $pod ),
                'notice'  => 'The pod already has every value sent, so nothing was saved.',
            );
        }
        $id = (int) $pod->get_arg( 'id' );
        Pods_Api::run(
            static function () use ( $id, $pod, $changes ) {
                return \pods_api()->save_pod( array_merge( $changes, array( 'id' => $id, 'pod' => $pod ) ) );
            },
            'save the pod'
        );
        $saved  = Pods_Api::run(
            static function () use ( $id ) {
                return \pods_api()->load_pod( array( 'id' => $id, 'bypass_cache' => true ), false );
            },
            'read the pod back'
        );
        if ( ! is_object( $saved ) ) {
            throw new \RuntimeException( sprintf( 'Pods saved pod %d but could not read it back, so what it stored is not known.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $stored  = Pods_Api::args( $saved, array_keys( $changes ) );
        $changed = array() !== Pods_Api::stored_differently( $before, $stored );
        $result  = array(
            'updated' => $changed,
            'pod'     => List_Pods::summary( $saved ),
        );
        if ( ! $changed ) {
            $result['notice'] = Pods_Api::UNCHANGED_AFTER_SAVE;
        }
        $differ = Pods_Api::stored_differently( $changes, $stored );
        if ( array() !== $differ ) {
            $result['stored_differently'] = $differ;
        }
        return $result;
    }
}
