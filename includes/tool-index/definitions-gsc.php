<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\GSC\\List_Sites' => array(
        'description' => 'Lists all Google Search Console properties accessible to the configured service account, including each property\'s permission level.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\GSC\\Get_Site' => array(
        'description' => 'Gets details for a specific Google Search Console property. Required: `site_url` (exact property URL as registered in GSC — use "https://example.com/" with trailing slash for URL-prefix properties, or "sc-domain:example.com" for domain properties; get the exact string from `wp_gsc_list_sites`). Returns { siteUrl, permissionLevel (siteOwner/siteFullUser/siteRestrictedUser/siteUnverifiedUser) }. Requires a Google service-account credential configured under Easy MCP AI → Tools → Connections.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'site_url' => array(
                    'type' => 'string',
                    'description' => 'The Search Console property URL, e.g. https://example.com/ or sc-domain:example.com. Required — does not fall back to the configured default.',
                ),
            ),
            'required' => array(
                'site_url',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\GSC\\Query_Performance' => array(
        'description' => 'Queries Google Search Console performance data. Returns clicks, impressions, CTR, and average position (no position for discover and googleNews). Supports grouping by one or more dimensions (query, page, country, device, date, hour, searchAppearance, brandedClassification). Filtering supports only query, page, country, device, searchAppearance, and brandedClassification — date and hour are group-by dimensions only and cannot be used in `filters`. Covers web, news, image, video, discover, googleNews, and webMultimodal (Google Lens, Circle to Search, image uploads) search types. `scope: generativeAi` limits the data to AI Overviews, AI Mode and other generative AI features (web, webMultimodal and discover only; data from 2026-05-18; rows carry no position). Requires a Google service-account credential configured under Easy MCP AI → Tools → Connections.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'site_url' => array(
                    'type' => 'string',
                    'description' => 'Property URL. Uses configured default if omitted.',
                ),
                'start_date' => array(
                    'type' => 'string',
                    'description' => 'Start date in YYYY-MM-DD format.',
                ),
                'end_date' => array(
                    'type' => 'string',
                    'description' => 'End date in YYYY-MM-DD format.',
                ),
                'dimensions' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                        'enum' => array(
                            'query',
                            'page',
                            'country',
                            'device',
                            'date',
                            'hour',
                            'searchAppearance',
                            'brandedClassification',
                        ),
                    ),
                    'description' => 'Dimensions to group results by. Omit for site totals.',
                    'default' => array(),
                ),
                'search_type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'web',
                        'news',
                        'image',
                        'video',
                        'discover',
                        'googleNews',
                        'webMultimodal',
                    ),
                    'default' => 'web',
                    'description' => 'Search type to filter by (case-sensitive).',
                ),
                'scope' => array(
                    'type' => 'string',
                    'enum' => array(
                        'overall',
                        'generativeAi',
                    ),
                    'description' => 'overall (Google\'s default): all results, generative AI features included. generativeAi: only AI Overviews, AI Mode and other generative AI features; only with search_type web, webMultimodal or discover.',
                ),
                'filters' => array(
                    'type' => 'array',
                    'description' => 'Dimension filters. Each filter: {dimension, operator, expression}. Operators: equals, notEquals, contains, notContains, includingRegex, excludingRegex. `dimension` must be one of query, page, country, device, searchAppearance, brandedClassification — date and hour are not filterable (group-by only) and are rejected. brandedClassification takes equals only, with BRANDED or NON_BRANDED, and neither it nor a brandedClassification grouping can be combined with a query filter.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'dimension' => array(
                                'type' => 'string',
                                'enum' => array(
                                    'query',
                                    'page',
                                    'country',
                                    'device',
                                    'searchAppearance',
                                    'brandedClassification',
                                ),
                            ),
                            'operator' => array(
                                'type' => 'string',
                            ),
                            'expression' => array(
                                'type' => 'string',
                            ),
                        ),
                        'required' => array(
                            'dimension',
                            'operator',
                            'expression',
                        ),
                    ),
                    'default' => array(),
                ),
                'aggregation_type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'auto',
                        'byPage',
                        'byProperty',
                        'byNewsShowcasePanel',
                    ),
                    'default' => 'auto',
                    'description' => 'How data is aggregated.',
                ),
                'data_state' => array(
                    'type' => 'string',
                    'enum' => array(
                        'final',
                        'all',
                        'hourly_all',
                    ),
                    'default' => 'final',
                    'description' => 'Data freshness. hourly_all requires the "hour" dimension to be included.',
                ),
                'row_limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 25000,
                    'default' => 1000,
                    'description' => 'Maximum rows to return.',
                ),
                'start_row' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'default' => 0,
                    'description' => 'Pagination offset.',
                ),
            ),
            'required' => array(
                'start_date',
                'end_date',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\GSC\\List_Sitemaps' => array(
        'description' => 'Lists all submitted sitemaps for a Google Search Console property, including submission dates, download dates, error and warning counts, and URL counts by content type. Requires a Google service-account credential configured under Easy MCP AI → Tools → Connections.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'site_url' => array(
                    'type' => 'string',
                    'description' => 'Property URL. Uses configured default if omitted.',
                ),
                'sitemap_index' => array(
                    'type' => 'string',
                    'description' => 'Optional. Filter to sitemaps within this sitemap index URL.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\GSC\\Get_Sitemap' => array(
        'description' => 'Gets full details for a specific submitted sitemap including submitted vs indexed URL counts per content type (web, image, video), errors, and warnings. Requires a Google service-account credential configured under Easy MCP AI → Tools → Connections.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'site_url' => array(
                    'type' => 'string',
                    'description' => 'The Search Console property URL. Required — does not fall back to the configured default.',
                ),
                'feed_path' => array(
                    'type' => 'string',
                    'description' => 'The sitemap URL, e.g. https://example.com/sitemap.xml',
                ),
            ),
            'required' => array(
                'site_url',
                'feed_path',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\GSC\\Inspect_Url' => array(
        'description' => 'Inspects a URL in Google Search Console. Returns index status (verdict, coverage state, crawl info, canonical URLs), mobile usability issues, rich results (structured data) issues, and AMP status. Requires a Google service-account credential configured under Easy MCP AI → Tools → Connections.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'site_url' => array(
                    'type' => 'string',
                    'description' => 'The Search Console property URL the inspection_url belongs to. Required — does not fall back to the configured default.',
                ),
                'inspection_url' => array(
                    'type' => 'string',
                    'description' => 'The fully qualified URL to inspect.',
                ),
                'language_code' => array(
                    'type' => 'string',
                    'description' => 'Optional BCP-47 language code for issue messages, e.g. en.',
                ),
            ),
            'required' => array(
                'site_url',
                'inspection_url',
            ),
        ),
    ),
);
