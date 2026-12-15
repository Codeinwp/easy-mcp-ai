<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Cloud\\Blocks_Execute' => array(
        'description' => 'Build WordPress Gutenberg blocks (a page, a section, a pattern) from JavaScript, and get a ref to publish with blocks_publish or add to a page with blocks_edit. It changes nothing on this site.
Call blocks_schema_get first. The code uses only blocks.*, otter.* and atomicWind.* and assigns the final block array to template (template = [...]).
This site keeps the newest 50 refs, each for up to 7 days. Invalid blocks answer structured errors: fix the code and call again.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'code' => array(
                    'type' => 'string',
                    'minLength' => 1,
                    'maxLength' => 500000,
                    'description' => 'JavaScript using only blocks.*, otter.* and atomicWind.*, assigning the final block array to template (template = [...]).',
                ),
            ),
            'required' => array(
                'code',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Cloud\\Blocks_Schema_Get' => array(
        'description' => 'Discover the WordPress block builders and load their TypeScript definitions. Call this before blocks_execute.
action "list": every block you can build, by family. action "get" with blocks: the definitions and usage rules for those blocks. Without action, blocks means get, none means list.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'action' => array(
                    'type' => 'string',
                    'enum' => array(
                        'list',
                        'get',
                    ),
                    'description' => 'list: the blocks you can build, by family. get: TypeScript definitions for the named blocks. Default: get when blocks is given, list otherwise.',
                ),
                'blocks' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'minItems' => 1,
                    'maxItems' => 100,
                    'description' => 'Block names from the list (e.g. "heading", "otter.button", "atomicWind.box"). Required with action get.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Cloud\\Atomic_Wind_Context' => array(
        'description' => 'Load the Atomic Wind block definitions and full usage instructions. Use this instead of blocks_schema_get when building only with Atomic Wind blocks.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Cloud\\Blocks_Publish' => array(
        'description' => 'Publish a ref from blocks_execute on this site: create a page, post or WooCommerce product with it, or, with post_id, replace an existing one\'s whole content.
Default: a draft page. homepage: true (pages, status "publish") also makes it the site\'s homepage.
To change only some sections of an existing page, use blocks_edit.
With post_id it overwrites the current content (the answer names the newest revision to restore; a product keeps none and its old description can\'t be read by the tools, so it needs confirm: true), so the tool is marked destructive.
The WordPress user you\'re connected as needs the unfiltered_html capability (administrators have it; editors and multisite admins don\'t) or WordPress strips markup such as forms, SVG and style from the page. After saving a page or post, the tool reads the saved content back and warns when the site removed such elements or saved fewer top-level blocks (a plugin that allows them, or a user with unfiltered_html, loses none). blocks_publish of a product runs the description through WooCommerce\'s filter for every user, so a ref with svg, form, input, style or similar tags is refused there; blocks_edit on a product keeps them for a user with unfiltered_html and warns when the saved description lost them.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'ref' => array(
                    'type' => 'string',
                    'minLength' => 1,
                    'maxLength' => 100,
                    'description' => 'A ref from blocks_execute (tpl_…).',
                ),
                'title' => array(
                    'type' => 'string',
                    'minLength' => 1,
                    'maxLength' => 200,
                    'description' => 'The title (a product: its name). Required without post_id.',
                ),
                'type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'page',
                        'post',
                        'product',
                    ),
                    'description' => 'page (default), post or product (WooCommerce).',
                ),
                'status' => array(
                    'type' => 'string',
                    'enum' => array(
                        'draft',
                        'publish',
                        'pending',
                        'private',
                    ),
                    'description' => 'Default draft when creating; with post_id, unchanged unless given.',
                ),
                'post_id' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'description' => 'Replace this page\'s, post\'s or product\'s whole content instead of creating one.',
                ),
                'slug' => array(
                    'type' => 'string',
                    'minLength' => 1,
                    'maxLength' => 200,
                    'description' => 'Pages and posts only.',
                ),
                'parent' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'Pages only: the parent page id (0: top level).',
                ),
                'homepage' => array(
                    'type' => 'boolean',
                    'description' => 'Pages only, with status "publish": make the page the site\'s homepage.',
                ),
                'confirm' => array(
                    'type' => 'boolean',
                    'description' => 'Products only, with post_id: required, since a product keeps no revisions and the tools can\'t read its old description.',
                ),
            ),
            'required' => array(
                'ref',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Cloud\\Blocks_Edit' => array(
        'description' => 'Edit single blocks or sections of an existing page, post or product: insert or replace blocks with refs from blocks_execute, remove blocks, or set block attributes. A product keeps no revisions and its old description can\'t be read by the tools, so saving an edit to one needs confirm: true, and a ref with svg, form, input, style or similar tags keeps them only for a user with unfiltered_html: the tool warns when the saved description lost them. After saving inserted markup into a page or post, the tool reads it back and warns when the site removed such elements.
Read the block paths with blocks_get first. Ops apply in order, each on the tree the previous ones left. dry_run checks them without saving.
Every op with a path (insert before/after, replace, remove, set_attributes) needs expected_modified (the modified value blocks_get returned, or the one the last edit returned): the edit is refused when the post changed since, because paths are positions. Only append and prepend inserts and dry runs go without. The answer lists the blocks each op hit and the new modified value, which the next edit can use. Check them against what you meant.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'description' => 'The id of the page, post or product (blocks_list_posts lists them).',
                ),
                'type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'page',
                        'post',
                        'product',
                    ),
                    'description' => 'page (default), post or product (WooCommerce).',
                ),
                'dry_run' => array(
                    'type' => 'boolean',
                    'description' => 'Check and report the ops without saving.',
                ),
                'confirm' => array(
                    'type' => 'boolean',
                    'description' => 'Products only, unless dry_run: required, since a product keeps no revisions and the tools can\'t read its old description.',
                ),
                'expected_modified' => array(
                    'type' => 'string',
                    'minLength' => 1,
                    'maxLength' => 64,
                    'description' => 'The modified value blocks_get (or your last edit) returned. Required for any op with a path: the edit is refused when the post changed since.',
                ),
                'ops' => array(
                    'type' => 'array',
                    'minItems' => 1,
                    'maxItems' => 20,
                    'description' => 'Applied in order, each on the tree the previous ones left. insert {ref, at: before|after (with path) or append|prepend (without)}; replace {ref, path}; remove {path}; set_attributes {path, attrs, force?}.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'op' => array(
                                'type' => 'string',
                                'enum' => array(
                                    'insert',
                                    'replace',
                                    'remove',
                                    'set_attributes',
                                ),
                            ),
                            'ref' => array(
                                'type' => 'string',
                                'minLength' => 1,
                                'maxLength' => 100,
                                'description' => 'A ref from blocks_execute (tpl_…).',
                            ),
                            'at' => array(
                                'type' => 'string',
                                'enum' => array(
                                    'before',
                                    'after',
                                    'append',
                                    'prepend',
                                ),
                            ),
                            'path' => array(
                                'type' => 'string',
                                'pattern' => '^\\d+(\\.\\d+)*$',
                                'maxLength' => 100,
                                'description' => 'A block path from blocks_get: zero-based indexes joined by dots, e.g. "0.2.1".',
                            ),
                            'attrs' => array(
                                'type' => 'object',
                                'description' => 'set_attributes: attribute name → value (null deletes it).',
                            ),
                            'force' => array(
                                'type' => 'boolean',
                                'description' => 'set_attributes: write the attributes even where the editor will flag the block until it is recovered.',
                            ),
                        ),
                        'required' => array(
                            'op',
                        ),
                    ),
                ),
            ),
            'required' => array(
                'post_id',
                'ops',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Cloud\\Blocks_Get' => array(
        'description' => 'Read the block tree of a page, post or product on this site: each block\'s path, name, attributes and a preview of its HTML, and the post\'s modified value. A tree too long for one reply comes with fewer levels than asked and says so first in `partial`: read the children with path. Use the paths and modified with blocks_edit (a path is a position and moves when the post changes). If modified is null it could not be read, and edits that use paths are refused.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'description' => 'The id of the page, post or product (blocks_list_posts lists them).',
                ),
                'type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'page',
                        'post',
                        'product',
                    ),
                    'description' => 'page (default), post or product (WooCommerce).',
                ),
                'path' => array(
                    'type' => 'string',
                    'pattern' => '^\\d+(\\.\\d+)*$',
                    'maxLength' => 100,
                    'description' => 'Only this block and its children, e.g. "0.2".',
                ),
                'depth' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 10,
                    'description' => 'Levels of nested blocks to expand (default 2).',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Cloud\\Blocks_List_Posts' => array(
        'description' => 'List the pages, posts or WooCommerce products of this site (10 per page), with their ids for blocks_get, blocks_edit and blocks_publish. Default: published pages.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'page',
                        'post',
                        'product',
                    ),
                    'description' => 'page (default), post or product (WooCommerce).',
                ),
                'search' => array(
                    'type' => 'string',
                    'maxLength' => 200,
                ),
                'status' => array(
                    'type' => 'string',
                    'enum' => array(
                        'publish',
                        'draft',
                        'pending',
                        'private',
                        'future',
                        'any',
                    ),
                    'description' => 'Default: published only. any includes drafts. future is for pages and posts, not products.',
                ),
                'page' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Cloud\\Blocks_Site_Styles' => array(
        'description' => 'Read the styles this site\'s block editor offers (color palette, gradients, font families and sizes, spacing sizes, content and wide widths: core\'s, the theme\'s and the saved ones; a width is null when the theme sets none or WordPress does not apply it to a block that inherits the default layout) to use their slugs in blocks, and whether Otter Blocks, Otter Pro\'s blocks and Atomic Wind (an Otter module) are available here.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
);
