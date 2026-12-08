<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'font collection get' => array(
        'command' => 'font collection get',
        'fields' => array(
            'default' => array(
                'slug',
                'name',
                'description',
                'categories',
            ),
            'optional' => array(),
        ),
        'longdesc' => '## OPTIONS

<slug>
: Font collection slug.

[--field=<field>]
: Instead of returning the whole collection, returns the value of a single field.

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

These fields will be displayed by default for the specified collection:

* slug
* name
* description
* categories

## EXAMPLES

    # Get details of a specific collection
    $ wp font collection get google-fonts
    +-------+------------------+
    | Field | Value            |
    +-------+------------------+
    | slug  | google-fonts     |
    | name  | Google Fonts     |
    +-------+------------------+

    # Get the name field only
    $ wp font collection get google-fonts --field=name
    Google Fonts',
        'name' => 'get',
        'params' => array(
            array(
                'name' => 'slug',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Instead of returning the whole collection, returns the value of a single field.',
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
        'shortdesc' => 'Gets details about a registered font collection.',
        'synopsis' => '<slug> [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'font collection is-registered' => array(
        'command' => 'font collection is-registered',
        'fields' => null,
        'longdesc' => '## OPTIONS

<slug>
: Font collection slug.

## EXAMPLES

    # Bash script for checking if a font collection is registered, with fallback.

    if wp font collection is-registered google-fonts 2>/dev/null; then
        # Font collection is registered. Do something.
    else
        # Fallback if collection is not registered.
    fi',
        'name' => 'is-registered',
        'params' => array(
            array(
                'name' => 'slug',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
        ),
        'shortdesc' => 'Checks if a font collection is registered.',
        'synopsis' => '<slug>',
    ),
    'font collection list' => array(
        'command' => 'font collection list',
        'fields' => array(
            'default' => array(
                'slug',
                'name',
                'description',
                'categories',
            ),
            'optional' => array(),
        ),
        'longdesc' => '## OPTIONS

[--field=<field>]
: Prints the value of a single field for each collection.

[--fields=<fields>]
: Limit the output to specific collection fields.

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

These fields will be displayed by default for each collection:

* slug
* name
* description
* categories

## EXAMPLES

    # List all font collections
    $ wp font collection list
    +------------------+-------------------+
    | slug             | name              |
    +------------------+-------------------+
    | google-fonts     | Google Fonts      |
    +------------------+-------------------+

    # List collections in JSON format
    $ wp font collection list --format=json
    [{"slug":"google-fonts","name":"Google Fonts"}]',
        'name' => 'list',
        'params' => array(
            array(
                'desc' => 'Prints the value of a single field for each collection.',
                'name' => 'field',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Limit the output to specific collection fields.',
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
        'shortdesc' => 'Lists registered font collections.',
        'synopsis' => '[--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'font collection list-categories' => array(
        'command' => 'font collection list-categories',
        'fields' => array(
            'default' => array(
                'slug',
                'name',
            ),
            'optional' => array(),
        ),
        'longdesc' => '## OPTIONS

<slug>
: Font collection slug.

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
---

## AVAILABLE FIELDS

* slug
* name

## EXAMPLES

    # List all categories in a collection
    $ wp font collection list-categories google-fonts
    +-------------+--------------+
    | slug        | name         |
    +-------------+--------------+
    | sans-serif  | Sans Serif   |
    | display     | Display      |
    +-------------+--------------+',
        'name' => 'list-categories',
        'params' => array(
            array(
                'name' => 'slug',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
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
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Lists categories in a collection.',
        'synopsis' => '<slug> [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'font collection list-families' => array(
        'command' => 'font collection list-families',
        'fields' => array(
            'default' => array(
                'slug',
                'name',
                'fontFamily',
                'categories',
                'preview',
            ),
            'optional' => array(),
        ),
        'longdesc' => '## OPTIONS

<slug>
: Font collection slug.

[--category=<slug>]
: Filter by category slug.

[--field=<field>]
: Prints the value of a single field for each family.

[--fields=<fields>]
: Limit the output to specific family fields.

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

* slug
* name
* fontFamily
* categories
* preview

## EXAMPLES

    # List all font families in a collection
    $ wp font collection list-families google-fonts

    # List font families in a specific category
    $ wp font collection list-families google-fonts --category=sans-serif',
        'name' => 'list-families',
        'params' => array(
            array(
                'name' => 'slug',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Filter by category slug.',
                'name' => 'category',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Prints the value of a single field for each family.',
                'name' => 'field',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Limit the output to specific family fields.',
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
        'shortdesc' => 'Lists font families in a collection.',
        'synopsis' => '<slug> [--category=<slug>] [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'font face install' => array(
        'command' => 'font face install',
        'fields' => null,
        'longdesc' => 'Creates a new font face post with the specified settings.

## OPTIONS

<family-id>
: Font family ID.

--src=<src>
: Font face source URL or file path.

[--font-family=<family>]
: CSS font-family value.

[--font-style=<style>]
: CSS font-style value (e.g., normal, italic).
---
default: normal
---

[--font-weight=<weight>]
: CSS font-weight value (e.g., 400, 700).
---
default: 400
---

[--font-display=<display>]
: CSS font-display value.

[--porcelain]
: Output just the new font face ID.

## EXAMPLES

    # Install a font face
    $ wp font face install 42 --src="https://example.com/font.woff2" --font-weight=700 --font-style=normal
    Success: Created font face 43.

    # Install a font face with porcelain output
    $ wp font face install 42 --src="font.woff2" --porcelain
    44',
        'name' => 'install',
        'params' => array(
            array(
                'name' => 'family-id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Font face source URL or file path.',
                'name' => 'src',
                'optional' => false,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'CSS font-family value.',
                'name' => 'font-family',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => 'normal',
                'desc' => 'CSS font-style value (e.g., normal, italic).',
                'name' => 'font-style',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => 400,
                'desc' => 'CSS font-weight value (e.g., 400, 700).',
                'name' => 'font-weight',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'CSS font-display value.',
                'name' => 'font-display',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'porcelain',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
        ),
        'shortdesc' => 'Installs a font face.',
        'synopsis' => '<family-id> --src=<src> [--font-family=<family>] [--font-style=<style>] [--font-weight=<weight>] [--font-display=<display>] [--porcelain]',
    ),
    'font family install' => array(
        'command' => 'font family install',
        'fields' => null,
        'longdesc' => 'Retrieves a font family from a collection and creates the wp_font_family post
along with all associated font faces.

## OPTIONS

<collection>
: Font collection slug.

<family>
: Font family slug from the collection.

[--porcelain]
: Output just the new font family ID.

## EXAMPLES

    # Install a font family from a collection
    $ wp font family install google-fonts inter
    Success: Installed font family "Inter" (ID: 42) with 9 font faces.

    # Install and get the family ID
    $ wp font family install google-fonts roboto --porcelain
    43',
        'name' => 'install',
        'params' => array(
            array(
                'name' => 'collection',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'family',
                'optional' => false,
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
        'shortdesc' => 'Installs a font family from a collection.',
        'synopsis' => '<collection> <family> [--porcelain]',
    ),
);
