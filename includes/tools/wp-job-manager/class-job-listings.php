<?php

namespace Easy_MCP_AI\Tools\WP_Job_Manager;

use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Job_Listings {

    const POST_TYPE  = 'job_listing';
    const REST_BASE  = 'job-listings';
    const TYPES      = 'job_listing_type';
    const CATEGORIES = 'job_listing_category';

    const TERMS = array(
        'types'      => array( self::TYPES, 'job_manager_enable_types' ),
        'categories' => array( self::CATEGORIES, 'job_manager_enable_categories' ),
    );

    const HIDDEN_BY = array(
        '_remote_position'     => 'job_manager_enable_remote_position',
        '_job_salary'          => 'job_manager_enable_salary',
        '_job_salary_currency' => 'job_manager_enable_salary and job_manager_enable_salary_currency',
        '_job_salary_unit'     => 'job_manager_enable_salary and job_manager_enable_salary_unit',
    );

    const STATS = array(
        'views'              => 'job_view',
        'unique_views'       => 'job_view_unique',
        'search_impressions' => 'job_search_impression',
        'apply_clicks'       => 'job_apply_click',
    );

    const MAX_LISTED = 30;

    public static function require_available(): void {
        if ( ! class_exists( 'WP_Job_Manager_Post_Types' ) || ! post_type_exists( self::POST_TYPE ) ) {
            throw new \RuntimeException( 'This needs WP Job Manager active. Nothing was read or changed.' );
        }
        foreach ( array( 'get_job_listing_fields', 'set_job_expiration', 'get_job_expiration', 'has_job_expired', 'prepare_job_expires_time' ) as $method ) {
            if ( ! method_exists( 'WP_Job_Manager_Post_Types', $method ) ) {
                throw new \RuntimeException( sprintf( 'This WP Job Manager version lacks %s() (the tools were built on 2.4.13). Nothing was read or changed.', $method ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
    }

    public static function listing( int $id ): object {
        $post = get_post( $id );
        if ( ! is_object( $post ) || self::POST_TYPE !== $post->post_type ) {
            throw new \InvalidArgumentException( sprintf( 'No job listing has ID %d.%s Nothing was read or changed.', $id, Post_Type_Tool_Hint::may_reach( 'wp_jobmanager_list_listings' ) ? ' wp_jobmanager_list_listings lists them.' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! current_user_can( 'edit_post', $id ) ) {
            throw new \RuntimeException( sprintf( 'This account may not edit job listing %d. Nothing was read or changed.', $id ), 403 ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $post;
    }

    public static function fields( int $id = 0 ): array {
        $fields = array();
        foreach ( self::registry() as $key => $field ) {
            $show = $field['show_in_admin'];
            if ( ! is_bool( $show ) && is_callable( $show ) ) {
                $show = call_user_func( $show, true, $key, $id, get_current_user_id() );
            }
            if ( ! $show || 'info' === $field['type'] ) {
                continue;
            }
            $fields[ self::name( $key ) ] = array(
                'key'     => $key,
                'label'   => (string) $field['label'],
                'kind'    => self::kind( $key, $field ),
                'options' => isset( $field['options'] ) && is_array( $field['options'] ) ? array_map( 'strval', $field['options'] ) : array(),
                'auth'    => $field['auth_edit_callback'],
                'view'    => $field['auth_view_callback'],
            );
        }
        return $fields;
    }

    private static function registry(): array {
        return \WP_Job_Manager_Post_Types::get_job_listing_fields();
    }

    private static function name( string $key ): string {
        return ltrim( $key, '_' );
    }

    private static function kind( string $key, array $field ): string {
        if ( '_job_expires' === $key ) {
            return 'date';
        }
        if ( 'multiselect' === $field['type'] || ! empty( $field['multiple'] ) ) {
            return 'list';
        }
        if ( 'checkbox' === $field['type'] ) {
            return 'boolean';
        }
        return in_array( $field['type'], array( 'select', 'radio' ), true ) ? 'choice' : 'text';
    }

    public static function checked_fields( $sent, int $id ): array {
        if ( ! is_array( $sent ) || ( array() !== $sent && array_values( $sent ) === $sent ) ) {
            throw new \InvalidArgumentException( 'fields must be an object of field names and values, e.g. { "job_location": "Berlin", "filled": true }. Nothing was changed.' );
        }
        $fields  = self::fields( $id );
        $checked = array();
        foreach ( $sent as $name => $value ) {
            $name = (string) $name;
            if ( ! isset( $fields[ $name ] ) ) {
                throw new \InvalidArgumentException( self::unknown_field( $name, array_keys( $fields ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $field = $fields[ $name ];
            $may   = $id > 0
                ? current_user_can( 'edit_post_meta', $id, $field['key'] )
                : (bool) call_user_func( $field['auth'], false, $field['key'], 0, get_current_user_id() );
            if ( ! $may ) {
                throw new \RuntimeException( sprintf( 'WP Job Manager does not let this account change %s. Nothing was changed.', $name ), 403 ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $checked[ $name ] = self::checked_value( $name, $field, $value );
        }
        return $checked;
    }

    private static function unknown_field( string $name, array $names ): string {
        $setting = self::HIDDEN_BY[ '_' . $name ] ?? null;
        return null !== $setting && isset( self::registry()[ '_' . $name ] )
            ? sprintf( 'This site does not show %1$s: its setting %2$s is off. Nothing was changed.', $name, $setting )
            : sprintf( 'WP Job Manager has no field "%1$s" here. Nothing was changed. Its fields: %2$s.', $name, implode( ', ', $names ) );
    }

    private static function checked_value( string $name, array $field, $value ) {
        $value   = null === $value ? '' : $value;
        $problem = self::problem( $field, $value );
        if ( null !== $problem ) {
            throw new \InvalidArgumentException( sprintf( '%1$s must be %2$s, not %3$s. Nothing was changed.', $name, $problem, (string) wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( 'boolean' === $field['kind'] ) {
            return $value ? 1 : 0;
        }
        $value  = 'list' === $field['kind'] ? array_map( 'strval', array_values( (array) $value ) ) : trim( (string) $value );
        $stored = sanitize_meta( $field['key'], $value, 'post', self::POST_TYPE );
        if ( $stored !== $value ) {
            throw new \InvalidArgumentException( sprintf( '%1$s: WP Job Manager would store %2$s instead of what was sent. Send the value as it should be stored. Nothing was changed.', $name, (string) wp_json_encode( $stored, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $value;
    }

    private static function problem( array $field, $value ): ?string {
        if ( 'boolean' === $field['kind'] ) {
            return is_bool( $value ) || in_array( $value, array( 0, 1 ), true ) ? null : 'true or false';
        }
        if ( 'list' === $field['kind'] ) {
            foreach ( is_array( $value ) ? $value : array( array() ) as $one ) {
                if ( ! is_scalar( $one ) || ( array() !== $field['options'] && ! array_key_exists( (string) $one, $field['options'] ) ) ) {
                    return array() === $field['options'] ? 'a list of texts' : 'a list of ' . self::listed( array_keys( $field['options'] ) );
                }
            }
            return null;
        }
        if ( ! is_string( $value ) && ! is_int( $value ) && ! is_float( $value ) ) {
            return 'text';
        }
        $text = trim( (string) $value );
        if ( '' === $text ) {
            return null;
        }
        if ( 'date' === $field['kind'] ) {
            return null === self::date( $text ) ? 'a date as YYYY-MM-DD, or "" for none' : null;
        }
        if ( 'choice' === $field['kind'] ) {
            return array_key_exists( $text, $field['options'] ) ? null : 'one of ' . self::listed( array_filter( array_map( 'strval', array_keys( $field['options'] ) ), 'strlen' ) );
        }
        return '_application' === $field['key'] ? self::application_problem( $text ) : null;
    }

    private static function application_problem( string $text ): ?string {
        $allowed = (string) get_option( 'job_manager_allowed_application_method', '' );
        $email   = (bool) is_email( $text );
        $url = ! $email && 1 === preg_match( '~^https?://[^\s/?#%:\[\]]+(?::[0-9]+)?(?:[/?#]|$)~i', $text ) && is_array( wp_parse_url( $text ) );
        if ( 'email' === $allowed && ! $email ) {
            return 'an email address (job_manager_allowed_application_method)';
        }
        if ( 'url' === $allowed && ! $url ) {
            return 'a web address starting with https:// (job_manager_allowed_application_method)';
        }
        return $email || $url ? null : 'an email address or a web address starting with https://';
    }

    private static function date( string $text ): ?\DateTimeImmutable {
        $date = \DateTimeImmutable::createFromFormat( 'Y-m-d', $text, wp_timezone() );
        return $date && $date->format( 'Y-m-d' ) === $text ? \WP_Job_Manager_Post_Types::instance()->prepare_job_expires_time( $date ) : null;
    }

    public static function has_passed( string $text ): bool {
        $date = self::date( $text );
        return null !== $date && $date < new \DateTimeImmutable( 'now', wp_timezone() );
    }

    public static function checked_terms( string $argument, $sent, bool $for_save = true ): array {
        list( $taxonomy, $setting ) = self::TERMS[ $argument ];
        if ( ! taxonomy_exists( $taxonomy ) ) {
            throw new \InvalidArgumentException( sprintf( 'This site does not use job %1$s: its setting %2$s is off. Nothing was changed.', $argument, $setting ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! is_array( $sent ) ) {
            throw new \InvalidArgumentException( sprintf( '%s must be a list of names, slugs or IDs. Nothing was changed.', $argument ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $ids = array();
        foreach ( $sent as $one ) {
            $id = self::term_id( $taxonomy, $one );
            if ( null === $id ) {
                $names = self::term_names( $argument );
                throw new \InvalidArgumentException( sprintf( '%1$s: no term is %2$s. Nothing was changed. There are: %3$s.', $argument, (string) wp_json_encode( $one, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), array() === $names ? 'none' : self::listed( (array) $names ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $ids[ $id ] = $id;
        }
        if ( $for_save && 'types' === $argument && count( $ids ) > 1 && ! job_manager_multi_job_type() ) {
            throw new \InvalidArgumentException( 'This site allows one job type per listing (its setting job_manager_multi_job_type is off). Nothing was changed.' );
        }
        sort( $ids );
        return $ids;
    }

    public static function term_names( string $argument ): ?array {
        $taxonomy = self::TERMS[ $argument ][0];
        if ( ! taxonomy_exists( $taxonomy ) ) {
            return null;
        }
        $names = get_terms(
            array(
                'taxonomy'   => $taxonomy,
                'hide_empty' => false,
                'fields'     => 'names',
            )
        );
        return is_array( $names ) ? array_map( 'strval', array_values( $names ) ) : array();
    }

    public static function field_list(): array {
        $types = array(
            'boolean' => 'true or false',
            'choice'  => 'one of options',
            'date'    => 'YYYY-MM-DD or ""',
        );
        $list  = array();
        foreach ( self::fields() as $name => $field ) {
            $list[ $name ] = array(
                'label' => wp_strip_all_tags( $field['label'] ),
                'type'  => $types[ $field['kind'] ] ?? $field['kind'],
            ) + ( array() === $field['options'] ? array() : array( 'options' => array_map( 'strval', array_keys( $field['options'] ) ) ) );
        }
        return $list;
    }

    private static function term_id( string $taxonomy, $value ): ?int {
        if ( ! is_string( $value ) && ! is_int( $value ) ) {
            return null;
        }
        $term = ctype_digit( (string) $value ) ? get_term_by( 'id', (int) $value, $taxonomy ) : false;
        foreach ( array( 'slug', 'name' ) as $by ) {
            $term = $term ? $term : get_term_by( $by, trim( (string) $value ), $taxonomy );
        }
        return is_object( $term ) ? (int) $term->term_id : null;
    }

    private static function listed( array $choices ): string {
        $more = count( $choices ) - self::MAX_LISTED;
        return implode( ', ', array_slice( $choices, 0, self::MAX_LISTED ) ) . ( $more > 0 ? sprintf( ' and %d more', $more ) : '' );
    }

    public static function values( int $id ): array {
        $post   = get_post( $id );
        $values = array(
            'title'       => (string) $post->post_title,
            'description' => (string) $post->post_content,
            'status'      => (string) $post->post_status,
            'logo_id'     => (int) get_post_thumbnail_id( $id ),
        );
        foreach ( self::TERMS as $argument => $taxonomy ) {
            $terms               = wp_get_object_terms( $id, $taxonomy[0], array( 'fields' => 'ids' ) );
            $values[ $argument ] = is_array( $terms ) ? array_map( 'intval', $terms ) : array();
            sort( $values[ $argument ] );
        }
        foreach ( self::fields( $id ) as $name => $field ) {
            $values[ $name ] = self::stored( $id, $field );
        }
        return $values;
    }

    private static function stored( int $id, array $field ) {
        $value = get_post_meta( $id, $field['key'], true );
        if ( 'boolean' === $field['kind'] ) {
            return $value ? 1 : 0;
        }
        if ( 'list' === $field['kind'] || is_array( $value ) ) {
            return '' === $value ? array() : array_map( 'strval', array_values( array_filter( (array) $value, 'is_scalar' ) ) );
        }
        return is_scalar( $value ) ? (string) $value : '';
    }

    public static function row( object $post ): array {
        $id  = (int) $post->ID;
        $row = array(
            'id'        => $id,
            'title'     => (string) $post->post_title,
            'status'    => (string) $post->post_status,
            'link'      => (string) get_permalink( $post ),
            'date'      => (string) $post->post_date,
            'author_id' => (int) $post->post_author,
            'company'   => (string) get_post_meta( $id, '_company_name', true ),
            'location'  => (string) get_post_meta( $id, '_job_location', true ),
        );
        foreach ( self::TERMS as $argument => $taxonomy ) {
            $row[ $argument ] = array_column( self::terms( $id, $taxonomy[0] ), 'name' );
        }
        return $row + array(
            'filled'   => (bool) get_post_meta( $id, '_filled', true ),
            'featured' => (bool) get_post_meta( $id, '_featured', true ),
            'remote'   => (bool) get_post_meta( $id, '_remote_position', true ),
            'expires'  => (string) get_post_meta( $id, '_job_expires', true ),
        );
    }

    private static function terms( int $id, string $taxonomy ): array {
        $terms = taxonomy_exists( $taxonomy ) ? get_the_terms( $id, $taxonomy ) : false;
        $out   = array();
        foreach ( is_array( $terms ) ? $terms : array() as $term ) {
            $out[] = array(
                'id'   => (int) $term->term_id,
                'name' => (string) $term->name,
            );
        }
        return $out;
    }

    public static function read( int $id ): array {
        $post   = get_post( $id );
        $logo   = (int) get_post_thumbnail_id( $id );
        $fields = array();
        foreach ( self::fields( $id ) as $name => $field ) {
            if ( ! call_user_func( $field['auth'], false, $field['key'], $id, get_current_user_id() ) && ! call_user_func( $field['view'], false, $field['key'], $id, get_current_user_id() ) ) {
                continue;
            }
            $value           = self::stored( $id, $field );
            $fields[ $name ] = 'boolean' === $field['kind'] ? (bool) $value : $value;
        }
        $listing = array(
            'id'          => $id,
            'title'       => (string) $post->post_title,
            'status'      => (string) $post->post_status,
            'link'        => (string) get_permalink( $post ),
            'date'        => (string) $post->post_date,
            'author_id'   => (int) $post->post_author,
            'description' => (string) $post->post_content,
            'types'       => self::terms( $id, self::TYPES ),
            'categories'  => self::terms( $id, self::CATEGORIES ),
            'logo'        => 0 === $logo ? null : array(
                'id'  => $logo,
                'url' => (string) wp_get_attachment_url( $logo ),
            ),
            'fields'      => (object) $fields,
            'expired'     => 'expired' === $post->post_status || \WP_Job_Manager_Post_Types::instance()->has_job_expired( $post ),
            'apply'       => self::apply( $post ),
        );
        $stats = self::stats( $id );
        return null === $stats ? $listing : $listing + array( 'stats' => $stats );
    }

    private static function apply( object $post ): ?array {
        $open = ! get_post_meta( $post->ID, '_filled', true ) && ! in_array( $post->post_status, array( 'preview', 'expired' ), true );
        if ( ! apply_filters( 'job_manager_candidates_can_apply', $open, $post ) ) {
            return null;
        }
        $method = function_exists( 'get_the_job_application_method' ) ? get_the_job_application_method( $post ) : null;
        if ( ! is_object( $method ) || ! isset( $method->type ) ) {
            return null;
        }
        return array(
            'type' => (string) $method->type,
            'to'   => (string) ( $method->raw_email ?? $method->url ?? '' ),
        );
    }

    private static function stats( int $id ): ?array {
        if ( ! is_callable( array( '\\WP_Job_Manager\\Stats', 'is_enabled' ) ) || ! \WP_Job_Manager\Stats::is_enabled() || ! method_exists( '\\WP_Job_Manager\\Job_Listing_Stats', 'get_event_total' ) ) {
            return null;
        }
        $stats = new \WP_Job_Manager\Job_Listing_Stats( $id );
        return array_map(
            static function ( string $event ) use ( $stats ): int {
                return (int) $stats->get_event_total( $event );
            },
            self::STATS
        );
    }

    public static function save_fields( int $id, array $values ): void {
        $fields = self::fields( $id );
        foreach ( $values as $name => $value ) {
            update_post_meta( $id, $fields[ $name ]['key'], wp_slash( $value ) );
        }
        if ( is_callable( array( 'WP_Job_Manager_Cache_Helper', 'flush_get_job_listings_cache' ) ) ) {
            \WP_Job_Manager_Cache_Helper::flush_get_job_listings_cache( $id );
        }
    }

    public static function ensure_expiry( int $id ): void {
        $types = \WP_Job_Manager_Post_Types::instance();
        if ( ! $types->get_job_expiration( $id ) || $types->has_job_expired( $id ) ) {
            $types->set_job_expiration( $id, calculate_job_expiry( $id, true ) );
        }
    }
}
