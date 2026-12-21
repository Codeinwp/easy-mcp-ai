<?php

namespace Easy_MCP_AI\Tools\Divi;

use Easy_MCP_AI\Builders\Builder_Presence;
use Easy_MCP_AI\Builders\Divi5_Design_Data;
use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Divi5_Global_Data {

    const REST_NAMESPACE = 'divi/v1';

    const CONTROLLER = '\\ET\\Builder\\Framework\\Controllers\\RESTController';

    const COLOR_ID = '/^gcid-[a-zA-Z0-9_-]+$/D';

    const VARIABLE_ID = '/^gvid-[a-zA-Z0-9_-]+$/D';

    const COLOR_VALUE = '/^(?:#(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})|rgba?\( ?(?:(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+) ?, ?(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+) ?, ?(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)|(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)% ?, ?(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)% ?, ?(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)%) ?(?:, ?(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)%? ?)?\)|hsla?\( ?-?(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)(?:deg)? ?(?:, ?(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)% ?){2}(?:, ?(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)%? ?)?\))$/D';

    const CUSTOMIZER_COLORS = array( 'gcid-primary-color', 'gcid-secondary-color', 'gcid-heading-color', 'gcid-body-color', 'gcid-link-color' );

    const DESIGN_CAPABILITY = 'easy_mcp_ai_divi_design';

    const VARIABLES_CAPABILITY = 'easy_mcp_ai_divi_variables';

    const PRESETS_CAPABILITY = 'easy_mcp_ai_divi_presets';

    const LOCK = 'easy_mcp_ai_divi_global_data_lock';

    const LOCK_HOLDER = 'Divi 5 design data update';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;

    const REQUEST_COPIES = array(
        '\\ET\\Builder\\Packages\\GlobalData\\GlobalData'   => array(
            '_cached_data',
            array(
                'colors'    => null,
                'variables' => null,
            ),
        ),
        '\\ET\\Builder\\Packages\\GlobalData\\GlobalPreset' => array( '_data', null ),
    );

    const OWN_ROWS = array( 'global_variables', 'builder_global_presets_d5' );

    public static function map_meta_cap( array $caps, string $cap, int $user_id ): array {
        if ( ! in_array( $cap, array( self::DESIGN_CAPABILITY, self::VARIABLES_CAPABILITY, self::PRESETS_CAPABILITY ), true ) ) {
            return $caps;
        }
        if ( self::DESIGN_CAPABILITY !== $cap && ! self::divi_allows( $cap, $user_id ) ) {
            return array( 'do_not_allow' );
        }
        $mapped = array();
        foreach ( self::wordpress_capabilities( $cap ) as $capability ) {
            $mapped = array_merge( $mapped, \map_meta_cap( $capability, $user_id ) );
        }
        return array_values( array_unique( $mapped ) );
    }

    public static function role_grants( string $cap, string $role, array $capabilities ): bool {
        foreach ( self::wordpress_capabilities( $cap ) as $capability ) {
            if ( empty( $capabilities[ $capability ] ) ) {
                return false;
            }
        }
        return self::DESIGN_CAPABILITY === $cap || self::role_allowed_by_divi( $cap, $role );
    }

    private static function wordpress_capabilities( string $cap ): array {
        return self::PRESETS_CAPABILITY === $cap ? array( 'edit_theme_options' ) : array( 'edit_posts', 'edit_theme_options' );
    }

    private static function divi_allows( string $cap, int $user_id ): bool {
        if ( ! function_exists( 'et_pb_is_allowed' ) ) {
            return true;
        }
        $current = \get_current_user_id() === $user_id;
        if ( $current && self::PRESETS_CAPABILITY === $cap && is_callable( array( '\\ET\\Builder\\Framework\\UserRole\\UserRole', 'can_current_user_use_visual_builder' ) ) ) {
            return (bool) \ET\Builder\Framework\UserRole\UserRole::can_current_user_use_visual_builder();
        }
        if ( $current ) {
            return (bool) et_pb_is_allowed( self::divi_permission( $cap ) );
        }
        $user = \get_userdata( $user_id );
        $role = $user instanceof \WP_User ? reset( $user->roles ) : false;
        return is_string( $role ) && self::role_allowed_by_divi( $cap, $role );
    }

    private static function role_allowed_by_divi( string $cap, string $role ): bool {
        if ( ! function_exists( 'et_pb_is_allowed' ) ) {
            return true;
        }
        return '' !== $role && (bool) et_pb_is_allowed( self::divi_permission( $cap ), $role );
    }

    private static function divi_permission( string $cap ): string {
        return self::VARIABLES_CAPABILITY === $cap ? 'variables_manager' : 'use_visual_builder';
    }

    public static function locked( callable $write, bool $theme_row = false ) {
        $locks = array( self::LOCK => Option_Lock::acquire_waiting( self::LOCK, self::LOCK_TTL, self::LOCK_WAIT, self::LOCK_HOLDER ) );
        try {
            if ( $theme_row ) {
                $locks[ Divi_Theme_Options::LOCK ] = Option_Lock::acquire_waiting( Divi_Theme_Options::LOCK, Divi_Theme_Options::LOCK_TTL, Divi_Theme_Options::LOCK_WAIT, 'Divi Theme Options or design data update' );
            }
            self::forget_request_copies();
            return $write(
                static function () use ( &$locks ): ?string {
                    foreach ( $locks as $name => $lock ) {
                        $renewed = Option_Lock::renew( $name, $lock );
                        if ( '' === $renewed ) {
                            return Option_Lock::lost_cause( self::LOCK_HOLDER, self::LOCK_TTL );
                        }
                        $locks[ $name ] = $renewed;
                    }
                    return null;
                }
            );
        } finally {
            foreach ( $locks as $name => $lock ) {
                Option_Lock::release( $name, $lock );
            }
        }
    }

    public static function refuse_unless_held( callable $still_held ): void {
        $lost = $still_held();
        if ( null !== $lost ) {
            throw new \RuntimeException( $lost . ', so nothing was changed.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function forget_request_copies(): void {
        global $shortname;
        Divi_Theme_Options::refresh();
        if ( is_string( $shortname ) && '' !== $shortname ) {
            foreach ( self::OWN_ROWS as $row ) {
                \wp_cache_delete( 'et_' . $shortname . '_' . $row, 'options' );
            }
        }
        foreach ( self::REQUEST_COPIES as $class => list( $property, $empty ) ) {
            if ( ! class_exists( $class ) || ! property_exists( $class, $property ) ) {
                continue;
            }
            $copy = new \ReflectionProperty( $class, $property );
            $copy->setAccessible( true );
            $copy->setValue( null, $empty );
        }
    }

    public static function unavailable(): ?string {
        if ( ! Builder_Presence::of( 'divi5' ) || ! class_exists( self::CONTROLLER ) || ! class_exists( Divi5_Design_Data::DATA_CLASS ) || ! class_exists( Divi5_Design_Data::PRESET_CLASS ) ) {
            return 'Divi 5 is not running on this site. Global colours, fonts, variables and presets are Divi 5 features; on Divi 4 they are kept in the Divi Builder.';
        }
        return null;
    }

    public static function nonce( string $route ): string {
        return (string) call_user_func( array( self::CONTROLLER, 'create_nonce' ), self::REST_NAMESPACE, $route, 'POST' );
    }

    public static function text_refusal( string $what, $value ): ?string {
        if ( ! is_string( $value ) || '' === trim( $value ) ) {
            return sprintf( '%s must be text', $what );
        }
        if ( sanitize_text_field( $value ) !== $value || strlen( $value ) > 200 ) {
            return sprintf( '%s must be plain text of at most 200 characters, without tags, line breaks or spaces at either end', $what );
        }
        return null;
    }

    public static function same_fields( array $stored, array $sent ): bool {
        foreach ( $sent as $key => $value ) {
            if ( ! array_key_exists( $key, $stored ) || ! is_scalar( $stored[ $key ] ) || (string) $stored[ $key ] !== (string) $value ) {
                return false;
            }
        }
        return true;
    }

    public static function lister(): string {
        return Post_Type_Tool_Hint::may_reach( 'wp_divi_get_design_data' ) ? ' (wp_divi_get_design_data lists them)' : '';
    }

    public static function described_lister(): string {
        return Post_Type_Tool_Hint::may_describe( 'wp_divi_get_design_data' ) ? ' (wp_divi_get_design_data lists them)' : '';
    }
}
