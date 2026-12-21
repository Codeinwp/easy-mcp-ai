<?php

namespace Easy_MCP_AI\Multilingual;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Polylang_Adapter extends Translation_Adapter {

    public function id(): string {
        return 'polylang';
    }

    public function label(): string {
        return 'Polylang';
    }

    public function is_present(): bool {
        return function_exists( 'pll_languages_list' )
            && function_exists( 'pll_save_post_translations' )
            && function_exists( 'PLL' )
            && array() !== (array) \pll_languages_list();
    }

    public function version(): string {
        return defined( 'POLYLANG_VERSION' ) ? (string) constant( 'POLYLANG_VERSION' ) : '';
    }

    public function languages(): array {
        $codes   = array_values( array_map( 'strval', (array) \pll_languages_list( array( 'fields' => 'slug' ) ) ) );
        $names   = array_values( (array) \pll_languages_list( array( 'fields' => 'name' ) ) );
        $locales = array_values( (array) \pll_languages_list( array( 'fields' => 'locale' ) ) );
        $default = function_exists( 'pll_default_language' ) ? (string) \pll_default_language() : '';
        $list    = array();
        foreach ( $codes as $i => $code ) {
            $list[] = array(
                'code'    => $code,
                'name'    => (string) ( $names[ $i ] ?? $code ),
                'locale'  => (string) ( $locales[ $i ] ?? '' ),
                'default' => $code === $default,
            );
        }
        return self::default_first( $list );
    }

    public function is_translated_type( string $post_type ): bool {
        return function_exists( 'pll_is_translated_post_type' ) && (bool) \pll_is_translated_post_type( $post_type );
    }

    public function language_of( int $post_id ): ?string {
        $code = function_exists( 'pll_get_post_language' ) ? \pll_get_post_language( $post_id ) : false;
        return is_string( $code ) && '' !== $code ? $code : null;
    }

    public function translations_of( int $post_id ): array {
        return self::group( function_exists( 'pll_get_post_translations' ) ? (array) \pll_get_post_translations( $post_id ) : array() );
    }

    private static function group( array $group ): array {
        $out = array();
        foreach ( $group as $code => $id ) {
            if ( is_string( $code ) && (int) $id > 0 ) {
                $out[ $code ] = (int) $id;
            }
        }
        return $out;
    }

    public function create_params( string $code ): array {
        return array( 'lang' => $code );
    }

    public function while_creating( string $code, callable $save ) {
        unset( $code );
        $polylang = function_exists( 'PLL' ) ? \PLL() : null;
        $had      = is_object( $polylang ) && property_exists( $polylang, 'curlang' );
        $before   = $had ? $polylang->curlang : null;
        try {
            return $save();
        } finally {
            if ( $had ) {
                $polylang->curlang = $before;
            }
        }
    }

    public function assign( array $group, string $post_type ): void {
        unset( $post_type );
        foreach ( $group as $code => $post_id ) {
            if ( $this->language_of( $post_id ) !== $code ) {
                \pll_set_post_language( $post_id, $code );
            }
        }
        \pll_save_post_translations( $group );
    }

    public function forget( array $post_ids ): void {
        foreach ( $post_ids as $post_id ) {
            $type = get_post_type( $post_id );
            if ( is_string( $type ) && '' !== $type ) {
                clean_object_term_cache( $post_id, $type );
            }
        }
        self::forget_groups( $post_ids, 'post_translations' );
    }

    private static function forget_groups( array $ids, string $taxonomy ): void {
        wp_cache_delete( 'last_changed', 'terms' );
        $groups = array();
        foreach ( $ids as $id ) {
            $found  = wp_get_object_terms( $id, $taxonomy, array( 'fields' => 'ids' ) );
            $groups = array_merge( $groups, is_array( $found ) ? array_map( 'intval', $found ) : array() );
        }
        if ( array() !== $groups ) {
            clean_term_cache( array_values( array_unique( $groups ) ), $taxonomy );
        }
    }

    public function while_creating_term( string $code, string $taxonomy, int $parent, callable $save ) {
        $polylang = function_exists( 'PLL' ) ? \PLL() : null;
        $language = is_object( $polylang ) && isset( $polylang->model ) ? $polylang->model->get_language( $code ) : false;
        if ( ! is_object( $language ) ) {
            return $this->while_creating( $code, $save );
        }
        $answer_language = static function ( $found, $tax = '' ) use ( $language, $taxonomy ) {
            return ! is_object( $found ) && $tax === $taxonomy ? $language : $found;
        };
        $answer_parent   = static function ( $found, $tax = '' ) use ( $parent, $taxonomy ) {
            return empty( $found ) && $tax === $taxonomy ? $parent : $found;
        };
        add_filter( 'pll_inserted_term_language', $answer_language, 10, 2 );
        add_filter( 'pll_inserted_term_parent', $answer_parent, 10, 2 );
        try {
            return $this->while_creating( $code, $save );
        } finally {
            remove_filter( 'pll_inserted_term_language', $answer_language, 10 );
            remove_filter( 'pll_inserted_term_parent', $answer_parent, 10 );
        }
    }

    public function translates_terms(): bool {
        return function_exists( 'pll_is_translated_taxonomy' )
            && function_exists( 'pll_get_term_language' )
            && function_exists( 'pll_get_term_translations' )
            && function_exists( 'pll_set_term_language' )
            && function_exists( 'pll_save_term_translations' );
    }

    public function is_translated_taxonomy( string $taxonomy ): bool {
        return $this->translates_terms() && (bool) \pll_is_translated_taxonomy( $taxonomy );
    }

    public function term_language_of( int $term_id ): ?string {
        $code = $this->translates_terms() ? \pll_get_term_language( $term_id ) : false;
        return is_string( $code ) && '' !== $code ? $code : null;
    }

    public function term_translations_of( int $term_id ): array {
        return self::group( $this->translates_terms() ? (array) \pll_get_term_translations( $term_id ) : array() );
    }

    public function assign_terms( array $group ): void {
        foreach ( $group as $code => $term_id ) {
            if ( $this->term_language_of( $term_id ) !== $code ) {
                \pll_set_term_language( $term_id, $code );
            }
        }
        \pll_save_term_translations( $group );
    }

    public function forget_terms( array $term_ids ): void {
        if ( array() !== $term_ids ) {
            clean_object_term_cache( $term_ids, 'term' );
        }
        self::forget_groups( $term_ids, 'term_translations' );
    }

    public function fixed_term_language( int $term_id ): ?string {
        $polylang = function_exists( 'PLL' ) ? \PLL() : null;
        $defaults = is_object( $polylang ) && isset( $polylang->default_term ) ? $polylang->default_term : null;
        if ( ! is_object( $defaults ) || ! method_exists( $defaults, 'is_default_term' ) || ! $defaults->is_default_term( $term_id ) ) {
            return null;
        }
        return sprintf( 'Term %d is the default category or one of its translations, and Polylang keeps the language of those fixed.', $term_id );
    }

    public function term_query_args( string $code ): array {
        return array( 'lang' => 'all' === $code ? '' : $code );
    }

    public function read_query_vars( string $code ): array {
        return 'all' === $code ? array() : array( 'lang' => $code );
    }

    public function while_reading( string $code, callable $read ) {
        unset( $code );
        return $read();
    }

    public function refusal( string $code ): ?string {
        $capabilities = '\\WP_Syntex\\Polylang\\Capabilities\\Capabilities';
        if ( ! class_exists( $capabilities ) || ! method_exists( $capabilities, 'get_user' ) ) {
            return null;
        }
        $polylang = function_exists( 'PLL' ) ? \PLL() : null;
        $model    = is_object( $polylang ) && isset( $polylang->model ) ? $polylang->model : null;
        $language = is_object( $model ) && method_exists( $model, 'get_language' ) ? $model->get_language( $code ) : null;
        $user     = $capabilities::get_user();
        if ( ! is_object( $language ) || ! is_object( $user ) || ! method_exists( $user, 'can_translate' ) ) {
            return null;
        }
        return $user->can_translate( $language )
            ? null
            : sprintf( 'Polylang does not let this account translate into %s.', $code );
    }

    public function url_in( string $url, string $code ): string {
        $polylang = function_exists( 'PLL' ) ? \PLL() : null;
        $links    = is_object( $polylang ) && isset( $polylang->links_model ) ? $polylang->links_model : null;
        if ( ! $links instanceof \PLL_Links_Abstract_Domain ) {
            return '';
        }
        return (string) $links->add_language_to_link( $links->remove_language_from_link( $url ), $code );
    }
}
