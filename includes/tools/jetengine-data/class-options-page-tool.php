<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Options_Page_Tool extends Base_Tool {

    use JetEngine_Data_Tool;

    public function get_required_capability() {
        return 'edit_posts';
    }

    protected static function pages(): array {
        $component = self::jet_engine()->options_pages;
        if ( ! is_object( $component ) || ! isset( $component->registered_pages ) || ! is_array( $component->registered_pages ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine %s no longer offers its registered options pages, which these tools were built against (JetEngine 3.9.2). Nothing was read or changed.', defined( 'JET_ENGINE_VERSION' ) ? (string) constant( 'JET_ENGINE_VERSION' ) : 'on this site' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array_filter( $component->registered_pages, 'is_object' );
    }

    protected static function capability( object $page ): string {
        $capability = is_array( $page->page ) ? ( $page->page['capability'] ?? '' ) : '';
        return is_string( $capability ) && '' !== $capability ? $capability : 'manage_options';
    }

    protected static function page( array $arguments ): object {
        $pages = self::pages();
        $slug  = isset( $arguments['page'] ) && is_string( $arguments['page'] ) ? trim( $arguments['page'] ) : '';
        if ( ! isset( $pages[ $slug ] ) ) {
            $usable = array_keys( array_filter( $pages, static function ( $page ) {
                return \current_user_can( self::capability( $page ) );
            } ) );
            throw Detailed_Runtime_Error::fitted( sprintf( 'There is no JetEngine options page "%1$s"%2$s. Nothing was read or changed.', $slug, array() === $usable ? '' : ' (pages you can use: ' . implode( ', ', $usable ) . ')' ) );
        }
        $page = $pages[ $slug ];
        if ( ! \current_user_can( self::capability( $page ) ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'Your account cannot use JetEngine options page "%1$s": JetEngine opens and saves it only for users with the %2$s capability. Nothing was read or changed.', $slug, self::capability( $page ) ) );
        }
        return $page;
    }

    protected static function fields( object $page ): array {
        $fields = array();
        foreach ( (array) $page->get_prepared_fields() as $name => $field ) {
            if ( is_array( $field ) && 'control' === ( $field['element'] ?? '' ) && 'html' !== ( $field['type'] ?? '' ) ) {
                $fields[ (string) $name ] = $field;
            }
        }
        return $fields;
    }

    protected static function values( object $page, array $names ): array {
        \wp_cache_delete( 'alloptions', 'options' );
        \wp_cache_delete( 'notoptions', 'options' );
        \wp_cache_delete( (string) $page->slug, 'options' );
        foreach ( 'separate' === self::storage( $page ) && method_exists( $page, 'get_separate_option_name' ) ? $names : array() as $name ) {
            \wp_cache_delete( (string) $page->get_separate_option_name( $name ), 'options' );
        }
        $page->options = null;
        $values        = array();
        foreach ( $names as $name ) {
            $values[ $name ] = $page->get( $name, null );
        }
        return $values;
    }

    protected static function storage( object $page ): string {
        return isset( $page->storage_type ) && 'separate' === $page->storage_type ? 'separate' : 'default';
    }
}
