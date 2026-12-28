<?php

namespace Easy_MCP_AI\Compat;

use Easy_MCP_AI\Builders\Elementor_Theme_Template;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Elementor_Bulk_Replies {

    const TEMPLATE_TOOL = 'wp_elementor_save_theme_template';

    const RULE = 'An empty conditions list is refused, because Elementor stores it as "include/general", the entire site: send that to mean it, or leave conditions out.';

    public static function input_refusal( $operations ): ?string {
        foreach ( is_array( $operations ) ? $operations : array() as $index => $operation ) {
            if ( ! is_array( $operation ) || ! array_key_exists( 'conditions', $operation ) || self::names_a_condition( $operation['conditions'] ) ) {
                continue;
            }
            return sprintf( 'Nothing was changed: operation %s has an empty `conditions` list, which Elementor stores as "include/general", the entire site. Send ["include/general"] to mean that, or leave `conditions` out to keep them.', $index )
                . ( Post_Type_Tool_Hint::may_reach( self::TEMPLATE_TOOL ) ? ' ' . self::TEMPLATE_TOOL . ' takes a template off every page.' : '' );
        }
        return null;
    }

    public static function create_refusal( $operations ): ?Detailed_Runtime_Error {
        if ( ! in_array( 'create', array_column( is_array( $operations ) ? $operations : array(), 'action' ), true ) ) {
            return null;
        }
        try {
            Elementor_Theme_Template::refuse_create();
            return null;
        } catch ( \RuntimeException $e ) {
            return new Detailed_Runtime_Error( 'elementor/manage-site-parts did not run, and nothing was changed; the reason follows.', $e->getMessage() );
        }
    }

    public static function reply( $input, $result ) {
        if ( ! is_array( $result ) || 'error' !== ( $result['status'] ?? '' ) || empty( $result['results'] ) || ! is_array( $result['results'] ) ) {
            return $result;
        }
        $reasons = array();
        foreach ( $result['results'] as $row ) {
            $row       = is_array( $row ) ? $row : array();
            $reasons[] = sprintf( '%s: %s', $row['index'] ?? count( $reasons ), rtrim( (string) ( $row['message'] ?? $row['code'] ?? 'no reason given' ), '.' ) )
                . ( empty( $row['id'] ) ? '' : sprintf( ' (draft %d was created before it failed)', $row['id'] ) );
        }
        $hint = Elementor_Classic_Widgets::elements_hint( $input, $result['results'] );
        throw Detailed_Runtime_Error::fitted( 'Every operation failed, and each may have saved part of what it was sent: read what it names before you send it again. ' . ( '' === $hint ? '' : $hint . ' ' ) . implode( '; ', $reasons ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function names_a_condition( $conditions ): bool {
        foreach ( is_array( $conditions ) ? $conditions : array() as $condition ) {
            if ( is_string( $condition ) && '' !== trim( $condition, '/ ' ) ) {
                return true;
            }
        }
        return false;
    }
}
