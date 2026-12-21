<?php

namespace Easy_MCP_AI\Tools\JetEngine;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait JetEngine_Tool {

    public function get_category() {
        return 'jetengine';
    }

    protected static function require_profile_builder(): void {
        if ( ! Profile_Builder::present() ) {
            throw Detailed_Runtime_Error::fitted( 'This needs JetEngine with its Profile Builder module switched on (JetEngine › JetEngine › Modules). Nothing was read or changed.' );
        }
    }

    protected static function stored_id( $stored ): int {
        $first = is_array( $stored ) ? reset( $stored ) : $stored;
        return is_scalar( $first ) && ctype_digit( (string) $first ) ? (int) $first : 0;
    }

    protected static function template_view( int $id, array $types ): ?array {
        if ( 0 === $id ) {
            return null;
        }
        $post = \get_post( $id );
        if ( ! is_object( $post ) || ! isset( $post->post_type ) ) {
            return array(
                'id'     => $id,
                'exists' => false,
            );
        }
        return array(
            'id'      => $id,
            'title'   => (string) ( $post->post_title ?? '' ),
            'type'    => (string) $post->post_type,
            'status'  => (string) ( $post->post_status ?? '' ),
            'offered' => isset( $types[ $post->post_type ] ) && 'publish' === ( $post->post_status ?? '' ),
        );
    }

    protected static function text_list( $stored ): array {
        $list = array();
        foreach ( is_array( $stored ) ? $stored : array() as $value ) {
            if ( is_scalar( $value ) && '' !== (string) $value ) {
                $list[] = (string) $value;
            }
        }
        return $list;
    }

    protected static function switch_on( $stored ): bool {
        return is_string( $stored ) ? filter_var( $stored, FILTER_VALIDATE_BOOLEAN ) : ! empty( $stored );
    }

    protected static function subpage_view( array $item, string $page, int $position, array $types ): array {
        $slug = isset( $item['slug'] ) && is_scalar( $item['slug'] ) ? (string) $item['slug'] : '';
        $view = array(
            'id'       => isset( $item['id'] ) && is_scalar( $item['id'] ) && ctype_digit( (string) $item['id'] ) ? (int) $item['id'] : null,
            'position' => $position,
            'title'    => isset( $item['title'] ) && is_scalar( $item['title'] ) ? (string) $item['title'] : '',
            'slug'     => $slug,
            'template' => self::template_view( self::stored_id( $item['template'] ?? '' ), $types ),
            'roles'    => self::text_list( $item['roles'] ?? array() ),
            'hide'     => self::switch_on( $item['hide'] ?? false ),
        );
        if ( 'user' === $page ) {
            $view['access'] = isset( $item['access'] ) && is_string( $item['access'] ) && '' !== $item['access'] ? $item['access'] : 'all';
        }
        $view['url'] = '' === $slug ? null : Profile_Builder::subpage_url( $slug, $page );
        return $view;
    }
}
