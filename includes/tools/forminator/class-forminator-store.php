<?php

namespace Easy_MCP_AI\Tools\Forminator;

use Easy_MCP_AI\Builders\Layout_Lock;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\MCP\Wp_Die_Refusal;
use Easy_MCP_AI\Tools\Fluentform\Fluentform_Store;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Forminator_Store {

    const NOTHING_CHANGED = 'Nothing was changed.';

    const LOCK_WAIT = 10;

    const MAX_CHANGED_PATHS = 20;

    const MAX_ROW_FIELDS = 4;

    const PAGE = 'forminator-cform';

    const META_KEY = 'forminator_form_meta';

    const BASE_MODEL  = 'Forminator_Base_Form_Model';
    const FORM_MODEL  = 'Forminator_Form_Model';
    const FIELD_MODEL = 'Forminator_Form_Field_Model';
    const CORE        = 'Forminator_Core';
    const RENDER      = 'Forminator_Render_Form';

    const FUNCTIONS = array( 'forminator_get_permission', 'forminator_is_user_allowed', 'forminator_get_fields', 'forminator_validate_captcha_placement_in_paginated_forms' );

    const STRUCTURE_KEYS = array( 'id', 'element_id', 'type', 'form_id', 'wrapper_id', 'cols', 'parent_group' );

    const SET_ON_SAVE = array( 'id', 'element_id', 'form_id', 'parent_group' );

    const OTHER_STATUSES = array( 'leads', 'pdf_form' );

    const OTHER_TYPES = array( 'leads', 'pdf-form' );

    public static function unavailable(): ?string {
        foreach ( array( self::BASE_MODEL, self::FORM_MODEL, self::FIELD_MODEL, self::CORE ) as $class ) {
            if ( ! class_exists( $class ) ) {
                return 'Forminator is not active on this site. Install and activate Forminator.';
            }
        }
        foreach ( self::FUNCTIONS as $function ) {
            if ( ! function_exists( $function ) ) {
                return 'Forminator is not active on this site, or is older than 1.58. Install and activate Forminator.';
            }
        }
        return null;
    }

    public static function capability(): string {
        if ( null !== self::unavailable() ) {
            return 'manage_options';
        }
        $capability = \forminator_get_permission( self::PAGE );
        return is_string( $capability ) && '' !== $capability ? $capability : 'manage_options';
    }

    public static function require_allowed(): void {
        $refusal = self::unavailable();
        if ( null !== $refusal ) {
            throw new \RuntimeException( $refusal ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( true !== (bool) \forminator_is_user_allowed( self::PAGE ) ) {
            throw new \RuntimeException( sprintf( 'Forminator does not let this account edit forms (it checks %s). %s', \forminator_get_permission( self::PAGE ), self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function require_form( int $form_id ): array {
        self::require_allowed();
        wp_cache_delete( $form_id, 'posts' );
        wp_cache_delete( $form_id, 'post_meta' );
        try {
            $model = call_user_func( array( self::BASE_MODEL, 'get_model' ), $form_id );
        } catch ( Wp_Die_Refusal $e ) {
            throw $e;
        } catch ( \Throwable $e ) {
            throw self::refusal( 'Forminator could not load form ' . $form_id . ': %s ' . self::NOTHING_CHANGED, array( self::reason( $e->getMessage() ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $form = self::FORM_MODEL;
        if ( ! $model instanceof $form ) {
            throw new \InvalidArgumentException( sprintf( 'Forminator has no form %d (polls and quizzes are not forms). %s %s', $form_id, Post_Type_Tool_Hint::may_reach( 'wp_forminator_list_forms' ) ? 'wp_forminator_list_forms lists the forms.' : 'Forminator › Forms lists the forms.', self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $status   = (string) $model->status;
        $meta     = get_post_meta( $form_id, self::META_KEY, true );
        $meta     = is_array( $meta ) ? $meta : array();
        $settings = isset( $meta['settings'] ) && is_array( $meta['settings'] ) ? $meta['settings'] : array();
        $type     = self::text( $settings, 'form-type' );
        if ( in_array( $status, self::OTHER_STATUSES, true ) || in_array( $type, self::OTHER_TYPES, true ) ) {
            throw new \InvalidArgumentException( sprintf( 'Form %d is a %s, which Forminator edits from its quiz or PDF screens. %s', $form_id, 'leads' === $status || 'leads' === $type ? 'quiz\'s lead form' : 'PDF template', self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $fields = array_values( array_filter( isset( $meta['fields'] ) && is_array( $meta['fields'] ) ? $meta['fields'] : array(), 'is_array' ) );
        return array(
            'id'       => $form_id,
            'title'    => self::title_of( $settings, (string) $model->name ),
            'status'   => $status,
            'fields'   => $fields,
            'settings' => $settings,
            'meta'     => $meta,
            'model'    => $model,
        );
    }

    public static function refusal( string $format, array $parts, bool $runtime = false ): \Exception {
        $whole   = vsprintf( $format, $parts );
        $message = $whole;
        $details = '';
        if ( ! Refusal_Text::fits( $whole ) ) {
            $details = $whole;
            $order   = array_keys( $parts );
            usort(
                $order,
                static function ( int $a, int $b ) use ( $parts ): int {
                    return strlen( $parts[ $b ] ) <=> strlen( $parts[ $a ] );
                }
            );
            foreach ( $order as $index ) {
                $message = Refusal_Text::fit( $format, $parts, $index );
                if ( Refusal_Text::fits( $message ) ) {
                    break;
                }
                $parts[ $index ] = '…';
            }
        }
        return $runtime ? new Detailed_Runtime_Error( $message, $details ) : new Detailed_Tool_Error( $message, $details );
    }

    public static function title_of( array $settings, string $name ): string {
        return isset( $settings['formName'] ) && is_string( $settings['formName'] ) && '' !== $settings['formName'] ? $settings['formName'] : $name;
    }

    public static function locked( int $form_id, int $wait, callable $call ) {
        $lock = Layout_Lock::acquire_waiting( $form_id, $wait );
        try {
            return $call( $lock );
        } finally {
            Layout_Lock::release( $form_id, $lock );
        }
    }

    public static function rows( array $fields ): array {
        $rows = array();
        foreach ( $fields as $field ) {
            $row = self::text( $field, 'form_id' );
            if ( ! isset( $rows[ $row ] ) ) {
                $rows[ $row ] = array(
                    'wrapper_id'   => $row,
                    'parent_group' => self::text( $field, 'parent_group' ),
                    'fields'       => array(),
                );
            }
            $rows[ $row ]['fields'][] = $field;
        }
        return array_values( $rows );
    }

    public static function top_rows( array $fields ): array {
        return array_values(
            array_filter(
                self::rows( $fields ),
                static function ( array $row ): bool {
                    return '' === $row['parent_group'];
                }
            )
        );
    }

    public static function require_field( array $form, string $element_id ): int {
        $ids     = array_map( array( self::class, 'id_of' ), $form['fields'] );
        $matches = array_keys( $ids, $element_id, true );
        if ( count( $matches ) > 1 ) {
            throw self::refusal( 'Form ' . $form['id'] . ' has ' . count( $matches ) . ' fields named "%s", so a change could reach the wrong one. Rename one in the Forminator editor. ' . self::NOTHING_CHANGED, array( $element_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( array() !== $matches ) {
            $index = (int) $matches[0];
            $field = $form['fields'][ $index ];
            if ( 'group' === self::text( $field, 'type' ) ) {
                throw self::refusal( 'Field "%s" of form ' . $form['id'] . ' is a group, which holds other fields in rows of its own. Change it in the Forminator editor. ' . self::NOTHING_CHANGED, array( $element_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( '' !== self::text( $field, 'parent_group' ) ) {
                throw self::refusal( 'Field "%s" of form ' . $form['id'] . ' is inside the group %s. Change it in the Forminator editor. ' . self::NOTHING_CHANGED, array( $element_id, self::text( $field, 'parent_group' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return $index;
        }
        $listed = implode( ', ', $ids );
        if ( array() === $ids ) {
            $have = 'it has none';
        } elseif ( strlen( $listed ) > 80 ) {
            $have = Post_Type_Tool_Hint::may_reach( 'wp_forminator_get_form' ) ? sprintf( 'it has %d; wp_forminator_get_form lists them', count( $ids ) ) : sprintf( 'it has %d', count( $ids ) );
        } else {
            $have = 'its fields are ' . $listed;
        }
        throw self::refusal( 'Form ' . $form['id'] . ' has no field "%s"; ' . str_replace( '%', '%%', $have ) . '. ' . self::NOTHING_CHANGED, array( $element_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    public static function require_open_row( array $form, string $row, string $skip ): void {
        foreach ( self::top_rows( $form['fields'] ) as $candidate ) {
            if ( $candidate['wrapper_id'] !== $row ) {
                continue;
            }
            $held = array_filter(
                $candidate['fields'],
                static function ( array $field ) use ( $skip ): bool {
                    return self::id_of( $field ) !== $skip;
                }
            );
            if ( count( $held ) >= self::MAX_ROW_FIELDS ) {
                throw self::refusal( 'Row %s of form ' . $form['id'] . ' already holds ' . self::MAX_ROW_FIELDS . ' fields, the most Forminator puts in a row. Use `position` for a row of its own. ' . self::NOTHING_CHANGED, array( $row ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return;
        }
        throw self::refusal( 'Form ' . $form['id'] . ' has no row "%s" outside a group' . ( Post_Type_Tool_Hint::may_reach( 'wp_forminator_get_form' ) ? '; wp_forminator_get_form lists its rows' : '' ) . '. ' . self::NOTHING_CHANGED, array( $row ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    public static function place( array $fields, array $field, ?int $position, string $row ): array {
        if ( '' === $row ) {
            $row = self::new_row_id( $fields );
            $top = self::top_rows( $fields );
            $before = null !== $position && isset( $top[ $position - 1 ] ) ? $top[ $position - 1 ]['wrapper_id'] : null;
        } else {
            $before = null;
            foreach ( $fields as $index => $other ) {
                if ( self::text( $other, 'form_id' ) === $row ) {
                    $after = $index;
                }
            }
        }
        $field['form_id']    = $row;
        $field['wrapper_id'] = $row;
        $at                  = isset( $after ) ? $after + 1 : count( $fields );
        if ( null !== $before ) {
            foreach ( $fields as $index => $other ) {
                if ( self::text( $other, 'form_id' ) === $before ) {
                    $at = $index;
                    break;
                }
            }
        }
        array_splice( $fields, $at, 0, array( $field ) );
        return array_values( $fields );
    }

    public static function with_cols( array $fields, array $rows ): array {
        $counts = array();
        foreach ( $fields as $field ) {
            $row            = self::text( $field, 'form_id' );
            $counts[ $row ] = ( $counts[ $row ] ?? 0 ) + 1;
        }
        foreach ( $fields as $index => $field ) {
            $row = self::text( $field, 'form_id' );
            if ( in_array( $row, $rows, true ) ) {
                $fields[ $index ]['cols'] = intdiv( 12, $counts[ $row ] );
            }
        }
        return $fields;
    }

    public static function new_row_id( array $fields ): string {
        $used = array_map(
            static function ( array $field ): string {
                return self::text( $field, 'form_id' );
            },
            $fields
        );
        do {
            $row = sprintf( 'wrapper-%d-%d', wp_rand( 1000, 9998 ), wp_rand( 1000, 9998 ) );
        } while ( in_array( $row, $used, true ) );
        return $row;
    }

    public static function next_element_id( array $fields, string $type ): string {
        $highest = 0;
        foreach ( $fields as $field ) {
            $id = self::id_of( $field );
            if ( 0 === strpos( $id, $type . '-' ) ) {
                $highest = max( $highest, (int) substr( $id, strlen( $type ) + 1 ) );
            }
        }
        return $type . '-' . ( $highest + 1 );
    }

    public static function field_type( string $type ): ?object {
        foreach ( (array) \forminator_get_fields() as $object ) {
            if ( is_object( $object ) && isset( $object->slug ) && $object->slug === $type ) {
                return $object;
            }
        }
        return null;
    }

    public static function field_types(): array {
        $types = array();
        foreach ( (array) \forminator_get_fields() as $object ) {
            if ( is_object( $object ) && isset( $object->slug ) && is_string( $object->slug ) ) {
                $types[] = $object->slug;
            }
        }
        return $types;
    }

    public static function sanitized( array $settings ): array {
        foreach ( array_keys( $settings ) as $key ) {
            $key = (string) $key;
            if ( in_array( $key, self::STRUCTURE_KEYS, true ) ) {
                throw new \InvalidArgumentException( sprintf( 'settings.%s is not a setting: the tools set a field\'s %s themselves%s. %s', $key, $key, in_array( $key, array( 'form_id', 'wrapper_id', 'cols' ), true ) && Post_Type_Tool_Hint::may_reach( 'wp_forminator_move_field' ) ? ' (wp_forminator_move_field changes its row)' : '', self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( property_exists( self::FIELD_MODEL, $key ) ) {
                throw self::refusal( 'settings.%s is not a setting: Forminator\'s field model keeps its own %s under that name. ' . self::NOTHING_CHANGED, array( $key, $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( sanitize_key( $key ) !== $key ) {
                throw self::refusal( 'settings.%s would be stored as settings.%s: Forminator keeps a field\'s keys in lower case letters, digits, "_" and "-". ' . self::NOTHING_CHANGED, array( $key, sanitize_key( $key ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        $stored = self::filtered( $settings );
        foreach ( self::leaves( $settings ) as $leaf ) {
            $sent = $leaf['value'];
            $kept = self::at( $stored, $leaf['path'], null );
            $path = self::path_text( array_merge( array( 'settings' ), $leaf['path'] ) );
            if ( is_string( $sent ) && is_string( $kept ) ? ! in_array( trim( $sent ), array( $kept, wp_specialchars_decode( $kept ) ), true ) : ! Fluentform_Store::same_value( $sent, $kept ) ) {
                if ( is_bool( $sent ) ) {
                    throw self::refusal( '%s must be the text "true" or "false", not %s: Forminator stores a yes or no setting as text. ' . self::NOTHING_CHANGED, array( $path, self::json( $sent ) ) );
                }
                throw self::refusal( 'Forminator would store %s as %s, not %s as sent: its builder filters every value it saves. Send it as Forminator stores it. ' . self::NOTHING_CHANGED, array( $path, self::json( $kept ), self::json( $sent ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        return $stored;
    }

    public static function leaves( array $values, array $path = array() ): array {
        $leaves = array();
        self::collect_leaves( $values, $path, $leaves );
        return $leaves;
    }

    private static function collect_leaves( array $values, array $path, array &$leaves ): void {
        foreach ( $values as $key => $value ) {
            $at   = $path;
            $at[] = $key;
            if ( is_array( $value ) && array() !== $value ) {
                self::collect_leaves( $value, $at, $leaves );
            } else {
                $leaves[] = array(
                    'path'  => $at,
                    'value' => $value,
                );
            }
        }
    }

    public static function at( array $values, array $path, $missing ) {
        foreach ( $path as $key ) {
            if ( ! is_array( $values ) || ! array_key_exists( $key, $values ) ) {
                return $missing;
            }
            $values = $values[ $key ];
        }
        return $values;
    }

    public static function path_text( array $path ): string {
        return implode( '.', array_map( 'strval', $path ) );
    }

    public static function filtered( array $values ): array {
        $filtered = call_user_func( array( self::CORE, 'sanitize_array' ), wp_slash( $values ) );
        return is_array( $filtered ) ? $filtered : array();
    }

    public static function require_writable( array $form, array $fields ): void {
        if ( false !== call_user_func( array( self::BASE_MODEL, 'get_temp_settings' ), $form['id'] ) ) {
            throw new \InvalidArgumentException( sprintf( 'Forminator\'s editor holds unsaved changes to form %d, and saving them there would replace this change. Save or discard them in the Forminator editor first. %s', $form['id'], self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $written = array();
        foreach ( self::maps( $form['model'] ) as $map ) {
            if ( 'meta' === $map['type'] ) {
                $written[] = $map['field'];
            }
        }
        $dropped = array_diff( array_map( 'strval', array_keys( $form['meta'] ) ), $written );
        if ( array() !== $dropped ) {
            throw self::refusal( 'Form ' . $form['id'] . ' holds %s in its meta, which Forminator\'s save does not write back, so saving would remove it. ' . self::NOTHING_CHANGED, array( implode( ', ', $dropped ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        foreach ( $fields as $field ) {
            $place = 0;
            foreach ( array_keys( array_diff_key( $field, array_flip( self::SET_ON_SAVE ) ) ) as $key ) {
                if ( is_int( $key ) && $place++ !== $key ) {
                    throw self::refusal( 'Field "%s" of form ' . $form['id'] . ' holds the number %s as a key, which Forminator\'s save renumbers to %s, as a Save in its editor would. ' . self::NOTHING_CHANGED, array( self::id_of( $field ), (string) $key, (string) ( $place - 1 ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                $key  = (string) $key;
                $kept = sanitize_key( $key );
                if ( property_exists( self::FIELD_MODEL, $kept ) ) {
                    throw self::refusal( 'Field "%s" of form ' . $form['id'] . ' holds a key %s, which Forminator\'s field model takes as its own when it saves the form, so saving would change the field. ' . self::NOTHING_CHANGED, array( self::id_of( $field ), $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                if ( $kept !== $key ) {
                    throw self::refusal( 'Field "%s" of form ' . $form['id'] . ' holds the key %s, which Forminator\'s save stores as %s, so saving would rename it, as a Save in its editor would. ' . self::NOTHING_CHANGED, array( self::id_of( $field ), $key, $kept ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
            }
        }
        $types = array_map(
            static function ( array $field ): string {
                return self::text( $field, 'type' );
            },
            $fields
        );
        if ( ! in_array( 'page-break', $types, true ) || ! in_array( 'captcha', $types, true ) ) {
            return;
        }
        $checked = \forminator_validate_captcha_placement_in_paginated_forms( self::rows( $fields ) );
        if ( is_wp_error( $checked ) ) {
            throw self::refusal( 'Forminator refuses this layout of form ' . $form['id'] . ': %s ' . self::NOTHING_CHANGED, array( wp_strip_all_tags( $checked->get_error_message() ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function save_fields( array $form, array $fields, string $lock, ?array $added = null ): array {
        $model = $form['model'];
        $title = (string) $model->name;
        foreach ( self::maps( $model ) as $map ) {
            $property = $map['property'];
            if ( 'post' === $map['type'] && is_string( $model->{$property} ) ) {
                $model->{$property} = wp_slash( $model->{$property} );
            } elseif ( 'meta' === $map['type'] && 'fields' !== $map['field'] ) {
                $model->{$property} = wp_slash( array_key_exists( $map['field'], $form['meta'] ) ? $form['meta'][ $map['field'] ] : $model->{$property} );
            }
        }
        $class = self::FIELD_MODEL;
        $model->clear_fields();
        foreach ( $fields as $data ) {
            $field               = new $class();
            $field->form_id      = self::text( $data, 'form_id' );
            $field->slug         = self::id_of( $data );
            $field->parent_group = self::text( $data, 'parent_group' );
            $field->import( array_diff_key( $data, array_flip( self::SET_ON_SAVE ) ) );
            $field->raw          = wp_slash( $field->raw );
            $field->form_id      = wp_slash( $field->form_id );
            $field->slug         = wp_slash( $field->slug );
            $field->parent_group = wp_slash( $field->parent_group );
            $model->add_field( $field );
        }
        if ( ! Layout_Lock::holds( $form['id'], $lock ) ) {
            throw new \RuntimeException( sprintf( 'This call on form %d ran longer than %d seconds and another call took over, so nothing was saved. Call again.', $form['id'], Layout_Lock::TTL ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        try {
            $saved = $model->save();
        } catch ( \Throwable $e ) {
            throw self::stopped( 'Forminator\'s save of form ' . $form['id'] . ' stopped: %s Part of the change may be stored.', $e, $added );
        }
        if ( is_wp_error( $saved ) || ! $saved ) {
            throw self::refusal( 'Forminator refused to save form ' . $form['id'] . ': %s ' . self::NOTHING_CHANGED, array( is_wp_error( $saved ) ? wp_strip_all_tags( $saved->get_error_message() ) : 'it gave no reason.' ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $saved_form = self::read_back( $form['id'], $added );
        try {
            do_action( 'forminator_custom_form_action_update', $form['id'], $saved_form['title'], $saved_form['status'], self::rows( $saved_form['fields'] ), array( 'previous_status' => $form['status'] ) + $saved_form['settings'] );
        } catch ( \Throwable $e ) {
            throw self::stopped( 'Forminator saved form ' . $form['id'] . ', but a callback of its after-save action failed: %s', $e, $added );
        }
        $stored = self::read_back( $form['id'], $added );
        self::rebuild_stylesheet( $form['id'], $added );
        $paths  = array_merge(
            self::differences( $fields, $stored['fields'], 'fields' ),
            self::differences( array_diff_key( $form['meta'], array( 'fields' => true ) ), array_diff_key( $stored['meta'], array( 'fields' => true ) ), '' )
        );
        if ( $stored['status'] !== $form['status'] ) {
            array_unshift( $paths, 'status' );
        }
        if ( (string) $stored['model']->name !== $title ) {
            array_unshift( $paths, 'post_title' );
        }
        if ( count( $paths ) > self::MAX_CHANGED_PATHS ) {
            $paths = array_merge( array_slice( $paths, 0, self::MAX_CHANGED_PATHS ), array( sprintf( 'and %d more', count( $paths ) - self::MAX_CHANGED_PATHS ) ) );
        }
        return array(
            'fields'       => $stored['fields'],
            'also_changed' => $paths,
        );
    }

    private static function rebuild_stylesheet( int $form_id, ?array $added ): void {
        if ( ! is_callable( array( self::RENDER, 'regenerate_css_file' ) ) ) {
            return;
        }
        try {
            $built = call_user_func( array( self::RENDER, 'regenerate_css_file' ), $form_id );
        } catch ( \Throwable $e ) {
            throw self::stopped( 'Forminator saved form ' . $form_id . ', but rebuilding its stylesheet failed: %s', $e, $added );
        }
        if ( false === $built ) {
            throw self::after_save( 'Forminator saved form ' . $form_id . ', but WordPress could not open the file system to rebuild its stylesheet: %s', array( 'the form shows its old styles until it is saved in the Forminator editor.' ), $added );
        }
    }

    private static function read_back( int $form_id, ?array $added ): array {
        try {
            return self::require_form( $form_id );
        } catch ( \Throwable $e ) {
            $format = 'Forminator saved form ' . $form_id . ', but it cannot be read back: %s';
            if ( $e instanceof Wp_Die_Refusal || ! ( $e instanceof Detailed_Tool_Error || $e instanceof Detailed_Runtime_Error ) ) {
                throw self::stopped( $format, $e, $added );
            }
            throw self::after_save( $format, array( self::reason( '' !== $e->get_details() ? $e->get_details() : $e->getMessage() ) ), $added );
        }
    }

    private static function after_save( string $format, array $parts, ?array $added ): Detailed_Runtime_Error {
        if ( null !== $added ) {
            $format .= ' Read the form for %s (row %s) before calling again.';
            $parts[] = $added['element_id'];
            $parts[] = $added['row'];
        }
        return self::refusal( $format, $parts, true );
    }

    private static function stopped( string $format, \Throwable $e, ?array $added ): \Exception {
        if ( $e instanceof Wp_Die_Refusal ) {
            $reason = $e->stopped_by() . ' was called. ' . $e->said();
        } elseif ( $e instanceof \Error ) {
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                error_log( sprintf( 'Forminator form save: %s in %s:%d', $e->getMessage(), $e->getFile(), $e->getLine() ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- as the Server logs an engine error it does not show.
            }
            $reason = 'a PHP error, which is not shown here.';
        } else {
            $reason = $e->getMessage();
        }
        $error = self::after_save( $format, array( self::reason( $reason ) ), $added );
        if ( $e instanceof Wp_Die_Refusal ) {
            return new Wp_Die_Refusal( $error->getMessage(), $error->get_details(), $e->stopped_by(), $e->said(), '', $e->created() );
        }
        return $error;
    }

    private static function reason( string $text ): string {
        $text = trim( str_replace( self::NOTHING_CHANGED, '', wp_strip_all_tags( (string) preg_replace( '/\s*Stack trace:.*$/s', '', $text ) ) ) );
        return preg_match( '/[.!?]["\')]*$/', $text ) ? $text : $text . '.';
    }

    private static function maps( $model ): array {
        return array_merge( $model->get_default_maps(), $model->get_maps() );
    }

    public static function differences( $planned, $stored, string $path ): array {
        $paths = array();
        self::collect_differences( $planned, $stored, $path, $paths );
        return $paths;
    }

    private static function collect_differences( $planned, $stored, string $path, array &$paths ): void {
        if ( ! is_array( $planned ) || ! is_array( $stored ) ) {
            if ( $planned !== $stored ) {
                $paths[] = $path;
            }
            return;
        }
        foreach ( array_keys( $planned + $stored ) as $key ) {
            $at = '' === $path ? (string) $key : $path . '.' . $key;
            if ( array_key_exists( $key, $planned ) && array_key_exists( $key, $stored ) ) {
                self::collect_differences( $planned[ $key ], $stored[ $key ], $at, $paths );
            } else {
                $paths[] = $at;
            }
        }
    }

    public static function summary( array $field ): array {
        return array(
            'element_id' => self::id_of( $field ),
            'type'       => self::text( $field, 'type' ),
            'label'      => self::text( $field, 'field_label' ),
            'row'        => self::text( $field, 'form_id' ),
        );
    }

    public static function layout( array $fields ): array {
        $list = array();
        foreach ( self::top_rows( $fields ) as $index => $row ) {
            $list[] = array(
                'position' => $index + 1,
                'row'      => $row['wrapper_id'],
                'fields'   => array_map(
                    static function ( array $field ): array {
                        $summary = self::summary( $field );
                        unset( $summary['row'] );
                        return $summary;
                    },
                    $row['fields']
                ),
            );
        }
        return $list;
    }

    public static function json( $value ): string {
        return (string) wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
    }

    public static function id_of( array $field ): string {
        $id = self::text( $field, 'element_id' );
        return '' !== $id ? $id : self::text( $field, 'id' );
    }

    public static function text( array $field, string $key ): string {
        return isset( $field[ $key ] ) && is_scalar( $field[ $key ] ) ? (string) $field[ $key ] : '';
    }
}
