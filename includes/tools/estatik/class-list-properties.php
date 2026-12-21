<?php

namespace Easy_MCP_AI\Tools\Estatik;

use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Properties extends Base_Tool {

    use Estatik_Tool;

    const SORTS = array( 'newest', 'oldest', 'lowest_price', 'highest_price', 'largest_sq_ft', 'lowest_sq_ft', 'bedrooms', 'bathrooms' );

    const STATUSES = array( 'publish', 'draft', 'pending', 'private', 'future', 'any' );

    const RANGE_FIELDS = array( 'bedrooms', 'bathrooms', 'price', 'area', 'lot_size', 'floors', 'half_baths' );

    const HEADLINE = array( 'price', 'bedrooms', 'bathrooms', 'area', 'city' );

    const ORDER_MARK = 'easy_mcp_ai_estatik_order_by_id';

    const MAX_PER_PAGE = 50;

    public function get_name() {
        return 'wp_estatik_list_properties';
    }

    public function get_description() {
        return 'Lists Estatik real estate properties through Estatik\'s own search, filtered by their fields. Optional: `min` and `max` (objects of range fields: price, area, lot_size, bedrooms, bathrooms, floors, half_baths, e.g. min { "bedrooms": 2 }, max { "price": 300000 }), `terms` (taxonomy field => term IDs or names, e.g. { "es_type": ["House"], "es_amenity": ["Pool"] }; a property matches any term of a field), `location` (city, state, province or country => place name or Estatik location term ID), `address` (text the address contains), `search` (text in the title or address), `sort` (' . implode( ', ', self::SORTS ) . '; default Estatik\'s setting), `status` (publish (default), draft, pending, private, future or any), `page`, `per_page` (1-50, default 20). Returns { properties: [{ id, title, status, link, price, bedrooms, bathrooms, area, city }] (values as the site shows them), total, page, per_page, total_pages }.' . ( Post_Type_Tool_Hint::may_describe( 'wp_estatik_get_property' ) ? ' Read every field of one with wp_estatik_get_property.' : '' ) . ' Requires Estatik active and its property editing capability.';
    }

    public function get_covers(): string {
        return 'search real estate listings, properties by price, bedrooms, city';
    }

    public function get_annotations() {
        return $this->estatik_annotations( 'read' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'min'      => array(
                    'type'        => 'object',
                    'description' => 'Lowest values: range field => number, e.g. { "bedrooms": 2, "price": 100000 }.',
                ),
                'max'      => array(
                    'type'        => 'object',
                    'description' => 'Highest values: range field => number, e.g. { "price": 300000 }.',
                ),
                'terms'    => array(
                    'type'        => 'object',
                    'description' => 'Taxonomy field => list of term IDs or names, e.g. { "es_category": ["For sale"] }.',
                ),
                'location' => array(
                    'type'        => 'object',
                    'description' => 'city, state, province or country => place name or Estatik location term ID.',
                ),
                'address'  => array(
                    'type'        => 'string',
                    'description' => 'Text the address contains.',
                ),
                'search'   => array(
                    'type'        => 'string',
                    'description' => 'Text in the title or address.',
                ),
                'sort'     => array(
                    'type' => 'string',
                    'enum' => self::SORTS,
                ),
                'status'   => array(
                    'type'    => 'string',
                    'enum'    => self::STATUSES,
                    'default' => 'publish',
                ),
                'page'     => array(
                    'type'    => 'integer',
                    'minimum' => 1,
                    'default' => 1,
                ),
                'per_page' => array(
                    'type'    => 'integer',
                    'minimum' => 1,
                    'maximum' => self::MAX_PER_PAGE,
                    'default' => 20,
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        Property_Fields::require_available();
        if ( ! function_exists( 'es_get_properties_query_args' ) ) {
            throw new \RuntimeException( 'This Estatik version lacks es_get_properties_query_args() (the tools were built on Estatik 4.3.9), so properties cannot be searched here.' );
        }
        $status = self::status( $arguments['status'] ?? 'publish' );
        $page   = self::number( $arguments, 'page', 1, PHP_INT_MAX, 1 );
        $size   = self::number( $arguments, 'per_page', 1, self::MAX_PER_PAGE, 20 );
        $fields = Property_Fields::fields();
        $filter = array_merge(
            self::ranges( $arguments, 'min', $fields ),
            self::ranges( $arguments, 'max', $fields ),
            self::terms( $arguments['terms'] ?? null, $fields ),
            self::location( $arguments['location'] ?? null, $fields )
        );
        foreach ( array( 'address' => 'address', 'search' => 'keywords' ) as $argument => $field ) {
            if ( isset( $arguments[ $argument ] ) && '' !== self::text_arg( $arguments, $argument ) ) {
                $filter[ $field ] = self::text_arg( $arguments, $argument );
            }
        }
        if ( isset( $arguments['sort'] ) ) {
            if ( ! in_array( $arguments['sort'], self::SORTS, true ) ) {
                throw new \InvalidArgumentException( sprintf( 'sort must be one of %s.', implode( ', ', self::SORTS ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $filter['sort'] = $arguments['sort'];
        }
        $args  = \es_get_properties_query_args(
            array(
                'query'    => array(
                    'post_type'      => Property_Fields::POST_TYPE,
                    'post_status'    => $status,
                    'posts_per_page' => $size,
                    'paged'          => $page,
                ),
                'fields'   => $filter,
                'settings' => array( 'strict_address' => true ),
            )
        );
        $query = self::query( is_array( $args ) ? array_merge( $args, array( 'no_found_rows' => false ) ) : array() );
        $rows  = array();
        foreach ( $query->posts as $post ) {
            $rows[] = self::row( $post );
        }
        $total = (int) $query->found_posts;
        return array(
            'properties'  => $rows,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $size,
            'total_pages' => (int) ceil( $total / $size ),
        );
    }

    private static function row( \WP_Post $post ): array {
        $row = array(
            'id'     => (int) $post->ID,
            'title'  => get_the_title( $post ),
            'status' => (string) $post->post_status,
            'link'   => (string) get_permalink( $post ),
        );
        foreach ( self::HEADLINE as $field ) {
            $row[ $field ] = Property_Fields::shown( \es_get_the_formatted_field( $field, $post->ID ) );
        }
        return $row;
    }

    private static function status( $status ): string {
        if ( ! in_array( $status, self::STATUSES, true ) ) {
            throw new \InvalidArgumentException( sprintf( 'status must be one of %s.', implode( ', ', self::STATUSES ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( 'publish' !== $status && ( ! current_user_can( 'edit_others_es_properties' ) || ! current_user_can( 'read_private_es_properties' ) ) ) {
            throw new \RuntimeException( sprintf( 'Listing %s properties needs Estatik\'s edit_others_es_properties and read_private_es_properties capabilities.', $status ), 403 ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $status;
    }

    private static function number( array $arguments, string $key, int $min, int $max, int $default ): int {
        if ( ! isset( $arguments[ $key ] ) ) {
            return $default;
        }
        $value = $arguments[ $key ];
        if ( ! is_int( $value ) || $value < $min || $value > $max ) {
            throw new \InvalidArgumentException( sprintf( '%1$s must be a whole number from %2$d to %3$d.', $key, $min, $max ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $value;
    }

    private static function ranges( array $arguments, string $bound, array $fields ): array {
        if ( ! isset( $arguments[ $bound ] ) ) {
            return array();
        }
        if ( ! is_array( $arguments[ $bound ] ) ) {
            throw new \InvalidArgumentException( sprintf( '%s must be an object of range fields and numbers.', $bound ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $ranges = array_values( array_intersect( array_map( 'strval', (array) apply_filters( 'es_get_properties_range_fields', self::RANGE_FIELDS ) ), array_keys( $fields ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Estatik's own filter, read as its search reads it.
        $filter = array();
        foreach ( $arguments[ $bound ] as $field => $value ) {
            if ( ! in_array( (string) $field, $ranges, true ) ) {
                throw new \InvalidArgumentException( Refusal_Text::fit( '%1$s: %2$s is not a range field; use one of %3$s.', array( $bound, (string) $field, implode( ', ', $ranges ) ), 1 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( ( ! is_int( $value ) && ! is_float( $value ) && ! is_string( $value ) ) || ! is_numeric( $value ) ) {
                throw new \InvalidArgumentException( Refusal_Text::fit( '%1$s.%2$s must be a number.', array( $bound, (string) $field ), 1 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $filter[ $bound . '_' . $field ] = (string) $value;
        }
        return $filter;
    }

    private static function query( array $args ): \WP_Query {
        $args[ self::ORDER_MARK ] = true;
        add_filter( 'posts_orderby', array( self::class, 'order_by_id' ), PHP_INT_MAX, 2 );
        try {
            return new \WP_Query( $args );
        } finally {
            remove_filter( 'posts_orderby', array( self::class, 'order_by_id' ), PHP_INT_MAX );
        }
    }

    public static function order_by_id( $orderby, $query ) {
        global $wpdb;
        if ( '' === (string) $orderby || empty( $query->query_vars[ self::ORDER_MARK ] ) ) {
            return $orderby;
        }
        return $orderby . ", {$wpdb->posts}.ID ASC";
    }

    private static function terms( $terms, array $fields ): array {
        if ( null === $terms ) {
            return array();
        }
        if ( ! is_array( $terms ) ) {
            throw new \InvalidArgumentException( 'terms must be an object of taxonomy fields and term lists.' );
        }
        $filter = array();
        foreach ( $terms as $field => $value ) {
            $field = (string) $field;
            if ( ! isset( $fields[ $field ] ) || 'terms' !== Property_Fields::kind( $field, $fields[ $field ] ) ) {
                throw new \InvalidArgumentException( Refusal_Text::fit( 'terms: %s is not a taxonomy field of Estatik.', array( $field ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $ids = array();
            foreach ( is_array( $value ) ? $value : array( $value ) as $one ) {
                $id = Property_Fields::term_id( $field, $one );
                if ( null === $id ) {
                    throw new \InvalidArgumentException( Refusal_Text::fit( 'terms: %1$s has no term %2$s.', array( $field, is_scalar( $one ) ? (string) $one : (string) wp_json_encode( $one ) ), 1 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                $ids[] = $id;
            }
            if ( array() !== $ids ) {
                $filter[ $field ] = $ids;
            }
        }
        return $filter;
    }

    private static function location( $location, array $fields ): array {
        if ( null === $location ) {
            return array();
        }
        if ( ! is_array( $location ) ) {
            throw new \InvalidArgumentException( 'location must be an object of location fields and places.' );
        }
        $filter = array();
        foreach ( $location as $field => $place ) {
            $field = (string) $field;
            if ( ! isset( $fields[ $field ] ) || 'location' !== Property_Fields::kind( $field, $fields[ $field ] ) ) {
                throw new \InvalidArgumentException( Refusal_Text::fit( 'location: %s is not a location field of Estatik.', array( $field ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $id = Property_Fields::term_id( Property_Fields::LOCATION_TAXONOMY, $place );
            if ( null === $id ) {
                throw new \InvalidArgumentException( Refusal_Text::fit( 'location: Estatik has no place named %s, so no property is in it.', array( is_scalar( $place ) ? (string) $place : (string) wp_json_encode( $place ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $filter[ $field ] = (string) $id;
        }
        return $filter;
    }
}
