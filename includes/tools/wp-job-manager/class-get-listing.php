<?php

namespace Easy_MCP_AI\Tools\WP_Job_Manager;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Listing extends Base_Tool {

    use Job_Manager_Tool;

    public function get_name() {
        return 'wp_jobmanager_get_listing';
    }

    public function get_description() {
        return 'Reads one WP Job Manager job listing. Required: `id`. Returns { listing: { id, title, status, link, date, author_id, description, types, categories, logo, fields, expired, apply, stats } }: fields holds every field this site shows (job_location, application, company_name, filled, featured, job_expires, …); expired is true once its date has passed, even while its status is still publish; apply is how people apply ({ type: email or url, to }), null while the listing takes no applications (filled, or its status is expired or preview); stats (views, unique_views, search_impressions, apply_clicks) is there while WP Job Manager\'s statistics are on. Requires WP Job Manager active and permission to edit the listing.';
    }

    public function get_required_capability() {
        return 'edit_job_listings';
    }

    public function get_annotations() {
        return $this->job_annotations( true, true );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'id' => array(
                    'type'        => 'integer',
                    'description' => 'The listing\'s ID.',
                ),
            ),
            'required'   => array( 'id' ),
        );
    }

    public function execute( array $arguments ) {
        Job_Listings::require_available();
        $post = Job_Listings::listing( $this->parse_required_id( $arguments['id'] ?? null, 'id' ) );
        return array( 'listing' => Job_Listings::read( (int) $post->ID ) );
    }
}
