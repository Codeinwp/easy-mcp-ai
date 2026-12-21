<?php

namespace Easy_MCP_AI\Tools\WPForms;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Set_Choice_Defaults extends Base_Tool {

    use WPForms_Tool;

    const TYPES = array(
        'select'           => false,
        'radio'            => false,
        'checkbox'         => true,
        'payment-select'   => false,
        'payment-multiple' => false,
        'payment-checkbox' => true,
    );

    public function get_name() {
        return 'wp_wpforms_set_choice_defaults';
    }

    public function get_description() {
        return 'Sets which choices of a WPForms dropdown, multiple choice or checkboxes field are selected by default, as ticking "default" beside the choices in the WPForms builder followed by Save. Required: `form_id`, `field_id` and `defaults`, the positions of the choices to select, counting from 1 in the order the field shows them' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_ability_wpforms_get_form' ) ? ' (WPForms\' wpforms/get-form ability lists each choice with its position and whether it is a default)' : '' ) . '; [] selects none. Every other choice stops being a default. A multiple choice field, or a dropdown without multiple selection, takes at most one. A field whose choices WPForms fills in from posts or terms is refused. Returns { updated, form_id, field_id, choices, also_changed }: updated is false when those were already the defaults (nothing is saved), choices lists each choice\'s position, label, value and default as WPForms stored them, and also_changed lists what WPForms\' own save changed besides, as paths in the form\'s data. A form holding HTML is refused for an account without unfiltered_html, since WPForms would strip it from the whole form. Requires the capability WPForms requires to manage forms (manage_options by default).';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'form_id'  => array(
                    'type'        => 'integer',
                    'description' => 'The form ID.',
                ),
                'field_id' => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the field' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_ability_wpforms_get_form' ) ? ', as WPForms\' wpforms/get-form ability lists it' : '' ) . ' (WPForms numbers fields from 0).',
                ),
                'defaults' => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'integer' ),
                    'description' => 'The positions of the choices to select by default, counting from 1; [] for none.',
                ),
            ),
            'required'   => array( 'form_id', 'field_id', 'defaults' ),
        );
    }

    public function describe( array $arguments ) {
        $preview = self::previewed_field( $arguments );
        if ( null === $preview || ! isset( $arguments['defaults'] ) || ! is_array( $arguments['defaults'] ) ) {
            return self::generic_description( $this, $arguments );
        }
        $field = $preview['field'];
        $shown = array() === $arguments['defaults'] ? 'no default choice' : 'default choices at positions ' . implode( ', ', array_map( 'strval', array_filter( $arguments['defaults'], 'is_scalar' ) ) );
        return sprintf( 'Set %s for the %s field #%d "%s" of WPForms form #%d "%s"', $shown, $field['type'], $field['id'], $field['label'], (int) $preview['post']->ID, $preview['post']->post_title );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        return WPForms_Store::locked(
            $this->form_id_argument( $arguments ),
            static::lock_wait(),
            function ( string $lock ) use ( $arguments ): array {
                return $this->set( $arguments, $lock );
            }
        );
    }

    private function set( array $arguments, string $lock ): array {
        $plan  = $this->plan( $arguments );
        $reply = array(
            'updated'      => false,
            'form_id'      => $plan['form_id'],
            'field_id'     => $plan['field_id'],
            'choices'      => self::listed( $plan['current'] ),
            'also_changed' => array(),
        );
        if ( $plan['choices'] === $plan['current'] ) {
            return $reply;
        }
        $fields                                 = WPForms_Store::fields( $plan['data'] );
        $fields[ $plan['field_id'] ]['choices'] = $plan['choices'];
        $saved                                  = WPForms_Store::save_fields( $plan['form_id'], $plan['data'], $fields, $lock );
        $stored                                 = $saved['fields'][ $plan['field_id'] ]['choices'] ?? null;
        $kept                                   = is_array( $stored ) ? self::listed( $stored ) : array();
        $difference                             = self::difference( $kept, is_array( $stored ) ? $stored : array(), $plan['choices'] );
        if ( null !== $difference ) {
            throw new \RuntimeException( sprintf( 'WPForms stored the choices of field %d on form %d other than as sent: %s. %s', $plan['field_id'], $plan['form_id'], $difference, WPForms_Store::read_again() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array_merge(
            $reply,
            array(
                'updated'      => true,
                'choices'      => $kept,
                'also_changed' => $saved['also_changed'],
            )
        );
    }

    private function plan( array $arguments ): array {
        $form_id  = $this->form_id_argument( $arguments );
        $field_id = $this->field_id_argument( $arguments );
        $this->validate_required( $arguments, array( 'defaults' ) );
        $form    = WPForms_Store::require_form( $form_id );
        $field   = WPForms_Store::require_field( WPForms_Store::fields( $form['data'] ), $form_id, $field_id );
        $type    = WPForms_Store::summary( $field_id, $field )['type'];
        $current = isset( $field['choices'] ) && is_array( $field['choices'] ) ? $field['choices'] : array();
        if ( ! array_key_exists( $type, self::TYPES ) ) {
            throw new \InvalidArgumentException( sprintf( 'Field %d of form %d is a %s field, which has no choices to select by default (dropdown, multiple choice and checkboxes fields have). %s', $field_id, $form_id, '' === $type ? 'typeless' : $type, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! empty( $field['dynamic_choices'] ) ) {
            throw new \InvalidArgumentException( sprintf( 'Field %d of form %d takes its choices from %s, so it has no default choice to set. %s', $field_id, $form_id, is_string( $field['dynamic_choices'] ) && 'taxonomy' === $field['dynamic_choices'] ? 'terms' : 'posts', WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $positions = $this->positions_argument( $arguments['defaults'], count( $current ), $form_id, $field_id );
        $several   = self::TYPES[ $type ] || ( 'select' === $type && ! empty( $field['multiple'] ) );
        if ( count( $positions ) > 1 && ! $several ) {
            throw new \InvalidArgumentException( sprintf( 'Field %d of form %d is a %s field, which selects one choice; send at most one position. %s', $field_id, $form_id, 'select' === $type ? 'dropdown' : $type, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $choices  = array();
        $position = 0;
        foreach ( $current as $key => $choice ) {
            ++$position;
            $choice = is_array( $choice ) ? $choice : array();
            if ( in_array( $position, $positions, true ) ) {
                $choice['default'] = '1';
            } else {
                unset( $choice['default'] );
            }
            $choices[ $key ] = $choice;
        }
        if ( $choices !== $current ) {
            WPForms_Store::require_savable( $form_id, $form['data'] );
        }
        return array(
            'form_id'  => $form_id,
            'field_id' => $field_id,
            'data'     => $form['data'],
            'current'  => $current,
            'choices'  => $choices,
        );
    }

    private function positions_argument( $value, int $count, int $form_id, int $field_id ): array {
        if ( ! is_array( $value ) || array_values( $value ) !== $value ) {
            throw new \InvalidArgumentException( sprintf( 'defaults must be a list of choice positions, such as [2], or [] for none. %s', WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $positions = array();
        foreach ( $value as $item ) {
            $position = $this->parse_required_id( $item, 'defaults item' );
            if ( $position > $count ) {
                throw new \InvalidArgumentException( sprintf( 'Field %d of form %d has %d choices, so a position must be from 1 to %d, not %d. %s', $field_id, $form_id, $count, $count, $position, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $positions[] = $position;
        }
        return array_values( array_unique( $positions ) );
    }

    private static function difference( array $kept, array $stored, array $sent ): ?string {
        $asked = self::listed( $sent );
        $at    = self::positions( $kept );
        $not   = self::positions( $asked );
        if ( $at !== $not ) {
            return sprintf( 'defaults at %s, not %s', $at, $not );
        }
        if ( $kept !== $asked ) {
            return 'a label or value differs';
        }
        $values = static function ( array $choices ): array {
            return array_map(
                static function ( $choice ) {
                    return is_array( $choice ) ? ( $choice['default'] ?? null ) : null;
                },
                array_values( $choices )
            );
        };
        return $values( $stored ) === $values( $sent ) ? null : 'a default is stored as other than "1"';
    }

    private static function listed( array $choices ): array {
        $list = array();
        foreach ( array_values( $choices ) as $index => $choice ) {
            $choice = is_array( $choice ) ? $choice : array();
            $list[] = array(
                'position' => $index + 1,
                'label'    => isset( $choice['label'] ) && is_scalar( $choice['label'] ) ? (string) $choice['label'] : '',
                'value'    => isset( $choice['value'] ) && is_scalar( $choice['value'] ) ? (string) $choice['value'] : '',
                'default'  => isset( $choice['default'] ),
            );
        }
        return $list;
    }

    private static function positions( array $listed ): string {
        $positions = array();
        foreach ( $listed as $choice ) {
            if ( $choice['default'] ) {
                $positions[] = $choice['position'];
            }
        }
        return array() === $positions ? 'none' : implode( ', ', $positions );
    }
}
