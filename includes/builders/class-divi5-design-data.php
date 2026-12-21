<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Divi5_Design_Data {

    const PRESET_CLASS = '\\ET\\Builder\\Packages\\GlobalData\\GlobalPreset';

    const DATA_CLASS = '\\ET\\Builder\\Packages\\GlobalData\\GlobalData';

    const BREAKPOINT_CLASS = '\\ET\\Builder\\Framework\\Breakpoint\\Breakpoint';

    const DEFAULT_BREAKPOINTS = array( 'desktop', 'tablet', 'phone' );

    const VARIABLE_KINDS = array(
        'strings' => array( 'text', 'html' ),
        'links'   => array( 'link' ),
        'images'  => array( 'image' ),
    );

    const SECTION_PRESET_NAMES = array(
        'regular'   => 'divi/section',
        'fullwidth' => 'divi/fullwidth-section',
        'specialty' => 'divi/specialty-section',
    );

    public static function preset_module_name( string $module, $section_type ): string {
        if ( 'divi/section' === $module && is_string( $section_type ) && 'regular' !== $section_type && isset( self::SECTION_PRESET_NAMES[ $section_type ] ) ) {
            return self::SECTION_PRESET_NAMES[ $section_type ];
        }
        return $module;
    }

    public static function presets(): array {
        $data = self::plain( self::call( self::PRESET_CLASS, 'get_data' ) );
        return array(
            'module' => self::collections( $data['module'] ?? array() ),
            'group'  => self::collections( $data['group'] ?? array() ),
        );
    }

    public static function variables(): array {
        $out = array();
        foreach ( self::plain( self::call( self::DATA_CLASS, 'get_global_variables' ) ) as $type => $items ) {
            if ( is_string( $type ) && is_array( $items ) ) {
                $out[ $type ] = array_filter( $items, 'is_array' );
            }
        }
        return $out;
    }

    public static function colors(): array {
        return array_filter( self::plain( self::call( self::DATA_CLASS, 'get_global_colors' ) ), 'is_array' );
    }

    public static function fonts(): array {
        return array_filter( self::plain( self::call( self::DATA_CLASS, 'get_customizer_fonts' ) ), 'is_array' );
    }

    public static function breakpoints(): array {
        $names = array_values( array_filter( self::plain( self::call( self::BREAKPOINT_CLASS, 'get_enabled_breakpoint_names' ) ), 'is_string' ) );
        return array() === $names ? self::DEFAULT_BREAKPOINTS : $names;
    }

    public static function bindable_type( string $id, string $kind ): ?string {
        foreach ( self::variables() as $type => $items ) {
            $item = $items[ $id ] ?? null;
            if ( null !== $item && $id === ( $item['id'] ?? null ) && 'archived' !== ( $item['status'] ?? 'active' ) && in_array( $kind, self::VARIABLE_KINDS[ $type ] ?? array(), true ) ) {
                return $type;
            }
        }
        return null;
    }

    private static function call( string $class, string $method ) {
        if ( ! class_exists( $class ) || ! method_exists( $class, $method ) ) {
            return null;
        }
        try {
            return call_user_func( array( $class, $method ) );
        } catch ( \Throwable $e ) {
            return null;
        }
    }

    private static function plain( $value ): array {
        if ( ! is_array( $value ) && ! is_object( $value ) ) {
            return array();
        }
        $decoded = json_decode( (string) wp_json_encode( $value ), true );
        return is_array( $decoded ) ? $decoded : array();
    }

    private static function collections( $collections ): array {
        $out = array();
        foreach ( is_array( $collections ) ? $collections : array() as $name => $collection ) {
            if ( ! is_string( $name ) || ! is_array( $collection ) ) {
                continue;
            }
            $out[ $name ] = array(
                'default' => is_string( $collection['default'] ?? null ) ? $collection['default'] : '',
                'items'   => array_filter( is_array( $collection['items'] ?? null ) ? $collection['items'] : array(), 'is_array' ),
            );
        }
        return $out;
    }
}
