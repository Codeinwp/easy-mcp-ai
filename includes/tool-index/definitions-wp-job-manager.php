<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\WP_Job_Manager\\List_Listings' => array(
        'description' => 'Lists WP Job Manager job listings, newest first. Optional: `status` (a list of publish, expired, pending, pending_payment, draft, future, private, preview; default all but preview, the unfinished submissions; pending_payment needs WC Paid Listings), `filled`, `featured` and `remote` (true or false), `expiring_within_days` (live listings whose expiry date is at most that many days away, soonest first; 0 for today, and ones already past are included), `no_expiry` (true: listings that never expire), `types` and `categories` (names, slugs or IDs; any of them), `location` and `company` (text they contain), `search` (text in the title or description), `author_id`, `page`, `per_page` (1-100, default 20). Returns { listings: [{ id, title, status, link, date, author_id, company, location, types, categories, filled, featured, remote, expires }], total, page, per_page, total_pages }. An account that may not edit other people\'s listings sees its own. Requires WP Job Manager active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'status' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                        'enum' => array(
                            'publish',
                            'expired',
                            'pending',
                            'pending_payment',
                            'draft',
                            'future',
                            'private',
                            'preview',
                        ),
                    ),
                ),
                'filled' => array(
                    'type' => 'boolean',
                ),
                'featured' => array(
                    'type' => 'boolean',
                ),
                'remote' => array(
                    'type' => 'boolean',
                ),
                'expiring_within_days' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'Live listings whose expiry date is at most this many days away.',
                ),
                'no_expiry' => array(
                    'type' => 'boolean',
                    'description' => 'true: only listings without an expiry date.',
                ),
                'types' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Job types by name, slug or ID.',
                ),
                'categories' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Job categories by name, slug or ID.',
                ),
                'location' => array(
                    'type' => 'string',
                ),
                'company' => array(
                    'type' => 'string',
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Text in the title or description.',
                ),
                'author_id' => array(
                    'type' => 'integer',
                ),
                'page' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'default' => 1,
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 100,
                    'default' => 20,
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WP_Job_Manager\\Get_Listing' => array(
        'description' => 'Reads one WP Job Manager job listing. Required: `id`. Returns { listing: { id, title, status, link, date, author_id, description, types, categories, logo, fields, expired, apply, stats } }: fields holds every field this site shows (job_location, application, company_name, filled, featured, job_expires, …); expired is true once its date has passed, even while its status is still publish; apply is how people apply ({ type: email or url, to }), null while the listing takes no applications (filled, or its status is expired or preview); stats (views, unique_views, search_impressions, apply_clicks) is there while WP Job Manager\'s statistics are on. Requires WP Job Manager active and permission to edit the listing.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The listing\'s ID.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WP_Job_Manager\\Create_Listing' => array(
        'description' => 'Creates a WP Job Manager job listing. Required: `title`. Optional: `description`, `status` (draft, the default, pending or publish), `types`, `categories`, `logo_id` and `fields`, e.g. { "job_location": "Berlin", "application": "jobs@example.com", "company_name": "Acme", "job_expires": "2027-03-31" }. A published listing without `job_expires` gets the site\'s Listing Duration from today, as in wp-admin; one whose `job_expires` has passed is saved as expired, and a notice says so. Every value is checked first and one refused value creates nothing: a field this site does not show, a date that is not a real YYYY-MM-DD, an application contact that is neither an email nor a web address or is not the kind the site accepts, an unknown type or category. While Draft mode saves new content as drafts the listing stays a draft (force_draft: true). With a location, WP Job Manager asks Google\'s geocoder about it. Returns { created, listing, force_draft?, stored_differently?, notice? }. Requires WP Job Manager active; publishing, `featured` and `job_expires` need its own capabilities.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'title' => array(
                    'type' => 'string',
                    'description' => 'The job title.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'The job description, HTML or blocks.',
                ),
                'status' => array(
                    'type' => 'string',
                    'enum' => array(
                        'draft',
                        'pending',
                        'publish',
                    ),
                    'description' => 'draft (default), pending (waits for review) or publish.',
                ),
                'types' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Job types by name, slug or ID, e.g. ["Full Time"]; it replaces the list, [] clears it. One, unless the site allows several.',
                ),
                'categories' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Job categories by name, slug or ID; it replaces the list, [] clears it. Only while the site uses job categories.',
                ),
                'logo_id' => array(
                    'type' => 'integer',
                    'description' => 'Attachment ID of the company logo; 0 removes it.',
                ),
                'fields' => array(
                    'type' => 'object',
                    'description' => 'Field name => value: job_location, application (the email or web address people apply at), company_name, company_website, company_tagline, company_twitter, company_video, filled (true/false), featured (true/false), job_expires (YYYY-MM-DD, "" for never), and while the site shows them remote_position (true/false), job_salary, job_salary_currency, job_salary_unit (YEAR, MONTH, WEEK, DAY, HOUR), plus any field an add-on or theme adds.',
                ),
            ),
            'required' => array(
                'title',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WP_Job_Manager\\Update_Listing' => array(
        'description' => 'Changes a WP Job Manager job listing. Required: `id`. Send only what changes: `title`, `description`, `status`, `types`, `categories`, `logo_id`, or `fields`, e.g. { "filled": true }, { "featured": true } or { "job_expires": "2027-03-31" }. status publish puts a draft or an expired listing live; without a later `job_expires` of its own it gets the site\'s Listing Duration from today, as in wp-admin. A `job_expires` that has passed takes a live listing, or one sent with status publish, off the board at once (status expired; a call that sent publish gets a notice saying so). Every value is checked first and one refused value changes nothing: a field this site does not show, a date that is not a real YYYY-MM-DD, an application contact that is neither an email nor a web address or is not the kind the site accepts, an unknown type or category. After a new location, WP Job Manager asks Google\'s geocoder about it; a change to a listing promoted on wpjobmanager.com is reported there. Returns { updated, changed, unchanged, listing, stored_differently?, notice? }: changed and unchanged name what was sent, changed also what WP Job Manager changed with it. Requires WP Job Manager active and permission to edit the listing; `featured` and `job_expires` need its manage_job_listings capability.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The listing\'s ID.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'The job title.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'The job description, HTML or blocks.',
                ),
                'status' => array(
                    'type' => 'string',
                    'enum' => array(
                        'draft',
                        'pending',
                        'publish',
                        'expired',
                    ),
                    'description' => 'publish puts it on the job board, expired takes it off, draft and pending hide it.',
                ),
                'types' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Job types by name, slug or ID, e.g. ["Full Time"]; it replaces the list, [] clears it. One, unless the site allows several.',
                ),
                'categories' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Job categories by name, slug or ID; it replaces the list, [] clears it. Only while the site uses job categories.',
                ),
                'logo_id' => array(
                    'type' => 'integer',
                    'description' => 'Attachment ID of the company logo; 0 removes it.',
                ),
                'fields' => array(
                    'type' => 'object',
                    'description' => 'Field name => value: job_location, application (the email or web address people apply at), company_name, company_website, company_tagline, company_twitter, company_video, filled (true/false), featured (true/false), job_expires (YYYY-MM-DD, "" for never), and while the site shows them remote_position (true/false), job_salary, job_salary_currency, job_salary_unit (YEAR, MONTH, WEEK, DAY, HOUR), plus any field an add-on or theme adds.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WP_Job_Manager\\Duplicate_Listing' => array(
        'description' => 'Copies a WP Job Manager job listing as a new draft, with WP Job Manager\'s own Duplicate: the text, fields, types, categories and logo are copied; filled, featured, the expiry date and a paid promotion are not. For a listing with a location, WP Job Manager asks Google\'s geocoder about it again. Required: `id`. Optional: `title` for the copy (default: the same title). Returns { created, source_id, listing }. Requires WP Job Manager active, permission to edit the listing and to create listings.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The listing to copy.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'The copy\'s title; default the same title.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WP_Job_Manager\\Get_Settings' => array(
        'description' => 'Reads WP Job Manager\'s settings (Job Manager › Settings), an add-on\'s included, with what each takes. Optional: `section`, one tab, e.g. general, job_listings, job_submission, captcha, job_pages, job_visibility or email_notifications. Returns { sections: { <section>: [{ key, label, type, value, options? (value => label), fields? }] }, types, categories, fields }: types and categories are the job types and categories there are (null while the site does not use them), fields the fields a listing has here. An API or secret key is never returned: it shows set: true or false. Requires WP Job Manager active and the capability to manage options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'section' => array(
                    'type' => 'string',
                    'description' => 'Only this tab\'s settings.',
                ),
            ),
        ),
    ),
);
