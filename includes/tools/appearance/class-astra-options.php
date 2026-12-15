<?php
namespace Easy_MCP_AI\Tools\Appearance;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Astra_Options {

    const TEMPLATE = 'astra';

    const NAME = 'Astra';

    const OPTION = 'astra-settings';

    const CATALOGUE_OPTION = 'astra_partials_config_cache';

    const KEY_HINT = 'Astra keeps its own settings as keys of the astra-settings option: send astra-settings[<name>], for example astra-settings[footer-copyright-editor].';

    const COUNT_NOTE = 'Astra keeps its own %d settings as keys of the astra-settings option. They are listed only with search, for example search: "footer copyright".';

    public static function owns( string $setting_id ): bool {
        return 0 === strpos( $setting_id, self::OPTION . '[' ) && self::TEMPLATE === get_template();
    }

    public static function default_of( string $base, array $keys ) {
        unset( $base );
        if ( ! is_callable( array( 'Astra_Theme_Options', 'defaults' ) ) ) {
            return null;
        }
        return Customizer_Settings::walk( \Astra_Theme_Options::defaults(), $keys );
    }

    public static function catalogue( object $manager ): array {
        $ids   = array();
        $cache = get_option( self::CATALOGUE_OPTION );
        if ( is_array( $cache ) && isset( $cache['settings'] ) && is_array( $cache['settings'] ) ) {
            $ids = array_map( 'strval', array_keys( $cache['settings'] ) );
        }
        $ids = array_merge( $ids, array_map( 'strval', array_keys( (array) $manager->settings() ) ) );
        $ids = array_values(
            array_unique(
                array_filter(
                    $ids,
                    static function ( string $id ): bool {
                        return 0 === strpos( $id, self::OPTION . '[' );
                    }
                )
            )
        );
        sort( $ids );
        return $ids;
    }
}
