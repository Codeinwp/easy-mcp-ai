<?php

namespace Easy_MCP_AI\Tools\Forminator;

use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Forminator_Write_Tool {

    use Forminator_Tool;

    public function precheck( array $arguments ): void {
        $form = Forminator_Store::require_form( $this->form_id_argument( $arguments ) );
        self::checked( $form, $this->plan( $form, $arguments ) );
    }

    public function execute( array $arguments ) {
        $form_id = $this->form_id_argument( $arguments );
        return Forminator_Store::locked(
            $form_id,
            Forminator_Store::LOCK_WAIT,
            function ( string $lock ) use ( $form_id, $arguments ): array {
                $form  = Forminator_Store::require_form( $form_id );
                $plan  = self::checked( $form, $this->plan( $form, $arguments ) );
                $reply = array_merge(
                    array(
                        'changed' => false,
                        'form_id' => $form_id,
                    ),
                    $plan['reply'],
                    array( 'also_changed' => array() )
                );
                if ( null === $plan['fields'] ) {
                    $reply['rows'] = Forminator_Store::layout( $form['fields'] );
                    return $reply;
                }
                $saved = Forminator_Store::save_fields( $form, $plan['fields'], $lock, self::added( $form, $plan ) );
                $field = self::require_planned( $form_id, $saved['fields'], $plan );
                if ( null !== $field ) {
                    $reply['field'] = Forminator_Store::summary( $field );
                }
                $reply['changed']      = true;
                $reply['rows']         = Forminator_Store::layout( $saved['fields'] );
                $reply['also_changed'] = $saved['also_changed'];
                return $reply;
            }
        );
    }

    protected function field_argument( array $arguments ): string {
        $this->validate_required( $arguments, array( 'field' ) );
        if ( ! is_string( $arguments['field'] ) || '' === trim( $arguments['field'] ) ) {
            throw new \InvalidArgumentException( sprintf( 'field must be the field\'s element_id, such as email-1%s. %s', Post_Type_Tool_Hint::may_reach( 'wp_forminator_get_form' ) ? ', as wp_forminator_get_form lists them' : '', Forminator_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $arguments['field'];
    }

    protected function settings_argument( array $arguments ): array {
        if ( ! array_key_exists( 'settings', $arguments ) || null === $arguments['settings'] ) {
            return array();
        }
        $value = $arguments['settings'];
        if ( is_string( $value ) ) {
            $decoded = json_decode( $value, true );
            $value   = is_array( $decoded ) ? $decoded : $value;
        }
        if ( ! is_array( $value ) || ( array() !== $value && array_keys( $value ) === range( 0, count( $value ) - 1 ) ) ) {
            throw new \InvalidArgumentException( 'settings must be an object of the field\'s settings to set. ' . Forminator_Store::NOTHING_CHANGED );
        }
        return Forminator_Store::sanitized( $value );
    }

    protected function target_argument( array $arguments, array $form, string $skip ): array {
        $has_position = isset( $arguments['position'] );
        $has_row      = isset( $arguments['row'] ) && '' !== $arguments['row'];
        if ( $has_position && $has_row ) {
            throw new \InvalidArgumentException( 'Send `position` for a row of its own, or `row` to join an existing row, not both. ' . Forminator_Store::NOTHING_CHANGED );
        }
        if ( $has_row ) {
            if ( ! is_string( $arguments['row'] ) ) {
                throw new \InvalidArgumentException( 'row must be a row\'s wrapper_id, such as wrapper-1234-5678. ' . Forminator_Store::NOTHING_CHANGED );
            }
            Forminator_Store::require_open_row( $form, $arguments['row'], $skip );
            return array(
                'position' => null,
                'row'      => $arguments['row'],
            );
        }
        if ( ! $has_position ) {
            return array(
                'position' => null,
                'row'      => '',
            );
        }
        $others   = array_values(
            array_filter(
                $form['fields'],
                static function ( array $field ) use ( $skip ): bool {
                    return Forminator_Store::id_of( $field ) !== $skip;
                }
            )
        );
        $last     = count( Forminator_Store::top_rows( $others ) ) + 1;
        $raw      = $arguments['position'];
        $position = is_int( $raw ) || ( is_string( $raw ) && ctype_digit( $raw ) ) ? (int) $raw : 0;
        if ( $position < 1 || $position > $last ) {
            throw new \InvalidArgumentException( sprintf( 'position must be from 1 to %d for form %d: the place its row takes among the rows outside a group. %s', $last, $form['id'], Forminator_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'position' => $position,
            'row'      => '',
        );
    }

    private static function checked( array $form, array $plan ): array {
        if ( null !== $plan['fields'] ) {
            $plan['fields'] = Forminator_Store::with_cols( $plan['fields'], $plan['rows'] );
            Forminator_Store::require_writable( $form, $plan['fields'] );
        }
        return $plan;
    }

    private static function require_planned( int $form_id, array $stored, array $plan ): ?array {
        $element_id = $plan['field'];
        $read       = Post_Type_Tool_Hint::may_reach( 'wp_forminator_get_form' ) ? ' Read it with wp_forminator_get_form.' : '';
        $matches    = array_values(
            array_filter(
                $stored,
                static function ( array $field ) use ( $element_id ): bool {
                    return Forminator_Store::id_of( $field ) === $element_id;
                }
            )
        );
        if ( ! empty( $plan['removed'] ) ) {
            if ( array() !== $matches ) {
                throw Forminator_Store::refusal( 'Forminator saved form ' . $form_id . ', but field "%s" is still in it.' . $read, array( $element_id ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return null;
        }
        if ( 1 !== count( $matches ) ) {
            throw Forminator_Store::refusal( 'Forminator saved form ' . $form_id . ' with ' . count( $matches ) . ' fields named "%s", not one.' . $read, array( $element_id ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $field   = $matches[0];
        $planned = (array) self::stored_field( (array) $plan['fields'], $element_id );
        $missing = new \stdClass();
        $stored_type  = $field['type'] ?? null;
        $planned_type = $planned['type'] ?? null;
        if ( $stored_type !== $planned_type ) {
            $shown = Forminator_Store::text( $field, 'type' ) === Forminator_Store::text( $planned, 'type' ) ? array( Forminator_Store::json( $stored_type ), Forminator_Store::json( $planned_type ) ) : array( Forminator_Store::text( $field, 'type' ), Forminator_Store::text( $planned, 'type' ) );
            throw Forminator_Store::refusal( 'Forminator saved form ' . $form_id . ', but field "%s" is of type %s, not %s as planned.' . $read, array( $element_id, $shown[0], $shown[1] ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        foreach ( Forminator_Store::leaves( $plan['settings'] ?? array() ) as $leaf ) {
            $want = Forminator_Store::at( $planned, $leaf['path'], $missing );
            $now  = Forminator_Store::at( $field, $leaf['path'], $missing );
            if ( $now !== $want ) {
                $path = Forminator_Store::path_text( array_merge( array( 'settings' ), $leaf['path'] ) );
                throw Forminator_Store::refusal( 'Forminator saved form ' . $form_id . ', but field "%s" holds %s at %s, not %s as planned.' . $read, array( $element_id, $now === $missing ? 'nothing' : Forminator_Store::json( $now ), $path, Forminator_Store::json( $want ) ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        foreach ( array_keys( $plan['settings'] ?? array() ) as $key ) {
            $extra = Forminator_Store::differences( Forminator_Store::at( $planned, array( $key ), $missing ), Forminator_Store::at( $field, array( $key ), $missing ), 'settings.' . $key );
            if ( array() !== $extra ) {
                throw Forminator_Store::refusal( 'Forminator saved form ' . $form_id . ', but field "%s" holds a value at %s that was not planned.' . $read, array( $element_id, $extra[0] ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        $target = $plan['target'] ?? null;
        if ( null !== $target && ! self::placed( $stored, $element_id, $target ) ) {
            throw Forminator_Store::refusal( 'Forminator saved form ' . $form_id . ', but field "%s" is not where it was to go (%s).' . $read, array( $element_id, '' !== $target['row'] ? 'last in row ' . $target['row'] : ( null === $target['position'] ? 'a row of its own, last' : 'a row of its own at position ' . $target['position'] ) ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $field;
    }

    protected static function placed( array $fields, string $element_id, array $target ): bool {
        $rows = Forminator_Store::top_rows( $fields );
        foreach ( $rows as $index => $row ) {
            $ids = array_map( array( Forminator_Store::class, 'id_of' ), $row['fields'] );
            if ( ! in_array( $element_id, $ids, true ) ) {
                continue;
            }
            if ( '' !== $target['row'] ) {
                return $row['wrapper_id'] === $target['row'] && end( $ids ) === $element_id;
            }
            return 1 === count( $ids ) && ( null === $target['position'] ? count( $rows ) - 1 === $index : $index + 1 === $target['position'] );
        }
        return false;
    }

    private static function added( array $form, array $plan ): ?array {
        if ( ! empty( $plan['removed'] ) || null !== self::stored_field( $form['fields'], $plan['field'] ) ) {
            return null;
        }
        return array(
            'element_id' => $plan['reply']['field']['element_id'],
            'row'        => $plan['reply']['field']['row'],
        );
    }

    protected static function stored_field( array $fields, string $element_id ): ?array {
        foreach ( $fields as $field ) {
            if ( Forminator_Store::id_of( $field ) === $element_id ) {
                return $field;
            }
        }
        return null;
    }

    abstract protected function plan( array $form, array $arguments ): array;
}
