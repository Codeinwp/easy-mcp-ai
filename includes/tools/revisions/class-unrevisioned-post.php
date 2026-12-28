<?php

namespace Easy_MCP_AI\Tools\Revisions;

use Easy_MCP_AI\Config;
use Easy_MCP_AI\History\Rebuild_Planner;
use Easy_MCP_AI\History\Revision_Baseline;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Unrevisioned_Post {

    public static function has_no_route( object $post ): bool {
        return ! post_type_supports( (string) $post->post_type, 'revisions' );
    }

    public static function refuse( int $post_id ): void {
        $post = get_post( $post_id );
        if ( ! is_object( $post ) || ! self::has_no_route( $post ) ) {
            return;
        }
        self::require_edit( $post );
        throw new \RuntimeException( (string) self::notice( $post ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    public static function require_edit( object $post ): void {
        if ( ! current_user_can( 'edit_post', (int) $post->ID ) ) {
            throw new \RuntimeException( 'Sorry, you are not allowed to view revisions of this post.' );
        }
    }

    public static function notice( object $post ): ?string {
        if ( Revision_Baseline::keeps_revisions( $post ) ) {
            return null;
        }
        $type   = (string) $post->post_type;
        $reason = self::has_no_route( $post )
            ? sprintf( 'WordPress keeps no revisions of post %1$d: its post type "%2$s" does not support them.', $post->ID, $type )
            : sprintf( 'WordPress keeps no new revisions of post %d: they are switched off for it.', $post->ID );
        $tools  = Config::get( 'easy_mcp_ai_change_log_enabled', true ) && Rebuild_Planner::rebuilds_type( $type )
            ? Post_Type_Tool_Hint::reachable_list( array( 'wp_history_list', 'wp_history_get' ) )
            : '';
        return '' === $tools ? $reason : $reason . sprintf( ' Change history keeps the content an edit made through this server replaced: %s.', $tools );
    }
}
