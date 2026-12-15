<?php

namespace Easy_MCP_AI\Builders\Addons;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Piotnet_Addons {

    const ID = 'piotnet-addons';

    const LABEL = 'Piotnet Addons for Elementor';

    const PLUGIN = '\\Piotnet_Addons_For_Elementor';

    const OPTION_PREFIX = 'pafe-features-';

    const WIDGET_PREFIX = 'pafe-';

    const ON  = '1';
    const OFF = '';

    const LOCK = 'easy_mcp_ai_piotnet_addons_lock';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;

    public static function is_active(): bool {
        return ( new \Easy_MCP_AI\Builders\Elementor_Adapter() )->is_present()
            && defined( 'PAFE_VERSION' )
            && defined( 'PAFE_FEATURES_FREE' )
            && is_callable( array( self::PLUGIN, 'instance' ) )
            && false !== has_action( 'elementor/controls/controls_registered', array( call_user_func( array( self::PLUGIN, 'instance' ) ), 'init_controls' ) )
            && array() !== self::keys();
    }

    public static function version(): string {
        return defined( 'PAFE_VERSION' ) ? (string) PAFE_VERSION : '';
    }

    public static function keys(): array {
        $features = defined( 'PAFE_FEATURES_FREE' ) ? json_decode( (string) PAFE_FEATURES_FREE, true ) : null;
        $keys     = array();
        foreach ( is_array( $features ) ? $features : array() as $feature ) {
            $option = is_array( $feature ) && is_string( $feature['option'] ?? null ) ? $feature['option'] : '';
            if ( 0 !== strpos( $option, self::OPTION_PREFIX ) || ! empty( $feature['pro'] ) ) {
                continue;
            }
            $keys[ substr( $option, strlen( self::OPTION_PREFIX ) ) ] = empty( $feature['widget'] ) ? 'extension' : 'widget';
        }
        return $keys;
    }

    public static function is_on( string $key ): bool {
        $value = get_option( self::OPTION_PREFIX . $key, 2 );
        // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual, WordPress.PHP.StrictComparisons.LooseComparison -- as Piotnet compares it.
        return 2 == $value || 1 == $value;
    }

    public static function widget_name( string $key ): string {
        return self::WIDGET_PREFIX . $key;
    }

    public static function modules(): array {
        return Elementor_Addon_Packs::modules_of( self::class );
    }

    public static function always_on(): array {
        return array();
    }

    public static function locked(): array {
        return array();
    }

    public static function elementor_out_of_step( string $key, bool $on ): bool {
        return false;
    }

    public static function under_lock( callable $run ) {
        return Addon_Lock::run(
            self::LOCK,
            self::LOCK_TTL,
            self::LOCK_WAIT,
            static function () use ( $run ) {
                Stored_Option::forget(
                    array_map(
                        static function ( string $key ): string {
                            return self::OPTION_PREFIX . $key;
                        },
                        array_keys( self::keys() )
                    )
                );
                return $run();
            }
        );
    }

    public static function write( array $changes ): void {
        Addon_Lock::keep( self::LOCK, self::LOCK_TTL, 'nothing was changed' );
        foreach ( $changes as $key => $on ) {
            update_option( self::OPTION_PREFIX . $key, $on ? self::ON : self::OFF );
        }
    }

    public static function templates_refusal(): ?string {
        return 'Piotnet Addons keeps no templates of its own: its template shortcode shows Elementor\'s own templates.';
    }

    public static function templates(): array {
        return array();
    }
}
