<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'block binding get' => array(
        'command' => 'block binding get',
        'fields' => array(
            'default' => array(
                'name',
                'label',
                'uses_context',
            ),
            'optional' => array(),
        ),
        'longdesc' => '## OPTIONS

<name>
: Binding source name (e.g., \'core/post-meta\').

[--field=<field>]
: Instead of returning the whole source, returns the value of a single field.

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

## EXAMPLES

    # Get details about the post-meta binding
    $ wp block binding get core/post-meta

    # Get as JSON
    $ wp block binding get core/post-meta --format=json',
        'name' => 'get',
        'params' => array(
            array(
                'name' => 'name',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Instead of returning the whole source, returns the value of a single field.',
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
        'shortdesc' => 'Gets details about a registered block binding source.',
        'synopsis' => '<name> [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'block binding list' => array(
        'command' => 'block binding list',
        'fields' => array(
            'default' => array(
                'name',
                'label',
            ),
            'optional' => array(
                'uses_context',
            ),
        ),
        'longdesc' => '## OPTIONS

[--field=<field>]
: Prints the value of a single field for each source.

[--fields=<fields>]
: Limit the output to specific source fields.

[--format=<format>]
: Render output in a particular format.
---
default: table
options:
  - table
  - csv
  - json
  - count
  - yaml
  - ids
---

## AVAILABLE FIELDS

These fields will be displayed by default for each source:

* name
* label

These fields are optionally available:

* uses_context

## EXAMPLES

    # List all binding sources
    $ wp block binding list

    # Get source names only
    $ wp block binding list --field=name

    # Export sources to JSON
    $ wp block binding list --format=json',
        'name' => 'list',
        'params' => array(
            array(
                'desc' => 'Prints the value of a single field for each source.',
                'name' => 'field',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Limit the output to specific source fields.',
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
                    'count',
                    'yaml',
                    'ids',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Lists registered block binding sources.',
        'synopsis' => '[--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'block pattern get' => array(
        'command' => 'block pattern get',
        'fields' => array(
            'default' => array(
                'name',
                'title',
                'description',
                'categories',
                'content',
                'keywords',
                'blockTypes',
                'postTypes',
                'templateTypes',
                'inserter',
                'viewportWidth',
            ),
            'optional' => array(),
        ),
        'longdesc' => '## OPTIONS

<name>
: Pattern name including namespace (e.g., \'core/query-standard-posts\').

[--field=<field>]
: Instead of returning the whole pattern, returns the value of a single field.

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

## EXAMPLES

    # Get a pattern\'s content
    $ wp block pattern get core/query-standard-posts --field=content

    # Get full pattern details as JSON
    $ wp block pattern get my-theme/hero --format=json',
        'name' => 'get',
        'params' => array(
            array(
                'name' => 'name',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Instead of returning the whole pattern, returns the value of a single field.',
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
        'shortdesc' => 'Gets details about a registered block pattern.',
        'synopsis' => '<name> [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'block pattern list' => array(
        'command' => 'block pattern list',
        'fields' => array(
            'default' => array(
                'name',
                'title',
                'description',
                'categories',
            ),
            'optional' => array(
                'content',
                'keywords',
                'blockTypes',
                'postTypes',
                'templateTypes',
                'inserter',
                'viewportWidth',
            ),
        ),
        'longdesc' => '## OPTIONS

[--category=<category>]
: Filter by pattern category.

[--search=<search>]
: Search patterns by title or keywords.

[--inserter]
: Only show patterns visible in the inserter.

[--field=<field>]
: Prints the value of a single field for each pattern.

[--fields=<fields>]
: Limit the output to specific pattern fields.

[--format=<format>]
: Render output in a particular format.
---
default: table
options:
  - table
  - csv
  - json
  - count
  - yaml
  - ids
---

## AVAILABLE FIELDS

These fields will be displayed by default for each pattern:

* name
* title
* description
* categories

These fields are optionally available:

* content
* keywords
* blockTypes
* postTypes
* templateTypes
* inserter
* viewportWidth

## EXAMPLES

    # List all registered patterns
    $ wp block pattern list

    # List patterns in the \'buttons\' category
    $ wp block pattern list --category=buttons

    # Search for hero patterns
    $ wp block pattern list --search=hero

    # Export all patterns to JSON
    $ wp block pattern list --format=json > patterns.json',
        'name' => 'list',
        'params' => array(
            array(
                'desc' => 'Filter by pattern category.',
                'name' => 'category',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Search patterns by title or keywords.',
                'name' => 'search',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'inserter',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'desc' => 'Prints the value of a single field for each pattern.',
                'name' => 'field',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Limit the output to specific pattern fields.',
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
                    'count',
                    'yaml',
                    'ids',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Lists registered block patterns.',
        'synopsis' => '[--category=<category>] [--search=<search>] [--inserter] [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'block pattern-category get' => array(
        'command' => 'block pattern-category get',
        'fields' => array(
            'default' => array(
                'name',
                'label',
                'description',
            ),
            'optional' => array(),
        ),
        'longdesc' => '## OPTIONS

<name>
: Category name (e.g., \'buttons\', \'columns\').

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

## EXAMPLES

    # Get details about the \'buttons\' category
    $ wp block pattern-category get buttons

    # Get as JSON
    $ wp block pattern-category get featured --format=json',
        'name' => 'get',
        'params' => array(
            array(
                'name' => 'name',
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
        'shortdesc' => 'Gets details about a registered block pattern category.',
        'synopsis' => '<name> [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'block pattern-category list' => array(
        'command' => 'block pattern-category list',
        'fields' => array(
            'default' => array(
                'name',
                'label',
                'description',
            ),
            'optional' => array(),
        ),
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
  - count
  - yaml
  - ids
---

## AVAILABLE FIELDS

These fields will be displayed by default for each category:

* name
* label
* description

## EXAMPLES

    # List all pattern categories
    $ wp block pattern-category list

    # Get category names only
    $ wp block pattern-category list --field=name

    # Export categories to JSON
    $ wp block pattern-category list --format=json',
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
                    'count',
                    'yaml',
                    'ids',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Lists registered block pattern categories.',
        'synopsis' => '[--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'block style get' => array(
        'command' => 'block style get',
        'fields' => array(
            'default' => array(
                'block_name',
                'name',
                'label',
                'is_default',
                'style_handle',
                'inline_style',
            ),
            'optional' => array(),
        ),
        'longdesc' => '## OPTIONS

<block>
: Block type name (e.g., \'core/button\').

<style>
: Style name (e.g., \'outline\').

[--field=<field>]
: Instead of returning the whole style, returns the value of a single field.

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

## EXAMPLES

    # Get the outline style for buttons
    $ wp block style get core/button outline

    # Get as JSON
    $ wp block style get core/button outline --format=json',
        'name' => 'get',
        'params' => array(
            array(
                'name' => 'block',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'style',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Instead of returning the whole style, returns the value of a single field.',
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
        'shortdesc' => 'Gets details about a registered block style.',
        'synopsis' => '<block> <style> [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'block style list' => array(
        'command' => 'block style list',
        'fields' => array(
            'default' => array(
                'block_name',
                'name',
                'label',
                'is_default',
            ),
            'optional' => array(
                'style_handle',
                'inline_style',
            ),
        ),
        'longdesc' => '## OPTIONS

[--block=<block>]
: Filter by block type name (e.g., \'core/button\').

[--field=<field>]
: Prints the value of a single field for each style.

[--fields=<fields>]
: Limit the output to specific style fields.

[--format=<format>]
: Render output in a particular format.
---
default: table
options:
  - table
  - csv
  - json
  - count
  - yaml
---

## AVAILABLE FIELDS

These fields will be displayed by default for each style:

* block_name
* name
* label
* is_default

These fields are optionally available:

* style_handle
* inline_style

## EXAMPLES

    # List all block styles
    $ wp block style list

    # List styles for the button block
    $ wp block style list --block=core/button

    # List all styles as JSON
    $ wp block style list --format=json',
        'name' => 'list',
        'params' => array(
            array(
                'desc' => 'Filter by block type name (e.g., \'core/button\').',
                'name' => 'block',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Prints the value of a single field for each style.',
                'name' => 'field',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Limit the output to specific style fields.',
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
                    'count',
                    'yaml',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Lists registered block styles.',
        'synopsis' => '[--block=<block>] [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'block synced-pattern create' => array(
        'command' => 'block synced-pattern create',
        'fields' => null,
        'longdesc' => '## OPTIONS

[--title=<title>]
: The pattern title.

[--slug=<slug>]
: The pattern slug. Default: sanitized title.

[--content=<content>]
: The block content.

[--sync-status=<status>]
: Sync status.
---
default: synced
options:
  - synced
  - unsynced
---

[--status=<status>]
: Post status.
---
default: publish
---

[<file>]
: Read content from file. Pass \'-\' for STDIN.

[--porcelain]
: Output only the new pattern ID.

## EXAMPLES

    # Create a synced pattern from content
    $ wp block synced-pattern create --title="My Hero" --content=\'<!-- wp:paragraph --><p>Hello</p><!-- /wp:paragraph -->\'

    # Create from file
    $ wp block synced-pattern create --title="Header" header.html

    # Create an unsynced pattern
    $ wp block synced-pattern create --title="Footer" --sync-status=unsynced footer.html

    # Create from STDIN
    $ cat content.html | wp block synced-pattern create --title="From STDIN" -',
        'name' => 'create',
        'params' => array(
            array(
                'desc' => 'The pattern title.',
                'name' => 'title',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The pattern slug. Default: sanitized title.',
                'name' => 'slug',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The block content.',
                'name' => 'content',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => 'synced',
                'desc' => 'Sync status.',
                'name' => 'sync-status',
                'optional' => true,
                'options' => array(
                    'synced',
                    'unsynced',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => 'publish',
                'desc' => 'Post status.',
                'name' => 'status',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'file',
                'optional' => true,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'porcelain',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
        ),
        'shortdesc' => 'Creates a synced pattern.',
        'synopsis' => '[--title=<title>] [--slug=<slug>] [--content=<content>] [--sync-status=<status>] [--status=<status>] [<file>] [--porcelain]',
    ),
    'block synced-pattern delete' => array(
        'command' => 'block synced-pattern delete',
        'fields' => null,
        'longdesc' => '## OPTIONS

<id>...
: One or more synced pattern IDs.

[--force]
: Skip trash and permanently delete.

## EXAMPLES

    # Delete a synced pattern (to trash)
    $ wp block synced-pattern delete 123

    # Permanently delete
    $ wp block synced-pattern delete 123 --force

    # Delete multiple
    $ wp block synced-pattern delete 123 456 789',
        'name' => 'delete',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => true,
                'type' => 'positional',
            ),
            array(
                'name' => 'force',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
        ),
        'shortdesc' => 'Deletes one or more synced patterns.',
        'synopsis' => '<id>... [--force]',
    ),
    'block synced-pattern get' => array(
        'command' => 'block synced-pattern get',
        'fields' => array(
            'default' => array(
                'ID',
                'post_title',
                'post_name',
                'sync_status',
                'post_date',
                'post_content',
                'post_status',
                'post_author',
            ),
            'optional' => array(),
        ),
        'longdesc' => '## OPTIONS

<id>
: The synced pattern ID.

[--field=<field>]
: Instead of returning the whole pattern, returns the value of a single field.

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

## EXAMPLES

    # Get a synced pattern
    $ wp block synced-pattern get 123

    # Get pattern content only
    $ wp block synced-pattern get 123 --field=post_content',
        'name' => 'get',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Instead of returning the whole pattern, returns the value of a single field.',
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
        'shortdesc' => 'Gets details about a synced pattern.',
        'synopsis' => '<id> [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'block synced-pattern list' => array(
        'command' => 'block synced-pattern list',
        'fields' => array(
            'default' => array(
                'ID',
                'post_title',
                'post_name',
                'sync_status',
                'post_date',
            ),
            'optional' => array(
                'post_content',
                'post_status',
                'post_author',
            ),
        ),
        'longdesc' => '## OPTIONS

[--sync-status=<status>]
: Filter by sync status.
---
default: all
options:
  - synced
  - unsynced
  - all
---

[--search=<search>]
: Search by title.

[--field=<field>]
: Prints the value of a single field for each pattern.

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
  - count
  - yaml
  - ids
---

## AVAILABLE FIELDS

These fields will be displayed by default for each pattern:

* ID
* post_title
* post_name
* sync_status
* post_date

These fields are optionally available:

* post_content
* post_status
* post_author

## EXAMPLES

    # List all synced patterns
    $ wp block synced-pattern list --sync-status=synced

    # Search for patterns by title
    $ wp block synced-pattern list --search=hero

    # Export all synced patterns to JSON
    $ wp block synced-pattern list --format=json > synced-patterns.json',
        'name' => 'list',
        'params' => array(
            array(
                'default' => 'all',
                'desc' => 'Filter by sync status.',
                'name' => 'sync-status',
                'optional' => true,
                'options' => array(
                    'synced',
                    'unsynced',
                    'all',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Search by title.',
                'name' => 'search',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Prints the value of a single field for each pattern.',
                'name' => 'field',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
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
                    'count',
                    'yaml',
                    'ids',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Lists synced patterns.',
        'synopsis' => '[--sync-status=<status>] [--search=<search>] [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'block synced-pattern update' => array(
        'command' => 'block synced-pattern update',
        'fields' => null,
        'longdesc' => '## OPTIONS

<id>
: The synced pattern ID.

[--title=<title>]
: The pattern title.

[--content=<content>]
: The block content.

[--sync-status=<status>]
: Sync status.
---
options:
  - synced
  - unsynced
---

[<file>]
: Read content from file. Pass \'-\' for STDIN.

## EXAMPLES

    # Update pattern title
    $ wp block synced-pattern update 123 --title="Updated Hero"

    # Update content from file
    $ wp block synced-pattern update 123 updated-content.html

    # Change sync status
    $ wp block synced-pattern update 123 --sync-status=unsynced',
        'name' => 'update',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'The pattern title.',
                'name' => 'title',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The block content.',
                'name' => 'content',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Sync status.',
                'name' => 'sync-status',
                'optional' => true,
                'options' => array(
                    'synced',
                    'unsynced',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'file',
                'optional' => true,
                'repeating' => false,
                'type' => 'positional',
            ),
        ),
        'shortdesc' => 'Updates a synced pattern.',
        'synopsis' => '<id> [--title=<title>] [--content=<content>] [--sync-status=<status>] [<file>]',
    ),
    'block template export' => array(
        'command' => 'block template export',
        'fields' => null,
        'longdesc' => '## OPTIONS

<id>
: Template ID to export.

[--type=<type>]
: Template type.
---
default: wp_template
options:
  - wp_template
  - wp_template_part
---

[--file=<file>]
: File path to export to. Parent directories will be created if needed.

[--dir=<directory>]
: Directory to export to. Defaults to current directory. Creates directory if needed.

[--stdout]
: Output to stdout instead of file.

## EXAMPLES

    # Export template to file
    $ wp block template export twentytwentyfour//single

    # Export to stdout
    $ wp block template export twentytwentyfour//single --stdout

    # Export to specific directory
    $ wp block template export twentytwentyfour//single --dir=./templates/

    # Export to specific file path
    $ wp block template export twentytwentyfour//single --file=exports/templates/single.html',
        'name' => 'export',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'default' => 'wp_template',
                'desc' => 'Template type.',
                'name' => 'type',
                'optional' => true,
                'options' => array(
                    'wp_template',
                    'wp_template_part',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'File path to export to. Parent directories will be created if needed.',
                'name' => 'file',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Directory to export to. Defaults to current directory. Creates directory if needed.',
                'name' => 'dir',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'stdout',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
        ),
        'shortdesc' => 'Exports a block template to a file.',
        'synopsis' => '<id> [--type=<type>] [--file=<file>] [--dir=<directory>] [--stdout]',
    ),
    'block template get' => array(
        'command' => 'block template get',
        'fields' => array(
            'default' => array(
                'id',
                'slug',
                'title',
                'source',
                'type',
                'theme',
                'description',
                'status',
                'origin',
                'is_custom',
                'has_theme_file',
                'author',
                'area',
                'content',
            ),
            'optional' => array(),
        ),
        'longdesc' => '## OPTIONS

<id>
: Template ID in format \'theme//slug\' (e.g., \'twentytwentyfour//single\').

[--type=<type>]
: Template type.
---
default: wp_template
options:
  - wp_template
  - wp_template_part
---

[--field=<field>]
: Instead of returning the whole template, returns the value of a single field.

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

## EXAMPLES

    # Get the single post template
    $ wp block template get twentytwentyfour//single

    # Get template content only
    $ wp block template get twentytwentyfour//single --field=content

    # Get as JSON
    $ wp block template get twentytwentyfour//single --format=json',
        'name' => 'get',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'default' => 'wp_template',
                'desc' => 'Template type.',
                'name' => 'type',
                'optional' => true,
                'options' => array(
                    'wp_template',
                    'wp_template_part',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Instead of returning the whole template, returns the value of a single field.',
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
        'shortdesc' => 'Gets details about a block template.',
        'synopsis' => '<id> [--type=<type>] [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'block template list' => array(
        'command' => 'block template list',
        'fields' => array(
            'default' => array(
                'id',
                'slug',
                'title',
                'source',
                'type',
            ),
            'optional' => array(
                'theme',
                'description',
                'status',
                'origin',
                'is_custom',
                'has_theme_file',
                'author',
                'area',
                'content',
            ),
        ),
        'longdesc' => '## OPTIONS

[--type=<type>]
: Template type.
---
default: wp_template
options:
  - wp_template
  - wp_template_part
---

[--slug=<slug>]
: Filter by template slug(s). Accepts a single slug or comma-separated list.

[--area=<area>]
: For template parts, filter by area (header, footer, sidebar, uncategorized).

[--post-type=<post-type>]
: Filter templates by post type they apply to.

[--source=<source>]
: Filter by source (theme, plugin, custom).

[--field=<field>]
: Prints the value of a single field for each template.

[--fields=<fields>]
: Limit the output to specific template fields.

[--format=<format>]
: Render output in a particular format.
---
default: table
options:
  - table
  - csv
  - json
  - count
  - yaml
  - ids
---

## AVAILABLE FIELDS

These fields will be displayed by default for each template:

* id
* slug
* title
* source
* type

These fields are optionally available:

* theme
* description
* status
* origin
* is_custom
* has_theme_file
* author
* area (template parts only)
* content

## EXAMPLES

    # List all templates
    $ wp block template list

    # List template parts for the header area
    $ wp block template list --type=wp_template_part --area=header

    # List templates from the theme
    $ wp block template list --source=theme

    # List specific templates by slug
    $ wp block template list --slug=single,archive

    # List templates for a specific post type
    $ wp block template list --post-type=page

    # Export templates as JSON
    $ wp block template list --format=json',
        'name' => 'list',
        'params' => array(
            array(
                'default' => 'wp_template',
                'desc' => 'Template type.',
                'name' => 'type',
                'optional' => true,
                'options' => array(
                    'wp_template',
                    'wp_template_part',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by template slug(s). Accepts a single slug or comma-separated list.',
                'name' => 'slug',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'For template parts, filter by area (header, footer, sidebar, uncategorized).',
                'name' => 'area',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter templates by post type they apply to.',
                'name' => 'post-type',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by source (theme, plugin, custom).',
                'name' => 'source',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Prints the value of a single field for each template.',
                'name' => 'field',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Limit the output to specific template fields.',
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
                    'count',
                    'yaml',
                    'ids',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Lists block templates or template parts.',
        'synopsis' => '[--type=<type>] [--slug=<slug>] [--area=<area>] [--post-type=<post-type>] [--source=<source>] [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'block type exists' => array(
        'command' => 'block type exists',
        'fields' => null,
        'longdesc' => 'Exits with return code 0 if the block type exists, 1 if it does not.

## OPTIONS

<name>
: The block type name, including namespace.

## EXAMPLES

    # Check if a block type exists.
    $ wp block type exists core/paragraph
    Success: Block type \'core/paragraph\' is registered.

    # Check for a non-existent block type.
    $ wp block type exists core/nonexistent
    $ echo $?
    1',
        'name' => 'exists',
        'params' => array(
            array(
                'name' => 'name',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
        ),
        'shortdesc' => 'Checks whether a block type is registered.',
        'synopsis' => '<name>',
    ),
    'block type get' => array(
        'command' => 'block type get',
        'fields' => array(
            'default' => array(
                'name',
                'title',
                'description',
                'category',
                'is_dynamic',
                'icon',
                'keywords',
                'parent',
                'ancestor',
                'supports',
                'attributes',
                'provides_context',
                'uses_context',
                'block_hooks',
                'api_version',
            ),
            'optional' => array(),
        ),
        'longdesc' => '## OPTIONS

<name>
: Block type name (e.g., \'core/paragraph\').

[--field=<field>]
: Instead of returning the whole block type, returns the value of a single field.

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

## EXAMPLES

    # Get details about the paragraph block
    $ wp block type get core/paragraph

    # Get the supports field as JSON
    $ wp block type get core/paragraph --field=supports --format=json

    # Get specific fields
    $ wp block type get core/image --fields=name,title,supports --format=json',
        'name' => 'get',
        'params' => array(
            array(
                'name' => 'name',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Instead of returning the whole block type, returns the value of a single field.',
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
        'shortdesc' => 'Gets details about a registered block type.',
        'synopsis' => '<name> [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'block type list' => array(
        'command' => 'block type list',
        'fields' => array(
            'default' => array(
                'name',
                'title',
                'description',
                'category',
                'is_dynamic',
            ),
            'optional' => array(
                'icon',
                'keywords',
                'parent',
                'ancestor',
                'supports',
                'attributes',
                'provides_context',
                'uses_context',
                'block_hooks',
                'editor_script_handles',
                'script_handles',
                'view_script_handles',
                'editor_style_handles',
                'style_handles',
                'view_style_handles',
                'api_version',
            ),
        ),
        'longdesc' => '## OPTIONS

[--namespace=<namespace>]
: Filter by block namespace (e.g., \'core\', \'my-plugin\').

[--dynamic]
: Only show dynamic blocks (blocks with render_callback).

[--static]
: Only show static blocks (blocks without render_callback).

[--field=<field>]
: Prints the value of a single field for each block type.

[--fields=<fields>]
: Limit the output to specific block type fields.

[--format=<format>]
: Render output in a particular format.
---
default: table
options:
  - table
  - csv
  - json
  - count
  - yaml
  - ids
---

## AVAILABLE FIELDS

These fields will be displayed by default for each block type:

* name
* title
* description
* category
* is_dynamic

These fields are optionally available:

* icon
* keywords
* parent
* ancestor
* supports
* attributes
* provides_context
* uses_context
* block_hooks
* editor_script_handles
* script_handles
* view_script_handles
* editor_style_handles
* style_handles
* view_style_handles
* api_version

## EXAMPLES

    # List all registered block types
    $ wp block type list

    # List all core blocks
    $ wp block type list --namespace=core --fields=name,title,category

    # List only dynamic blocks
    $ wp block type list --dynamic --format=json

    # Get count of registered block types
    $ wp block type list --format=count',
        'name' => 'list',
        'params' => array(
            array(
                'desc' => 'Filter by block namespace (e.g., \'core\', \'my-plugin\').',
                'name' => 'namespace',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'dynamic',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'name' => 'static',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'desc' => 'Prints the value of a single field for each block type.',
                'name' => 'field',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Limit the output to specific block type fields.',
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
                    'count',
                    'yaml',
                    'ids',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Lists registered block types.',
        'synopsis' => '[--namespace=<namespace>] [--dynamic] [--static] [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
);
