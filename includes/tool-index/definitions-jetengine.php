<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\JetEngine\\Create_Profile_Subpage' => array(
        'description' => 'Adds a subpage to JetEngine\'s Profile Builder Account page (page account) or Single User page (page user), through JetEngine\'s own save: its title, slug (added to the page URL; made from the title as JetEngine\'s screen makes it when not sent), the template it shows (a published listing item, or an Elementor or Bricks template while active), the roles that may open it (empty for every logged-in user; others get the page\'s not_accessible action, as JetEngine has no redirect per subpage), whether it is hidden from the profile menu, and on the Single User page who may open it (all or owner). Returns { updated, page, subpage: { id, position, title, slug, template, roles, hide, access?, url } }. Requires JetEngine with its Profile Builder module on, and manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'page' => array(
                    'type' => 'string',
                    'enum' => array(
                        'account',
                        'user',
                    ),
                    'description' => 'account for the Account page\'s subpages, user for the Single User page\'s.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'Shown in the profile menu and the page title.',
                ),
                'slug' => array(
                    'type' => 'string',
                    'description' => 'Added to the page URL: one URL segment, no "/", unique in the list.',
                ),
                'template' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'The ID of a published template JetEngine offers (a listing item, or an Elementor or Bricks template while active), or 0 for none.',
                ),
                'roles' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Role slugs that may open it; empty for every logged-in user. Others get the page\'s not_accessible action.',
                ),
                'hide' => array(
                    'type' => 'boolean',
                    'description' => 'Hide it from the profile menu; it still opens by URL.',
                ),
                'access' => array(
                    'type' => 'string',
                    'enum' => array(
                        'all',
                        'owner',
                    ),
                    'description' => 'Single User page only: all, or owner (only the user the page shows).',
                ),
                'position' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'description' => 'Its place in the list and menu, 1 for first.',
                ),
            ),
            'required' => array(
                'page',
                'title',
            ),
        ),
    ),
);
