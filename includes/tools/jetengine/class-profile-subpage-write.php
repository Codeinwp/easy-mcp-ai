<?php
namespace Easy_MCP_AI\Tools\JetEngine;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Profile_Subpage_Write extends Profile_Builder_Write {

    protected static function page_property(): array {
        return array(
            'type'        => 'string',
            'enum'        => array_keys( Profile_Builder::STRUCTURES ),
            'description' => 'account for the Account page\'s subpages, user for the Single User page\'s.',
        );
    }

    protected static function target_properties(): array {
        return array(
            'id'           => array(
                'type'        => 'integer',
                'description' => 'The subpage\'s id' . ( Post_Type_Tool_Hint::may_describe( 'wp_jetengine_get_profile_builder' ) ? ', from wp_jetengine_get_profile_builder' : '' ) . '. Send id or current_slug.',
            ),
            'current_slug' => array(
                'type'        => 'string',
                'description' => 'The subpage\'s slug now, for a subpage without an id.',
            ),
        );
    }

    protected static function field_properties(): array {
        return array(
            'title'    => array(
                'type'        => 'string',
                'description' => 'Shown in the profile menu and the page title.',
            ),
            'slug'     => array(
                'type'        => 'string',
                'description' => 'Added to the page URL: one URL segment, no "/", unique in the list.',
            ),
            'template' => array(
                'type'        => 'integer',
                'minimum'     => 0,
                'description' => 'The ID of a published template JetEngine offers (a listing item, or an Elementor or Bricks template while active), or 0 for none.',
            ),
            'roles'    => array(
                'type'        => 'array',
                'items'       => array( 'type' => 'string' ),
                'description' => 'Role slugs that may open it; empty for every logged-in user. Others get the page\'s not_accessible action.',
            ),
            'hide'     => array(
                'type'        => 'boolean',
                'description' => 'Hide it from the profile menu; it still opens by URL.',
            ),
            'access'   => array(
                'type'        => 'string',
                'enum'        => Profile_Builder::SUBPAGE_ACCESS,
                'description' => 'Single User page only: all, or owner (only the user the page shows).',
            ),
            'position' => array(
                'type'        => 'integer',
                'minimum'     => 1,
                'description' => 'Its place in the list and menu, 1 for first.',
            ),
        );
    }

    protected static function page( array $arguments ): string {
        return self::enum_value( $arguments['page'] ?? null, 'page', array_keys( Profile_Builder::STRUCTURES ) );
    }

    protected static function items( array $stored, string $page ): array {
        $items = $stored[ Profile_Builder::STRUCTURES[ $page ] ] ?? array();
        if ( ! is_array( $items ) ) {
            return array();
        }
        foreach ( $items as $item ) {
            if ( ! is_array( $item ) ) {
                throw Detailed_Runtime_Error::fitted( sprintf( 'The stored subpage list of the %s page holds an entry that is not a subpage. Open it on JetEngine\'s Profile Builder screen and save it there. Nothing was changed.', $page ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        return array_values( $items );
    }

    protected static function find( array $items, array $arguments, string $page ): int {
        $id   = $arguments['id'] ?? null;
        $slug = $arguments['current_slug'] ?? null;
        if ( null === $id && null === $slug ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'Name the subpage of the %s page by id or current_slug. Nothing was changed.', $page ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( null !== $id && null !== $slug ) {
            throw Detailed_Runtime_Error::for_validation( 'Send id or current_slug, not both. Nothing was changed.' );
        }
        $field = null === $id ? 'slug' : 'id';
        $value = null === $id ? $slug : $id;
        if ( ! is_scalar( $value ) || '' === (string) $value ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%s must name a subpage. Nothing was changed.', null === $id ? 'current_slug' : 'id' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $found = array();
        foreach ( $items as $index => $item ) {
            if ( isset( $item[ $field ] ) && is_scalar( $item[ $field ] ) && (string) $item[ $field ] === (string) $value ) {
                $found[] = $index;
            }
        }
        if ( 1 < count( $found ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'Two subpages of the %1$s page have %2$s %3$s; name it by %4$s. Nothing was changed.', $page, $field, (string) $value, 'id' === $field ? 'current_slug' : 'id' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( array() === $found ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'The %1$s page has no subpage with %2$s %3$s. Nothing was changed.', $page, $field, (string) $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $found[0];
    }

    protected static function fields( array $arguments, string $page, array $others ): array {
        $fields = array();
        if ( isset( $arguments['title'] ) ) {
            $fields['title'] = self::saved_text( $arguments['title'], 'title' );
        }
        if ( isset( $arguments['slug'] ) ) {
            $fields['slug'] = self::slug_value( $arguments['slug'], $page, $others );
        }
        if ( isset( $arguments['template'] ) ) {
            $fields['template'] = self::template_value( $arguments['template'], 'template' );
        }
        if ( isset( $arguments['roles'] ) ) {
            $fields['roles'] = self::choices_value( $arguments['roles'], 'roles', Profile_Builder::subpage_roles(), 'role' );
        }
        if ( isset( $arguments['hide'] ) ) {
            $fields['hide'] = self::boolean_arg( $arguments, 'hide', false, 'Nothing was changed.' );
        }
        if ( isset( $arguments['access'] ) ) {
            if ( 'user' !== $page ) {
                throw Detailed_Runtime_Error::for_validation( 'access is a setting of the Single User page\'s subpages only (page user). Nothing was changed.' );
            }
            $fields['access'] = self::enum_value( $arguments['access'], 'access', Profile_Builder::SUBPAGE_ACCESS );
        }
        return $fields;
    }

    protected static function slug_value( $value, string $page, array $others ): string {
        $slug = self::saved_text( $value, 'slug' );
        if ( '' === $slug || false !== strpos( $slug, '/' ) ) {
            throw Detailed_Runtime_Error::for_validation( 'slug must be one URL segment: not empty and without "/". Nothing was changed.' );
        }
        foreach ( $others as $item ) {
            if ( isset( $item['slug'] ) && is_scalar( $item['slug'] ) && (string) $item['slug'] === $slug ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( 'Another subpage of the %1$s page has the slug "%2$s", and JetEngine opens only the first. Nothing was changed.', $page, $slug ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        return $slug;
    }

    protected static function place( array $items, array $item, int $index, $position ): array {
        if ( null !== $position ) {
            if ( ! is_int( $position ) || $position < 1 ) {
                throw Detailed_Runtime_Error::for_validation( 'position must be a whole number from 1. Nothing was changed.' );
            }
            $index = min( $position - 1, count( $items ) );
        }
        array_splice( $items, $index, 0, array( $item ) );
        return $items;
    }

    protected static function with_items( array $stored, string $page, array $items ): array {
        $stored[ Profile_Builder::STRUCTURES[ $page ] ] = $items;
        return $stored;
    }

    protected static function expect_item( string $page, int $index, array $fields ): array {
        $expect = array();
        foreach ( $fields as $key => $value ) {
            $expect[ Profile_Builder::STRUCTURES[ $page ] . '.' . $index . '.' . $key ] = $value;
        }
        return $expect;
    }
}
