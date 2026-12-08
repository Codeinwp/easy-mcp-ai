<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'post block clone' => array(
        'command' => 'post block clone',
        'fields' => null,
        'longdesc' => 'Duplicates an existing block and inserts it at a specified position.

## OPTIONS

<id>
: The ID of the post.

<source-index>
: Index of the block to clone (0-indexed).

[--position=<position>]
: Where to insert the cloned block. Accepts \'after\', \'before\', \'start\', \'end\', or a numeric index.
---
default: after
---

[--porcelain]
: Output just the new block index.

## EXAMPLES

    # Clone a block and insert immediately after it (default).
    $ wp post block clone 123 2
    Success: Cloned block to index 3 in post 123.

    # Clone the first block and insert immediately before it.
    $ wp post block clone 123 0 --position=before
    Success: Cloned block to index 0 in post 123.

    # Clone a block and insert at the end of the post.
    $ wp post block clone 123 0 --position=end
    Success: Cloned block to index 5 in post 123.

    # Clone a block and insert at the start of the post.
    $ wp post block clone 123 3 --position=start
    Success: Cloned block to index 0 in post 123.

    # Clone and get just the new block index for scripting.
    $ wp post block clone 123 1 --porcelain
    2

    # Duplicate the hero section (first block) at the end for a footer.
    $ wp post block clone 123 0 --position=end
    Success: Cloned block to index 10 in post 123.',
        'name' => 'clone',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'source-index',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'default' => 'after',
                'desc' => 'Where to insert the cloned block. Accepts \'after\', \'before\', \'start\', \'end\', or a numeric index.',
                'name' => 'position',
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
        'shortdesc' => 'Clones a block within a post.',
        'synopsis' => '<id> <source-index> [--position=<position>] [--porcelain]',
    ),
    'post block count' => array(
        'command' => 'post block count',
        'fields' => null,
        'longdesc' => 'Analyzes block usage across posts for site-wide reporting.

## OPTIONS

[<id>...]
: Optional post IDs. If not specified, queries all posts.

[--block=<block-name>]
: Only count specific block type.

[--post-type=<type>]
: Limit to specific post type(s). Comma-separated.
---
default: post,page
---

[--post-status=<status>]
: Post status to include.
---
default: publish
---

[--format=<format>]
: Output format.
---
default: table
options:
  - table
  - json
  - csv
  - yaml
  - count
---

## EXAMPLES

    # Count all blocks across published posts and pages.
    $ wp post block count
    +------------------+-------+-------+
    | blockName        | count | posts |
    +------------------+-------+-------+
    | core/paragraph   | 1542  | 234   |
    | core/heading     | 523   | 198   |
    | core/image       | 312   | 156   |
    +------------------+-------+-------+

    # Count blocks in specific posts only.
    $ wp post block count 123 456 789
    +------------------+-------+-------+
    | blockName        | count | posts |
    +------------------+-------+-------+
    | core/paragraph   | 8     | 3     |
    | core/heading     | 3     | 2     |
    +------------------+-------+-------+

    # Count only paragraph blocks across the site.
    $ wp post block count --block=core/paragraph --format=count
    1542

    # Count blocks in a custom post type.
    $ wp post block count --post-type=product

    # Count blocks in multiple post types.
    $ wp post block count --post-type=post,page,product

    # Count blocks including drafts.
    $ wp post block count --post-status=draft

    # Get count as JSON for further processing.
    $ wp post block count --format=json
    [{"blockName":"core/paragraph","count":1542,"posts":234}]

    # Get total number of unique block types used.
    $ wp post block count --format=count
    15',
        'name' => 'count',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => true,
                'repeating' => true,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Only count specific block type.',
                'name' => 'block',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => 'post,page',
                'desc' => 'Limit to specific post type(s). Comma-separated.',
                'name' => 'post-type',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => 'publish',
                'desc' => 'Post status to include.',
                'name' => 'post-status',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => 'table',
                'desc' => 'Output format.',
                'name' => 'format',
                'optional' => true,
                'options' => array(
                    'table',
                    'json',
                    'csv',
                    'yaml',
                    'count',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Counts blocks across multiple posts.',
        'synopsis' => '[<id>...] [--block=<block-name>] [--post-type=<type>] [--post-status=<status>] [--format=<format>]',
    ),
    'post block export' => array(
        'command' => 'post block export',
        'fields' => null,
        'longdesc' => 'Exports blocks from a post to a file for backup or migration.

## OPTIONS

<id>
: The ID of the post to export blocks from.

[--file=<file>]
: Output file path. If not specified, outputs to STDOUT.

[--format=<format>]
: Export format.
---
default: json
options:
  - json
  - yaml
  - html
---

[--raw]
: Include innerHTML in JSON/YAML output.

## EXAMPLES

    # Export blocks to a JSON file for backup.
    $ wp post block export 123 --file=blocks.json
    Success: Exported 5 blocks to blocks.json

    # Export blocks to STDOUT as JSON.
    $ wp post block export 123
    {
        "version": "1.0",
        "generator": "wp-cli/entity-command",
        "post_id": 123,
        "exported_at": "2024-12-10T12:00:00+00:00",
        "blocks": [...]
    }

    # Export as YAML format.
    $ wp post block export 123 --format=yaml
    version: "1.0"
    generator: wp-cli/entity-command
    blocks:
      - blockName: core/paragraph
        attrs: []

    # Export rendered HTML (final output, not block structure).
    $ wp post block export 123 --format=html --file=content.html
    Success: Exported 5 blocks to content.html

    # Export with raw innerHTML included for complete backup.
    $ wp post block export 123 --raw --file=blocks-full.json
    Success: Exported 5 blocks to blocks-full.json

    # Pipe export to another command.
    $ wp post block export 123 | jq \'.blocks[].blockName\'',
        'name' => 'export',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Output file path. If not specified, outputs to STDOUT.',
                'name' => 'file',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => 'json',
                'desc' => 'Export format.',
                'name' => 'format',
                'optional' => true,
                'options' => array(
                    'json',
                    'yaml',
                    'html',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'raw',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
        ),
        'shortdesc' => 'Exports block content to a file.',
        'synopsis' => '<id> [--file=<file>] [--format=<format>] [--raw]',
    ),
    'post block extract' => array(
        'command' => 'post block extract',
        'fields' => null,
        'longdesc' => 'Extracts specific attribute values or content from blocks for scripting.

## OPTIONS

<id>
: The ID of the post.

[--block=<block-name>]
: Filter by block type.

[--index=<index>]
: Get from specific block index.

[--attr=<attr>]
: Extract specific attribute value.

[--content]
: Extract innerHTML content.

[--format=<format>]
: Output format.
---
default: json
options:
  - json
  - yaml
  - csv
  - ids
---

## EXAMPLES

    # Extract all image IDs from the post (one per line).
    $ wp post block extract 123 --block=core/image --attr=id --format=ids
    456
    789
    1024

    # Extract all image URLs as JSON array.
    $ wp post block extract 123 --block=core/image --attr=url --format=json
    ["https://example.com/img1.jpg","https://example.com/img2.jpg"]

    # Extract text content from all headings.
    $ wp post block extract 123 --block=core/heading --content --format=ids
    Introduction
    Getting Started
    Conclusion

    # Get the heading level from the first block.
    $ wp post block extract 123 --index=0 --attr=level --format=ids
    2

    # Extract all heading levels as CSV.
    $ wp post block extract 123 --block=core/heading --attr=level --format=csv
    2,3,3,2

    # Extract paragraph content as YAML.
    $ wp post block extract 123 --block=core/paragraph --content --format=yaml
    - "First paragraph text"
    - "Second paragraph text"

    # Get all button URLs for link checking.
    $ wp post block extract 123 --block=core/button --attr=url --format=ids
    https://example.com/signup
    https://example.com/learn-more

    # Extract cover block image IDs for media audit.
    $ wp post block extract 123 --block=core/cover --attr=id --format=json',
        'name' => 'extract',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Filter by block type.',
                'name' => 'block',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Get from specific block index.',
                'name' => 'index',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Extract specific attribute value.',
                'name' => 'attr',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'content',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'default' => 'json',
                'desc' => 'Output format.',
                'name' => 'format',
                'optional' => true,
                'options' => array(
                    'json',
                    'yaml',
                    'csv',
                    'ids',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Extracts data from blocks.',
        'synopsis' => '<id> [--block=<block-name>] [--index=<index>] [--attr=<attr>] [--content] [--format=<format>]',
    ),
    'post block get' => array(
        'command' => 'post block get',
        'fields' => null,
        'longdesc' => 'Retrieves the full structure of a block at the specified position.

## OPTIONS

<id>
: The ID of the post.

<index>
: The block index (0-indexed).

[--raw]
: Include innerHTML in output.

[--format=<format>]
: Render output in a particular format.
---
default: json
options:
  - json
  - yaml
---

## EXAMPLES

    # Get the first block in a post.
    $ wp post block get 123 0
    {
        "blockName": "core/paragraph",
        "attrs": {},
        "innerBlocks": []
    }

    # Get the third block (index 2) with attributes.
    $ wp post block get 123 2
    {
        "blockName": "core/heading",
        "attrs": {
            "level": 2
        },
        "innerBlocks": []
    }

    # Get block as YAML format.
    $ wp post block get 123 1 --format=yaml
    blockName: core/image
    attrs:
      id: 456
      sizeSlug: large
    innerBlocks: []

    # Get block with raw HTML content included.
    $ wp post block get 123 0 --raw
    {
        "blockName": "core/paragraph",
        "attrs": {},
        "innerBlocks": [],
        "innerHTML": "<p>Hello World</p>",
        "innerContent": ["<p>Hello World</p>"]
    }',
        'name' => 'get',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'index',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'raw',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'default' => 'json',
                'desc' => 'Render output in a particular format.',
                'name' => 'format',
                'optional' => true,
                'options' => array(
                    'json',
                    'yaml',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Gets a single block by index.',
        'synopsis' => '<id> <index> [--raw] [--format=<format>]',
    ),
    'post block import' => array(
        'command' => 'post block import',
        'fields' => null,
        'longdesc' => 'Imports blocks from a JSON or YAML file into a post\'s content.

## OPTIONS

<id>
: The ID of the post to import blocks into.

[--file=<file>]
: Input file path. If not specified, reads from STDIN.

[--position=<position>]
: Where to insert imported blocks. Accepts \'start\', \'end\', or a numeric index.
---
default: end
---

[--replace]
: Replace all existing blocks instead of appending.

[--porcelain]
: Output just the number of blocks imported.

## EXAMPLES

    # Import blocks from a JSON file, append to end of post.
    $ wp post block import 123 --file=blocks.json
    Success: Imported 5 blocks into post 123.

    # Import blocks at the beginning of the post.
    $ wp post block import 123 --file=blocks.json --position=start
    Success: Imported 5 blocks into post 123.

    # Replace all existing content with imported blocks.
    $ wp post block import 123 --file=blocks.json --replace
    Success: Imported 5 blocks into post 123.

    # Import from STDIN (piped from another command).
    $ cat blocks.json | wp post block import 123
    Success: Imported 5 blocks into post 123.

    # Copy blocks from one post to another.
    $ wp post block export 123 | wp post block import 456
    Success: Imported 5 blocks into post 456.

    # Import YAML format.
    $ wp post block import 123 --file=blocks.yaml
    Success: Imported 3 blocks into post 123.

    # Get just the count of imported blocks for scripting.
    $ wp post block import 123 --file=blocks.json --porcelain
    5',
        'name' => 'import',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Input file path. If not specified, reads from STDIN.',
                'name' => 'file',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => 'end',
                'desc' => 'Where to insert imported blocks. Accepts \'start\', \'end\', or a numeric index.',
                'name' => 'position',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'replace',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'name' => 'porcelain',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
        ),
        'shortdesc' => 'Imports blocks from a file into a post.',
        'synopsis' => '<id> [--file=<file>] [--position=<position>] [--replace] [--porcelain]',
    ),
    'post block insert' => array(
        'command' => 'post block insert',
        'fields' => null,
        'longdesc' => 'Adds a new block to the post content. By default, the block is
appended to the end of the post.

## OPTIONS

<id>
: The ID of the post to modify.

<block-name>
: The block type name (e.g., \'core/paragraph\').

[--content=<content>]
: The inner content/HTML for the block.

[--attrs=<attrs>]
: Block attributes as JSON.

[--position=<position>]
: Position to insert the block (0-indexed). Use \'start\' or \'end\'.
---
default: end
---

[--porcelain]
: Output just the post ID.

## EXAMPLES

    # Insert a paragraph block at the end of the post.
    $ wp post block insert 123 core/paragraph --content="Hello World"
    Success: Inserted block into post 123.

    # Insert a level-2 heading at the start.
    $ wp post block insert 123 core/heading --content="My Title" --attrs=\'{"level":2}\' --position=start
    Success: Inserted block into post 123.

    # Insert an image block at position 2.
    $ wp post block insert 123 core/image --attrs=\'{"id":456,"url":"https://example.com/image.jpg"}\' --position=2

    # Insert a separator block.
    $ wp post block insert 123 core/separator',
        'name' => 'insert',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'block-name',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'The inner content/HTML for the block.',
                'name' => 'content',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Block attributes as JSON.',
                'name' => 'attrs',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => 'end',
                'desc' => 'Position to insert the block (0-indexed). Use \'start\' or \'end\'.',
                'name' => 'position',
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
        'shortdesc' => 'Inserts a block into a post at a specified position.',
        'synopsis' => '<id> <block-name> [--content=<content>] [--attrs=<attrs>] [--position=<position>] [--porcelain]',
    ),
    'post block list' => array(
        'command' => 'post block list',
        'fields' => null,
        'longdesc' => 'Displays a summary of block types used in the post and how many
times each block type appears.

## OPTIONS

<id>
: The ID of the post to analyze.

[--nested]
: Include nested/inner blocks in the list.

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

## EXAMPLES

    # List blocks with counts.
    $ wp post block list 123
    +------------------+-------+
    | blockName        | count |
    +------------------+-------+
    | core/paragraph   | 5     |
    | core/heading     | 2     |
    | core/image       | 1     |
    +------------------+-------+

    # List blocks as JSON.
    $ wp post block list 123 --format=json
    [{"blockName":"core/paragraph","count":5}]

    # Include nested blocks (e.g., blocks inside columns or groups).
    $ wp post block list 123 --nested

    # Get the number of unique block types.
    $ wp post block list 123 --format=count
    3',
        'name' => 'list',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'nested',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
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
        'shortdesc' => 'Lists blocks in a post with counts.',
        'synopsis' => '<id> [--nested] [--format=<format>]',
    ),
    'post block move' => array(
        'command' => 'post block move',
        'fields' => null,
        'longdesc' => 'Reorders blocks within the post by moving a block from one index to another.

## OPTIONS

<id>
: The ID of the post.

<from-index>
: Current block index (0-indexed).

<to-index>
: Target position index (0-indexed).

[--porcelain]
: Output just the post ID.

## EXAMPLES

    # Move the first block to the third position.
    $ wp post block move 123 0 2
    Success: Moved block from index 0 to index 2 in post 123.

    # Move the last block (index 4) to the beginning.
    $ wp post block move 123 4 0
    Success: Moved block from index 4 to index 0 in post 123.

    # Move a heading block from position 3 to position 1.
    $ wp post block move 123 3 1
    Success: Moved block from index 3 to index 1 in post 123.

    # Move block and get post ID for scripting.
    $ wp post block move 123 2 0 --porcelain
    123',
        'name' => 'move',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'from-index',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'to-index',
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
        'shortdesc' => 'Moves a block from one position to another.',
        'synopsis' => '<id> <from-index> <to-index> [--porcelain]',
    ),
    'post block parse' => array(
        'command' => 'post block parse',
        'fields' => null,
        'longdesc' => 'Outputs the parsed block structure as JSON or YAML. By default,
innerHTML is stripped from the output for readability.

## OPTIONS

<id>
: The ID of the post to parse.

[--raw]
: Include raw innerHTML in output.

[--format=<format>]
: Render output in a particular format.
---
default: json
options:
  - json
  - yaml
---

## EXAMPLES

    # Parse blocks to JSON.
    $ wp post block parse 123
    [
        {
            "blockName": "core/paragraph",
            "attrs": {}
        }
    ]

    # Parse blocks to YAML format.
    $ wp post block parse 123 --format=yaml
    -
      blockName: core/paragraph
      attrs: {  }

    # Parse blocks including raw HTML content.
    $ wp post block parse 123 --raw',
        'name' => 'parse',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'raw',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'default' => 'json',
                'desc' => 'Render output in a particular format.',
                'name' => 'format',
                'optional' => true,
                'options' => array(
                    'json',
                    'yaml',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Parses and displays the block structure of a post.',
        'synopsis' => '<id> [--raw] [--format=<format>]',
    ),
    'post block remove' => array(
        'command' => 'post block remove',
        'fields' => null,
        'longdesc' => 'Removes one or more blocks from the post content. Blocks can be
removed by their type name or by their position index.

## OPTIONS

<id>
: The ID of the post to modify.

[<block-name>]
: The block type name to remove (e.g., \'core/paragraph\').

[--index=<index>]
: Remove block at specific index (0-indexed). Can be comma-separated for multiple indices.

[--all]
: Remove all blocks of the specified type.

[--porcelain]
: Output just the number of blocks removed.

## EXAMPLES

    # Remove the first block (index 0).
    $ wp post block remove 123 --index=0
    Success: Removed 1 block from post 123.

    # Remove the first paragraph block found.
    $ wp post block remove 123 core/paragraph
    Success: Removed 1 block from post 123.

    # Remove all paragraph blocks.
    $ wp post block remove 123 core/paragraph --all
    Success: Removed 5 blocks from post 123.

    # Remove blocks at multiple indices.
    $ wp post block remove 123 --index=0,2,4
    Success: Removed 3 blocks from post 123.

    # Remove all image blocks and get count.
    $ wp post block remove 123 core/image --all --porcelain
    2',
        'name' => 'remove',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'block-name',
                'optional' => true,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Remove block at specific index (0-indexed). Can be comma-separated for multiple indices.',
                'name' => 'index',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'all',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'name' => 'porcelain',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
        ),
        'shortdesc' => 'Removes blocks from a post by name or index.',
        'synopsis' => '<id> [<block-name>] [--index=<index>] [--all] [--porcelain]',
    ),
    'post block render' => array(
        'command' => 'post block render',
        'fields' => null,
        'longdesc' => 'Outputs the rendered HTML of blocks in a post. This uses WordPress\'s
block rendering system to produce the final HTML output.

## OPTIONS

<id>
: The ID of the post to render.

[--block=<block-name>]
: Only render blocks of this type.

## EXAMPLES

    # Render all blocks to HTML.
    $ wp post block render 123
    <p>Hello World</p>
    <h2>My Heading</h2>

    # Render only paragraph blocks.
    $ wp post block render 123 --block=core/paragraph
    <p>Hello World</p>

    # Render only heading blocks.
    $ wp post block render 123 --block=core/heading',
        'name' => 'render',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Only render blocks of this type.',
                'name' => 'block',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Renders blocks from a post to HTML.',
        'synopsis' => '<id> [--block=<block-name>]',
    ),
    'post block replace' => array(
        'command' => 'post block replace',
        'fields' => null,
        'longdesc' => 'Replaces blocks of one type with blocks of another type. Can also
be used to update block attributes without changing the block type.

## OPTIONS

<id>
: The ID of the post to modify.

<old-block-name>
: The block type name to replace.

<new-block-name>
: The new block type name.

[--attrs=<attrs>]
: New block attributes as JSON.

[--content=<content>]
: New block content. Use \'{content}\' to preserve original content.

[--all]
: Replace all matching blocks. By default, only the first match is replaced.

[--porcelain]
: Output just the number of blocks replaced.

## EXAMPLES

    # Replace the first paragraph block with a heading.
    $ wp post block replace 123 core/paragraph core/heading
    Success: Replaced 1 block in post 123.

    # Replace all paragraphs with preformatted blocks, keeping content.
    $ wp post block replace 123 core/paragraph core/preformatted --content=\'{content}\' --all
    Success: Replaced 3 blocks in post 123.

    # Change all h2 headings to h3.
    $ wp post block replace 123 core/heading core/heading --attrs=\'{"level":3}\' --all

    # Replace and get count for scripting.
    $ wp post block replace 123 core/quote core/pullquote --all --porcelain
    2',
        'name' => 'replace',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'old-block-name',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'new-block-name',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'New block attributes as JSON.',
                'name' => 'attrs',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'New block content. Use \'{content}\' to preserve original content.',
                'name' => 'content',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'all',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'name' => 'porcelain',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
        ),
        'shortdesc' => 'Replaces blocks in a post.',
        'synopsis' => '<id> <old-block-name> <new-block-name> [--attrs=<attrs>] [--content=<content>] [--all] [--porcelain]',
    ),
    'post block update' => array(
        'command' => 'post block update',
        'fields' => null,
        'longdesc' => 'Modifies a specific block without changing its type. For blocks where
attributes are reflected in HTML (like heading levels), the HTML is
automatically updated to match the new attributes.

## OPTIONS

<id>
: The ID of the post.

<index>
: The block index to update (0-indexed).

[--attrs=<attrs>]
: Block attributes as JSON. Merges with existing attributes by default.

[--content=<content>]
: New innerHTML content for the block.

[--replace-attrs]
: Replace all attributes instead of merging.

[--porcelain]
: Output just the post ID.

## EXAMPLES

    # Change a heading from h2 to h3.
    $ wp post block update 123 0 --attrs=\'{"level":3}\'
    Success: Updated block at index 0 in post 123.

    # Add alignment to an existing paragraph (merges with existing attrs).
    $ wp post block update 123 1 --attrs=\'{"align":"center"}\'
    Success: Updated block at index 1 in post 123.

    # Update the text content of a paragraph block.
    $ wp post block update 123 2 --content="<p>Updated paragraph text</p>"
    Success: Updated block at index 2 in post 123.

    # Update both attributes and content at once.
    $ wp post block update 123 0 --attrs=\'{"level":2}\' --content="<h2>New Heading</h2>"
    Success: Updated block at index 0 in post 123.

    # Replace all attributes instead of merging (removes existing attrs).
    $ wp post block update 123 0 --attrs=\'{"level":4}\' --replace-attrs
    Success: Updated block at index 0 in post 123.

    # Get just the post ID for scripting.
    $ wp post block update 123 0 --attrs=\'{"level":2}\' --porcelain
    123

    # Use custom HTML sync logic via the wp_cli_post_block_update_html filter.
    # Use WP_CLI::add_wp_hook() in a file loaded with --require.
    $ wp post block update 123 0 --attrs=\'{"url":"https://example.com"}\' --require=my-sync-filters.php
    Success: Updated block at index 0 in post 123.',
        'name' => 'update',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'index',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Block attributes as JSON. Merges with existing attributes by default.',
                'name' => 'attrs',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'New innerHTML content for the block.',
                'name' => 'content',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'replace-attrs',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'name' => 'porcelain',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
        ),
        'shortdesc' => 'Updates a block\'s attributes or content by index.',
        'synopsis' => '<id> <index> [--attrs=<attrs>] [--content=<content>] [--replace-attrs] [--porcelain]',
    ),
    'post create' => array(
        'command' => 'post create',
        'fields' => null,
        'longdesc' => '## OPTIONS

[--post_author=<post_author>]
: The ID of the user who added the post. Default is the current user ID.

[--post_date=<post_date>]
: The date of the post. Default is the current time.

[--post_date_gmt=<post_date_gmt>]
: The date of the post in the GMT timezone. Default is the value of $post_date.

[--post_content=<post_content>]
: The post content. Default empty.

[--post_content_filtered=<post_content_filtered>]
: The filtered post content. Default empty.

[--post_title=<post_title>]
: The post title. Default empty.

[--post_excerpt=<post_excerpt>]
: The post excerpt. Default empty.

[--post_status=<post_status>]
: The post status. Default \'draft\'.

[--post_type=<post_type>]
: The post type. Default \'post\'.

[--comment_status=<comment_status>]
: Whether the post can accept comments. Accepts \'open\' or \'closed\'. Default is the value of \'default_comment_status\' option.

[--ping_status=<ping_status>]
: Whether the post can accept pings. Accepts \'open\' or \'closed\'. Default is the value of \'default_ping_status\' option.

[--post_password=<post_password>]
: The password to access the post. Default empty.

[--post_name=<post_name>]
: The post name. Default is the sanitized post title when creating a new post.

[--from-post=<post_id>]
: Post id of a post to be duplicated.

[--to_ping=<to_ping>]
: Space or carriage return-separated list of URLs to ping. Default empty.

[--pinged=<pinged>]
: Space or carriage return-separated list of URLs that have been pinged. Default empty.

[--post_modified=<post_modified>]
: The date when the post was last modified. Default is the current time.

[--post_modified_gmt=<post_modified_gmt>]
: The date when the post was last modified in the GMT timezone. Default is the current time.

[--post_parent=<post_parent>]
: Set this for the post it belongs to, if any. Default 0.

[--menu_order=<menu_order>]
: The order the post should be displayed in. Default 0.

[--post_mime_type=<post_mime_type>]
: The mime type of the post. Default empty.

[--guid=<guid>]
: Global Unique ID for referencing the post. Default empty.

[--post_category=<post_category>]
: Array of category names, slugs, or IDs. Defaults to value of the \'default_category\' option.

[--tags_input=<tags_input>]
: Array of tag names, slugs, or IDs. Default empty.

[--tax_input=<tax_input>]
: Array of taxonomy terms keyed by their taxonomy name. Default empty.

  Note: In WordPress core, this normally requires a user context to satisfy capability checks. WP-CLI bypasses this for convenience. See https://core.trac.wordpress.org/ticket/19373

[--meta_input=<meta_input>]
: Array in JSON format of post meta values keyed by their post meta key. Default empty.

[--page_template=<page_template>]
: Page template to use.

[--import_id=<import_id>]
: The post ID to be used when inserting a new post. If specified, must not
match any existing post ID.

[<file>]
: Read post content from <file>. If this value is present, the
    `--post_content` argument will be ignored.

  Passing `-` as the filename will cause post content to
  be read from STDIN.

[--<field>=<value>]
: Associative args for the new post. See wp_insert_post().

[--edit]
: Immediately open system\'s editor to write or edit post content.

  If content is read from a file, from STDIN, or from the `--post_content`
  argument, that text will be loaded into the editor.

[--porcelain]
: Output just the new post id.


## EXAMPLES

    # Create post and schedule for future
    $ wp post create --post_type=post --post_title=\'A future post\' --post_status=future --post_date=\'2030-12-01 07:00:00\'
    Success: Created post 1921.

    # Create post with content from given file
    $ wp post create ./post-content.txt --post_category=201,345 --post_title=\'Post from file\'
    Success: Created post 1922.

    # Create a post with multiple meta values.
    $ wp post create --post_title=\'A post\' --post_content=\'Just a small post.\' --meta_input=\'{"key1":"value1","key2":"value2"}\'
    Success: Created post 1923.

    # Create a duplicate post from existing posts.
    $ wp post create --from-post=123 --post_title=\'Different Title\'
    Success: Created post 2350.',
        'name' => 'create',
        'params' => array(
            array(
                'desc' => 'The ID of the user who added the post. Default is the current user ID.',
                'name' => 'post_author',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The date of the post. Default is the current time.',
                'name' => 'post_date',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The date of the post in the GMT timezone. Default is the value of $post_date.',
                'name' => 'post_date_gmt',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The post content. Default empty.',
                'name' => 'post_content',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The filtered post content. Default empty.',
                'name' => 'post_content_filtered',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The post title. Default empty.',
                'name' => 'post_title',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The post excerpt. Default empty.',
                'name' => 'post_excerpt',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The post status. Default \'draft\'.',
                'name' => 'post_status',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The post type. Default \'post\'.',
                'name' => 'post_type',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Whether the post can accept comments. Accepts \'open\' or \'closed\'. Default is the value of \'default_comment_status\' option.',
                'name' => 'comment_status',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Whether the post can accept pings. Accepts \'open\' or \'closed\'. Default is the value of \'default_ping_status\' option.',
                'name' => 'ping_status',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The password to access the post. Default empty.',
                'name' => 'post_password',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The post name. Default is the sanitized post title when creating a new post.',
                'name' => 'post_name',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Post id of a post to be duplicated.',
                'name' => 'from-post',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Space or carriage return-separated list of URLs to ping. Default empty.',
                'name' => 'to_ping',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Space or carriage return-separated list of URLs that have been pinged. Default empty.',
                'name' => 'pinged',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The date when the post was last modified. Default is the current time.',
                'name' => 'post_modified',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The date when the post was last modified in the GMT timezone. Default is the current time.',
                'name' => 'post_modified_gmt',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Set this for the post it belongs to, if any. Default 0.',
                'name' => 'post_parent',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The order the post should be displayed in. Default 0.',
                'name' => 'menu_order',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The mime type of the post. Default empty.',
                'name' => 'post_mime_type',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Global Unique ID for referencing the post. Default empty.',
                'name' => 'guid',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Array of category names, slugs, or IDs. Defaults to value of the \'default_category\' option.',
                'name' => 'post_category',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Array of tag names, slugs, or IDs. Default empty.',
                'name' => 'tags_input',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Array of taxonomy terms keyed by their taxonomy name. Default empty.',
                'name' => 'tax_input',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Array in JSON format of post meta values keyed by their post meta key. Default empty.',
                'name' => 'meta_input',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Page template to use.',
                'name' => 'page_template',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The post ID to be used when inserting a new post. If specified, must not',
                'name' => 'import_id',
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
                'name' => '',
                'optional' => true,
                'repeating' => false,
                'type' => 'generic',
            ),
            array(
                'name' => 'edit',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'name' => 'porcelain',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
        ),
        'shortdesc' => 'Creates a new post.',
        'synopsis' => '[--post_author=<post_author>] [--post_date=<post_date>] [--post_date_gmt=<post_date_gmt>] [--post_content=<post_content>] [--post_content_filtered=<post_content_filtered>] [--post_title=<post_title>] [--post_excerpt=<post_excerpt>] [--post_status=<post_status>] [--post_type=<post_type>] [--comment_status=<comment_status>] [--ping_status=<ping_status>] [--post_password=<post_password>] [--post_name=<post_name>] [--from-post=<post_id>] [--to_ping=<to_ping>] [--pinged=<pinged>] [--post_modified=<post_modified>] [--post_modified_gmt=<post_modified_gmt>] [--post_parent=<post_parent>] [--menu_order=<menu_order>] [--post_mime_type=<post_mime_type>] [--guid=<guid>] [--post_category=<post_category>] [--tags_input=<tags_input>] [--tax_input=<tax_input>] [--meta_input=<meta_input>] [--page_template=<page_template>] [--import_id=<import_id>] [<file>] [--<field>=<value>] [--edit] [--porcelain]',
    ),
    'post delete' => array(
        'command' => 'post delete',
        'fields' => null,
        'longdesc' => '## OPTIONS

<id>...
: One or more IDs of posts to delete.

[--force]
: Skip the trash bin.

[--defer-term-counting]
: Recalculate term count in batch, for a performance boost.

## EXAMPLES

    # Delete post skipping trash
    $ wp post delete 123 --force
    Success: Deleted post 123.

    # Delete multiple posts
    $ wp post delete 123 456 789
    Success: Trashed post 123.
    Success: Trashed post 456.
    Success: Trashed post 789.

    # Delete all pages
    $ wp post delete $(wp post list --post_type=\'page\' --format=ids)
    Success: Trashed post 1164.
    Success: Trashed post 1186.

    # Delete all posts in the trash
    $ wp post delete $(wp post list --post_status=trash --format=ids)
    Success: Deleted post 1268.
    Success: Deleted post 1294.',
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
            array(
                'name' => 'defer-term-counting',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
        ),
        'shortdesc' => 'Deletes an existing post.',
        'synopsis' => '<id>... [--force] [--defer-term-counting]',
    ),
    'post edit' => array(
        'command' => 'post edit',
        'fields' => null,
        'longdesc' => '## OPTIONS

<id>
: The ID of the post to edit.

## EXAMPLES

    # Launch system editor to edit post
    $ wp post edit 123',
        'name' => 'edit',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
        ),
        'shortdesc' => 'Launches system editor to edit post content.',
        'synopsis' => '<id>',
    ),
    'post exists' => array(
        'command' => 'post exists',
        'fields' => null,
        'longdesc' => 'Displays a success message if the post does exist.

## OPTIONS

<id>
: The ID of the post to check.

## EXAMPLES

    # The post exists.
    $ wp post exists 1337
    Success: Post with ID 1337 exists.
    $ echo $?
    0

    # The post does not exist.
    $ wp post exists 10000
    $ echo $?
    1',
        'name' => 'exists',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
        ),
        'shortdesc' => 'Verifies whether a post exists.',
        'synopsis' => '<id>',
    ),
    'post generate' => array(
        'command' => 'post generate',
        'fields' => null,
        'longdesc' => 'Creates a specified number of new posts with dummy data.

## OPTIONS

[--count=<number>]
: How many posts to generate?
---
default: 100
---

[--post_type=<type>]
: The type of the generated posts.
---
default: post
---

[--post_status=<status>]
: The status of the generated posts.
---
default: publish
---

[--post_title=<post_title>]
: The post title.
---
default:
---

[--post_author=<login>]
: The author of the generated posts.
---
default:
---

[--post_date=<yyyy-mm-dd-hh-ii-ss>]
: The date of the post. Default is the current time.

[--post_date_gmt=<yyyy-mm-dd-hh-ii-ss>]
: The date of the post in the GMT timezone. Default is the value of --post_date.

[--post_content]
: If set, the command reads the post_content from STDIN.

[--max_depth=<number>]
: For hierarchical post types, generate child posts down to a certain depth.
---
default: 1
---

[--format=<format>]
: Render output in a particular format.
---
default: progress
options:
  - progress
  - ids
---

## EXAMPLES

    # Generate posts.
    $ wp post generate --count=10 --post_type=page --post_date=1999-01-04
    Generating posts  100% [================================================] 0:01 / 0:04

    # Generate posts with fetched content.
    $ curl -N https://loripsum.net/api/5 | wp post generate --post_content --count=10
      % Total    % Received % Xferd  Average Speed   Time    Time     Time  Current
                                     Dload  Upload   Total   Spent    Left  Speed
    100  2509  100  2509    0     0    616      0  0:00:04  0:00:04 --:--:--   616
    Generating posts  100% [================================================] 0:01 / 0:04

    # Add meta to every generated posts.
    $ wp post generate --format=ids | xargs -d \' \' -I % wp post meta add % foo bar
    Success: Added custom field.
    Success: Added custom field.
    Success: Added custom field.',
        'name' => 'generate',
        'params' => array(
            array(
                'default' => 100,
                'desc' => 'How many posts to generate?',
                'name' => 'count',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => 'post',
                'desc' => 'The type of the generated posts.',
                'name' => 'post_type',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => 'publish',
                'desc' => 'The status of the generated posts.',
                'name' => 'post_status',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => '',
                'desc' => 'The post title.',
                'name' => 'post_title',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => '',
                'desc' => 'The author of the generated posts.',
                'name' => 'post_author',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The date of the post. Default is the current time.',
                'name' => 'post_date',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The date of the post in the GMT timezone. Default is the value of --post_date.',
                'name' => 'post_date_gmt',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'post_content',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'default' => 1,
                'desc' => 'For hierarchical post types, generate child posts down to a certain depth.',
                'name' => 'max_depth',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => 'progress',
                'desc' => 'Render output in a particular format.',
                'name' => 'format',
                'optional' => true,
                'options' => array(
                    'progress',
                    'ids',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Generates some posts.',
        'synopsis' => '[--count=<number>] [--post_type=<type>] [--post_status=<status>] [--post_title=<post_title>] [--post_author=<login>] [--post_date=<yyyy-mm-dd-hh-ii-ss>] [--post_date_gmt=<yyyy-mm-dd-hh-ii-ss>] [--post_content] [--max_depth=<number>] [--format=<format>]',
    ),
    'post get' => array(
        'command' => 'post get',
        'fields' => array(
            'default' => array(
                'ID',
                'post_author',
                'post_date',
                'post_date_gmt',
                'post_content',
                'post_title',
                'post_excerpt',
                'post_status',
                'comment_status',
                'ping_status',
                'post_password',
                'post_name',
                'to_ping',
                'pinged',
                'post_modified',
                'post_modified_gmt',
                'post_content_filtered',
                'post_parent',
                'guid',
                'menu_order',
                'post_type',
                'post_mime_type',
                'comment_count',
                'url',
                'block_version',
            ),
            'optional' => array(),
        ),
        'longdesc' => '## OPTIONS

<id>
: The ID of the post to get.

[--field=<field>]
: Instead of returning the whole post, returns the value of a single field.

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

    # Save the post content to a file
    $ wp post get 123 --field=content > file.txt

    # Get the block version of a post (1 = has blocks, 0 = no blocks)
    # Requires WordPress 5.0+.
    $ wp post get 123 --field=block_version
    1',
        'name' => 'get',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Instead of returning the whole post, returns the value of a single field.',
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
        'shortdesc' => 'Gets details about a post.',
        'synopsis' => '<id> [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'post has-block' => array(
        'command' => 'post has-block',
        'fields' => null,
        'longdesc' => 'Exits with return code 0 if the post contains the specified block,
or return code 1 if it does not.

## OPTIONS

<id>
: The ID of the post to check.

<block-name>
: The block type name to check for (e.g., \'core/paragraph\').

## EXAMPLES

    # Check if post contains a paragraph block.
    $ wp post has-block 123 core/paragraph
    Success: Post 123 contains block \'core/paragraph\'.

    # Check for a heading block.
    $ wp post has-block 123 core/heading
    Success: Post 123 contains block \'core/heading\'.

    # Check for a block that doesn\'t exist.
    $ wp post has-block 123 core/gallery
    Error: Post 123 does not contain block \'core/gallery\'.

    # Check for a custom block from a plugin.
    $ wp post has-block 123 my-plugin/custom-block',
        'name' => 'has-block',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'block-name',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
        ),
        'shortdesc' => 'Checks if a post contains a specific block type.',
        'synopsis' => '<id> <block-name>',
    ),
    'post has-blocks' => array(
        'command' => 'post has-blocks',
        'fields' => null,
        'longdesc' => 'Exits with return code 0 if the post contains blocks,
or return code 1 if it does not.

## OPTIONS

<id>
: The ID of the post to check.

## EXAMPLES

    # Check if post contains blocks.
    $ wp post has-blocks 123
    Success: Post 123 contains blocks.

    # Check a classic (non-block) post.
    $ wp post has-blocks 456
    Error: Post 456 does not contain blocks.

    # Use in a shell conditional.
    $ if wp post has-blocks 123 2>/dev/null; then
    >   echo "Post uses blocks"
    > fi',
        'name' => 'has-blocks',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
        ),
        'shortdesc' => 'Checks if a post contains any blocks.',
        'synopsis' => '<id>',
    ),
    'post list' => array(
        'command' => 'post list',
        'fields' => array(
            'default' => array(
                'ID',
                'post_title',
                'post_name',
                'post_date',
                'post_status',
            ),
            'optional' => array(
                'post_author',
                'post_date_gmt',
                'post_content',
                'post_excerpt',
                'comment_status',
                'ping_status',
                'post_password',
                'to_ping',
                'pinged',
                'post_modified',
                'post_modified_gmt',
                'post_content_filtered',
                'post_parent',
                'guid',
                'menu_order',
                'post_type',
                'post_mime_type',
                'comment_count',
                'url',
            ),
        ),
        'longdesc' => 'Display posts based on all arguments supported by [WP_Query()](https://developer.wordpress.org/reference/classes/wp_query/).
Only shows post types marked as post by default.

## OPTIONS

[--<field>=<value>]
: One or more args to pass to WP_Query. The arguments below are the ones
that filter on what this command displays; anything else WP_Query accepts
still works and is documented with WP_Query itself.

[--p=<id>|ID]
: Filter by post ID. `--ID` is the name of the column this filters and is
accepted as an alias.

[--title=<title>|post_title]
: Filter by post title, matched in full. `--post_title` is the name of the
column this filters and is accepted as an alias.

[--name=<slug>|post_name]
: Filter by post slug. `--post_name` is the name of the column this filters
and is accepted as an alias.
Note: this makes the query a single-post one, and WP_Query returns a draft
from one of those only to a user who can edit it. WP-CLI runs as no user
unless the global `--user` argument says otherwise, so pass that to filter
drafts by slug.

[--author=<author>|post_author]
: Filter by the ID of the post\'s author. `--post_author` is the name of the
column this filters and is accepted as an alias.

[--author_name=<author_name>]
: Filter by the \'user_nicename\' of the post\'s author.

[--cat=<cat>]
: Filter by category ID. Accepts a comma-separated list to match any of
them, and a negative ID excludes that category instead.

[--category_name=<category_name>]
: Filter by category slug.

[--tag=<tag>]
: Filter by tag slug. Accepts a comma-separated list to match any of them,
or a \'+\'-separated list to require all of them.

[--post_type=<post_type>]
: Filter by post type. Defaults to \'post\'. Accepts a comma-separated list,
or \'any\' for every type registered without \'exclude_from_search\'.

[--post_status=<post_status>]
: Filter by post status. Defaults to \'any\', which is every status
registered without \'exclude_from_search\' - so trashed and auto-draft posts
are left out until asked for by name, e.g. `--post_status=trash`.

[--post_parent=<post_parent>]
: Filter by the ID of the parent post.

[--post_mime_type=<post_mime_type>]
: Filter by MIME type. Only attachments carry one.

[--menu_order=<menu_order>]
: Filter by menu order.

[--comment_status=<comment_status>]
: Filter by comment status. Accepts \'open\' or \'closed\'.

[--ping_status=<ping_status>]
: Filter by ping status. Accepts \'open\' or \'closed\'.

[--comment_count=<comment_count>]
: Filter by number of comments.

[--s=<string>]
: Only list the posts matching this search term.

[--year=<year>]
: Filter by four-digit year, e.g. 2024.

[--monthnum=<monthnum>]
: Filter by month number, 1 to 12.

[--day=<day>]
: Filter by day of the month, 1 to 31.

[--hour=<hour>]
: Filter by hour, 0 to 23.

[--minute=<minute>]
: Filter by minute, 0 to 59.

[--second=<second>]
: Filter by second, 0 to 59.

[--m=<yearmonth>]
: Filter by year and month together, e.g. 202401.

[--w=<week>]
: Filter by week of the year, 0 to 53.

[--meta_key=<meta_key>]
: Filter by posts having this meta key. Pair it with `--meta_value` to
filter on the value as well.

[--meta_value=<meta_value>]
: Filter by this meta value. Needs `--meta_key` to say which key it
belongs to.

[--orderby=<orderby>]
: Order the results by this field. Accepts what WP_Query accepts, e.g.
\'date\', \'title\', \'ID\', \'menu_order\', \'rand\', or \'meta_value\' alongside
`--meta_key`.

[--order=<order>]
: Direction to order by. Accepts \'ASC\' or \'DESC\'.

[--post__in=<ids>]
: Only list the posts with these IDs (comma-separated).

[--post__not_in=<ids>]
: Exclude the posts with these IDs (comma-separated).

[--post_name__in=<slugs>]
: Only list the posts with these slugs (comma-separated). Unlike `--name`
this is not a single-post query, so it reaches drafts as well.

[--post_parent__in=<ids>]
: Only list the posts whose parent is one of these IDs (comma-separated).

[--post_parent__not_in=<ids>]
: Exclude the posts whose parent is one of these IDs (comma-separated).

[--author__in=<ids>]
: Only list the posts by these author IDs (comma-separated).

[--author__not_in=<ids>]
: Exclude the posts by these author IDs (comma-separated).

[--category__in=<ids>]
: Only list the posts in these category IDs (comma-separated).

[--category__and=<ids>]
: Only list the posts in all of these category IDs (comma-separated).

[--category__not_in=<ids>]
: Exclude the posts in these category IDs (comma-separated).

[--tag_id=<tag_id>]
: Filter by tag ID.

[--tag__in=<ids>]
: Only list the posts with these tag IDs (comma-separated).

[--tag__and=<ids>]
: Only list the posts with all of these tag IDs (comma-separated).

[--tag__not_in=<ids>]
: Exclude the posts with these tag IDs (comma-separated).

[--tag_slug__in=<slugs>]
: Only list the posts with these tag slugs (comma-separated).

[--tag_slug__and=<slugs>]
: Only list the posts with all of these tag slugs (comma-separated).

[--page_id=<page_id>]
: Filter by page ID. Needs `--post_type=page` to match anything.

[--pagename=<pagename>]
: Filter by page slug. Needs `--post_type=page` to match anything.

[--attachment_id=<attachment_id>]
: Filter by attachment ID. Needs `--post_type=attachment` to match
anything.

[--date_query=<json>]
: Filter by a date query, given as JSON. See WP_Date_Query.

[--meta_query=<json>]
: Filter by a meta query, given as JSON. See WP_Meta_Query.

[--tax_query=<json>]
: Filter by a taxonomy query, given as JSON. See WP_Tax_Query.

[--meta_compare=<meta_compare>]
: Operator to test `--meta_value` with, e.g. \'=\', \'!=\', \'>\' or \'LIKE\'.

[--sentence=<sentence>]
: Match `--s` as one phrase rather than as separate words. Accepts 1 or 0.

[--exact=<exact>]
: Match `--s` against the whole column rather than part of it. Accepts 1
or 0.

[--search_columns=<columns>]
: Comma-separated list of columns `--s` looks in. Accepts \'post_title\',
\'post_excerpt\' and \'post_content\'. Needs WordPress 6.2 or later.

[--perm=<perm>]
: Filter by what the current user may do with the post. Accepts
\'readable\' or \'editable\'; pair it with the global `--user` argument,
since WP-CLI is no user by default.

[--posts_per_page=<number>]
: How many posts to return. Defaults to -1, meaning every post.

[--paged=<paged>]
: Which page of results to return, counted in `--posts_per_page` steps.

[--offset=<offset>]
: How many posts to skip. Needs `--posts_per_page` set to something other
than -1, which otherwise takes precedence.

[--nopaging=<nopaging>]
: Return every post, ignoring `--posts_per_page`. Accepts 1 or 0.

[--field=<field>]
: Prints the value of a single field for each post.

[--fields=<fields>]
: Limit the output to specific object fields.

[--format=<format>]
: Render output in a particular format.
---
default: table
options:
  - table
  - csv
  - ids
  - json
  - count
  - yaml
---

## AVAILABLE FIELDS

These fields will be displayed by default for each post:

* ID
* post_title
* post_name
* post_date
* post_status

These fields are optionally available:

* post_author
* post_date_gmt
* post_content
* post_excerpt
* comment_status
* ping_status
* post_password
* to_ping
* pinged
* post_modified
* post_modified_gmt
* post_content_filtered
* post_parent
* guid
* menu_order
* post_type
* post_mime_type
* comment_count
* url

## EXAMPLES

    # List post
    $ wp post list --field=ID
    568
    829
    1329
    1695

    # List posts in JSON
    $ wp post list --post_type=post --posts_per_page=5 --format=json
    [{"ID":1,"post_title":"Hello world!","post_name":"hello-world","post_date":"2015-06-20 09:00:10","post_status":"publish"},{"ID":1178,"post_title":"Markup: HTML Tags and Formatting","post_name":"markup-html-tags-and-formatting","post_date":"2013-01-11 20:22:19","post_status":"draft"}]

    # List all pages
    $ wp post list --post_type=page --fields=post_title,post_status
    +-------------+-------------+
    | post_title  | post_status |
    +-------------+-------------+
    | Sample Page | publish     |
    +-------------+-------------+

    # List ids of all pages and posts
    $ wp post list --post_type=page,post --format=ids
    15 25 34 37 198

    # List given posts
    $ wp post list --post__in=1,3
    +----+--------------+-------------+---------------------+-------------+
    | ID | post_title   | post_name   | post_date           | post_status |
    +----+--------------+-------------+---------------------+-------------+
    | 3  | Lorem Ipsum  | lorem-ipsum | 2016-06-01 14:34:36 | publish     |
    | 1  | Hello world! | hello-world | 2016-06-01 14:31:12 | publish     |
    +----+--------------+-------------+---------------------+-------------+

    # List given post by a specific author
    $ wp post list --author=2
    +----+-------------------+-------------------+---------------------+-------------+
    | ID | post_title        | post_name         | post_date           | post_status |
    +----+-------------------+-------------------+---------------------+-------------+
    | 14 | New documentation | new-documentation | 2021-06-18 21:05:11 | publish     |
    +----+-------------------+-------------------+---------------------+-------------+',
        'name' => 'list',
        'params' => array(
            array(
                'name' => '',
                'optional' => true,
                'repeating' => false,
                'type' => 'generic',
            ),
            array(
                'aliases' => array(
                    'ID',
                ),
                'desc' => 'Filter by post ID. `--ID` is the name of the column this filters and is',
                'name' => 'p',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'aliases' => array(
                    'post_title',
                ),
                'desc' => 'Filter by post title, matched in full. `--post_title` is the name of the',
                'name' => 'title',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'aliases' => array(
                    'post_name',
                ),
                'desc' => 'Filter by post slug. `--post_name` is the name of the column this filters',
                'name' => 'name',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'aliases' => array(
                    'post_author',
                ),
                'desc' => 'Filter by the ID of the post\'s author. `--post_author` is the name of the',
                'name' => 'author',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by the \'user_nicename\' of the post\'s author.',
                'name' => 'author_name',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by category ID. Accepts a comma-separated list to match any of',
                'name' => 'cat',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by category slug.',
                'name' => 'category_name',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by tag slug. Accepts a comma-separated list to match any of them,',
                'name' => 'tag',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by post type. Defaults to \'post\'. Accepts a comma-separated list,',
                'name' => 'post_type',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by post status. Defaults to \'any\', which is every status',
                'name' => 'post_status',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by the ID of the parent post.',
                'name' => 'post_parent',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by MIME type. Only attachments carry one.',
                'name' => 'post_mime_type',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by menu order.',
                'name' => 'menu_order',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by comment status. Accepts \'open\' or \'closed\'.',
                'name' => 'comment_status',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by ping status. Accepts \'open\' or \'closed\'.',
                'name' => 'ping_status',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by number of comments.',
                'name' => 'comment_count',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Only list the posts matching this search term.',
                'name' => 's',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by four-digit year, e.g. 2024.',
                'name' => 'year',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by month number, 1 to 12.',
                'name' => 'monthnum',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by day of the month, 1 to 31.',
                'name' => 'day',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by hour, 0 to 23.',
                'name' => 'hour',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by minute, 0 to 59.',
                'name' => 'minute',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by second, 0 to 59.',
                'name' => 'second',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by year and month together, e.g. 202401.',
                'name' => 'm',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by week of the year, 0 to 53.',
                'name' => 'w',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by posts having this meta key. Pair it with `--meta_value` to',
                'name' => 'meta_key',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by this meta value. Needs `--meta_key` to say which key it',
                'name' => 'meta_value',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Order the results by this field. Accepts what WP_Query accepts, e.g.',
                'name' => 'orderby',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Direction to order by. Accepts \'ASC\' or \'DESC\'.',
                'name' => 'order',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Only list the posts with these IDs (comma-separated).',
                'name' => 'post__in',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Exclude the posts with these IDs (comma-separated).',
                'name' => 'post__not_in',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Only list the posts with these slugs (comma-separated). Unlike `--name`',
                'name' => 'post_name__in',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Only list the posts whose parent is one of these IDs (comma-separated).',
                'name' => 'post_parent__in',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Exclude the posts whose parent is one of these IDs (comma-separated).',
                'name' => 'post_parent__not_in',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Only list the posts by these author IDs (comma-separated).',
                'name' => 'author__in',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Exclude the posts by these author IDs (comma-separated).',
                'name' => 'author__not_in',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Only list the posts in these category IDs (comma-separated).',
                'name' => 'category__in',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Only list the posts in all of these category IDs (comma-separated).',
                'name' => 'category__and',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Exclude the posts in these category IDs (comma-separated).',
                'name' => 'category__not_in',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by tag ID.',
                'name' => 'tag_id',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Only list the posts with these tag IDs (comma-separated).',
                'name' => 'tag__in',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Only list the posts with all of these tag IDs (comma-separated).',
                'name' => 'tag__and',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Exclude the posts with these tag IDs (comma-separated).',
                'name' => 'tag__not_in',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Only list the posts with these tag slugs (comma-separated).',
                'name' => 'tag_slug__in',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Only list the posts with all of these tag slugs (comma-separated).',
                'name' => 'tag_slug__and',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by page ID. Needs `--post_type=page` to match anything.',
                'name' => 'page_id',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by page slug. Needs `--post_type=page` to match anything.',
                'name' => 'pagename',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by attachment ID. Needs `--post_type=attachment` to match',
                'name' => 'attachment_id',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by a date query, given as JSON. See WP_Date_Query.',
                'name' => 'date_query',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by a meta query, given as JSON. See WP_Meta_Query.',
                'name' => 'meta_query',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by a taxonomy query, given as JSON. See WP_Tax_Query.',
                'name' => 'tax_query',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Operator to test `--meta_value` with, e.g. \'=\', \'!=\', \'>\' or \'LIKE\'.',
                'name' => 'meta_compare',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Match `--s` as one phrase rather than as separate words. Accepts 1 or 0.',
                'name' => 'sentence',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Match `--s` against the whole column rather than part of it. Accepts 1',
                'name' => 'exact',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Comma-separated list of columns `--s` looks in. Accepts \'post_title\',',
                'name' => 'search_columns',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Filter by what the current user may do with the post. Accepts',
                'name' => 'perm',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'How many posts to return. Defaults to -1, meaning every post.',
                'name' => 'posts_per_page',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Which page of results to return, counted in `--posts_per_page` steps.',
                'name' => 'paged',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'How many posts to skip. Needs `--posts_per_page` set to something other',
                'name' => 'offset',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Return every post, ignoring `--posts_per_page`. Accepts 1 or 0.',
                'name' => 'nopaging',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Prints the value of a single field for each post.',
                'name' => 'field',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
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
                    'ids',
                    'json',
                    'count',
                    'yaml',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Gets a list of posts.',
        'synopsis' => '[--<field>=<value>] [--p=<id>|ID] [--title=<title>|post_title] [--name=<slug>|post_name] [--author=<author>|post_author] [--author_name=<author_name>] [--cat=<cat>] [--category_name=<category_name>] [--tag=<tag>] [--post_type=<post_type>] [--post_status=<post_status>] [--post_parent=<post_parent>] [--post_mime_type=<post_mime_type>] [--menu_order=<menu_order>] [--comment_status=<comment_status>] [--ping_status=<ping_status>] [--comment_count=<comment_count>] [--s=<string>] [--year=<year>] [--monthnum=<monthnum>] [--day=<day>] [--hour=<hour>] [--minute=<minute>] [--second=<second>] [--m=<yearmonth>] [--w=<week>] [--meta_key=<meta_key>] [--meta_value=<meta_value>] [--orderby=<orderby>] [--order=<order>] [--post__in=<ids>] [--post__not_in=<ids>] [--post_name__in=<slugs>] [--post_parent__in=<ids>] [--post_parent__not_in=<ids>] [--author__in=<ids>] [--author__not_in=<ids>] [--category__in=<ids>] [--category__and=<ids>] [--category__not_in=<ids>] [--tag_id=<tag_id>] [--tag__in=<ids>] [--tag__and=<ids>] [--tag__not_in=<ids>] [--tag_slug__in=<slugs>] [--tag_slug__and=<slugs>] [--page_id=<page_id>] [--pagename=<pagename>] [--attachment_id=<attachment_id>] [--date_query=<json>] [--meta_query=<json>] [--tax_query=<json>] [--meta_compare=<meta_compare>] [--sentence=<sentence>] [--exact=<exact>] [--search_columns=<columns>] [--perm=<perm>] [--posts_per_page=<number>] [--paged=<paged>] [--offset=<offset>] [--nopaging=<nopaging>] [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'post meta add' => array(
        'command' => 'post meta add',
        'fields' => null,
        'longdesc' => '## OPTIONS

<id>
: The ID of the object.

<key>
: The name of the meta field to create.

[<value>]
: The value of the meta field. If omitted, the value is read from STDIN.

[--format=<format>]
: The serialization format for the value.
---
default: plaintext
options:
  - plaintext
  - json
---',
        'name' => 'add',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'key',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'value',
                'optional' => true,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'default' => 'plaintext',
                'desc' => 'The serialization format for the value.',
                'name' => 'format',
                'optional' => true,
                'options' => array(
                    'plaintext',
                    'json',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Add a meta field.',
        'synopsis' => '<id> <key> [<value>] [--format=<format>]',
    ),
    'post meta clean-duplicates' => array(
        'command' => 'post meta clean-duplicates',
        'fields' => null,
        'longdesc' => '## OPTIONS

<id>
: ID of the post to clean.

<key>
: Meta key to clean up.

## EXAMPLES

    # Delete duplicate post meta.
    wp post meta clean-duplicates 1234 enclosure
    Success: Cleaned up duplicate \'enclosure\' meta values.',
        'name' => 'clean-duplicates',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'key',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
        ),
        'shortdesc' => 'Cleans up duplicate post meta values on a post.',
        'synopsis' => '<id> <key>',
    ),
    'post meta delete' => array(
        'command' => 'post meta delete',
        'fields' => null,
        'longdesc' => '## OPTIONS

<id>
: The ID of the object.

[<key>]
: The name of the meta field to delete.

[<value>]
: The value to delete. If omitted, all rows with key will deleted.

[--all]
: Delete all meta for the object.',
        'name' => 'delete',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'key',
                'optional' => true,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'value',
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
        ),
        'shortdesc' => 'Delete a meta field.',
        'synopsis' => '<id> [<key>] [<value>] [--all]',
    ),
    'post meta get' => array(
        'command' => 'post meta get',
        'fields' => null,
        'longdesc' => '## OPTIONS

<id>
: The ID of the object.

<key>
: The name of the meta field to get.

[--single]
: Whether to return a single value.

[--format=<format>]
: Get value in a particular format.
---
default: var_export
options:
  - var_export
  - json
  - yaml
---',
        'name' => 'get',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'key',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'single',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'default' => 'var_export',
                'desc' => 'Get value in a particular format.',
                'name' => 'format',
                'optional' => true,
                'options' => array(
                    'var_export',
                    'json',
                    'yaml',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Get meta field value.',
        'synopsis' => '<id> <key> [--single] [--format=<format>]',
    ),
    'post meta list' => array(
        'command' => 'post meta list',
        'fields' => array(
            'default' => array(
                'post_id',
                'meta_key',
                'meta_value',
            ),
            'optional' => array(),
        ),
        'longdesc' => '## OPTIONS

<id>
: ID for the object.

[--keys=<keys>]
: Limit output to metadata of specific keys.

[--fields=<fields>]
: Limit the output to specific row fields. Defaults to id,meta_key,meta_value.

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

[--orderby=<fields>]
: Set orderby which field.
---
default: id
options:
 - id
 - meta_key
 - meta_value
---

[--order=<order>]
: Set ascending or descending order.
---
default: asc
options:
 - asc
 - desc
---

[--unserialize]
: Unserialize meta_value output.',
        'name' => 'list',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Limit output to metadata of specific keys.',
                'name' => 'keys',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Limit the output to specific row fields. Defaults to id,meta_key,meta_value.',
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
            array(
                'default' => 'id',
                'desc' => 'Set orderby which field.',
                'name' => 'orderby',
                'optional' => true,
                'options' => array(
                    'id',
                    'meta_key',
                    'meta_value',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => 'asc',
                'desc' => 'Set ascending or descending order.',
                'name' => 'order',
                'optional' => true,
                'options' => array(
                    'asc',
                    'desc',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'unserialize',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
        ),
        'shortdesc' => 'List all metadata associated with an object.',
        'synopsis' => '<id> [--keys=<keys>] [--fields=<fields>] [--format=<format>] [--orderby=<fields>] [--order=<order>] [--unserialize]',
    ),
    'post meta patch' => array(
        'command' => 'post meta patch',
        'fields' => null,
        'longdesc' => '## OPTIONS

<action>
: Patch action to perform.
---
options:
  - insert
  - update
  - delete
---

<id>
: The ID of the object.

<key>
: The name of the meta field to update.

<key-path>...
: The name(s) of the keys within the value to locate the value to patch.

[<value>]
: The new value. If omitted, the value is read from STDIN.

[--format=<format>]
: The serialization format for the value.
---
default: plaintext
options:
  - plaintext
  - json
---',
        'name' => 'patch',
        'params' => array(
            array(
                'name' => 'action',
                'optional' => false,
                'options' => array(
                    'insert',
                    'update',
                    'delete',
                ),
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'key',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'key-path',
                'optional' => false,
                'repeating' => true,
                'type' => 'positional',
            ),
            array(
                'name' => 'value',
                'optional' => true,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'default' => 'plaintext',
                'desc' => 'The serialization format for the value.',
                'name' => 'format',
                'optional' => true,
                'options' => array(
                    'plaintext',
                    'json',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Update a nested value for a meta field.',
        'synopsis' => '<action> <id> <key> <key-path>... [<value>] [--format=<format>]',
    ),
    'post meta pluck' => array(
        'command' => 'post meta pluck',
        'fields' => null,
        'longdesc' => '## OPTIONS

<id>
: The ID of the object.

<key>
: The name of the meta field to get.

<key-path>...
: The name(s) of the keys within the value to locate the value to pluck.

[--format=<format>]
: The output format of the value.
---
default: plaintext
options:
  - plaintext
  - json
  - yaml',
        'name' => 'pluck',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'key',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'key-path',
                'optional' => false,
                'repeating' => true,
                'type' => 'positional',
            ),
            array(
                'default' => 'plaintext',
                'desc' => 'The output format of the value.',
                'name' => 'format',
                'optional' => true,
                'options' => array(
                    'plaintext',
                    'json',
                    'yaml',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Get a nested value from a meta field.',
        'synopsis' => '<id> <key> <key-path>... [--format=<format>]',
    ),
    'post meta update' => array(
        'alias' => 'set',
        'command' => 'post meta update',
        'fields' => null,
        'longdesc' => '## OPTIONS

<id>
: The ID of the object.

<key>
: The name of the meta field to update.

[<value>]
: The new value. If omitted, the value is read from STDIN.

[--format=<format>]
: The serialization format for the value.
---
default: plaintext
options:
  - plaintext
  - json
---',
        'name' => 'update',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'key',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'value',
                'optional' => true,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'default' => 'plaintext',
                'desc' => 'The serialization format for the value.',
                'name' => 'format',
                'optional' => true,
                'options' => array(
                    'plaintext',
                    'json',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Update a meta field.',
        'synopsis' => '<id> <key> [<value>] [--format=<format>]',
    ),
    'post revision diff' => array(
        'command' => 'post revision diff',
        'fields' => array(
            'default' => array(
                'post_content',
            ),
            'optional' => array(
                'post_title',
                'post_excerpt',
                'post_name',
                'post_status',
                'post_type',
                'post_author',
                'post_date',
                'post_date_gmt',
                'post_modified',
                'post_modified_gmt',
                'post_parent',
                'menu_order',
                'comment_status',
                'ping_status',
            ),
        ),
        'longdesc' => '## OPTIONS

<from>
: The \'from\' revision ID or post ID.

[<to>]
: The \'to\' revision ID or post ID. If not provided, compares with the current post.

[--field=<field>]
: Compare specific field(s). Default: post_content

## EXAMPLES

    # Show diff between two revisions
    $ wp post revision diff 123 456

    # Show diff between a revision and the current post
    $ wp post revision diff 123',
        'name' => 'diff',
        'params' => array(
            array(
                'name' => 'from',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'to',
                'optional' => true,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Compare specific field(s). Default: post_content',
                'name' => 'field',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Shows the difference between two revisions.',
        'synopsis' => '<from> [<to>] [--field=<field>]',
    ),
    'post revision prune' => array(
        'command' => 'post revision prune',
        'fields' => null,
        'longdesc' => '## OPTIONS

[<post-id>...]
: One or more post IDs to prune revisions for. If not provided, prunes revisions for all posts.

[--latest=<limit>]
: Keep only the latest N revisions per post. Older revisions will be deleted.

[--earliest=<limit>]
: Keep only the earliest N revisions per post. Newer revisions will be deleted.

[--yes]
: Skip confirmation prompt.

## EXAMPLES

    # Delete all but the latest 5 revisions for post 123
    $ wp post revision prune 123 --latest=5
    Success: Deleted 3 revisions for post 123.

    # Delete all but the latest 5 revisions for all posts
    $ wp post revision prune --latest=5
    Success: Deleted 150 revisions across 30 posts.

    # Delete all but the earliest 2 revisions for posts 123 and 456
    $ wp post revision prune 123 456 --earliest=2
    Success: Deleted 5 revisions for post 123.
    Success: Deleted 3 revisions for post 456.',
        'name' => 'prune',
        'params' => array(
            array(
                'name' => 'post-id',
                'optional' => true,
                'repeating' => true,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Keep only the latest N revisions per post. Older revisions will be deleted.',
                'name' => 'latest',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Keep only the earliest N revisions per post. Newer revisions will be deleted.',
                'name' => 'earliest',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'yes',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
        ),
        'shortdesc' => 'Deletes old post revisions.',
        'synopsis' => '[<post-id>...] [--latest=<limit>] [--earliest=<limit>] [--yes]',
    ),
    'post revision restore' => array(
        'command' => 'post revision restore',
        'fields' => null,
        'longdesc' => '## OPTIONS

<revision_id>
: The revision ID to restore.

## EXAMPLES

    # Restore a post revision
    $ wp post revision restore 123
    Success: Restored revision 123.',
        'name' => 'restore',
        'params' => array(
            array(
                'name' => 'revision_id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
        ),
        'shortdesc' => 'Restores a post revision.',
        'synopsis' => '<revision_id>',
    ),
    'post term add' => array(
        'command' => 'post term add',
        'fields' => null,
        'longdesc' => 'Append the term to the existing set of terms on the object.

## OPTIONS

<id>
: The ID of the object.

<taxonomy>
: The name of the taxonomy type to be added.

<term>...
: The slug of the term or terms to be added.

[--by=<field>]
: Explicitly handle the term value as a slug or id.
---
default: slug
options:
  - slug
  - id
---',
        'name' => 'add',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'taxonomy',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'term',
                'optional' => false,
                'repeating' => true,
                'type' => 'positional',
            ),
            array(
                'default' => 'slug',
                'desc' => 'Explicitly handle the term value as a slug or id.',
                'name' => 'by',
                'optional' => true,
                'options' => array(
                    'slug',
                    'id',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Add a term to an object.',
        'synopsis' => '<id> <taxonomy> <term>... [--by=<field>]',
    ),
    'post term list' => array(
        'command' => 'post term list',
        'fields' => array(
            'default' => array(
                'term_id',
                'name',
                'slug',
                'taxonomy',
            ),
            'optional' => array(
                'term_taxonomy_id',
                'description',
                'term_group',
                'parent',
                'count',
            ),
        ),
        'longdesc' => '## OPTIONS

<id>
: ID for the object.

<taxonomy>...
: One or more taxonomies to list.

[--field=<field>]
: Prints the value of a single field for each term.

[--fields=<fields>]
: Limit the output to specific row fields.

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

These fields will be displayed by default for each term:

* term_id
* name
* slug
* taxonomy

These fields are optionally available:

* term_taxonomy_id
* description
* term_group
* parent
* count',
        'name' => 'list',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'taxonomy',
                'optional' => false,
                'repeating' => true,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Prints the value of a single field for each term.',
                'name' => 'field',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Limit the output to specific row fields.',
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
        'shortdesc' => 'List all terms associated with an object.',
        'synopsis' => '<id> <taxonomy>... [--field=<field>] [--fields=<fields>] [--format=<format>]',
    ),
    'post term remove' => array(
        'command' => 'post term remove',
        'fields' => null,
        'longdesc' => '## OPTIONS

<id>
: The ID of the object.

<taxonomy>
: The name of the term\'s taxonomy.

[<term>...]
: The slug of the term or terms to be removed from the object.

[--by=<field>]
: Explicitly handle the term value as a slug or id.
---
default: slug
options:
  - slug
  - id
---

[--all]
: Remove all terms from the object.',
        'name' => 'remove',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'taxonomy',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'term',
                'optional' => true,
                'repeating' => true,
                'type' => 'positional',
            ),
            array(
                'default' => 'slug',
                'desc' => 'Explicitly handle the term value as a slug or id.',
                'name' => 'by',
                'optional' => true,
                'options' => array(
                    'slug',
                    'id',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'all',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
        ),
        'shortdesc' => 'Remove a term from an object.',
        'synopsis' => '<id> <taxonomy> [<term>...] [--by=<field>] [--all]',
    ),
    'post term set' => array(
        'command' => 'post term set',
        'fields' => null,
        'longdesc' => 'Replaces existing terms on the object.

## OPTIONS

<id>
: The ID of the object.

<taxonomy>
: The name of the taxonomy type to be updated.

<term>...
: The slug of the term or terms to be updated.

[--by=<field>]
: Explicitly handle the term value as a slug or id.
---
default: slug
options:
  - slug
  - id
---',
        'name' => 'set',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'taxonomy',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'term',
                'optional' => false,
                'repeating' => true,
                'type' => 'positional',
            ),
            array(
                'default' => 'slug',
                'desc' => 'Explicitly handle the term value as a slug or id.',
                'name' => 'by',
                'optional' => true,
                'options' => array(
                    'slug',
                    'id',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Set object terms.',
        'synopsis' => '<id> <taxonomy> <term>... [--by=<field>]',
    ),
    'post update' => array(
        'command' => 'post update',
        'fields' => null,
        'longdesc' => '## OPTIONS

<id>...
: One or more IDs of posts to update.

[--post_author=<post_author>]
: The ID of the user who added the post. Default is the current user ID.

[--post_date=<post_date>]
: The date of the post. Default is the current time.

[--post_date_gmt=<post_date_gmt>]
: The date of the post in the GMT timezone. Default is the value of $post_date.

[--post_content=<post_content>]
: The post content. Default empty.

[--post_content_filtered=<post_content_filtered>]
: The filtered post content. Default empty.

[--post_title=<post_title>]
: The post title. Default empty.

[--post_excerpt=<post_excerpt>]
: The post excerpt. Default empty.

[--post_status=<post_status>]
: The post status. Default \'draft\'.

[--post_type=<post_type>]
: The post type. Default \'post\'.

[--comment_status=<comment_status>]
: Whether the post can accept comments. Accepts \'open\' or \'closed\'. Default is the value of \'default_comment_status\' option.

[--ping_status=<ping_status>]
: Whether the post can accept pings. Accepts \'open\' or \'closed\'. Default is the value of \'default_ping_status\' option.

[--post_password=<post_password>]
: The password to access the post. Default empty.

[--post_name=<post_name>]
: The post name. Default is the sanitized post title when creating a new post.

[--to_ping=<to_ping>]
: Space or carriage return-separated list of URLs to ping. Default empty.

[--pinged=<pinged>]
: Space or carriage return-separated list of URLs that have been pinged. Default empty.

[--post_modified=<post_modified>]
: The date when the post was last modified. Default is the current time.

[--post_modified_gmt=<post_modified_gmt>]
: The date when the post was last modified in the GMT timezone. Default is the current time.

[--post_parent=<post_parent>]
: Set this for the post it belongs to, if any. Default 0.

[--menu_order=<menu_order>]
: The order the post should be displayed in. Default 0.

[--post_mime_type=<post_mime_type>]
: The mime type of the post. Default empty.

[--guid=<guid>]
: Global Unique ID for referencing the post. Default empty.

[--post_category=<post_category>]
: Array of category names, slugs, or IDs. Defaults to value of the \'default_category\' option.

[--tags_input=<tags_input>]
: Array of tag names, slugs, or IDs. Default empty.

[--tax_input=<tax_input>]
: Array of taxonomy terms keyed by their taxonomy name. Default empty.

  Note: In WordPress core, this normally requires a user context to satisfy capability checks. WP-CLI bypasses this for convenience. See https://core.trac.wordpress.org/ticket/19373

[--meta_input=<meta_input>]
: Array in JSON format of post meta values keyed by their post meta key. Default empty.

[--page_template=<page_template>]
: Page template to use.

[<file>]
: Read post content from <file>. If this value is present, the
    `--post_content` argument will be ignored.

  Passing `-` as the filename will cause post content to
  be read from STDIN.

--<field>=<value>
: One or more fields to update. See wp_insert_post().

[--defer-term-counting]
: Recalculate term count in batch, for a performance boost.

## EXAMPLES

    $ wp post update 123 --post_name=something --post_status=draft
    Success: Updated post 123.

    # Update a post with multiple meta values.
    $ wp post update 123 --meta_input=\'{"key1":"value1","key2":"value2"}\'
    Success: Updated post 123.

    # Update multiple posts at once.
    $ wp post update 123 456 --post_author=789
    Success: Updated post 123.
    Success: Updated post 456.

    # Update all posts of a given post type at once.
    $ wp post update $(wp post list --post_type=page --format=ids) --post_author=123
    Success: Updated post 123.
    Success: Updated post 456.',
        'name' => 'update',
        'params' => array(
            array(
                'name' => 'id',
                'optional' => false,
                'repeating' => true,
                'type' => 'positional',
            ),
            array(
                'desc' => 'The ID of the user who added the post. Default is the current user ID.',
                'name' => 'post_author',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The date of the post. Default is the current time.',
                'name' => 'post_date',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The date of the post in the GMT timezone. Default is the value of $post_date.',
                'name' => 'post_date_gmt',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The post content. Default empty.',
                'name' => 'post_content',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The filtered post content. Default empty.',
                'name' => 'post_content_filtered',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The post title. Default empty.',
                'name' => 'post_title',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The post excerpt. Default empty.',
                'name' => 'post_excerpt',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The post status. Default \'draft\'.',
                'name' => 'post_status',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The post type. Default \'post\'.',
                'name' => 'post_type',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Whether the post can accept comments. Accepts \'open\' or \'closed\'. Default is the value of \'default_comment_status\' option.',
                'name' => 'comment_status',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Whether the post can accept pings. Accepts \'open\' or \'closed\'. Default is the value of \'default_ping_status\' option.',
                'name' => 'ping_status',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The password to access the post. Default empty.',
                'name' => 'post_password',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The post name. Default is the sanitized post title when creating a new post.',
                'name' => 'post_name',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Space or carriage return-separated list of URLs to ping. Default empty.',
                'name' => 'to_ping',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Space or carriage return-separated list of URLs that have been pinged. Default empty.',
                'name' => 'pinged',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The date when the post was last modified. Default is the current time.',
                'name' => 'post_modified',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The date when the post was last modified in the GMT timezone. Default is the current time.',
                'name' => 'post_modified_gmt',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Set this for the post it belongs to, if any. Default 0.',
                'name' => 'post_parent',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The order the post should be displayed in. Default 0.',
                'name' => 'menu_order',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'The mime type of the post. Default empty.',
                'name' => 'post_mime_type',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Global Unique ID for referencing the post. Default empty.',
                'name' => 'guid',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Array of category names, slugs, or IDs. Defaults to value of the \'default_category\' option.',
                'name' => 'post_category',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Array of tag names, slugs, or IDs. Default empty.',
                'name' => 'tags_input',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Array of taxonomy terms keyed by their taxonomy name. Default empty.',
                'name' => 'tax_input',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Array in JSON format of post meta values keyed by their post meta key. Default empty.',
                'name' => 'meta_input',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Page template to use.',
                'name' => 'page_template',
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
                'name' => '',
                'optional' => false,
                'repeating' => false,
                'type' => 'generic',
            ),
            array(
                'name' => 'defer-term-counting',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
        ),
        'shortdesc' => 'Updates one or more existing posts.',
        'synopsis' => '<id>... [--post_author=<post_author>] [--post_date=<post_date>] [--post_date_gmt=<post_date_gmt>] [--post_content=<post_content>] [--post_content_filtered=<post_content_filtered>] [--post_title=<post_title>] [--post_excerpt=<post_excerpt>] [--post_status=<post_status>] [--post_type=<post_type>] [--comment_status=<comment_status>] [--ping_status=<ping_status>] [--post_password=<post_password>] [--post_name=<post_name>] [--to_ping=<to_ping>] [--pinged=<pinged>] [--post_modified=<post_modified>] [--post_modified_gmt=<post_modified_gmt>] [--post_parent=<post_parent>] [--menu_order=<menu_order>] [--post_mime_type=<post_mime_type>] [--guid=<guid>] [--post_category=<post_category>] [--tags_input=<tags_input>] [--tax_input=<tax_input>] [--meta_input=<meta_input>] [--page_template=<page_template>] [<file>] --<field>=<value> [--defer-term-counting]',
    ),
    'post url-to-id' => array(
        'command' => 'post url-to-id',
        'fields' => null,
        'longdesc' => '## OPTIONS

<url>
: The URL of the post to get.

## EXAMPLES

    # Get post ID by URL
    $ wp post url-to-id https://example.com/?p=1
    1',
        'name' => 'url-to-id',
        'params' => array(
            array(
                'name' => 'url',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
        ),
        'shortdesc' => 'Gets the post ID for a given URL.',
        'synopsis' => '<url>',
    ),
);
