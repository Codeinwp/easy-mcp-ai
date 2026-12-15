<?php

namespace Easy_MCP_AI\Builders\Addons;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Premium_Addons {

    const ID = 'premium-addons';

    const LABEL = 'Premium Addons for Elementor';

    const OPTION = 'pa_save_settings';

    const AI_ABILITIES = 'premium-ai-abilities';

    const MINI_CART_TEMPLATE = 'pa_mc_temp';

    const MINI_CART = 'mini-cart';

    const SVG_PREFIX = 'svg_';

    const LOCK = 'easy_mcp_ai_premium_addons_lock';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;
    const HELPER = '\\PremiumAddons\\Admin\\Includes\\Admin_Helper';

    const FUNCTIONS = '\\PremiumAddons\\Includes\\Helper_Functions';

    const CACHE_KEY   = 'pa_elements';
    const CACHE_GROUP = 'premium_addons';

    public static function is_active(): bool {
        if ( ! ( new \Easy_MCP_AI\Builders\Elementor_Adapter() )->is_present()
            || ! defined( 'PREMIUM_ADDONS_VERSION' )
            || ! is_callable( array( self::HELPER, 'get_enabled_elements' ) )
            || ! is_callable( array( self::HELPER, 'update_elements_settings' ) )
            || ! is_callable( array( self::HELPER, 'get_elements_list' ) )
            || ! is_callable( array( self::HELPER, 'get_elements_keys' ) ) ) {
            return false;
        }
        $keys = call_user_func( array( self::HELPER, 'get_elements_keys' ) );
        return is_array( $keys ) && array() !== $keys;
    }

    public static function version(): string {
        return defined( 'PREMIUM_ADDONS_VERSION' ) ? (string) PREMIUM_ADDONS_VERSION : '';
    }

    public static function keys(): array {
        $stored   = self::enabled();
        $elements = self::elements();
        $keys     = array();
        foreach ( (array) call_user_func( array( self::HELPER, 'get_elements_keys' ) ) as $entry ) {
            $key     = is_array( $entry ) && isset( $entry['key'] ) ? (string) $entry['key'] : '';
            $element = $elements[ $key ] ?? null;
            if ( '' === $key || null === $element || ! array_key_exists( $key, $stored ) || ( isset( $element['is_pro'] ) && ! self::pro_runs() ) ) {
                continue;
            }
            $keys[ $key ] = isset( $element['name'] ) ? 'widget' : 'extension';
            if ( isset( $element['draw_svg'] ) && array_key_exists( self::SVG_PREFIX . $key, $stored ) ) {
                $keys[ self::SVG_PREFIX . $key ] = 'extension';
            }
            if ( self::MINI_CART === $key && array_key_exists( self::MINI_CART_TEMPLATE, $stored ) ) {
                $keys[ self::MINI_CART_TEMPLATE ] = 'extension';
            }
        }
        return $keys;
    }

    public static function is_on( string $key ): bool {
        return true === ( self::enabled()[ $key ] ?? false );
    }

    public static function widget_name( string $key ): string {
        return (string) ( self::elements()[ $key ]['name'] ?? $key );
    }

    public static function modules(): array {
        return Elementor_Addon_Packs::modules_of( self::class );
    }

    public static function always_on(): array {
        return array();
    }

    public static function locked(): array {
        return array(
            self::AI_ABILITIES => 'it is left to Premium Addons\' own settings screen, since switching it on also runs Premium Addons\' own MCP server, sign-in and upload routes',
        );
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
                self::forget_cached();
                self::require_readable();
                return $run();
            }
        );
    }

    public static function write( array $changes ): void {
        Addon_Lock::keep( self::LOCK, self::LOCK_TTL, 'nothing was changed' );
        self::forget_cached();
        self::require_readable();
        $result  = (array) call_user_func( array( self::HELPER, 'update_elements_settings' ), $changes );
        $unknown = array_values( array_map( 'strval', (array) ( $result['unknown'] ?? array() ) ) );
        if ( array() !== $unknown ) {
            throw Detailed_Runtime_Error::fitted( sprintf( '%s did not take %s as its switches, so %s not saved.', self::LABEL, implode( ', ', $unknown ), 1 === count( $unknown ) ? 'it was' : 'they were' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function templates_refusal(): ?string {
        return 'Premium Addons keeps no templates of its own: its template library adds them to Elementor\'s own templates.';
    }

    public static function templates(): array {
        return array();
    }

    private static function enabled(): array {
        $enabled = call_user_func( array( self::HELPER, 'get_enabled_elements' ) );
        return is_array( $enabled ) ? $enabled : array();
    }

    private static function elements(): array {
        $elements = array();
        foreach ( (array) call_user_func( array( self::HELPER, 'get_elements_list' ) ) as $category ) {
            foreach ( (array) ( is_array( $category ) ? ( $category['elements'] ?? array() ) : array() ) as $element ) {
                if ( is_array( $element ) && isset( $element['key'] ) && ! isset( $elements[ (string) $element['key'] ] ) ) {
                    $elements[ (string) $element['key'] ] = $element;
                }
            }
        }
        return $elements;
    }

    private static function pro_runs(): bool {
        return is_callable( array( self::FUNCTIONS, 'check_papro_version' ) ) && (bool) call_user_func( array( self::FUNCTIONS, 'check_papro_version' ) );
    }

    private static function require_readable(): void {
        if ( is_array( get_option( self::OPTION, null ) ) ) {
            return;
        }
        Stored_Option::require_absent(
            self::OPTION,
            sprintf( '%s\'s stored switches could not be read as a list, so nothing was changed: it would save over every switch, as off where the stored value is not a list, or as its defaults where the read failed. Call again; if it is refused again, save its Elements screen once.', self::LABEL )
        );
    }

    private static function forget_cached(): void {
        Stored_Option::forget( array( self::OPTION ) );
        wp_cache_delete( self::CACHE_KEY, self::CACHE_GROUP );
        if ( property_exists( ltrim( self::HELPER, '\\' ), 'enabled_elements' ) ) {
            $helper                   = ltrim( self::HELPER, '\\' );
            $helper::$enabled_elements = null;
        }
    }
}
