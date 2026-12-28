<?php

namespace Easy_MCP_AI\Tools\ACF;

use Easy_MCP_AI\Database_Read;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Acf_Definition_Problems {

    public static function find( ?array $fields = null, ?int $group = null ): array {
        $all      = Acf_Definitions::fields();
        $wanted   = $fields ?? array_keys( $all );
        $problems = array_merge(
            null === $fields || null !== $group ? self::shared_group_keys( $group ) : array(),
            self::shared( $wanted, 'duplicate_key', '%1$d fields have the key %2$s, and ACF finds only one of them: %3$s.' ),
            self::shared( $wanted, 'duplicate_name', '%1$d fields of one parent have the name "%2$s", so they store one value between them: %3$s.' )
        );
        $keys     = array_merge( array_column( $all, 'key' ), array_column( Acf_Definitions::groups(), 'key' ) );
        foreach ( $wanted as $position ) {
            $field = $all[ $position ];
            $shown = self::shown( $position );
            $type  = acf_get_field_type( $field['type'] );
            if ( 0 !== strpos( $field['key'], 'field_' ) ) {
                $problems[] = self::problem( 'malformed_key', sprintf( '%s has a key that does not start with field_, so ACF does not read it as a key.', $shown ) );
            }
            if ( ! is_object( $type ) ) {
                $problems[] = self::problem( 'unknown_type', sprintf( '%1$s has the type "%2$s", which no active plugin provides.', $shown, $field['type'] ) );
            } elseif ( '' === $field['name'] && 'layout' !== $type->category ) {
                $problems[] = self::problem( 'no_name', sprintf( '%s has no name, so its values cannot be stored.', $shown ) );
            }
            foreach ( array_diff( self::named_keys( $field['settings'] ), $keys ) as $missing ) {
                $problems[] = self::problem( 'missing_field', sprintf( '%1$s names %2$s in its conditional logic, clone, collapsed or bidirectional setting, and no field has that key.', $shown, $missing ) );
            }
        }
        return null === $fields ? array_merge( $problems, self::orphans() ) : $problems;
    }

    public static function named_keys( array $settings ): array {
        $keys = array();
        foreach ( (array) ( $settings['conditional_logic'] ?? array() ) as $rules ) {
            foreach ( is_array( $rules ) ? $rules : array() as $rule ) {
                $keys[] = is_array( $rule ) ? (string) ( $rule['field'] ?? '' ) : '';
            }
        }
        $keys   = array_merge( $keys, 'clone' === ( $settings['type'] ?? '' ) ? array_map( 'strval', array_filter( (array) ( $settings['clone'] ?? array() ), 'is_scalar' ) ) : array() );
        $keys   = array_merge( $keys, array_map( 'strval', array_filter( (array) ( $settings['bidirectional_target'] ?? array() ), 'is_scalar' ) ) );
        $keys[] = (string) ( $settings['collapsed'] ?? '' );
        return array_values( array_unique( array_filter( $keys ) ) );
    }

    private static function shared( array $wanted, string $problem, string $detail ): array {
        $same = array();
        foreach ( Acf_Definitions::fields() as $position => $field ) {
            if ( 'duplicate_key' === $problem ) {
                $same[ $field['key'] ][] = $position;
            } elseif ( '' !== $field['name'] ) {
                $same[ implode( ':', array( $field['group'], $field['parent'] ?? '', $field['layout'], $field['name'] ) ) ][] = $position;
            }
        }
        $problems = array();
        foreach ( $same as $positions ) {
            if ( count( $positions ) > 1 && array() !== array_intersect( $positions, $wanted ) ) {
                $field      = Acf_Definitions::fields()[ $positions[0] ];
                $problems[] = self::problem( $problem, sprintf( $detail, count( $positions ), 'duplicate_key' === $problem ? $field['key'] : $field['name'], implode( '; ', array_map( array( self::class, 'shown' ), $positions ) ) ) );
            }
        }
        return $problems;
    }

    private static function shared_group_keys( ?int $wanted ): array {
        $same = array();
        foreach ( Acf_Definitions::groups() as $position => $group ) {
            $same[ $group['key'] ][ $position ] = sprintf( '"%1$s" (ID %2$d)', $group['title'], $group['id'] );
        }
        $problems = array();
        foreach ( $same as $key => $groups ) {
            if ( count( $groups ) > 1 && ( null === $wanted || isset( $groups[ $wanted ] ) ) ) {
                $problems[] = self::problem( 'duplicate_group_key', sprintf( '%1$d field groups have the key %2$s, and ACF finds only one of them: %3$s.', count( $groups ), $key, implode( '; ', $groups ) ) );
            }
        }
        return $problems;
    }

    private static function orphans(): array {
        global $wpdb;
        $read = new Database_Read( $wpdb );
        $rows = $wpdb->get_results( "SELECT f.ID, f.post_name, f.post_title FROM {$wpdb->posts} f LEFT JOIN {$wpdb->posts} p ON p.ID = f.post_parent AND p.post_type IN ('acf-field', 'acf-field-group') WHERE f.post_type = 'acf-field' AND f.post_status = 'publish' AND p.ID IS NULL ORDER BY f.ID", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WordPress has no query for a missing parent.
        if ( $read->failed() || ! is_array( $rows ) ) {
            throw new \RuntimeException( 'The database did not answer while the field definitions were read.' );
        }
        return array_map(
            static function ( array $row ): array {
                return self::problem( 'orphan_field', sprintf( 'The field "%1$s" (%2$s, ID %3$d) is in no field group: its group or parent field is gone.', $row['post_title'], $row['post_name'], $row['ID'] ) );
            },
            $rows
        );
    }

    private static function shown( int $position ): string {
        $field = Acf_Definitions::fields()[ $position ];
        return sprintf( '"%1$s" (%2$s, %3$sin "%4$s")', $field['label'], $field['key'], $field['id'] > 0 ? 'ID ' . $field['id'] . ', ' : '', Acf_Definitions::groups()[ $field['group'] ]['title'] );
    }

    private static function problem( string $problem, string $detail ): array {
        return array( 'problem' => $problem, 'detail' => $detail );
    }
}
