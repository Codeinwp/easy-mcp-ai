<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Rest\\Rest_Routes' => array(
        'description' => 'Lists the WordPress REST routes plugins and core register, for wp_rest_read, wp_rest_write and wp_rest_delete. No arguments: every namespace (e.g. "redirection/v1", "wc/v3", "contact-form-7/v1") with its route count and the tools this key can use on it. `namespace`: that namespace\'s routes and methods. `route` (e.g. "/redirection/v1/redirect" or "/wp/v2/posts/{id}"): that route\'s arguments per method; add `include_fields: true` for the fields its responses carry. `search` (e.g. "redirect"): routes whose path, arguments or descriptions contain every word, at most 25; when none does, `closest` lists up to 5 routes with the most of the words, each with its `matched_words`.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'namespace' => array(
                    'type' => 'string',
                    'description' => 'List this namespace\'s routes, e.g. "wc/v3".',
                ),
                'route' => array(
                    'type' => 'string',
                    'description' => 'Show one route\'s arguments: its display form ("/wp/v2/posts/{id}"), its pattern, or a concrete path ("/wp/v2/posts/12").',
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Words to find in route paths, argument names and descriptions, e.g. "shipping zone".',
                ),
                'include_fields' => array(
                    'type' => 'boolean',
                    'description' => 'With `route`: also list the top-level fields its responses carry.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Rest\\Rest_Read' => array(
        'description' => 'Sends a GET request to any WordPress REST route a plugin or WordPress core registers (e.g. Contact Form 7, Redirection, WooCommerce settings, Site Kit), in-process, as this key\'s user: the route\'s own permission check decides. Find routes and their arguments with wp_rest_routes. Required: `route` (path with URL parameters filled in, e.g. "/redirection/v1/redirect"). Optional: `query` (object of query parameters), `fields` (comma-separated top-level fields). Returns { pagination_mismatch?, status, route, namespace, data, pagination? (total, total_pages, page, next_page), dedicated_tool? }; `pagination_mismatch` comes first when the route\'s reply says it returned another page or page size than `query` asked for: the data is then that page. When `dedicated_tool` is present, prefer that tool for this kind of request. A route that answers an error is reported as an error with its status, code and message. Responses over 100 KB are refused: narrow them with per_page or fields. A route a dedicated tool covers is refused while the site has that tool switched off, naming the tool.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'route' => array(
                    'type' => 'string',
                    'description' => 'REST path with its URL parameters filled in, e.g. "/redirection/v1/redirect/12" or "/wc/v3/shipping/zones". No query string; no /wp-json prefix.',
                ),
                'query' => array(
                    'type' => 'object',
                    'description' => 'Query parameters, e.g. {"per_page": 20, "page": 2}. Any keys the route accepts.',
                ),
                'fields' => array(
                    'type' => 'string',
                    'description' => 'Comma-separated top-level fields to return (WordPress _fields), e.g. "id,title,status". Keeps large responses small.',
                ),
            ),
            'required' => array(
                'route',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Rest\\Rest_Write' => array(
        'description' => 'Sends a POST, PUT or PATCH request to any WordPress REST route a plugin or WordPress core registers (e.g. create a Redirection redirect, save a WooCommerce shipping zone), in-process, as this key\'s user: the route\'s own permission check decides. Find routes and their arguments with wp_rest_routes. Required: `route`. Optional: `method` (POST default, PUT, PATCH), `body` (JSON object), `query` (object), `fields`. Returns { status, route, namespace, data, changes_recorded?, force_draft?, dedicated_tool? }; `changes_recorded` 0 with a note means change history saw no change. A POST can delete or uninstall on some routes, so treat every call as a real change. While Draft mode saves new content as drafts (New content or Strict), a new post this call would publish is saved as a draft; under Strict, a call that would publish or change published content is refused. The site address (url) and admin email (email) settings cannot be changed here. A route a dedicated tool covers is refused while the site has that tool switched off, naming the tool. A Contact Form 7 form save and an Events Calendar event save, venue create or organizer create are always refused, naming the tool that saves them safely. A write to a code snippet plugin\'s routes (Code Snippets, FluentSnippets, Code Engine) runs only once a person approves the call. The route\'s own answer is returned: a field it reports saved is not read back (the post, page and CPT tools read back a post\'s featured image, template, sticky flag and format).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'route' => array(
                    'type' => 'string',
                    'description' => 'REST path with its URL parameters filled in, e.g. "/redirection/v1/redirect/12" or "/wc/v3/shipping/zones". No query string; no /wp-json prefix.',
                ),
                'query' => array(
                    'type' => 'object',
                    'description' => 'Query parameters, e.g. {"per_page": 20, "page": 2}. Any keys the route accepts.',
                ),
                'fields' => array(
                    'type' => 'string',
                    'description' => 'Comma-separated top-level fields to return (WordPress _fields), e.g. "id,title,status". Keeps large responses small.',
                ),
                'method' => array(
                    'type' => 'string',
                    'enum' => array(
                        'POST',
                        'PUT',
                        'PATCH',
                    ),
                    'description' => 'HTTP method. POST (default) creates or runs an action; PUT and PATCH update.',
                ),
                'body' => array(
                    'type' => 'object',
                    'description' => 'JSON body: the parameters the route accepts, e.g. {"url": "/old", "action_data": {"url": "/new"}}.',
                ),
            ),
            'required' => array(
                'route',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Rest\\Rest_Delete' => array(
        'description' => 'Sends a DELETE request to any WordPress REST route a plugin or WordPress core registers, in-process, as this key\'s user: the route\'s own permission check decides. Find routes with wp_rest_routes. Required: `route` (e.g. "/wc/v3/shipping/zones/3"). Optional: `query` (object, e.g. {"force": true} — without it, core content routes move items to the trash), `body` (JSON object), `fields`. Returns { status, route, namespace, data, changes_recorded?, dedicated_tool? }; `changes_recorded` 0 with a note means change history saw no change. A route a dedicated tool covers is refused while the site has that tool switched off, naming the tool.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'route' => array(
                    'type' => 'string',
                    'description' => 'REST path with its URL parameters filled in, e.g. "/redirection/v1/redirect/12" or "/wc/v3/shipping/zones". No query string; no /wp-json prefix.',
                ),
                'query' => array(
                    'type' => 'object',
                    'description' => 'Query parameters, e.g. {"per_page": 20, "page": 2}. Any keys the route accepts.',
                ),
                'fields' => array(
                    'type' => 'string',
                    'description' => 'Comma-separated top-level fields to return (WordPress _fields), e.g. "id,title,status". Keeps large responses small.',
                ),
                'body' => array(
                    'type' => 'object',
                    'description' => 'JSON body, for the few routes that read DELETE parameters from it.',
                ),
            ),
            'required' => array(
                'route',
            ),
        ),
    ),
);
