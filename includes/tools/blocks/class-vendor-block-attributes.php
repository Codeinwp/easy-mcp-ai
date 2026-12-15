<?php
namespace Easy_MCP_AI\Tools\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Vendor_Block_Attributes {

    const GENERATEBLOCKS_OLDER = array(
        'generateblocks/container'        => 'container',
        'generateblocks/button-container' => 'buttonContainer',
        'generateblocks/button'           => 'button',
        'generateblocks/grid'             => 'gridContainer',
        'generateblocks/headline'         => 'headline',
        'generateblocks/image'            => 'image',
    );

    public static function of( string $name ): array {
        if ( isset( self::GENERATEBLOCKS_OLDER[ $name ] ) ) {
            return self::generateblocks_older( self::GENERATEBLOCKS_OLDER[ $name ] );
        }
        return Spectra_Legacy_Catalogue::attributes( $name );
    }

    public static function from_defaults( array $defaults ): array {
        $attributes = array();
        foreach ( $defaults as $name => $default ) {
            if ( ! is_string( $name ) || '' === $name ) {
                continue;
            }
            $attributes[ $name ] = array( 'default' => $default ) + ( is_bool( $default ) ? array( 'type' => 'boolean' ) : array() );
        }
        return $attributes;
    }

    private static function generateblocks_older( string $key ): array {
        if ( ! function_exists( 'generateblocks_get_block_defaults' ) ) {
            return array();
        }
        try {
            $defaults = \generateblocks_get_block_defaults();
        } catch ( \Throwable $e ) {
            return array();
        }
        if ( ! is_array( $defaults ) || ! isset( $defaults[ $key ] ) || ! is_array( $defaults[ $key ] ) ) {
            return array();
        }
        return array( 'uniqueId' => array( 'type' => 'string' ) ) + self::from_defaults( $defaults[ $key ] );
    }
}
