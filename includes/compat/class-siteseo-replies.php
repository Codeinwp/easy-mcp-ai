<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Siteseo_Replies {

    const GET = 'siteseo-posts/seo-data-get';

    const UPDATE = 'siteseo-posts/seo-data-update';

    const LISTS = array( 'siteseo-posts/list-missing-seo', 'siteseo-posts/list-score' );

    const FIELDS = array(
        'title'                      => '_siteseo_titles_title',
        'description'                => '_siteseo_titles_desc',
        'canonical_url'              => '_siteseo_robots_canonical',
        'focus_keyphrase'            => '_siteseo_analysis_target_kw',
        'robots.noindex'             => '_siteseo_robots_index',
        'robots.nofollow'            => '_siteseo_robots_follow',
        'robots.noimageindex'        => '_siteseo_robots_imageindex',
        'robots.noarchive'           => '_siteseo_robots_archive',
        'robots.nosnippet'           => '_siteseo_robots_snippet',
        'social.og_title'            => '_siteseo_social_fb_title',
        'social.og_description'      => '_siteseo_social_fb_desc',
        'social.og_image'            => '_siteseo_social_fb_img',
        'social.twitter_title'       => '_siteseo_social_twitter_title',
        'social.twitter_description' => '_siteseo_social_twitter_desc',
        'social.twitter_image'       => '_siteseo_social_twitter_img',
    );

    const UNCHANGED = "Nothing changed: the post's SiteSEO values are as they were before the call.";

    public static function refusal( string $slug, $input ): ?\RuntimeException {
        $input = is_array( $input ) ? $input : array();
        if ( self::GET === $slug ) {
            $post_id = isset( $input['postId'] ) ? (int) $input['postId'] : 0;
            if ( $post_id > 0 && \get_post( $post_id ) && ! \current_user_can( 'edit_post', $post_id ) ) {
                return new \RuntimeException( sprintf( 'Sorry, you are not allowed to edit post %d, so its stored SiteSEO values cannot be read.', $post_id ) );
            }
            return null;
        }
        if ( self::UPDATE === $slug ) {
            return self::revision_refusal( $input );
        }
        return in_array( $slug, self::LISTS, true ) ? self::list_refusal( $input ) : null;
    }

    private static function revision_refusal( array $input ): ?\RuntimeException {
        $post_id = isset( $input['postId'] ) ? (int) $input['postId'] : 0;
        $parent  = $post_id > 0 ? \wp_is_post_revision( $post_id ) : false;
        if ( ! $parent ) {
            return null;
        }
        if ( ! \current_user_can( 'edit_post', $parent ) ) {
            return new \RuntimeException( sprintf( 'Sorry, you are not allowed to edit post %d.', $post_id ) );
        }
        return new \RuntimeException( sprintf( 'Nothing was changed: post %1$d is a revision of post %2$d, and SiteSEO would save its values on post %2$d. Send postId %2$d instead.', $post_id, $parent ) );
    }

    private static function list_refusal( array $input ): ?\RuntimeException {
        $types    = isset( $input['post_type'] ) && is_array( $input['post_type'] ) ? $input['post_type'] : array_values( \get_post_types( array( 'public' => true ) ) );
        $statuses = isset( $input['status'] ) && is_array( $input['status'] ) ? $input['status'] : array( 'publish' );
        $hidden   = self::first_hidden_status( self::keys( $statuses ) );
        foreach ( self::queried_types( $types ) as $type ) {
            $object = \get_post_type_object( $type );
            if ( null === $object ) {
                return new \RuntimeException( sprintf( 'Sorry, %s is not a registered post type, so its items cannot be listed.', $type ) );
            }
            if ( null === $hidden && \is_post_type_viewable( $object ) ) {
                continue;
            }
            if ( \current_user_can( $object->cap->edit_others_posts ) && \current_user_can( $object->cap->read_private_posts ) ) {
                continue;
            }
            return new \RuntimeException(
                null === $hidden
                    ? sprintf( 'Sorry, you are not allowed to list the post type %s: it has no public pages, and listing it needs the right to edit and read other users\' private items of that type.', $type )
                    : sprintf( 'Sorry, you are not allowed to list %1$s items with the status %2$s: that needs the right to edit and read other users\' private items of that type. Ask for status ["publish"] instead.', $type, '' === $hidden ? '""' : $hidden )
            );
        }
        return null;
    }

    private static function queried_types( array $types ): array {
        $types = array() === $types ? array() : self::keys( $types );
        if ( count( $types ) > 1 ) {
            return array_values( array_filter( $types, 'strlen' ) );
        }
        $type = (string) reset( $types );
        if ( empty( $type ) ) {
            return array( 'post' );
        }
        return 'any' === $type ? array_values( \get_post_types( array( 'exclude_from_search' => false ) ) ) : array( $type );
    }

    private static function keys( array $names ): array {
        $keys = array();
        foreach ( array_unique( $names ) as $name ) {
            $keys[] = \sanitize_key( is_scalar( $name ) ? (string) $name : '' );
        }
        return $keys;
    }

    public static function before( string $slug, $input ): ?array {
        $post_id = self::update_post_id( $slug, $input );
        return null === $post_id ? null : self::stored( $post_id );
    }

    public static function reply( string $slug, $input, $result, ?array $before ) {
        $post_id = self::update_post_id( $slug, $input );
        if ( null === $before || null === $post_id || ! is_array( $result ) ) {
            return $result;
        }
        $after   = self::stored( $post_id );
        $changed = array();
        foreach ( $after as $field => $rows ) {
            if ( $before[ $field ] !== $rows ) {
                $changed[] = $field;
            }
        }
        $result['changed']        = array() !== $changed;
        $result['changed_fields'] = $changed;
        if ( array() === $changed ) {
            $result['message'] = self::UNCHANGED;
        }
        return $result;
    }

    private static function update_post_id( string $slug, $input ): ?int {
        if ( self::UPDATE !== $slug || ! is_array( $input ) || ! isset( $input['postId'] ) ) {
            return null;
        }
        $post_id = (int) $input['postId'];
        return $post_id > 0 && \get_post( $post_id ) ? $post_id : null;
    }

    private static function stored( int $post_id ): array {
        $stored = array();
        foreach ( self::FIELDS as $field => $key ) {
            $rows             = \get_post_meta( $post_id, $key );
            $stored[ $field ] = is_array( $rows ) ? array_values( $rows ) : array();
        }
        return $stored;
    }

    private static function first_hidden_status( array $statuses ): ?string {
        foreach ( $statuses as $status ) {
            $status = (string) $status;
            $object = \get_post_status_object( $status );
            if ( null === $object || empty( $object->public ) ) {
                return $status;
            }
        }
        return null;
    }
}
