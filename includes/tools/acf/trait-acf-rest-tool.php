<?php

namespace Easy_MCP_AI\Tools\ACF;

use Easy_MCP_AI\Tools\Hidden_Post_Types;
use Easy_MCP_AI\Tools\Narrow_Term_Write;
use Easy_MCP_AI\Tools\Post_Type_Rest_Base;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Acf_Rest_Tool {

    protected function require_acf() {
        if ( ! class_exists( 'ACF' ) ) {
            throw new \RuntimeException( 'Advanced Custom Fields (ACF) is not active on this site. Note: Secure Custom Fields (SCF) uses the same ACF class name so this check covers both.' );
        }
    }

    protected function acf_options_page_argument( array $arguments ): ?string {
        if ( ! isset( $arguments['options_page'] ) || '' === $arguments['options_page'] ) {
            return null;
        }
        $slug = is_string( $arguments['options_page'] ) ? trim( $arguments['options_page'] ) : '';
        if ( '' === $slug ) {
            throw new \InvalidArgumentException( 'options_page must be the slug of an ACF options page, a string.' );
        }
        if ( isset( $arguments['post_id'] ) ) {
            throw new \InvalidArgumentException( 'Send options_page or post_id, not both: options_page reaches an ACF options page, post_id a post.' );
        }
        return $slug;
    }

    protected function acf_post_base( $value ): string {
        return Post_Type_Rest_Base::resolve( $this->validate_rest_route_segment( $value, 'post_type' ) );
    }

    protected function with_acf_post( array $arguments, int $post_id, string $verb, callable $call ) {
        return Hidden_Post_Types::run_for_post(
            $post_id,
            function () use ( $arguments, $post_id, $verb, $call ) {
                if ( 'get' === $verb ) {
                    Hidden_Post_Types::refuse_unreadable_post( $post_id );
                }
                $base = ! empty( $arguments['post_type'] ) ? $this->acf_post_base( $arguments['post_type'] ) : 'posts';
                return $call( $base, $this->acf_post_route( $base, $post_id, $verb ) );
            },
            true
        );
    }

    protected function with_acf_term( $taxonomy, int $term_id, string $verb, callable $call ) {
        $value  = $this->validate_rest_route_segment( $taxonomy, 'taxonomy' );
        $object = self::named_taxonomy( $value, $term_id );
        if ( null === $object ) {
            throw new \InvalidArgumentException( sprintf( 'Unknown taxonomy: %s. Send the taxonomy\'s name (e.g. category) or its REST base (e.g. categories).', $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $name = (string) $object->name;
        return Hidden_Post_Types::run_for_taxonomy(
            $name,
            function () use ( $object, $name, $term_id, $verb, $call ) {
                if ( 'update' === $verb ) {
                    $this->refuse_non_rest_taxonomy( $name, $object );
                } elseif ( empty( $object->show_in_rest ) ) {
                    throw new \InvalidArgumentException( sprintf( 'Taxonomy %s is not exposed in the REST API (show_in_rest is false), so the ACF fields of its terms cannot be read here.', $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                } elseif ( Hidden_Post_Types::TAXONOMY_NAMESPACE === $object->rest_namespace && ! current_user_can( $object->cap->assign_terms ) ) {
                    throw new \RuntimeException( sprintf( 'Insufficient capability for taxonomy %s.', $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                $term = get_term( $term_id, $name );
                if ( ! is_object( $term ) || is_wp_error( $term ) || ( $term->taxonomy ?? '' ) !== $name ) {
                    throw new \InvalidArgumentException( sprintf( 'No term with ID %1$d in taxonomy %2$s.', $term_id, $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                return $call( $name, Acf_Rest_Call::object_route( 'term', $term_id ) );
            }
        );
    }

    private static function named_taxonomy( string $value, int $term_id ): ?object {
        $based = static function ( object $taxonomy ) use ( $value ): bool {
            return 0 === strcasecmp( (string) ( ! empty( $taxonomy->rest_base ) ? $taxonomy->rest_base : $taxonomy->name ), $value );
        };
        $term = get_term( $term_id );
        $own  = get_taxonomy( (string) ( $term->taxonomy ?? '' ) );
        if ( is_object( $own ) && $based( $own ) ) {
            return $own;
        }
        $object = get_taxonomy( $value );
        if ( is_object( $object ) ) {
            return $object;
        }
        $all = function_exists( 'get_taxonomies' ) ? get_taxonomies( array(), 'objects' ) : array();
        foreach ( (array) $all as $candidate ) {
            if ( $based( $candidate ) ) {
                return $candidate;
            }
        }
        return null;
    }

    protected function acf_post_route( string $base, int $post_id, string $verb ): string {
        if ( null === ( Post_Type_Rest_Base::served_type( $base ) ?? Hidden_Post_Types::open_type( $base ) ) ) {
            throw new \InvalidArgumentException( self::not_a_post_type( $base, $post_id, $verb ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $route = self::post_type_route( $base, $post_id, 'get' === $verb ? 'GET' : 'POST' );
        $this->refuse_other_post_type_base( $post_id, $base, 'post_type' );
        return $route;
    }

    private static function not_a_post_type( string $base, int $id, string $verb ): string {
        if ( 0 === strcasecmp( 'users', $base ) ) {
            $tool = 'get' === $verb ? 'wp_acf_get_user_fields' : 'wp_acf_update_user_fields';
            if ( Post_Type_Tool_Hint::may_reach( $tool ) ) {
                return sprintf( 'Use %1$s with user_id %2$d: this tool reaches ACF fields on posts only, and "users" is not a post type.', $tool, $id );
            }
            return 'This tool reaches ACF fields on posts only, and "users" is not a post type.';
        }
        if ( self::is_taxonomy_base( $base ) ) {
            $tool = 'get' === $verb ? 'wp_acf_get_term_fields' : 'wp_acf_update_term_fields';
            if ( Post_Type_Tool_Hint::may_reach( $tool ) ) {
                return sprintf( 'Use %1$s with term_id %2$d: this tool reaches ACF fields on posts only, and this post_type is a taxonomy: %3$s', $tool, $id, $base );
            }
            return sprintf( 'This tool reaches ACF fields on posts only, and this post_type is a taxonomy: %s', $base );
        }
        return Post_Type_Tool_Hint::not_a_post_type( $base );
    }

    private static function is_taxonomy_base( string $base ): bool {
        if ( ! function_exists( 'get_taxonomies' ) ) {
            return false;
        }
        foreach ( (array) \get_taxonomies( array( 'show_in_rest' => true ), 'objects' ) as $name => $taxonomy ) {
            if ( ! is_object( $taxonomy ) || ( ! empty( $taxonomy->rest_namespace ) && 'wp/v2' !== $taxonomy->rest_namespace ) ) {
                continue;
            }
            $served = ! empty( $taxonomy->rest_base ) ? (string) $taxonomy->rest_base : (string) ( $taxonomy->name ?? $name );
            if ( 0 === strcasecmp( $served, $base ) ) {
                return true;
            }
        }
        return false;
    }

    protected function acf_read( $type, $id, $route ) {
        $call = Acf_Rest_Call::run(
            function () use ( $route ) {
                return $this->rest_request( 'GET', $route );
            },
            $type,
            $id,
            $route,
            false
        );
        return Acf_Reply_Masks::apply(
            array( 'acf_fields' => $call['data']['acf'] ?? array() )
                + Acf_Rest_Call::read_report( $call['data'], $call['opened'], $type ),
            $call['fields']
        );
    }

    protected function acf_write( $type, $id, $route, array $fields, bool $resave = false ) {
        Acf_Sent_Fields::refuse_rest_duplicates( $fields );
        $call = Acf_Rest_Call::run(
            function () use ( $type, $id, $route, $fields, $resave ) {
                if ( 'post' === $type ) {
                    return $this->rest_post_update( 'POST', $route, array( 'acf' => $fields ), null, (int) $id, $resave );
                }
                if ( 'term' === $type ) {
                    $request = self::build_rest_request( 'POST', $route, array( 'acf' => $fields ) );
                    return Narrow_Term_Write::dispatch(
                        $request,
                        (int) $id,
                        function () use ( $request ) {
                            return $this->dispatch_rest_request( $request );
                        }
                    );
                }
                return $this->rest_request( 'POST', $route, array( 'acf' => $fields ) );
            },
            $type,
            $id,
            $route,
            true
        );
        if ( 'term' === $type && array() !== $call['saved'] ) {
            $link = get_term_link( (int) $id );
            if ( is_string( $link ) ) {
                $this->clear_page_cache( array(), array( $link ) );
            }
        }
        return Acf_Reply_Masks::apply(
            array( 'acf_fields' => $call['data']['acf'] ?? array() )
                + Acf_Rest_Call::write_report( $fields, $call['saved'], $call['data'], $call['opened'], $type ),
            $call['fields']
        );
    }
}
