<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\DFS\\Serp_Google_Organic_Live' => array(
        'description' => 'Fetches live Google organic SERP results for a keyword and location. Returns ranked items including organic results, featured snippets, AI overviews, and knowledge panels. (meter: ~$0.002 per call; 5× for queries using Google operators like site:, inurl:)',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'keyword' => array(
                    'type' => 'string',
                    'maxLength' => 700,
                    'description' => 'The search keyword (required, max 700 chars).',
                ),
                'location_code' => array(
                    'type' => 'integer',
                    'description' => 'Numeric location code (e.g. 2840 for US). Exactly one of location_code or location_name is required.',
                ),
                'location_name' => array(
                    'type' => 'string',
                    'description' => 'Location name (e.g. "London,England,United Kingdom"). Exactly one of location_code or location_name is required.',
                ),
                'language_code' => array(
                    'type' => 'string',
                    'description' => 'ISO 639-1 language code, e.g. "en". Optional if you supply language_name instead — send one, not both.',
                ),
                'language_name' => array(
                    'type' => 'string',
                    'description' => 'Full language name as DataForSEO spells it, e.g. "English". NOT a country or location name. Optional if you supply language_code instead — send one, not both. DataForSEO rejects an unrecognised value with "Invalid Field: language_name".',
                ),
                'depth' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 200,
                    'default' => 10,
                    'description' => 'Number of results to return (1-200, default 10).',
                ),
                'device' => array(
                    'type' => 'string',
                    'enum' => array(
                        'desktop',
                        'mobile',
                    ),
                    'description' => 'Device type (desktop or mobile).',
                ),
                'target' => array(
                    'type' => 'string',
                    'description' => 'Domain or URL filter.',
                ),
                'search_param' => array(
                    'type' => 'string',
                    'description' => 'Additional search parameters.',
                ),
                'calculate_rectangles' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Whether to calculate rectangles.',
                ),
                'load_async_ai_overview' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Whether to load async AI overview.',
                ),
                'os' => array(
                    'type' => 'string',
                    'enum' => array(
                        'windows',
                        'macos',
                        'android',
                        'ios',
                    ),
                    'description' => 'Operating system (windows, macos, android, ios).',
                ),
                'tag' => array(
                    'type' => 'string',
                    'maxLength' => 255,
                    'description' => 'Tag for tracking (max 255 chars).',
                ),
            ),
            'required' => array(
                'keyword',
            ),
            'oneOf' => array(
                array(
                    'required' => array(
                        'location_code',
                    ),
                ),
                array(
                    'required' => array(
                        'location_name',
                    ),
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\DFS\\Keywords_Search_Volume_Live' => array(
        'description' => 'Returns Google Ads search volume, CPC, and competition data for up to 1,000 keywords in one call. Rate limit: 12 requests/minute per account (much stricter than the 2,000/min global cap). (meter: flat per request regardless of keyword count)',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'keywords' => array(
                    'type' => 'array',
                    'minItems' => 1,
                    'maxItems' => 1000,
                    'items' => array(
                        'type' => 'string',
                        'maxLength' => 80,
                    ),
                    'description' => '1–1000 keywords; each keyword is at most 80 characters and 10 words.',
                ),
                'location_code' => array(
                    'type' => 'integer',
                    'description' => 'Location code (e.g. 2840 for United States)',
                ),
                'location_name' => array(
                    'type' => 'string',
                    'description' => 'Location name (e.g. United States)',
                ),
                'language_code' => array(
                    'type' => 'string',
                    'description' => 'ISO 639-1 language code, e.g. "en". Optional if you supply language_name instead — send one, not both.',
                ),
                'language_name' => array(
                    'type' => 'string',
                    'description' => 'Full language name as DataForSEO spells it, e.g. "English". NOT a country or location name. Optional if you supply language_code instead — send one, not both.',
                ),
                'search_partners' => array(
                    'type' => 'boolean',
                    'description' => 'Include Google search partners',
                ),
                'date_from' => array(
                    'type' => 'string',
                    'description' => 'Date from in YYYY-MM-DD format',
                ),
                'date_to' => array(
                    'type' => 'string',
                    'description' => 'Date to in YYYY-MM-DD format',
                ),
                'include_adult_keywords' => array(
                    'type' => 'boolean',
                    'description' => 'Include adult keywords',
                ),
                'sort_by' => array(
                    'type' => 'string',
                    'enum' => array(
                        'relevance',
                        'search_volume',
                        'competition_index',
                        'low_top_of_page_bid',
                        'high_top_of_page_bid',
                    ),
                    'description' => 'Sort results by this field',
                ),
            ),
            'required' => array(
                'keywords',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\DFS\\Backlinks_Referring_Domains_Live' => array(
        'description' => 'Returns a paginated list of individual referring domains pointing at a target domain, subdomain, or page. Each domain entry includes rank, backlink count, TLD distribution, and link types. (meter: varies by plan; Backlinks is the most expensive API family)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'target',
            ),
            'properties' => array(
                'target' => array(
                    'type' => 'string',
                    'description' => 'The target domain, subdomain, or page URL (required).',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 1000,
                    'default' => 100,
                    'description' => 'Maximum number of results (1-1000, default 100).',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'Pagination offset.',
                ),
                'order_by' => array(
                    'type' => 'array',
                    'items' => (object) array(),
                    'description' => 'Ordering for results.',
                ),
                'filters' => array(
                    'type' => 'array',
                    'items' => (object) array(),
                    'description' => 'Filter conditions.',
                ),
                'backlinks_filters' => array(
                    'type' => 'array',
                    'items' => (object) array(),
                    'description' => 'Backlink-specific filter conditions.',
                ),
                'backlinks_status_type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'all',
                        'live',
                        'lost',
                    ),
                    'description' => 'Backlink status filter: all, live, or lost.',
                ),
                'include_subdomains' => array(
                    'type' => 'boolean',
                    'description' => 'Include subdomains in results.',
                ),
                'include_indirect_links' => array(
                    'type' => 'boolean',
                    'description' => 'Include links that reach the target through a redirect or a canonical page (DataForSEO\'s default true).',
                ),
                'internal_list_limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 1000,
                    'description' => 'Limit for internal lists (1-1000).',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\DFS\\On_Page_Instant_Pages' => array(
        'description' => 'Synchronous on-page SEO audit for a single URL. Fetches the page, runs SEO checks, and returns score plus findings. Extra cost multipliers apply for enable_javascript, enable_browser_rendering, and load_resources. browser_preset requires enable_javascript or enable_browser_rendering. (meter: varies; JS/browser rendering add multipliers)',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'url' => array(
                    'type' => 'string',
                    'description' => 'The URL to audit (required).',
                ),
                'custom_user_agent' => array(
                    'type' => 'string',
                    'description' => 'Custom user agent string.',
                ),
                'browser_preset' => array(
                    'type' => 'string',
                    'enum' => array(
                        'desktop',
                        'mobile',
                        'tablet',
                    ),
                    'description' => 'Browser preset (desktop, mobile, or tablet). Requires enable_javascript or enable_browser_rendering.',
                ),
                'browser_screen_width' => array(
                    'type' => 'integer',
                    'minimum' => 240,
                    'maximum' => 9999,
                    'description' => 'Browser screen width in pixels (240–9999). Mutually exclusive with browser_preset.',
                ),
                'browser_screen_height' => array(
                    'type' => 'integer',
                    'minimum' => 240,
                    'maximum' => 9999,
                    'description' => 'Browser screen height in pixels (240–9999). Mutually exclusive with browser_preset.',
                ),
                'browser_screen_scale_factor' => array(
                    'type' => 'number',
                    'minimum' => 0.5,
                    'maximum' => 3,
                    'description' => 'Browser screen scale factor (0.5–3.0). Mutually exclusive with browser_preset.',
                ),
                'store_raw_html' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to store and return raw HTML.',
                ),
                'accept_language' => array(
                    'type' => 'string',
                    'description' => 'Accept-Language header value.',
                ),
                'load_resources' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to load external resources (applies cost multiplier).',
                ),
                'enable_javascript' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to enable JavaScript execution (applies cost multiplier).',
                ),
                'enable_browser_rendering' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to enable browser rendering (applies cost multiplier).',
                ),
                'enable_xhr' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to enable XHR. Requires enable_javascript=true.',
                ),
                'custom_js' => array(
                    'type' => 'string',
                    'description' => 'Custom JavaScript to execute. Requires enable_javascript=true.',
                ),
                'validate_micromarkup' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to validate micromarkup (structured data).',
                ),
                'check_spell' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to perform spell check.',
                ),
                'checks_threshold' => array(
                    'type' => 'object',
                    'description' => 'Threshold object for check scoring.',
                ),
            ),
            'required' => array(
                'url',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\DFS\\Account_Balance' => array(
        'description' => 'Returns DataforSEO account balance and total deposit (USD). Always returns a live reading. (meter: $0 — free)',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\DFS\\Labs_Keywords_For_Site_Live' => array(
        'description' => 'Discovers keywords a domain ranks for or is likely to rank for using DataforSEO Labs. Required: `target` (bare domain, no https:// or www) and exactly one of `location_code` (integer, e.g. 2840 for US) or `location_name` (string, e.g. "United States") — both missing or both present throws an error. Optional: `language_code` (e.g. en), `include_clickstream_data` (doubles cost). (meter: ~$0.0006 per call; 2× with include_clickstream_data)',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'target' => array(
                    'type' => 'string',
                    'description' => 'Bare domain e.g. example.com, NOT https:// or www.',
                ),
                'location_code' => array(
                    'type' => 'integer',
                    'description' => 'Location code (e.g. 2840 for United States).',
                ),
                'location_name' => array(
                    'type' => 'string',
                    'description' => 'Location name (e.g. United States).',
                ),
                'language_code' => array(
                    'type' => 'string',
                    'description' => 'ISO 639-1 language code, e.g. "en". Optional if you supply language_name instead — send one, not both.',
                ),
                'language_name' => array(
                    'type' => 'string',
                    'description' => 'Full language name as DataForSEO spells it, e.g. "English". NOT a country or location name. Optional if you supply language_code instead — send one, not both.',
                ),
                'include_subdomains' => array(
                    'type' => 'boolean',
                    'default' => true,
                    'description' => 'Include keywords from subdomains.',
                ),
                'include_serp_info' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Include SERP info for each keyword.',
                ),
                'include_clickstream_data' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Include clickstream data (increases cost 2x).',
                ),
                'filters' => array(
                    'type' => 'array',
                    'items' => (object) array(),
                    'description' => 'DataForSEO tuple-style filter array, not objects — e.g. ["keyword_info.search_volume", ">", 100], optionally joined by "and"/"or" string elements between conditions. See DataForSEO Labs API filter docs.',
                ),
                'order_by' => array(
                    'type' => 'array',
                    'items' => (object) array(),
                    'description' => 'Array of "field,direction" strings (e.g. "keyword_info.search_volume,desc"), not objects.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 1000,
                    'default' => 100,
                    'description' => 'Maximum results to return (1-1000, default 100).',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'Result offset for pagination.',
                ),
            ),
            'required' => array(
                'target',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\DFS\\Labs_Ranked_Keywords_Live' => array(
        'description' => 'Returns keywords a domain or specific URL currently ranks for in Google, using DataforSEO Labs. Accepts bare domain (domain-level) or full URL with https:// or www. (page-level). Location is optional — omit for cross-location results. (meter: ~$0.0006 per call; 2× with include_clickstream_data)',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'target' => array(
                    'type' => 'string',
                    'description' => 'Target domain (e.g. "example.com") or full URL with https:// or www. (e.g. "https://example.com/page" or "www.example.com/page"). Required.',
                ),
                'location_code' => array(
                    'type' => 'integer',
                    'description' => 'Numeric location code (e.g. 2840 for US). Optional.',
                ),
                'location_name' => array(
                    'type' => 'string',
                    'description' => 'Location name (e.g. "London,England,United Kingdom"). Optional.',
                ),
                'language_code' => array(
                    'type' => 'string',
                    'description' => 'ISO 639-1 language code, e.g. "en". Optional if you supply language_name instead — send one, not both.',
                ),
                'language_name' => array(
                    'type' => 'string',
                    'description' => 'Full language name as DataForSEO spells it, e.g. "English". NOT a country or location name. Optional if you supply language_code instead — send one, not both. DataForSEO rejects an unrecognised value with "Invalid Field: language_name".',
                ),
                'ignore_synonyms' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to ignore synonym keywords.',
                ),
                'include_clickstream_data' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to include clickstream data (doubles cost).',
                ),
                'item_types' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                        'enum' => array(
                            'organic',
                            'paid',
                            'featured_snippet',
                            'local_pack',
                            'ai_overview_reference',
                        ),
                    ),
                    'description' => 'Subset of item types to include (organic, paid, featured_snippet, local_pack, ai_overview_reference).',
                ),
                'load_rank_absolute' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to load absolute rank values.',
                ),
                'historical_serp_mode' => array(
                    'type' => 'string',
                    'enum' => array(
                        'live',
                        'lost',
                        'all',
                    ),
                    'description' => 'SERP mode: live (current rankings), lost (previously ranked), or all.',
                ),
                'filters' => array(
                    'type' => 'array',
                    'items' => (object) array(),
                    'description' => 'Filter conditions.',
                ),
                'order_by' => array(
                    'type' => 'array',
                    'items' => (object) array(),
                    'description' => 'Ordering for results.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 1000,
                    'default' => 100,
                    'description' => 'Maximum number of results (1-1000, default 100).',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'Pagination offset.',
                ),
            ),
            'required' => array(
                'target',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\DFS\\Backlinks_Summary_Live' => array(
        'description' => 'Returns aggregate backlink stats for a domain, subdomain, or page — total backlinks, referring domains, rank, broken links, and more. (meter: varies by plan; Backlinks is the most expensive API family)',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'target' => array(
                    'type' => 'string',
                    'description' => 'The target domain, subdomain, or page URL (required).',
                ),
                'internal_list_limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 1000,
                    'default' => 10,
                    'description' => 'Limit for internal lists (1-1000, default 10).',
                ),
                'backlinks_status_type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'all',
                        'live',
                        'lost',
                    ),
                    'default' => 'live',
                    'description' => 'Backlink status filter: all, live, or lost (default live).',
                ),
                'include_subdomains' => array(
                    'type' => 'boolean',
                    'default' => true,
                    'description' => 'Include subdomains in results (default true).',
                ),
                'include_indirect_links' => array(
                    'type' => 'boolean',
                    'default' => true,
                    'description' => 'Include indirect backlinks (default true).',
                ),
                'exclude_internal_backlinks' => array(
                    'type' => 'boolean',
                    'default' => true,
                    'description' => 'Exclude internal backlinks (default true).',
                ),
                'backlinks_filters' => array(
                    'type' => 'array',
                    'items' => (object) array(),
                    'description' => 'Array of backlink filters.',
                ),
                'rank_scale' => array(
                    'type' => 'string',
                    'enum' => array(
                        'one_hundred',
                        'one_thousand',
                    ),
                    'description' => 'Rank scale: one_hundred or one_thousand.',
                ),
            ),
            'required' => array(
                'target',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\DFS\\Backlinks_Domain_Pages_Live' => array(
        'description' => 'Returns a paginated list of a domain\'s pages that DataForSEO has seen, each with its URL (`page`), HTTP `status_code` and backlink counts (`page_summary.backlinks`, `page_summary.referring_domains`, `page_summary.broken_backlinks`). Set `broken_only` to list only pages responding with a 4xx or 5xx code: the broken pages the backlinks summary counts, each listed once, for setting up 301 redirects; sort them with `order_by: ["page_summary.backlinks,desc"]`. For the individual links pointing at a page, use the DataForSEO backlinks list. (meter: varies by plan; Backlinks is the most expensive API family)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'target',
            ),
            'properties' => array(
                'target' => array(
                    'type' => 'string',
                    'description' => 'The domain or subdomain, without https:// and www. (for example example.com).',
                ),
                'broken_only' => array(
                    'type' => 'boolean',
                    'description' => 'List only pages responding with a 4xx or 5xx status code (adds ["status_code", ">=", 400] to filters, joined with "and").',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 1000,
                    'default' => 100,
                    'description' => 'Maximum number of pages (1-1000, default 100).',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'Pagination offset.',
                ),
                'filters' => array(
                    'type' => 'array',
                    'items' => (object) array(),
                    'description' => 'DataForSEO filter conditions on the page fields, at most 8 (7 with broken_only), for example ["page_summary.backlinks", ">", 0].',
                ),
                'order_by' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'maxItems' => 3,
                    'description' => 'Up to 3 sorting rules, for example ["page_summary.backlinks,desc"].',
                ),
                'backlinks_filters' => array(
                    'type' => 'array',
                    'items' => (object) array(),
                    'description' => 'Filter conditions on the backlinks counted for each page, for example ["dofollow", "=", true].',
                ),
                'backlinks_status_type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'all',
                        'live',
                        'lost',
                    ),
                    'description' => 'Which backlinks are counted: all, live (DataForSEO\'s default) or lost.',
                ),
                'include_subdomains' => array(
                    'type' => 'boolean',
                    'description' => 'Include the target\'s subdomains (DataForSEO\'s default true).',
                ),
                'exclude_internal_backlinks' => array(
                    'type' => 'boolean',
                    'description' => 'Leave out backlinks from the target\'s own subdomains (DataForSEO\'s default true).',
                ),
                'internal_list_limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 1000,
                    'description' => 'Limit for the lists inside each page summary (1-1000).',
                ),
                'rank_scale' => array(
                    'type' => 'string',
                    'enum' => array(
                        'one_hundred',
                        'one_thousand',
                    ),
                    'description' => 'Scale of the rank fields: one_hundred (0-100) or one_thousand (0-1000, DataForSEO\'s default).',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\DFS\\Backlinks_Live' => array(
        'description' => 'Returns a paginated list of the individual backlinks pointing at a domain, subdomain or page: the linking page (`url_from`, `domain_from`, `anchor`, `dofollow`, `rank`), the target URL (`url_to`) with its `url_to_status_code` and `url_to_redirect_target`, and `first_seen` / `last_seen`. Set `broken_only` to list only links to a page responding with a 4xx or 5xx code (`is_broken`): who links to each broken page, to redirect it or ask the linking site to fix the link. For the broken pages themselves, each once with its backlink count, use the DataForSEO domain pages list. (meter: varies by plan; Backlinks is the most expensive API family)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'target',
            ),
            'properties' => array(
                'target' => array(
                    'type' => 'string',
                    'description' => 'A domain or subdomain without https:// and www. (for example example.com), or a page as an absolute URL starting with http:// or https://.',
                ),
                'broken_only' => array(
                    'type' => 'boolean',
                    'description' => 'List only backlinks to a page responding with a 4xx or 5xx status code (adds ["is_broken", "=", true] to filters, joined with "and").',
                ),
                'mode' => array(
                    'type' => 'string',
                    'enum' => array(
                        'as_is',
                        'one_per_domain',
                        'one_per_anchor',
                    ),
                    'description' => 'as_is (every backlink, DataForSEO\'s default), one_per_domain or one_per_anchor.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 1000,
                    'default' => 100,
                    'description' => 'Maximum number of backlinks (1-1000, default 100).',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'maximum' => 20000,
                    'description' => 'Pagination offset (0-20000); past that, use search_after_token.',
                ),
                'search_after_token' => array(
                    'type' => 'string',
                    'description' => 'The search_after_token of the previous reply, to read past 20,000 rows; send every other argument as before.',
                ),
                'filters' => array(
                    'type' => 'array',
                    'items' => (object) array(),
                    'description' => 'DataForSEO filter conditions on the backlink fields, at most 8 (7 with broken_only), for example [["dofollow", "=", true], "and", ["rank", ">", 100]].',
                ),
                'order_by' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'maxItems' => 3,
                    'description' => 'Up to 3 sorting rules, for example ["rank,desc"].',
                ),
                'backlinks_status_type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'all',
                        'live',
                        'lost',
                    ),
                    'description' => 'Which backlinks: all, live (DataForSEO\'s default) or lost.',
                ),
                'include_subdomains' => array(
                    'type' => 'boolean',
                    'description' => 'Include the target\'s subdomains (DataForSEO\'s default true).',
                ),
                'exclude_internal_backlinks' => array(
                    'type' => 'boolean',
                    'description' => 'Leave out backlinks from the target\'s own subdomains (DataForSEO\'s default true).',
                ),
                'rank_scale' => array(
                    'type' => 'string',
                    'enum' => array(
                        'one_hundred',
                        'one_thousand',
                    ),
                    'description' => 'Scale of the rank fields: one_hundred (0-100) or one_thousand (0-1000, DataForSEO\'s default).',
                ),
            ),
        ),
    ),
);
