<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'site-health check' => array(
        'command' => 'site-health check',
        'fields' => array(
            'default' => array(
                'check',
                'type',
                'status',
                'label',
            ),
            'optional' => array(),
        ),
        'longdesc' => '## OPTIONS

[--<field>=<value>]
: Filter results based on the value of a field.

[--fields=<fields>]
: Limit the output to specific fields.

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

    # Run site health checks.
    $ wp site-health check
    +-------------------+-------------+-------------+----------------------------------------------------------+
    | check             | type        | status      | label                                                    |
    +-------------------+-------------+-------------+----------------------------------------------------------+
    | WordPress Version | Performance | good        | Your version of WordPress (6.5.2) is up to date          |
    | Plugin Versions   | Security    | recommended | You should remove inactive plugins                       |
    | Theme Versions    | Security    | recommended | You should remove inactive themes                        |
    | PHP Version       | Performance | good        | Your site is running the current version of PHP (8.2.18) |',
        'name' => 'check',
        'params' => array(
            array(
                'name' => '',
                'optional' => true,
                'repeating' => false,
                'type' => 'generic',
            ),
            array(
                'desc' => 'Limit the output to specific fields.',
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
        'shortdesc' => 'Run site health checks.',
        'synopsis' => '[--<field>=<value>] [--fields=<fields>] [--format=<format>]',
    ),
    'site-health info' => array(
        'command' => 'site-health info',
        'fields' => array(
            'default' => array(
                'field',
                'label',
                'value',
                'debug',
            ),
            'optional' => array(),
        ),
        'longdesc' => '## OPTIONS

[<section>]
: Section slug.

[--all]
: Displays info for all sections.

[--fields=<fields>]
: Limit the output to specific fields.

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

[--private]
: Display private fields. Disabled by default.

## EXAMPLES

    # List site health info.
    $ wp site-health info wp-constants
    +---------------------+---------------------+-----------+-----------+
    | field               | label               | value     | debug     |
    +---------------------+---------------------+-----------+-----------+
    | WP_HOME             | WP_HOME             | Undefined | undefined |
    | WP_SITEURL          | WP_SITEURL          | Undefined | undefined |
    | WP_MEMORY_LIMIT     | WP_MEMORY_LIMIT     | 40M       |           |
    | WP_MAX_MEMORY_LIMIT | WP_MAX_MEMORY_LIMIT | 256M      |           |',
        'name' => 'info',
        'params' => array(
            array(
                'name' => 'section',
                'optional' => true,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'all',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'desc' => 'Limit the output to specific fields.',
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
            array(
                'name' => 'private',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
        ),
        'shortdesc' => 'Displays site health info.',
        'synopsis' => '[<section>] [--all] [--fields=<fields>] [--format=<format>] [--private]',
    ),
    'site-health list-info-sections' => array(
        'command' => 'site-health list-info-sections',
        'fields' => array(
            'default' => array(
                'label',
                'section',
            ),
            'optional' => array(),
        ),
        'longdesc' => '## OPTIONS

[--fields=<fields>]
: Limit the output to specific fields.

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

    # List site health info sections.
    $ wp site-health list-info-sections
    +------------------------+---------------------+
    | label                  | section             |
    +------------------------+---------------------+
    | WordPress              | wp-core             |
    | Directories and Sizes  | wp-paths-sizes      |
    | Drop-ins               | wp-dropins          |
    | Active Theme           | wp-active-theme     |
    | Parent Theme           | wp-parent-theme     |
    | Inactive Themes        | wp-themes-inactive  |
    | Must Use Plugins       | wp-mu-plugins       |
    | Active Plugins         | wp-plugins-active   |
    | Inactive Plugins       | wp-plugins-inactive |
    | Media Handling         | wp-media            |
    | Server                 | wp-server           |
    | Database               | wp-database         |
    | WordPress Constants    | wp-constants        |
    | Filesystem Permissions | wp-filesystem       |
    +------------------------+---------------------+',
        'name' => 'list-info-sections',
        'params' => array(
            array(
                'desc' => 'Limit the output to specific fields.',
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
        'shortdesc' => 'List site health info sections.',
        'synopsis' => '[--fields=<fields>] [--format=<format>]',
    ),
    'site-health status' => array(
        'command' => 'site-health status',
        'fields' => null,
        'longdesc' => '## EXAMPLES

    # Check site health status.
    $ wp site-health status
    good',
        'name' => 'status',
        'params' => array(),
        'shortdesc' => 'Check site health status.',
        'synopsis' => '',
    ),
);
