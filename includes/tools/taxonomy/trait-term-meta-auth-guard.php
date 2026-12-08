<?php
namespace Easy_MCP_AI\Tools\Taxonomy;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Term_Meta_Auth_Guard {

    protected function assert_term_meta_key_allowed( $key, $term, $cap ) {
        if ( false !== strpos( $key, '\\' ) ) {
            throw new \RuntimeException( sprintf( 'Meta key "%s" contains a backslash, and such keys are refused: WordPress removes the backslash before it stores or matches the key, so the key would reach another key, possibly a protected one.', $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $term_id = (int) $term->term_id;
        $subtype = \Easy_MCP_AI\Meta\Meta_Key_Rule::subtype_of( 'term', $term_id, (string) $term->taxonomy );
        if ( ! current_user_can( $cap, $term_id, $key ) ) {
            $claimed = \Easy_MCP_AI\Meta\Meta_Key_Rule::is_claimed( 'term', $subtype, $key );
            if ( $claimed || ! is_protected_meta( $key, 'term' ) ) {
                throw \Easy_MCP_AI\Meta\Meta_Key_Rule::denial( 'term', $term_id, $key, $cap, $claimed );
            }
            if ( ! current_user_can( 'manage_options' ) ) {
                throw new \RuntimeException( sprintf( 'Protected meta keys require administrator privileges when nothing has registered them, and no plugin registers "%1$s" for taxonomy %2$s.', $key, $term->taxonomy ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        $lookalike = \Easy_MCP_AI\Meta\Meta_Key_Rule::lookalike_denial( 'term', $subtype, $term_id, $key, $cap );
        if ( null !== $lookalike ) {
            throw $lookalike;
        }
    }
}
