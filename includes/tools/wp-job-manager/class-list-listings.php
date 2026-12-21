<?php

namespace Easy_MCP_AI\Tools\WP_Job_Manager;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Listings extends Base_Tool {

    use Job_Manager_Tool;

    const STATUSES = array( 'publish', 'expired', 'pending', 'pending_payment', 'draft', 'future', 'private', 'preview' );

    const MAX_PER_PAGE = 100;

    const FLAGS = array(
        'filled'   => '_filled',
        'featured' => '_featured',
        'remote'   => '_remote_position',
    );

    const TEXTS = array(
        'location' => '_job_location',
        'company'  => '_company_name',
    );

    public function get_name() {
        return 'wp_jobmanager_list_listings';
    }

    public function get_description() {
        return 'Lists WP Job Manager job listings, newest first. Optional: `status` (a list of ' . implode( ', ', self::STATUSES ) . '; default all but preview, the unfinished submissions; pending_payment needs WC Paid Listings), `filled`, `featured` and `remote` (true or false), `expiring_within_days` (live listings whose expiry date is at most that many days away, soonest first; 0 for today, and ones already past are included), `no_expiry` (true: listings that never expire), `types` and `categories` (names, slugs or IDs; any of them), `location` and `company` (text they contain), `search` (text in the title or description), `author_id`, `page`, `per_page` (1-100, default 20). Returns { listings: [{ id, title, status, link, date, author_id, company, location, types, categories, filled, featured, remote, expires }], total, page, per_page, total_pages }. An account that may not edit other people\'s listings sees its own. Requires WP Job Manager active.';
    }

    public function get_required_capability() {
        return 'edit_job_listings';
    }

    public function get_covers(): string {
        return 'find jobs, vacancies, expiring or filled job listings, WP Job Manager';
    }

    public function get_annotations() {
        return $this->job_annotations( true, true );
    }

    public function get_input_schema() {
        $terms = array(
            'type'  => 'array',
            'items' => array( 'type' => 'string' ),
        );
        return array(
            'type'       => 'object',
            'properties' => array(
                'status'               => array(
                    'type'  => 'array',
                    'items' => array(
                        'type' => 'string',
                        'enum' => self::STATUSES,
                    ),
                ),
                'filled'               => array( 'type' => 'boolean' ),
                'featured'             => array( 'type' => 'boolean' ),
                'remote'               => array( 'type' => 'boolean' ),
                'expiring_within_days' => array(
                    'type'        => 'integer',
                    'minimum'     => 0,
                    'description' => 'Live listings whose expiry date is at most this many days away.',
                ),
                'no_expiry'            => array(
                    'type'        => 'boolean',
                    'description' => 'true: only listings without an expiry date.',
                ),
                'types'                => $terms + array( 'description' => 'Job types by name, slug or ID.' ),
                'categories'           => $terms + array( 'description' => 'Job categories by name, slug or ID.' ),
                'location'             => array( 'type' => 'string' ),
                'company'              => array( 'type' => 'string' ),
                'search'               => array(
                    'type'        => 'string',
                    'description' => 'Text in the title or description.',
                ),
                'author_id'            => array( 'type' => 'integer' ),
                'page'                 => array(
                    'type'    => 'integer',
                    'minimum' => 1,
                    'default' => 1,
                ),
                'per_page'             => array(
                    'type'    => 'integer',
                    'minimum' => 1,
                    'maximum' => self::MAX_PER_PAGE,
                    'default' => 20,
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        Job_Listings::require_available();
        $page = self::whole_number_arg( $arguments['page'] ?? 1, 'page', 'a whole number of 1 or more', 1 );
        $size = self::whole_number_arg( $arguments['per_page'] ?? 20, 'per_page', sprintf( 'a whole number from 1 to %d', self::MAX_PER_PAGE ), 1 );
        if ( $size > self::MAX_PER_PAGE ) {
            throw new \InvalidArgumentException( sprintf( 'per_page must be a whole number from 1 to %d.', self::MAX_PER_PAGE ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $args  = self::query_args( $arguments ) + array(
            'post_type' => Job_Listings::POST_TYPE,
            'orderby'   => array(
                'date' => 'DESC',
                'ID'   => 'DESC',
            ),
        );
        $query = new \WP_Query(
            array(
                'posts_per_page' => $size,
                'paged'          => $page,
            ) + $args
        );
        $total = (int) $query->found_posts;
        if ( array() === $query->posts && $page > 1 ) {
            $total = (int) ( new \WP_Query(
                array(
                    'posts_per_page' => 1,
                    'paged'          => 1,
                    'fields'         => 'ids',
                ) + $args
            ) )->found_posts;
        }
        return array(
            'listings'    => array_map( array( Job_Listings::class, 'row' ), array_values( $query->posts ) ),
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $size,
            'total_pages' => (int) ceil( $total / $size ),
        );
    }

    private static function query_args( array $arguments ): array {
        $meta = array();
        $args = array();
        foreach ( self::FLAGS as $argument => $key ) {
            if ( isset( $arguments[ $argument ] ) ) {
                $meta[] = self::boolean_arg( $arguments, $argument, false, '' ) ? array(
                    'key'   => $key,
                    'value' => '1',
                ) : self::without( $key, '1' );
            }
        }
        foreach ( self::TEXTS as $argument => $key ) {
            if ( '' !== self::text_arg( $arguments, $argument ) ) {
                $meta[] = array(
                    'key'     => $key,
                    'value'   => self::text_arg( $arguments, $argument ),
                    'compare' => 'LIKE',
                );
            }
        }
        if ( self::boolean_arg( $arguments, 'no_expiry', false, '' ) ) {
            $meta[] = array(
                'relation' => 'OR',
                array(
                    'key'     => '_job_expires',
                    'compare' => 'NOT EXISTS',
                ),
                array(
                    'key'   => '_job_expires',
                    'value' => '',
                ),
            );
        }
        $default = array_diff( self::STATUSES, array( 'preview' ) );
        if ( isset( $arguments['expiring_within_days'] ) ) {
            $days            = self::whole_number_arg( $arguments['expiring_within_days'], 'expiring_within_days', 'a whole number of 0 or more', 0 );
            $meta['expires'] = array(
                'key'     => '_job_expires',
                'value'   => array( '0000-00-01', ( new \DateTimeImmutable( '+' . min( $days, 36500 ) . ' days', wp_timezone() ) )->format( 'Y-m-d' ) ),
                'compare' => 'BETWEEN',
            );
            $args['orderby'] = array(
                'expires' => 'ASC',
                'ID'      => 'ASC',
            );
            $default         = array( 'publish' );
        }
        $args['post_status'] = self::statuses( $arguments['status'] ?? null, $default );
        $args['meta_query']  = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- the vendor keeps every field in post meta.
        $args['tax_query']   = self::term_filters( $arguments ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- as above, for types and categories.
        if ( '' !== self::text_arg( $arguments, 'search' ) ) {
            $args['s'] = self::text_arg( $arguments, 'search' );
        }
        return $args + self::author( $arguments );
    }

    private static function without( string $key, string $value ): array {
        return array(
            'relation' => 'OR',
            array(
                'key'     => $key,
                'compare' => 'NOT EXISTS',
            ),
            array(
                'key'     => $key,
                'value'   => $value,
                'compare' => '!=',
            ),
        );
    }

    private static function statuses( $sent, array $default ): array {
        $filtered = null !== $sent && array() !== $sent;
        $statuses = $filtered ? $sent : $default;
        if ( ! is_array( $statuses ) || array() !== array_diff( array_map( 'wp_json_encode', $statuses ), array_map( 'wp_json_encode', self::STATUSES ) ) ) {
            throw new \InvalidArgumentException( sprintf( 'status must be a list of %s.', implode( ', ', self::STATUSES ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $statuses = array_values( array_unique( $statuses ) );
        $missing = array_filter(
            $statuses,
            static function ( string $status ): bool {
                return null === get_post_status_object( $status );
            }
        );
        if ( $filtered && array() !== $missing ) {
            throw new \InvalidArgumentException( sprintf( 'This site has no listing status %s: WC Paid Listings adds pending_payment.', implode( ', ', $missing ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $statuses = array_diff( $statuses, $missing );
        if ( in_array( 'private', $statuses, true ) && ! current_user_can( 'read_private_job_listings' ) ) {
            if ( array( 'private' ) === array_values( $statuses ) ) {
                throw new \RuntimeException( 'Listing private job listings needs the read_private_job_listings capability.', 403 );
            }
            $statuses = array_diff( $statuses, array( 'private' ) );
        }
        return array_values( $statuses );
    }

    private static function term_filters( array $arguments ): array {
        $filters = array();
        foreach ( Job_Listings::TERMS as $argument => $taxonomy ) {
            if ( ! empty( $arguments[ $argument ] ) ) {
                $filters[] = array(
                    'taxonomy' => $taxonomy[0],
                    'terms'    => Job_Listings::checked_terms( $argument, $arguments[ $argument ], false ),
                );
            }
        }
        return $filters;
    }

    private static function author( array $arguments ): array {
        $author = self::optional_id_arg( $arguments['author_id'] ?? null, 'author_id', 'a user ID' );
        if ( current_user_can( 'edit_others_job_listings' ) ) {
            return $author > 0 ? array( 'author' => $author ) : array();
        }
        $own = get_current_user_id();
        if ( $author > 0 && $author !== $own ) {
            throw new \RuntimeException( 'This account may list only its own job listings.', 403 );
        }
        return array( 'author' => $own );
    }
}
