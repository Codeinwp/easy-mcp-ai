<?php

namespace Easy_MCP_AI\Tools\WP_Job_Manager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Listing extends Listing_Write_Tool {

    public function get_name() {
        return 'wp_jobmanager_create_listing';
    }

    public function get_description() {
        return 'Creates a WP Job Manager job listing. Required: `title`. Optional: `description`, `status` (draft, the default, pending or publish), `types`, `categories`, `logo_id` and `fields`, e.g. { "job_location": "Berlin", "application": "jobs@example.com", "company_name": "Acme", "job_expires": "2027-03-31" }. A published listing without `job_expires` gets the site\'s Listing Duration from today, as in wp-admin; one whose `job_expires` has passed is saved as expired, and a notice says so. Every value is checked first and one refused value creates nothing: a field this site does not show, a date that is not a real YYYY-MM-DD, an application contact that is neither an email nor a web address or is not the kind the site accepts, an unknown type or category. While Draft mode saves new content as drafts the listing stays a draft (force_draft: true). With a location, WP Job Manager asks Google\'s geocoder about it. Returns { created, listing, force_draft?, stored_differently?, notice? }. Requires WP Job Manager active; publishing, `featured` and `job_expires` need its own capabilities.';
    }

    public function get_covers(): string {
        return 'post a job, add a vacancy, job board listing, WP Job Manager';
    }

    public function get_annotations() {
        return $this->job_annotations( false, false, true );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => self::listing_properties( array( 'draft', 'pending', 'publish' ), 'draft (default), pending (waits for review) or publish.' ),
            'required'   => array( 'title' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->checked( $arguments );
    }

    private function checked( array $arguments ): array {
        Job_Listings::require_available();
        $this->validate_required( $arguments, array( 'title' ) );
        $type = get_post_type_object( Job_Listings::POST_TYPE );
        if ( ! current_user_can( (string) $type->cap->create_posts ) ) {
            throw new \RuntimeException( 'This account may not create job listings. Nothing was changed.', 403 );
        }
        return $this->wanted( $arguments, 0, '' ) + array( 'status' => 'draft' );
    }

    public function execute( array $arguments ) {
        $wanted = $this->checked( $arguments );
        $blocks = $this->refuse_broken_vendor_blocks( (string) ( $wanted['description'] ?? '' ) );
        $asked  = $wanted['status'];
        $this->maybe_force_draft( $wanted );
        $created = $this->rest_request( 'POST', self::post_type_route( Job_Listings::REST_BASE, null, 'POST' ), self::rest_params( $wanted ), 'id' );
        $id      = (int) ( $created['id'] ?? 0 );
        if ( $id < 1 ) {
            throw new \RuntimeException( 'WordPress did not return the new listing\'s ID, so its fields were not saved.' );
        }
        $fields = self::field_values( $wanted );
        if ( array() !== $fields ) {
            Job_Listings::save_fields( $id, $fields );
        }
        if ( 'publish' === get_post_status( $id ) && ! isset( $fields['job_expires'] ) ) {
            Job_Listings::ensure_expiry( $id );
        }
        $reply = array(
            'created' => true,
            'listing' => Job_Listings::read( $id ),
        );
        if ( $asked !== $wanted['status'] ) {
            $reply['force_draft'] = true;
        }
        return self::with_expiry_notice( $reply + self::differences( $wanted, $id ) + $blocks, $arguments, $wanted );
    }
}
