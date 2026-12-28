<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Wprm_Replies {

    const EDITS = array( 'wp-recipe-maker/update-recipe', 'wp-recipe-maker/update-recipe-rows', 'wp-recipe-maker/restore-recipe-revision' );

    const POST_TYPE = 'wprm_recipe';

    const NOT_FOUND = 'wprm_recipe_not_found';

    const DERIVED = array( 'wprm_seo', 'wprm_seo_priority', 'wprm_rating', 'wprm_rating_average', 'wprm_rating_count', 'wprm_rating_no_text_comments', 'wprm_instacart_combinations', 'wprm_metadata_cache', 'wprm_version' );

    const DERIVED_PREFIX = 'wprm_video_metadata';

    public static function before( string $slug, $input ): ?array {
        return in_array( $slug, self::EDITS, true ) ? self::stored( $input ) : null;
    }

    public static function reply( $input, $result, ?array $before ) {
        $after = null === $before || ! is_array( $result ) ? null : self::stored( $input );
        return null === $after ? $result : array( 'changed' => $before !== $after ) + $result;
    }

    private static function stored( $input ): ?array {
        $id   = is_array( $input ) && is_numeric( $input['id'] ?? null ) ? (int) $input['id'] : 0;
        $post = $id > 0 ? get_post( $id ) : null;
        if ( ! is_object( $post ) || self::POST_TYPE !== $post->post_type ) {
            return null;
        }
        $meta = array();
        foreach ( (array) get_post_meta( $id ) as $key => $values ) {
            if ( self::is_recipe_data( (string) $key ) ) {
                $meta[ $key ] = $values;
            }
        }
        ksort( $meta );
        $terms = array();
        foreach ( get_object_taxonomies( self::POST_TYPE ) as $taxonomy ) {
            $ids = wp_get_object_terms( $id, $taxonomy, array( 'fields' => 'ids' ) );
            $ids = is_array( $ids ) ? array_map( 'intval', $ids ) : array();
            sort( $ids );
            $terms[ $taxonomy ] = $ids;
        }
        return array(
            'title'   => (string) $post->post_title,
            'summary' => (string) $post->post_content,
            'meta'    => $meta,
            'terms'   => $terms,
        );
    }

    private static function is_recipe_data( string $key ): bool {
        return '_thumbnail_id' === $key
            || ( 0 === strpos( $key, 'wprm_' ) && 0 !== strpos( $key, self::DERIVED_PREFIX ) && ! in_array( $key, self::DERIVED, true ) );
    }
}
