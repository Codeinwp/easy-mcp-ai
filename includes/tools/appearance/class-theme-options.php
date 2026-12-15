<?php
namespace Easy_MCP_AI\Tools\Appearance;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Theme_Options {

    const PROVIDERS = array( Astra_Options::class, GeneratePress_Options::class );

    const LIST_LIMIT = 50;

    private static function provider_of( string $setting_id ): ?string {
        foreach ( self::PROVIDERS as $provider ) {
            if ( $provider::owns( $setting_id ) ) {
                return $provider;
            }
        }
        return null;
    }

    public static function owns( string $setting_id ): bool {
        return null !== self::provider_of( $setting_id );
    }

    public static function accepts( object $setting ): bool {
        return 'option' === $setting->type && self::owns( (string) $setting->id );
    }

    public static function default_of( object $setting ) {
        $provider = self::provider_of( (string) $setting->id );
        if ( null === $provider ) {
            return null;
        }
        $data = $setting->id_data();
        return $provider::default_of( (string) $data['base'], (array) $data['keys'] );
    }

    public static function read( string $setting_id ): ?array {
        $provider = self::provider_of( $setting_id );
        if ( null === $provider ) {
            return null;
        }
        $keys   = explode( '[', str_replace( ']', '', $setting_id ) );
        $base   = (string) array_shift( $keys );
        $stored = \get_option( $base, null );
        if ( is_array( $stored ) && array_key_exists( $keys[0], $stored ) ) {
            return array( 'value' => Customizer_Settings::walk( $stored, $keys ) );
        }
        return array( 'value' => $provider::default_of( $base, $keys ) );
    }

    private static function in_manager( object $manager ): ?string {
        foreach ( array_keys( (array) $manager->settings() ) as $id ) {
            $provider = self::provider_of( (string) $id );
            if ( null !== $provider ) {
                return $provider;
            }
        }
        return null;
    }

    public static function key_hint( object $manager ): ?string {
        $provider = self::in_manager( $manager );
        if ( null === $provider ) {
            return null;
        }
        if ( ! \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_theme_mods' ) ) {
            return $provider::KEY_HINT;
        }
        return $provider::KEY_HINT . ' wp_get_theme_mods with include_editable: true and search lists them.';
    }

    public static function describe( object $manager, string $search ): array {
        $rows     = array();
        $provider = self::in_manager( $manager );
        if ( null === $provider ) {
            return array(
                'rows' => $rows,
                'note' => null,
            );
        }
        $ids = $provider::catalogue( $manager );
        if ( '' === $search ) {
            return array(
                'rows' => $rows,
                'note' => sprintf( $provider::COUNT_NOTE, count( $ids ) ),
            );
        }

        $labels  = Customizer_Settings::control_labels( $manager );
        $matched = array_values(
            array_filter(
                $ids,
                static function ( string $id ) use ( $search, $labels ): bool {
                    return Customizer_Settings::matches( $search, $id, $labels[ $id ] ?? '' );
                }
            )
        );
        $shown   = array_slice( $matched, 0, self::LIST_LIMIT );
        $manager->add_dynamic_settings( $shown );
        foreach ( $shown as $id ) {
            $setting = $manager->get_setting( $id );
            if ( ! $setting || ! self::accepts( $setting ) || ! $setting->check_capabilities() ) {
                continue;
            }
            $row = array( 'key' => $id );
            if ( '' !== ( $labels[ $id ] ?? '' ) ) {
                $row['label'] = $labels[ $id ];
            }
            $rows[] = $row + array(
                'default' => self::default_of( $setting ),
                'value'   => Customizer_Settings::effective_value( $setting ),
            );
        }
        $more = count( $matched ) - count( $shown );
        return array(
            'rows' => $rows,
            'note' => $more > 0 ? sprintf( '%1$d more %2$s settings match "%3$s"; narrow search to list them.', $more, $provider::NAME, $search ) : null,
        );
    }
}
