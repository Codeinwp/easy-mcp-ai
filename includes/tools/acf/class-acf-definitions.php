<?php

namespace Easy_MCP_AI\Tools\ACF;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Refusal_Text;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Acf_Definitions {

    const DATABASE = 'database';
    const JSON     = 'json';
    const PHP      = 'php';

    const REQUIRED_FUNCTIONS = array( 'acf_add_local_field_group', 'acf_disable_filters', 'acf_enable_filters', 'acf_flush_field_cache', 'acf_get_field_group_visibility', 'acf_get_field_type', 'acf_get_local_field_groups', 'acf_get_local_fields', 'acf_get_raw_field', 'acf_get_raw_field_group', 'acf_get_raw_field_groups', 'acf_get_raw_fields', 'acf_get_setting', 'acf_get_store', 'acf_update_field', 'acf_update_field_group' );

    private static $site = null;

    public static function reset(): void {
        self::$site = null;
    }

    public static function capability(): string {
        $capability = function_exists( 'acf_get_setting' ) ? acf_get_setting( 'capability' ) : null;
        return is_string( $capability ) && '' !== $capability ? $capability : 'manage_options';
    }

    public static function require_access(): void {
        if ( ! class_exists( 'ACF' ) ) {
            throw new \RuntimeException( 'Neither Advanced Custom Fields (ACF) nor Secure Custom Fields is active on this site.' );
        }
        foreach ( self::REQUIRED_FUNCTIONS as $function ) {
            if ( ! function_exists( $function ) ) {
                throw new \RuntimeException( sprintf( 'This ACF release lacks %s(), which this tool needs. Update ACF.', $function ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        if ( ! acf_get_setting( 'show_admin' ) ) {
            throw new \RuntimeException( 'ACF\'s admin screens are switched off on this site (its "show_admin" setting), so its field definitions cannot be read or changed here either.' );
        }
        if ( ! current_user_can( self::capability() ) ) {
            throw new \RuntimeException( sprintf( 'ACF field definitions require the "%s" capability.', self::capability() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function groups(): array {
        return self::site()['groups'];
    }

    public static function fields(): array {
        return self::site()['fields'];
    }

    public static function find_group( string $selector ): int {
        return self::find( self::groups(), $selector, 'field group' );
    }

    public static function find_field( string $selector ): int {
        return self::find( self::fields(), $selector, 'field' );
    }

    private static function find( array $items, string $selector, string $what ): int {
        $found = array();
        foreach ( $items as $position => $item ) {
            if ( $item['key'] === $selector || ( $item['id'] > 0 && (string) $item['id'] === $selector ) ) {
                $found[] = $position;
            }
        }
        if ( array() === $found ) {
            throw self::refusal( sprintf( 'There is no ACF %1$s with the key or ID "%2$s". Send its key or its ID, not its name.', $what, $selector ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( count( $found ) > 1 ) {
            $ids = array_map(
                static function ( int $position ) use ( $items ): string {
                    return (string) $items[ $position ]['id'];
                },
                $found
            );
            throw self::refusal( sprintf( '%1$d %2$ss have the key %3$s (IDs %4$s). Send the ID of the one you mean.', count( $found ), $what, $selector, implode( ', ', $ids ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $found[0];
    }

    public static function refusal( string $why ): \InvalidArgumentException {
        $message = $why . ' Nothing was changed.';
        return Refusal_Text::fits( $message ) ? new \InvalidArgumentException( $message ) : new Detailed_Tool_Error( Refusal_Text::fit( '%s Nothing was changed.', array( $why ) ), $message );
    }

    public static function with_sub_fields( int $field ): array {
        $found = array( $field );
        foreach ( self::fields() as $position => $item ) {
            if ( null !== $item['parent'] && in_array( $item['parent'], $found, true ) ) {
                $found[] = $position;
            }
        }
        return $found;
    }

    public static function require_editable( array $group ): void {
        $why = '';
        if ( ! current_user_can( 'unfiltered_html' ) && ! function_exists( '_acf_should_sanitize_internal_post_settings' ) ) {
            $why = 'cannot be saved by your account: this ACF release loses a field\'s settings when an account without the unfiltered_html capability saves it. Update ACF';
        } elseif ( self::PHP === $group['source'] ) {
            $why = 'is defined in PHP code (a theme or plugin), so it can only be changed there';
        } elseif ( 0 === $group['id'] ) {
            $why = sprintf( 'exists only in the JSON file %s. Sync it under Field Groups in wp-admin first', $group['file'] );
        } elseif ( ! $group['in_sync'] ) {
            $why = sprintf( 'differs between the database and the JSON file %s, which is the one ACF uses. Sync it under Field Groups in wp-admin first. No sync is offered there while the file\'s "modified" time is not newer: raise that time to use the file\'s version', $group['file'] );
        } elseif ( self::JSON === $group['source'] && ! wp_is_writable( (string) $group['settings']['local_file'] ) ) {
            $why = sprintf( 'is read from the JSON file %s, which WordPress cannot write', $group['file'] );
        }
        if ( '' !== $why ) {
            throw self::refusal( sprintf( 'The field group "%1$s" (%2$s) %3$s.', $group['title'], $group['key'], $why ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function save( array $fields, array $groups ): array {
        $filters = acf_disable_filters();
        try {
            foreach ( $fields as $field ) {
                $stored = acf_get_raw_field( $field['ID'] );
                acf_update_field( wp_slash( $field ) );
                acf_flush_field_cache( $stored );
                if ( acf_get_raw_field( $field['ID'] )['key'] !== $field['key'] ) {
                    break;
                }
            }
            acf_get_store( 'fields' )->reset();
            foreach ( $groups as $id => $changes ) {
                acf_update_field_group( wp_slash( array_merge( acf_get_raw_field_group( $id ), $changes ) ) );
            }
        } finally {
            acf_enable_filters( $filters );
            acf_get_store( 'fields' )->reset();
        }
        self::read_files_again( array_keys( $groups ) );
        self::reset();
        Acf_Password_Values::reset();
        $warnings = array();
        foreach ( self::groups() as $group ) {
            if ( isset( $groups[ $group['id'] ] ) && ! $group['in_sync'] ) {
                $warnings[] = sprintf( 'ACF did not write the JSON file %s, which is the definition the site uses, so the site does not see this change yet.', $group['file'] );
            }
        }
        return $warnings;
    }

    private static function read_files_again( array $ids ): void {
        foreach ( $ids as $id ) {
            $key   = (string) get_post_field( 'post_name', $id );
            $local = acf_get_local_field_groups()[ $key ] ?? null;
            if ( ! is_array( $local ) || self::JSON !== ( $local['local'] ?? '' ) ) {
                continue;
            }
            $file = (string) $local['local_file'];
            $json = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file ACF itself reads this way.
            if ( ! is_array( $json ) ) {
                continue;
            }
            $below = array_filter(
                acf_get_local_fields(),
                static function ( array $field ) use ( $key ): bool {
                    return self::is_below( $field, $key );
                }
            );
            foreach ( array_keys( $below ) as $store_key ) {
                acf_get_store( 'local-fields' )->remove( $store_key );
            }
            acf_get_store( 'local-groups' )->remove( $key );
            acf_add_local_field_group( array_merge( $json, array( 'local' => self::JSON, 'local_file' => $file ) ) );
        }
    }

    private static function is_below( array $field, string $group ): bool {
        $local = acf_get_local_fields();
        for ( $depth = 0; $depth < 20; $depth++ ) {
            $parent = (string) ( $field['parent'] ?? '' );
            if ( $parent === $group ) {
                return true;
            }
            if ( ! isset( $local[ $parent ] ) ) {
                return false;
            }
            $field = $local[ $parent ];
        }
        return false;
    }

    private static function site(): array {
        if ( null !== self::$site ) {
            return self::$site;
        }
        $local   = acf_get_local_field_groups();
        $loaded  = array_values( acf_get_local_fields() );
        $filters = acf_disable_filters();
        try {
            $stored = array_values( array_filter( (array) acf_get_raw_field_groups() ) );
            $groups = array();
            $fields = array();
            foreach ( $stored as $raw ) {
                $group = self::group( $raw, $local[ $raw['key'] ] ?? null );
                unset( $local[ $raw['key'] ] );
                $group['in_sync'] = $group['in_sync'] && ( self::DATABASE === $group['source'] || self::is_same_definition( self::exported( $raw, false ), self::exported( $group['settings'], true ) ) );
                if ( $group['in_sync'] ) {
                    self::add_stored_fields( $fields, count( $groups ), $group['id'], null );
                } else {
                    self::add_local_fields( $fields, $loaded, count( $groups ), $group['key'], null );
                }
                $groups[] = $group;
            }
            foreach ( $local as $raw ) {
                $groups[] = self::group( null, $raw );
                self::add_local_fields( $fields, $loaded, count( $groups ) - 1, (string) $raw['key'], null );
            }
        } finally {
            acf_enable_filters( $filters );
        }
        self::$site = array( 'groups' => $groups, 'fields' => $fields );
        return self::$site;
    }

    private static function exported( array $group, bool $local ): array {
        acf_get_store( 'fields' )->reset();
        if ( $local ) {
            acf_enable_filter( 'local' );
        }
        try {
            $group           = acf_validate_field_group( $group );
            $group['fields'] = acf_get_fields( $group );
            return acf_prepare_field_group_for_export( $group );
        } finally {
            acf_disable_filter( 'local' );
            acf_get_store( 'fields' )->reset();
        }
    }

    private static function is_same_definition( array $stored, array $loaded ): bool {
        $about_the_file = array_flip( array( 'local', 'local_file', 'modified' ) );
        $stored         = array_diff_key( $stored, $about_the_file );
        $loaded         = array_diff_key( $loaded, $about_the_file );
        foreach ( array_diff_key( $stored, $loaded ) + array_diff_key( $loaded, $stored ) as $value ) {
            if ( ! in_array( self::as_stored( $value ), array( '', 0, null, array() ), true ) ) {
                return false;
            }
        }
        foreach ( array_intersect_key( $stored, $loaded ) as $name => $value ) {
            $other = $loaded[ $name ];
            if ( in_array( $name, array( 'fields', 'sub_fields', 'layouts' ), true ) && self::are_definitions( $value ) && self::are_definitions( $other ) ) {
                if ( array_keys( $value ) !== array_keys( $other ) || in_array( false, array_map( array( self::class, 'is_same_definition' ), $value, $other ), true ) ) {
                    return false;
                }
            } elseif ( self::as_stored( $value ) !== self::as_stored( $other ) ) {
                return false;
            }
        }
        return true;
    }

    private static function are_definitions( $value ): bool {
        foreach ( is_array( $value ) ? $value : array( null ) as $item ) {
            if ( ! is_array( $item ) || ! isset( $item['key'] ) ) {
                return false;
            }
        }
        return true;
    }

    public static function as_stored( $value ) {
        if ( is_array( $value ) ) {
            return array_map( array( self::class, 'as_stored' ), $value );
        }
        if ( is_bool( $value ) ) {
            return (int) $value;
        }
        return is_string( $value ) && (string) (int) $value === $value ? (int) $value : $value;
    }

    private static function group( ?array $stored, ?array $local ): array {
        $used   = $local ?? (array) $stored;
        $source = null === $local ? self::DATABASE : ( self::JSON === ( $local['local'] ?? '' ) ? self::JSON : self::PHP );
        $id     = (int) ( $stored['ID'] ?? 0 );
        return array(
            'key'      => (string) $used['key'],
            'title'    => (string) ( $used['title'] ?? '' ),
            'id'       => $id,
            'active'   => (bool) ( $used['active'] ?? true ),
            'source'   => $source,
            'file'     => self::JSON === $source ? self::shown_file( (string) ( $local['local_file'] ?? '' ) ) : '',
            'in_sync'  => null === $local || ( self::JSON === $source && $id > 0 && (int) ( $local['modified'] ?? 0 ) === (int) get_post_modified_time( 'U', true, $id ) ),
            'settings' => $used,
        );
    }

    private static function add_stored_fields( array &$fields, int $group, int $post, ?int $parent ): void {
        foreach ( acf_get_raw_fields( $post ) as $raw ) {
            if ( ! is_array( $raw ) || 'trash' === get_post_status( $raw['ID'] ) ) {
                continue;
            }
            $fields[] = self::field( $raw, $group, $parent, $fields );
            self::add_stored_fields( $fields, $group, (int) $raw['ID'], count( $fields ) - 1 );
        }
    }

    private static function add_local_fields( array &$fields, array $loaded, int $group, string $key, ?int $parent ): void {
        foreach ( $loaded as $raw ) {
            if ( ( $raw['parent'] ?? '' ) !== $key || $raw['key'] === $key ) {
                continue;
            }
            $fields[] = self::field( array( 'ID' => 0 ) + $raw, $group, $parent, $fields );
            self::add_local_fields( $fields, $loaded, $group, (string) $raw['key'], count( $fields ) - 1 );
        }
    }

    private static function field( array $raw, int $group, ?int $parent, array $fields ): array {
        $layout = '';
        foreach ( null === $parent ? array() : (array) ( $fields[ $parent ]['settings']['layouts'] ?? array() ) as $item ) {
            if ( is_array( $item ) && ( $item['key'] ?? null ) === ( $raw['parent_layout'] ?? '' ) ) {
                $layout = (string) ( $item['name'] ?? '' );
            }
        }
        return array(
            'key'      => (string) $raw['key'],
            'name'     => (string) ( $raw['name'] ?? '' ),
            'label'    => (string) ( $raw['label'] ?? '' ),
            'type'     => (string) ( $raw['type'] ?? '' ),
            'id'       => (int) $raw['ID'],
            'group'    => $group,
            'parent'   => $parent,
            'layout'   => $layout,
            'settings' => $raw,
        );
    }

    private static function shown_file( string $file ): string {
        $file = wp_normalize_path( $file );
        $root = trailingslashit( wp_normalize_path( ABSPATH ) );
        return 0 === strpos( $file, $root ) ? substr( $file, strlen( $root ) ) : basename( $file );
    }
}
