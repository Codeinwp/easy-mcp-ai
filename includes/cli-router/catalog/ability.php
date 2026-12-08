<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'ability can-run' => array(
        'command' => 'ability can-run',
        'fields' => null,
        'hook' => 'after_wp_load',
        'longdesc' => 'Validates permissions without actually executing the ability.
Exits with return code 0 if permitted, 1 if not.

## OPTIONS

<name>
: The ability name (namespace/ability-name format).

[--input=<json>]
: JSON string containing input data for permission checking.

[--<field>=<value>]
: Individual input fields for permission checking.

## EXAMPLES

    # Check if current user can run an ability (as admin).
    $ wp ability can-run core/get-site-info --user=admin
    $ echo $?
    0

    # Check permission when not permitted.
    $ wp ability can-run core/get-site-info
    $ echo $?
    1

    # Use in a script.
    $ if wp ability can-run core/get-site-info --user=admin; then
    >   wp ability run core/get-site-info --user=admin
    > fi',
        'name' => 'can-run',
        'params' => array(
            array(
                'name' => 'name',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'JSON string containing input data for permission checking.',
                'name' => 'input',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => '',
                'optional' => true,
                'repeating' => false,
                'type' => 'generic',
            ),
        ),
        'shortdesc' => 'Checks if the current user can execute an ability.',
        'synopsis' => '<name> [--input=<json>] [--<field>=<value>]',
    ),
    'ability category exists' => array(
        'command' => 'ability category exists',
        'fields' => null,
        'hook' => 'after_wp_load',
        'longdesc' => 'Exits with return code 0 if the category exists, 1 if it does not.

## OPTIONS

<slug>
: The category slug.

## EXAMPLES

    # Check if a category exists.
    $ wp ability category exists site
    $ echo $?
    0

    # Check for non-existent category.
    $ wp ability category exists nonexistent
    $ echo $?
    1

    # Use in a script.
    $ if wp ability category exists site; then
    >   echo "Category exists"
    > fi',
        'name' => 'exists',
        'params' => array(
            array(
                'name' => 'slug',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
        ),
        'shortdesc' => 'Checks whether an ability category is registered.',
        'synopsis' => '<slug>',
    ),
    'ability category get' => array(
        'command' => 'ability category get',
        'fields' => array(
            'default' => array(
                'slug',
                'label',
                'description',
                'meta',
            ),
            'optional' => array(),
        ),
        'hook' => 'after_wp_load',
        'longdesc' => '## OPTIONS

<slug>
: The category slug.

[--field=<field>]
: Instead of returning the whole category, returns the value of a single field.

[--fields=<fields>]
: Limit the output to specific fields. Defaults to all fields.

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

## AVAILABLE FIELDS

* slug
* label
* description
* meta

## EXAMPLES

    # Get details of a specific category.
    $ wp ability category get site
    +-------------+-----------------------------------------------------+
    | Field       | Value                                               |
    +-------------+-----------------------------------------------------+
    | slug        | site                                                |
    | label       | Site                                                |
    | description | Abilities that retrieve or modify site information. |
    | meta        | {}                                                  |
    +-------------+-----------------------------------------------------+

    # Get category as JSON.
    $ wp ability category get site --format=json
    {"slug":"site","label":"Site","description":"...","meta":"{}"}

    # Get only the label.
    $ wp ability category get site --field=label
    Site',
        'name' => 'get',
        'params' => array(
            array(
                'name' => 'slug',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Instead of returning the whole category, returns the value of a single field.',
                'name' => 'field',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Limit the output to specific fields. Defaults to all fields.',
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
        'shortdesc' => 'Gets details about a registered ability category.',
        'synopsis' => '<slug> [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'ability category list' => array(
        'command' => 'ability category list',
        'fields' => array(
            'default' => array(
                'slug',
                'label',
                'description',
            ),
            'optional' => array(),
        ),
        'hook' => 'after_wp_load',
        'longdesc' => '## OPTIONS

[--field=<field>]
: Prints the value of a single field for each category.

[--fields=<fields>]
: Limit the output to specific category fields.

[--format=<format>]
: Render output in a particular format.
---
default: table
options:
  - table
  - csv
  - json
  - yaml
  - count
---

## AVAILABLE FIELDS

These fields will be displayed by default for each category:

* slug
* label
* description

## EXAMPLES

    # List all categories.
    $ wp ability category list
    +------+-------+-----------------------------------------------------+
    | slug | label | description                                         |
    +------+-------+-----------------------------------------------------+
    | site | Site  | Abilities that retrieve or modify site information. |
    | user | User  | Abilities that retrieve or modify user information. |
    +------+-------+-----------------------------------------------------+

    # List categories as JSON.
    $ wp ability category list --format=json
    [{"slug":"site","label":"Site","description":"..."},{"slug":"user",...}]

    # List only category slugs.
    $ wp ability category list --field=slug
    site
    user',
        'name' => 'list',
        'params' => array(
            array(
                'desc' => 'Prints the value of a single field for each category.',
                'name' => 'field',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Limit the output to specific category fields.',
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
                    'count',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Lists all registered ability categories.',
        'synopsis' => '[--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'ability exists' => array(
        'command' => 'ability exists',
        'fields' => null,
        'hook' => 'after_wp_load',
        'longdesc' => 'Exits with return code 0 if the ability exists, 1 if it does not.

## OPTIONS

<name>
: The ability name (namespace/ability-name format).

## EXAMPLES

    # Check if an ability exists.
    $ wp ability exists core/get-site-info
    $ echo $?
    0

    # Check for non-existent ability.
    $ wp ability exists nonexistent/ability
    $ echo $?
    1

    # Use in a script.
    $ if wp ability exists core/get-site-info; then
    >   wp ability run core/get-site-info
    > fi',
        'name' => 'exists',
        'params' => array(
            array(
                'name' => 'name',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
        ),
        'shortdesc' => 'Checks whether an ability is registered.',
        'synopsis' => '<name>',
    ),
    'ability get' => array(
        'command' => 'ability get',
        'fields' => array(
            'default' => array(
                'name',
                'label',
                'category',
                'description',
                'input_schema',
                'output_schema',
                'readonly',
                'destructive',
                'idempotent',
                'public',
                'show_in_rest',
            ),
            'optional' => array(
                'meta',
            ),
        ),
        'hook' => 'after_wp_load',
        'longdesc' => '## OPTIONS

<name>
: The ability name (namespace/ability-name format).

[--field=<field>]
: Instead of returning the whole ability, returns the value of a single field.

[--fields=<fields>]
: Limit the output to specific fields. Defaults to all fields.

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

## AVAILABLE FIELDS

These fields will be displayed by default:

* name
* label
* category
* description
* input_schema
* output_schema
* readonly
* destructive
* idempotent
* public
* show_in_rest

These fields are optionally available:

* meta

The `public` field reports the high-level client exposure flag as declared
by the ability. As of WordPress 7.1 it seeds the default for channel-specific
flags such as `show_in_rest`, which take precedence when set explicitly.
On earlier versions the flag is stored but has no effect, so `public` and
`show_in_rest` may disagree.

The `meta` field renders the raw metadata as JSON. It is the only way to
inspect channel-specific settings registered by plugins, such as `mcp`.

## EXAMPLES

    # Get details of a specific ability.
    $ wp ability get core/get-site-info
    +---------------+----------------------+
    | Field         | Value                |
    +---------------+----------------------+
    | name          | core/get-site-info   |
    | label         | Get Site Information |
    | category      | site                 |
    | description   | Returns site info... |
    | input_schema  | {"type":"object"}    |
    | output_schema | {"type":"object"}    |
    | readonly      | 1                    |
    | destructive   | 0                    |
    | idempotent    | 1                    |
    | public        | 1                    |
    | show_in_rest  | 1                    |
    +---------------+----------------------+

    # Inspect channel-specific settings that have no field of their own.
    $ wp ability get my-plugin/my-ability --field=meta
    {"annotations":{"readonly":true,"destructive":false,"idempotent":null},"mcp":{"public":false},"show_in_rest":true,"public":true}

    # Get ability as JSON.
    $ wp ability get core/get-site-info --format=json

    # Get only the description.
    $ wp ability get core/get-site-info --field=description
    Returns site information configured in WordPress.',
        'name' => 'get',
        'params' => array(
            array(
                'name' => 'name',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Instead of returning the whole ability, returns the value of a single field.',
                'name' => 'field',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Limit the output to specific fields. Defaults to all fields.',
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
        'shortdesc' => 'Gets details about a registered ability.',
        'synopsis' => '<name> [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'ability list' => array(
        'command' => 'ability list',
        'fields' => array(
            'default' => array(
                'name',
                'label',
                'category',
                'description',
            ),
            'optional' => array(
                'readonly',
                'destructive',
                'idempotent',
                'public',
                'show_in_rest',
            ),
        ),
        'hook' => 'after_wp_load',
        'longdesc' => '## OPTIONS

[--category=<slug>]
: Filter abilities by category slug.

[--namespace=<prefix>]
: Filter abilities by namespace prefix (e.g., \'core\' for \'core/*\' abilities).

[--public]
: Only list abilities flagged for client exposure. Pass --no-public to invert.

[--show-in-rest]
: Only list abilities exposed to the REST API. Pass --no-show-in-rest to invert.

[--field=<field>]
: Prints the value of a single field for each ability.

[--fields=<fields>]
: Limit the output to specific ability fields.

[--format=<format>]
: Render output in a particular format.
---
default: table
options:
  - table
  - csv
  - json
  - yaml
  - count
  - ids
---

## AVAILABLE FIELDS

These fields will be displayed by default for each ability:

* name
* label
* category
* description

These fields are optionally available:

* readonly
* destructive
* idempotent
* public
* show_in_rest

The `public` field reports the high-level client exposure flag as declared
by the ability. As of WordPress 7.1 it seeds the default for channel-specific
flags such as `show_in_rest`, which take precedence when set explicitly.
On earlier versions the flag is stored but has no effect, so `public` and
`show_in_rest` may disagree.

## EXAMPLES

    # List all abilities.
    $ wp ability list
    +---------------------------+----------------------+----------+------------------------------------------+
    | name                      | label                | category | description                              |
    +---------------------------+----------------------+----------+------------------------------------------+
    | core/get-site-info        | Get Site Information | site     | Returns site information configured i... |
    | core/get-user-info        | Get User Information | user     | Returns basic profile details for the... |
    +---------------------------+----------------------+----------+------------------------------------------+

    # List abilities in a specific category.
    $ wp ability list --category=site

    # List abilities by namespace.
    $ wp ability list --namespace=core

    # List abilities exposed to REST API.
    $ wp ability list --show-in-rest

    # List abilities meant to be available to clients.
    $ wp ability list --public

    # Find abilities that opt out of REST despite being public.
    $ wp ability list --public --no-show-in-rest

    # List abilities as JSON.
    $ wp ability list --format=json

    # List only ability names.
    $ wp ability list --field=name
    core/get-site-info
    core/get-user-info
    core/get-environment-info',
        'name' => 'list',
        'params' => array(
            array(
                'desc' => 'Filter abilities by category slug.',
                'name' => 'category',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter abilities by namespace prefix (e.g., \'core\' for \'core/*\' abilities).',
                'name' => 'namespace',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'public',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'name' => 'show-in-rest',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'desc' => 'Prints the value of a single field for each ability.',
                'name' => 'field',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Limit the output to specific ability fields.',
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
                    'count',
                    'ids',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Lists all registered abilities.',
        'synopsis' => '[--category=<slug>] [--namespace=<prefix>] [--public] [--show-in-rest] [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'ability run' => array(
        'command' => 'ability run',
        'fields' => null,
        'hook' => 'after_wp_load',
        'longdesc' => '## OPTIONS

<name>
: The ability name (namespace/ability-name format).

[--input=<json>]
: JSON string containing input data for the ability. Use \'-\' to read from stdin.

[--<field>=<value>]
: Individual input fields. Alternative to --input for simple inputs.

[--format=<format>]
: Render output in a particular format.
---
default: json
options:
  - json
  - yaml
  - var_export
---

## EXAMPLES

    # Execute an ability.
    $ wp ability run core/get-site-info --user=admin
    {
        "name": "Test Blog",
        "description": "Just another WordPress site",
        "url": "http://example.com",
        ...
    }

    # Execute an ability with JSON input (required for array values).
    $ wp ability run core/get-site-info --input=\'{"fields":["name","version"]}\' --user=admin
    {
        "name": "Test Blog",
        "version": "6.9"
    }

    # Execute an ability with simple string arguments.
    $ wp ability run my-plugin/greet --name=World

    # Execute and output as YAML.
    $ wp ability run core/get-site-info --format=yaml --user=admin
    name: Test Blog
    description: Just another WordPress site
    ...

    # Execute with input from stdin.
    $ echo \'{"fields":["name"]}\' | wp ability run core/get-site-info --input=- --user=admin',
        'name' => 'run',
        'params' => array(
            array(
                'name' => 'name',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'JSON string containing input data for the ability. Use \'-\' to read from stdin.',
                'name' => 'input',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => '',
                'optional' => true,
                'repeating' => false,
                'type' => 'generic',
            ),
            array(
                'default' => 'json',
                'desc' => 'Render output in a particular format.',
                'name' => 'format',
                'optional' => true,
                'options' => array(
                    'json',
                    'yaml',
                    'var_export',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Executes a registered ability.',
        'synopsis' => '<name> [--input=<json>] [--<field>=<value>] [--format=<format>]',
    ),
    'ability validate' => array(
        'command' => 'ability validate',
        'fields' => null,
        'hook' => 'after_wp_load',
        'longdesc' => 'Validates the input data without executing the ability.
Useful for testing input before execution.

## OPTIONS

<name>
: The ability name (namespace/ability-name format).

[--input=<json>]
: JSON string containing input data to validate.

[--<field>=<value>]
: Individual input fields to validate.

## EXAMPLES

    # Validate input for an ability (use JSON for array values).
    $ wp ability validate core/get-site-info --input=\'{"fields":["name","version"]}\'
    Success: Input is valid.

    # Validate simple string arguments.
    $ wp ability validate my-plugin/greet --name=World
    Success: Input is valid.

    # Validation failure shows error message.
    $ wp ability validate core/get-site-info --input=\'{"fields":"invalid"}\'
    Error: Ability "core/get-site-info" has invalid input. Reason: ...',
        'name' => 'validate',
        'params' => array(
            array(
                'name' => 'name',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'JSON string containing input data to validate.',
                'name' => 'input',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => '',
                'optional' => true,
                'repeating' => false,
                'type' => 'generic',
            ),
        ),
        'shortdesc' => 'Validates input against an ability\'s schema.',
        'synopsis' => '<name> [--input=<json>] [--<field>=<value>]',
    ),
);
