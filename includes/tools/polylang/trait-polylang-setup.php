<?php
namespace Easy_MCP_AI\Tools\Polylang;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Tools\Integration_State;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Polylang_Setup {

    public function get_category() {
        return 'polylang';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    protected function require_polylang(): void {
        if ( ! function_exists( 'PLL' ) || Integration_State::polylang_rest_api_missing() ) {
            throw new \RuntimeException( 'Polylang is not active on this site, or is older than 3.7, whose REST API these tools use. Install and activate Polylang.' );
        }
    }

    protected function polylang_languages(): array {
        $rows = $this->rest_request( 'GET', '/pll/v1/languages' );
        $out  = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row ) {
            if ( is_array( $row ) ) {
                $out[] = self::language_row( $row );
            }
        }
        usort(
            $out,
            static function ( array $a, array $b ): int {
                return array( $b['default'] ? 1 : 0, $a['order'] ) <=> array( $a['default'] ? 1 : 0, $b['order'] );
            }
        );
        return $out;
    }

    protected static function language_row( array $row ): array {
        $props = is_array( $row['term_props'] ?? null ) ? $row['term_props'] : array();
        return array(
            'code'      => (string) ( $row['slug'] ?? '' ),
            'name'      => (string) ( $row['name'] ?? '' ),
            'locale'    => (string) ( $row['locale'] ?? '' ),
            'rtl'       => ! empty( $row['is_rtl'] ),
            'flag_code' => (string) ( $row['flag_code'] ?? '' ),
            'default'   => ! empty( $row['is_default'] ),
            'order'     => (int) ( $row['term_group'] ?? 0 ),
            'posts'     => (int) ( $props['language']['count'] ?? 0 ),
            'terms'     => (int) ( $props['term_language']['count'] ?? 0 ),
            'home_url'  => (string) ( $row['home_url'] ?? '' ),
        );
    }

    protected function send_language( string $route, array $params ) {
        $before = $this->language_state();
        try {
            return $this->rest_request( 'POST', $route, $params );
        } catch ( \RuntimeException $refusal ) {
            $outcome = $this->language_state() === $before
                ? 'Nothing was changed.'
                : 'The languages of the site changed all the same' . ( Post_Type_Tool_Hint::may_reach( 'wp_polylang_get_settings' ) ? ': read them with wp_polylang_get_settings.' : '.' );
            throw new \RuntimeException( Refusal_Text::fit( 'Polylang refused the language: %1$s. %2$s', array( rtrim( $refusal->getMessage(), '. ' ), $outcome ) ), $refusal->getCode() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private function language_state(): array {
        $terms = get_terms(
            array(
                'taxonomy'   => 'language',
                'hide_empty' => false,
                'orderby'    => 'term_id',
                'update_term_meta_cache' => false,
            )
        );
        $rows  = array();
        foreach ( is_array( $terms ) ? $terms : array() as $term ) {
            $rows[] = array(
                'id'          => (int) $term->term_id,
                'slug'        => (string) $term->slug,
                'name'        => (string) $term->name,
                'description' => (string) $term->description,
                'order'       => (int) $term->term_group,
            );
        }
        return array(
            'languages' => $this->polylang_languages(),
            'terms'     => $rows,
        );
    }

    protected static function polylang_options(): array {
        $options = isset( \PLL()->options ) ? \PLL()->options : null;
        return is_object( $options ) && method_exists( $options, 'get_all' ) ? (array) $options->get_all() : array();
    }

    protected static function save_polylang_options( array $loaded, array $sent = array() ): array {
        $saved   = array(
            'changed'   => array(),
            'unsaved'   => array(),
            'contested' => array(),
        );
        $options = isset( \PLL()->options ) ? \PLL()->options : null;
        if ( ! is_object( $options ) || ! method_exists( $options, 'save' ) ) {
            return $saved;
        }
        $now = self::polylang_options();
        foreach ( $now as $name => $value ) {
            if ( ! array_key_exists( $name, $loaded ) || $loaded[ $name ] !== $value ) {
                $saved['changed'][] = (string) $name;
            }
        }
        self::write_only( $options, $saved['changed'] );
        $stored = self::stored_polylang_options();
        foreach ( $saved['changed'] as $name ) {
            if ( ! array_key_exists( $name, $stored ) || $stored[ $name ] !== $now[ $name ] ) {
                $saved['unsaved'][] = $name;
            }
        }
        $set_back = false;
        foreach ( $now as $name => $value ) {
            $name = (string) $name;
            if ( ! array_key_exists( $name, $stored ) && ! in_array( $name, $saved['changed'], true ) ) {
                continue;
            }
            $value_stored = self::loaded_polylang_option( $options, $name, $stored[ $name ] ?? null );
            if ( $value_stored !== $value ) {
                $options->set( $name, $value_stored );
                $set_back = true;
                if ( $options->get( $name ) !== $value_stored && ! in_array( $name, $saved['unsaved'], true ) ) {
                    $saved['contested'][] = $name;
                }
            }
        }
        if ( $set_back ) {
            self::write_only( $options, array(), false );
        }
        foreach ( $sent as $name ) {
            if ( in_array( $name, $saved['changed'], true ) || ! array_key_exists( $name, $now ) || in_array( $name, $saved['contested'], true ) ) {
                continue;
            }
            if ( self::loaded_polylang_option( $options, $name, $stored[ $name ] ?? null ) !== $now[ $name ] ) {
                $saved['contested'][] = $name;
            }
        }
        return $saved;
    }

    private static function write_only( $options, array $write, bool $fill = true ): void {
        $only = static function ( $value, $old ) use ( $write, $fill, &$only ) {
            remove_filter( 'pre_update_option_polylang', $only, 1 );
            if ( ! is_array( $old ) ) {
                return $fill ? $value : $old;
            }
            foreach ( $value as $name => $option ) {
                if ( in_array( $name, $write, true ) || ( $fill && ! array_key_exists( $name, $old ) ) ) {
                    $old[ $name ] = $option;
                }
            }
            return $old;
        };
        add_filter( 'pre_update_option_polylang', $only, 1, 2 );
        try {
            self::forget_polylang_option();
            $options->save();
        } finally {
            remove_filter( 'pre_update_option_polylang', $only, 1 );
        }
    }

    private static function loaded_polylang_option( $options, string $name, $stored ) {
        $schema = $options->get_schema()['properties'][ $name ];
        if ( null === $stored ) {
            return $schema['default'] ?? null;
        }
        if ( is_array( $stored ) && 'array' === ( $schema['type'] ?? '' ) ) {
            $stored = array_values( array_unique( $stored ) );
        }
        return rest_sanitize_value_from_schema( $stored, $schema, $name );
    }

    private static function forget_polylang_option(): void {
        wp_cache_delete( 'polylang', 'options' );
        wp_cache_delete( 'notoptions', 'options' );
        wp_cache_delete( 'alloptions', 'options' );
    }

    private static function stored_polylang_options(): array {
        self::forget_polylang_option();
        $stored = get_option( 'polylang', array() );
        return is_array( $stored ) ? $stored : array();
    }

    protected static function save_refusal( array $saved, string $outcome, string $value, ?\Throwable $previous = null ): ?Detailed_Runtime_Error {
        $problems = array();
        if ( array() !== $saved['unsaved'] ) {
            $problems[] = sprintf( 'The database did not store Polylang\'s %s: a failed write, or a filter that keeps the stored value.', self::option_names( $saved['unsaved'] ) );
        }
        if ( array() !== $saved['contested'] ) {
            $problems[] = sprintf( 'Another request or a filter changed %s during this call, and that value stays.', self::option_names( $saved['contested'] ) );
        }
        if ( array() === $problems ) {
            return null;
        }
        $parts = array( $value, implode( ' ', $problems ) );
        $full  = vsprintf( $outcome, $parts );
        $short = Refusal_Text::fit( $outcome, $parts, 0 );
        return Refusal_Text::fits( $short ) ? new Detailed_Runtime_Error( $short, $short === $full ? '' : $full, $previous ) : Detailed_Runtime_Error::fitted( $full, $previous );
    }

    private static function option_names( array $names ): string {
        return implode(
            ', ',
            array_map(
                static function ( string $name ): string {
                    return 'default_lang' === $name ? 'default_language' : $name;
                },
                $names
            )
        );
    }

    protected function polylang_language( string $code, string $argument ): array {
        $languages = $this->polylang_languages();
        foreach ( $languages as $language ) {
            if ( $language['code'] === $code ) {
                return $language;
            }
        }
        $codes = array_column( $languages, 'code' );
        throw Detailed_Runtime_Error::for_validation(
            sprintf( // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                '%1$s must be one of the site\'s Polylang languages (%2$s), not "%3$s". Nothing was changed.%4$s',
                $argument,
                array() === $codes ? 'there are none yet' : implode( ', ', $codes ),
                $code,
                Post_Type_Tool_Hint::may_reach( 'wp_polylang_add_language' ) ? ' Add a language with wp_polylang_add_language.' : ''
            )
        );
    }

    protected function language_term_id( string $code ): int {
        $row = $this->rest_request( 'GET', '/pll/v1/languages/' . rawurlencode( $code ) );
        $id  = is_array( $row ) ? (int) ( $row['term_id'] ?? 0 ) : 0;
        if ( $id <= 0 ) {
            throw new \RuntimeException( sprintf( 'Polylang did not return the ID of the language "%s". Nothing was changed.', $code ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $id;
    }
}
