<?php

namespace Easy_MCP_AI\Tools\WP_Job_Manager;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Settings extends Base_Tool {

    use Job_Manager_Tool;

    public function get_name() {
        return 'wp_jobmanager_get_settings';
    }

    public function get_description() {
        return 'Reads WP Job Manager\'s settings (Job Manager › Settings), an add-on\'s included, with what each takes. Optional: `section`, one tab, e.g. general, job_listings, job_submission, captcha, job_pages, job_visibility or email_notifications. Returns { sections: { <section>: [{ key, label, type, value, options? (value => label), fields? }] }, types, categories, fields }: types and categories are the job types and categories there are (null while the site does not use them), fields the fields a listing has here. An API or secret key is never returned: it shows set: true or false. Requires WP Job Manager active and the capability to manage options.';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    public function get_covers(): string {
        return 'job listing duration, job categories setting, job board email notifications, WP Job Manager';
    }

    public function get_annotations() {
        return $this->job_annotations( true, true );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'section' => array(
                    'type'        => 'string',
                    'description' => 'Only this tab\'s settings.',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        Job_Settings::require_available();
        $sections = array();
        foreach ( Job_Settings::all() as $setting ) {
            $sections[ $setting['section'] ][] = Job_Settings::row( $setting );
        }
        $section = self::text_arg( $arguments, 'section' );
        if ( '' !== $section ) {
            if ( ! isset( $sections[ $section ] ) ) {
                throw new \InvalidArgumentException( sprintf( 'section must be one of %s.', implode( ', ', array_keys( $sections ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $sections = array( $section => $sections[ $section ] );
        }
        return array(
            'sections'   => $sections,
            'types'      => Job_Listings::term_names( 'types' ),
            'categories' => Job_Listings::term_names( 'categories' ),
            'fields'     => Job_Listings::field_list(),
        );
    }
}
