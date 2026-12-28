<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\History\\History_List' => array(
        'description' => 'List change-history entries for write operations performed via MCP. Filter by object, tool, user, or date range. Returns summaries only — call wp_history_get to see before/after payloads. Each item names its object in `object_title` (post or product title, term name, user display name; null when the object is gone, when you may not read it, or when more than five inherit attachments that each have a parent run in a row starting with it, following post_parent, or they loop (a cycle); callers with `easy_mcp_ai_view_all_history` are not refused for any reason but a gone object) and its user in `user_login`. Non-admin callers (without the `easy_mcp_ai_view_all_history` capability) cannot view other users\' history: any `wp_user_id` filter they pass is silently overridden and pinned to their own user ID, with no error or notice.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'object_type' => array(
                    'type' => 'string',
                    'description' => 'Filter by object type. Core content: post, term, user, comment, option. Term assignments: object_terms (object_id "{post_id}:{taxonomy}", before/after term_ids). Custom fields: meta (post meta), term_meta, user_meta, comment_meta. Network settings: site_option. WooCommerce: wc_product, wc_order. BuddyPress: bp_activity. Raw database capture: db_row (full before/after) and db_sql (statement only). Remote services: external. Free-form string rather than an enum, so a type added in a later release does not break existing callers.',
                ),
                'object_id' => array(
                    'type' => 'string',
                ),
                'tool_name' => array(
                    'type' => 'string',
                ),
                'wp_user_id' => array(
                    'type' => 'integer',
                    'description' => 'Filter by originating user ID. Non-admin callers cannot filter by another user\'s ID — this is silently overridden with their own user ID.',
                ),
                'oauth_client_id' => array(
                    'type' => 'string',
                ),
                'auth_source' => array(
                    'type' => 'string',
                    'enum' => array(
                        'legacy',
                        'oauth',
                    ),
                ),
                'action' => array(
                    'type' => 'string',
                    'enum' => array(
                        'create',
                        'update',
                        'delete',
                    ),
                ),
                'audit_id' => array(
                    'type' => 'integer',
                    'description' => 'Filter to one MCP request audit id.',
                ),
                'since' => array(
                    'type' => 'string',
                    'description' => 'GMT datetime, e.g. 2026-05-01 00:00:00',
                ),
                'until' => array(
                    'type' => 'string',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 200,
                    'default' => 50,
                ),
                'offset' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'default' => 0,
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\History\\History_Get' => array(
        'description' => 'Get one change-history entry by id, including before/after payloads. For a post, page or media entry whose body changed or that was permanently deleted, `content_before` is the body BEFORE the change; when it cannot be given, `content_before_unavailable` says why. `revision_content` is the body AFTER the change (the revision WordPress saved with it; for a post it keeps no revisions of, `post_content` in `after_value`). Body text (`content_before`, `revision_content`, `post_content` or `post_content_filtered` in either payload, also of a raw `db_row` entry of the posts table, a WooCommerce product\'s `description`, and the value of a page builder\'s layout meta such as `_elementor_data`) is shown only when you can edit the post now, as WordPress shows a post\'s revisions only to its editors; when it is withheld, `content_before_unavailable`, `revision_content_unavailable` or `post_content_withheld` says so. `unrecoverable`, when present, maps each value this entry cannot give back to a reason: redacted, truncated, value_unavailable (path "*" means the whole previous state), not_stored, revision_gone or not_recorded. Non-admin callers (without the `easy_mcp_ai_view_all_history` capability) can only fetch entries they originated; entries belonging to another user are reported as "not found" rather than a permission error. The `ip_address` field is included only for callers with `easy_mcp_ai_view_all_history` (admins).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'description' => 'The change-log row ID, as returned by wp_history_list.',
                    'type' => 'integer',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\History\\History_Diff' => array(
        'description' => 'Diff two change-history entries (or one entry against current live state if "id_b" is omitted). Returns per-field before/after for keys that differ. Both entries must refer to the same object_type and object_id, or the call fails with an error. Non-admin callers (without the `easy_mcp_ai_view_all_history` capability) can only diff entries they originated. Sensitive fields (e.g. passwords, emails) are shown as the literal string "[REDACTED]" on both sides rather than their real values. When comparing against live state, the current value cannot always be read — the object type may have no live reader, the plugin that owns it may be inactive, or reading it may need a capability the caller lacks. In that case the response carries "live_state": "unreadable" with an empty "diff" and a "note" explaining why: an empty diff there means no comparison was made, NOT that nothing changed. An "explanations" object may also be present: these are notes the log recorded about the entry itself (e.g. why a post\'s previous body text is not recoverable), not fields of the object, so they are reported separately rather than compared. A "not_compared" object may also be present, on either kind of comparison: it maps each field that could not be compared to the reason why — it appears on only ONE side (recorded but not returned by the live reader, present now but never captured, or recorded in only one of the two entries), or a term-assignment entry holds no comparable set (it could not read the set when it was recorded, or an earlier version recorded only the terms an addition named). Those fields were not compared at all, so their absence from "diff" is a limit of the comparison, not evidence that the object did or did not change. Stored body text (`post_content` of a post, media or raw `db_row` posts entry, a product\'s `description`, a page builder\'s layout meta such as `_elementor_data`) is compared only when the caller can edit the post now; otherwise it is left out and "post_content_withheld" says why.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id_a' => array(
                    'type' => 'integer',
                    'description' => 'Older history entry id',
                ),
                'id_b' => array(
                    'type' => 'integer',
                    'description' => 'Newer history entry id (optional; defaults to live state)',
                ),
            ),
            'required' => array(
                'id_a',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\History\\History_Apply' => array(
        'description' => 'Apply change history to put back what an AI client updated or deleted: give `entry_id` for one entry, or `audit_id` for every entry one MCP call wrote (newest first, at most 50). Each value is written back by calling the ordinary tools (wp_update_post, wp_add_post_terms, wp_create_term, wp_update_term, wp_update_post_meta, wp_update_comment, wp_untrash_comment, wp_update_site_settings and others) under their normal permission checks — nothing here can do what those tools would refuse. Never deletes: an entry that records a creation is skipped and names the delete tool, except the first site icon or logo, put back by writing 0 (no image); a first logo is refused instead while the theme\'s own logo setting names one, which 0 would hide. Refuses an entry when the object has changed since it was recorded, or cannot be read, unless `force` is true. A recreated post, term or comment gets a new ID, which later entries in the same call use. Run with `dry_run: true` first to see the planned tool calls, what cannot be restored, and any drift. Returns `entries` (per entry: status restored / partial / refused / skipped / incidental / failed / needs_approval / not_run — `incidental` is WordPress\'s own bookkeeping such as the trash record or a category-hierarchy cache, nothing lost, or a Yoast image id, which follows the image URL —, the tools called, `new_id`, `not_restored` with reasons, `drift`) and a `summary`. Read an entry first with wp_history_get.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'entry_id' => array(
                    'type' => 'integer',
                    'description' => 'One change-history entry id, as wp_history_list returns it. Give this or audit_id, not both.',
                ),
                'audit_id' => array(
                    'type' => 'integer',
                    'description' => 'The audit id of one MCP call: every entry that call wrote is applied, newest first. Give this or entry_id, not both.',
                ),
                'dry_run' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Plan and check only: report the tool calls that would run, what cannot be restored, and any drift. Writes nothing.',
                ),
                'force' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Write even when an object has changed since the entry was recorded, or its current state cannot be read. Overwrites those later changes.',
                ),
            ),
            'required' => array(),
        ),
    ),
);
