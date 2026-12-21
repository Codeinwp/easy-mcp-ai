<?php

namespace Easy_MCP_AI\Multilingual;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Translation_Adapter {

    abstract public function id(): string;

    abstract public function label(): string;

    abstract public function is_present(): bool;

    abstract public function version(): string;

    abstract public function languages(): array;

    abstract public function is_translated_type( string $post_type ): bool;

    abstract public function language_of( int $post_id ): ?string;

    abstract public function translations_of( int $post_id ): array;

    abstract public function create_params( string $code ): array;

    abstract public function while_creating( string $code, callable $save );

    public function while_creating_term( string $code, string $taxonomy, int $parent, callable $save ) {
        unset( $code, $taxonomy, $parent );
        return $save();
    }

    abstract public function assign( array $group, string $post_type ): void;

    abstract public function read_query_vars( string $code ): array;

    abstract public function while_reading( string $code, callable $read );

    public function forget( array $post_ids ): void {
        unset( $post_ids );
    }

    public function translates_terms(): bool {
        return false;
    }

    public function is_translated_taxonomy( string $taxonomy ): bool {
        unset( $taxonomy );
        return false;
    }

    public function term_language_of( int $term_id ): ?string {
        unset( $term_id );
        return null;
    }

    public function term_translations_of( int $term_id ): array {
        unset( $term_id );
        return array();
    }

    public function assign_terms( array $group ): void {
        unset( $group );
    }

    public function forget_terms( array $term_ids ): void {
        unset( $term_ids );
    }

    public function fixed_term_language( int $term_id ): ?string {
        unset( $term_id );
        return null;
    }

    public function term_query_args( string $code ): array {
        unset( $code );
        return array();
    }

    public function refusal( string $code ): ?string {
        unset( $code );
        return null;
    }

    public function url_in( string $url, string $code ): string {
        unset( $url, $code );
        return '';
    }

    public function codes(): array {
        return array_column( $this->languages(), 'code' );
    }

    protected static function default_first( array $languages ): array {
        usort(
            $languages,
            static function ( array $a, array $b ): int {
                return (int) $b['default'] - (int) $a['default'];
            }
        );
        return $languages;
    }

    public function default_code(): string {
        foreach ( $this->languages() as $language ) {
            if ( $language['default'] ) {
                return $language['code'];
            }
        }
        return '';
    }
}
