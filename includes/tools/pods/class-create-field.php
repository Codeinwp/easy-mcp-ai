<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Field extends Base_Tool {

    use Pods_Tool;

    const REFUSED_FIELD_OPTIONS = array(
        'id'           => 'the field is named by `field`',
        'name'         => 'a field cannot be renamed here',
        'old_name'     => 'a field cannot be renamed here',
        'new_name'     => 'a field cannot be renamed here',
        'type'         => 'a field\'s type is set when it is created',
        'pod'          => 'the pod is named by `pod`',
        'pod_id'       => 'the pod is named by `pod`',
        'group'        => 'use the `group` argument',
        'group_id'     => 'use the `group` argument',
        'new_group'    => 'use the `group` argument',
        'new_group_id' => 'use the `group` argument',
        'field'        => 'the field is named by `field`',
        'overwrite'    => 'it would reset every option the call does not send',
        'method'       => 'Pods discards it, so it would not be saved',
    );

    public function get_name() {
        return 'wp_pods_create_field';
    }

    public function get_description() {
        return 'Adds a field to a group of a pod of the Pods plugin. Required: `pod`, `group` (a group of the pod), `name` (lowercase letters, digits and underscores), `type`: a Pods field type such as text, paragraph, wysiwyg, code, number, currency, email, phone, website, date, datetime, time, boolean, color, file, oembed, pick (relationship) or heading. Optional: `label`, `description`, `options` by their Pods names, e.g. { "required": 1 }, a relationship\'s { "pick_object": "post_type", "pick_val": "page", "pick_format_type": "multi" }, a file\'s { "file_format_type": "single", "file_type": "images" }. Returns { created: true, field: { id, name, label, type, group, …options } }. Requires Pods 3.1+ and a Pods administrator.';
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
                    'description' => 'The name of the group the field goes in.',
                ),
                'name'        => array(
                    'type'        => 'string',
                    'description' => 'The field\'s name, unique in the pod.',
                ),
                'type'        => array(
                    'type'        => 'string',
                    'description' => 'A Pods field type (text, paragraph, wysiwyg, number, date, boolean, file, pick, …).',
                ),
                'label'       => array(
                    'type'        => 'string',
                    'description' => 'The field\'s label; defaults to the name.',
                ),
                'description' => array(
                    'type'        => 'string',
                    'description' => 'The field\'s help text.',
                ),
                'options'     => array(
                    'type'        => 'object',
                    'description' => 'Further Pods options of the field by their Pods names (required, default_value, pick_object, pick_val, pick_format_type, file_type, …).',
                ),
            ),
            'required'   => array( 'pod', 'group', 'name', 'type' ),
        );
    }

    public function execute( array $arguments ) {
        Pods_Api::require_admin();
        $pod     = Pods_Api::pod( self::name_arg( $arguments, 'pod' ) );
        $group   = Pods_Api::group( $pod, self::name_arg( $arguments, 'group' ) );
        $name    = self::name_arg( $arguments, 'name' );
        $type    = self::name_arg( $arguments, 'type' );
        $options = Pods_Api::options( $arguments, self::REFUSED_FIELD_OPTIONS );
        self::refuse_non_text_target( $options );
        self::refuse_unknown_type( $type );
        self::refuse_bad_sister( $options, $pod, null, $type );
        if ( isset( Pods_Api::fields( $pod )[ $name ] ) ) {
            throw new \InvalidArgumentException( Refusal_Text::fit( 'The pod already has a field named "%1$s"%2$s. Nothing was changed.', array( $name, Post_Type_Tool_Hint::may_reach( 'wp_pods_update_field' ) ? '; change it with wp_pods_update_field' : '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $params = array_merge(
            $options,
            array(
                'pod'      => $pod,
                'group_id' => (int) $group->get_arg( 'id' ),
                'name'     => $name,
                'type'     => $type,
                'label'    => '' !== self::text_arg( $arguments, 'label' ) ? self::text_arg( $arguments, 'label' ) : $name,
            )
        );
        if ( isset( $arguments['description'] ) ) {
            $params['description'] = self::markup_arg( $arguments, 'description' );
        }
        $id = (int) Pods_Api::run(
            static function () use ( $params ) {
                return \pods_api()->add_field( $params );
            },
            'create the field'
        );
        if ( $id < 1 ) {
            throw new \RuntimeException( 'Pods did not create the field and gave no reason. Nothing was changed.' );
        }
        return array(
            'created' => true,
            'field'   => self::field_of( $id ),
        );
    }

    const SISTER_OBJECTS = array( 'pod', 'post_type', 'taxonomy', 'user', 'media', 'comment' );

    public static function refuse_bad_sister( array $options, $pod, $field, string $type ): void {
        if ( ! self::sends_pairing( $options ) ) {
            return;
        }
        $current = null === $field ? 0 : max( self::saved_sister( $field ), (int) $field->get_arg( 'sister_id' ) );
        $new     = array_key_exists( 'sister_id', $options ) ? self::sister_of( $options['sister_id'] ) : $current;
        if ( null === $new ) {
            throw new \InvalidArgumentException( 'options.sister_id must be the id of a field, or 0 for none. Nothing was changed.' );
        }
        if ( $current > 0 && $new > 0 && $new !== $current ) {
            throw new \InvalidArgumentException( Refusal_Text::fit( 'Field "%1$s" is paired with field %2$d: send options.sister_id 0 to unpair it first, since Pods would leave that field pointing at it. Nothing was changed.', array( (string) $field->get_arg( 'name' ), (string) $current ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( 0 === $new ) {
            self::refuse_pairing_rewrite( $field, true );
            self::refuse_one_sided_unpair( $field, $pod, $type );
            return;
        }
        $related = self::pairs( $options, $pod, $field, $type, $new );
        if ( null !== $related ) {
            $details = sprintf( 'Pods pairs two relationship fields that point at each other: the sister must be a relationship field of the pod this field relates to (%1$s), relating back to pod "%2$s", and not paired with another field.%3$s', '' === $related ? 'none set' : '"' . $related . '"', (string) $pod->get_arg( 'name' ), Post_Type_Tool_Hint::may_reach( 'wp_pods_get_pod' ) ? ' wp_pods_get_pod lists field ids.' : '' );
            throw new \Easy_MCP_AI\MCP\Detailed_Tool_Error( 'options.sister_id must name a field Pods would pair with this one. Nothing was changed.', $details ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function pairs( array $options, $pod, $field, string $type, int $new ): ?string {
        list( $object, $related ) = self::target( $options, $field );
        if ( '__current__' === $related ) {
            $related = (string) $pod->get_arg( 'name' );
        }
        $related     = in_array( $object, array( 'pod', 'post_type', 'taxonomy' ), true ) ? $related : $object;
        $related_pod = in_array( $object, self::SISTER_OBJECTS, true ) && '' !== $related ? Pods_Api::run(
            static function () use ( $related ) {
                return \pods_api()->load_pod( array( 'name' => $related ), false );
            },
            'read the related pod'
        ) : false;
        $sister   = self::load( $new );
        $pod_name = (string) $pod->get_arg( 'name' );
        $pairs    = 'pick' === $type
            && is_object( $related_pod )
            && ( ! in_array( $object, array( 'post_type', 'taxonomy', 'comment' ), true ) || $object === (string) $related_pod->get_arg( 'type' ) )
            && is_object( $sister )
            && ( null === $field || $new !== (int) $field->get_arg( 'id' ) )
            && 'pick' === (string) $sister->get_arg( 'type' )
            && (string) $sister->get_arg( 'pod' ) === (string) $related_pod->get_arg( 'name' )
            && in_array( (string) $sister->get_arg( 'pick_object' ), array( (string) $pod->get_arg( 'type' ), 'pod' ), true )
            && in_array( $pod_name, array( (string) $sister->get_arg( 'pick_object' ), (string) $sister->get_arg( 'pick_val' ) ), true )
            && self::paired_only_with( $sister, null === $field ? 0 : (int) $field->get_arg( 'id' ) );
        return $pairs ? null : $related;
    }

    public static function refuse_non_text_target( array $options ): void {
        foreach ( array( 'pick_object', 'pick_val' ) as $key ) {
            if ( array_key_exists( $key, $options ) && ! is_string( $options[ $key ] ) ) {
                throw new \InvalidArgumentException( sprintf( 'options.%s must be text. Nothing was changed.', $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
    }

    public static function sends_pairing( array $options ): bool {
        return array() !== array_intersect_key( $options, array_flip( array( 'sister_id', 'pick_object', 'pick_val' ) ) );
    }

    public static function refuse_pairing_rewrite( $field, bool $clearing ): void {
        $old = null === $field ? 0 : self::saved_sister( $field );
        if ( 0 === $old ) {
            return;
        }
        $id     = (int) $field->get_arg( 'id' );
        $name   = (string) $field->get_arg( 'name' );
        $sister = self::load( $old );
        if ( is_object( $sister ) ? self::paired_only_with( $sister, $id ) : $clearing ) {
            return;
        }
        if ( ! is_object( $sister ) ) {
            throw new \Easy_MCP_AI\MCP\Detailed_Tool_Error( Refusal_Text::fit( 'Field "%1$s" points at %2$d as its sister, which is no field: send options.sister_id 0 with the edit to unpair it. Nothing was changed.', array( $name, (string) $old ) ), sprintf( 'Pods writes a field\'s id into its sister on every save, so it would write a sister_id on post %d.', $old ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        throw new \Easy_MCP_AI\MCP\Detailed_Tool_Error( Refusal_Text::fit( 'Unpair field %2$d first: it is paired with another field, and Pods would rewrite or clear that pairing on any save of field "%1$s", which points at it. Nothing was changed.', array( $name, (string) $old ) ), 'Pods writes a field\'s id into its sister on every save, and clears the sister\'s own pairing when the field is unpaired, whoever the sister points at.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function refuse_one_sided_unpair( $field, $pod, string $type ): void {
        $read = null === $field ? 0 : (int) $field->get_arg( 'sister_id' );
        $id   = null === $field ? 0 : (int) $field->get_arg( 'id' );
        if ( 0 >= $read || $id === $read || self::saved_sister( $field ) === $read ) {
            return;
        }
        $sister = self::load( $read );
        if ( ! is_object( $sister ) || self::paired_only_with( $sister, 0 ) || ! self::paired_only_with( $sister, $id ) ) {
            return;
        }
        if ( self::saved_sister( $sister ) === $id ) {
            $message = 'Unpair field %2$d first: Pods\' save cannot read the sister_id of field "%1$s", so it would leave that field pointing at it. Nothing was changed.';
        } elseif ( null === self::pairs( array( 'sister_id' => $read ), $pod, $field, $type, $read ) ) {
            $message = 'Fields "%1$s" and %2$d point at each other with sister ids Pods\' save cannot read: send options.sister_id %2$d to repair the pairing, then unpair. Nothing was changed.';
        } else {
            $message = 'Fields "%1$s" and %2$d point at each other with sister ids Pods\' save cannot read, and Pods would not pair them again: clear both in Pods\' field editor. Nothing was changed.';
        }
        throw new \InvalidArgumentException( Refusal_Text::fit( $message, array( (string) $field->get_arg( 'name' ), (string) $read ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    public static function sister_of( $value ): ?int {
        return in_array( $value, array( null, '' ), true ) ? 0 : Pods_Api::whole_number( $value );
    }

    private static function paired_only_with( $field, int $id ): bool {
        $allowed = array( 0, $id );
        return in_array( self::saved_sister( $field ), $allowed, true ) && in_array( (int) $field->get_arg( 'sister_id' ), $allowed, true );
    }

    private static function saved_sister( $field ): int {
        $raw = $field->get_args()['sister_id'] ?? 0;
        return is_numeric( $raw ) ? max( 0, (int) $raw ) : 0;
    }

    public static function target( array $options, $field ): array {
        $object = self::option_text( $options, $field, 'pick_object' );
        foreach ( array( 'pod', 'post_type', 'taxonomy' ) as $kind ) {
            if ( 0 === strpos( $object, $kind . '-' ) ) {
                return array( $kind, substr( $object, strlen( $kind ) + 1 ) );
            }
        }
        return array( $object, self::option_text( $options, $field, 'pick_val' ) );
    }

    private static function option_text( array $options, $field, string $key ): string {
        if ( array_key_exists( $key, $options ) ) {
            return is_scalar( $options[ $key ] ) ? trim( (string) $options[ $key ] ) : '';
        }
        $value = null === $field ? '' : ( $field->get_args()[ $key ] ?? '' );
        return is_scalar( $value ) ? (string) $value : '';
    }

    private static function refuse_unknown_type( string $type ): void {
        if ( ! class_exists( 'PodsForm' ) || ! method_exists( 'PodsForm', 'field_types_list' ) ) {
            return;
        }
        $types = array_map( 'strval', (array) \PodsForm::field_types_list() );
        if ( array() !== $types && ! in_array( $type, $types, true ) ) {
            throw new \Easy_MCP_AI\MCP\Detailed_Tool_Error( Refusal_Text::fit( 'Pods has no field type "%s". Nothing was changed.', array( $type ) ), 'Its field types: ' . implode( ', ', $types ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function field_of( int $id, $field = null ): array {
        $field = null === $field ? self::load( $id ) : $field;
        if ( ! is_object( $field ) ) {
            return array( 'id' => $id );
        }
        $out = (array) Pods_Api::run(
            static function () use ( $field ) {
                return $field->export();
            },
            'read the field'
        );
        unset( $out['groups'], $out['fields'], $out['object_type'], $out['object_storage_type'] );
        $group = Pods_Api::run(
            static function () use ( $field ) {
                return $field->get_group_object();
            },
            'read the field\'s group'
        );
        if ( is_object( $group ) ) {
            $out['group'] = $group->get_arg( 'name' );
        }
        return $out;
    }

    public static function load( int $id ) {
        return Pods_Api::run(
            static function () use ( $id ) {
                return \pods_api()->load_field( array( 'id' => $id, 'bypass_cache' => true ), false );
            },
            'read the field'
        );
    }
}
