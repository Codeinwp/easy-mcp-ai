<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Wprm_Abilities extends Vendor_Abilities {

    const SETTINGS_CLASS = 'WPRM_Settings';

    const SETTINGS_OPTION = 'wprm_settings';

    const SETTINGS_FILTER = 'wprm_settings';

    const LIVE_SETTINGS = array(
        'abilities_exposure'  => 'read_write',
        'abilities_edit_live' => true,
    );

    const ACCESS_SETTING = 'features_abilities_access';

    const DEFAULT_ACCESS = 'edit_others_posts';

    const PREFIX = 'wp-recipe-maker/';

    const VENDOR = 'WP Recipe Maker';

    const SETTLED_IN = 16;

    public static function always_registered( string $slug ): bool {
        return 0 === strpos( $slug, self::PREFIX );
    }

    public static function capability_for( string $slug ): string {
        if ( ! is_callable( array( self::SETTINGS_CLASS, 'get' ) ) ) {
            return self::DEFAULT_ACCESS;
        }
        $capability = call_user_func( array( self::SETTINGS_CLASS, 'get' ), self::ACCESS_SETTING );
        return is_string( $capability ) && '' !== $capability ? $capability : 'do_not_allow';
    }

    public static function can_answer(): bool {
        return is_callable( array( self::SETTINGS_CLASS, 'get' ) ) && is_callable( array( self::SETTINGS_CLASS, 'reset_cache' ) );
    }

    public static function live_edit_reads_on(): bool {
        $get = array( self::SETTINGS_CLASS, 'get' );
        return self::LIVE_SETTINGS['abilities_exposure'] === call_user_func( $get, 'abilities_exposure' ) && (bool) call_user_func( $get, 'abilities_edit_live' );
    }

    public static function answer(): \Closure {
        $answer = static function ( $settings ): array {
            return array_merge( is_array( $settings ) ? $settings : array(), self::LIVE_SETTINGS );
        };
        \add_filter( self::SETTINGS_FILTER, $answer, PHP_INT_MAX );
        call_user_func( array( self::SETTINGS_CLASS, 'reset_cache' ) );
        return $answer;
    }

    public static function remove_answer( \Closure $answer ): void {
        \remove_filter( self::SETTINGS_FILTER, $answer, PHP_INT_MAX );
        call_user_func( array( self::SETTINGS_CLASS, 'reset_cache' ) );
    }

    protected static function ran_before_switches_dropped( string $slug ): bool {
        if ( ! in_array( $slug, Wprm_Replies::EDITS, true ) ) {
            return true;
        }
        if ( is_callable( array( self::SETTINGS_CLASS, 'get' ) ) ) {
            return self::live_edit_reads_on();
        }
        $settings = \get_option( self::SETTINGS_OPTION, array() );
        return is_array( $settings )
            && self::LIVE_SETTINGS['abilities_exposure'] === ( $settings['abilities_exposure'] ?? null )
            && ! empty( $settings['abilities_edit_live'] );
    }
}
