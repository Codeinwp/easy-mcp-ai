<?php

namespace Easy_MCP_AI\Tools;

use Easy_MCP_AI\Database_Read;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Stored_Post_Fields {

    const CORE_CONTROLLER = 'WP_REST_Posts_Controller';

    const CORE_DELEGATES = array(
        'update_item' => array( 'WP_REST_Attachments_Controller' ),
    );

    const SHOWN_BYTES = 100;

    const FIELDS = array(
        'featured_media' => array( '_thumbnail_id', 'handle_featured_media', 'featured image', 'removed' ),
        'template'       => array( '_wp_page_template', 'handle_template', 'template', 'reset' ),
        'sticky'         => array( 'sticky_posts', '', 'sticky flag', 'removed' ),
        'format'         => array( 'post_format', '', 'post format', 'removed' ),
    );

    const TYPES = array(
        'post' => array( 'Post', 'wp_update_post' ),
        'page' => array( 'Page', 'wp_update_page' ),
    );

    const TOOL_FIELDS = array(
        'wp_update_post'     => array( 'featured_media', 'template', 'sticky', 'format' ),
        'wp_update_page'     => array( 'featured_media', 'template' ),
        'wp_update_cpt_item' => array( 'featured_media', 'template' ),
    );

    public static function expected( array $params, bool $update ): array {
        $expected = array();
        if ( isset( $params['featured_media'] ) && is_int( $params['featured_media'] ) && ( $update ? $params['featured_media'] >= 0 : $params['featured_media'] > 0 ) ) {
            $expected['featured_media'] = (string) $params['featured_media'];
        }
        if ( isset( $params['template'] ) && is_string( $params['template'] ) && ( $update || ! self::asks_none( 'template', $params['template'] ) ) ) {
            $expected['template'] = $params['template'];
        }
        if ( isset( $params['sticky'] ) && is_bool( $params['sticky'] ) && ( $update || $params['sticky'] ) ) {
            $expected['sticky'] = $params['sticky'] ? '1' : '0';
        }
        if ( isset( $params['format'] ) && is_string( $params['format'] ) && '' !== $params['format'] && ( $update || ! self::asks_none( 'format', $params['format'] ) ) ) {
            $expected['format'] = $params['format'];
        }
        return $expected;
    }

    public static function sent_in( \WP_REST_Request $request ): array {
        $sent = array();
        foreach ( array_keys( self::FIELDS ) as $field ) {
            $value = $request->get_param( $field );
            if ( null !== $value ) {
                $sent[ $field ] = $value;
            }
        }
        return $sent;
    }

    public static function refuse_unstored( int $post_id, string $post_type, array $expected, string $done, array $reply = array() ): void {
        if ( ! $expected ) {
            return;
        }
        $created  = 0 === strpos( $done, 'created' );
        $unstored = array();
        $unread   = array();
        $lines    = array();
        $failed   = array();
        foreach ( array_intersect_key( $expected, array_flip( self::core_fields( $post_type, $created ? 'create_item' : 'update_item' ) ) ) as $field => $sent ) {
            list( , , $label, $none ) = self::FIELDS[ $field ];
            $rows                     = self::stored( $field, $post_id );
            if ( null === $rows ) {
                $unread[] = $label;
                $lines[]  = sprintf( '%s "%s": the stored value could not be read back.', $field, self::shown( $sent ) );
            } elseif ( ! self::holds( $field, $sent, $rows ) ) {
                $unstored[ self::asks_none( $field, $sent ) ? $none : 'stored' ][] = $label;
                $failed[]                                                          = $field;
                $lines[] = sprintf( '%s "%s": not %s; WordPress holds %s.', $field, self::shown( $sent ), self::asks_none( $field, $sent ) ? $none : 'stored', isset( $rows[0] ) ? '"' . self::shown( $rows[0] ) . '"' : 'none' );
            }
        }
        if ( ! $lines ) {
            return;
        }
        list( $noun, $tool ) = self::TYPES[ $post_type ] ?? array( 'Item', 'wp_update_cpt_item' );
        $clauses             = array();
        foreach ( $unstored as $verb => $labels ) {
            $clauses[] = sprintf( 'its %s %s not %s', implode( ' and ', $labels ), count( $labels ) > 1 ? 'were' : 'was', $verb );
        }
        if ( $unread ) {
            $clauses[] = sprintf( 'whether its %s %s stored is unknown: read the item before changing it', implode( ' and ', $unread ), count( $unread ) > 1 ? 'were' : 'was' );
        }
        $message = $created ? sprintf( '%1$s %2$d was %3$s, but %4$s.', $noun, $post_id, $done, implode( ', and ', $clauses ) ) : sprintf( '%1$s %2$d: %3$s.', $noun, $post_id, implode( ', and ', $clauses ) );
        $details = $message . ( $created ? '' : ' Other fields this call sent may have been saved.' );
        if ( $unstored ) {
            $details .= ' A plugin refused or changed the write, or the database failed it.';
            if ( ! array_diff( $failed, self::TOOL_FIELDS[ $tool ] ) && Post_Type_Tool_Hint::may_reach( $tool ) ) {
                $details .= sprintf( $created ? ' Set it again with %s, or delete the item.' : ' Send it again with %s.', $tool );
            } elseif ( $created ) {
                $details .= ' Finish it by hand, or delete the item.';
            }
        }
        $details .= "\n" . implode( "\n", $lines );
        if ( $reply ) {
            $details .= "\nThe reply it would have given: " . wp_json_encode( self::ordered( $reply ) );
        }
        throw new Detailed_Runtime_Error( $message, $details );
    }

    private static function stored( string $field, int $post_id ): ?array {
        $where = self::FIELDS[ $field ][0];
        if ( 'sticky' === $field ) {
            $option = Delete_Outcome::stored_option( $where );
            if ( null === $option ) {
                return null;
            }
            return is_array( $option[1] ) && in_array( $post_id, array_map( 'intval', $option[1] ), true ) ? array( '1' ) : array();
        }
        if ( 'format' === $field ) {
            $slugs = self::stored_term_slugs( $post_id, $where );
            return null === $slugs ? null : array_values( (array) preg_replace( '/^post-format-/', '', $slugs ) );
        }
        return Delete_Outcome::stored_meta_values( 'post', $post_id, $where );
    }

    private static function stored_term_slugs( int $post_id, string $taxonomy ): ?array {
        global $wpdb;
        $read = new Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the stored relationship is the answer; a cache or filter could stand in for it.
        $slugs = $wpdb->get_col( $wpdb->prepare( "SELECT t.slug FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id WHERE tr.object_id = %d AND tt.taxonomy = %s ORDER BY t.slug", $post_id, $taxonomy ) );
        if ( $read->failed() ) {
            return null;
        }
        return array_map( 'strval', is_array( $slugs ) ? $slugs : array() );
    }

    private static function asks_none( string $field, string $sent ): bool {
        $none = array(
            'featured_media' => '0',
            'sticky'         => '0',
            'format'         => 'standard',
        );
        return isset( $none[ $field ] ) ? $none[ $field ] === $sent : ! $sent;
    }

    private static function holds( string $field, string $sent, array $rows ): bool {
        if ( self::asks_none( $field, $sent ) ) {
            return ! $rows || ( 'template' === $field && in_array( $rows[0], array( '', '0', 'default' ), true ) );
        }
        return ( $rows[0] ?? null ) === (string) maybe_serialize( $sent );
    }

    private static function ordered( array $reply ): array {
        $first   = array( 'id', 'created_tag_ids' );
        $last    = array( 'link', 'title' );
        $ordered = array();
        foreach ( $first as $key ) {
            if ( array_key_exists( $key, $reply ) ) {
                $ordered[ $key ] = $reply[ $key ];
            }
        }
        $ordered += array_diff_key( $reply, array_flip( $last ) );
        foreach ( $last as $key ) {
            if ( array_key_exists( $key, $reply ) ) {
                $ordered[ $key ] = $reply[ $key ];
            }
        }
        return $ordered;
    }

    public static function core_handles( string $post_type, string $field, string $method ): bool {
        return in_array( $field, self::core_fields( $post_type, $method ), true );
    }

    private static function core_fields( string $post_type, string $method ): array {
        $object     = get_post_type_object( $post_type );
        $controller = ( is_object( $object ) && method_exists( $object, 'get_rest_controller' ) ) ? $object->get_rest_controller() : null;
        if ( ! is_object( $controller ) || ! self::core_declares( $controller, $method ) ) {
            return array();
        }
        $fields = array();
        foreach ( self::FIELDS as $field => $spec ) {
            if ( '' === $spec[1] || self::core_declares( $controller, $spec[1] ) ) {
                $fields[] = $field;
            }
        }
        return $fields;
    }

    private static function core_declares( object $controller, string $method ): bool {
        if ( ! method_exists( $controller, $method ) ) {
            return false;
        }
        $declared = ( new \ReflectionMethod( $controller, $method ) )->getDeclaringClass()->getName();
        return self::CORE_CONTROLLER === $declared || in_array( $declared, self::CORE_DELEGATES[ $method ] ?? array(), true );
    }

    private static function shown( string $value ): string {
        if ( strlen( $value ) <= self::SHOWN_BYTES ) {
            return $value;
        }
        $cut = substr( $value, 0, self::SHOWN_BYTES );
        for ( $i = 0; $i < 3 && ! preg_match( '//u', $cut ); $i++ ) {
            $cut = substr( $cut, 0, -1 );
        }
        return $cut . '…';
    }
}
