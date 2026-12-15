<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Field extends Base_Tool {

    use Pods_Tool;

    public function get_name() {
        return 'wp_pods_delete_field';
    }

    public function get_description() {
        return 'Deletes a field of a pod of the Pods plugin. On a pod stored in a table (every Advanced Content Type) its column is dropped with every value in it; on a meta-stored pod the values stay in meta, unread. Required: `pod`, `field` (its name). Returns { deleted: true, field: { id, name, type }, removed }. Requires Pods 3.1+ and a Pods administrator.';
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
                'field' => array(
                    'type'        => 'string',
                    'description' => 'The field\'s name.',
                ),
            ),
            'required'   => array( 'pod', 'field' ),
        );
    }

    public function describe( array $arguments ) {
        /* translators: 1: field name, 2: pod name */
        $text = sprintf( __( 'Delete field "%1$s" of pod "%2$s" and the values a table keeps for it.', 'easy-mcp-ai' ), self::text_arg( $arguments, 'field' ), self::text_arg( $arguments, 'pod' ) );
        if ( null !== Pods_Api::unavailable() ) {
            return $text;
        }
        try {
            $field = Pods_Api::field( Pods_Api::pod( self::text_arg( $arguments, 'pod' ) ), self::text_arg( $arguments, 'field' ) );
            return trim( $text . ' ' . self::paired( $field ) );
        } catch ( \Exception $e ) {
            return $text;
        }
    }

    public function execute( array $arguments ) {
        Pods_Api::require_admin();
        $pod     = Pods_Api::pod( self::name_arg( $arguments, 'pod' ) );
        $field   = Pods_Api::field( $pod, self::name_arg( $arguments, 'field' ) );
        $id      = (int) $field->get_arg( 'id' );
        $removed = self::removed( $pod, $field );
        $deleted = Pods_Api::run(
            static function () use ( $id, $field, $pod ) {
                return \pods_api()->delete_field( array( 'id' => $id, 'name' => (string) $field->get_arg( 'name' ), 'pod' => $pod ) );
            },
            'delete the field'
        );
        if ( true !== $deleted ) {
            throw new \RuntimeException( sprintf( 'Pods did not delete field "%s" and gave no reason.', $field->get_arg( 'name' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        Pods_Api::require_deleted( $id, sprintf( 'field "%s"', $field->get_arg( 'name' ) ), $removed );
        return array(
            'deleted' => true,
            'field'   => array(
                'id'   => $id,
                'name' => (string) $field->get_arg( 'name' ),
                'type' => (string) $field->get_arg( 'type' ),
            ),
            'removed' => $removed,
        );
    }

    private static function removed( $pod, $field ): string {
        if ( Pods_Api::is_layout( $field ) ) {
            return 'It was a layout field, which holds no value.';
        }
        return trim( self::own_values( $pod, $field ) . ' ' . self::paired( $field ) );
    }

    private static function paired( $field ): string {
        $paired = Pods_Api::paired_fields( array( (int) $field->get_arg( 'id' ) ), 0 );
        return array() === $paired ? '' : Pods_Api::paired_text( $paired, 'it', self::has_rows( $field ) );
    }

    private static function has_rows( $field ): bool {
        return ! function_exists( 'pods_podsrel_enabled' ) || (bool) Pods_Api::run(
            static function () use ( $field ) {
                return \pods_podsrel_enabled( $field, 'PodsAPI::delete_field' );
            },
            'read whether it had relationship rows'
        );
    }

    private static function own_values( $pod, $field ): string {
        $table = 'table' === (string) $pod->get_arg( 'storage' );
        if ( $table && self::has_column( $pod, $field ) ) {
            return 'Pods ran the drop of its column from the pod\'s table, with every value in it (it does not check the database\'s answer).';
        }
        if ( Pods_Api::takes_ids( $field ) ) {
            return self::has_rows( $field )
                ? 'Pods ran the delete of its relationship rows (it does not check the database\'s answer); any copy of the related ids kept elsewhere stays, no longer read by Pods.'
                : 'Pods keeps no relationship rows for it on this site, so the related ids stay where Pods stored them, no longer read by Pods.';
        }
        if ( $table ) {
            return 'Pods keeps no column for it in the pod\'s table.';
        }
        return 'settings' === (string) $pod->get_arg( 'type' )
            ? 'Its value stays in the site\'s options, no longer read by Pods.'
            : 'Its values stay in meta, no longer read by Pods.';
    }

    private static function has_column( $pod, $field ): bool {
        $type = (string) $field->get_arg( 'type' );
        $params = (object) array(
            'id'     => (int) $field->get_arg( 'id' ),
            'name'   => (string) $field->get_arg( 'name' ),
            'pod_id' => (int) $pod->get_arg( 'id' ),
            'pod'    => (string) $pod->get_arg( 'name' ),
        );
        return (bool) Pods_Api::run(
            static function () use ( $pod, $field, $type, $params ) {
                $simple = 'pick' === $type && in_array( $field->get_arg( 'pick_object' ), (array) \PodsForm::simple_tableless_objects(), true );
                $simple = (bool) apply_filters( 'pods_api_tableless_custom', $simple, $field, $pod, $params, \pods_api() );
                return $simple || ! in_array( $type, (array) \PodsForm::tableless_field_types(), true );
            },
            'read whether it had a column'
        );
    }
}
