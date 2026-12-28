<?php

namespace Easy_MCP_AI\Tools\ACF;

use Easy_MCP_AI\Nested_Secrets;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Field_Definition extends Base_Tool {

    use Acf_Definition_Tool;

    const COMMON_SETTINGS = array(
        'aria-label'        => '',
        'conditional_logic' => array(),
        'wrapper'           => array(),
        'allow_in_bindings' => 0,
    );

    const REFUSED_SETTINGS = array(
        'label'         => 'send it as `label`',
        'instructions'  => 'send it as `instructions`',
        'required'      => 'send it as `required`',
        'type'          => 'send it as `type`',
        'key'           => 'send it as `key`',
        'name'          => 'every stored value is under the field\'s name, so a field cannot be renamed here',
        'ID'            => 'the field is named by `field`',
        'parent'        => 'a field cannot be moved here',
        'menu_order'    => 'a field cannot be moved here',
        'parent_layout' => 'a field cannot be moved here',
        'sub_fields'    => 'change each sub field by its own key',
        'layouts'       => 'layouts can only be changed in ACF\'s editor',
        'clone'         => 'what a Clone field shows can only be changed in ACF\'s editor',
    );

    public function get_name() {
        return 'wp_acf_update_field_definition';
    }

    public function get_description() {
        return 'Changes how one ACF (or Secure Custom Fields) field is defined: its `label`, `instructions`, `required`, `type`, `key`, or `settings` by their ACF names (e.g. { "return_format": "id" }, { "choices": { "red": "Red" } }). Dry run by default: it returns `changes` with each setting\'s old and new value; send `dry_run` false to save. A new `key` must be unused; it is also written wherever another field\'s conditional logic, clone, collapsed or bidirectional setting names the old one, and beside every stored value that carries the old one (up to 500 a call, `values.more` says when there are more). Code that names the old key is not changed. A new `type` keeps the stored values and drops the old type\'s settings; the types that hold other fields, and password, cannot be changed from or to. The JSON file of the field group is updated as ACF does it. Refused for a field defined in PHP, one that exists only in a JSON file, and one whose JSON file differs from the database. A field cannot be renamed or moved here. To undo a change, send the `from` values back: the change history records it but cannot restore it. Returns { changed, dry_run, field: { key, id, name, label, type, group }, changes, values: { to_move or moved, left, more }, other_fields, stored_differently, warnings, notice }.';
    }

    public function redact_for_record( array $arguments ) {
        if ( ! isset( $arguments['settings'] ) ) {
            return $arguments;
        }
        if ( ! is_array( $arguments['settings'] ) ) {
            return array( 'settings' => Nested_Secrets::MASK ) + $arguments;
        }
        try {
            $type = Acf_Definitions::fields()[ Acf_Definitions::find_field( self::selector_arg( $arguments, 'field' ) ) ]['type'];
        } catch ( \Throwable $e ) {
            $type = 'password';
        }
        $arguments['settings'] = self::without_password( $arguments['settings'], $type );
        return $arguments;
    }

    public function describe( array $arguments ) {
        return self::generic_description( $this, $this->redact_for_record( $arguments ) );
    }

    public function approval_details( array $arguments ): ?array {
        return self::generic_details( $this, $this->redact_for_record( $arguments ) );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'field'        => array(
                    'type'        => 'string',
                    'description' => 'The field\'s key (field_…) or post ID. Send the ID when two fields have one key.',
                ),
                'label'        => array(
                    'type'        => 'string',
                    'description' => 'The new label.',
                ),
                'instructions' => array(
                    'type'        => 'string',
                    'description' => 'The new help text. An empty string removes it.',
                ),
                'required'     => array(
                    'type'        => 'boolean',
                    'description' => 'Whether the field must be filled in.',
                ),
                'type'         => array(
                    'type'        => 'string',
                    'description' => 'The new field type by its ACF name, e.g. text, textarea, image, select, true_false.',
                ),
                'key'          => array(
                    'type'        => 'string',
                    'description' => 'The new key: field_ followed by lowercase letters, digits or underscores.',
                ),
                'settings'     => array(
                    'type'        => 'object',
                    'description' => 'Settings of the field\'s type by their ACF names, and conditional_logic (a list of lists of { field, operator, value }, or false for none), wrapper ({ width, class, id }), aria-label.' . ( Post_Type_Tool_Hint::may_describe( 'wp_acf_get_field_definitions' ) ? ' wp_acf_get_field_definitions with `field` shows the current ones.' : '' ),
                ),
                'dry_run'      => self::dry_run_schema(),
            ),
            'required'   => array( 'field' ),
        );
    }

    public function execute( array $arguments ) {
        Acf_Definitions::require_access();
        $this->validate_required( $arguments, array( 'field' ) );
        $dry_run  = self::boolean_arg( $arguments, 'dry_run', true, 'Nothing was changed.' );
        $position = Acf_Definitions::find_field( self::selector_arg( $arguments, 'field' ) );
        $field    = Acf_Definitions::fields()[ $position ];
        $group    = Acf_Definitions::groups()[ $field['group'] ];
        Acf_Definitions::require_editable( $group );

        $after   = self::changed( $field, $arguments );
        $changes = self::differences( $field['settings'], $after );
        $reply   = array(
            'changed' => false,
            'dry_run' => $dry_run,
            'field'   => array( 'key' => $field['key'], 'id' => $field['id'], 'name' => $field['name'], 'label' => $field['label'], 'type' => $field['type'], 'group' => $group['key'] ),
        );
        if ( array() === $changes ) {
            return $reply + array( 'notice' => 'The field already has every value sent, so nothing was changed.' );
        }
        foreach ( $changes as $name => $change ) {
            foreach ( $change as $side => $value ) {
                $reply['changes'][ $name ][ $side ] = self::without_password( array( $name => $value ), $field['type'] )[ $name ];
            }
        }
        $others = isset( $changes['key'] ) ? self::fields_naming( $field, $after['key'] ) : array();
        if ( isset( $changes['key'] ) ) {
            $reply['other_fields'] = array_column( $others, 'key' );
        }
        if ( isset( $changes['type'] ) ) {
            $reply['values'] = array( 'read_as_new_type' => Acf_Field_References::count_of( $field['key'] ) );
        }
        if ( $dry_run ) {
            if ( isset( $changes['key'] ) ) {
                $outcome         = self::shown_outcome( ( new Acf_Field_References( false ) )->carry( $position, $field['key'], $after['key'] ) );
                $reply['values'] = ( $reply['values'] ?? array() ) + array( 'to_move' => $outcome['unknown_key'], 'left' => $outcome['left'], 'more' => $outcome['more'] );
            }
            return $reply;
        }

        $groups = array( $group['id'] => array() );
        foreach ( $others as $other ) {
            $groups[ Acf_Definitions::groups()[ $other['group'] ]['id'] ] = array();
        }
        $warnings         = Acf_Definitions::save( array_merge( array( $after ), array_column( $others, 'settings' ) ), $groups );
        $stored           = acf_get_raw_field( $field['id'] );
        $reply['field']   = array( 'key' => $stored['key'], 'id' => $field['id'], 'name' => $stored['name'], 'label' => $stored['label'], 'type' => $stored['type'], 'group' => $group['key'] );
        $reply['changed'] = array() !== self::differences( array_intersect_key( $field['settings'], $changes ), array_intersect_key( $stored, $changes ) );
        if ( isset( $changes['key'] ) ) {
            $saved = array();
            $left  = array();
            foreach ( $others as $other ) {
                if ( in_array( $field['key'], Acf_Definition_Problems::named_keys( acf_get_raw_field( $other['id'] ) ), true ) ) {
                    $left[] = $other['key'];
                } else {
                    $saved[] = $other['key'];
                }
            }
            $reply['other_fields'] = $saved;
            if ( array() !== $left && $stored['key'] === $after['key'] ) {
                $warnings[] = sprintf( 'WordPress did not save %1$s, so the settings there still name the key %2$s.', implode( ', ', $left ), $field['key'] );
            }
        }
        $different        = self::stored_differently( $changes, $stored );
        if ( array() !== $different ) {
            $reply['stored_differently'] = self::without_password( $different, $stored['type'] );
        }
        $position = array_search( $field['id'], array_column( Acf_Definitions::fields(), 'id' ), true );
        if ( isset( $changes['key'] ) && false !== $position && $stored['key'] === $after['key'] ) {
            $references = new Acf_Field_References( true );
            $unread     = false;
            try {
                $outcome = $references->carry( $position, $field['key'], $after['key'] );
            } catch ( \RuntimeException $e ) {
                $outcome = $references->outcome();
                $unread  = true;
            }
            $shown           = self::shown_outcome( $outcome );
            $reply['values'] = ( $reply['values'] ?? array() ) + array( 'moved' => $shown['unknown_key'], 'left' => $shown['left'], 'more' => $shown['more'] || $unread );
            if ( $reply['values']['more'] ) {
                $warnings[] = ( $unread ? 'The database did not answer while the stored values were read, so more may carry' : 'More stored values still carry' ) . sprintf( ' the key %s, and get_field() returns them unformatted until they are moved.', $field['key'] ) . ( Post_Type_Tool_Hint::may_reach( 'wp_acf_repair_field_keys' ) ? sprintf( ' Call wp_acf_repair_field_keys with field %1$s, old_key %2$s and dry_run false until its `more` is false.', $after['key'], $field['key'] ) : '' );
            }
        }
        if ( array() !== $warnings ) {
            $reply['warnings'] = $warnings;
        }
        return $reply;
    }

    private static function changed( array $field, array $arguments ): array {
        $after = $field['settings'];
        if ( isset( $arguments['type'] ) ) {
            $after = self::with_type( $after, self::text_arg( $arguments, 'type' ) );
        }
        foreach ( array( 'label', 'instructions' ) as $name ) {
            if ( isset( $arguments[ $name ] ) ) {
                $after[ $name ] = self::markup_arg( $arguments, $name );
            }
        }
        if ( isset( $arguments['required'] ) ) {
            $after['required'] = (int) self::boolean_arg( $arguments, 'required', false, 'Nothing was changed.' );
        }
        if ( isset( $arguments['key'] ) ) {
            $after['key'] = self::new_key( $field['key'], self::text_arg( $arguments, 'key' ) );
        }
        $settings = $arguments['settings'] ?? array();
        if ( ! is_array( $settings ) || ( array() !== $settings && wp_is_numeric_array( $settings ) ) ) {
            throw Acf_Definitions::refusal( 'settings must be an object of setting names and values.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        foreach ( $settings as $name => $value ) {
            $after[ $name ] = self::without_booleans( self::checked_setting( $after, (string) $name, $value ) );
        }
        return self::with_key_renamed( $after, $field['key'], $after['key'] );
    }

    private static function with_type( array $settings, string $type ): array {
        if ( $type === $settings['type'] ) {
            return $settings;
        }
        $defaults = array();
        foreach ( array( (string) $settings['type'], $type ) as $name ) {
            $object = acf_get_field_type( $name );
            if ( ! is_object( $object ) ) {
                throw Acf_Definitions::refusal( sprintf( 'There is no ACF field type "%s" on this site.', $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( 'layout' === $object->category || 'password' === $name ) {
                throw Acf_Definitions::refusal( sprintf( 'A field cannot change from or to the type "%1$s" here: %2$s.', $name, 'password' === $name ? 'its values would be shown, or hidden, where they were not' : 'its values are stored as other fields, or not at all' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $defaults[] = (array) $object->defaults;
        }
        foreach ( $defaults[0] as $name => $default ) {
            if ( ! array_key_exists( $name, $defaults[1] ) || $defaults[1][ $name ] !== $default ) {
                unset( $settings[ $name ] );
            }
        }
        return array_merge( $defaults[1], $settings, array( 'type' => $type ) );
    }

    private static function new_key( string $old, string $new ): string {
        if ( $new === $old ) {
            return $new;
        }
        if ( 1 !== preg_match( '/^field_[a-z0-9_]+\z/', $new ) || false !== strpos( $new, '_field_' ) || strlen( $new ) > 200 ) {
            throw Acf_Definitions::refusal( sprintf( '"%s" cannot be a field key: it must be field_ followed by lowercase letters, digits or underscores, and hold no second field_.', $new ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $taken = in_array( $new, array_column( Acf_Definitions::fields(), 'key' ), true ) || array() !== get_posts( array( 'post_type' => 'acf-field', 'name' => $new, 'post_status' => array( 'publish', 'acf-disabled', 'trash' ), 'posts_per_page' => 1, 'fields' => 'ids' ) );
        if ( $taken ) {
            throw Acf_Definitions::refusal( sprintf( 'Another field already has the key %s.', $new ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $new;
    }

    private static function checked_setting( array $settings, string $name, $value ) {
        $why = self::REFUSED_SETTINGS[ $name ] ?? '';
        if ( '' === $why ) {
            $type     = acf_get_field_type( (string) $settings['type'] );
            $defaults = ( is_object( $type ) ? (array) $type->defaults : array() ) + self::COMMON_SETTINGS;
            $known    = array_diff_key( $defaults + $settings, self::REFUSED_SETTINGS );
            if ( ! array_key_exists( $name, $known ) ) {
                $why = sprintf( 'the type "%1$s" has no such setting. It has: %2$s', $settings['type'], implode( ', ', array_keys( $known ) ) );
            } elseif ( 'conditional_logic' === $name ) {
                $why = self::bad_conditions( $value );
            } elseif ( ! self::is_same_kind( $name, $known[ $name ], $value ) ) {
                $why = is_array( $known[ $name ] ) ? 'it must be a list or an object' : 'it must be text, a number or true or false';
            } elseif ( is_string( $value ) && is_int( Acf_Definitions::as_stored( $defaults[ $name ] ?? '' ) ) ) {
                $value = trim( $value );
                $value = array( 'true' => 1, 'false' => 0 )[ strtolower( $value ) ] ?? $value;
                $why   = '' === $value || 1 === preg_match( '/^-?(\d+\.?\d*|\.\d+)\s*([kmgt]b)?\z/i', (string) $value ) ? '' : 'it must be a number or true or false';
            }
        }
        if ( '' !== $why ) {
            throw Acf_Definitions::refusal( sprintf( 'The setting "%1$s" was not taken: %2$s.', $name, $why ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $value;
    }

    private static function is_same_kind( string $name, $current, $value ): bool {
        if ( 'default_value' === $name || ( 'choices' === $name && is_string( $value ) ) ) {
            return true;
        }
        return is_array( $current ) ? is_array( $value ) || '' === $value : ! is_array( $value );
    }

    private static function bad_conditions( $value ): string {
        if ( empty( $value ) ) {
            return '';
        }
        $keys = array_column( Acf_Definitions::fields(), 'key' );
        foreach ( is_array( $value ) ? $value : array( null ) as $rules ) {
            foreach ( is_array( $rules ) && wp_is_numeric_array( $rules ) && array() !== $rules ? $rules : array( null ) as $rule ) {
                if ( ! is_array( $rule ) || ! is_string( $rule['field'] ?? null ) || ! is_string( $rule['operator'] ?? null ) ) {
                    return 'it must be a list of lists of { field, operator, value }, or false for none';
                }
                if ( ! in_array( $rule['field'], $keys, true ) ) {
                    return sprintf( 'it names the field %s, which does not exist', $rule['field'] );
                }
            }
        }
        return '';
    }

    private static function fields_naming( array $field, string $new_key ): array {
        $all    = Acf_Definitions::fields();
        $shared = count( array_keys( array_column( $all, 'key' ), $field['key'], true ) ) > 1;
        $posts  = $shared ? 0 : Acf_Field_References::posts_with_key( $field['key'] );
        if ( $posts > 0 ) {
            throw Acf_Definitions::refusal( sprintf( 'The content of %1$d posts names the key %2$s, as ACF blocks do, and those values would lose their field.', $posts, $field['key'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $found = array();
        foreach ( $all as $other ) {
            if ( $other['id'] === $field['id'] || ( $shared && $other['group'] !== $field['group'] ) ) {
                continue;
            }
            if ( ! in_array( $field['key'], Acf_Definition_Problems::named_keys( $other['settings'] ), true ) ) {
                continue;
            }
            Acf_Definitions::require_editable( Acf_Definitions::groups()[ $other['group'] ] );
            $other['settings'] = self::with_key_renamed( $other['settings'], $field['key'], $new_key );
            $found[]           = $other;
        }
        return $found;
    }

    private static function with_key_renamed( array $settings, string $old, string $new ): array {
        foreach ( is_array( $settings['conditional_logic'] ?? null ) ? $settings['conditional_logic'] : array() as $group => $rules ) {
            foreach ( is_array( $rules ) ? $rules : array() as $rule => $condition ) {
                if ( ( $condition['field'] ?? null ) === $old ) {
                    $settings['conditional_logic'][ $group ][ $rule ]['field'] = $new;
                }
            }
        }
        foreach ( array( 'clone', 'collapsed', 'bidirectional_target' ) as $name ) {
            if ( is_array( $settings[ $name ] ?? null ) ) {
                $settings[ $name ] = array_replace( $settings[ $name ], array_fill_keys( array_keys( $settings[ $name ], $old, true ), $new ) );
            } elseif ( ( $settings[ $name ] ?? null ) === $old ) {
                $settings[ $name ] = $new;
            }
        }
        return $settings;
    }

    private static function without_booleans( $value ) {
        if ( is_array( $value ) ) {
            return array_map( array( self::class, 'without_booleans' ), $value );
        }
        return is_bool( $value ) ? (int) $value : $value;
    }
}
