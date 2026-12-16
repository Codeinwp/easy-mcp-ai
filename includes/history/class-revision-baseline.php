<?php

namespace Easy_MCP_AI\History;

use Easy_MCP_AI\Builders\Builder_Registry;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Revision_Baseline {

    private static $frames = array();

    private static $layout_written = array();

    private static $layout_keys = null;

    public static function arm(): void {
        if ( array() === self::$frames ) {
            add_action( 'pre_post_update', array( self::class, 'before_update' ), 20, 2 );
            add_action( 'added_post_meta', array( self::class, 'meta_written' ), 10, 3 );
            add_action( 'updated_post_meta', array( self::class, 'meta_written' ), 10, 3 );
        }
        self::$frames[] = array();
    }

    public static function release(): void {
        array_pop( self::$frames );
        if ( array() === self::$frames ) {
            remove_action( 'pre_post_update', array( self::class, 'before_update' ), 20 );
            remove_action( 'added_post_meta', array( self::class, 'meta_written' ), 10 );
            remove_action( 'updated_post_meta', array( self::class, 'meta_written' ), 10 );
            self::$layout_written = array();
            self::$layout_keys    = null;
        }
    }

    public static function meta_written( $meta_id, $object_id, $meta_key ): void {
        unset( $meta_id );
        if ( null === self::$layout_keys ) {
            self::$layout_keys = array();
            foreach ( Builder_Registry::present() as $adapter ) {
                self::$layout_keys += array_fill_keys( $adapter->layout_meta_keys(), true );
            }
        }
        if ( isset( self::$layout_keys[ (string) $meta_key ] ) ) {
            self::$layout_written[ (int) $object_id ] = true;
        }
    }

    public static function before_update( $post_id, $data = array() ): void {
        if ( array() === self::$frames ) {
            return;
        }
        $post = get_post( (int) $post_id );
        if ( ! is_object( $post ) || ! isset( $post->ID ) || 'revision' === ( $post->post_type ?? '' ) || 'auto-draft' === ( $post->post_status ?? '' ) ) {
            return;
        }
        $changed = self::changed_fields( $post, is_array( $data ) ? $data : array() );
        if ( array() === $changed || isset( self::$layout_written[ (int) $post->ID ] ) ) {
            return;
        }
        $keeps       = self::keeps_revisions( $post );
        $latest_only = $keeps && 1 === (int) wp_revisions_to_keep( $post );
        if ( $keeps && ! $latest_only ) {
            self::save_revision( $post );
            return;
        }
        $frame = count( self::$frames ) - 1;
        $known = self::$frames[ $frame ][ (int) $post->ID ]['fields'] ?? array();
        self::$frames[ $frame ][ (int) $post->ID ] = array(
            'fields'      => array_values( array_unique( array_merge( $known, $changed ) ) ),
            'latest_only' => $latest_only,
        );
    }

    private static function save_revision( object $post ): void {
        $post_id = (int) $post->ID;
        $restore = static function ( $data ) use ( $post, $post_id ) {
            if ( is_array( $data ) && 'revision' === ( $data['post_type'] ?? '' ) && $post_id === (int) ( $data['post_parent'] ?? 0 ) ) {
                foreach ( array( 'post_title', 'post_content', 'post_excerpt' ) as $field ) {
                    $data[ $field ] = wp_slash( (string) ( $post->$field ?? '' ) );
                }
            }
            return $data;
        };
        $differs = static function ( $changed, $latest, $current ) use ( $post_id ) {
            if ( $changed || ! is_object( $latest ) || ! is_object( $current ) || $post_id !== (int) ( $current->ID ?? 0 ) ) {
                return $changed;
            }
            foreach ( array_keys( _wp_post_revision_fields( $current ) ) as $field ) {
                if ( (string) ( $current->$field ?? '' ) !== (string) ( $latest->$field ?? '' ) ) {
                    return true;
                }
            }
            return false;
        };
        add_filter( 'wp_insert_post_data', $restore, PHP_INT_MAX );
        add_filter( 'wp_save_post_revision_post_has_changed', $differs, PHP_INT_MIN, 3 );
        try {
            wp_save_post_revision( $post_id );
        } finally {
            remove_filter( 'wp_insert_post_data', $restore, PHP_INT_MAX );
            remove_filter( 'wp_save_post_revision_post_has_changed', $differs, PHP_INT_MIN );
        }
    }

    public static function keeps_revisions( $post ): bool {
        $post_type = isset( $post->post_type ) ? (string) $post->post_type : '';
        if ( '' !== $post_type && function_exists( 'post_type_supports' ) && ! post_type_supports( $post_type, 'revisions' ) ) {
            return false;
        }
        if ( function_exists( 'wp_revisions_enabled' ) && is_object( $post ) && ! wp_revisions_enabled( $post ) ) {
            return false;
        }
        return true;
    }

    public static function warnings(): array {
        $frame    = array() === self::$frames ? array() : self::$frames[ count( self::$frames ) - 1 ];
        $warnings = array();
        foreach ( $frame as $post_id => $entry ) {
            $fields     = $entry['fields'];
            $warnings[] = sprintf(
                $entry['latest_only']
                    ? 'WordPress keeps only the latest revision of post %1$d, so its previous %2$s %3$s not kept as a revision: this change cannot be undone from revisions.'
                    : 'WordPress keeps no revisions of post %1$d (its type does not support them, or revisions are switched off), so its previous %2$s %3$s not saved as a revision: this change cannot be undone from revisions.',
                $post_id,
                implode( ' and ', $fields ),
                1 === count( $fields ) ? 'was' : 'were'
            );
        }
        return $warnings;
    }

    private static function changed_fields( object $post, array $data ): array {
        $changed = array();
        foreach ( array_keys( _wp_post_revision_fields( $post ) ) as $field ) {
            if ( ! array_key_exists( $field, $data ) ) {
                continue;
            }
            if ( (string) ( $post->$field ?? '' ) !== (string) $data[ $field ] ) {
                $changed[] = 0 === strpos( $field, 'post_' ) ? substr( $field, 5 ) : $field;
            }
        }
        return $changed;
    }
}
