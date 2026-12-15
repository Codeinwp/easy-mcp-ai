<?php

namespace Easy_MCP_AI\Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Registration_Slug {

    const MAX_LENGTH = array(
        'post_type' => 20,
        'taxonomy'  => 32,
    );

    const RESERVED_POST_TYPES = array(
        'post', 'page', 'attachment', 'revision', 'nav_menu_item', 'custom_css',
        'customize_changeset', 'oembed_cache', 'user_request', 'wp_block',
        'wp_global_styles', 'wp_navigation', 'wp_template', 'wp_template_part',
        'action', 'author', 'order', 'theme',
    );

    const RESERVED_TAXONOMIES = array(
        'attachment', 'attachment_id', 'author', 'author_name', 'calendar', 'cat',
        'category', 'category__and', 'category__in', 'category__not_in',
        'category_name', 'comments_per_page', 'comments_popup', 'custom',
        'customize_messenger_channel', 'customized', 'cpage', 'day', 'debug',
        'embed', 'error', 'exact', 'feed', 'fields', 'hour', 'link_category', 'm',
        'minute', 'monthnum', 'more', 'name', 'nav_menu', 'nonce', 'nopaging',
        'offset', 'order', 'orderby', 'p', 'page', 'page_id', 'paged', 'pagename',
        'pb', 'perm', 'post', 'post__in', 'post__not_in', 'post_format',
        'post_mime_type', 'post_status', 'post_tag', 'post_type', 'posts',
        'posts_per_archive_page', 'posts_per_page', 'preview', 'robots', 's',
        'search', 'second', 'sentence', 'showposts', 'static', 'status', 'subpost',
        'subpost_id', 'tag', 'tag__and', 'tag__in', 'tag__not_in', 'tag_id',
        'tag_slug__and', 'tag_slug__in', 'taxonomy', 'tb', 'term', 'terms', 'theme',
        'title', 'type', 'types', 'w', 'withcomments', 'withoutcomments', 'year',
    );

    public static function shape_violation( string $kind, $candidate, string $field, array $reserved = array() ): ?string {
        $label = self::label( $kind );

        if ( ! is_string( $candidate ) || '' === $candidate ) {
            return sprintf( "Refused: '%s' must be a non-empty string; a %s slug of any other type breaks registration on every request.", $field, $label );
        }

        $filtered = 'post_type' === $kind && \function_exists( 'sanitize_key' ) && \sanitize_key( $candidate ) !== $candidate;
        if ( ! preg_match( '/^[a-z0-9_\-]+\z/', $candidate ) || strlen( $candidate ) > self::MAX_LENGTH[ $kind ] || $filtered ) {
            return sprintf(
                "Refused: '%s' is not a valid %s slug — use lowercase letters, digits, underscores or hyphens, at most %d characters.",
                $candidate,
                $label,
                self::MAX_LENGTH[ $kind ]
            );
        }

        if ( in_array( $candidate, $reserved, true ) || self::is_reserved( $kind, $candidate ) ) {
            return sprintf( "Refused: '%s' is a name WordPress reserves; it cannot be used as a %s slug.", $candidate, $label );
        }

        return null;
    }

    public static function is_registered( string $kind, string $candidate ): bool {
        return 'taxonomy' === $kind
            ? ( \function_exists( 'taxonomy_exists' ) && \taxonomy_exists( $candidate ) )
            : ( \function_exists( 'post_type_exists' ) && \post_type_exists( $candidate ) );
    }

    public static function label( string $kind ): string {
        return 'taxonomy' === $kind ? 'taxonomy' : 'post type';
    }

    private static function is_reserved( string $kind, string $candidate ): bool {
        $reserved = 'taxonomy' === $kind ? self::RESERVED_TAXONOMIES : self::RESERVED_POST_TYPES;
        if ( in_array( $candidate, $reserved, true ) ) {
            return true;
        }
        if ( isset( $GLOBALS['wp'] ) && is_object( $GLOBALS['wp'] ) ) {
            foreach ( array( 'public_query_vars', 'private_query_vars' ) as $prop ) {
                if ( isset( $GLOBALS['wp']->{$prop} ) && is_array( $GLOBALS['wp']->{$prop} ) && in_array( $candidate, $GLOBALS['wp']->{$prop}, true ) ) {
                    return true;
                }
            }
        }
        return false;
    }
}
