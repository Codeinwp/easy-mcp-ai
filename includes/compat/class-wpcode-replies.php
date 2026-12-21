<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Wpcode_Replies {

    const UPDATE_SNIPPET = 'wpcode/update-snippet';

    const SET_STATUS = 'wpcode/set-snippet-status';

    const UPDATE_HEADERS_FOOTERS = 'wpcode/update-headers-footers';

    const SITE_CODE_OPTIONS = array( 'ihaf_insert_header', 'ihaf_insert_body', 'ihaf_insert_footer' );

    const POST_TYPE = 'wpcode';

    const TAXONOMIES = array( 'wpcode_type', 'wpcode_location', 'wpcode_tags' );

    const META_PREFIX = '_wpcode_';

    const UNCHANGED = "Nothing changed: the snippet's code, title, status and settings are as they were before the call.";

    const UNCHANGED_SITE_CODE = 'Nothing changed: the site-wide header, body and footer code are as they were before the call.';

    public static function reply( string $slug, $input, $result, ?array $before ) {
        if ( null === $before || ! is_array( $result ) ) {
            return $result;
        }
        $after = self::snapshot( $slug, $input );
        if ( null === $after ) {
            return $result;
        }
        $changed = $before !== $after;
        $reply   = array( 'changed' => $changed ) + $result;
        if ( ! $changed ) {
            $reply['message'] = self::UPDATE_HEADERS_FOOTERS === $slug ? self::UNCHANGED_SITE_CODE : self::UNCHANGED;
        }
        return $reply;
    }

    public static function snapshot( string $slug, $input ): ?array {
        if ( self::UPDATE_HEADERS_FOOTERS === $slug ) {
            $code = array();
            foreach ( self::SITE_CODE_OPTIONS as $option ) {
                $code[ $option ] = get_option( $option, '' );
            }
            return $code;
        }
        if ( self::UPDATE_SNIPPET !== $slug && self::SET_STATUS !== $slug ) {
            return null;
        }
        $id = self::snippet_id( $input );
        return null === $id ? null : self::stored( $id );
    }

    private static function stored( int $id ): ?array {
        $post = get_post( $id );
        if ( ! is_object( $post ) || self::POST_TYPE !== $post->post_type ) {
            return null;
        }
        $stored = array(
            'title'  => (string) $post->post_title,
            'code'   => (string) $post->post_content,
            'status' => (string) $post->post_status,
        );
        foreach ( self::TAXONOMIES as $taxonomy ) {
            $terms = wp_get_object_terms( $id, $taxonomy, array( 'fields' => 'ids' ) );
            if ( is_wp_error( $terms ) ) {
                return null;
            }
            $terms = array_map( 'intval', (array) $terms );
            sort( $terms );
            $stored[ $taxonomy ] = $terms;
        }
        $meta = (array) get_post_meta( $id );
        ksort( $meta, SORT_STRING );
        foreach ( $meta as $key => $values ) {
            if ( 0 === strpos( (string) $key, self::META_PREFIX ) ) {
                $stored[ (string) $key ] = array_values( (array) $values );
            }
        }
        return $stored;
    }

    private static function snippet_id( $input ): ?int {
        $value = is_array( $input ) ? ( $input['id'] ?? null ) : null;
        $id    = is_scalar( $value ) ? abs( (int) $value ) : 0;
        return $id > 0 ? $id : null;
    }
}
