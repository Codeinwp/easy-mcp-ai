<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Suredonation_Abilities extends Vendor_Abilities {

    const RUNTIME_CLASS = 'SureDonation\\Inc\\Abilities\\Runtime';

    const OPTION = 'suredonation_options';

    const SETTINGS = 'ai_settings';

    const MASTER = 'enable_abilities';

    const UPDATES = 'allow_updates';

    const DELETE = 'allow_delete';

    const GATES = array(
        'suredonation/list-campaigns'              => '',
        'suredonation/get-campaign'                => '',
        'suredonation/create-campaign'             => self::UPDATES,
        'suredonation/update-campaign'             => self::UPDATES,
        'suredonation/delete-campaign'             => self::DELETE,
        'suredonation/duplicate-campaign'          => self::UPDATES,
        'suredonation/get-campaign-form-locations' => '',
        'suredonation/update-campaign-status'      => self::UPDATES,
        'suredonation/list-donations'              => '',
        'suredonation/get-donation'                => '',
        'suredonation/get-donation-notes'          => '',
        'suredonation/add-donation-note'           => self::UPDATES,
        'suredonation/update-donation-status'      => self::UPDATES,
        'suredonation/refund-donation'             => self::UPDATES,
        'suredonation/create-donation'             => self::UPDATES,
        'suredonation/delete-donation-note'        => self::DELETE,
        'suredonation/list-donors'                 => '',
        'suredonation/get-donor'                   => '',
        'suredonation/get-donor-by-email'          => '',
        'suredonation/get-top-donors'              => '',
        'suredonation/get-donor-donations'         => '',
        'suredonation/update-donor'                => self::UPDATES,
        'suredonation/list-forms'                  => '',
        'suredonation/get-form'                    => '',
        'suredonation/update-form'                 => self::UPDATES,
        'suredonation/duplicate-form'              => self::UPDATES,
        'suredonation/set-default-form'            => self::UPDATES,
        'suredonation/manage-form'                 => self::DELETE,
        'suredonation/get-donation-trends'         => '',
        'suredonation/get-dashboard-stats'         => '',
        'suredonation/get-recent-donations'        => '',
        'suredonation/get-top-campaigns'           => '',
        'suredonation/get-settings'                => '',
        'suredonation/get-payment-gateways'        => '',
    );

    const CATEGORY = 'suredonation';

    const PREFIX = 'suredonation/';

    const VENDOR = 'SureDonation';

    const CAPABILITY = 'manage_options';

    const SETTLED_IN = 11;

    private static $answering = 0;

    private static $stored_option = null;

    private static $reading_stored = false;

    public static function register_category( string $runtime = self::RUNTIME_CLASS ): void {
        if ( ! self::wanted( $runtime, 'register_categories' ) || ! function_exists( 'wp_has_ability_category' ) ) {
            return;
        }
        if ( wp_has_ability_category( self::CATEGORY ) || self::master_reads_on() ) {
            return;
        }
        self::call( $runtime, 'register_categories', array( self::MASTER ) );
    }

    public static function register_abilities( string $runtime = self::RUNTIME_CLASS ): void {
        if ( ! self::wanted( $runtime, 'register' ) || ! function_exists( 'wp_has_ability_category' ) ) {
            return;
        }
        if ( ! wp_has_ability_category( self::CATEGORY ) || self::switches_read_on() ) {
            return;
        }
        self::call( $runtime, 'register', array( self::MASTER, self::UPDATES, self::DELETE ) );
    }

    public static function settled(): bool {
        return self::settled_pass() >= self::SETTLED_IN;
    }

    public static function gate_of( string $slug ): ?string {
        return self::GATES[ $slug ] ?? null;
    }

    public static function switches_read_on(): bool {
        $settings = self::stored_switches();
        return ! empty( $settings[ self::MASTER ] ) && ! empty( $settings[ self::UPDATES ] ) && ! empty( $settings[ self::DELETE ] );
    }

    public static function answer_switches( array $on ): callable {
        if ( 0 === self::$answering ) {
            self::$stored_option = get_option( self::OPTION, null );
            add_filter( 'sanitize_option_' . self::OPTION, array( __CLASS__, 'keep_stored_switches' ), PHP_INT_MAX );
        }
        ++self::$answering;
        $answer = static function ( $value ) use ( $on ) {
            if ( self::$reading_stored ) {
                return $value;
            }
            $options  = is_array( $value ) ? $value : array();
            $settings = isset( $options[ self::SETTINGS ] ) && is_array( $options[ self::SETTINGS ] ) ? $options[ self::SETTINGS ] : array();
            foreach ( array( self::MASTER, self::UPDATES, self::DELETE ) as $switch ) {
                $settings[ $switch ] = in_array( $switch, $on, true );
            }
            $options[ self::SETTINGS ] = $settings;
            return $options;
        };
        add_filter( 'option_' . self::OPTION, $answer, PHP_INT_MAX );
        add_filter( 'default_option_' . self::OPTION, $answer, PHP_INT_MAX );
        return $answer;
    }

    public static function stop_answering( callable $answer ): void {
        remove_filter( 'option_' . self::OPTION, $answer, PHP_INT_MAX );
        remove_filter( 'default_option_' . self::OPTION, $answer, PHP_INT_MAX );
        self::$answering = max( 0, self::$answering - 1 );
        if ( 0 === self::$answering ) {
            remove_filter( 'sanitize_option_' . self::OPTION, array( __CLASS__, 'keep_stored_switches' ), PHP_INT_MAX );
            self::$stored_option = null;
        }
    }

    public static function keep_stored_switches( $value ) {
        if ( ! is_array( $value ) || ! is_array( $value[ self::SETTINGS ] ?? null ) ) {
            return $value;
        }
        $now    = self::read_stored_option();
        $had    = is_array( $now ) && array_key_exists( self::SETTINGS, $now );
        $stored = $had ? $now[ self::SETTINGS ] : null;
        if ( $had && ! is_array( $stored ) ) {
            $value[ self::SETTINGS ] = $stored;
            return $value;
        }
        $settings = $value[ self::SETTINGS ];
        foreach ( array( self::MASTER, self::UPDATES, self::DELETE ) as $switch ) {
            if ( is_array( $stored ) && array_key_exists( $switch, $stored ) ) {
                $settings[ $switch ] = $stored[ $switch ];
            } else {
                unset( $settings[ $switch ] );
            }
        }
        if ( ! $had && array() === $settings ) {
            unset( $value[ self::SETTINGS ] );
        } else {
            $value[ self::SETTINGS ] = $settings;
        }
        return $value;
    }

    private static function read_stored_option() {
        self::$reading_stored = true;
        try {
            return \Easy_MCP_AI\Config::read_uncached( self::OPTION );
        } finally {
            self::$reading_stored = false;
        }
    }

    public static function plugin_loaded(): bool {
        return class_exists( self::RUNTIME_CLASS );
    }

    protected static function ran_before_switches_dropped( string $slug ): bool {
        $settings = self::stored_switches();
        if ( empty( $settings[ self::MASTER ] ) ) {
            return false;
        }
        $gate = self::gate_of( $slug );
        if ( null === $gate ) {
            return ! empty( $settings[ self::UPDATES ] ) && ! empty( $settings[ self::DELETE ] );
        }
        return '' === $gate || ! empty( $settings[ $gate ] );
    }

    private static function master_reads_on(): bool {
        return ! empty( self::stored_switches()[ self::MASTER ] );
    }

    private static function stored_switches(): array {
        $options = self::$answering > 0 ? self::$stored_option : get_option( self::OPTION, array() );
        return is_array( $options ) && isset( $options[ self::SETTINGS ] ) && is_array( $options[ self::SETTINGS ] ) ? $options[ self::SETTINGS ] : array();
    }

    private static function wanted( string $runtime, string $method ): bool {
        if ( ! self::active() || ! self::settled() || ! self::has_method( $runtime, $method, false ) ) {
            return false;
        }
        $constructor = ( new \ReflectionClass( $runtime ) )->getConstructor();
        return null === $constructor || ( $constructor->isPublic() && 0 === $constructor->getNumberOfRequiredParameters() );
    }

    private static function call( string $runtime, string $method, array $on ): void {
        self::run(
            static function () use ( $runtime, $method, $on ) {
                $answer = self::answer_switches( $on );
                try {
                    ( new $runtime() )->$method();
                } finally {
                    self::stop_answering( $answer );
                }
            },
            $runtime . '::' . $method . '()'
        );
    }
}
