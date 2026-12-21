<?php

namespace Easy_MCP_AI\Multilingual;

use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Translation_Taxonomies {

    const POLYLANG = array( 'language', 'term_language', 'post_translations', 'term_translations' );

    public static function refuse_write( string $taxonomy ): void {
        $refusal = self::refusal( $taxonomy );
        if ( null !== $refusal ) {
            throw new \InvalidArgumentException( $refusal ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function owns( string $taxonomy ): bool {
        return in_array( $taxonomy, self::POLYLANG, true ) && function_exists( 'pll_languages_list' );
    }

    public static function language_code( int $term_id ): ?string {
        $term = get_term( $term_id, 'language' );
        return is_object( $term ) && ! is_wp_error( $term ) && '' !== (string) $term->slug ? (string) $term->slug : null;
    }

    public static function refusal( string $taxonomy ): ?string {
        if ( ! self::owns( $taxonomy ) ) {
            return null;
        }
        $groups = in_array( $taxonomy, array( 'post_translations', 'term_translations' ), true );
        $where  = sprintf( '"%1$s" holds Polylang\'s %2$s, which only Polylang writes. Nothing was changed.', $taxonomy, $groups ? 'translation groups' : 'languages' );
        if ( $groups ) {
            $tools = Post_Type_Tool_Hint::reachable_list( array( 'wp_link_translations', 'wp_get_translations' ) );
            return '' === $tools ? $where : sprintf( 'Use %1$s for translation groups: %2$s', $tools, $where );
        }
        return sprintf( 'Send `lang` to the tool that writes the post or term%1$s: %2$s', Post_Type_Tool_Hint::may_reach( 'wp_list_languages' ) ? ' (wp_list_languages lists the codes)' : '', $where );
    }
}
