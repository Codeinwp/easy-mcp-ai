<?php
namespace Easy_MCP_AI\Tools\Taxonomy;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Term_Meta_Write_Rules {

    private function meta_key_arg( array $arguments ): string {
        $key = sanitize_text_field( (string) $arguments['key'] );
        if ( '' === $key ) {
            throw new \InvalidArgumentException( 'Key cannot be empty.' );
        }

        if ( 0 === strpos( $key, '_yoast_wpseo_' ) && class_exists( 'WPSEO_Taxonomy_Meta' ) ) {
            throw new \InvalidArgumentException( $this->yoast_term_key_refusal( $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $key;
    }

    private function editable_term( int $term_id, string $taxonomy = '' ): object {
        $term = get_term( $term_id, $taxonomy );
        if ( ! $term || is_wp_error( $term ) ) {
            throw new \InvalidArgumentException( 'Term not found.' );
        }
        $tax_obj = get_taxonomy( $term->taxonomy );
        if ( ! $tax_obj ) {
            throw new \InvalidArgumentException( 'Invalid taxonomy.' );
        }
        if ( ! current_user_can( 'edit_term', $term_id ) ) {
            throw new \RuntimeException( sprintf( 'Insufficient capability for taxonomy %s: WordPress does not grant edit_term for term %d to the current user.', $term->taxonomy, $term_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $term;
    }

    private function refuse_blocked_key( string $key ): void {
        $blocked_patterns = apply_filters( 'easy_mcp_ai_term_meta_blocked_key_patterns', array() );
        foreach ( $blocked_patterns as $pattern ) {
            if ( fnmatch( $pattern, $key ) ) {
                throw new \RuntimeException( 'This meta key cannot be modified via MCP.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
    }

    private function yoast_term_key_refusal( $key ) {
        $message = sprintf( 'Yoast SEO does not read term meta "%s": it keeps category and tag SEO in its own settings, so this write would change nothing on the site.', $key );
        $enabled = get_option( 'easy_mcp_ai_enabled_plugin_groups', array() );
        if ( is_array( $enabled ) && in_array( 'yoast-seo', $enabled, true ) ) {
            return $message . ' Use wp_yoast_update_term_seo.';
        }
        return $message . ' Enable the Yoast SEO integration under Easy MCP AI → Tools to get wp_yoast_update_term_seo.';
    }
}
