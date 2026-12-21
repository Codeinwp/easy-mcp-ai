<?php

namespace Easy_MCP_AI\Tools\WP_Job_Manager;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Posts\Duplicate_Post;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Duplicate_Listing extends Base_Tool {

    use Job_Manager_Tool;

    public function get_name() {
        return 'wp_jobmanager_duplicate_listing';
    }

    public function get_description() {
        return 'Copies a WP Job Manager job listing as a new draft, with WP Job Manager\'s own Duplicate: the text, fields, types, categories and logo are copied; filled, featured, the expiry date and a paid promotion are not. For a listing with a location, WP Job Manager asks Google\'s geocoder about it again. Required: `id`. Optional: `title` for the copy (default: the same title). Returns { created, source_id, listing }. Requires WP Job Manager active, permission to edit the listing and to create listings.';
    }

    public function get_required_capability() {
        return 'edit_job_listings';
    }

    public function get_covers(): string {
        return 'copy a job, repost a vacancy, WP Job Manager';
    }

    public function get_annotations() {
        return $this->job_annotations( false, false, true );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'id'    => array(
                    'type'        => 'integer',
                    'description' => 'The listing to copy.',
                ),
                'title' => array(
                    'type'        => 'string',
                    'description' => 'The copy\'s title; default the same title.',
                ),
            ),
            'required'   => array( 'id' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->source( $arguments );
    }

    private function source( array $arguments ): object {
        Job_Listings::require_available();
        if ( ! function_exists( 'job_manager_duplicate_listing' ) ) {
            throw new \RuntimeException( 'This WP Job Manager version lacks job_manager_duplicate_listing() (the tools were built on 2.4.13). Nothing was changed.' );
        }
        $type = get_post_type_object( Job_Listings::POST_TYPE );
        if ( ! current_user_can( (string) $type->cap->create_posts ) ) {
            throw new \RuntimeException( 'This account may not create job listings. Nothing was changed.', 403 );
        }
        $listing = Job_Listings::listing( $this->parse_required_id( $arguments['id'] ?? null, 'id' ) );
        self::refuse_builder_copy( $listing );
        return $listing;
    }

    public function execute( array $arguments ) {
        $source = $this->source( $arguments );
        $title  = self::text_arg( $arguments, 'title' );
        $this->validate_title_length( $title );
        $this->refuse_switched_off_post_type_route( 'POST', Job_Listings::REST_BASE, false );
        $as_draft = self::as_draft( $source, '' === $title ? (string) $source->post_title : $title );
        $skipped  = self::skipped_meta( (int) $source->ID );
        add_filter( 'wp_insert_post_data', $as_draft, 1, 4 );
        add_filter( 'job_manager_duplicate_listing_ignore_keys', $skipped, PHP_INT_MAX );
        try {
            $id = (int) job_manager_duplicate_listing( (int) $source->ID );
        } finally {
            remove_filter( 'wp_insert_post_data', $as_draft, 1 );
            remove_filter( 'job_manager_duplicate_listing_ignore_keys', $skipped, PHP_INT_MAX );
        }
        if ( $id < 1 ) {
            throw new \RuntimeException( sprintf( 'WP Job Manager did not copy listing %d.', (int) $source->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'created'   => true,
            'source_id' => (int) $source->ID,
            'listing'   => Job_Listings::read( $id ),
        );
    }

    private static function skipped_meta( int $source_id ): \Closure {
        $keys = array();
        foreach ( array_keys( (array) get_post_meta( $source_id ) ) as $key ) {
            if ( '_thumbnail_id' !== $key && Duplicate_Post::is_skipped_meta( (string) $key ) ) {
                $keys[] = (string) preg_replace( '/[^\x20-\x7E]/', '', (string) $key );
            }
        }
        return static function ( $ignored ) use ( $keys ): array {
            return array_values( array_merge( (array) $ignored, $keys ) );
        };
    }

    private static function as_draft( object $source, string $title ): \Closure {
        $text = array(
            'post_title'   => $title,
            'post_content' => (string) $source->post_content,
            'post_excerpt' => (string) $source->post_excerpt,
        );
        return static function ( $data, $postarr, $unsanitized, $update ) use ( $text ) {
            if ( $update || Job_Listings::POST_TYPE !== ( $data['post_type'] ?? '' ) || 'preview' !== ( $data['post_status'] ?? '' ) ) {
                return $data;
            }
            foreach ( $text as $field => $value ) {
                $data[ $field ] = sanitize_post_field( $field, wp_slash( $value ), 0, 'db' );
            }
            return array_merge(
                $data,
                array(
                    'post_status'   => 'draft',
                    'post_name'     => '',
                    'post_date_gmt' => '0000-00-00 00:00:00',
                )
            );
        };
    }
}
