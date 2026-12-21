<?php

namespace Easy_MCP_AI\Tools\WooCommerce;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Product_Author {

    const POST_TYPE = 'product';

    public static function handles( string $post_type ): bool {
        return self::POST_TYPE === $post_type && ! post_type_supports( $post_type, 'author' );
    }

    public static function check( int $product_id, int $author ): void {
        $post = get_post( $product_id );
        if ( ! is_object( $post ) || self::POST_TYPE !== $post->post_type ) {
            throw new \InvalidArgumentException( sprintf( 'There is no product with ID %d. Nothing was changed.', $product_id ) );
        }
        if ( ! current_user_can( 'edit_post', $product_id ) ) {
            throw new \RuntimeException( sprintf( 'Sorry, you are not allowed to edit product %d. Nothing was changed.', $product_id ), 403 );
        }
        if ( get_current_user_id() === $author ) {
            return;
        }
        $type = get_post_type_object( self::POST_TYPE );
        $cap  = is_object( $type ) && isset( $type->cap->edit_others_posts ) ? (string) $type->cap->edit_others_posts : 'edit_others_products';
        if ( ! current_user_can( $cap ) ) {
            throw new \RuntimeException( sprintf( 'author: assigning product %1$d to another user needs the %2$s capability, which your account does not have. Nothing was changed.', $product_id, $cap ), 403 );
        }
        if ( (int) $post->post_author === $author ) {
            return;
        }
        if ( ! get_userdata( $author ) ) {
            throw new \InvalidArgumentException( sprintf( 'author: no user has ID %d. Nothing was changed.', $author ) );
        }
        if ( ! is_user_member_of_blog( $author ) ) {
            throw new \InvalidArgumentException( sprintf( 'author: user %1$d is not a member of this site, so product %2$d cannot be assigned to them. Nothing was changed.', $author, $product_id ) );
        }
    }

    public static function write( int $product_id, int $author ): bool {
        if ( self::stored( $product_id ) === $author ) {
            return false;
        }
        $saved = wp_update_post(
            array(
                'ID'            => $product_id,
                'post_author'   => $author,
                'page_template' => null,
            ),
            true
        );
        if ( is_wp_error( $saved ) || ! $saved ) {
            throw new \RuntimeException( sprintf( 'WordPress did not save the author of product %1$d: %2$s The call\'s other fields went to WordPress first and are not undone.', $product_id, is_wp_error( $saved ) ? $saved->get_error_message() : 'the save returned no post ID.' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $stored = self::stored( $product_id );
        if ( $stored !== $author ) {
            throw new \RuntimeException( sprintf( 'WordPress reported product %1$d saved, but its author is user %2$d, not %3$d: something stopped the write (a plugin filter or a database error). The call\'s other fields went to WordPress first and are not undone.', $product_id, $stored, $author ) );
        }
        return true;
    }

    private static function stored( int $product_id ): int {
        $post = get_post( $product_id );
        return is_object( $post ) && isset( $post->post_author ) ? (int) $post->post_author : 0;
    }
}
