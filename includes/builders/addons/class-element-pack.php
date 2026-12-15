<?php

namespace Easy_MCP_AI\Builders\Addons;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Element_Pack {

    const ID = 'element-pack';

    const LABEL = 'Element Pack Lite';

    const TIERS = array(
        'element_pack_active_modules'     => array( 'tier' => 'core', 'kind' => 'widget' ),
        'element_pack_third_party_widget' => array( 'tier' => 'third_party', 'kind' => 'widget' ),
        'element_pack_elementor_extend'   => array( 'tier' => 'extensions', 'kind' => 'extension' ),
    );

    const READERS = array(
        'element_pack_active_modules'     => 'element_pack_is_widget_enabled',
        'element_pack_third_party_widget' => 'element_pack_is_third_party_enabled',
        'element_pack_elementor_extend'   => 'element_pack_is_extend_enabled',
    );

    const ROUTE = '/element-pack/v1/modules';

    const LOCK = 'easy_mcp_ai_element_pack_lock';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;

    const SERVICE = '\\ElementPack\\Admin\\ModuleService';

    const MODULES_NAMESPACE = '\\ElementPack\\Modules\\';

    public static function is_active(): bool {
        if ( ! ( new \Easy_MCP_AI\Builders\Elementor_Adapter() )->is_present() || ! defined( 'BDTEP_VER' ) ) {
            return false;
        }
        foreach ( array( 'get_widget_settings', 'is_module_active', 'flush_modules_option_cache', 'get_module_widget_names' ) as $method ) {
            if ( ! is_callable( array( self::SERVICE, $method ) ) ) {
                return false;
            }
        }
        foreach ( self::READERS as $reader ) {
            if ( ! function_exists( $reader ) ) {
                return false;
            }
        }
        return array() !== self::items();
    }

    public static function version(): string {
        return defined( 'BDTEP_VER' ) ? (string) BDTEP_VER : '';
    }

    public static function keys(): array {
        $keys = array();
        foreach ( self::items() as $key => $item ) {
            $keys[ $key ] = self::TIERS[ $item['option'] ]['kind'];
        }
        return $keys;
    }

    public static function is_on( string $key ): bool {
        $item = self::items()[ $key ] ?? null;
        return null !== $item && (bool) call_user_func( self::READERS[ $item['option'] ], $key );
    }

    public static function widget_name( string $key ): string {
        $module = self::MODULES_NAMESPACE . str_replace( ' ', '', ucwords( str_replace( '-', ' ', $key ) ) );
        if ( class_exists( $module . '\\Module' ) ) {
            $widgets = ( new \ReflectionClass( $module . '\\Module' ) )->newInstanceWithoutConstructor()->get_widgets();
            $class   = is_array( $widgets ) && isset( $widgets[0] ) ? $module . '\\Widgets\\' . $widgets[0] : '';
            if ( '' !== $class && class_exists( $class ) ) {
                return (string) ( new \ReflectionClass( $class ) )->newInstanceWithoutConstructor()->get_name();
            }
        }
        $names = (array) call_user_func( array( self::SERVICE, 'get_module_widget_names' ), $key );
        return (string) ( $names[0] ?? 'bdt-' . $key );
    }

    public static function modules(): array {
        return Elementor_Addon_Packs::modules_of( self::class );
    }

    public static function always_on(): array {
        return array();
    }

    public static function locked(): array {
        if ( ! function_exists( 'is_plugin_active' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        $locked = array();
        foreach ( self::items() as $key => $item ) {
            if ( '' !== $item['plugin'] && ! is_plugin_active( $item['plugin'] ) ) {
                $locked[ $key ] = sprintf( 'Element Pack loads it only while the plugin %s is active, and its settings screen does not switch it until then', $item['plugin'] );
            }
        }
        return $locked;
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

    private static function read_fresh( array $options = array(), array $saved = array() ): void {
        $options = array() === $options ? array_keys( self::TIERS ) : $options;
        Stored_Option::forget( $options );
        call_user_func( array( self::SERVICE, 'flush_modules_option_cache' ), null );
        foreach ( $options as $option ) {
            if ( ! is_array( get_option( $option, null ) ) ) {
                Stored_Option::require_absent(
                    $option,
                    sprintf(
                        '%s\'s stored %s switches could not be read as a list, so %s: Element Pack reads them as its defaults, and its save would store those over every switch this call does not name. %sCall again; if it is refused again, save that tab of its settings screen once.',
                        self::LABEL,
                        self::TIERS[ $option ]['tier'],
                        array() === $saved ? 'nothing was changed' : 'they were not saved',
                        array() === $saved ? '' : sprintf( 'Its %s switches were already saved with this call\'s changes. ', implode( ' and ', $saved ) )
                    )
                );
            }
        }
    }

    public static function write( array $changes ): void {
        Addon_Lock::keep( self::LOCK, self::LOCK_TTL, 'nothing was saved' );
        self::read_fresh();
        $items = self::items();
        $tiers = array();
        foreach ( $changes as $key => $on ) {
            $tiers[ $items[ $key ]['option'] ][ $key ] = $on ? 'on' : 'off';
        }
        $saved  = array();
        $unkept = array();
        foreach ( $tiers as $option => $sent ) {
            if ( array() !== $unkept ) {
                throw Detailed_Runtime_Error::fitted( sprintf( '%s did not keep %s after the save, so its %s switches were not saved.%s', self::LABEL, implode( ', ', $unkept ), self::TIERS[ $option ]['tier'], array() === $saved ? '' : sprintf( ' Its %s switches were already saved with this call\'s changes.', implode( ' and ', $saved ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( array() !== $saved ) {
                Addon_Lock::keep( self::LOCK, self::LOCK_TTL, sprintf( 'its %s switches were not saved. Its %s switches were already saved with this call\'s changes', self::TIERS[ $option ]['tier'], implode( ' and ', $saved ) ) );
                self::read_fresh( array( $option ), $saved );
            }
            self::save_tier( $option, array_merge( self::stored_tier( $option ), $sent ), $saved );
            $unkept = self::not_kept( $option, $sent );
            if ( array() === $unkept ) {
                $saved[] = self::TIERS[ $option ]['tier'];
            }
        }
    }

    private static function not_kept( string $option, array $sent ): array {
        Stored_Option::forget( array( $option ) );
        call_user_func( array( self::SERVICE, 'flush_modules_option_cache' ), null );
        $stored = get_option( $option, null );
        $unkept = array();
        foreach ( $sent as $key => $value ) {
            if ( ! is_array( $stored ) || (bool) call_user_func( array( self::SERVICE, 'is_module_active' ), (string) $key, $stored ) !== ( 'on' === $value ) ) {
                $unkept[] = sprintf( '"%s" %s', $key, $value );
            }
        }
        return $unkept;
    }

    public static function templates_refusal(): ?string {
        return 'Element Pack keeps no templates of its own: its template library adds them to Elementor\'s own templates.';
    }

    public static function templates(): array {
        return array();
    }

    private static function items(): array {
        $fields = call_user_func(
            array( self::SERVICE, 'get_widget_settings' ),
            static function ( $settings ) {
                return is_array( $settings ) && isset( $settings['settings_fields'] ) && is_array( $settings['settings_fields'] ) ? $settings['settings_fields'] : array();
            }
        );
        $pro    = function_exists( 'element_pack_pro_activated' ) && (bool) element_pack_pro_activated();
        $items  = array();
        foreach ( self::TIERS as $option => $unused ) {
            foreach ( (array) ( $fields[ $option ] ?? array() ) as $item ) {
                $key = is_array( $item ) && isset( $item['name'] ) ? (string) $item['name'] : '';
                if ( '' === $key || isset( $items[ $key ] ) || ( 'pro' === ( $item['widget_type'] ?? 'free' ) && ! $pro ) ) {
                    continue;
                }
                $items[ $key ] = array(
                    'option' => $option,
                    'plugin' => isset( $item['plugin_path'] ) ? (string) $item['plugin_path'] : '',
                );
            }
        }
        return $items;
    }

    private static function stored_tier( string $option ): array {
        $stored = get_option( $option, null );
        if ( ! is_array( $stored ) ) {
            return array();
        }
        $tier = array();
        foreach ( $stored as $key => $unused ) {
            $tier[ (string) $key ] = call_user_func( array( self::SERVICE, 'is_module_active' ), (string) $key, $stored ) ? 'on' : 'off';
        }
        return $tier;
    }

    private static function save_tier( string $option, array $modules, array $saved ): void {
        $request = new \WP_REST_Request( 'POST', self::ROUTE );
        $request->set_body_params(
            array(
                'tier'    => self::TIERS[ $option ]['tier'],
                'modules' => $modules,
            )
        );
        $response = rest_do_request( $request );
        if ( $response->is_error() ) {
            $already = array() === $saved ? '' : sprintf( ' Its %s switches were already saved with this call\'s changes.', implode( ' and ', $saved ) );
            throw Detailed_Runtime_Error::fitted( sprintf( '%s refused the save of its %s switches (HTTP %d: %s), so they were not changed.%s', self::LABEL, self::TIERS[ $option ]['tier'], $response->get_status(), $response->as_error()->get_error_message(), $already ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }
}
