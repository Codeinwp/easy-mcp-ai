<?php

namespace Easy_MCP_AI\Tools\Ase;

use Easy_MCP_AI\Builders\Layout_Adapter;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Ase {

    const READ_VERSIONS = array( '9.5.3' );

    const COUNTER_OPTION = 'admin_site_enhancements_extra';

    const VALUES = 'asenha_cfgroup_values';

    const TERM_VALUES = 'asenha_cfgroup_values_for_terms';

    public static function available(): bool {
        return function_exists( 'CFG' )
            && class_exists( '\\ASENHA_CCT_Definition_Export_Import' )
            && is_object( \CFG()->api ?? null )
            && is_object( \CFG()->field_group ?? null )
            && is_array( \CFG()->fields ?? null );
    }

    public static function require_available(): void {
        if ( ! self::available() ) {
            throw Detailed_Runtime_Error::fitted( 'ASE\'s Custom Content Types are not running on this site: they need ASE Pro with "Custom Content Types" switched on under Tools › Enhancements. Nothing was read or changed.' );
        }
    }

    public static function require_writable(): void {
        self::require_available();
        if ( ! Layout_Adapter::writes_on( self::version(), self::READ_VERSIONS, array() ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'ASE %1$s is not a release these tools write on (%2$s and later patch releases), so nothing was changed. Reading works; change this in ASE\'s own screens.', self::version(), implode( ', ', self::READ_VERSIONS ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function version(): string {
        return defined( 'ASENHA_VERSION' ) ? (string) constant( 'ASENHA_VERSION' ) : '';
    }

    public static function cfg(): object {
        return \CFG();
    }

    public static function importer(): object {
        return \ASENHA_CCT_Definition_Export_Import::get_instance();
    }

    public static function forget(): void {
        self::cfg()->field_group->cache  = array();
        self::cfg()->api->cache          = array();
        self::cfg()->api->cache_for_term = array();
    }

    public static function forget_definitions(): void {
        global $wpdb;
        self::forget();
        foreach ( array( 'alloptions', 'notoptions', self::COUNTER_OPTION ) as $option ) {
            \wp_cache_delete( $option, 'options' );
        }
        $types = array_column( Definitions::KINDS, 'type' );
        $marks = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery -- $marks is a list of %s placeholders.
        foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ($marks)", $types ) ) as $id ) {
            \wp_cache_delete( (int) $id, 'posts' );
            \wp_cache_delete( (int) $id, 'post_meta' );
        }
        \wp_cache_delete( 'last_changed', 'posts' );
    }

    public static function slash( $value, int $times = 1 ) {
        if ( is_array( $value ) ) {
            foreach ( $value as $key => $item ) {
                $value[ $key ] = self::slash( $item, $times );
            }
            return $value;
        }
        return is_string( $value ) ? str_replace( '\\', str_repeat( '\\', 2 ** $times ), $value ) : $value;
    }

    public static function values_held( array $field_ids ): ?int {
        if ( array() === $field_ids ) {
            return 0;
        }
        $marks = implode( ', ', array_fill( 0, count( $field_ids ), '%d' ) );
        $total = 0;
        foreach ( array( self::VALUES, self::TERM_VALUES ) as $table ) {
            $count = self::count_rows( $table, "field_id IN ($marks)", $field_ids );
            if ( null === $count ) {
                return null;
            }
            $total += $count;
        }
        return $total;
    }

    public static function rows_named( int $post_id, array $keys ): ?array {
        global $wpdb;
        $marks = implode( ', ', array_fill( 0, count( $keys ), '%s' ) );
        // phpcs:ignore WordPress.DB.PreparedSQL, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery -- $marks is a list of %s placeholders.
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT m.meta_key, m.meta_value, v.field_id FROM {$wpdb->postmeta} m LEFT JOIN {$wpdb->prefix}" . self::VALUES . " v ON v.meta_id = m.meta_id WHERE m.post_id = %d AND m.meta_key IN ($marks)", array_merge( array( $post_id ), $keys ) ) );
        return is_array( $rows ) && '' === (string) ( $wpdb->last_error ?? '' ) ? $rows : null;
    }

    public static function count_rows( string $table, string $where, array $args ): ?int {
        global $wpdb;
        // phpcs:ignore WordPress.DB.PreparedSQL, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery -- $table is one of the constants above, $where is ours.
        $count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}{$table} WHERE {$where}", $args ) );
        return null === $count || '' !== (string) ( $wpdb->last_error ?? '' ) ? null : (int) $count;
    }
}
