<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Site_Kit\\Get_Status' => array(
        'description' => 'Shows whether Site Kit by Google can give this account Google Analytics 4 and Search Console data, and through whose Google connection. Call it first when unsure, or when another Site Kit tool is refused. No arguments. Returns { site_kit_version, modules: [{ module, label, active, connected, access, reason?, property_id?, tools }] }. `access` is "owner" (your own connection), "shared" (the owner\'s connection, shared with your role: Site Kit then allows only its shared-dashboard metrics and dimensions), "own_google_account" (the Google account you connected in Site Kit, which may not have access to the property), or "none" with the `reason`. When Site Kit is not set up (it tells only users who can set it up), every module is `connected: false` with that reason. `property_id` is shown only to users who can manage Site Kit.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Site_Kit\\GA_Run_Report' => array(
        'description' => 'Runs a Google Analytics 4 report through Site Kit by Google\'s own connection, for the property Site Kit is connected to: no Google credentials needed in Easy MCP AI. Site Kit decides who gets data, as on its dashboard: its owner, a user with their own Google account connected in Site Kit, or a user whose role the owner shared the dashboard with (Site Kit then allows only its shared-dashboard metrics and dimensions). Site Kit limits every report to this site\'s hostnames. Required: `metrics` (GA4 apiNames, e.g. ["sessions", "totalUsers", "screenPageViews"]). Optional: `dimensions` (e.g. ["pagePath", "date", "sessionDefaultChannelGroup"]), `start_date`/`end_date` (YYYY-MM-DD, both or neither; default the last 28 days), `compare_start_date`/`compare_end_date`, `dimension_filters`, `url` (one page), `order_by`, `limit`. Returns Google\'s RunReportResponse as Site Kit returns it: { dimensionHeaders, metricHeaders, rows, totals, rowCount, metadata }. Call wp_sitekit_get_status first if unsure Site Kit gives this account Analytics data. For pivot, realtime or metadata reports, or to check which metrics and dimensions combine, use the service-account tools (wp_ga_run_pivot_report, wp_ga_run_realtime_report, wp_ga_get_metadata, wp_ga_check_compatibility).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'metrics' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'minItems' => 1,
                    'maxItems' => 10,
                    'description' => 'GA4 metric apiNames, e.g. sessions, totalUsers, screenPageViews, engagementRate.',
                ),
                'dimensions' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'maxItems' => 9,
                    'description' => 'GA4 dimension apiNames, e.g. pagePath, date, country, sessionDefaultChannelGroup. Omit for site totals.',
                ),
                'start_date' => array(
                    'type' => 'string',
                    'description' => 'YYYY-MM-DD. Send with end_date; omit both for the last 28 days.',
                ),
                'end_date' => array(
                    'type' => 'string',
                    'description' => 'YYYY-MM-DD, on or after start_date.',
                ),
                'compare_start_date' => array(
                    'type' => 'string',
                    'description' => 'YYYY-MM-DD start of a second range to compare with. Needs start_date and end_date.',
                ),
                'compare_end_date' => array(
                    'type' => 'string',
                    'description' => 'YYYY-MM-DD end of the comparison range.',
                ),
                'dimension_filters' => array(
                    'type' => 'array',
                    'description' => 'Rows to keep, all filters must match. At most one filter per dimension.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'dimension' => array(
                                'type' => 'string',
                                'description' => 'Dimension apiName, e.g. pagePath.',
                            ),
                            'match_type' => array(
                                'type' => 'string',
                                'enum' => array(
                                    'EXACT',
                                    'BEGINS_WITH',
                                    'ENDS_WITH',
                                    'CONTAINS',
                                    'FULL_REGEXP',
                                    'PARTIAL_REGEXP',
                                ),
                                'description' => 'How each value is matched. Default EXACT.',
                            ),
                            'values' => array(
                                'type' => 'array',
                                'items' => array(
                                    'type' => 'string',
                                ),
                                'minItems' => 1,
                                'description' => 'A row matches when any value matches.',
                            ),
                            'exclude' => array(
                                'type' => 'boolean',
                                'description' => 'Keep the rows that do NOT match instead. Default false.',
                            ),
                        ),
                        'required' => array(
                            'dimension',
                            'values',
                        ),
                    ),
                ),
                'url' => array(
                    'type' => 'string',
                    'description' => 'Only this page of the site (a full URL or a path).',
                ),
                'order_by' => array(
                    'type' => 'array',
                    'description' => 'Sort order. Each item names exactly one of metric or dimension.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'metric' => array(
                                'type' => 'string',
                            ),
                            'dimension' => array(
                                'type' => 'string',
                            ),
                            'desc' => array(
                                'type' => 'boolean',
                                'description' => 'Descending. Default false.',
                            ),
                        ),
                    ),
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 10000,
                    'description' => 'Most rows to return. Default: Google\'s, 10000.',
                ),
            ),
            'required' => array(
                'metrics',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Site_Kit\\GA_List_Key_Events' => array(
        'description' => 'Lists the key events (formerly "conversions") of the Google Analytics 4 property Site Kit by Google is connected to, through Site Kit\'s own connection: no Google credentials needed in Easy MCP AI. Site Kit decides who gets them, as on its dashboard. Use an event\'s `eventName` with the keyEvents metric or an eventName dimension filter in wp_sitekit_ga_run_report. No arguments. Returns { key_events: [{ name, eventName, countingMethod, createTime, custom, deletable, defaultValue? }], count }. Site Kit cannot create or delete key events: use the service-account tools wp_ga_create_key_event and wp_ga_delete_key_event.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
            'required' => array(),
        ),
    ),
);
