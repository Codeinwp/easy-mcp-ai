<?php
namespace Easy_MCP_AI\Meta;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Sent_Meta_Keys {

    const MESSAGE = 'Nothing was changed: meta names one stored meta key twice, so only one of the two values would be saved. Send it once; the details name both.';

    const DETAILS = '%1$s and %2$s would be stored under one meta key: the meta table\'s default collation reads keys without regard to case, accents or trailing spaces.';

    const REST_TYPES = array( 'string', 'boolean', 'integer', 'number', 'array', 'object' );

    public static function refuse_one_row_twice( array $meta, string $object_type, string $post_type ): void {
        if ( \Easy_MCP_AI\Tools\Base_Tool::takes_meta( $object_type, $post_type ) ) {
            self::refuse_written_twice( $meta, $object_type, $post_type );
        }
    }

    public static function refuse_written_twice( array $meta, string $object_type, string $subtype ): void {
        if ( count( $meta ) >= 2 ) {
            self::refuse_keys( self::written_keys( $meta, $object_type, $subtype ), $object_type );
        }
    }

    public static function refuse_revisioned_twice( array $meta, string $post_type ): void {
        if ( count( $meta ) < 2 || ! function_exists( 'wp_post_revision_meta_keys' ) ) {
            return;
        }
        $written = array();
        foreach ( (array) wp_post_revision_meta_keys( $post_type ) as $meta_key ) {
            if ( ! isset( $meta[ $meta_key ] ) ) {
                continue;
            }
            if ( '' === (string) $meta_key || '0' === (string) $meta_key ) {
                continue;
            }
            $stored = wp_unslash( (string) $meta_key );
            if ( isset( $written[ $stored ] ) && $written[ $stored ] !== (string) $meta_key ) {
                throw new Detailed_Tool_Error( self::MESSAGE, sprintf( self::DETAILS, self::label( $written[ $stored ], $stored ), self::label( (string) $meta_key, $stored ) ) );
            }
            $written[ $stored ] = (string) $meta_key;
        }
        self::refuse_keys( $written, 'post' );
    }

    private static function refuse_keys( array $written, string $object_type ): void {
        $table     = Meta_Key_Fold::table( $object_type );
        $by_fold   = array();
        $ascii     = array();
        $non_ascii = array();
        foreach ( $written as $meta_key => $name ) {
            $meta_key = (string) $meta_key;
            $earlier  = self::earlier_spelling( $meta_key, $name, $by_fold, $ascii, $non_ascii, $table );
            if ( null !== $earlier ) {
                throw new Detailed_Tool_Error(
                    self::MESSAGE,
                    sprintf( self::DETAILS, self::label( $earlier[0], $earlier[1] ), self::label( $name, $meta_key ) )
                );
            }
            if ( Meta_Key_Fold::is_ascii( $meta_key ) ) {
                $by_fold[ Meta_Key_Fold::fold( $meta_key ) ] = array( $name, $meta_key );
                $ascii[ $meta_key ]                          = array( $name, $meta_key );
            } else {
                $non_ascii[ $meta_key ] = array( $name, $meta_key );
            }
        }
    }

    private static function earlier_spelling( string $meta_key, string $name, array $by_fold, array $ascii, array $non_ascii, string $table ): ?array {
        $pool = $non_ascii;
        if ( Meta_Key_Fold::is_ascii( $meta_key ) ) {
            $write = $by_fold[ Meta_Key_Fold::fold( $meta_key ) ] ?? null;
            if ( null !== $write && $write[0] !== $name ) {
                return $write;
            }
        } else {
            $pool += $ascii;
        }
        $pool = array_filter(
            $pool,
            static function ( array $write ) use ( $name ): bool {
                return $write[0] !== $name;
            }
        );
        if ( array() === $pool ) {
            return null;
        }
        $match = Meta_Key_Fold::folded_onto( $meta_key, array_keys( $pool ), $table );
        return null === $match ? null : $pool[ $match ];
    }

    public static function written_keys( array $meta, string $object_type, string $subtype ): array {
        if ( ! function_exists( 'get_registered_meta_keys' ) ) {
            return array();
        }
        if ( in_array( $object_type, array( 'comment', 'user' ), true ) ) {
            $subtype = $object_type;
        }
        $registered = (array) get_registered_meta_keys( $object_type );
        if ( '' !== $subtype ) {
            $registered = array_merge( $registered, (array) get_registered_meta_keys( $object_type, $subtype ) );
        }
        $written = array();
        foreach ( $registered as $meta_key => $args ) {
            if ( ! is_array( $args ) || empty( $args['show_in_rest'] ) ) {
                continue;
            }
            $type = ! empty( $args['type'] ) ? $args['type'] : null;
            $rest = array_merge(
                array(
                    'name'   => $meta_key,
                    'type'   => $type,
                    'schema' => array(),
                ),
                is_array( $args['show_in_rest'] ) ? $args['show_in_rest'] : array()
            );
            $schema = array_merge( array( 'type' => $type ), is_array( $rest['schema'] ) ? $rest['schema'] : array() );
            $type   = ! empty( $schema['type'] ) ? $schema['type'] : ( ! empty( $rest['type'] ) ? $rest['type'] : null );
            $name = is_scalar( $rest['name'] ) ? (string) array_key_first( array( $rest['name'] => true ) ) : '';
            if ( ! in_array( $type, self::REST_TYPES, true ) || ! array_key_exists( $name, $meta ) ) {
                continue;
            }
            $written[ $meta_key ] = $name;
        }
        return $written;
    }

    private static function label( string $name, string $meta_key ): string {
        return $name === $meta_key ? sprintf( '"%s"', $name ) : sprintf( '"%1$s" (meta key "%2$s")', $name, $meta_key );
    }
}
