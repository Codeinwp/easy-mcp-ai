<?php
namespace Easy_MCP_AI\Cli_Router\Handlers;

use Easy_MCP_AI\Cli_Router\Command_Handler;
use Easy_MCP_AI\Cli_Router\Context;
use Easy_MCP_AI\Cli_Router\Invocation;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Term_Handler extends Command_Handler {

    const NONE_EXISTS = 'None of the taxonomies named exists, so no term count was recounted.';

    const COUNT_REFUSED = 'Could not update %1$s term count: the database refused the count write of term_taxonomy_id %2$s (%3$s) (GitHub #1448).';

    const COUNT_NOT_STORED = 'Could not update %1$s term count: the database does not hold the count WordPress computed for term_taxonomy_id %2$s afterwards: the row is unchanged, so a query filter cancelled the write or the database skipped it (GitHub #1448).';

    const COUNT_UNCOMPUTED = 'Could not update %1$s term count: WordPress could not compute the count of term_taxonomy_id %2$s (its count query failed) (GitHub #1448).';

    public function preflight_recount( Invocation $inv, Context $ctx ): void {
        foreach ( $inv->args as $taxonomy ) {
            $tax = \taxonomy_exists( (string) $taxonomy ) ? \get_taxonomy( (string) $taxonomy ) : null;
            if ( $tax ) {
                $ctx->require_cap( (string) $tax->cap->edit_terms );
            }
        }
    }

    public function recount( Invocation $inv, Context $ctx ): void {
        foreach ( (array) ( $inv->route['not_captured'] ?? array() ) as $phrase ) {
            $ctx->not_captured( (string) $phrase );
        }
        $recounted = false;
        foreach ( $inv->args as $taxonomy ) {
            $taxonomy = (string) $taxonomy;
            if ( ! \taxonomy_exists( $taxonomy ) ) {
                $ctx->out->warning( "Taxonomy {$taxonomy} does not exist." );
                continue;
            }
            $ctx->require_cap( (string) \get_taxonomy( $taxonomy )->cap->edit_terms );

            $rows_before       = self::stored_rows( $taxonomy );
            $before            = self::stored_counts( $taxonomy );
            $term_taxonomy_ids = array_keys( $before );

            $outcome   = self::count_writes(
                static function () use ( $term_taxonomy_ids, $taxonomy ): void {
                    \wp_update_term_count( $term_taxonomy_ids, $taxonomy );
                },
                $term_taxonomy_ids
            );
            $recounted = true;

            if ( self::stored_counts( $taxonomy ) !== $before ) {
                $ctx->mark_changed();
            }
            $errors = self::failures( $taxonomy, $outcome, $rows_before, self::stored_rows( $taxonomy ) );
            if ( $errors ) {
                $ctx->out->error( implode( ' ', $errors ) );
            }
            $ctx->out->success( "Updated {$taxonomy} term count." );
        }
        if ( ! $recounted ) {
            $ctx->fail_missing_target( self::NONE_EXISTS );
        }
    }

    public function describe_recount( Invocation $inv ): array {
        $lines = array();
        foreach ( $inv->args as $taxonomy ) {
            $taxonomy = (string) $taxonomy;
            if ( ! \taxonomy_exists( $taxonomy ) ) {
                $lines[] = "Taxonomy '{$taxonomy}': does not exist → skipped with a Warning";
                continue;
            }
            $counts  = self::stored_counts( $taxonomy );
            $lines[] = sprintf(
                "Taxonomy '%s': %d %s, stored counts totalling %d → recount every term's count",
                $taxonomy,
                count( $counts ),
                1 === count( $counts ) ? 'term' : 'terms',
                array_sum( $counts )
            );
        }
        return $lines;
    }

    private static function failures( string $taxonomy, array $outcome, ?array $before, ?array $after ): array {
        $errors    = array();
        $by_reason = array();
        foreach ( $outcome['refused'] as $tt_id => $reason ) {
            $by_reason[ $reason ][] = $tt_id;
        }
        foreach ( $by_reason as $reason => $tt_ids ) {
            $errors[] = sprintf( self::COUNT_REFUSED, $taxonomy, implode( ', ', $tt_ids ), $reason );
        }
        $unstored   = array();
        $uncomputed = array();
        foreach ( $outcome['announced'] as $tt_id => $count ) {
            if ( null === $count ) {
                $uncomputed[] = $tt_id;
            } elseif ( ! isset( $outcome['refused'][ $tt_id ] ) && isset( $before[ $tt_id ], $after[ $tt_id ] ) && $after[ $tt_id ] === $before[ $tt_id ] && $after[ $tt_id ] !== $count ) {
                $unstored[] = $tt_id;
            }
        }
        if ( $unstored ) {
            $errors[] = sprintf( self::COUNT_NOT_STORED, $taxonomy, implode( ', ', $unstored ) );
        }
        if ( $uncomputed ) {
            $errors[] = sprintf( self::COUNT_UNCOMPUTED, $taxonomy, implode( ', ', $uncomputed ) );
        }
        return $errors;
    }

    private static function count_writes( callable $recount, array $ids ): array {
        $refused   = array();
        $announced = array();
        $named     = array_fill_keys( array_map( 'intval', $ids ), true );
        $blog      = \get_current_blog_id();
        $ours      = static function ( $tt_id ) use ( $named, $blog ): bool {
            return isset( $named[ (int) $tt_id ] ) && \get_current_blog_id() === $blog;
        };
        $computed  = static function ( $tt_id, $name = '', $count = 0 ) use ( &$announced, $ours ): void {
            if ( $ours( $tt_id ) ) {
                $announced[ (int) $tt_id ] = null === $count ? null : (int) $count;
            }
        };
        $written   = static function ( $tt_id, $name = '', $args = array() ) use ( &$refused, $ours ): void {
            global $wpdb;
            $tt_id = (int) $tt_id;
            if ( ! empty( $args ) || ! $ours( $tt_id ) ) {
                return;
            }
            $error = (string) ( $wpdb->last_error ?? '' );
            unset( $refused[ $tt_id ] );
            if ( '' !== $error ) {
                $reason            = trim( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', html_entity_decode( \wp_strip_all_tags( $error ), ENT_QUOTES, 'UTF-8' ) ) );
                $refused[ $tt_id ] = strlen( $reason ) > 300 ? substr( $reason, 0, 297 ) . '...' : $reason;
            }
        };
        \add_action( 'edited_term_taxonomy', $written, PHP_INT_MIN, 3 );
        \add_action( 'update_term_count', $computed, PHP_INT_MIN, 3 );
        try {
            $recount();
        } finally {
            \remove_action( 'edited_term_taxonomy', $written, PHP_INT_MIN );
            \remove_action( 'update_term_count', $computed, PHP_INT_MIN );
        }
        return array(
            'refused'   => $refused,
            'announced' => $announced,
        );
    }

    private static function stored_rows( string $taxonomy ): ?array {
        global $wpdb;
        $kept = array( $wpdb->last_result, $wpdb->last_query, $wpdb->num_rows, $wpdb->rows_affected, $wpdb->insert_id, $wpdb->last_error );
        try {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the stored rows are the answer, read past every cache.
            $read = $wpdb->query( $wpdb->prepare( "SELECT term_taxonomy_id, count FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", $taxonomy ) );
            $rows = false === $read ? null : (array) $wpdb->last_result;
        } finally {
            list( $wpdb->last_result, $wpdb->last_query, $wpdb->num_rows, $wpdb->rows_affected, $wpdb->insert_id, $wpdb->last_error ) = $kept;
        }
        if ( null === $rows ) {
            return null;
        }
        $counts = array();
        foreach ( $rows as $row ) {
            if ( is_object( $row ) && isset( $row->term_taxonomy_id, $row->count ) ) {
                $counts[ (int) $row->term_taxonomy_id ] = (int) $row->count;
            }
        }
        return $counts;
    }

    private static function stored_counts( string $taxonomy ): array {
        $terms = \get_terms(
            array(
                'taxonomy'   => $taxonomy,
                'hide_empty' => false,
            )
        );
        $counts = array();
        if ( ! is_array( $terms ) ) {
            return $counts;
        }
        foreach ( $terms as $term ) {
            if ( is_object( $term ) && isset( $term->term_taxonomy_id ) ) {
                $counts[ (int) $term->term_taxonomy_id ] = (int) $term->count;
            }
        }
        return $counts;
    }
}
