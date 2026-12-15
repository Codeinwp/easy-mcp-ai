<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Field extends Base_Tool {

    use Pods_Tool;

    public function get_name() {
        return 'wp_pods_update_field';
    }

    public function get_description() {
        return 'Changes a field of a pod of the Pods plugin: its `label`, `description`, the `group` it is in, or `options` by their Pods names (e.g. { "required": 1 }, { "pick_format_type": "multi" }' . ( Post_Type_Tool_Hint::may_describe( 'wp_pods_get_pod' ) ? '; wp_pods_get_pod shows the current ones' : '' ) . '). A field cannot be renamed or change type here: create a new field instead. Required: `pod`, `field` (its name). Returns { updated: true, field: { id, name, label, type, group, …options }, stored_differently? } where stored_differently lists any option Pods saved as another value. Requires Pods 3.1+ and a Pods administrator.';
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
                'field'       => array(
                    'type'        => 'string',
                    'description' => 'The field\'s name.',
                ),
                'label'       => array(
                    'type'        => 'string',
                    'description' => 'The new label.',
                ),
                'description' => array(
                    'type'        => 'string',
                    'description' => 'The new help text.',
                ),
                'group'       => array(
                    'type'        => 'string',
                    'description' => 'The name of the group to move the field to.',
                ),
                'options'     => array(
                    'type'        => 'object',
                    'description' => 'Pods options of the field by their Pods names. id, name, type, pod and group are refused.',
                ),
            ),
            'required'   => array( 'pod', 'field' ),
        );
    }

    public function execute( array $arguments ) {
        Pods_Api::require_admin();
        $pod     = Pods_Api::pod( self::name_arg( $arguments, 'pod' ) );
        $field   = Pods_Api::field( $pod, self::name_arg( $arguments, 'field' ) );
        $changes = Pods_Api::options( $arguments, Create_Field::REFUSED_FIELD_OPTIONS );
        Create_Field::refuse_non_text_target( $changes );
        if ( isset( $arguments['label'] ) ) {
            $changes['label'] = self::name_arg( $arguments, 'label' );
        }
        if ( isset( $arguments['description'] ) ) {
            $changes['description'] = self::markup_arg( $arguments, 'description' );
        }
        $move = array();
        if ( isset( $arguments['group'] ) ) {
            $move['new_group_id'] = (int) Pods_Api::group( $pod, self::name_arg( $arguments, 'group' ) )->get_arg( 'id' );
        }
        if ( array() === $changes && array() === $move ) {
            throw new \InvalidArgumentException( 'Send `label`, `description`, `group` or `options` with at least one option. Nothing was changed.' );
        }
        $id = (int) $field->get_arg( 'id' );
        Create_Field::refuse_bad_sister( $changes, $pod, $field, (string) $field->get_arg( 'type' ) );
        self::refuse_storage_change( $field, $changes );
        $compare = self::comparable( $field, $changes );
        if ( array() !== $move && (int) $field->get_arg( 'group_id' ) === $move['new_group_id'] ) {
            $move = array();
        }
        $before = self::stored( $field, array_keys( $compare ) );
        if ( array() === $move && array() === Pods_Api::stored_differently( $compare, $before ) ) {
            return array(
                'updated' => false,
                'field'   => Create_Field::field_of( $id ),
                'notice'  => 'The field already has every value sent and is in that group, so nothing was saved.',
            );
        }
        if ( ! Create_Field::sends_pairing( $changes ) ) {
            Create_Field::refuse_pairing_rewrite( $field, false );
        }
        Pods_Api::run(
            static function () use ( $id, $field, $pod, $changes, $move ) {
                return \pods_api()->save_field( array_merge( $changes, $move, array( 'id' => $id, 'field' => $field, 'pod' => $pod ) ) );
            },
            'save the field'
        );
        $saved   = Create_Field::load( $id );
        if ( ! is_object( $saved ) ) {
            throw new \RuntimeException( sprintf( 'Pods saved field %d but could not read it back, so what it stored is not known.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $stored  = self::stored( $saved, array_keys( $compare ) );
        $moved   = array() !== $move && (int) $saved->get_arg( 'group_id' ) === $move['new_group_id'];
        $changed = $moved || array() !== Pods_Api::stored_differently( $before, $stored );
        $result  = array(
            'updated' => $changed,
            'field'   => Create_Field::field_of( $id, $saved ),
        );
        if ( ! $changed ) {
            $result['notice'] = Pods_Api::UNCHANGED_AFTER_SAVE;
        }
        $differ = Pods_Api::stored_differently( $compare, $stored );
        if ( array() !== $move && ! $moved ) {
            $differ['group'] = (string) $saved->get_arg( 'group' );
        }
        if ( array() !== $differ ) {
            $result['stored_differently'] = $differ;
        }
        return $result;
    }

    private static function comparable( $field, array $changes ): array {
        if ( array_key_exists( 'sister_id', $changes ) ) {
            $changes['sister_id'] = Create_Field::sister_of( $changes['sister_id'] );
        }
        foreach ( array( 'pick_object', 'pick_val' ) as $key ) {
            if ( isset( $changes[ $key ] ) ) {
                $changes[ $key ] = trim( $changes[ $key ] );
            }
        }
        if ( 'pick' !== (string) $field->get_arg( 'type' ) || ! isset( $changes['pick_object'] ) ) {
            return $changes;
        }
        list( $object, $related ) = Create_Field::target( $changes, $field );
        if ( $changes['pick_object'] !== $object ) {
            $changes['pick_val'] = $related;
        }
        $changes['pick_object'] = $object;
        return $changes;
    }

    private static function stored( $field, array $keys ): array {
        $raw  = $field->get_args();
        $args = Pods_Api::args( $field, array_diff( $keys, array( 'sister_id', 'pick_object', 'pick_val' ) ) );
        if ( in_array( 'sister_id', $keys, true ) ) {
            $args['sister_id'] = Create_Field::sister_of( $raw['sister_id'] ?? null );
        }
        foreach ( array_intersect( array( 'pick_object', 'pick_val' ), $keys ) as $key ) {
            $args[ $key ] = $raw[ $key ] ?? null;
        }
        return $args;
    }

    private static function refuse_storage_change( $field, array $changes ): void {
        if ( 'pick' !== (string) $field->get_arg( 'type' ) || ! array_key_exists( 'pick_object', $changes ) || ! class_exists( 'PodsForm' ) ) {
            return;
        }
        $simple = array_map( 'strval', (array) \PodsForm::simple_tableless_objects() );
        $was    = in_array( trim( (string) $field->get_arg( 'pick_object' ) ), $simple, true );
        $would  = in_array( Create_Field::target( $changes, $field )[0], $simple, true );
        if ( $was !== $would ) {
            throw new \InvalidArgumentException( Refusal_Text::fit( 'Field "%1$s" cannot change between a simple list of choices and related objects: Pods stores the two differently and would discard its values. Create a new field instead. Nothing was changed.', array( (string) $field->get_arg( 'name' ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }
}
