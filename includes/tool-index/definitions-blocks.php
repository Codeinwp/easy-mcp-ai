<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Blocks\\List_Blocks' => array(
        'description' => 'Lists all reusable blocks (synced patterns / wp_block post type). Optional: `search`, `status` (publish/draft/trash — default publish), `per_page` (default 10, max 100), `page`. Returns { blocks: [{ id, title, content, status, date }], total, total_pages, page, per_page }. Reusable blocks are shared across posts — a single block can be embedded in many posts simultaneously.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Items per page (1-100).',
                    'default' => 10,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number for pagination.',
                    'default' => 1,
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Search by keyword.',
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'Filter by status.',
                    'enum' => array(
                        'publish',
                        'draft',
                        'trash',
                    ),
                    'default' => 'publish',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Blocks\\Get_Block' => array(
        'description' => 'Gets a single reusable block (synced pattern / wp_block) by ID. Returns { id, title, content (raw Gutenberg block markup), status, date, modified, slug }. Reusable blocks are embedded by reference in posts — editing one here updates every post that uses it. Use `wp_list_blocks` to find the ID.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'block_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the reusable block to retrieve.',
                ),
            ),
            'required' => array(
                'block_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Blocks\\Create_Block' => array(
        'description' => 'Creates a new reusable block (synced pattern) with the given title and block markup content. Required: `title`, `content`. Optional: `status` (publish/draft — default publish), `slug` (alphanumeric identifier), `meta` (object of meta fields to set). If **Easy MCP AI → Settings → Draft mode** saves new content as drafts (New content or Strict), `status` is silently overridden to `draft` regardless of the value supplied. Content must be valid block markup (e.g. <!-- wp:paragraph --><p>Text</p><!-- /wp:paragraph -->). Plain HTML will be stored but renders as a Classic block.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'title' => array(
                    'type' => 'string',
                    'description' => 'The title for the reusable block.',
                ),
                'content' => array(
                    'type' => 'string',
                    'description' => 'Block markup content (e.g. <!-- wp:paragraph --><p>Text</p><!-- /wp:paragraph -->).',
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'The status for the block.',
                    'enum' => array(
                        'publish',
                        'draft',
                    ),
                    'default' => 'publish',
                ),
                'slug' => array(
                    'type' => 'string',
                    'description' => 'An alphanumeric identifier for the block (slug).',
                ),
                'meta' => array(
                    'type' => 'object',
                    'description' => 'Meta fields to set on the block.',
                ),
            ),
            'required' => array(
                'title',
                'content',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Blocks\\Update_Block' => array(
        'description' => 'Updates an existing reusable block (synced pattern) by ID (PATCH semantics). Required: `block_id`. Optional: `title`, `content` (must be valid Gutenberg block markup — plain HTML becomes a Classic block), `status` (publish/draft). WARNING: changes propagate immediately to every post that embeds this block. Note: unlike `wp_update_post`/`wp_update_page`, passing an empty string for `title` here DOES blank the field rather than preserving the existing value. Returns { id, title, status } — when `content` is supplied, also returns content_format and content_hint fields.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'block_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the reusable block to update.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'New title for the block.',
                ),
                'content' => array(
                    'type' => 'string',
                    'description' => 'New block markup content.',
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'New status for the block.',
                    'enum' => array(
                        'publish',
                        'draft',
                    ),
                ),
            ),
            'required' => array(
                'block_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Blocks\\Delete_Block' => array(
        'description' => 'Deletes a reusable block (synced pattern) by ID. Required: `block_id`. Optional: `force` (default false) — false moves to trash; true permanently deletes. Posts that embed this block will show an error placeholder after deletion. Returns { deleted: true, status, id }: `status` is "trash" when the block was moved to the Trash and "deleted" when it no longer exists, read from what WordPress did, not from `force`; if a plugin stops the trash or the delete, the call is an error. Use `wp_list_blocks` to find the ID.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'block_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the reusable block to delete.',
                ),
                'force' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to bypass the trash and force deletion.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'block_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Blocks\\List_Patterns' => array(
        'description' => 'Lists the block patterns registered on the site — the ready-made block layouts from core, the active theme and plugins that the editor offers in its Patterns inserter (not synced patterns / reusable blocks, which wp_list_blocks covers). Optional filters, all applied locally: `category` (a pattern category slug such as `featured`, `text`, `call-to-action`, `banner`, `posts`), `keyword` (case-insensitive match on title, description and keywords), `source` (where the pattern comes from — `core`, `theme`, `plugin`, `pattern-directory/core`, `pattern-directory/theme`, `pattern-directory/featured`; WordPress records a source only for core and pattern-directory patterns, so for the rest it is derived from the slug prefix: the active theme or its parent → `theme`, anything else → `plugin`), `per_page` (default 20, max 100), `page`. Returns { patterns: [{ slug, title, description, categories, block_types, post_types, source }], total, total_pages, page, per_page } without the block markup. Pass `slug` (a pattern `name`, e.g. `twentytwentyfour/banner-hero`) to get that one pattern with its `content` (block markup ready to insert into a post, page or template) and `required_blocks: [{ name, registered }]` — every block type the markup uses and whether it is registered on this site, so a pattern that depends on a plugin block can be spotted before it is inserted.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'slug' => array(
                    'type' => 'string',
                    'description' => 'A pattern name (e.g. `core/query-standard-posts`, `twentytwentyfour/banner-hero`). Returns that single pattern with its content and required_blocks instead of a list.',
                ),
                'category' => array(
                    'type' => 'string',
                    'description' => 'Keep patterns in this category slug (e.g. `featured`, `text`, `call-to-action`, `banner`, `posts`).',
                ),
                'keyword' => array(
                    'type' => 'string',
                    'description' => 'Case-insensitive match on title, description and keywords.',
                ),
                'source' => array(
                    'type' => 'string',
                    'description' => 'Keep patterns from this source: `core`, `theme`, `plugin`, `pattern-directory/core`, `pattern-directory/theme` or `pattern-directory/featured`. Derived from the slug prefix for patterns that do not declare one (theme patterns → `theme`, others → `plugin`).',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Items per page (1-100).',
                    'default' => 20,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number for pagination.',
                    'default' => 1,
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Blocks\\Get_Post_Blocks' => array(
        'description' => 'Returns the Gutenberg block tree of a post, page or custom post type item as structured data instead of raw markup — read this before editing blocks with `wp_update_post_blocks`. Required: `post_id`. Optional: `post_type` (REST base, default `posts`; e.g. `pages`), `depth` (levels to expand, default 2, max 10), `path` (dot-joined zero-based indexes such as `0.2.1`; returns only that subtree). Paths count addressable blocks only: named blocks and non-empty classic HTML (reported as `core/freeform`); the whitespace gaps between blocks are skipped, so three paragraphs are `0`, `1`, `2`. Returns { post_id, block_count (root blocks), blocks: [{ path, name, attrs, inner_html_preview (first 160 chars of the block\'s own HTML), children_count, children | has_children }], content_sha256, content_bytes } — `children` is present within `depth`, beyond it `has_children` is set instead. A tree too long for one reply is expanded to fewer levels than asked, and the reply then begins with `partial`, which says how many. Reads the raw content with edit context, so the same `edit_post` check as the editor applies. For synced patterns (wp_block posts) use `wp_get_block`. `content_sha256` and `content_bytes` are the SHA-256 (hex) and byte length of post_content as stored: compare them with a later reply to tell whether the content changed without reading it again.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post whose blocks to read.',
                ),
                'post_type' => array(
                    'type' => 'string',
                    'description' => 'REST base of the post type (default "posts"; e.g. "pages", "product"). A post_type slug is also accepted.',
                    'default' => 'posts',
                ),
                'depth' => array(
                    'type' => 'integer',
                    'description' => 'How many levels of nested blocks to expand (1 = root blocks only). Default 2, max 10.',
                    'default' => 2,
                    'minimum' => 1,
                    'maximum' => 10,
                ),
                'path' => array(
                    'type' => 'string',
                    'description' => 'Dot-joined zero-based path of one block, e.g. "0.2.1". Returns only that block and its subtree; depth counts from it.',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Blocks\\Update_Post_Blocks' => array(
        'description' => 'Edits individual Gutenberg blocks inside a post, page or custom post type item without rewriting the whole content. Read the tree with `wp_get_post_blocks` first to get paths. Required: `post_id`, `ops` (applied in order); `dry_run` validates without saving. Each op: `op` = `set_attributes` (merge `attrs` into the block\'s delimiter attributes; a null value deletes a key; only the comment JSON changes. On a block that has saved HTML between its delimiters — most core blocks: heading, paragraph, image, group, buttons — that HTML was generated by the editor from those attributes, so changing any attribute other than `metadata` or `lock` this way leaves the block invalid in the editor (a server render_callback does not change that: core/heading has one and is still validated); such ops are refused unless `force: true`, so use `replace` with the full edited markup. A block whose saved form is empty (self-closing, e.g. `<!-- wp:query /-->`, most Otter blocks) is rendered from its attributes and accepts any declared one), `replace` (swap the block at `path` for the blocks in `content` markup or a registered `pattern_slug`), `insert` (add the blocks from `content`/`pattern_slug` before or after `path`, or append/prepend them to the root list), `remove` (delete the block at `path` with its children). Paths are dot-joined zero-based indexes (`0.2.1`) counting addressable blocks only, and every op addresses the tree AS IT IS after the previous ops (an insert shifts later siblings by one). Before anything is saved, new markup and patterns must use only registered blocks and `set_attributes` keys must match the block type\'s attribute schema and types; otherwise the call fails and the post is untouched. Saves through the same REST route as `wp_update_post`, so `edit_post`, content filtering and revisions apply. Returns { post_id, saved, ops_applied, block_count, warnings, changes, content_sha256, content_bytes (of post_content as stored) }. To edit a synced pattern (wp_block post), use `wp_update_block` instead.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post to edit.',
                ),
                'post_type' => array(
                    'type' => 'string',
                    'description' => 'REST base of the post type (default "posts"; e.g. "pages", "product"). A post_type slug is also accepted.',
                    'default' => 'posts',
                ),
                'ops' => array(
                    'type' => 'array',
                    'description' => 'Operations applied in order. Each addresses the tree as left by the previous op.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'op' => array(
                                'type' => 'string',
                                'description' => 'set_attributes: merge attrs into the block at path. replace: swap the block at path for content/pattern_slug. insert: add content/pattern_slug before/after path, or append/prepend to the root list. remove: delete the block at path.',
                                'enum' => array(
                                    'set_attributes',
                                    'replace',
                                    'insert',
                                    'remove',
                                ),
                            ),
                            'path' => array(
                                'type' => 'string',
                                'description' => 'Dot-joined zero-based path of the target block, e.g. "0.2.1". Required except for insert with at=append|prepend.',
                            ),
                            'attrs' => array(
                                'type' => 'object',
                                'description' => 'set_attributes only: attribute name => value to merge (arbitrary keys; null deletes the key). Keys must exist in the block type\'s attribute schema.',
                            ),
                            'content' => array(
                                'type' => 'string',
                                'description' => 'replace/insert: Gutenberg block markup (<!-- wp:... -->). One or more root blocks; plain HTML is refused.',
                            ),
                            'pattern_slug' => array(
                                'type' => 'string',
                                'description' => 'replace/insert: name of a registered block pattern to use instead of content (e.g. "core/query-standard-posts").',
                            ),
                            'at' => array(
                                'type' => 'string',
                                'description' => 'insert only: before or after the block at path (default after), or append/prepend to the root list (no path).',
                                'enum' => array(
                                    'before',
                                    'after',
                                    'append',
                                    'prepend',
                                ),
                            ),
                            'force' => array(
                                'type' => 'boolean',
                                'description' => 'set_attributes only: write rendering attributes into the delimiter of a block that has editor-generated HTML, even though the editor will flag the block as invalid until it is recovered there. Default false (such ops are refused; use replace instead).',
                                'default' => false,
                            ),
                        ),
                        'required' => array(
                            'op',
                        ),
                    ),
                ),
                'dry_run' => array(
                    'type' => 'boolean',
                    'description' => 'When true, validate and apply the ops in memory and report the outcome without saving.',
                    'default' => false,
                ),
                'expected_content_sha256' => array(
                    'type' => 'string',
                    'description' => 'The content_sha256 a read of this post returned. When sent, the edit is refused, with nothing changed, if the post\'s content is no longer what that read saw (a person or another call saved it since): read it again and make the edit on what it holds now.',
                ),
            ),
            'required' => array(
                'post_id',
                'ops',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Blocks\\List_Block_Types' => array(
        'description' => 'Lists the block types registered on the server (core, theme and plugin blocks) so an agent knows which block names and attributes `wp_update_post_blocks` will accept. Optional: `search` (case-insensitive match on name or title), `name` (exact block name such as `core/paragraph` — returns that type with its full `attributes` schema and `supports`), `category`, `per_page` (default 50, max 200), `page`. Without `name` the list omits `attributes` and `supports` to stay small. Returns { block_types: [{ name, title, description, category, parent, ancestor, editor_only?, post_type?, attributes?, supports? }], total, total_pages, page, per_page, notes? }. Blocks registered only in the editor JavaScript are not listed, except Spectra\'s (`uagb/`), read from Spectra\'s own block list and marked `editor_only: true` (with `post_type`, such a type is accepted only in a post of that type); their attributes, and those of GenerateBlocks\' older blocks, are names with their defaults, and the `easy_mcp_ai_block_attribute_schema` filter lets a plugin add another block\'s. `notes` says how to write the GenerateBlocks and Spectra blocks listed. Synced patterns (wp_block posts) are content, not block types — see `wp_list_blocks`.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'search' => array(
                    'type' => 'string',
                    'description' => 'Case-insensitive match on the block name or title.',
                ),
                'name' => array(
                    'type' => 'string',
                    'description' => 'Exact block name (e.g. "core/paragraph"). Returns that type with attributes and supports.',
                ),
                'category' => array(
                    'type' => 'string',
                    'description' => 'Block category slug (e.g. "text", "media", "design", "widgets", "theme", "embed").',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Items per page (1-200).',
                    'default' => 50,
                    'minimum' => 1,
                    'maximum' => 200,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number for pagination.',
                    'default' => 1,
                ),
            ),
        ),
    ),
);
