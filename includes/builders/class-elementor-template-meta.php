<?php

namespace Easy_MCP_AI\Builders;

use Easy_MCP_AI\Ascii;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Elementor_Template_Meta {

    const CONDITIONS = '_elementor_conditions';

    const POPUP_SETTINGS = '_elementor_popup_display_settings';

    const POPUP_TOOL = 'wp_elementor_update_popup';

    const MSG_CONDITIONS = '"%s" was not written: Elementor reads a list of texts there, such as ["include/general"], and any other value can break every page of the site.';

    const MSG_POPUP_SETTINGS = '"%1$s" was not written: a wrong value breaks the pages that show the popup. Set its triggers and timing %2$s.';

    public static function refusal( string $key, $value ): ?string {
        $name = self::table_key( $key );
        if ( self::POPUP_SETTINGS === $name ) {
            return sprintf( self::MSG_POPUP_SETTINGS, $key, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( self::POPUP_TOOL ) ? 'with ' . self::POPUP_TOOL : 'in Elementor\'s editor' );
        }
        if ( self::CONDITIONS !== $name || ( self::readable_conditions( $value ) && array() === preg_grep( '#^(?:include|exclude)/[^/]#', $value, PREG_GREP_INVERT ) ) ) {
            return null;
        }
        return sprintf( self::MSG_CONDITIONS, $key );
    }

    public static function first_refusal( array $meta ): ?string {
        foreach ( $meta as $key => $value ) {
            $refusal = null === $value ? null : self::refusal( (string) $key, $value );
            if ( null !== $refusal ) {
                return $refusal;
            }
        }
        return null;
    }

    public static function readable_conditions( $value ): bool {
        return is_array( $value ) && $value === array_filter( $value, 'is_string' );
    }

    public static function holds_unreadable( string $key, array $values ): bool {
        $readable = array(
            self::CONDITIONS     => array( self::class, 'readable_conditions' ),
            self::POPUP_SETTINGS => array( self::class, 'readable_popup_settings' ),
        )[ self::table_key( $key ) ] ?? null;
        return null !== $readable && $values !== array_filter( $values, $readable );
    }

    private static function readable_popup_settings( $value ): bool {
        return ! $value || ( is_array( $value ) && is_array( $value['triggers'] ?? null ) && is_array( $value['timing'] ?? null ) );
    }

    public static function table_key( string $key ): string {
        return Ascii::lower( rtrim( $key, ' ' ) );
    }
}
