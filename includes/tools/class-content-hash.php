<?php
namespace Easy_MCP_AI\Tools;

use Easy_MCP_AI\Builders\Layout_Lock;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Content_Hash {

    const DESCRIPTION = ' `content_sha256` and `content_bytes` are the SHA-256 (hex) and byte length of post_content as stored: compare them with a later reply to tell whether the content changed without reading it again.';

    const WRITE_FIELDS = 'content_sha256, content_bytes (of post_content as stored)';

    const EXPECTED = 'expected_content_sha256';

    const LOCK_WAIT = 10;

    public static function expected_property(): array {
        return array(
            'type'        => 'string',
            'description' => 'The content_sha256 a read of this post returned. When sent, the edit is refused, with nothing changed, if the post\'s content is no longer what that read saw (a person or another call saved it since): read it again and make the edit on what it holds now.',
        );
    }

    public static function while_unchanged( int $post_id, array $arguments, callable $write ) {
        $expected = self::expected( $arguments );
        if ( ! self::may_compare( $post_id ) ) {
            return $write();
        }
        $lock = Layout_Lock::acquire_waiting( $post_id, self::LOCK_WAIT );
        try {
            if ( null !== $expected ) {
                self::refuse_changed( $post_id, $expected );
            }
            return $write();
        } finally {
            Layout_Lock::release( $post_id, $lock );
        }
    }

    public static function refuse_if_changed( int $post_id, array $arguments ): void {
        $expected = self::expected( $arguments );
        if ( null !== $expected && self::may_compare( $post_id ) ) {
            self::refuse_changed( $post_id, $expected );
        }
    }

    private static function may_compare( int $post_id ): bool {
        return current_user_can( 'edit_post', $post_id );
    }

    private static function expected( array $arguments ): ?string {
        if ( ! isset( $arguments[ self::EXPECTED ] ) ) {
            return null;
        }
        $value = $arguments[ self::EXPECTED ];
        if ( ! is_string( $value ) || 1 !== preg_match( '/^[0-9a-fA-F]{64}\z/', $value ) ) {
            throw new \InvalidArgumentException( 'expected_content_sha256 must be the 64-character content_sha256 a read of this post returned. Nothing was changed.' );
        }
        return strtolower( $value );
    }

    private static function refuse_changed( int $post_id, string $expected ): void {
        $current = self::of_post( $post_id, true )['content_sha256'];
        if ( $expected !== $current ) {
            throw new \RuntimeException( sprintf( 'Post %d changed after it was read: its content_sha256 is no longer the one sent. Nothing was changed. Read it again and make the edit on what it holds now.', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function of_post( int $post_id, bool $fresh ): array {
        if ( $fresh ) {
            wp_cache_delete( $post_id, 'posts' );
        }
        $post = get_post( $post_id );
        return is_object( $post ) ? self::of_object( $post ) : self::none();
    }

    public static function of_object( object $post ): array {
        return isset( $post->post_content ) ? self::of( (string) $post->post_content ) : self::none();
    }

    public static function of( string $content ): array {
        return array(
            'content_sha256' => hash( 'sha256', $content ),
            'content_bytes'  => strlen( $content ),
        );
    }

    public static function none(): array {
        return array(
            'content_sha256' => null,
            'content_bytes'  => null,
        );
    }
}
