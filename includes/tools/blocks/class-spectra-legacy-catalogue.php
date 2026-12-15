<?php
namespace Easy_MCP_AI\Tools\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Spectra_Legacy_Catalogue {

    const PREFIX = 'uagb/';

    const LEGACY_ONLY = array(
        'uagb/cf7-styler'   => 'WPCF7_ContactForm',
        'uagb/columns'      => '',
        'uagb/gf-styler'    => 'GFForms',
        'uagb/post-masonry' => '',
        'uagb/section'      => '',
        'uagb/wp-search'    => '',
    );

    const ONE_POST_TYPE = array(
        'uagb/popup-builder' => 'spectra-popup',
    );

    public static function types(): array {
        if ( ! is_callable( array( 'UAGB_Block_Module', 'get_blocks_info' ) ) ) {
            return array();
        }
        try {
            $listed = \UAGB_Block_Module::get_blocks_info();
            $reads  = is_callable( array( 'UAGB_Admin_Helper', 'get_admin_settings_option' ) );
            $saved  = $reads ? \UAGB_Admin_Helper::get_admin_settings_option( '_uagb_blocks' ) : null;
            $legacy = $reads && 'yes' === \UAGB_Admin_Helper::get_admin_settings_option( 'uag_enable_legacy_blocks' );
        } catch ( \Throwable $e ) {
            return array();
        }
        $types = array();
        foreach ( is_array( $listed ) ? $listed : array() as $name => $data ) {
            $slug = is_string( $name ) ? self::slug( $name ) : null;
            if ( null === $slug || ! is_array( $data ) || ! self::is_on( $slug, $data, $saved ) ) {
                continue;
            }
            $needs = self::LEGACY_ONLY[ $name ] ?? null;
            if ( null !== $needs && ( ! $legacy || ( '' !== $needs && ! class_exists( $needs ) ) ) ) {
                continue;
            }
            if ( ! empty( $data['extension'] ) && null === self::defaults_file( $slug ) ) {
                continue;
            }
            $types[ $name ] = array(
                'title'       => isset( $data['title'] ) && is_string( $data['title'] ) ? $data['title'] : '',
                'description' => isset( $data['description'] ) && is_string( $data['description'] ) ? $data['description'] : '',
            ) + ( isset( self::ONE_POST_TYPE[ $name ] ) ? array( 'post_type' => self::ONE_POST_TYPE[ $name ] ) : array() );
        }
        return $types;
    }

    public static function knows( string $name, string $post_type ): bool {
        return ( self::ONE_POST_TYPE[ $name ] ?? $post_type ) === $post_type && self::lists( $name );
    }

    public static function is_of_another_post_type( string $name, string $post_type ): bool {
        return ( self::ONE_POST_TYPE[ $name ] ?? $post_type ) !== $post_type && self::lists( $name );
    }

    private static function lists( string $name ): bool {
        return null !== self::slug( $name ) && isset( self::types()[ $name ] );
    }

    public static function attributes( string $name ): array {
        $file = self::lists( $name ) ? self::defaults_file( (string) self::slug( $name ) ) : null;
        if ( null === $file ) {
            return array();
        }
        try {
            $defaults = require $file;
        } catch ( \Throwable $e ) {
            return array();
        }
        return Vendor_Block_Attributes::from_defaults( is_array( $defaults ) ? $defaults : array() );
    }

    private static function defaults_file( string $slug ): ?string {
        if ( ! defined( 'UAGB_DIR' ) || ! is_string( UAGB_DIR ) ) {
            return null;
        }
        $file = realpath( UAGB_DIR . 'includes/blocks/' . $slug . '/attributes.php' );
        return is_string( $file ) && is_file( $file ) ? $file : null;
    }

    private static function slug( string $name ): ?string {
        $slug = 0 === strpos( $name, self::PREFIX ) ? substr( $name, strlen( self::PREFIX ) ) : '';
        return 1 === preg_match( '/^[a-z0-9][a-z0-9-]*\z/', $slug ) ? $slug : null;
    }

    private static function is_on( string $slug, array $data, $saved ): bool {
        if ( is_array( $saved ) && isset( $saved[ $slug ] ) ) {
            return 'disabled' !== $saved[ $slug ];
        }
        return ! empty( $data['default'] );
    }
}
