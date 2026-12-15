<?php

namespace Easy_MCP_AI\Tools\OceanWP;

use Easy_MCP_AI\Tools\Post_Type_Rest_Base;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait OceanWP_Tool {

    public function get_category() {
        return 'oceanwp';
    }

    protected static function require_ocean_extra(): void {
        if ( ! Ocean_Extra::present() ) {
            throw new \RuntimeException( 'This needs the OceanWP theme (or a child theme of it) with the Ocean Extra plugin active. Nothing was read or changed.' );
        }
    }

    protected function page_target( array $arguments, string ...$methods ): array {
        $this->validate_required( $arguments, array( 'post_id' ) );
        $post_id = $this->parse_required_id( $arguments['post_id'], 'post_id' );
        $post    = \get_post( $post_id );
        if ( ! is_object( $post ) || ! isset( $post->post_type ) || in_array( $post->post_type, array( 'revision', 'attachment', 'nav_menu_item' ), true ) ) {
            throw new \InvalidArgumentException( sprintf( 'No post, page or other content item has ID %d. Nothing was read or changed.', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $post_type = (string) $post->post_type;
        $object = \get_post_type_object( $post_type );
        $found  = is_object( $object ) ? Post_Type_Rest_Base::inspect( $post_type, $object ) : null;
        $base   = null !== $found && Post_Type_Rest_Base::OK === $found['reason'] ? $found['base'] : Post_Type_Rest_Base::resolve( $post_type );
        $served = Post_Type_Rest_Base::require_served_type( $base );
        if ( $served[0] !== $post_type ) {
            throw new \InvalidArgumentException( sprintf( 'Items of type %1$s have no REST route of their own (%2$s serves another type), so item %3$d cannot be reached. Nothing was read or changed.', $post_type, $base, $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'post_id'   => $post_id,
            'post_type' => $post_type,
            'route'     => self::post_type_route( $base, $post_id, ...$methods ),
        );
    }

    protected function rest_meta( string $route, int $post_id ): array {
        $meta = $this->rest_meta_or_null( $route );
        if ( null === $meta ) {
            throw new \InvalidArgumentException( sprintf( 'WordPress\'s REST reply for item %d carries no meta, so this tool cannot read its OceanWP settings or confirm a change to them. Nothing was read or changed.', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $meta;
    }

    protected function rest_meta_or_null( string $route ): ?array {
        $read = $this->rest_request( 'GET', $route, array( 'context' => 'edit' ), 'meta' );
        $meta = is_array( $read ) ? ( $read['meta'] ?? null ) : null;
        if ( is_object( $meta ) ) {
            $meta = get_object_vars( $meta );
        }
        return is_array( $meta ) ? $meta : null;
    }

    protected static function stored_values( int $post_id, array $keys, array $meta ): array {
        $stored = array();
        foreach ( $keys as $key ) {
            $stored[ $key ] = \metadata_exists( 'post', $post_id, $key ) ? ( $meta[ $key ] ?? null ) : null;
        }
        return $stored;
    }

    protected static function hidden_box_note( string $post_type ): string {
        return sprintf( 'Ocean Extra\'s settings box is switched off for %s in OceanWP › Theme Panel, so editors do not see it; the settings are still applied to the page.%s', $post_type, Post_Type_Tool_Hint::may_reach( 'wp_oceanwp_update_modules' ) ? ' wp_oceanwp_update_modules with box_post_types shows the box again.' : '' );
    }
}
