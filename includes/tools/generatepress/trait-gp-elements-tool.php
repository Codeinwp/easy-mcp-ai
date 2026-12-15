<?php

namespace Easy_MCP_AI\Tools\GeneratePress;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait GP_Elements_Tool {

    public function get_category() {
        return 'generatepress';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    protected static function require_elements(): void {
        if ( ! GP_Elements::present() ) {
            throw new \RuntimeException( 'This needs the GeneratePress theme (or a child theme of it) with GP Premium\'s Elements module active. Nothing was read or changed.' );
        }
        $capability = \apply_filters( 'generate_elements_admin_menu_capability', 'manage_options' );
        if ( ! is_string( $capability ) || '' === $capability || ! \current_user_can( $capability ) ) {
            throw new \RuntimeException( sprintf( 'GP Premium shows Elements only to users with the %s capability, which this account does not have. Nothing was read or changed.', is_string( $capability ) && '' !== $capability ? $capability : 'manage_options' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    protected function element_target( array $arguments ): object {
        $this->validate_required( $arguments, array( 'element_id' ) );
        $id   = $this->parse_required_id( $arguments['element_id'], 'element_id' );
        $post = \get_post( $id );
        if ( ! is_object( $post ) || GP_Elements::POST_TYPE !== ( $post->post_type ?? '' ) || 'trash' === ( $post->post_status ?? '' ) ) {
            throw new \InvalidArgumentException( sprintf( 'No GP Premium Element has ID %d. Nothing was read or changed.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! \current_user_can( 'edit_post', $id ) ) {
            throw new \RuntimeException( sprintf( 'This account may not edit Element %d. Nothing was read or changed.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $post;
    }

    protected static function element( object $post ): array {
        $id   = (int) $post->ID;
        $type = (string) \get_post_meta( $id, GP_Elements::TYPE_KEY, true );
        $out  = array(
            'id'      => $id,
            'title'   => (string) ( $post->post_title ?? '' ),
            'status'  => (string) ( $post->post_status ?? '' ),
            'type'    => $type,
            'content' => 'block' === $type ? (string) ( $post->post_content ?? '' ) : (string) \get_post_meta( $id, GP_Elements::CONTENT_KEY, true ),
            'hook'    => array(),
        );
        $fields = 'block' === $type ? GP_Elements::BLOCK_HOOK_FIELDS : ( 'hook' === $type ? array_keys( GP_Elements::HOOK_FIELDS ) : array() );
        foreach ( $fields as $field ) {
            $out['hook'][ $field ] = self::stored_field( $id, $field );
        }
        if ( 'block' === $type ) {
            $out['block_type'] = (string) \get_post_meta( $id, GP_Elements::BLOCK_TYPE_KEY, true );
            $parent            = GP_Elements::loop_parent( $id );
            if ( $parent > 0 ) {
                $out['conditions_from'] = $parent;
            }
        }
        if ( 'hook' === $type ) {
            $out['php_runs'] = true === $out['hook']['execute_php'] && GP_Elements::php_runs();
        }
        foreach ( GP_Elements::CONDITIONS as $argument => $key ) {
            $out[ $argument ] = self::stored_conditions( $id, $argument );
        }
        $out['notes']        = (string) \get_post_meta( $id, GP_Elements::NOTES_KEY, true );
        $out['other_fields'] = self::other_fields( $id, $type );
        return $out;
    }

    protected static function stored_field( int $id, string $field ) {
        $value = \get_post_meta( $id, GP_Elements::HOOK_FIELDS[ $field ], true );
        if ( in_array( $field, GP_Elements::SWITCHES, true ) ) {
            return ! empty( $value );
        }
        if ( '' === $value || null === $value || false === $value ) {
            return null;
        }
        return 'priority' === $field ? (int) $value : (string) $value;
    }

    protected static function stored_conditions( int $id, string $argument, bool $as_stored = false ): array {
        $stored = \get_post_meta( $id, GP_Elements::CONDITIONS[ $argument ], true );
        $list   = array();
        foreach ( is_array( $stored ) ? $stored : array() as $condition ) {
            if ( 'user_conditions' === $argument ) {
                if ( is_scalar( $condition ) && '' !== (string) $condition ) {
                    $list[] = (string) $condition;
                }
                continue;
            }
            if ( is_array( $condition ) && isset( $condition['rule'] ) && is_scalar( $condition['rule'] ) && '' !== (string) $condition['rule'] ) {
                $object = isset( $condition['object'] ) && is_scalar( $condition['object'] ) ? (string) $condition['object'] : '';
                $list[] = array(
                    'rule'   => (string) $condition['rule'],
                    'object' => '0' === $object && ! $as_stored ? '' : $object,
                );
            }
        }
        return $list;
    }

    private static function other_fields( int $id, string $type ): array {
        $known = array_merge(
            array( GP_Elements::TYPE_KEY, GP_Elements::CONTENT_KEY, GP_Elements::NOTES_KEY, GP_Elements::BLOCK_TYPE_KEY ),
            array_values( GP_Elements::CONDITIONS ),
            'block' === $type ? array_intersect_key( GP_Elements::HOOK_FIELDS, array_flip( GP_Elements::BLOCK_HOOK_FIELDS ) ) : ( 'hook' === $type ? array_values( GP_Elements::HOOK_FIELDS ) : array() )
        );
        $other = array();
        foreach ( array_keys( (array) \get_post_meta( $id ) ) as $key ) {
            $key = (string) $key;
            if ( 0 !== strpos( $key, '_generate_' ) || in_array( $key, $known, true ) ) {
                continue;
            }
            $value = \get_post_meta( $id, $key, true );
            if ( is_scalar( $value ) && '' !== (string) $value ) {
                $other[ $key ] = (string) $value;
            }
        }
        ksort( $other );
        return $other;
    }
}
