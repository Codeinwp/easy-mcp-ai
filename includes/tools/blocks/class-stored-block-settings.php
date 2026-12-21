<?php
namespace Easy_MCP_AI\Tools\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Stored_Block_Settings {

    const KEY = 'easyMcpAiStoredSettings';

    const WRITTEN = 'easyMcpAiWrittenSettings';

    public static function attach( array $blocks, string $content ): array {
        if ( 0 !== strcasecmp( ltrim( (string) apply_filters( 'block_parser_class', 'WP_Block_Parser' ), '\\' ), 'WP_Block_Parser' ) ) {
            return $blocks;
        }
        $parser           = new \WP_Block_Parser();
        $parser->document = $content;
        $parser->offset   = 0;
        $depth            = 0;
        $index            = 0;
        $found            = array();
        if ( ! self::read_list( $blocks, $parser, $depth, $index, $found ) || null !== self::next_block( $parser, $depth ) || 0 !== $depth ) {
            return $blocks;
        }
        if ( array() !== $found ) {
            $index = 0;
            self::attach_list( $blocks, $found, $index );
        }
        return $blocks;
    }

    public static function restore( array $block ): array {
        $attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
        if ( ! isset( $block[ self::KEY ] ) || ! is_string( $block[ self::KEY ] ) ) {
            return $attrs;
        }
        $read   = json_decode( $block[ self::KEY ], true );
        $stored = is_array( $read ) ? json_decode( self::without_nul_keys( $block[ self::KEY ], $read ) ) : null;
        if ( ! $stored instanceof \stdClass ) {
            return $attrs;
        }
        $written = isset( $block[ self::WRITTEN ] ) && is_array( $block[ self::WRITTEN ] ) ? $block[ self::WRITTEN ] : array();
        foreach ( $attrs as $name => $value ) {
            if ( ! is_array( $value ) || isset( $written[ $name ] ) || ! property_exists( $stored, (string) $name ) ) {
                continue;
            }
            $as_stored = $stored->{(string) $name};
            $encoded = wp_json_encode( $as_stored, JSON_PRESERVE_ZERO_FRACTION );
            if ( $encoded !== wp_json_encode( $value, JSON_PRESERVE_ZERO_FRACTION ) && json_decode( (string) $encoded, true ) === $value ) {
                $attrs[ $name ] = $as_stored;
            }
        }
        return $attrs;
    }

    public static function restore_tree( array &$blocks ): void {
        foreach ( array_keys( $blocks ) as $key ) {
            if ( isset( $blocks[ $key ][ self::KEY ] ) ) {
                $blocks[ $key ]['attrs'] = self::restore( $blocks[ $key ] );
            }
            if ( ! empty( $blocks[ $key ]['innerBlocks'] ) && is_array( $blocks[ $key ]['innerBlocks'] ) ) {
                self::restore_tree( $blocks[ $key ]['innerBlocks'] );
            }
        }
    }

    private static function read_list( array $blocks, \WP_Block_Parser $parser, int &$depth, int &$index, array &$found ): bool {
        foreach ( $blocks as $block ) {
            if ( empty( $block['blockName'] ) ) {
                continue;
            }
            $comment = self::next_block( $parser, $depth );
            if ( null === $comment ) {
                return false;
            }
            if ( null !== $comment[0] ) {
                $found[ $index ] = $comment[0];
            }
            ++$index;
            if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) && ! self::read_list( $block['innerBlocks'], $parser, $depth, $index, $found ) ) {
                return false;
            }
        }
        return true;
    }

    private static function next_block( \WP_Block_Parser $parser, int &$depth ): ?array {
        while ( true ) {
            list( $type, , , $start, $length ) = $parser->next_token();
            if ( ! in_array( $type, array( 'block-opener', 'void-block', 'block-closer' ), true ) ) {
                return null;
            }
            $parser->offset = $start + $length;
            if ( 'block-closer' === $type ) {
                if ( 0 === $depth ) {
                    return null;
                }
                --$depth;
                continue;
            }
            if ( 'block-opener' === $type ) {
                ++$depth;
            }
            $comment = substr( $parser->document, $start, $length );
            $from    = strpos( $comment, '{' );
            $json = false !== $from && 1 < substr_count( $comment, '{' ) ? substr( $comment, $from, strrpos( $comment, '}' ) - $from + 1 ) : null;
            return array( $json );
        }
    }

    private static function attach_list( array &$blocks, array $found, int &$index ): void {
        foreach ( array_keys( $blocks ) as $key ) {
            if ( empty( $blocks[ $key ]['blockName'] ) ) {
                continue;
            }
            if ( isset( $found[ $index ] ) ) {
                $blocks[ $key ][ self::KEY ] = $found[ $index ];
            }
            ++$index;
            if ( ! empty( $blocks[ $key ]['innerBlocks'] ) && is_array( $blocks[ $key ]['innerBlocks'] ) ) {
                self::attach_list( $blocks[ $key ]['innerBlocks'], $found, $index );
            }
        }
    }

    private static function without_nul_keys( string $json, array $read ): string {
        if ( false === strpos( $json, '\\u0000' ) ) {
            return $json;
        }
        $text = wp_json_encode( $read, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        if ( ! is_string( $text ) ) {
            return $json;
        }
        $marker = 'easyMcpAiNul';
        while ( false !== strpos( $text, $marker ) ) {
            $marker .= 'x';
        }
        return (string) preg_replace( '/"\\\\u0000(?=(?:[^"\\\\]|\\\\.)*+"\\s*:)/', '"' . $marker, $json );
    }

    public static function as_stored( $value ) {
        if ( is_array( $value ) ) {
            return array_map( array( self::class, 'as_stored' ), $value );
        }
        if ( ! $value instanceof \stdClass ) {
            return $value;
        }
        $members = array_map( array( self::class, 'as_stored' ), get_object_vars( $value ) );
        if ( array() === $members || array_keys( $members ) === range( 0, count( $members ) - 1 ) ) {
            return (object) $members;
        }
        return $members;
    }

    public static function as_declared( $value, $types ) {
        $types = (array) $types;
        if ( array() === $value && in_array( 'object', $types, true ) && ! in_array( 'array', $types, true ) ) {
            return new \stdClass();
        }
        return $value;
    }
}
