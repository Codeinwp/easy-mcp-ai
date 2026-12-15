<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Ahrefs\\Domain_Rating_Free' => array(
        'description' => 'Ahrefs Domain Rating — returns the target\'s Domain Rating on a 100-point logarithmic scale, reflecting the strength of its backlink profile. target accepts a bare domain (example.com), a subdomain, or a full URL. Returns domain_rating plus the Ahrefs license URL; attribution "Domain Rating by Ahrefs" is required when displaying the value. Requires a free Ahrefs APIv3 key saved at Easy MCP AI → Tools → Connections → Ahrefs — calls to this endpoint are free and consume NO API units, but Ahrefs stopped serving it unauthenticated. (meter: free, key required)',
        'inputSchema' => array(
            'type' => 'object',
            'required' => array(
                'target',
            ),
            'properties' => array(
                'target' => array(
                    'type' => 'string',
                    'minLength' => 1,
                    'maxLength' => 2048,
                    'description' => 'Domain, subdomain, or URL to look up (e.g. "example.com" or "https://example.com/page").',
                ),
            ),
        ),
    ),
);
