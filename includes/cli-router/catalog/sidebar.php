<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'sidebar exists' => array(
        'command' => 'sidebar exists',
        'fields' => null,
        'hook' => 'after_wp_load',
        'longdesc' => '## OPTIONS

<id>
: The sidebar ID.

## EXAMPLES

    $ wp sidebar exists sidebar-1
    $ wp sidebar exists wp_inactive_widgets && echo "exists"',
        'name' => 'exists',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
        ),
        'shortdesc' => 'Check if a sidebar exists.',
        'synopsis' => '<id>',
    ),
    'sidebar get' => array(
        'command' => 'sidebar get',
        'fields' => array(
            'default' => array(
                'name',
                'id',
                'description',
            ),
            'optional' => array(),
        ),
        'hook' => 'after_wp_load',
        'longdesc' => '## OPTIONS

<id>
: The sidebar ID.

[--fields=<fields>]
: Limit the output to specific object fields.

[--format=<format>]
: Render output in a particular format.
---
default: table
options:
  - table
  - csv
  - json
  - ids
  - count
  - yaml
---

## EXAMPLES

    $ wp sidebar get sidebar-1
    $ wp sidebar get wp_inactive_widgets --format=json',
        'name' => 'get',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Limit the output to specific object fields.',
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
                    'ids',
                    'count',
                    'yaml',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Get details about a specific sidebar.',
        'synopsis' => '<id> [--fields=<fields>] [--format=<format>]',
    ),
    'sidebar list' => array(
        'command' => 'sidebar list',
        'fields' => array(
            'default' => array(
                'name',
                'id',
                'description',
            ),
            'optional' => array(
                'class',
                'before_widget',
                'after_widget',
                'before_title',
                'after_title',
            ),
        ),
        'longdesc' => '## OPTIONS

[--inactive]
: If set, only inactive sidebars will be listed.

[--fields=<fields>]
: Limit the output to specific object fields.

[--format=<format>]
: Render output in a particular format.
---
default: table
options:
  - table
  - csv
  - json
  - ids
  - count
  - yaml
---

## AVAILABLE FIELDS

These fields will be displayed by default for each sidebar:

* name
* id
* description

These fields are optionally available:

* class
* before_widget
* after_widget
* before_title
* after_title

## EXAMPLES

    $ wp sidebar list --fields=name,id --format=csv
    name,id
    "Widget Area",sidebar-1
    "Inactive Widgets",wp_inactive_widgets

    $ wp sidebar list --inactive --fields=id --format=csv
    id
    old-sidebar-1',
        'name' => 'list',
        'params' => array(
            array(
                'name' => 'inactive',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'desc' => 'Limit the output to specific object fields.',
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
                    'ids',
                    'count',
                    'yaml',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Lists registered sidebars.',
        'synopsis' => '[--inactive] [--fields=<fields>] [--format=<format>]',
    ),
);
