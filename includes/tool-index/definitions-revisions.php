<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Revisions\\List_Revisions' => array(
        'description' => 'Lists all saved revisions of a WordPress post. Required: `post_id`. Optional: `per_page` (default 10, max 100), `page`. Returns { revisions: [{ id, author, date, title, excerpt, content_length }], post_id, total, total_pages, page, per_page } and, for a post WordPress keeps no revisions of, a `notice` saying so — `content_length` is the character count of the revision content (full content is omitted for performance; use `wp_get_revision` with both `post_id` + `revision_id` to read full content). To restore a revision, use `wp_restore_revision` (preferred) rather than manually copying its `title`, `content`, and `excerpt` into `wp_update_post`. This tool is listed as `read` regardless of the parent post\'s type, but WordPress requires edit-level access on that specific parent (edit_posts for posts, edit_pages for pages, or a CPT\'s own capability) — a low-privilege caller may still see a permission error depending on which post_id is targeted.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post to retrieve revisions for.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of revisions to return (1-100).',
                    'default' => 10,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number for pagination.',
                    'default' => 1,
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Revisions\\Get_Revision' => array(
        'description' => 'Gets a single post revision by ID. Required: `post_id` (the parent post ID) AND `revision_id` (the specific revision ID). Returns { id, author (user ID), date, title, content (raw markup), excerpt }. To restore a revision, use `wp_restore_revision` (preferred) rather than manually copying its `title`, `content`, and `excerpt` into `wp_update_post`. Use `wp_list_revisions` to discover revision IDs for a post. This tool is listed as `read` regardless of the parent post\'s type, but WordPress requires edit-level access on that specific parent (edit_posts for posts, edit_pages for pages, or a CPT\'s own capability) — a low-privilege caller may still see a permission error depending on which post_id is targeted.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the parent post.',
                ),
                'revision_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the revision to retrieve.',
                ),
            ),
            'required' => array(
                'post_id',
                'revision_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Revisions\\Delete_Revision' => array(
        'description' => 'Permanently deletes one post revision, but only where the site\'s own code allows it: WordPress core refuses to delete single revisions for every user, administrators included, to protect post history, so on a standard site this always fails and no role or Easy MCP setting changes that. To go back to an older version use wp_restore_revision; to limit how many revisions are kept, set WP_POST_REVISIONS in wp-config.php; a database-cleanup plugin or WP-CLI can purge old ones. Required: `post_id` and `revision_id` (both from `wp_list_revisions`). Returns { deleted: true, revision_id, post_id }; if a plugin stops the delete, the call is an error.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the parent post.',
                ),
                'revision_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the revision to delete.',
                ),
            ),
            'required' => array(
                'post_id',
                'revision_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Revisions\\Restore_Revision' => array(
        'description' => 'Restores a post to a specific revision. The current post state becomes a new revision (so the restore is itself undoable). Required: `revision_id`. Returns { restored, post_id, revision_id, content_sha256, content_bytes (of post_content as stored) }, plus `content_filtered: true` when WordPress filtered HTML out of the restored content because you cannot post unfiltered HTML. Note: WordPress core\'s `wp_restore_post_revision()` returns the parent post ID, not a revision ID. If you need the latest revision ID created as a side effect, call `wp_list_revisions` after this tool. Verifies edit_post capability on the parent post before restoring, and refuses, with nothing written, while another user has the post open in an editor (as WordPress\'s own restore does) or when the page builder that made the post does not let this account edit it. On an Elementor page it also clears Elementor\'s CSS and element cache for that page, which would otherwise keep showing the old version for up to a day, and reports it as `elementor_cache`. On a Breakdance or Oxygen 6 page it also puts back the layout kept in the revision, through the builder\'s own save, and on a Brizy page has Brizy compile the layout Brizy put back on Brizy\'s compile server, so the page shows it, and on a Themify Builder page saves the layout kept in the revision through Themify, and on a Cornerstone page Cornerstone puts back the copy it kept in the revision; each is reported as `layout` (an Oxygen Classic page keeps its layout, which WordPress revisions do not hold); `restored` is false when that layout could not be put back (`layout.note` says why). A post a plugin stores its own settings in (a WPForms form or template, a Meta Box or ACF definition) is refused, with nothing written, for an account without the unfiltered_html capability: WordPress would rewrite any HTML in it on save, which can leave those settings unreadable.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'revision_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the revision to restore.',
                ),
            ),
            'required' => array(
                'revision_id',
            ),
        ),
    ),
);
