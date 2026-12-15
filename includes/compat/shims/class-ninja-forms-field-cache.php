<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Compat_Shim;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Ninja_Forms_Field_Cache extends Compat_Shim {

    const ABILITIES = array(
        'ninjaforms/update-field'   => 'field_id',
        'ninjaforms/remove-field'   => 'field_id',
        'ninjaforms/reorder-fields' => 'field_order',
    );

    const HOOK = 'wp_before_execute_ability';

    const HELPER = 'WPN_Helper';

    const CLEAR = 'delete_nf_cache';

    private $helper;

    private $parents;

    private $open = array();

    public function __construct( string $helper = self::HELPER, ?callable $parents = null ) {
        $this->helper  = $helper;
        $this->parents = $parents ?? \Closure::fromCallable( array( self::class, 'stored_parents' ) );
    }

    public function id(): string {
        return 'ninja-forms-field-cache';
    }

    public function applies_to( $tool ): bool {
        return is_object( $tool ) && method_exists( $tool, 'get_ability' ) && isset( self::ABILITIES[ (string) $tool->get_ability() ] );
    }

    public function is_needed(): bool {
        return class_exists( $this->helper ) && method_exists( $this->helper, self::CLEAR );
    }

    public function enter( array $arguments = array(), $tool = null ): ?\stdClass {
        if ( ! $this->applies_to( $tool ) ) {
            return null;
        }
        $state           = new \stdClass();
        $state->ability  = (string) $tool->get_ability();
        $state->forms    = array();
        $state->listener = function ( $name, $input = null ) use ( $state ): void {
            if ( $name === $state->ability && is_array( $input ) && end( $this->open ) === $state ) {
                $state->forms = array_merge( $state->forms, $this->forms_touched( $state->ability, $input ) );
            }
        };
        $this->open[] = $state;
        add_action( self::HOOK, $state->listener, PHP_INT_MAX, 2 );
        return $state;
    }

    public function leave( $state = null ): void {
        if ( ! $state instanceof \stdClass || ! isset( $state->listener ) ) {
            return;
        }
        remove_action( self::HOOK, $state->listener, PHP_INT_MAX );
        $this->open = array_values( array_filter( $this->open, static function ( \stdClass $open ) use ( $state ): bool {
            return $open !== $state;
        } ) );
        if ( ! $this->is_needed() ) {
            return;
        }
        $helper = $this->helper;
        foreach ( array_unique( $state->forms ) as $form ) {
            $helper::delete_nf_cache( $form );
        }
    }

    private function forms_touched( string $ability, array $input ): array {
        $forms = array();
        $form  = self::ninja_id( $input['form_id'] ?? 0 );
        if ( $form > 0 ) {
            $forms[] = $form;
        }
        $named  = $input[ self::ABILITIES[ $ability ] ] ?? null;
        $fields = is_array( $named ) ? array_keys( $named ) : array( $named );
        $fields = array_values( array_filter( array_map( array( self::class, 'ninja_id' ), $fields ) ) );
        if ( array() !== $fields ) {
            $forms = array_merge( $forms, call_user_func( $this->parents, $fields ) );
        }
        return $forms;
    }

    private static function ninja_id( $value ): int {
        $id = is_scalar( $value ) ? (int) $value : 0;
        return PHP_INT_MIN === $id ? 0 : abs( $id );
    }

    private static function stored_parents( array $fields ): array {
        global $wpdb;
        $placeholders = implode( ', ', array_fill( 0, count( $fields ), '%d' ) );
        $parents = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT parent_id FROM {$wpdb->prefix}nf3_fields WHERE id IN ( {$placeholders} )", $fields ) );
        return array_values( array_filter( array_map( 'intval', (array) $parents ) ) );
    }
}
