<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Sureforms_Abilities extends Vendor_Abilities {

    const REGISTRAR_CLASS = 'SRFM\\Inc\\Abilities\\Abilities_Registrar';

    const MASTER = 'srfm_abilities_api';

    const EDIT = 'srfm_abilities_api_edit';

    const DELETE = 'srfm_abilities_api_delete';

    const OFF = '';

    const GATES = array(
        'sureforms/list-forms'              => '',
        'sureforms/get-form'                => '',
        'sureforms/get-shortcode'           => '',
        'sureforms/get-form-stats'          => '',
        'sureforms/list-entries'            => '',
        'sureforms/get-entry'               => '',
        'sureforms/bulk-get-entries'        => '',
        'sureforms/get-global-settings'     => '',
        'sureforms/get-form-analytics'      => '',
        'sureforms/create-form'             => self::EDIT,
        'sureforms/update-form'             => self::EDIT,
        'sureforms/duplicate-form'          => self::EDIT,
        'sureforms/update-entry-status'     => self::EDIT,
        'sureforms/update-global-settings'  => self::EDIT,
        'sureforms/delete-form'             => self::DELETE,
        'sureforms/delete-entry'            => self::DELETE,
    );

    const CATEGORY = 'sureforms';

    const PREFIX = 'sureforms/';

    const VENDOR = 'SureForms';

    const CAPABILITY = 'manage_options';

    const SETTLED_IN = 5;

    public static function register_abilities( string $registrar = self::REGISTRAR_CLASS ): void {
        if ( ! self::active() || ! self::settled() || ! function_exists( 'wp_has_ability_category' ) ) {
            return;
        }
        if ( ! self::has_method( $registrar, 'get_instance', true ) || ! self::has_method( $registrar, 'register_abilities', false ) ) {
            return;
        }
        if ( ! wp_has_ability_category( self::CATEGORY ) || self::switches_read_on() ) {
            return;
        }
        self::run(
            static function () use ( $registrar ) {
                $instance = call_user_func( array( $registrar, 'get_instance' ) );
                if ( ! $instance instanceof $registrar ) {
                    throw new \RuntimeException( sprintf( '%s::get_instance() did not return its instance', $registrar ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- written to the error log only.
                }
                $answers = self::answer_switches( array( self::MASTER, self::EDIT, self::DELETE ) );
                try {
                    $instance->register_abilities();
                } finally {
                    self::stop_answering( $answers );
                }
            },
            $registrar . '::register_abilities()'
        );
    }

    public static function settled(): bool {
        return self::settled_pass() >= self::SETTLED_IN;
    }

    public static function gate_of( string $slug ): ?string {
        return self::GATES[ $slug ] ?? null;
    }

    public static function switches_read_on(): bool {
        return (bool) get_option( self::MASTER, false ) && (bool) get_option( self::EDIT, true ) && (bool) get_option( self::DELETE, true );
    }

    public static function answer_switches( array $on ): array {
        $answers = array();
        foreach ( array( self::MASTER, self::EDIT, self::DELETE ) as $switch ) {
            $value              = in_array( $switch, $on, true ) ? true : self::OFF;
            $answers[ $switch ] = static function () use ( $value ) {
                return $value;
            };
            add_filter( 'pre_option_' . $switch, $answers[ $switch ], PHP_INT_MAX );
        }
        return $answers;
    }

    public static function stop_answering( array $answers ): void {
        foreach ( $answers as $switch => $answer ) {
            remove_filter( 'pre_option_' . $switch, $answer, PHP_INT_MAX );
        }
    }

    public static function plugin_loaded(): bool {
        return class_exists( self::REGISTRAR_CLASS );
    }

    protected static function ran_before_switches_dropped( string $slug ): bool {
        if ( ! (bool) get_option( self::MASTER, false ) ) {
            return false;
        }
        $gate = self::gate_of( $slug );
        if ( null === $gate ) {
            return (bool) get_option( self::EDIT, true ) && (bool) get_option( self::DELETE, true );
        }
        return '' === $gate || (bool) get_option( $gate, true );
    }
}
