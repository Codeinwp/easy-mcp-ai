<?php

namespace Easy_MCP_AI\Tools\WPForms;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Field_Panel {

    const ENTRY_PREVIEW = 'entry-preview';

    const PAYMENT_GROUP = 'payment';

    const STANDARD_GROUP = 'standard';

    const INPUT_KINDS = array(
        'number'   => 'number',
        'checkbox' => 'boolean',
        'radio'    => 'one_of',
        'hidden'   => 'fixed',
    );

    public static function types(): array {
        $types = array();
        foreach ( (array) \apply_filters( 'wpforms_builder_fields_buttons', array() ) as $group => $section ) {
            $fields = is_array( $section ) && isset( $section['fields'] ) && is_array( $section['fields'] ) ? $section['fields'] : array();
            foreach ( $fields as $field ) {
                if ( isset( $field['type'], $field['name'] ) && is_string( $field['type'] ) && is_scalar( $field['name'] ) ) {
                    $types[ $field['type'] ] = array(
                        'name'  => (string) $field['name'],
                        'group' => (string) $group,
                    );
                }
            }
        }
        return $types;
    }

    public static function addable_types(): array {
        $names    = array();
        $unlocked = ! self::licence_missing();
        foreach ( self::types() as $type => $offered ) {
            if ( null === self::builder_only( $type, $offered['group'] ) && ( $unlocked || self::STANDARD_GROUP === $offered['group'] ) ) {
                $names[ $type ] = $offered['name'];
            }
        }
        return $names;
    }

    private static function licence_missing(): bool {
        if ( ! \wpforms()->is_pro() ) {
            return false;
        }
        $licence = (array) get_option( 'wpforms_license', array() );
        return '' === (string) \wpforms_get_license_key()
            || empty( $licence['type'] )
            || ! empty( $licence['is_expired'] )
            || ! empty( $licence['is_disabled'] )
            || ! empty( $licence['is_invalid'] );
    }

    public static function require_addable( string $type ): string {
        $name    = self::require_type( $type );
        $addable = self::addable_types();
        if ( ! isset( $addable[ $type ] ) ) {
            throw new \Easy_MCP_AI\MCP\Detailed_Tool_Error( sprintf( 'WPForms adds a new %s field only with an active WPForms Pro license, and this site has none. %s', $type, WPForms_Store::NOTHING_CHANGED ), 'Enter the license key under WPForms › Settings › General. The types WPForms adds without it: ' . implode( ', ', array_keys( $addable ) ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $name;
    }

    public static function require_type( string $type ): string {
        $types   = self::types();
        $refusal = self::builder_only( $type, $types[ $type ]['group'] ?? '' );
        if ( null !== $refusal ) {
            throw new \InvalidArgumentException( $refusal . ' ' . WPForms_Store::NOTHING_CHANGED ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( isset( $types[ $type ] ) ) {
            return $types[ $type ]['name'];
        }
        $details = 'The types WPForms offers here: ' . implode( ', ', array_keys( self::addable_types() ) ) . '.';
        if ( 'date-time' === $type && isset( $types['text'] ) && isset( self::read( self::fresh( 'text', '', 0 ) )['controls']['input_mask'] ) ) {
            $details .= ' A Date / Time field comes with WPForms Pro. For a date here, use a text field with settings { "input_mask": "date:mm/dd/yyyy" }, which has the visitor type a date in that form.';
        }
        throw new \Easy_MCP_AI\MCP\Detailed_Tool_Error( sprintf( 'WPForms does not offer a field of type "%s" on this site. %s', mb_substr( $type, 0, 40 ), WPForms_Store::NOTHING_CHANGED ), $details ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function builder_only( string $type, string $group ): ?string {
        if ( in_array( $type, WPForms_Store::STRUCTURE_TYPES, true ) ) {
            return sprintf( 'A %s field lays out the form\'s other fields. Add and change it in the WPForms builder.', $type );
        }
        if ( self::ENTRY_PREVIEW === $type ) {
            return 'An entry-preview field stands between two page breaks. Add and change it in the WPForms builder.';
        }
        if ( self::PAYMENT_GROUP === $group ) {
            return sprintf( 'A %s field decides what a visitor is charged. Add and change it in the WPForms builder.', $type );
        }
        return null;
    }

    public static function new_field( string $type, string $name, int $id ): array {
        return self::as_saved( self::fresh( $type, $name, $id ) );
    }

    public static function as_saved( array $field ): array {
        return array(
            'id'   => $field['id'],
            'type' => $field['type'],
        ) + self::read( $field )['values'];
    }

    private static function fresh( string $type, string $name, int $id ): array {
        $field = (array) \apply_filters(
            'wpforms_field_new_default',
            array(
                'id'          => (string) $id,
                'type'        => $type,
                'label'       => $name,
                'description' => '',
            )
        );
        if ( '' !== (string) \apply_filters( 'wpforms_field_new_required', '', $field ) ) {
            $field['required'] = '1';
        }
        return $field;
    }

    public static function read( array $field ): array {
        $html  = self::html( $field );
        $panel = array(
            'controls'       => array(),
            'choice_default' => null,
            'choices'        => false,
            'values'         => array(),
        );
        foreach ( self::inputs( $html ) as $input ) {
            $path = self::path( $input->getAttribute( 'name' ), (string) $field['id'] );
            if ( null === $path ) {
                continue;
            }
            $control = self::control( $input );
            $setting = $path[0];
            if ( 1 === count( $path ) ) {
                $panel['controls'][ $setting ] = self::joined( $panel['controls'][ $setting ] ?? null, $control );
            } elseif ( 'choices' !== $setting ) {
                $panel['controls'][ $setting ] = array_merge( $control, array( 'kind' => 'fixed' ) );
            } elseif ( 3 === count( $path ) && 'label' === $path[2] ) {
                $panel['choices'] = true;
            } elseif ( 3 === count( $path ) && 'default' === $path[2] && in_array( $control['kind'], array( 'boolean', 'one_of' ), true ) ) {
                $panel['choice_default'] = $control['kind'];
            }
            $submits = ! $input->hasAttribute( 'disabled' ) && ( ! in_array( $input->getAttribute( 'type' ), array( 'checkbox', 'radio' ), true ) || $control['checked'] );
            if ( $submits && ! $input->hasAttribute( 'multiple' ) ) {
                $panel['values'] = self::put( $panel['values'], $path, $control['value'] );
            }
        }
        if ( array() === $panel['controls'] ) {
            throw new \RuntimeException( sprintf( 'WPForms shows no settings for a %s field on this request. Change it in the WPForms builder. %s', (string) $field['type'], WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $panel;
    }

    private static function html( array $field ): string {
        if ( ! class_exists( '\\DOMDocument' ) ) {
            throw new \RuntimeException( 'This server\'s PHP has no DOM extension, which reading WPForms\' field settings needs. ' . WPForms_Store::NOTHING_CHANGED );
        }
        $functions = defined( 'WPFORMS_PLUGIN_DIR' ) ? (string) constant( 'WPFORMS_PLUGIN_DIR' ) . 'includes/admin/builder/functions.php' : '';
        if ( ! function_exists( 'wpforms_panel_field' ) && '' !== $functions && is_readable( $functions ) ) {
            require_once $functions;
        }
        if ( ! function_exists( 'get_editable_roles' ) && is_readable( ABSPATH . 'wp-admin/includes/user.php' ) ) {
            require_once ABSPATH . 'wp-admin/includes/user.php';
        }
        $level = ob_get_level();
        ob_start();
        try {
            \do_action( 'wpforms_builder_fields_options_' . $field['type'], $field );
            return (string) ob_get_clean();
        } catch ( \Throwable $e ) {
            throw new \RuntimeException( sprintf( 'WPForms could not show the settings of a %s field on this request. Change it in the WPForms builder. %s', (string) $field['type'], WPForms_Store::NOTHING_CHANGED ), 0, $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        } finally {
            while ( ob_get_level() > $level ) {
                ob_end_clean();
            }
        }
    }

    private static function inputs( string $html ): array {
        $document = new \DOMDocument();
        $errors   = libxml_use_internal_errors( true );
        $document->loadHTML( '<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_NONET );
        libxml_clear_errors();
        libxml_use_internal_errors( $errors );
        $inputs = array();
        foreach ( ( new \DOMXPath( $document ) )->query( '//input[@name]|//select[@name]|//textarea[@name]' ) as $input ) {
            if ( $input instanceof \DOMElement ) {
                $inputs[] = $input;
            }
        }
        return $inputs;
    }

    private static function path( string $name, string $field_id ): ?array {
        $start = 'fields[' . $field_id . ']';
        if ( 0 !== strpos( $name, $start ) || ! preg_match( '/^(?:\[[^\[\]]+\])+\z/', substr( $name, strlen( $start ) ), $match ) ) {
            return null;
        }
        return explode( '][', substr( $match[0], 1, -1 ) );
    }

    private static function control( \DOMElement $input ): array {
        $control = array(
            'kind'    => 'text',
            'value'   => $input->getAttribute( 'value' ),
            'checked' => $input->hasAttribute( 'checked' ),
            'options' => array(),
            'min'     => $input->getAttribute( 'min' ),
            'max'     => $input->getAttribute( 'max' ),
            'step'    => $input->getAttribute( 'step' ),
        );
        if ( 'textarea' === $input->nodeName ) {
            $control['kind']  = 'multiline';
            $control['value'] = $input->textContent;
        } elseif ( 'select' === $input->nodeName ) {
            $control['kind'] = 'one_of';
            $selected        = null;
            foreach ( $input->getElementsByTagName( 'option' ) as $option ) {
                $value                = $option->hasAttribute( 'value' ) ? $option->getAttribute( 'value' ) : $option->textContent;
                $control['options'][] = $value;
                $selected             = $option->hasAttribute( 'selected' ) ? $value : $selected;
            }
            $control['value'] = $selected ?? $control['options'][0] ?? '';
        } else {
            $control['kind'] = self::INPUT_KINDS[ $input->getAttribute( 'type' ) ] ?? 'text';
            if ( 'one_of' === $control['kind'] ) {
                $control['options'] = array( $control['value'] );
            }
        }
        if ( $input->hasAttribute( 'disabled' ) || $input->hasAttribute( 'multiple' ) ) {
            $control['kind'] = 'fixed';
        }
        return $control;
    }

    private static function joined( ?array $before, array $control ): array {
        if ( null === $before || 'one_of' !== $control['kind'] || 'one_of' !== $before['kind'] ) {
            return $control;
        }
        $chosen            = $control['checked'] ? $control : $before;
        $chosen['options'] = array_merge( $before['options'], $control['options'] );
        return $chosen;
    }

    private static function put( array $values, array $path, string $value ): array {
        $key = array_shift( $path );
        if ( array() === $path ) {
            $values[ $key ] = $value;
            return $values;
        }
        $values[ $key ] = self::put( isset( $values[ $key ] ) && is_array( $values[ $key ] ) ? $values[ $key ] : array(), $path, $value );
        return $values;
    }
}
