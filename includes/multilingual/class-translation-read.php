<?php

namespace Easy_MCP_AI\Multilingual;

use Easy_MCP_AI\Tools\Site_Conditions;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Translation_Read {

    const ALL = 'all';

    public static function properties(): array {
        if ( ! Site_Conditions::holds( Site_Conditions::TRANSLATIONS ) ) {
            return array();
        }
        $adapter = Translation_Registry::active();
        if ( null === $adapter ) {
            return array();
        }
        return array(
            'lang' => array(
                'type'        => 'string',
                'enum'        => array_merge( $adapter->codes(), array( self::ALL ) ),
                'description' => sprintf( 'List only posts in this %1$s language, or "all" for every language. Without it the list is what %1$s shows by default%2$s. Each row carries its lang.', $adapter->label(), 'wpml' === $adapter->id() ? ' (the default language only)' : ' (every language)' ),
            ),
        );
    }

    public static function term_properties(): array {
        if ( ! Site_Conditions::holds( Site_Conditions::TRANSLATIONS ) ) {
            return array();
        }
        $adapter = Translation_Registry::active();
        if ( null === $adapter || ! $adapter->translates_terms() ) {
            return array();
        }
        return array(
            'lang' => array(
                'type'        => 'string',
                'enum'        => array_merge( $adapter->codes(), array( self::ALL ) ),
                'description' => sprintf( 'List only terms in this %s language. Without it, and with "all", the list holds every language. Each row carries its lang.', $adapter->label() ),
            ),
        );
    }

    public static function term_query_args( array $arguments, string $taxonomy ): array {
        $code = self::requested( $arguments );
        if ( null === $code ) {
            return array();
        }
        $adapter = Translation_Registry::require_active();
        if ( ! $adapter->is_translated_taxonomy( $taxonomy ) ) {
            throw new \InvalidArgumentException( sprintf( '%1$s does not translate the taxonomy "%2$s", so its terms have no language: leave lang out.', $adapter->label(), $taxonomy ) );
        }
        return $adapter->term_query_args( $code );
    }

    public static function list_terms( \WP_REST_Request $request, string $taxonomy, array $args ): \WP_REST_Response {
        if ( array() === $args ) {
            return rest_do_request( $request );
        }
        $hook   = 'rest_' . $taxonomy . '_query';
        $filter = static function ( $prepared, $current = null ) use ( $request, $args ) {
            return $current === $request && is_array( $prepared ) ? array_merge( $prepared, $args ) : $prepared;
        };
        add_filter( $hook, $filter, PHP_INT_MIN, 2 );
        try {
            return rest_do_request( $request );
        } finally {
            remove_filter( $hook, $filter, PHP_INT_MIN );
        }
    }

    public static function label_term_rows( array $rows, string $taxonomy ): array {
        $adapter = Translation_Registry::active();
        if ( null === $adapter || ! $adapter->is_translated_taxonomy( $taxonomy ) ) {
            return $rows;
        }
        foreach ( $rows as $i => $row ) {
            $rows[ $i ]['lang'] = $adapter->term_language_of( (int) $row['id'] );
        }
        return $rows;
    }

    public static function term_fields_for( int $term_id, string $taxonomy ): array {
        $adapter = Translation_Registry::active();
        if ( null === $adapter || ! $adapter->is_translated_taxonomy( $taxonomy ) ) {
            return array();
        }
        $group = $adapter->term_translations_of( $term_id );
        ksort( $group );
        return array(
            'language'     => $adapter->term_language_of( $term_id ),
            'translations' => $group,
        );
    }

    public static function requested( array $arguments ): ?string {
        if ( ! isset( $arguments['lang'] ) || '' === $arguments['lang'] ) {
            return null;
        }
        $adapter = Translation_Registry::active();
        if ( null === $adapter ) {
            throw new \InvalidArgumentException( 'lang needs WPML or Polylang, and neither is active on this site.' );
        }
        return self::ALL === $arguments['lang'] ? self::ALL : Translation_Write::code( $adapter, $arguments['lang'] );
    }

    public static function query_vars( ?string $code ): array {
        $adapter = Translation_Registry::active();
        return null === $code || null === $adapter ? array() : $adapter->read_query_vars( $code );
    }

    public static function run( ?string $code, callable $read ) {
        $adapter = Translation_Registry::active();
        return null === $code || null === $adapter ? $read() : $adapter->while_reading( $code, $read );
    }

    public static function search( \WP_REST_Request $request, ?string $code ): \WP_REST_Response {
        $vars = self::query_vars( $code );
        if ( array() === $vars ) {
            return rest_do_request( $request );
        }
        $filter = static function ( $args, $current ) use ( $request, $vars ) {
            return $current === $request && is_array( $args ) ? array_merge( $args, $vars ) : $args;
        };
        add_filter( 'rest_post_search_query', $filter, 10, 2 );
        try {
            return rest_do_request( $request );
        } finally {
            remove_filter( 'rest_post_search_query', $filter, 10 );
        }
    }

    public static function label_rows( array $rows ): array {
        $adapter = Translation_Registry::active();
        if ( null === $adapter ) {
            return $rows;
        }
        foreach ( $rows as $i => $row ) {
            if ( is_array( $row ) && isset( $row['id'] ) ) {
                $rows[ $i ]['lang'] = $adapter->language_of( (int) $row['id'] );
            }
        }
        return $rows;
    }

    public static function fields_for( int $post_id ): array {
        $adapter = Translation_Registry::active();
        $type    = (string) get_post_type( $post_id );
        if ( null === $adapter || '' === $type || ! $adapter->is_translated_type( $type ) ) {
            return array();
        }
        return array(
            'language'     => $adapter->language_of( $post_id ),
            'translations' => self::readable( $adapter->translations_of( $post_id ) ),
        );
    }

    public static function readable( array $group ): array {
        $out = array_filter(
            $group,
            static function ( int $id ): bool {
                return current_user_can( 'read_post', $id );
            }
        );
        ksort( $out );
        return $out;
    }
}
