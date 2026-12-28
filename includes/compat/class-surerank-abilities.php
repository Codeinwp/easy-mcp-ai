<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Surerank_Abilities extends Vendor_Abilities {

    const REGISTRAR_CLASS = 'SureRank\\Inc\\Abilities\\Abilities_Registrar';

    const SETTINGS_OPTION = 'surerank_settings';

    const ENABLED_FILTER = 'surerank_abilities_api_enabled';

    const PREFIX = 'surerank/';

    const VENDOR = 'SureRank';

    const CAPABILITY = 'manage_options';

    const SETTLED_IN = 12;

    private static $answer = null;

    public static function answer_enabled( string $registrar = self::REGISTRAR_CLASS ): void {
        if ( null !== self::$answer || ! self::active() || ! self::settled() || ! self::has_method( $registrar, 'register_abilities', false ) ) {
            return;
        }
        self::$answer = self::answer();
    }

    public static function stop_answering(): void {
        if ( null === self::$answer ) {
            return;
        }
        self::remove_answer( self::$answer );
        self::$answer = null;
    }

    public static function answer(): \Closure {
        $answer = static function (): bool {
            return true;
        };
        \add_filter( self::ENABLED_FILTER, $answer, PHP_INT_MAX );
        return $answer;
    }

    public static function remove_answer( \Closure $answer ): void {
        \remove_filter( self::ENABLED_FILTER, $answer, PHP_INT_MAX );
    }

    public static function switch_reads_on(): bool {
        return (bool) \apply_filters( self::ENABLED_FILTER, true );
    }

    public static function plugin_loaded(): bool {
        return class_exists( self::REGISTRAR_CLASS );
    }

    protected static function ran_before_switches_dropped( string $slug ): bool {
        unset( $slug );
        $stored = \get_option( self::SETTINGS_OPTION, array() );
        return is_array( $stored ) && ! empty( $stored['enable_mcp'] );
    }
}
