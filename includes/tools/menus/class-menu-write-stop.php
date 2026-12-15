<?php

namespace Easy_MCP_AI\Tools\Menus;

use Easy_MCP_AI\Database_Read;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Server;
use Easy_MCP_AI\MCP\Wp_Die_Refusal;
use Easy_MCP_AI\MCP\Wp_Die_Trap;
use Easy_MCP_AI\Text_Redactor;
use Easy_MCP_AI\Tools\Delete_Outcome;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Menu_Write_Stop {

    const META = array(
        'type'      => '_menu_item_type',
        'object'    => '_menu_item_object',
        'object_id' => '_menu_item_object_id',
        'url'       => '_menu_item_url',
        'parent'    => '_menu_item_menu_item_parent',
    );

    public static function create( callable $write, string $tool, int $menu_id, array $sent ) {
        $site = (int) get_current_blog_id();
        try {
            return Wp_Die_Trap::run( $write, $tool );
        } catch ( Wp_Die_Refusal $e ) {
            throw self::created_refusal( $e, $tool, $menu_id, $site, $sent );
        }
    }

    public static function existing( callable $write, string $tool, int $item_id, string $doing ) {
        $site = (int) get_current_blog_id();
        try {
            return Wp_Die_Trap::run( $write, $tool );
        } catch ( Wp_Die_Refusal $e ) {
            throw self::existing_refusal( $e, $tool, $item_id, $doing, $site );
        }
    }

    public static function error_text( \Exception $e ): string {
        if ( ! $e instanceof Wp_Die_Refusal ) {
            return $e->getMessage();
        }
        return Server::sanitize_error_message( Text_Redactor::redact( $e->getMessage(), false ) ) . ' ' . Server::sanitize_error_message( Text_Redactor::redact( $e->get_details(), false ), Detailed_Tool_Error::MAX_DETAILS );
    }

    private static function created_refusal( Wp_Die_Refusal $e, string $tool, int $menu_id, int $site, array $sent ): Wp_Die_Refusal {
        $list = Post_Type_Tool_Hint::may_reach( 'wp_list_menu_items' )
            ? sprintf( 'List menu %d\'s items with wp_list_menu_items before retrying.', $menu_id )
            : sprintf( 'Check menu %d\'s items before retrying.', $menu_id );
        $ids = self::created_items( $e, $site );
        if ( array() === $ids ) {
            return self::refusal( $e, sprintf( '%1$s was stopped by %2$s before it finished, and no new menu item was seen. %3$s', $tool, $e->stopped_by(), $list ), '' );
        }
        $requested = array();
        try {
            foreach ( $ids as $id ) {
                $stored = self::stored( $id, $site );
                if ( null !== $stored && self::is_requested( $stored, $sent, $menu_id ) ) {
                    $requested[] = $stored;
                }
            }
        } catch ( \RuntimeException $read ) {
            $which = 1 === count( $ids ) ? 'new menu item ' . $ids[0] : 'new menu items ' . implode( ', ', $ids );
            return self::refusal( $e, sprintf( '%1$s was stopped by %2$s before it finished, and %3$s could not be read back. %4$s', $tool, $e->stopped_by(), $which, $list ), '', self::post_keys( $ids ) );
        }
        if ( 1 !== count( $requested ) ) {
            return self::refusal( $e, sprintf( '%1$s was stopped by %2$s before it finished, and %3$s. %4$s', $tool, $e->stopped_by(), array() === $requested ? 'no new menu item with the fields it sent is stored' : 'more than one new menu item has the fields it sent', $list ), '' );
        }
        $stored = $requested[0];
        $named  = self::post_keys( array( $stored['id'] ) );
        if ( 'trash' === $stored['status'] ) {
            return self::refusal(
                $e,
                sprintf( '%1$s was stopped by %2$s after it created menu item %3$d, which is now in the Trash. Do not create it again before checking it (details).', $tool, $e->stopped_by(), $stored['id'] ),
                self::as_stored( $stored ) . ' Nothing the call does after the create ran.',
                $named
            );
        }
        return self::refusal(
            $e,
            sprintf( '%1$s was stopped by %2$s after it created menu item %3$d. Do not create it again%4$s.', $tool, $e->stopped_by(), $stored['id'], self::change_or_delete() ),
            self::as_stored( $stored ) . ' Nothing the call does after the create ran.',
            $named
        );
    }

    private static function created_items( Wp_Die_Refusal $e, int $site ): array {
        $ids = array();
        foreach ( $e->created() as $object ) {
            if ( 'post' === $object['kind'] && 'nav_menu_item' === $object['type'] && $site === $object['site'] ) {
                $ids[] = $object['id'];
            }
        }
        return $ids;
    }

    private static function post_keys( array $ids ): array {
        return array_map(
            static function ( int $id ): string {
                return 'post:' . $id;
            },
            $ids
        );
    }

    private static function is_requested( array $stored, array $sent, int $menu_id ): bool {
        if ( (int) ( $sent['menu_order'] ?? 0 ) !== $stored['menu_order'] || ( 0 !== $stored['menu_id'] && $menu_id !== $stored['menu_id'] ) ) {
            return false;
        }
        if ( '' === $stored['type'] ) {
            return true;
        }
        if ( (string) ( $sent['type'] ?? 'custom' ) !== $stored['type'] ) {
            return false;
        }
        foreach ( 'custom' === $stored['type'] ? array( 'url' ) : array( 'object', 'object_id' ) as $field ) {
            if ( isset( $sent[ $field ] ) && ! in_array( $stored[ $field ], array( '', 0 ), true ) && (string) $sent[ $field ] !== (string) $stored[ $field ] ) {
                return false;
            }
        }
        return true;
    }

    private static function existing_refusal( Wp_Die_Refusal $e, string $tool, int $item_id, string $doing, int $site ): Wp_Die_Refusal {
        $stopped = sprintf( '%1$s was stopped by %2$s while %3$s menu item %4$d', $tool, $e->stopped_by(), $doing, $item_id );
        try {
            $stored = self::stored( $item_id, $site );
        } catch ( \RuntimeException $read ) {
            $read_it = Post_Type_Tool_Hint::may_reach( 'wp_list_menu_items' ) ? 'Read it with wp_list_menu_items before retrying.' : 'Read it again before retrying.';
            return self::refusal( $e, $stopped . ', which could not be read back. ' . $read_it, '' );
        }
        if ( null === $stored ) {
            return self::refusal( $e, $stopped . ', which is no longer stored.', 'Nothing the call does after that ran.' );
        }
        $now = 'trash' === $stored['status'] ? ', which is now in the Trash. Check it (details) before retrying.' : '. Check the item as stored now (details) before retrying.';
        return self::refusal( $e, $stopped . $now, self::as_stored( $stored ) . ' Nothing the call does after that ran.' );
    }

    private static function change_or_delete(): string {
        $change = Post_Type_Tool_Hint::may_reach( 'wp_update_menu_item' );
        $delete = Post_Type_Tool_Hint::may_reach( 'wp_delete_menu_item' );
        if ( $change && $delete ) {
            return ': change it with wp_update_menu_item or delete it with wp_delete_menu_item';
        }
        if ( $change ) {
            return ': change it with wp_update_menu_item';
        }
        return $delete ? ': delete it with wp_delete_menu_item' : '';
    }

    private static function refusal( Wp_Die_Refusal $e, string $message, string $after, array $named = array() ): Wp_Die_Refusal {
        return new Wp_Die_Refusal( $message, trim( $e->said() . ' ' . $after ), $e->stopped_by(), $e->said(), '', $e->created(), $named );
    }

    private static function as_stored( array $stored ): string {
        $stored['url'] = (string) Text_Redactor::redact( $stored['url'], false );
        return sprintf( 'Menu item %1$d as stored: %2$s.', $stored['id'], (string) wp_json_encode( $stored, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
    }

    private static function stored( int $id, int $site ): ?array {
        if ( (int) get_current_blog_id() === $site ) {
            return self::stored_here( $id );
        }
        switch_to_blog( $site );
        try {
            return self::stored_here( $id );
        } finally {
            restore_current_blog();
        }
    }

    private static function stored_here( int $id ): ?array {
        $label = 'menu item ' . $id;
        wp_cache_delete( $id, 'posts' );
        $post = Delete_Outcome::read_back(
            static function () use ( $id ) {
                return get_post( $id );
            },
            $label
        );
        if ( ! is_object( $post ) || 'nav_menu_item' !== ( $post->post_type ?? '' ) ) {
            return null;
        }
        $meta = array();
        foreach ( self::META as $field => $key ) {
            $rows = Delete_Outcome::stored_meta_values( 'post', $id, $key );
            if ( null === $rows ) {
                throw new \RuntimeException( sprintf( 'The %1$s of %2$s could not be read back.', $field, $label ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $meta[ $field ] = (string) ( $rows[0] ?? '' );
        }
        $menus = self::stored_menus( $id );
        if ( null === $menus ) {
            throw new \RuntimeException( sprintf( 'The menu of %s could not be read back.', $label ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'id'         => $id,
            'menu_id'    => $menus[0] ?? 0,
            'status'     => (string) ( $post->post_status ?? '' ),
            'title'      => (string) ( $post->post_title ?? '' ),
            'url'        => $meta['url'],
            'type'       => $meta['type'],
            'object'     => $meta['object'],
            'object_id'  => (int) $meta['object_id'],
            'parent'     => (int) $meta['parent'],
            'menu_order' => (int) ( $post->menu_order ?? 0 ),
        );
    }

    private static function stored_menus( int $id ): ?array {
        global $wpdb;
        $read = new Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the stored relationship is the answer; a cache or filter could stand in for it.
        $ids = $wpdb->get_col( $wpdb->prepare( "SELECT tt.term_id FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tr.object_id = %d AND tt.taxonomy = %s ORDER BY tt.term_id", $id, 'nav_menu' ) );
        if ( $read->failed() ) {
            return null;
        }
        return array_map( 'intval', is_array( $ids ) ? $ids : array() );
    }
}
