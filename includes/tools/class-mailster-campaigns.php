<?php

namespace Easy_MCP_AI\Tools;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Meta\Meta_Key_Rule;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Mailster_Campaigns {

    const POST_TYPE = 'newsletter';

    const SAFE_STATUSES = array( 'draft', 'pending', 'paused' );

    const MAILSTERS_OWN_STATUSES = array( 'queued', 'active', 'finished', 'autoresponder', 'notification', 'workflow' );

    const WRITE_TOOLS = array( 'wp_mailster_create_draft', 'wp_mailster_update_draft' );

    const META_PREFIX = '_mailster_';

    public static function owns( string $post_type ): bool {
        return self::POST_TYPE === $post_type && defined( 'MAILSTER_VERSION' );
    }

    public static function refuse_status( string $post_type, $status, ?int $post_id = null ): void {
        if ( null === $status || ! self::owns( $post_type ) ) {
            return;
        }
        $now = null !== $post_id && \current_user_can( 'edit_post', $post_id ) ? ( \get_post( $post_id )->post_status ?? null ) : null;
        if ( $now === $status ) {
            return;
        }
        if ( in_array( $now, self::MAILSTERS_OWN_STATUSES, true ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'Mailster campaign %d has the status %s, which a person changes in Mailster. Nothing was written.', $post_id, $now ) );
        }
        if ( in_array( $status, self::SAFE_STATUSES, true ) ) {
            return;
        }
        throw Detailed_Runtime_Error::for_validation( 'A Mailster campaign takes draft, pending or paused here: any other status could send it, and a person sends it in Mailster. Nothing was written.' );
    }

    public static function refuse_delete( int $post_id ): void {
        $post = \get_post( $post_id );
        if ( ! is_object( $post ) || ! self::owns( $post->post_type ) || ! in_array( $post->post_status, self::MAILSTERS_OWN_STATUSES, true ) || ! \current_user_can( 'delete_post', $post_id ) ) {
            return;
        }
        throw Detailed_Runtime_Error::for_validation( sprintf( 'Mailster campaign %d has the status %s, so a person deletes it in Mailster. Nothing was deleted.', $post_id, $post->post_status ) );
    }

    public static function while_held( int $post_id, callable $write ) {
        global $wpdb;
        if ( ! self::owns( (string) \get_post_type( $post_id ) ) ) {
            return $write();
        }
        // phpcs:disable WordPress.DB.DirectDatabaseQuery
        if ( false === $wpdb->query( 'START TRANSACTION' ) || ! self::lock( $post_id ) ) {
            $wpdb->query( 'ROLLBACK' );
            throw new \RuntimeException( sprintf( 'The database refused the lock of Mailster campaign %d. Nothing was written.', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        try {
            $done = $write();
        } catch ( \Throwable $failed ) {
            $wpdb->query( 'COMMIT' );
            throw $failed;
        }
        if ( false === $wpdb->query( 'COMMIT' ) ) {
            throw new \RuntimeException( sprintf( 'The database did not confirm the change of Mailster campaign %d. Read it again.', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        // phpcs:enable WordPress.DB.DirectDatabaseQuery
        return $done;
    }

    public static function lock( int $post_id ): bool {
        global $wpdb;
        if ( false === $wpdb->query( $wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE ID = %d FOR UPDATE", $post_id ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            return false;
        }
        \wp_cache_delete( $post_id, 'posts' );
        if ( isset( $wpdb->last_result[0] ) ) {
            \wp_cache_set( $post_id, $wpdb->last_result[0], 'posts' );
        }
        return true;
    }

    public static function write_hint( string $post_type ): string {
        $tools = self::owns( $post_type ) ? Post_Type_Tool_Hint::reachable_list( self::WRITE_TOOLS ) : '';
        return '' === $tools ? '' : 'For a Mailster campaign use ' . $tools . '. ';
    }

    public static function meta_refusal( string $type, string $key, bool $delete = false ): ?string {
        if ( ! self::owns( $type ) || 0 !== strpos( \Easy_MCP_AI\Ascii::lower( $key ), self::META_PREFIX ) ) {
            return null;
        }
        $tool = Post_Type_Tool_Hint::may_use( 'wp_mailster_update_draft' ) ? '; change the campaign with wp_mailster_update_draft' : '';
        return sprintf( '"%1$s" was not %2$s: Mailster saves a campaign\'s settings itself, some of them encoded%3$s.', $key, $delete ? 'deleted' : 'written', $tool );
    }

    public static function meta_delete_refusal( int $post_id, string $type, string $key ): ?string {
        return self::owns( $type ) ? Meta_Key_Rule::delete_refusal( $post_id, $type, $key, array( __CLASS__, 'meta_refusal' ) ) : null;
    }
}
