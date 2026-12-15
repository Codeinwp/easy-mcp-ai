<?php

namespace Easy_MCP_AI\Tools\Fluentform;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Fluentform_Store {

    const NOTHING_CHANGED = 'Nothing was changed.';

    const MAX_CHANGED_PATHS = 20;

    const PERMISSION = 'fluentform_forms_manager';

    const FORM_CLASS       = 'FluentForm\\App\\Models\\Form';
    const META_CLASS       = 'FluentForm\\App\\Models\\FormMeta';
    const ACL_CLASS        = 'FluentForm\\App\\Modules\\Acl\\Acl';
    const FORM_SERVICE     = 'FluentForm\\App\\Services\\Form\\FormService';
    const SETTINGS_SERVICE = 'FluentForm\\App\\Services\\Settings\\SettingsService';
    const CREATOR_CLASS    = 'FluentForm\\App\\Modules\\MCP\\Support\\FormCreator';
    const HELPER_CLASS     = 'FluentForm\\App\\Helpers\\Helper';

    const SETTINGS_KEY = 'formSettings';

    const STATUSES = array( 'published', 'unpublished' );

    public static function unavailable(): ?string {
        foreach ( array( self::FORM_CLASS, self::META_CLASS, self::ACL_CLASS, self::FORM_SERVICE, self::SETTINGS_SERVICE, self::HELPER_CLASS ) as $class ) {
            if ( ! class_exists( $class ) ) {
                return 'Fluent Forms is not active on this site, or is older than 6.2.5. Install and activate Fluent Forms.';
            }
        }
        return null;
    }

    public static function capability(): string {
        if ( null !== self::unavailable() ) {
            return 'manage_options';
        }
        try {
            return true === (bool) call_user_func( array( self::ACL_CLASS, 'hasPermission' ), self::PERMISSION ) ? 'read' : 'manage_options';
        } catch ( \Throwable $e ) {
            return 'manage_options';
        }
    }

    public static function require_available(): void {
        $refusal = self::unavailable();
        if ( null !== $refusal ) {
            throw new \RuntimeException( $refusal ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function require_form( int $form_id ): array {
        self::require_available();
        if ( true !== (bool) call_user_func( array( self::ACL_CLASS, 'hasPermission' ), self::PERMISSION, $form_id ) ) {
            throw new \RuntimeException( sprintf( 'Fluent Forms does not let this account manage form %d (it checks %s and the account\'s form access). %s', $form_id, self::PERMISSION, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $form = call_user_func( array( self::FORM_CLASS, 'query' ) )->find( $form_id );
        if ( ! is_object( $form ) ) {
            throw new \InvalidArgumentException( sprintf( 'Fluent Forms has no form %d. %s %s', $form_id, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_ability_fluentform_list_forms' ) ? 'Fluent Forms\' fluentform/list-forms ability lists the forms.' : 'Fluent Forms › All Forms lists the forms.', self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $decoded = json_decode( (string) $form->form_fields, true );
        if ( ! is_array( $decoded ) ) {
            $decoded = array();
        }
        if ( ! isset( $decoded['fields'] ) || ! is_array( $decoded['fields'] ) ) {
            $decoded['fields'] = array();
        }
        $decoded['fields'] = array_values( $decoded['fields'] );
        return array(
            'id'             => $form_id,
            'title'          => (string) $form->title,
            'status'         => (string) $form->status,
            'form_fields'    => $decoded,
            'form_fields_json' => (string) $form->form_fields,
            'conversational' => true === (bool) call_user_func( array( self::HELPER_CLASS, 'isConversionForm' ), $form_id ),
        );
    }

    public static function locked( int $form_id, callable $call ) {
        global $wpdb;
        $wpdb->query( 'START TRANSACTION' );
        try {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- table name from $wpdb->prefix; the row lock Fluent Forms' own ability takes.
            $wpdb->query( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}fluentform_forms WHERE id = %d FOR UPDATE", $form_id ) );
            $result = $call();
        } catch ( \Throwable $e ) {
            $wpdb->query( 'ROLLBACK' );
            throw $e;
        }
        $wpdb->query( 'COMMIT' );
        return $result;
    }

    public static function require_single_step( array $form ): void {
        if ( ! empty( $form['form_fields']['stepsWrapper'] ) ) {
            throw new \InvalidArgumentException( sprintf( 'Form %d is a multi-step form. Change its fields in the Fluent Forms editor. %s', $form['id'], self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function key_of( array $field ): string {
        $name = $field['attributes']['name'] ?? null;
        if ( is_string( $name ) && '' !== $name ) {
            return $name;
        }
        return isset( $field['uniqElKey'] ) && is_string( $field['uniqElKey'] ) ? $field['uniqElKey'] : '';
    }

    public static function summary( array $field ): array {
        $label = $field['settings']['label'] ?? ( $field['settings']['admin_field_label'] ?? '' );
        return array(
            'key'     => self::key_of( $field ),
            'element' => isset( $field['element'] ) && is_scalar( $field['element'] ) ? (string) $field['element'] : '',
            'label'   => is_scalar( $label ) ? (string) $label : '',
        );
    }

    public static function summaries( array $fields ): array {
        $list = array();
        foreach ( $fields as $field ) {
            if ( is_array( $field ) ) {
                $list[] = self::summary( $field );
            }
        }
        return $list;
    }

    public static function require_field( array $form, string $key ): int {
        $fields = $form['form_fields']['fields'];
        foreach ( array( 'name', 'uniqElKey' ) as $by ) {
            foreach ( $fields as $index => $field ) {
                if ( ! is_array( $field ) ) {
                    continue;
                }
                $value = 'name' === $by ? ( $field['attributes']['name'] ?? null ) : ( $field['uniqElKey'] ?? null );
                if ( $value !== $key ) {
                    continue;
                }
                if ( 'container' === ( $field['element'] ?? '' ) ) {
                    throw new \InvalidArgumentException( sprintf( 'Field "%s" of form %d is a container, which holds other fields in its columns. Change it in the Fluent Forms editor. %s', $key, $form['id'], self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                return (int) $index;
            }
        }
        if ( self::in_container( $fields, $key ) ) {
            throw new \InvalidArgumentException( sprintf( 'Field "%s" of form %d is inside a container. Change it in the Fluent Forms editor. %s', $key, $form['id'], self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $keys   = array_values( array_filter( array_map( array( self::class, 'key_of' ), array_filter( $fields, 'is_array' ) ) ) );
        $listed = implode( ', ', $keys );
        if ( array() === $keys ) {
            $have = 'it has none';
        } elseif ( strlen( $listed ) > 80 ) {
            $have = \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_fluentform_get_form_fields' ) ? sprintf( 'it has %d; wp_fluentform_get_form_fields lists them', count( $keys ) ) : sprintf( 'it has %d', count( $keys ) );
        } else {
            $have = 'its fields are ' . $listed;
        }
        throw new \InvalidArgumentException( sprintf( 'Form %d has no field "%s"; %s. %s', $form['id'], $key, $have, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function in_container( array $fields, string $key ): bool {
        foreach ( $fields as $field ) {
            if ( ! is_array( $field ) || 'container' !== ( $field['element'] ?? '' ) || ! isset( $field['columns'] ) || ! is_array( $field['columns'] ) ) {
                continue;
            }
            foreach ( $field['columns'] as $column ) {
                $held = is_array( $column ) && isset( $column['fields'] ) && is_array( $column['fields'] ) ? $column['fields'] : array();
                foreach ( $held as $inner ) {
                    if ( is_array( $inner ) && ( ( $inner['attributes']['name'] ?? null ) === $key || ( $inner['uniqElKey'] ?? null ) === $key ) ) {
                        return true;
                    }
                }
                if ( self::in_container( $held, $key ) ) {
                    return true;
                }
            }
        }
        return false;
    }

    public static function names( array $fields ): array {
        $names = array();
        foreach ( $fields as $field ) {
            if ( ! is_array( $field ) ) {
                continue;
            }
            if ( 'container' === ( $field['element'] ?? '' ) ) {
                foreach ( is_array( $field['columns'] ?? null ) ? $field['columns'] : array() as $column ) {
                    if ( is_array( $column ) && isset( $column['fields'] ) && is_array( $column['fields'] ) ) {
                        $names = array_merge( $names, self::names( $column['fields'] ) );
                    }
                }
                continue;
            }
            $name = $field['attributes']['name'] ?? null;
            if ( is_string( $name ) && '' !== $name ) {
                $names[] = $name;
            }
        }
        return $names;
    }

    public static function save_fields( array $form, array $fields ): array {
        $service = self::FORM_SERVICE;
        try {
            ( new $service() )->update(
                array(
                    'form_id'    => $form['id'],
                    'formFields' => wp_json_encode( self::keep_objects_of( $fields, $form['form_fields_json'] ?? '' ) ),
                    'title'      => $form['title'],
                    'status'     => $form['status'],
                )
            );
        } catch ( \Throwable $e ) {
            throw new \RuntimeException( sprintf( 'Fluent Forms refused to save form %d: %s %s', $form['id'], self::message_of( $e ), self::NOTHING_CHANGED ), 0, $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $stored = self::require_form( $form['id'] );
        $paths  = self::changed_paths( $fields, $stored['form_fields'], 'form_fields' );
        foreach ( array( 'title', 'status' ) as $column ) {
            if ( $stored[ $column ] !== $form[ $column ] ) {
                array_unshift( $paths, $column );
            }
        }
        return array(
            'form_fields'  => $stored['form_fields'],
            'also_changed' => array_slice( $paths, 0, self::MAX_CHANGED_PATHS ),
        );
    }

    public static function keep_objects_of( array $fields, string $json ) {
        $old = json_decode( $json, false );
        if ( ! $old instanceof \stdClass ) {
            return $fields;
        }
        $by_key = array();
        foreach ( isset( $old->fields ) && is_array( $old->fields ) ? $old->fields : array() as $field ) {
            if ( $field instanceof \stdClass && isset( $field->uniqElKey ) && is_string( $field->uniqElKey ) ) {
                $by_key[ $field->uniqElKey ] = $field;
            }
        }
        $out = array();
        foreach ( $fields as $key => $value ) {
            if ( 'fields' === $key && is_array( $value ) ) {
                $out['fields'] = array();
                foreach ( $value as $index => $field ) {
                    $uniq                      = is_array( $field ) && isset( $field['uniqElKey'] ) && is_string( $field['uniqElKey'] ) ? $field['uniqElKey'] : null;
                    $out['fields'][ $index ] = self::keep_objects( $field, null !== $uniq && isset( $by_key[ $uniq ] ) ? $by_key[ $uniq ] : null );
                }
                continue;
            }
            $out[ $key ] = self::keep_objects( $value, property_exists( $old, (string) $key ) ? $old->{$key} : null );
        }
        return $out;
    }

    private static function keep_objects( $new, $old ) {
        if ( ! is_array( $new ) ) {
            return $new;
        }
        if ( array() === $new ) {
            return $old instanceof \stdClass ? new \stdClass() : $new;
        }
        if ( self::is_list( $new ) && ! $old instanceof \stdClass ) {
            $old = is_array( $old ) ? $old : array();
            $out = array();
            foreach ( $new as $index => $item ) {
                $out[ $index ] = self::keep_objects( $item, $old[ $index ] ?? null );
            }
            return $out;
        }
        $vars = $old instanceof \stdClass ? get_object_vars( $old ) : array();
        $out  = array();
        foreach ( $new as $key => $value ) {
            $out[ $key ] = self::keep_objects( $value, $vars[ $key ] ?? null );
        }
        return $old instanceof \stdClass && self::is_list( $new ) ? (object) $out : $out;
    }

    public static function settings_row( int $form_id ): array {
        $row = call_user_func( array( self::META_CLASS, 'where' ), 'form_id', $form_id )->where( 'meta_key', self::SETTINGS_KEY )->first();
        $value = is_object( $row ) && isset( $row->value ) ? json_decode( (string) $row->value, true ) : null;
        if ( ! is_object( $row ) || ! is_array( $value ) ) {
            throw new \RuntimeException( sprintf( 'Form %d has no settings Fluent Forms can read. Open the form\'s Settings in Fluent Forms and save them once. %s', $form_id, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'id'    => (int) $row->id,
            'value' => $value,
        );
    }

    public static function save_settings( int $form_id, int $row_id, array $value ): array {
        $service = self::SETTINGS_SERVICE;
        try {
            ( new $service() )->store(
                array(
                    'form_id'  => $form_id,
                    'meta_key' => self::SETTINGS_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Fluent Forms' own argument name.
                    'value'    => wp_json_encode( $value ),
                    'meta_id'  => $row_id,
                )
            );
        } catch ( \Throwable $e ) {
            throw new \RuntimeException( sprintf( 'Fluent Forms refused the settings of form %d: %s %s', $form_id, self::message_of( $e ), self::NOTHING_CHANGED ), 0, $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $stored = self::settings_row( $form_id );
        if ( $stored['id'] !== $row_id ) {
            throw new \RuntimeException( sprintf( 'Fluent Forms stored the settings of form %d in another row (%d, not %d). Open the form\'s Settings in Fluent Forms to check them.', $form_id, $stored['id'], $row_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'value'        => $stored['value'],
            'also_changed' => array_slice( self::changed_paths( $value, $stored['value'], 'settings' ), 0, self::MAX_CHANGED_PATHS ),
        );
    }

    public static function save_title_status( array $form, string $title, string $status ): array {
        $service = self::FORM_SERVICE;
        try {
            ( new $service() )->update(
                array(
                    'form_id' => $form['id'],
                    'title'   => $title,
                    'status'  => $status,
                )
            );
        } catch ( \Throwable $e ) {
            throw new \RuntimeException( sprintf( 'Fluent Forms refused to save form %d: %s %s', $form['id'], self::message_of( $e ), self::NOTHING_CHANGED ), 0, $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $stored = self::require_form( $form['id'] );
        return array(
            'title'  => $stored['title'],
            'status' => $stored['status'],
        );
    }

    public static function new_field( string $element, array $attributes, array $settings ): ?array {
        $creator = self::CREATOR_CLASS;
        if ( ! class_exists( $creator ) || ! method_exists( $creator, 'formatFields' ) ) {
            throw new \RuntimeException( 'This version of Fluent Forms has no field builder these tools can call (Fluent Forms 6.2.5 or later). ' . self::NOTHING_CHANGED ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $spec = array( 'element' => $element );
        if ( array() !== $attributes ) {
            $spec['attributes'] = $attributes;
        }
        if ( array() !== $settings ) {
            $spec['settings'] = $settings;
        }
        $built = ( new $creator() )->formatFields( array( $spec ) );
        $field = is_array( $built ) ? reset( $built ) : false;
        return is_array( $field ) && ( $field['element'] ?? null ) === $element ? $field : null;
    }

    public static function merge( array $base, array $over, string $path = '' ): array {
        foreach ( $over as $key => $value ) {
            $at = '' === $path ? (string) $key : $path . '.' . $key;
            if ( array() === $value && self::is_object_value( $base[ $key ] ?? null ) ) {
                $format  = '%s holds %s; an empty value cannot say which of them to change or remove. Send the keys to change inside it. ' . self::NOTHING_CHANGED;
                $parts   = array( $at, implode( ', ', array_map( 'strval', array_keys( $base[ $key ] ) ) ) );
                $whole   = vsprintf( $format, $parts );
                $message = \Easy_MCP_AI\MCP\Refusal_Text::fit( $format, $parts, 1 );
                if ( ! \Easy_MCP_AI\MCP\Refusal_Text::fits( $message ) ) {
                    $parts[1] = '…';
                    $message  = \Easy_MCP_AI\MCP\Refusal_Text::fit( $format, $parts, 0 );
                }
                throw new \Easy_MCP_AI\MCP\Detailed_Tool_Error( $message, \Easy_MCP_AI\MCP\Refusal_Text::fits( $whole ) ? '' : $whole ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( is_array( $value ) && ! self::is_list( $value ) && isset( $base[ $key ] ) && is_array( $base[ $key ] ) && ! self::is_list( $base[ $key ] ) ) {
                $base[ $key ] = self::merge( $base[ $key ], $value, $at );
            } else {
                $base[ $key ] = $value;
            }
        }
        return $base;
    }

    public static function leaves( array $over, string $path ): array {
        $leaves = array();
        foreach ( $over as $key => $value ) {
            $at = $path . '.' . $key;
            if ( is_array( $value ) && array() !== $value && ! self::is_list( $value ) ) {
                $leaves += self::leaves( $value, $at );
            } else {
                $leaves[ $at ] = $value;
            }
        }
        return $leaves;
    }

    public static function at( $value, string $path, $missing ) {
        foreach ( '' === $path ? array() : explode( '.', $path ) as $part ) {
            if ( ! is_array( $value ) || ! array_key_exists( $part, $value ) ) {
                return $missing;
            }
            $value = $value[ $part ];
        }
        return $value;
    }

    public static function same_value( $sent, $stored ): bool {
        if ( $sent === $stored ) {
            return true;
        }
        if ( is_array( $sent ) && is_array( $stored ) ) {
            return array() === self::changed_paths( $sent, $stored, '' );
        }
        $number = static function ( $value ): bool {
            return is_int( $value ) || is_float( $value );
        };
        return ( $number( $sent ) && is_string( $stored ) || is_string( $sent ) && $number( $stored ) ) && (string) $sent === (string) $stored;
    }

    public static function changed_paths( $sent, $stored, string $path ): array {
        if ( ! is_array( $sent ) || ! is_array( $stored ) ) {
            return self::same_value( $sent, $stored ) ? array() : array( $path );
        }
        $paths = array();
        foreach ( array_keys( $sent + $stored ) as $key ) {
            $at    = '' === $path ? (string) $key : $path . '.' . $key;
            $paths = array_merge(
                $paths,
                array_key_exists( $key, $sent ) && array_key_exists( $key, $stored ) ? self::changed_paths( $sent[ $key ], $stored[ $key ], $at ) : array( $at )
            );
            if ( count( $paths ) >= self::MAX_CHANGED_PATHS ) {
                return array_slice( $paths, 0, self::MAX_CHANGED_PATHS );
            }
        }
        return $paths;
    }

    public static function is_object_value( $value ): bool {
        return is_array( $value ) && array() !== $value && ! self::is_list( $value );
    }

    public static function is_list( array $value ): bool {
        return array() === $value || array_keys( $value ) === range( 0, count( $value ) - 1 );
    }

    public static function message_of( \Throwable $e ): string {
        if ( method_exists( $e, 'errors' ) ) {
            $errors   = (array) $e->errors();
            $messages = array();
            array_walk_recursive(
                $errors,
                static function ( $message ) use ( &$messages ) {
                    if ( is_scalar( $message ) ) {
                        $messages[] = (string) $message;
                    }
                }
            );
            if ( array() !== $messages ) {
                return implode( ' ', $messages );
            }
        }
        return rtrim( $e->getMessage(), '.' ) . '.';
    }
}
