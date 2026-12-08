<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'connectors get' => array(
        'command' => 'connectors get',
        'fields' => array(
            'default' => array(
                'id',
                'name',
                'description',
                'status',
                'credentials_url',
                'api_key',
            ),
            'optional' => array(),
        ),
        'hook' => 'after_wp_load',
        'longdesc' => '## OPTIONS

<connector>
: The connector ID (e.g., openai, anthropic, google).

[--fields=<fields>]
: Comma-separated list of fields to include in the output.

[--format=<format>]
: Render output in a particular format.
---
default: table
options:
  - table
  - csv
  - json
  - yaml
---

## EXAMPLES

    # Get details for the OpenAI connector
    $ wp connectors get openai
    +-----------------+-----------------------------------------------+
    | Field           | Value                                         |
    +-----------------+-----------------------------------------------+
    | id              | openai                                        |
    | name            | OpenAI                                        |
    | description     | Text and image generation with GPT and Dall-E |
    | status          | connected                                     |
    | credentials_url | https://platform.openai.com/api-keys          |
    | api_key         | ••••••••••••6789                              |
    +-----------------+-----------------------------------------------+',
        'name' => 'get',
        'params' => array(
            array(
                'name' => 'connector',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Comma-separated list of fields to include in the output.',
                'name' => 'fields',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => 'table',
                'desc' => 'Render output in a particular format.',
                'name' => 'format',
                'optional' => true,
                'options' => array(
                    'table',
                    'csv',
                    'json',
                    'yaml',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Gets details about a specific AI connector.',
        'synopsis' => '<connector> [--fields=<fields>] [--format=<format>]',
    ),
    'connectors list' => array(
        'command' => 'connectors list',
        'fields' => array(
            'default' => array(
                'id',
                'name',
                'description',
                'status',
            ),
            'optional' => array(),
        ),
        'hook' => 'after_wp_load',
        'longdesc' => '## OPTIONS

[--status=<status>]
: Filter connectors by status.
---
options:
  - connected
  - active
  - installed
  - uninstalled
---

[--fields=<fields>]
: Comma-separated list of fields to include in the output.

[--format=<format>]
: Render output in a particular format.
---
default: table
options:
  - table
  - csv
  - json
  - yaml
---

## EXAMPLES

    # List all connectors
    $ wp connectors list
    +-----------+-----------+-----------------------------------------------+-------------+
    | id        | name      | description                                   | status      |
    +-----------+-----------+-----------------------------------------------+-------------+
    | anthropic | Anthropic | Text generation with Claude.                  | uninstalled |
    | google    | Google    | Text and image generation with Gemini...      | uninstalled |
    | openai    | OpenAI    | Text and image generation with GPT and Dall-E | connected   |
    +-----------+-----------+-----------------------------------------------+-------------+

    # List only connected connectors
    $ wp connectors list --status=connected',
        'name' => 'list',
        'params' => array(
            array(
                'desc' => 'Filter connectors by status.',
                'name' => 'status',
                'optional' => true,
                'options' => array(
                    'connected',
                    'active',
                    'installed',
                    'uninstalled',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Comma-separated list of fields to include in the output.',
                'name' => 'fields',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => 'table',
                'desc' => 'Render output in a particular format.',
                'name' => 'format',
                'optional' => true,
                'options' => array(
                    'table',
                    'csv',
                    'json',
                    'yaml',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Lists all available AI connectors.',
        'synopsis' => '[--status=<status>] [--fields=<fields>] [--format=<format>]',
    ),
);
