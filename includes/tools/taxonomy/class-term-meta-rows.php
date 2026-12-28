<?php
namespace Easy_MCP_AI\Tools\Taxonomy;

use Easy_MCP_AI\Database_Read;
use Easy_MCP_AI\Tools\Posts\Text_Matcher;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Term_Meta_Rows {

    const MAX_ROWS = 20;

    public static function terms_holding( string $taxonomy, string $key, array $needles, int $after, array $term_ids, int $limit ): array {
        global $wpdb;
        $sql    = "SELECT DISTINCT tm.term_id FROM {$wpdb->termmeta} tm INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = tm.term_id WHERE tt.taxonomy = %s AND tm.meta_key = %s AND tm.meta_key = BINARY %s AND tm.term_id > %d";
        $values = array( $taxonomy, $key, $key, $after );
        if ( array() !== $term_ids ) {
            $sql   .= ' AND tm.term_id IN (' . implode( ', ', array_fill( 0, count( $term_ids ), '%d' ) ) . ')';
            $values = array_merge( $values, $term_ids );
        }
        $sql .= ' AND (' . implode( ' OR ', array_fill( 0, count( $needles ), 'tm.meta_value LIKE BINARY %s' ) ) . ') ORDER BY tm.term_id ASC LIMIT %d';
        foreach ( $needles as $needle ) {
            $values[] = '%' . $wpdb->esc_like( $needle ) . '%';
        }
        $values[] = $limit;
        $read     = new Database_Read( $wpdb );
        $found    = $wpdb->get_col( $wpdb->prepare( $sql, $values ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- only $wpdb's table names are in $sql, every value is a placeholder.
        self::refuse_failed( $read );
        return array_map( 'intval', (array) $found );
    }

    public static function key_is_used( string $taxonomy, string $key ): bool {
        global $wpdb;
        $read  = new Database_Read( $wpdb );
        $found = $wpdb->get_var( $wpdb->prepare( "SELECT tm.meta_id FROM {$wpdb->termmeta} tm INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = tm.term_id WHERE tt.taxonomy = %s AND tm.meta_key = %s AND tm.meta_key = BINARY %s LIMIT 1", $taxonomy, $key, $key ) );
        self::refuse_failed( $read );
        return null !== $found;
    }

    public static function of_term( int $term_id, string $key, int $max_bytes = Text_Matcher::MAX_SUBJECT_BYTES ): array {
        global $wpdb;
        $read = new Database_Read( $wpdb );
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, LENGTH(meta_value) AS bytes, IF(LENGTH(meta_value) <= %d, meta_value, NULL) AS value FROM {$wpdb->termmeta} WHERE term_id = %d AND meta_key = %s ORDER BY meta_id ASC LIMIT %d", $max_bytes, $term_id, $key, self::MAX_ROWS ), ARRAY_A );
        self::refuse_failed( $read );
        return array_map(
            static function ( array $row ): array {
                return array(
                    'meta_key' => (string) $row['meta_key'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a member of the result, not a query.
                    'bytes'    => (int) $row['bytes'],
                    'value'    => null === $row['value'] ? null : (string) $row['value'],
                );
            },
            array_values( (array) $rows )
        );
    }

    public static function spelled( array $rows, string $key ): array {
        return array_values(
            array_filter(
                $rows,
                static function ( array $row ) use ( $key ): bool {
                    return $row['meta_key'] === $key;
                }
            )
        );
    }

    private static function refuse_failed( Database_Read $read ): void {
        if ( $read->failed() ) {
            throw new \RuntimeException( 'The database did not answer the read of the term meta table.' );
        }
    }
}
