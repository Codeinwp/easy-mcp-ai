<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Skills\\Get_Skill' => array(
        'description' => 'Get a skill: step-by-step instructions for a multi-step job on this WordPress site, such as reviewing the site\'s health, setting it up or restyling it. Call it before starting such a job and follow the steps it returns. With no arguments it lists the skills available here. With `name` it returns that skill, preceded by which of the tools it uses this connection can call and, for any it cannot, why. With `name` and `file` it returns a reference file the skill points to. Read-only.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'name' => array(
                    'type' => 'string',
                    'description' => 'The skill to get, e.g. "site-health-review". Omit to list the skills.',
                ),
                'file' => array(
                    'type' => 'string',
                    'description' => 'A file of that skill other than SKILL.md, by its path inside the skill (e.g. "references/palettes.md").',
                ),
            ),
        ),
    ),
);
