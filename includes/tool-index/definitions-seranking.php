<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\SeRanking\\Account_Balance' => array(
        'description' => 'Returns the configured SE Ranking account\'s subscription status and remaining Data API credit balance. Free to call (does not deduct credits). Always returns a live reading — use before/after a sequence of paid SE Ranking calls to measure actual consumption. Response: { status, expiration_date, units_limit, units_left, fetched_at }. No input parameters. (meter: 0 credits — free)',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SeRanking\\Domain_Overview' => array(
        'description' => 'SE Ranking regional domain overview — organic & paid (adv) keyword counts, estimated traffic, traffic cost, and position distribution for a domain in one regional database. domain is a bare domain (example.com, no protocol or www). source is an ISO alpha-2 country code (us, uk, de…; the United Kingdom uses "uk"). Returns { organic: {...}, adv: {...} }. (meter: 100 credits/request)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'source',
                'domain',
            ),
            'properties' => array(
                'source' => array(
                    'type' => 'string',
                    'description' => 'ISO alpha-2 country code (e.g. us, uk, de).',
                ),
                'domain' => array(
                    'type' => 'string',
                    'description' => 'Bare domain (example.com).',
                ),
                'with_subdomains' => array(
                    'type' => 'boolean',
                    'default' => true,
                    'description' => 'Include subdomains. Default true.',
                ),
                'url' => array(
                    'type' => 'string',
                    'description' => 'Optional full URL; overrides domain when set.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SeRanking\\Domain_Overview_Worldwide' => array(
        'description' => 'SE Ranking worldwide domain overview — aggregated organic & paid (adv) metrics for a domain across all regional databases, optionally broken down by zone. domain is a bare domain (example.com, no protocol or www). Returns { organic: [...], adv: [...] }. (meter: 100 credits/request)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'domain',
            ),
            'properties' => array(
                'domain' => array(
                    'type' => 'string',
                    'description' => 'Bare domain (example.com).',
                ),
                'currency' => array(
                    'type' => 'string',
                    'description' => 'Currency code for cost values; default USD.',
                ),
                'fields' => array(
                    'type' => 'string',
                    'description' => 'Comma-separated list of fields to return.',
                ),
                'show_zones_list' => array(
                    'type' => 'boolean',
                    'description' => 'Include per-zone breakdown rather than aggregate only. Default false.',
                ),
                'with_subdomains' => array(
                    'type' => 'boolean',
                    'description' => 'Include subdomains. Default true.',
                ),
                'url' => array(
                    'type' => 'string',
                    'description' => 'Optional full URL; overrides domain when set.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SeRanking\\Domain_Keywords' => array(
        'description' => 'SE Ranking keywords a domain (or specific URL) ranks for in one regional database — keyword, position, traffic share, search volume, CPC, and more. source is an ISO alpha-2 country code (us, uk, de…). Provide either domain (bare, e.g. example.com) or url (full URL). type defaults to organic. limit is 1–1000 (default 100). Returns { items: [...] }. (meter: 100 credits/request)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'source',
            ),
            'properties' => array(
                'source' => array(
                    'type' => 'string',
                    'description' => 'ISO alpha-2 country code (e.g. us, uk, de).',
                ),
                'domain' => array(
                    'type' => 'string',
                    'description' => 'Bare domain (example.com). Provide this OR url.',
                ),
                'url' => array(
                    'type' => 'string',
                    'description' => 'Full URL. Provide this OR domain.',
                ),
                'type' => array(
                    'type' => 'string',
                    'description' => 'Keyword type; default organic.',
                ),
                'with_subdomains' => array(
                    'type' => 'boolean',
                    'description' => 'Include subdomains. Default true.',
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Result page; default 1.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 1000,
                    'default' => 100,
                    'description' => 'Rows to return (1–1000); default 100.',
                ),
                'order_field' => array(
                    'type' => 'string',
                    'description' => 'Sort field; default traffic.',
                ),
                'order_type' => array(
                    'type' => 'string',
                    'description' => 'Sort direction; default desc.',
                ),
                'cols' => array(
                    'type' => 'string',
                    'description' => 'Comma-separated columns to return.',
                ),
                'pos_change' => array(
                    'type' => 'string',
                    'description' => 'Filter by position change.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SeRanking\\Domain_Competitors' => array(
        'description' => 'SE Ranking organic competitors for a domain in one regional database — competing domains with shared keyword counts, relevance, total keywords, estimated traffic, and traffic cost (max 500 rows). source is an ISO alpha-2 country code (us, uk, de…). domain is a bare domain (example.com). type defaults to organic. Returns { items: [...] }. (meter: 100 credits/request)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'source',
                'domain',
            ),
            'properties' => array(
                'source' => array(
                    'type' => 'string',
                    'description' => 'ISO alpha-2 country code (e.g. us, uk, de).',
                ),
                'domain' => array(
                    'type' => 'string',
                    'description' => 'Bare domain (example.com).',
                ),
                'type' => array(
                    'type' => 'string',
                    'description' => 'Keyword type; default organic.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SeRanking\\Domain_Keyword_Comparison' => array(
        'description' => 'SE Ranking keyword comparison between a domain (or URL) and a competitor — shared keywords (diff=false, the default) or the keyword gap (diff=true) in one regional database. source is an ISO alpha-2 country code (us, uk, de…). Provide either domain (bare) or url, plus compare (the competitor bare domain). When diff=true, position/url/price/traffic are null. limit is 1–1000 (default 100). Returns { items: [...] }. (meter: 100 credits/request)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'source',
                'compare',
            ),
            'properties' => array(
                'source' => array(
                    'type' => 'string',
                    'description' => 'ISO alpha-2 country code (e.g. us, uk, de).',
                ),
                'domain' => array(
                    'type' => 'string',
                    'description' => 'Bare domain (example.com). Provide this OR url.',
                ),
                'url' => array(
                    'type' => 'string',
                    'description' => 'Full URL. Provide this OR domain.',
                ),
                'compare' => array(
                    'type' => 'string',
                    'description' => 'Competitor bare domain to compare against.',
                ),
                'type' => array(
                    'type' => 'string',
                    'description' => 'Keyword type; default organic.',
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Result page; default 1.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 1000,
                    'default' => 100,
                    'description' => 'Rows to return (1–1000); default 100.',
                ),
                'diff' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'false = shared keywords (the default), true = the keyword gap.',
                ),
                'order_field' => array(
                    'type' => 'string',
                    'description' => 'Sort field; default keyword.',
                ),
                'order_type' => array(
                    'type' => 'string',
                    'description' => 'Sort direction; default asc.',
                ),
                'cols' => array(
                    'type' => 'string',
                    'description' => 'Comma-separated columns to return.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SeRanking\\Domain_Pages' => array(
        'description' => 'SE Ranking top organic pages or subdomains of a target — per-page URL, title, ranking-keyword count, estimated traffic share, traffic cost, and search intents. mode selects pages (mode=pages → /domain/pages) or subdomains (mode=subdomains → /domain/subdomains). source is an ISO alpha-2 country code (us, uk, de…). scope is base_domain, domain, or url — for mode=subdomains use scope=base_domain (the SE Ranking API may return a 500 for other scopes on that branch). type defaults to organic; limit defaults to 1000. Returns { items: [...] }. (meter: 100 credits/request)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'mode',
                'target',
                'scope',
                'source',
            ),
            'properties' => array(
                'mode' => array(
                    'type' => 'string',
                    'enum' => array(
                        'pages',
                        'subdomains',
                    ),
                    'description' => 'pages = top URLs; subdomains = subdomain breakdown.',
                ),
                'target' => array(
                    'type' => 'string',
                    'description' => 'Domain or URL to analyse, matching scope.',
                ),
                'scope' => array(
                    'type' => 'string',
                    'enum' => array(
                        'base_domain',
                        'domain',
                        'url',
                    ),
                    'description' => 'How target is interpreted.',
                ),
                'source' => array(
                    'type' => 'string',
                    'description' => 'ISO alpha-2 country code (e.g. us, uk, de).',
                ),
                'type' => array(
                    'type' => 'string',
                    'description' => 'Keyword type; default organic.',
                ),
                'order_field' => array(
                    'type' => 'string',
                    'description' => 'Sort field; default keywords_count.',
                ),
                'order_type' => array(
                    'type' => 'string',
                    'description' => 'Sort direction; default desc.',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'description' => 'Row offset.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 10000,
                    'default' => 1000,
                    'description' => 'Rows to return (1–10000); default 1000.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SeRanking\\Keyword_Research' => array(
        'description' => 'SE Ranking keyword research — expand a seed keyword into similar, related, question, or long-tail variations. mode selects the report: similar | related | questions | longtail (→ /keywords/{mode}). source is an ISO alpha-2 country code (us, uk, de…). limit defaults to 50 (cap 1000). The longtail mode ignores sort/sort_order. Returns { total, keywords: [...] } as-is. (meter: 10 credits/record; longtail 1 credit/record)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'mode',
                'source',
                'keyword',
            ),
            'properties' => array(
                'mode' => array(
                    'type' => 'string',
                    'enum' => array(
                        'similar',
                        'related',
                        'questions',
                        'longtail',
                    ),
                    'description' => 'Which keyword report to run.',
                ),
                'source' => array(
                    'type' => 'string',
                    'description' => 'ISO alpha-2 country code (e.g. us, uk, de).',
                ),
                'keyword' => array(
                    'type' => 'string',
                    'description' => 'Seed keyword to expand.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 1000,
                    'default' => 50,
                    'description' => 'Rows to return (1–1000); default 50.',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'description' => 'Row offset; default 0.',
                ),
                'sort' => array(
                    'type' => 'string',
                    'description' => 'Sort field (ignored for longtail).',
                ),
                'sort_order' => array(
                    'type' => 'string',
                    'description' => 'Sort direction; default desc (ignored for longtail).',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SeRanking\\Keywords_Overview' => array(
        'description' => 'SE Ranking bulk keyword metrics — search volume, CPC, competition, difficulty, search intents, and history trend for a batch of keywords (1–5000) in one regional database. source is an ISO alpha-2 country code (us, uk, de…). Provide keywords as an array; optionally sort (default cpc), sort_order (default desc), and a history_from/history_to range. Returns { items: [...] }. (meter: ~10 credits/record)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'source',
                'keywords',
            ),
            'properties' => array(
                'source' => array(
                    'type' => 'string',
                    'description' => 'ISO alpha-2 country code (e.g. us, uk, de).',
                ),
                'keywords' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'minItems' => 1,
                    'maxItems' => 5000,
                    'description' => 'Keywords to look up (1–5000).',
                ),
                'sort' => array(
                    'type' => 'string',
                    'description' => 'Sort field; default cpc.',
                ),
                'sort_order' => array(
                    'type' => 'string',
                    'description' => 'Sort direction; default desc.',
                ),
                'history_from' => array(
                    'type' => 'string',
                    'description' => 'Start of history range (YYYY-MM).',
                ),
                'history_to' => array(
                    'type' => 'string',
                    'description' => 'End of history range (YYYY-MM).',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SeRanking\\Backlinks_Summary' => array(
        'description' => 'SE Ranking backlink profile summary for a target — total backlinks, referring domains, domain/page authority (InLink Rank), dofollow/nofollow split, and new/lost trends. target is a domain, subdomain, or URL. mode controls aggregation: host (default, subdomain only), domain (whole domain), or url (exact page). Returns { summary: [...] } as-is. (meter: 100 credits/target)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'target',
            ),
            'properties' => array(
                'target' => array(
                    'type' => 'string',
                    'description' => 'Domain, subdomain, or URL to analyse.',
                ),
                'mode' => array(
                    'type' => 'string',
                    'enum' => array(
                        'host',
                        'domain',
                        'url',
                    ),
                    'description' => 'Aggregation level: host (default), domain, or url.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SeRanking\\Backlinks_List' => array(
        'description' => 'SE Ranking detailed backlink data for a target. report selects the dataset: backlinks (individual links → /backlinks/all), anchors (anchor-text breakdown → /backlinks/anchors), or refdomains (referring domains → /backlinks/refdomains). target is a domain, subdomain, or URL; mode controls aggregation (host default, domain, url). limit defaults to 100 (cap 10000). The backlinks report also supports per_domain, inlink/domain-inlink rank ranges, URL/anchor/nofollow filters. Returns the report object as-is. (meter: 1 credit/record)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'report',
                'target',
            ),
            'properties' => array(
                'report' => array(
                    'type' => 'string',
                    'enum' => array(
                        'backlinks',
                        'anchors',
                        'refdomains',
                    ),
                    'description' => 'Which backlink dataset to return.',
                ),
                'target' => array(
                    'type' => 'string',
                    'description' => 'Domain, subdomain, or URL to analyse.',
                ),
                'mode' => array(
                    'type' => 'string',
                    'enum' => array(
                        'host',
                        'domain',
                        'url',
                    ),
                    'description' => 'Aggregation level: host (default), domain, or url.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 10000,
                    'default' => 100,
                    'description' => 'Rows to return (1–10000); default 100.',
                ),
                'order_by' => array(
                    'type' => 'string',
                    'description' => 'Sort field.',
                ),
                'per_domain' => array(
                    'type' => 'integer',
                    'description' => '(backlinks only) Max links per referring domain (1–100).',
                ),
                'inlink_rank_from' => array(
                    'type' => 'integer',
                    'description' => '(backlinks only) Min page InLink Rank.',
                ),
                'inlink_rank_to' => array(
                    'type' => 'integer',
                    'description' => '(backlinks only) Max page InLink Rank.',
                ),
                'domain_inlink_rank_from' => array(
                    'type' => 'integer',
                    'description' => '(backlinks only) Min domain InLink Rank.',
                ),
                'domain_inlink_rank_to' => array(
                    'type' => 'integer',
                    'description' => '(backlinks only) Max domain InLink Rank.',
                ),
                'url_from_filter' => array(
                    'type' => 'string',
                    'description' => '(backlinks only) Source-URL filter.',
                ),
                'url_from_filter_mode' => array(
                    'type' => 'string',
                    'description' => '(backlinks only) Match mode for url_from_filter.',
                ),
                'url_to_filter' => array(
                    'type' => 'string',
                    'description' => '(backlinks only) Target-URL filter.',
                ),
                'anchor_filter' => array(
                    'type' => 'string',
                    'description' => '(backlinks only) Anchor-text filter.',
                ),
                'nofollow_filter' => array(
                    'type' => 'string',
                    'description' => '(backlinks only) Dofollow/nofollow filter.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SeRanking\\Backlinks_Domain_Authority' => array(
        'description' => 'SE Ranking domain authority (Domain InLink Rank) for a target — the 0–100 backlink-strength score per page. target is a domain, subdomain, or URL. Returns { pages: [{ url, domain_inlink_rank }] } as-is. (meter: 5 credits/target)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'target',
            ),
            'properties' => array(
                'target' => array(
                    'type' => 'string',
                    'description' => 'Domain, subdomain, or URL to score.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SeRanking\\Ai_Overview' => array(
        'description' => 'SE Ranking AI Search overview (time series) — a target\'s brand & link presence, average position, and AI opportunity traffic in an AI engine over time. engine is one of ai-overview, chatgpt, perplexity, gemini, ai-mode. target is a domain or URL; source is an ISO alpha-2 country code (us, uk, de…). Returns { summary, time_series } as-is. WARNING: VERY EXPENSIVE — call sparingly. (meter: 800 credits/request)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'engine',
                'target',
                'source',
            ),
            'properties' => array(
                'engine' => array(
                    'type' => 'string',
                    'enum' => array(
                        'ai-overview',
                        'chatgpt',
                        'perplexity',
                        'gemini',
                        'ai-mode',
                    ),
                    'description' => 'AI engine to report on.',
                ),
                'target' => array(
                    'type' => 'string',
                    'description' => 'Domain or URL to analyse.',
                ),
                'source' => array(
                    'type' => 'string',
                    'description' => 'ISO alpha-2 country code (e.g. us, uk, de).',
                ),
                'scope' => array(
                    'type' => 'string',
                    'enum' => array(
                        'base_domain',
                        'domain',
                        'url',
                    ),
                    'description' => 'How target is interpreted; default base_domain.',
                ),
                'brand' => array(
                    'type' => 'string',
                    'description' => 'Optional brand name filter.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SeRanking\\Ai_Discover_Brand' => array(
        'description' => 'SE Ranking AI Search brand discovery — the brand names associated with a target in AI-engine answers, used to seed AI brand-presence tracking. target is a domain or URL; source is an ISO alpha-2 country code (us, uk, de…); scope controls how target is interpreted (base_domain, domain, url). Returns { brands: [...] } as-is. (meter: 100 credits/request)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'target',
                'source',
                'scope',
            ),
            'properties' => array(
                'target' => array(
                    'type' => 'string',
                    'description' => 'Domain or URL to analyse.',
                ),
                'source' => array(
                    'type' => 'string',
                    'description' => 'ISO alpha-2 country code (e.g. us, uk, de).',
                ),
                'scope' => array(
                    'type' => 'string',
                    'enum' => array(
                        'base_domain',
                        'domain',
                        'url',
                    ),
                    'description' => 'How target is interpreted.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SeRanking\\Ai_Prompts' => array(
        'description' => 'SE Ranking AI Search prompts — the AI-engine prompts where a target or brand appears, with prompt text, volume, type, and the AI answer (text + links). by selects the lookup: target (→ /ai-search/prompts-by-target, requires engine, target, source, scope) or brand (→ /ai-search/prompts-by-brand, requires engine, brand, source). engine is one of ai-overview, chatgpt, perplexity, gemini, ai-mode; source is an ISO alpha-2 country code. limit defaults to 100 (max 1000). Returns { total, date, prompts } as-is. WARNING: VERY EXPENSIVE — call sparingly. (meter: 200 credits/prompt)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'by',
                'engine',
                'source',
            ),
            'properties' => array(
                'by' => array(
                    'type' => 'string',
                    'enum' => array(
                        'target',
                        'brand',
                    ),
                    'description' => 'Look up prompts by target or by brand.',
                ),
                'engine' => array(
                    'type' => 'string',
                    'enum' => array(
                        'ai-overview',
                        'chatgpt',
                        'perplexity',
                        'gemini',
                        'ai-mode',
                    ),
                    'description' => 'AI engine to report on.',
                ),
                'source' => array(
                    'type' => 'string',
                    'description' => 'ISO alpha-2 country code (e.g. us, uk, de).',
                ),
                'target' => array(
                    'type' => 'string',
                    'description' => 'Domain or URL (required when by=target).',
                ),
                'scope' => array(
                    'type' => 'string',
                    'enum' => array(
                        'base_domain',
                        'domain',
                        'url',
                    ),
                    'description' => 'How target is interpreted (required when by=target).',
                ),
                'brand' => array(
                    'type' => 'string',
                    'description' => 'Brand name (required when by=brand).',
                ),
                'sort' => array(
                    'type' => 'string',
                    'description' => 'Sort field; default volume.',
                ),
                'sort_order' => array(
                    'type' => 'string',
                    'description' => 'Sort direction; default desc.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 1000,
                    'default' => 100,
                    'description' => 'Rows to return (1–1000); default 100.',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'description' => 'Row offset; default 0.',
                ),
            ),
        ),
    ),
);
