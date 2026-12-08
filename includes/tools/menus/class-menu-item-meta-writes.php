<?php

namespace Easy_MCP_AI\Tools\Menus;

use Easy_MCP_AI\Meta\Meta_Write_Watch;
use Easy_MCP_AI\Tools\Delete_Outcome;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Menu_Item_Meta_Writes {

    const CORE_KEYS = array(
        '_menu_item_type',
        '_menu_item_menu_item_parent',
        '_menu_item_object_id',
        '_menu_item_object',
        '_menu_item_target',
        '_menu_item_classes',
        '_menu_item_xfn',
        '_menu_item_url',
    );

    const ORPHAN_KEY = '_menu_item_orphaned';

    private $asked = array();

    private $sealed = array();

    private $unmarked = array();

    private $site = 0;

    private $watch;

    public function __construct() {
        $this->watch = new Meta_Write_Watch( 'post', array_fill_keys( self::CORE_KEYS, Meta_Write_Watch::ANY_VALUE ) );
    }

    public function during( callable $send ) {
        $this->site = (int) get_current_blog_id();
        add_filter( 'update_post_metadata', array( $this, 'record' ), PHP_INT_MAX, 4 );
        add_filter( 'add_post_metadata', array( $this, 'record' ), PHP_INT_MAX, 4 );
        add_action( 'wp_update_nav_menu_item', array( $this, 'seal' ), PHP_INT_MIN, 2 );
        add_filter( 'delete_post_metadata', array( $this, 'record_delete' ), PHP_INT_MAX, 3 );
        try {
            return $this->watch->during( $send );
        } finally {
            remove_filter( 'update_post_metadata', array( $this, 'record' ), PHP_INT_MAX );
            remove_filter( 'add_post_metadata', array( $this, 'record' ), PHP_INT_MAX );
            remove_action( 'wp_update_nav_menu_item', array( $this, 'seal' ), PHP_INT_MIN );
            remove_filter( 'delete_post_metadata', array( $this, 'record_delete' ), PHP_INT_MAX );
        }
    }

    public function record( $check, $object_id, $meta_key, $meta_value ) {
        $id = (int) $object_id;
        if ( ! ( in_array( $meta_key, self::CORE_KEYS, true ) || self::ORPHAN_KEY === $meta_key ) || (int) get_current_blog_id() !== $this->site ) {
            return $check;
        }
        if ( null !== $check && (bool) $check ) {
            unset( $this->asked[ $id ][ $meta_key ] );
        } else {
            $this->asked[ $id ][ $meta_key ] = $meta_value;
        }
        return $check;
    }

    public function seal( $menu_id, $item_id ): void {
        $id = (int) $item_id;
        if ( (int) get_current_blog_id() === $this->site ) {
            $this->sealed[ $id ] = $this->compare( $id );
            unset( $this->asked[ $id ], $this->unmarked[ $id ] );
        }
    }

    public function record_delete( $check, $object_id, $meta_key ) {
        if ( self::ORPHAN_KEY === $meta_key && (int) get_current_blog_id() === $this->site && ( null === $check || ! (bool) $check ) ) {
            $this->unmarked[ (int) $object_id ] = true;
        }
        return $check;
    }

    public function items(): array {
        return array_values( array_unique( array_merge( array_keys( $this->sealed ), array_keys( $this->asked ), array_keys( $this->unmarked ) ) ) );
    }

    public function wrote( int $id ): bool {
        return in_array( $id, $this->items(), true );
    }

    public function unstored( int $id ): ?string {
        return array_key_exists( $id, $this->sealed ) ? $this->sealed[ $id ] : $this->compare( $id );
    }

    private function compare( int $id ): ?string {
        foreach ( $this->asked[ $id ] ?? array() as $key => $value ) {
            $rows = Delete_Outcome::stored_meta_values( 'post', $id, $key );
            if ( null === $rows ) {
                return sprintf( 'its %s could not be read back', self::field( $key ) );
            }
            if ( array( (string) maybe_serialize( $value ) ) !== array_values( array_unique( $rows ) ) ) {
                return sprintf( 'its %s was not stored', self::field( $key ) );
            }
        }
        list( $dropped ) = $this->watch->verdict( $id );
        if ( array() !== $dropped ) {
            return sprintf( 'its %s was not stored', self::field( $dropped[0] ) );
        }
        if ( isset( $this->unmarked[ $id ] ) ) {
            $rows = Delete_Outcome::stored_meta_values( 'post', $id, self::ORPHAN_KEY );
            if ( null === $rows ) {
                return 'its orphan marker could not be read back';
            }
            if ( array() !== $rows ) {
                return 'it is still marked as an unsaved menu draft, which WordPress deletes';
            }
        }
        return null;
    }

    private static function field( string $key ): string {
        return array(
            '_menu_item_menu_item_parent' => 'parent',
            self::ORPHAN_KEY              => 'orphan marker',
        )[ $key ] ?? substr( $key, strlen( '_menu_item_' ) );
    }
}
