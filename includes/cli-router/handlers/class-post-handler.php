<?php
namespace Easy_MCP_AI\Cli_Router\Handlers;

use Easy_MCP_AI\Cli_Router\Command_Handler;
use Easy_MCP_AI\Cli_Router\Context;
use Easy_MCP_AI\Cli_Router\Fetchers;
use Easy_MCP_AI\Cli_Router\Invocation;
use Easy_MCP_AI\Cli_Router\Redactor;
use Easy_MCP_AI\Cli_Router\Values;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Post_Handler extends Command_Handler {

    const MSG_READ_CAP = "Sorry, you are not allowed to do this: wp_cli_run needs the read_post capability for post %d.";

    const MSG_NO_BLOCK_PROCESSOR = "'wp post has-blocks' needs WordPress 6.9 or later through wp_cli_run: it reads the content with core's WP_Block_Processor, which this site does not have. `post has-block <id> <block-name>` checks for one block type on this version.";

    public function exists( Invocation $inv, Context $ctx ): void {
        $arg  = isset( $inv->args[0] ) ? (string) $inv->args[0] : '';
        $post = Fetchers::of( 'post' )->get( $arg );
        if ( $post ) {
            $this->require_read( $ctx, $post );
            $ctx->out->success( "Post with ID {$arg} exists." );
        } else {
            $ctx->out->halt( 1 );
        }
    }

    public function has_blocks( Invocation $inv, Context $ctx ): void {
        $post = $this->readable_post( $inv, $ctx );
        if ( ! class_exists( '\\WP_Block_Processor' ) ) {
            $ctx->out->error( self::MSG_NO_BLOCK_PROCESSOR );
        }
        if ( self::content_has_blocks( (string) $post->post_content ) ) {
            $ctx->out->success( "Post {$post->ID} contains blocks." );
        } else {
            self::answer_no( $ctx, "Post {$post->ID} does not contain blocks." );
        }
    }

    public function has_block( Invocation $inv, Context $ctx ): void {
        $post       = $this->readable_post( $inv, $ctx );
        $block_name = isset( $inv->args[1] ) ? (string) $inv->args[1] : '';
        if ( \has_block( $block_name, $post ) ) {
            $ctx->out->success( "Post {$post->ID} contains block '{$block_name}'." );
        } else {
            self::answer_no( $ctx, "Post {$post->ID} does not contain block '{$block_name}'." );
        }
    }

    public function url_to_id( Invocation $inv, Context $ctx ): void {
        $url     = isset( $inv->args[0] ) ? (string) $inv->args[0] : '';
        $post_id = \url_to_postid( $url );

        $post = $post_id ? \get_post( $post_id ) : null;

        if ( null === $post ) {
            $ctx->out->error( 'Could not get post with url ' . Redactor::url_for_message( $url, 'post url-to-id' ) . '.' );
        }
        $this->require_read( $ctx, $post );

        Values::print_value( $ctx->out, $post_id, $inv->assoc );
    }

    private function readable_post( Invocation $inv, Context $ctx ): object {
        $post = Fetchers::of( 'post' )->get_check( isset( $inv->args[0] ) ? (string) $inv->args[0] : '', $ctx->out );
        $this->require_read( $ctx, $post );
        return $post;
    }

    private static function content_has_blocks( string $content ): bool {
        if ( '' === $content ) {
            return false;
        }
        $processor = new \WP_Block_Processor( $content );
        while ( $processor->next_block() ) {
            if ( null !== $processor->get_block_type() ) {
                return true;
            }
        }
        return false;
    }

    private static function answer_no( Context $ctx, string $text ): void {
        $ctx->out->err( 'Error: ' . $text . "\n" );
        $ctx->out->halt( 1 );
    }

    private function require_read( Context $ctx, object $post ): void {
        if ( ! \current_user_can( 'read_post', (int) $post->ID ) ) {
            $ctx->out->error( sprintf( self::MSG_READ_CAP, (int) $post->ID ) );
        }
    }
}
