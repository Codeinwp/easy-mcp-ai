<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\WP_Job_Manager\\List_Listings' => array(
        'name' => 'wp_jobmanager_list_listings',
        'category' => 'wp-job-manager',
        'annotations' => array(
            'title' => 'WP Job Manager: List Listings',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_job_listings',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\WP_Job_Manager\\Get_Listing' => array(
        'name' => 'wp_jobmanager_get_listing',
        'category' => 'wp-job-manager',
        'annotations' => array(
            'title' => 'WP Job Manager: Get Listing',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_job_listings',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\WP_Job_Manager\\Create_Listing' => array(
        'name' => 'wp_jobmanager_create_listing',
        'category' => 'wp-job-manager',
        'annotations' => array(
            'title' => 'WP Job Manager: Create Listing',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'edit_job_listings',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\WP_Job_Manager\\Update_Listing' => array(
        'name' => 'wp_jobmanager_update_listing',
        'category' => 'wp-job-manager',
        'annotations' => array(
            'title' => 'WP Job Manager: Update Listing',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'edit_job_listings',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\WP_Job_Manager\\Duplicate_Listing' => array(
        'name' => 'wp_jobmanager_duplicate_listing',
        'category' => 'wp-job-manager',
        'annotations' => array(
            'title' => 'WP Job Manager: Duplicate Listing',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'edit_job_listings',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\WP_Job_Manager\\Get_Settings' => array(
        'name' => 'wp_jobmanager_get_settings',
        'category' => 'wp-job-manager',
        'annotations' => array(
            'title' => 'WP Job Manager: Get Settings',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\WP_Job_Manager\\Update_Settings' => array(
        'name' => 'wp_jobmanager_update_settings',
        'category' => 'wp-job-manager',
        'annotations' => array(
            'title' => 'WP Job Manager: Update Settings',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
);
