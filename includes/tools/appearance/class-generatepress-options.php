<?php
namespace Easy_MCP_AI\Tools\Appearance;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class GeneratePress_Options {

    const TEMPLATE = 'generatepress';

    const NAME = 'GeneratePress';

    const OPTIONS = array(
        'generate_settings'         => array( 'generate_get_default_fonts', 'generate_get_color_defaults', 'generate_get_defaults' ),
        'generate_spacing_settings' => array( 'generate_spacing_get_defaults' ),
    );

    const KEY_HINT = 'GeneratePress keeps its own settings as keys of the generate_settings and generate_spacing_settings options: send generate_settings[<name>], for example generate_settings[container_width].';

    const COUNT_NOTE = 'GeneratePress keeps its own %d settings as keys of the generate_settings and generate_spacing_settings options. They are listed only with search, for example search: "container width".';

    public static function owns( string $setting_id ): bool {
        return null !== self::option_of( $setting_id ) && self::TEMPLATE === get_template();
    }

    public static function default_of( string $base, array $keys ) {
        $defaults = array();
        foreach ( self::OPTIONS[ $base ] ?? array() as $reader ) {
            if ( function_exists( $reader ) ) {
                $defaults = array_merge( $defaults, (array) $reader() );
            }
        }
        return Customizer_Settings::walk( $defaults, $keys );
    }

    public static function catalogue( object $manager ): array {
        $ids = array_values(
            array_filter(
                array_map( 'strval', array_keys( (array) $manager->settings() ) ),
                static function ( string $id ): bool {
                    return null !== self::option_of( $id );
                }
            )
        );
        sort( $ids );
        return $ids;
    }

    public static function rebuild_css(): void {
        if ( function_exists( 'generate_update_dynamic_css_cache' ) ) {
            generate_update_dynamic_css_cache();
        }
        if ( is_callable( array( 'GeneratePress_External_CSS_File', 'get_instance' ) ) && method_exists( 'GeneratePress_External_CSS_File', 'delete_saved_time' ) ) {
            \GeneratePress_External_CSS_File::get_instance()->delete_saved_time();
        }
    }

    private static function option_of( string $setting_id ): ?string {
        foreach ( array_keys( self::OPTIONS ) as $option ) {
            if ( 0 === strpos( $setting_id, $option . '[' ) ) {
                return $option;
            }
        }
        return null;
    }
}
