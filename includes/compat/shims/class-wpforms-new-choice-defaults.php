<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Compat_Shim;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Wpforms_New_Choice_Defaults extends Compat_Shim {

    const ABILITIES = array( 'wpforms/add-field', 'wpforms/create-form' );

    const HOOK = 'wpforms_field_new_default';

    public function id(): string {
        return 'wpforms-new-choice-defaults';
    }

    public function applies_to( $tool ): bool {
        return is_object( $tool ) && method_exists( $tool, 'get_ability' ) && in_array( (string) $tool->get_ability(), self::ABILITIES, true );
    }

    public function is_needed(): bool {
        return function_exists( 'wpforms' );
    }

    public function enter( array $arguments = array(), $tool = null ): ?\stdClass {
        $state         = new \stdClass();
        $state->filter = static function ( $field ) {
            return self::without_empty_defaults( $field );
        };
        \add_filter( self::HOOK, $state->filter, PHP_INT_MAX );
        return $state;
    }

    public function leave( $state = null ): void {
        if ( $state instanceof \stdClass && isset( $state->filter ) ) {
            \remove_filter( self::HOOK, $state->filter, PHP_INT_MAX );
        }
    }

    private static function without_empty_defaults( $field ) {
        if ( ! is_array( $field ) || ! isset( $field['choices'] ) || ! is_array( $field['choices'] ) ) {
            return $field;
        }
        foreach ( $field['choices'] as $key => $choice ) {
            if ( is_array( $choice ) && empty( $choice['default'] ) ) {
                unset( $field['choices'][ $key ]['default'] );
            }
        }
        return $field;
    }
}
