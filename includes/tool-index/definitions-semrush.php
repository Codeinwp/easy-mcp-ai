<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Semrush\\Domain_Overview' => array(
        'description' => 'Semrush single-database overview for a domain — Semrush rank, total organic keywords ranking, organic traffic estimate, organic traffic cost, plus paid (Adwords) keyword count, traffic, and cost. Domain must be a bare domain without protocol or www prefix (e.g. example.com, sub.example.com, example.co.uk). database defaults to us. Returns one row of fields Dn,Rk,Or,Ot,Oc,Ad,At,Ac. (meter: 10 units flat)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'domain',
            ),
            'properties' => array(
                'domain' => array(
                    'type' => 'string',
                    'description' => 'Bare domain (e.g. example.com).',
                ),
                'database' => array(
                    'type' => 'string',
                    'description' => 'Region code; default us.',
                    'default' => 'us',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Semrush\\Domain_Organic_Keywords' => array(
        'description' => 'Semrush list of organic keywords a domain ranks for in Google. Each row includes the keyword (Ph), current position (Po), previous position (Pp), position change (Pd), monthly search volume (Nq), CPC (Cp), ranking URL (Ur), traffic share % (Tr), traffic-cost share % (Tc), competition 0–1 (Co), results count (Nr), and last-updated date (Td). Domain must be a bare domain without protocol or www prefix. database defaults to us. Use display_filter to constrain (e.g. +|Nq|Gt|100 for volume > 100), display_sort to order (tr_desc default), display_offset to paginate. display_limit here can go up to 100,000 rows (as can phrase_questions and related_keywords; most other Semrush tools cap at 10,000). (meter: 10 units × rows returned)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'domain',
            ),
            'properties' => array(
                'domain' => array(
                    'description' => 'The domain to analyse, without protocol (e.g. example.com).',
                    'type' => 'string',
                ),
                'database' => array(
                    'type' => 'string',
                    'default' => 'us',
                ),
                'display_limit' => array(
                    'type' => 'integer',
                    'default' => 100,
                    'minimum' => 1,
                    'maximum' => 100000,
                    'description' => 'Max rows to return; default 100, max 100000 — as with phrase_questions and related_keywords. Most other Semrush tools cap at 10000.',
                ),
                'display_offset' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                ),
                'display_sort' => array(
                    'type' => 'string',
                    'enum' => array(
                        'tr_desc',
                        'tr_asc',
                        'po_asc',
                        'po_desc',
                        'nq_desc',
                        'cp_desc',
                    ),
                ),
                'display_filter' => array(
                    'type' => 'string',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Semrush\\Competitors_Organic' => array(
        'description' => 'Semrush list of organic competitors for a domain — other domains ranking on the same keywords. Each row includes the competitor domain, competition relevance score, common keyword count, the competitor\'s total organic keywords, organic traffic estimate, and organic cost. Domain must be a bare domain without protocol or www prefix. database defaults to us. display_limit max 10,000 (default 50). (meter: 40 units × rows returned)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'domain',
            ),
            'properties' => array(
                'domain' => array(
                    'description' => 'The domain to analyse, without protocol (e.g. example.com).',
                    'type' => 'string',
                ),
                'database' => array(
                    'type' => 'string',
                    'default' => 'us',
                ),
                'display_limit' => array(
                    'type' => 'integer',
                    'default' => 50,
                    'minimum' => 1,
                    'maximum' => 10000,
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Semrush\\Keyword_Overview' => array(
        'description' => 'Semrush single-keyword overview — monthly search volume, CPC, competition density (0–1), and results count. phrase must be 1–80 characters and ≤10 whitespace-separated tokens. database defaults to us; use a Semrush region code (us, uk, de, fr, it, es, br, au, ca, in, etc.) for that country\'s SERP. Returns a single row. (meter: 10 units flat)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'phrase',
            ),
            'properties' => array(
                'phrase' => array(
                    'description' => 'The keyword phrase to look up.',
                    'type' => 'string',
                ),
                'database' => array(
                    'type' => 'string',
                    'default' => 'us',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Semrush\\Related_Keywords' => array(
        'description' => 'Semrush related keywords for a seed phrase — semantically similar terms users also search for. Each row includes the related keyword, search volume, CPC, competition, and relevance to the seed. phrase must be 1–80 characters and ≤10 tokens. database defaults to us. display_limit max 100,000 (default 100). (meter: 40 units × rows returned)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'phrase',
            ),
            'properties' => array(
                'phrase' => array(
                    'description' => 'The keyword phrase to look up.',
                    'type' => 'string',
                ),
                'database' => array(
                    'type' => 'string',
                    'default' => 'us',
                ),
                'display_limit' => array(
                    'type' => 'integer',
                    'default' => 100,
                    'minimum' => 1,
                    'maximum' => 100000,
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Semrush\\Keyword_Difficulty' => array(
        'description' => 'Semrush keyword difficulty score (0–100) for a single phrase — estimates how hard it is to rank in the top 20 for that keyword. Higher = harder. phrase must be 1–80 characters and ≤10 tokens; database defaults to us. Single-phrase only in this MVP (bulk semicolon-joined input is not yet supported). The most expensive Semrush tool per call — prefer wp_semrush_keyword_overview for cheap volume/CPC checks first. (meter: 50 units × rows returned — typically 50 for a single phrase)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'phrase',
            ),
            'properties' => array(
                'phrase' => array(
                    'description' => 'The keyword phrase to look up.',
                    'type' => 'string',
                ),
                'database' => array(
                    'type' => 'string',
                    'default' => 'us',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Semrush\\Phrase_Questions' => array(
        'description' => 'Semrush question-style keyword variations containing a seed phrase — keywords beginning with how, what, why, where, when, who, which, can, etc. Useful for FAQ content, People Also Ask targeting, and intent research. Each row includes the question keyword, search volume, CPC, and competition. phrase must be 1–80 characters and ≤10 tokens. database defaults to us. display_limit max 100,000 (default 100). (meter: 40 units × rows returned)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'phrase',
            ),
            'properties' => array(
                'phrase' => array(
                    'description' => 'The keyword phrase to look up.',
                    'type' => 'string',
                ),
                'database' => array(
                    'type' => 'string',
                    'default' => 'us',
                ),
                'display_limit' => array(
                    'type' => 'integer',
                    'default' => 100,
                    'minimum' => 1,
                    'maximum' => 100000,
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Semrush\\Backlinks_Overview' => array(
        'description' => 'Semrush aggregate backlinks summary for a target — Authority Score (ascore), total backlinks, distinct referring domains and IPs, follow vs nofollow split, sponsored/UGC counts, plus link-type counts (text, image, form, frame). target_type must be one of: root_domain (entire root domain like example.com), domain (a specific SUBDOMAIN like blog.example.com — yes, "domain" in Semrush\'s API means subdomain), or url (a specific page URL with http:// or https://). Backlinks reports do not take a database parameter; data is global. Requires a Semrush plan that includes the Backlinks API; otherwise returns ERROR 133 :: DB ACCESS DENIED. (meter: 40 units flat — cheap one-shot health summary)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'target',
                'target_type',
            ),
            'properties' => array(
                'target' => array(
                    'type' => 'string',
                    'description' => 'Domain, subdomain, or URL.',
                ),
                'target_type' => array(
                    'description' => 'How to read target: root_domain, domain, or url.',
                    'type' => 'string',
                    'enum' => array(
                        'root_domain',
                        'domain',
                        'url',
                    ),
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Semrush\\Backlinks' => array(
        'description' => 'Semrush list of individual backlinks pointing to a target. Each row includes source page URL and title, anchor text, source-page Authority Score, first-seen and last-seen dates, follow/nofollow/sponsored/ugc flags, and the target URL. target_type: root_domain (root domain) | domain (subdomain only — Semrush uses "domain" to mean subdomain) | url (specific page; must be a full http:// or https:// URL). display_limit max 10,000 (default 100). display_sort: page_ascore_desc | last_seen_desc | first_seen_desc. Requires Semrush Backlinks API tier; otherwise returns ERROR 133 :: DB ACCESS DENIED. (meter: 40 units × rows returned)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'target',
                'target_type',
            ),
            'properties' => array(
                'target' => array(
                    'description' => 'The domain or URL to analyse; target_type says how to read it.',
                    'type' => 'string',
                ),
                'target_type' => array(
                    'description' => 'How to read target: root_domain, domain, or url.',
                    'type' => 'string',
                    'enum' => array(
                        'root_domain',
                        'domain',
                        'url',
                    ),
                ),
                'display_limit' => array(
                    'type' => 'integer',
                    'default' => 100,
                    'minimum' => 1,
                    'maximum' => 10000,
                ),
                'display_sort' => array(
                    'type' => 'string',
                    'enum' => array(
                        'page_ascore_desc',
                        'last_seen_desc',
                        'first_seen_desc',
                    ),
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Semrush\\Referring_Domains' => array(
        'description' => 'Semrush list of distinct referring domains linking to a target. Each row includes the referring domain, its Authority Score, total backlinks from it to the target, IP, country, and first/last-seen dates. target_type: root_domain (root) | domain (subdomain) | url (specific page). display_limit max 10,000 (default 100). Requires Semrush Backlinks API tier; otherwise returns ERROR 133 :: DB ACCESS DENIED. (meter: 40 units × rows returned)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'target',
                'target_type',
            ),
            'properties' => array(
                'target' => array(
                    'description' => 'The domain or URL to analyse; target_type says how to read it.',
                    'type' => 'string',
                ),
                'target_type' => array(
                    'description' => 'How to read target: root_domain, domain, or url.',
                    'type' => 'string',
                    'enum' => array(
                        'root_domain',
                        'domain',
                        'url',
                    ),
                ),
                'display_limit' => array(
                    'type' => 'integer',
                    'default' => 100,
                    'minimum' => 1,
                    'maximum' => 10000,
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Semrush\\Anchors' => array(
        'description' => 'Semrush anchor-text distribution for backlinks pointing to a target. Each row includes the anchor text, total backlinks using it, and number of distinct referring domains. Useful for spotting branded vs generic anchor ratios and over-optimization risk. target_type: root_domain | domain (subdomain) | url. display_limit max 10,000 (default 100). Requires Semrush Backlinks API tier; otherwise returns ERROR 133 :: DB ACCESS DENIED. (meter: 40 units × rows returned)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'target',
                'target_type',
            ),
            'properties' => array(
                'target' => array(
                    'type' => 'string',
                    'description' => 'Domain, subdomain, or URL to look up backlink anchors for, matching target_type.',
                ),
                'target_type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'root_domain',
                        'domain',
                        'url',
                    ),
                    'description' => 'How to interpret target: root_domain, domain (subdomain), or url.',
                ),
                'display_limit' => array(
                    'type' => 'integer',
                    'default' => 100,
                    'minimum' => 1,
                    'maximum' => 10000,
                    'description' => 'Max rows to return; default 100, max 10000.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Semrush\\Url_Organic_Keywords' => array(
        'description' => 'Semrush list of organic keywords a specific page (URL) ranks for in Google — page-level rather than domain-level. Each row includes the keyword, current position, search volume, CPC, traffic share, and competition. url must be a full URL with https:// prefix (no bare domain). database defaults to us. display_limit max 10,000 (default 100). Use this for page-level SEO analysis; use wp_semrush_domain_organic_keywords for whole-domain coverage. (meter: 10 units × rows returned)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'url',
            ),
            'properties' => array(
                'url' => array(
                    'type' => 'string',
                    'description' => 'Full URL with https:// prefix.',
                ),
                'database' => array(
                    'type' => 'string',
                    'default' => 'us',
                ),
                'display_limit' => array(
                    'type' => 'integer',
                    'default' => 100,
                    'minimum' => 1,
                    'maximum' => 10000,
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Semrush\\Api_Units_Balance' => array(
        'description' => 'Returns the configured Semrush account\'s remaining API units balance as an integer. Free to call (does not deduct units). Always returns a live reading — use before/after a sequence of paid Semrush calls to measure actual consumption. Response: { balance: int, fetched_at: ISO8601 timestamp }. No input parameters. (meter: 0 — free)',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
);
