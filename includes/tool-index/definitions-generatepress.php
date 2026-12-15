<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\GeneratePress\\List_Elements' => array(
        'description' => 'Lists GP Premium Elements (Appearance › Elements): hooks, block elements, headers and layouts, published or draft. Optional: type, status. Returns { elements: [{ id, title, status, type, hook, priority, block_type?, conditions_from?, display_conditions, php_runs? }], choices? }; a loop content template\'s display rules are those of the parent its conditions_from names. include_choices: true adds choices: { types, hooks (where a hook element can be printed), location_rules and user_rules (rule: label, the values display_conditions, exclude_conditions and user_conditions take on this site) }. Only published elements run. Requires GeneratePress with GP Premium\'s Elements module, and the capability GP Premium\'s Elements screen asks (manage_options by default).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'block',
                        'header',
                        'hook',
                        'layout',
                    ),
                    'description' => 'Only elements of this type.',
                ),
                'status' => array(
                    'type' => 'string',
                    'enum' => array(
                        'any',
                        'publish',
                        'draft',
                    ),
                    'default' => 'any',
                    'description' => 'Only published or only draft elements. Default any.',
                ),
                'include_choices' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Also return the hooks and display rules GP Premium offers on this site.',
                ),
            ),
        ),
    ),
);
