<?php

namespace Easy_MCP_AI\Tools;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Events_Manager_Posts {

    const ABILITY_PREFIX = 'events-manager/';

    const TOOLS = 'wp_ability_events_manager_*';

    private static $frames = array();

    private static $hooked = false;

    public static function types(): array {
        if ( is_callable( array( 'EM\\Archetypes', 'get_cpts' ) ) ) {
            return array_values( array_map( 'strval', (array) \EM\Archetypes::get_cpts() ) );
        }
        $types = array();
        foreach ( array( 'EM_POST_TYPE_EVENT', 'EM_POST_TYPE_LOCATION' ) as $constant ) {
            if ( defined( $constant ) ) {
                $types[] = (string) constant( $constant );
            }
        }
        if ( defined( 'EM_POST_TYPE_EVENT' ) ) {
            $types[] = 'event-recurring';
        }
        return $types;
    }

    public static function owns( string $post_type ): bool {
        return '' !== $post_type && in_array( $post_type, self::types(), true );
    }

    public static function has_abilities(): bool {
        return class_exists( 'EM\\API\\Abilities' ) && function_exists( 'wp_register_ability' ) && function_exists( 'wp_register_ability_category' );
    }

    public static function arm( Base_Tool $tool, bool $read_only ): void {
        self::$frames[] = array(
            'refuses' => ! $read_only && ! self::is_own_ability( $tool ),
            'refusal' => null,
        );
        if ( ! self::$hooked && array() !== self::types() ) {
            \add_filter( 'wp_insert_post_data', array( self::class, 'guard_save' ), PHP_INT_MAX, 2 );
            \add_filter( 'pre_delete_post', array( self::class, 'guard_delete' ), PHP_INT_MIN, 2 );
            \add_filter( 'pre_delete_attachment', array( self::class, 'guard_attachment_delete' ), PHP_INT_MIN, 2 );
            \add_filter( 'add_post_metadata', array( self::class, 'guard_meta' ), PHP_INT_MIN, 2 );
            \add_filter( 'update_post_metadata', array( self::class, 'guard_meta' ), PHP_INT_MIN, 2 );
            \add_filter( 'delete_post_metadata', array( self::class, 'guard_meta_delete' ), PHP_INT_MIN, 5 );
            \add_filter( 'update_post_metadata_by_mid', array( self::class, 'guard_meta_by_mid' ), PHP_INT_MIN, 2 );
            \add_filter( 'delete_post_metadata_by_mid', array( self::class, 'guard_meta_by_mid' ), PHP_INT_MIN, 2 );
            self::$hooked = true;
        }
    }

    public static function release(): void {
        array_pop( self::$frames );
        if ( array() === self::$frames && self::$hooked ) {
            \remove_filter( 'wp_insert_post_data', array( self::class, 'guard_save' ), PHP_INT_MAX );
            \remove_filter( 'pre_delete_post', array( self::class, 'guard_delete' ), PHP_INT_MIN );
            \remove_filter( 'pre_delete_attachment', array( self::class, 'guard_attachment_delete' ), PHP_INT_MIN );
            \remove_filter( 'add_post_metadata', array( self::class, 'guard_meta' ), PHP_INT_MIN );
            \remove_filter( 'update_post_metadata', array( self::class, 'guard_meta' ), PHP_INT_MIN );
            \remove_filter( 'delete_post_metadata', array( self::class, 'guard_meta_delete' ), PHP_INT_MIN );
            \remove_filter( 'update_post_metadata_by_mid', array( self::class, 'guard_meta_by_mid' ), PHP_INT_MIN );
            \remove_filter( 'delete_post_metadata_by_mid', array( self::class, 'guard_meta_by_mid' ), PHP_INT_MIN );
            self::$hooked = false;
        }
    }

    public static function refusal(): ?Detailed_Runtime_Error {
        $frame = end( self::$frames );
        return false === $frame ? null : $frame['refusal'];
    }

    public static function refuse_owned( int $post_id ): void {
        if ( self::refuses() ) {
            self::refuse_post( $post_id );
        }
    }

    public static function guard_save( $data, $postarr ) {
        if ( ! self::refuses() ) {
            return $data;
        }
        $id     = is_array( $postarr ) && ! empty( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
        $stored = $id > 0 ? (string) \get_post_type( $id ) : '';
        $type   = is_array( $data ) && isset( $data['post_type'] ) ? (string) $data['post_type'] : '';
        if ( self::owns( $stored ) ) {
            self::refuse( $id, $stored );
        }
        if ( self::owns( $type ) ) {
            self::refuse( $id, $type );
        }
        return $data;
    }

    public static function guard_delete( $delete, $post ) {
        if ( self::refuses() && is_object( $post ) && isset( $post->ID, $post->post_type ) && self::owns( (string) $post->post_type ) ) {
            self::refuse( (int) $post->ID, (string) $post->post_type );
        }
        return $delete;
    }

    public static function guard_attachment_delete( $delete, $post ) {
        if ( self::refuses() && is_object( $post ) && isset( $post->ID ) ) {
            self::refuse_post( self::owned_post_with( '_thumbnail_id', (int) $post->ID ) );
        }
        return $delete;
    }

    public static function guard_meta( $check, $object_id ) {
        if ( self::refuses() && is_numeric( $object_id ) ) {
            self::refuse_post( (int) $object_id );
        }
        return $check;
    }

    public static function guard_meta_delete( $check, $object_id, $meta_key, $meta_value, $delete_all ) {
        if ( ! self::refuses() || ! is_numeric( $object_id ) ) {
            return $check;
        }
        if ( $delete_all && is_string( $meta_key ) ) {
            self::refuse_post( self::owned_post_with( $meta_key, $meta_value ) );
            return $check;
        }
        self::refuse_post( (int) $object_id );
        return $check;
    }

    public static function guard_meta_by_mid( $check, $meta_id ) {
        if ( self::refuses() && is_numeric( $meta_id ) ) {
            $row = \get_metadata_by_mid( 'post', (int) $meta_id );
            if ( is_object( $row ) && isset( $row->post_id ) ) {
                self::refuse_post( (int) $row->post_id );
            }
        }
        return $check;
    }

    private static function is_own_ability( Base_Tool $tool ): bool {
        return $tool instanceof Dynamic_Tool && 0 === strpos( (string) $tool->get_ability(), self::ABILITY_PREFIX );
    }

    private static function refuses(): bool {
        $frame = end( self::$frames );
        return false !== $frame && $frame['refuses'];
    }

    private static function refuse_post( int $post_id ): void {
        $type = $post_id > 0 ? (string) \get_post_type( $post_id ) : '';
        if ( self::owns( $type ) ) {
            self::refuse( $post_id, $type );
        }
    }

    private static function owned_post_with( string $meta_key, $meta_value ): int {
        global $wpdb;
        $types = self::types();
        if ( ! is_object( $wpdb ) || array() === $types ) {
            return 0;
        }
        $in     = implode( ',', array_fill( 0, count( $types ), '%s' ) );
        $value  = \maybe_serialize( $meta_value );
        $match  = '' !== $value && null !== $value && false !== $value;
        $where  = $match ? 'm.meta_key = %s AND m.meta_value = %s' : 'm.meta_key = %s';
        $params = $match ? array( $meta_key, $value ) : array( $meta_key );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- one lookup before a delete; $where and $in hold only placeholders.
        $id = $wpdb->get_var( $wpdb->prepare( "SELECT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID WHERE {$where} AND p.post_type IN ($in) LIMIT 1", ...array_merge( $params, $types ) ) );
        return is_numeric( $id ) ? (int) $id : 0;
    }

    private static function refuse( int $post_id, string $type ): void {
        $what = $post_id > 0 ? sprintf( 'Post %1$d is Events Manager\'s "%2$s"', $post_id, $type ) : sprintf( 'A new post would be Events Manager\'s "%s"', $type );
        $next    = self::has_abilities() ? ' Use ' . self::TOOLS . '.' : ' Change it in Events Manager.';
        $refusal = Detailed_Runtime_Error::for_validation( $what . ', kept in its own tables, so tools cannot write it or its meta.' . $next );
        $last = array_key_last( self::$frames );
        if ( null !== $last ) {
            self::$frames[ $last ]['refusal'] = $refusal;
        }
        throw $refusal;
    }
}
