<?php

namespace Easy_MCP_AI\Builders\Addons;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Powerpack {

    const ID = 'powerpack';

    const LABEL = 'PowerPack Lite for Elementor';

    const WIDGETS = 'pp_elementor_modules';

    const EXTENSIONS = 'pp_elementor_extensions';

    const NONE_SELECTED = 'disabled';

    const REGISTRY = '\\PowerpackElementsLite\\Classes\\PP_Settings_Registry';

    const SITE_BUILDER = '\\PowerpackElementsLite\\Classes\\PP_Site_Builder_REST';

    const LOCK = 'easy_mcp_ai_powerpack_lock';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;

    public static function is_active(): bool {
        if ( ! ( new \Easy_MCP_AI\Builders\Elementor_Adapter() )->is_present() || ! defined( 'POWERPACK_ELEMENTS_LITE_VER' ) ) {
            return false;
        }
        foreach ( array( 'powerpack_elements_lite_get_modules', 'powerpack_elements_lite_get_extensions', 'powerpack_elements_lite_get_enabled_modules_lookup', 'powerpack_elements_lite_get_enabled_extensions', 'powerpack_elements_lite_get_legacy_module_names' ) as $function ) {
            if ( ! function_exists( $function ) ) {
                return false;
            }
        }
        return is_callable( array( self::REGISTRY, 'apply' ) ) && is_callable( array( self::REGISTRY, 'read' ) ) && array() !== self::keys();
    }

    public static function version(): string {
        return defined( 'POWERPACK_ELEMENTS_LITE_VER' ) ? (string) POWERPACK_ELEMENTS_LITE_VER : '';
    }

    public static function keys(): array {
        $keys = array();
        foreach ( array_keys( (array) powerpack_elements_lite_get_modules() ) as $name ) {
            $keys[ (string) $name ] = 'widget';
        }
        foreach ( array_keys( (array) powerpack_elements_lite_get_extensions() ) as $name ) {
            if ( ! isset( $keys[ (string) $name ] ) ) {
                $keys[ (string) $name ] = 'extension';
            }
        }
        return $keys;
    }

    public static function is_on( string $key ): bool {
        $kind = self::keys()[ $key ] ?? null;
        if ( 'widget' === $kind ) {
            return isset( powerpack_elements_lite_get_enabled_modules_lookup()[ $key ] );
        }
        return 'extension' === $kind && in_array( $key, (array) powerpack_elements_lite_get_enabled_extensions(), true );
    }

    public static function widget_name( string $key ): string {
        return $key;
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
                self::read_fresh();
                return $run();
            }
        );
    }

    private static function read_fresh(): void {
        Stored_Option::forget( array( self::WIDGETS, self::EXTENSIONS ) );
        powerpack_elements_lite_get_enabled_modules_lookup( true );
        foreach ( array( self::WIDGETS, self::EXTENSIONS ) as $setting ) {
            $stored = get_option( $setting, null );
            if ( ! is_array( $stored ) && self::NONE_SELECTED !== $stored ) {
                Stored_Option::require_absent( $setting, sprintf( '%s\'s stored %s could not be read as a list, so nothing was changed: PowerPack reads them as %s, and its save would store that over every switch this call does not name. Call again; if it is refused again, save that tab of its settings screen once.', self::LABEL, self::WIDGETS === $setting ? 'widgets' : 'extensions', self::WIDGETS === $setting ? 'its default widgets' : 'none switched on' ) );
            }
        }
    }

    public static function write( array $changes ): void {
        Addon_Lock::keep( self::LOCK, self::LOCK_TTL, 'nothing was saved' );
        self::read_fresh();
        $keys    = self::keys();
        $payload = array();
        foreach ( array( self::WIDGETS => 'widget', self::EXTENSIONS => 'extension' ) as $setting => $kind ) {
            $sent = array_filter(
                $changes,
                static function ( $key ) use ( $keys, $kind ) {
                    return $kind === $keys[ $key ];
                },
                ARRAY_FILTER_USE_KEY
            );
            if ( array() !== $sent ) {
                $payload[ $setting ] = self::switched( self::stored( $setting ), $sent );
            }
        }
        $result  = (array) call_user_func( array( self::REGISTRY, 'apply' ), $payload );
        $missing = array_diff( array_keys( $payload ), (array) ( $result['written'] ?? array() ) );
        if ( array() !== $missing ) {
            throw Detailed_Runtime_Error::fitted( sprintf( '%s did not save %s (%s), so it was not changed.', self::LABEL, implode( ' or ', $missing ), wp_json_encode( $result['skipped'] ?? array() ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function templates_refusal(): ?string {
        if ( ! is_callable( array( self::SITE_BUILDER, 'can_manage' ) ) || ! is_callable( array( self::SITE_BUILDER, 'get_templates' ) ) ) {
            return 'PowerPack\'s Site Builder is not running on this site.';
        }
        $allowed = call_user_func( array( self::SITE_BUILDER, 'can_manage' ) );
        return true === $allowed ? null : 'PowerPack lets only accounts that may edit its Site Builder templates (edit_theme_options) list them.';
    }

    public static function templates(): array {
        $response = call_user_func( array( self::SITE_BUILDER, 'get_templates' ) );
        $data     = $response instanceof \WP_REST_Response ? $response->get_data() : array();
        return is_array( $data ) && isset( $data['templates'] ) && is_array( $data['templates'] ) ? array_values( $data['templates'] ) : array();
    }

    private static function stored( string $setting ): array {
        $read    = call_user_func( array( self::REGISTRY, 'read' ), $setting );
        $aliases = (array) powerpack_elements_lite_get_legacy_module_names();
        $names   = array();
        foreach ( is_array( $read ) ? $read : array() as $name ) {
            if ( is_string( $name ) && self::NONE_SELECTED !== $name ) {
                $names[] = $aliases[ $name ] ?? $name;
            }
        }
        return array_values( array_unique( $names ) );
    }

    private static function switched( array $names, array $sent ): array {
        foreach ( $sent as $key => $on ) {
            if ( ! $on ) {
                $names = array_values( array_diff( $names, array( (string) $key ) ) );
            } elseif ( ! in_array( (string) $key, $names, true ) ) {
                $names[] = (string) $key;
            }
        }
        return $names;
    }
}
