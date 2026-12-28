<?php

namespace Easy_MCP_AI\Tools;

use Easy_MCP_AI\Database_Read;
use Easy_MCP_AI\MCP\Created_Objects;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\OAuth\Scope_Map;
use Easy_MCP_AI\Rest_Routes\Dedicated_Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Theme_Posts {

    const SCOPE = 'mcp:appearance:write';

    private static $frames = array();

    private static $asked_from = null;

    public static function update_tool( string $post_type ): ?string {
        $tools = array(
            Dedicated_Tools::POST_UPDATE_TOOLS[ $post_type ] ?? null,
            Dedicated_Tools::INTEGRATION_POST_TYPES[ $post_type ]['WRITE {base}/{id}'] ?? null,
        );
        foreach ( $tools as $tool ) {
            if ( null !== $tool && in_array( $tool, Scope_Map::SCOPE_MAP[ self::SCOPE ], true ) ) {
                return $tool;
            }
        }
        return null;
    }

    public static function types(): array {
        $types = array_keys( Dedicated_Tools::POST_UPDATE_TOOLS + Dedicated_Tools::INTEGRATION_POST_TYPES );
        return array_values(
            array_filter(
                array_map( 'strval', $types ),
                static function ( string $type ): bool {
                    return null !== self::update_tool( $type );
                }
            )
        );
    }

    public static function refusal( int $post_id, string $post_type, string $doing = 'changing it', string $outcome = 'Nothing was changed.', bool $named = true ): ?Detailed_Tool_Error {
        $tool = self::update_tool( $post_type );
        return null === $tool ? null : self::refusal_for( $tool, self::lacks( $tool ), $post_id, $post_type, $doing, $outcome, $named );
    }

    private static function lacks( string $tool ): ?string {
        if ( ! class_exists( '\\Easy_MCP_AI\\MCP\\Server' ) ) {
            return null;
        }
        $frame = end( self::$frames );
        $grant = self::on_site(
            false === $frame ? (int) self::$asked_from : $frame['site'],
            static function () use ( $tool ): ?string {
                return \Easy_MCP_AI\MCP\Server::current_call_lacks_grant( $tool );
            }
        );
        if ( null !== $grant ) {
            return $grant;
        }
        $capability = \Easy_MCP_AI\MCP\Server::current_call_missing_capability( $tool );
        if ( null === $capability ) {
            return null;
        }
        if ( null !== \Easy_MCP_AI\MCP\Blocked_Capability::cause( $capability ) ) {
            return 'blocked';
        }
        return \Easy_MCP_AI\Auth\Role_Ceiling::refuses( (int) \get_current_user_id(), $capability ) ? 'role_limit' : 'capability';
    }

    private static function capability_lacking( string $lacks, string $what, string $tool, string $outcome ): string {
        $who = 'role_limit' === $lacks ? \Easy_MCP_AI\Auth\Role_Ceiling::LIMIT_NAME . ' lacks' : 'your account does not have';
        return sprintf( '%1$s needs the permission %2$s needs, which %3$s. %4$s', $what, $tool, $who, $outcome );
    }

    private static function on_site( int $blog_id, callable $read, bool $always = false ) {
        $current = \get_current_blog_id();
        $blog_id = $blog_id > 0 ? $blog_id : $current;
        if ( ( ! $always && $current === $blog_id ) || ! function_exists( 'switch_to_blog' ) ) {
            return $read();
        }
        $depth = self::switch_depth();
        try {
            \switch_to_blog( $blog_id );
            return $read();
        } finally {
            while ( self::switch_depth() > $depth ) {
                \restore_current_blog();
            }
        }
    }

    public static function switch_depth(): int {
        return count( (array) ( $GLOBALS['_wp_switched_stack'] ?? array() ) );
    }

    private static function refusal_for( string $tool, ?string $lacks, int $post_id, string $post_type, string $doing, string $outcome, bool $named ): ?Detailed_Tool_Error {
        if ( null === $lacks || Created_Objects::stored_post( $post_id ) ) {
            return null;
        }
        $what = $named ? sprintf( 'Post %1$d (%2$s) is part of the theme: %3$s', $post_id, $post_type, $doing ) : sprintf( 'This reaches a theme post you cannot see: %s', $doing );
        if ( 'capability' === $lacks || 'role_limit' === $lacks ) {
            return new Detailed_Tool_Error( self::capability_lacking( $lacks, $what, $tool, $outcome ), '' );
        }
        if ( 'blocked' === $lacks ) {
            $capability = (string) \Easy_MCP_AI\MCP\Server::current_call_missing_capability( $tool );
            return new Detailed_Tool_Error(
                sprintf( '%1$s needs the permission %2$s needs, which WordPress withholds from every role here. %3$s', $what, $tool, $outcome ),
                sprintf( '%1$s needs %2$s, which %3$s.', $tool, $capability, (string) \Easy_MCP_AI\MCP\Blocked_Capability::cause( $capability ) )
            );
        }
        if ( 'scope' === $lacks ) {
            $message = sprintf( '%1$s needs the %2$s permission, which this connection was not granted. %3$s', $what, self::SCOPE, $outcome );
            $details = Post_Type_Tool_Hint::may_reach( $tool ) ? sprintf( 'Make the change with %s, which asks the user to grant that permission.', $tool ) : '';
            return new Detailed_Tool_Error( $message, $details );
        }
        return new Detailed_Tool_Error(
            sprintf( '%1$s needs access to %2$s, which this API key does not include. %3$s', $what, $tool, $outcome ),
            sprintf( 'If the user should have it, an administrator can add %1$s to the key in wp-admin under %2$s.', $tool, \Easy_MCP_AI\Config::brand( \Easy_MCP_AI\MCP\Tool_Status::API_TOKENS_PATH ) )
        );
    }

    public static function arm( bool $writes ): void {
        if ( array() === self::$frames ) {
            \add_filter( 'wp_insert_post_data', array( self::class, 'guard_save' ), PHP_INT_MAX, 2 );
            \add_filter( 'pre_delete_post', array( self::class, 'guard_delete' ), PHP_INT_MIN, 2 );
            \add_filter( 'pre_delete_attachment', array( self::class, 'guard_attachment_delete' ), PHP_INT_MIN, 2 );
            \add_filter( 'add_post_metadata', array( self::class, 'guard_meta' ), PHP_INT_MIN, 2 );
            \add_filter( 'update_post_metadata', array( self::class, 'guard_meta' ), PHP_INT_MIN, 2 );
            \add_filter( 'delete_post_metadata', array( self::class, 'guard_meta_delete' ), PHP_INT_MIN, 5 );
            \add_filter( 'update_post_metadata_by_mid', array( self::class, 'guard_meta_by_mid' ), PHP_INT_MIN, 2 );
            \add_filter( 'delete_post_metadata_by_mid', array( self::class, 'guard_meta_by_mid' ), PHP_INT_MIN, 2 );
            \add_action( 'add_term_relationship', array( self::class, 'guard_terms' ), PHP_INT_MIN, 3 );
            \add_action( 'delete_term_relationships', array( self::class, 'guard_terms' ), PHP_INT_MIN, 3 );
            \add_action( 'pre_delete_term', array( self::class, 'guard_term_delete' ), PHP_INT_MIN, 2 );
            \add_action( 'delete_user', array( self::class, 'guard_user_delete' ), PHP_INT_MIN, 2 );
            \add_action( 'wpmu_delete_user', array( self::class, 'guard_network_user_delete' ), PHP_INT_MIN, 1 );
            \add_action( 'remove_user_from_blog', array( self::class, 'guard_site_removal' ), PHP_INT_MIN, 3 );
            \add_action( 'wp_validate_site_deletion', array( self::class, 'guard_site_validation' ), PHP_INT_MIN, 2 );
            \add_action( 'wp_uninitialize_site', array( self::class, 'guard_site_deletion' ), PHP_INT_MIN, 1 );
        }
        self::$frames[] = array(
            'refuses' => $writes,
            'refusal' => null,
            'site'    => \get_current_blog_id(),
        );
    }

    public static function release(): void {
        array_pop( self::$frames );
        if ( array() === self::$frames ) {
            \remove_filter( 'wp_insert_post_data', array( self::class, 'guard_save' ), PHP_INT_MAX );
            \remove_filter( 'pre_delete_post', array( self::class, 'guard_delete' ), PHP_INT_MIN );
            \remove_filter( 'pre_delete_attachment', array( self::class, 'guard_attachment_delete' ), PHP_INT_MIN );
            \remove_filter( 'add_post_metadata', array( self::class, 'guard_meta' ), PHP_INT_MIN );
            \remove_filter( 'update_post_metadata', array( self::class, 'guard_meta' ), PHP_INT_MIN );
            \remove_filter( 'delete_post_metadata', array( self::class, 'guard_meta_delete' ), PHP_INT_MIN );
            \remove_filter( 'update_post_metadata_by_mid', array( self::class, 'guard_meta_by_mid' ), PHP_INT_MIN );
            \remove_filter( 'delete_post_metadata_by_mid', array( self::class, 'guard_meta_by_mid' ), PHP_INT_MIN );
            \remove_action( 'add_term_relationship', array( self::class, 'guard_terms' ), PHP_INT_MIN );
            \remove_action( 'delete_term_relationships', array( self::class, 'guard_terms' ), PHP_INT_MIN );
            \remove_action( 'pre_delete_term', array( self::class, 'guard_term_delete' ), PHP_INT_MIN );
            \remove_action( 'delete_user', array( self::class, 'guard_user_delete' ), PHP_INT_MIN );
            \remove_action( 'wpmu_delete_user', array( self::class, 'guard_network_user_delete' ), PHP_INT_MIN );
            \remove_action( 'remove_user_from_blog', array( self::class, 'guard_site_removal' ), PHP_INT_MIN );
            \remove_action( 'wp_validate_site_deletion', array( self::class, 'guard_site_validation' ), PHP_INT_MIN );
            \remove_action( 'wp_uninitialize_site', array( self::class, 'guard_site_deletion' ), PHP_INT_MIN );
        }
    }

    public static function armed(): bool {
        return array() !== self::$frames;
    }

    public static function refused(): ?Detailed_Tool_Error {
        $frame = end( self::$frames );
        return false === $frame ? null : $frame['refusal'];
    }

    public static function guard_save( $data, $postarr ) {
        if ( is_array( $postarr ) && ! empty( $postarr['ID'] ) && is_numeric( $postarr['ID'] ) ) {
            self::guard( (int) $postarr['ID'], 'changing it' );
        }
        return $data;
    }

    public static function guard_delete( $delete, $post ) {
        if ( is_object( $post ) && isset( $post->ID ) ) {
            self::guard( (int) $post->ID, 'deleting it' );
        }
        return $delete;
    }

    public static function guard_attachment_delete( $delete, $post ) {
        if ( self::refuses() && is_object( $post ) && isset( $post->ID ) ) {
            self::guard_found( self::theme_posts_with( '_thumbnail_id', (int) $post->ID ), 'removing its featured image' );
        }
        return $delete;
    }

    public static function guard_meta( $check, $object_id ) {
        if ( is_numeric( $object_id ) ) {
            self::guard( (int) $object_id, 'changing its meta' );
        }
        return $check;
    }

    public static function guard_meta_delete( $check, $object_id, $meta_key, $meta_value, $delete_all ) {
        if ( $delete_all && is_string( $meta_key ) && self::refuses() ) {
            self::guard_found( self::theme_posts_with( $meta_key, $meta_value ), 'changing its meta' );
        } elseif ( is_numeric( $object_id ) ) {
            self::guard( (int) $object_id, 'changing its meta' );
        }
        return $check;
    }

    public static function guard_meta_by_mid( $check, $meta_id ) {
        global $wpdb;
        if ( ! is_numeric( $meta_id ) || ! self::refuses() || ! is_object( $wpdb ) ) {
            return $check;
        }
        $read = new Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- read before a write; get_metadata_by_mid() cannot tell a failed read from no row.
        $post_id = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_id = %d", (int) $meta_id ) );
        if ( $read->failed() ) {
            self::record( self::unread() );
        }
        if ( is_numeric( $post_id ) ) {
            self::guard( (int) $post_id, 'changing its meta' );
        }
        return $check;
    }

    public static function guard_terms( $object_id, $tt_ids, $taxonomy ): void {
        if ( is_numeric( $object_id ) && is_string( $taxonomy ) && self::is_theme_taxonomy( $taxonomy ) ) {
            self::guard( (int) $object_id, 'changing its terms' );
        }
    }

    public static function guard_term_delete( $term_id, $taxonomy ): void {
        global $wpdb;
        if ( ! is_numeric( $term_id ) || ! is_string( $taxonomy ) || ! self::refuses() || ! is_object( $wpdb ) || ! self::is_theme_taxonomy( $taxonomy ) ) {
            return;
        }
        self::guard_found( self::theme_posts( "SELECT p.ID, p.post_type FROM {$wpdb->posts} p INNER JOIN {$wpdb->term_relationships} r ON r.object_id = p.ID INNER JOIN {$wpdb->term_taxonomy} t ON t.term_taxonomy_id = r.term_taxonomy_id WHERE t.term_id = %d AND t.taxonomy = %s", array( (int) $term_id, $taxonomy ), self::types() ), 'changing its terms' );
    }

    private static function is_theme_taxonomy( string $taxonomy ): bool {
        foreach ( self::types() as $type ) {
            if ( \is_object_in_taxonomy( $type, $taxonomy ) ) {
                return true;
            }
        }
        return false;
    }

    public static function guard_user_delete( $user_id, $reassign = null ): void {
        if ( ! is_numeric( $user_id ) || ! self::refuses() ) {
            return;
        }
        $refusal = null === $reassign
            ? self::user_delete_refusal( (int) $user_id, self::deleted_with_user( (int) $user_id ) )
            : self::user_reassign_refusal( (int) $user_id );
        if ( null !== $refusal ) {
            self::record( $refusal );
        }
    }

    public static function guard_site_removal( $user_id, $blog_id = 0, $reassign = 0 ): void {
        if ( empty( $reassign ) || ! is_numeric( $user_id ) || ! self::refuses() ) {
            return;
        }
        try {
            $refusal = self::user_reassign_refusal( (int) $user_id );
        } catch ( \Throwable $e ) {
            \restore_current_blog();
            throw $e;
        }
        if ( null !== $refusal ) {
            \restore_current_blog();
            self::record( $refusal );
        }
    }

    public static function raw_write_refusal( string $doing, string $outcome = 'Nothing was changed.' ): ?Detailed_Tool_Error {
        $lacking = array();
        foreach ( self::types() as $type ) {
            $tool = (string) self::update_tool( $type );
            if ( ! array_key_exists( $tool, $lacking ) && \post_type_exists( $type ) ) {
                $lacking[ $tool ] = self::lacks( $tool );
            }
        }
        $lacking = array_filter(
            $lacking,
            static function ( ?string $lacks ): bool {
                return null !== $lacks && 'blocked' !== $lacks;
            }
        );
        if ( array() === $lacking ) {
            return null;
        }
        $what = sprintf( '%s changes theme posts with no check per post, so it', $doing );
        if ( in_array( 'scope', $lacking, true ) ) {
            return new Detailed_Tool_Error( sprintf( '%1$s needs the %2$s permission, which this connection was not granted. %3$s', $what, self::SCOPE, $outcome ), '' );
        }
        $keys = array_keys( $lacking, 'key', true );
        if ( array() !== $keys ) {
            $more  = count( $keys ) - 1;
            $named = 0 === $more ? $keys[0] : sprintf( '%1$s and %2$d more theme %3$s', $keys[0], $more, 1 === $more ? 'tool' : 'tools' );
            $all   = 1 === count( $keys ) ? $keys[0] : implode( ', ', array_slice( $keys, 0, -1 ) ) . ' and ' . end( $keys );
            return new Detailed_Tool_Error(
                sprintf( '%1$s needs access to %2$s, which this API key does not include. %3$s', $what, $named, $outcome ),
                sprintf( 'If the user should have it, an administrator can add %1$s to the key in wp-admin under %2$s.', $all, \Easy_MCP_AI\Config::brand( \Easy_MCP_AI\MCP\Tool_Status::API_TOKENS_PATH ) )
            );
        }
        return new Detailed_Tool_Error( self::capability_lacking( reset( $lacking ), $what, (string) array_key_first( $lacking ), $outcome ), '' );
    }

    public static function publish_refusal( $post ): ?Detailed_Tool_Error {
        $post_id = is_object( $post ) ? (int) ( $post->ID ?? 0 ) : ( is_scalar( $post ) || is_array( $post ) ? (int) $post : 0 );
        if ( $post_id <= 0 ) {
            return null;
        }
        $type = self::post_type_of( $post_id );
        if ( null === $type ) {
            return self::unread( 'Nothing was changed.' );
        }
        return self::refusal( $post_id, $type, 'publishing it', 'Nothing was changed.', \current_user_can( 'read_post', $post_id ) );
    }

    public static function raw_write_refusal_on( int $blog_id, string $doing ): ?Detailed_Tool_Error {
        $asked_from        = self::$asked_from;
        self::$asked_from  = $asked_from ?? \get_current_blog_id();
        try {
            return self::on_site(
                $blog_id,
                static function () use ( $doing ): ?Detailed_Tool_Error {
                    return self::raw_write_refusal( $doing );
                }
            );
        } finally {
            self::$asked_from = $asked_from;
        }
    }

    public static function guard_site_validation( $errors, $site ): void {
        self::guard_site_deletion( $site );
    }

    public static function guard_site_deletion( $site ): void {
        if ( ! self::refuses() ) {
            return;
        }
        $blog_id = is_object( $site ) ? (int) ( $site->blog_id ?? 0 ) : ( is_scalar( $site ) || is_array( $site ) ? (int) $site : 0 );
        $refusal = self::raw_write_refusal_on( $blog_id, 'Deleting a site' );
        if ( null !== $refusal ) {
            self::record( $refusal );
        }
    }

    private static function user_reassign_refusal( int $user_id ): ?Detailed_Tool_Error {
        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return null;
        }
        return self::first_refusal( self::theme_posts( "SELECT p.ID, p.post_type FROM {$wpdb->posts} p WHERE p.post_author = %d", array( $user_id ), self::types() ), 'giving it to another author' );
    }

    private static function deleted_with_user( int $user_id ): array {
        $types = array();
        foreach ( (array) \get_post_types( array(), 'names' ) as $type ) {
            $object = is_string( $type ) ? \get_post_type_object( $type ) : null;
            if ( is_object( $object ) && ( ! empty( $object->delete_with_user ) || ( ! isset( $object->delete_with_user ) && \post_type_supports( $type, 'author' ) ) ) ) {
                $types[] = $type;
            }
        }
        return array_values( array_filter( (array) \apply_filters( 'post_types_to_delete_with_user', $types, $user_id ), 'is_string' ) );
    }

    public static function guard_network_user_delete( $user_id ): void {
        if ( ! is_numeric( $user_id ) || ! self::refuses() ) {
            return;
        }
        foreach ( (array) \get_blogs_of_user( (int) $user_id ) as $blog ) {
            $blog_id = is_object( $blog ) ? (int) ( $blog->userblog_id ?? 0 ) : 0;
            $refusal = self::on_site(
                $blog_id,
                static function () use ( $user_id ): ?Detailed_Tool_Error {
                    return self::user_delete_refusal( (int) $user_id, null );
                },
                true
            );
            if ( null !== $refusal ) {
                self::record( $refusal );
            }
        }
    }

    private static function user_delete_refusal( int $user_id, ?array $types ): ?Detailed_Tool_Error {
        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return null;
        }
        $own     = null === $types ? self::types() : array_values( array_intersect( self::types(), $types ) );
        $refusal = array() === $own ? null : self::first_refusal( self::theme_posts( "SELECT p.ID, p.post_type FROM {$wpdb->posts} p WHERE p.post_author = %d", array( $user_id ), $own ), 'deleting it with its author' );
        if ( null !== $refusal || ( null !== $types && ! in_array( 'attachment', $types, true ) ) ) {
            return $refusal;
        }
        $trashed = defined( 'MEDIA_TRASH' ) && MEDIA_TRASH && defined( 'EMPTY_TRASH_DAYS' ) && EMPTY_TRASH_DAYS ? " AND a.post_status = 'trash'" : '';
        return self::first_refusal( self::theme_posts( "SELECT p.ID, p.post_type FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID INNER JOIN {$wpdb->posts} a ON a.ID = m.meta_value WHERE m.meta_key = '_thumbnail_id' AND a.post_type = 'attachment' AND a.post_author = %d{$trashed}", array( $user_id ), self::types() ), 'removing its featured image' );
    }

    private static function theme_posts_with( string $meta_key, $meta_value ): ?array {
        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return array();
        }
        $value = \maybe_serialize( $meta_value );
        $match = '' !== $value && null !== $value && false !== $value;
        $where = $match ? 'm.meta_key = %s AND m.meta_value = %s' : 'm.meta_key = %s';
        return self::theme_posts( "SELECT p.ID, p.post_type FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID WHERE {$where}", $match ? array( $meta_key, (string) $value ) : array( $meta_key ), self::types() );
    }

    private static function theme_posts( string $query, array $params, array $types ): ?array {
        global $wpdb;
        if ( array() === $types ) {
            return array();
        }
        $in   = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
        $read = new Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- read before a delete; $query and $in hold only placeholders.
        $rows = $wpdb->get_results( $wpdb->prepare( "{$query} AND p.post_type IN ( {$in} ) GROUP BY p.ID, p.post_type", ...array_merge( $params, $types ) ), ARRAY_N );
        if ( $read->failed() || ! is_array( $rows ) ) {
            return null;
        }
        $found = array();
        foreach ( $rows as $row ) {
            if ( is_array( $row ) && isset( $row[0], $row[1] ) && is_numeric( $row[0] ) ) {
                $found[] = array( (int) $row[0], (string) $row[1] );
            }
        }
        return $found;
    }

    private static function guard_found( ?array $found, string $doing ): void {
        $refusal = self::first_refusal( $found, $doing );
        if ( null !== $refusal ) {
            self::record( $refusal );
        }
    }

    private static function first_refusal( ?array $found, string $doing, string $outcome = 'It was not changed.' ): ?Detailed_Tool_Error {
        if ( null === $found ) {
            return self::unread( $outcome );
        }
        $lacks = array();
        foreach ( $found as list( $post_id, $post_type ) ) {
            $tool = self::update_tool( $post_type );
            if ( null === $tool ) {
                continue;
            }
            if ( ! array_key_exists( $tool, $lacks ) ) {
                $lacks[ $tool ] = self::lacks( $tool );
            }
            if ( null !== $lacks[ $tool ] && ! Created_Objects::stored_post( $post_id ) ) {
                return self::refusal_for( $tool, $lacks[ $tool ], $post_id, $post_type, $doing, $outcome, \current_user_can( 'read_post', $post_id ) );
            }
        }
        return null;
    }

    private static function unread( string $outcome = 'It was not changed.' ): Detailed_Tool_Error {
        return new Detailed_Tool_Error( 'The theme posts this could change could not be read, so it was refused. ' . $outcome, '' );
    }

    private static function refuses(): bool {
        $frame = end( self::$frames );
        return false !== $frame && $frame['refuses'];
    }

    private static function guard( int $post_id, string $doing ): void {
        if ( $post_id <= 0 || ! self::refuses() ) {
            return;
        }
        $type = self::post_type_of( $post_id );
        if ( null === $type ) {
            self::record( self::unread() );
        }
        $tool = self::update_tool( $type );
        if ( null === $tool ) {
            return;
        }
        $refusal = self::refusal_for( $tool, self::lacks( $tool ), $post_id, $type, $doing, 'It was not changed.', \current_user_can( 'read_post', $post_id ) );
        if ( null !== $refusal ) {
            self::record( $refusal );
        }
    }

    private static function post_type_of( int $post_id ): ?string {
        global $wpdb;
        $type = \get_post_type( $post_id );
        if ( is_string( $type ) && '' !== $type ) {
            return $type;
        }
        if ( ! is_object( $wpdb ) ) {
            return '';
        }
        $read = new Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- read before a write; get_post_type() cannot tell a failed read from no post.
        $type = $wpdb->get_var( $wpdb->prepare( "SELECT post_type FROM {$wpdb->posts} WHERE ID = %d", $post_id ) );
        return $read->failed() ? null : (string) $type;
    }

    private static function record( Detailed_Tool_Error $refusal ): void {
        $last = array_key_last( self::$frames );
        if ( null !== $last ) {
            self::$frames[ $last ]['refusal'] = $refusal;
        }
        throw $refusal;
    }
}
