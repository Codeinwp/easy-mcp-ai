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

    private static $acf_row = null;

    private static $acf_posts = array();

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
            \add_filter( 'add_post_metadata', array( self::class, 'guard_meta' ), PHP_INT_MIN, 3 );
            \add_filter( 'update_post_metadata', array( self::class, 'guard_meta' ), PHP_INT_MIN, 3 );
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

    public static function refuse_acf_write( int $post_id, array $names, bool $resave ): void {
        $type = self::known_type( $post_id );
        if ( '' === $type ) {
            return;
        }
        if ( $resave ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'Post %1$d is Events Manager\'s "%2$s", which only Events Manager saves. Send the call without resave to write the ACF fields alone.', $post_id, $type ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        foreach ( $names as $name ) {
            foreach ( array( $name => false, '_' . $name => true ) as $key => $reference ) {
                if ( self::is_own_row( $post_id, (string) $key, $reference ) ) {
                    throw self::own_row_refusal( $post_id, (string) $key ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
            }
        }
    }

    public static function with_acf_values( callable $call ) {
        \add_filter( 'acf/pre_update_metadata', array( self::class, 'note_acf_update' ), PHP_INT_MAX, 5 );
        \add_filter( 'acf/pre_delete_metadata', array( self::class, 'note_acf_delete' ), PHP_INT_MAX, 4 );
        self::$acf_posts = array();
        try {
            return $call();
        } finally {
            \remove_filter( 'acf/pre_update_metadata', array( self::class, 'note_acf_update' ), PHP_INT_MAX );
            \remove_filter( 'acf/pre_delete_metadata', array( self::class, 'note_acf_delete' ), PHP_INT_MAX );
            self::$acf_row = null;
            foreach ( array_keys( self::$acf_posts ) as $post_id ) {
                self::forget_cached( $post_id );
            }
            self::$acf_posts = array();
        }
    }

    public static function note_acf_update( $pre, $post_id, $name, $value, $hidden = false ) {
        self::$acf_row = null === $pre && is_string( $name ) ? array( 'key' => ( $hidden ? '_' : '' ) . $name, 'reference' => (bool) $hidden ) : null;
        return $pre;
    }

    public static function note_acf_delete( $pre, $post_id, $name, $hidden = false ) {
        return self::note_acf_update( $pre, $post_id, $name, null, $hidden );
    }

    public static function is_repeating( int $post_id ): bool {
        return self::is_repeating_type( self::known_type( $post_id ) );
    }

    public static function is_repeating_type( string $post_type ): bool {
        if ( ! self::owns( $post_type ) ) {
            return false;
        }
        $types = is_callable( array( 'EM\\Archetypes', 'get_cpts' ) ) ? (array) \EM\Archetypes::get_cpts( array(), array( 'repeating' ) ) : array( 'event-recurring' );
        return in_array( $post_type, $types, true );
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

    public static function guard_meta( $check, $object_id, $meta_key = '' ) {
        if ( self::refuses() && is_numeric( $object_id ) && ! self::is_acf_write( (int) $object_id, $meta_key ) ) {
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
        if ( ! self::is_acf_write( (int) $object_id, $meta_key ) ) {
            self::refuse_post( (int) $object_id );
        }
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

    private static function is_acf_write( int $post_id, $meta_key ): bool {
        if ( null === self::$acf_row || self::$acf_row['key'] !== $meta_key || ! self::owns( (string) \get_post_type( $post_id ) ) ) {
            return false;
        }
        if ( self::is_own_row( $post_id, $meta_key, self::$acf_row['reference'] ) ) {
            throw self::kept( self::own_row_refusal( $post_id, $meta_key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        self::$acf_posts[ $post_id ] = true;
        return true;
    }

    private static function is_own_row( int $post_id, string $key, bool $reference ): bool {
        if ( 0 !== strpos( $key, '_' ) ) {
            return false;
        }
        foreach ( array( 'EM_Event', 'EM_Location' ) as $class ) {
            $fields = class_exists( $class ) ? ( get_class_vars( $class )['fields'] ?? array() ) : array();
            if ( is_array( $fields ) && isset( $fields[ substr( $key, 1 ) ] ) ) {
                return true;
            }
        }
        if ( ! $reference ) {
            return false;
        }
        $stored = \get_post_meta( $post_id, $key, true );
        return '' !== $stored && ! ( is_string( $stored ) && 0 === strpos( $stored, 'field_' ) );
    }

    private static function forget_cached( int $post_id ): void {
        foreach ( array( 'em_events', 'em_locations' ) as $group ) {
            $id = \wp_cache_get( $post_id, $group . '_ids' );
            if ( is_scalar( $id ) && $id ) {
                \wp_cache_delete( $id, $group );
                \wp_cache_delete( (int) $id, $group );
            }
        }
    }

    private static function known_type( int $post_id ): string {
        $type = $post_id > 0 ? (string) \get_post_type( $post_id ) : '';
        if ( ! self::owns( $type ) || ! \get_post_type_object( $type ) ) {
            return '';
        }
        return \current_user_can( 'edit_post', $post_id ) || \current_user_can( 'read_post', $post_id ) ? $type : '';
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
        throw self::kept( self::refusal_of( $post_id, $type ) );
    }

    private static function kept( Detailed_Runtime_Error $refusal ): Detailed_Runtime_Error {
        $last = array_key_last( self::$frames );
        if ( null !== $last ) {
            self::$frames[ $last ]['refusal'] = $refusal;
        }
        return $refusal;
    }

    private static function own_row_refusal( int $post_id, string $key ): Detailed_Runtime_Error {
        return Detailed_Runtime_Error::for_validation( sprintf( 'An ACF field cannot be saved on post %1$d: Events Manager keeps its own data in "%2$s", which the field would overwrite. Rename the field in ACF.', $post_id, $key ) );
    }

    private static function refusal_of( int $post_id, string $type ): Detailed_Runtime_Error {
        $what = $post_id > 0 ? sprintf( 'Post %1$d is Events Manager\'s "%2$s"', $post_id, $type ) : sprintf( 'A new post would be Events Manager\'s "%s"', $type );
        $next = self::has_abilities() ? ' Use ' . self::TOOLS . '.' : ' Change it in Events Manager.';
        return Detailed_Runtime_Error::for_validation( $what . ', kept in its own tables, so tools cannot write it or its meta.' . $next );
    }
}
