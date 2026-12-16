<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Comments\\Get_Comment' => array(
        'description' => 'Gets a single WordPress comment by ID. Returns { id, post (post ID), author_name, author_email, content (raw), status (approved/hold/spam/trash/post-trashed), date, parent (0 if top-level), link, author (user ID, 0 for a guest), author_url, author_ip, author_user_agent, date_gmt, type (comment, pingback, trackback, note or a custom type), karma, comment_approved (the raw stored value: "1", "0", "spam", "trash" or "post-trashed") }. Use `wp_list_comments` to discover comment IDs.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'comment_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the comment to retrieve.',
                ),
            ),
            'required' => array(
                'comment_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Comments\\Create_Comment' => array(
        'description' => 'Creates a new WordPress comment. Required: `post` (the post/page ID to comment on), `content`. Optional: `author_name`, `author_email`, `status` (approve/hold/spam/trash — default "hold" pending moderation; authenticated users may be auto-approved per site settings), `author_url`, `author_ip` (default: the address of the MCP request), `author_user_agent`, `date` (site time) or `date_gmt` (UTC), ISO 8601, not both — default now, `parent` (the comment ID this replies to; it must be on the same post and not a block editor note), `author` (user ID to attribute the comment to; WordPress then fills author_name, author_email and author_url from that user unless you pass them; with no author fields at all the comment is attributed to the connected user), `meta` (object of comment meta; only keys registered for the REST API persist, dropped keys are reported as meta_ignored). Returns { id, post_id, status, date } (plus meta_ignored and notice when a meta key was not saved). Use `wp_get_comment` to fetch the full comment record after creation, and `wp_reply_to_comment` to reply as the connected user the way the Comments screen does.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post to comment on.',
                ),
                'content' => array(
                    'type' => 'string',
                    'description' => 'The content for the comment. HTML is allowed; WordPress removes what your account may not post.',
                ),
                'author_name' => array(
                    'type' => 'string',
                    'description' => 'The name of the comment author.',
                ),
                'author_email' => array(
                    'type' => 'string',
                    'description' => 'The email of the comment author.',
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'The status for the comment.',
                    'enum' => array(
                        'approve',
                        'hold',
                        'spam',
                        'trash',
                    ),
                ),
                'author_url' => array(
                    'type' => 'string',
                    'description' => 'The URL of the comment author.',
                ),
                'author_ip' => array(
                    'type' => 'string',
                    'description' => 'The IP address to record for the comment author. Default: the address of the MCP request.',
                ),
                'author_user_agent' => array(
                    'type' => 'string',
                    'description' => 'The user agent to record for the comment author.',
                ),
                'date' => array(
                    'type' => 'string',
                    'description' => 'When the comment was posted, in the site\'s timezone, ISO 8601 (e.g. "2026-01-01T10:00:00"). Default now. Do not combine with date_gmt.',
                ),
                'date_gmt' => array(
                    'type' => 'string',
                    'description' => 'When the comment was posted, in UTC, ISO 8601. Default now. Do not combine with date.',
                ),
                'parent' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the comment this one replies to (0 or omitted for a top-level comment). It must exist, be on the same post and not be a block editor note.',
                    'minimum' => 0,
                ),
                'author' => array(
                    'type' => 'integer',
                    'description' => 'The user ID to attribute the comment to. WordPress fills author_name, author_email and author_url from that user unless they are passed too.',
                    'minimum' => 1,
                ),
                'meta' => array(
                    'type' => 'object',
                    'description' => 'Comment meta key-value pairs. Only keys registered for the REST API persist; dropped keys are reported back as meta_ignored.',
                ),
            ),
            'required' => array(
                'post',
                'content',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Comments\\Update_Comment' => array(
        'description' => 'Updates an existing WordPress comment (PATCH semantics). Required: `comment_id`, plus at least one field to change: `content`, `status` (approve/hold/spam/trash — use "approve" to approve a pending comment, "hold" to return it to moderation, "spam" to mark as spam, "trash" to soft-delete), `author_name`, `author_email`, `author_url` (an empty string clears these three), `author_ip`, `author_user_agent`, `date` (site time) or `date_gmt` (UTC), ISO 8601, not both, `parent` (comment ID to thread under, on the same post; 0 makes it top-level), `post` (move the comment to another post; replies to it stay where they are), `author` (user ID; WordPress also sets author_name, author_email and author_url from that user unless you pass them), `meta` (object of comment meta; only keys registered for the REST API persist, dropped keys are reported as meta_ignored). The commenter\'s IP address and user agent are kept unless you pass new ones. Returns { id, status, changed } — changed is false when the call left the comment exactly as it was (plus meta_ignored and notice when a meta key was not saved). Use `wp_get_comment` to retrieve the full updated comment. To permanently delete use `wp_delete_comment` with force=true. For moderation alone there are dedicated tools: `wp_approve_comment`, `wp_unapprove_comment`, `wp_spam_comment`, `wp_unspam_comment`, `wp_trash_comment`, `wp_untrash_comment`, `wp_bulk_moderate_comments`, and `wp_reply_to_comment` to reply.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'comment_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the comment to update.',
                ),
                'content' => array(
                    'type' => 'string',
                    'description' => 'The new content for the comment. HTML is allowed; WordPress removes what your account may not post.',
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'The new status for the comment.',
                    'enum' => array(
                        'approve',
                        'hold',
                        'spam',
                        'trash',
                    ),
                ),
                'author_name' => array(
                    'type' => 'string',
                    'description' => 'The new display name of the comment author. An empty string clears it.',
                ),
                'author_email' => array(
                    'type' => 'string',
                    'description' => 'The new email of the comment author. An empty string clears it.',
                ),
                'author_url' => array(
                    'type' => 'string',
                    'description' => 'The new URL of the comment author. An empty string clears it.',
                ),
                'author_ip' => array(
                    'type' => 'string',
                    'description' => 'A new IP address for the comment author. Omit it to keep the stored address.',
                ),
                'author_user_agent' => array(
                    'type' => 'string',
                    'description' => 'A new user agent for the comment author. Omit it to keep the stored one; it cannot be cleared.',
                ),
                'date' => array(
                    'type' => 'string',
                    'description' => 'The new date of the comment in the site\'s timezone, ISO 8601 (e.g. "2026-01-01T10:00:00"). Do not combine with date_gmt.',
                ),
                'date_gmt' => array(
                    'type' => 'string',
                    'description' => 'The new date of the comment in UTC, ISO 8601. Do not combine with date.',
                ),
                'parent' => array(
                    'type' => 'integer',
                    'description' => 'The comment ID to thread this one under, which must be on the same post (the new one when post is passed) and must not be this comment, one of its replies or a block editor note. 0 makes it a top-level comment.',
                    'minimum' => 0,
                ),
                'post' => array(
                    'type' => 'integer',
                    'description' => 'Move the comment to this post ID. Replies to it stay on the old post; pass parent too if the comment itself is a reply.',
                    'minimum' => 1,
                ),
                'author' => array(
                    'type' => 'integer',
                    'description' => 'The user ID to attribute the comment to. WordPress also sets author_name, author_email and author_url from that user unless they are passed too.',
                    'minimum' => 1,
                ),
                'meta' => array(
                    'type' => 'object',
                    'description' => 'Comment meta key-value pairs to set. Only keys registered for the REST API persist; dropped keys are reported back as meta_ignored.',
                ),
            ),
            'required' => array(
                'comment_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Comments\\Delete_Comment' => array(
        'description' => 'Deletes a WordPress comment by ID. Required: `comment_id`. Optional: `force` (default false) — false moves to trash (status becomes "trash", recoverable via `wp_update_comment` setting status="approve"); true permanently deletes (irreversible). Deleting a comment does not delete its replies — WordPress reparents child comments to the deleted comment\'s parent. Returns { deleted: true, status, id }: `status` is "trash" when the comment was moved to the Trash and "deleted" when it no longer exists, read from what WordPress did, not from `force`; if a plugin stops the trash or the delete, the call is an error.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'comment_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the comment to delete.',
                ),
                'force' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to bypass the trash and force deletion. Default is false.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'comment_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Comments\\Approve_Comment' => array(
        'description' => 'Approves a WordPress comment (status becomes "approved"), the same as Approve on the Comments screen. Required: `comment_id`. Works from pending, spam or trash. If the comment is already approved nothing is written and `changed` is false. Returns the comment in the same shape as `wp_get_comment` — { id, post, author_name, author_email, content (raw), status, date, parent, link } — plus `changed` (bool). The caller must be able to edit the post the comment belongs to (WordPress\'s edit_comment check, as in wp-admin); otherwise the call is refused before anything is written. Related: `wp_unapprove_comment`, `wp_bulk_moderate_comments` for many comments, `wp_update_comment` to edit the text, `wp_list_comments` with status="hold" to find the moderation queue.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'comment_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the comment to approve.',
                ),
            ),
            'required' => array(
                'comment_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Comments\\Unapprove_Comment' => array(
        'description' => 'Unapproves a WordPress comment — returns it to the moderation queue (status becomes "hold"), the same as Unapprove on the Comments screen. Required: `comment_id`. If the comment is already pending nothing is written and `changed` is false. Returns the comment in the same shape as `wp_get_comment` — { id, post, author_name, author_email, content (raw), status, date, parent, link } — plus `changed` (bool). The caller must be able to edit the post the comment belongs to (WordPress\'s edit_comment check, as in wp-admin); otherwise the call is refused before anything is written. Related: `wp_approve_comment`, `wp_bulk_moderate_comments`, `wp_get_comment`.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'comment_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the comment to unapprove (return to pending).',
                ),
            ),
            'required' => array(
                'comment_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Comments\\Spam_Comment' => array(
        'description' => 'Marks a WordPress comment as spam (status becomes "spam"), the same as Spam on the Comments screen; WordPress remembers the previous status so `wp_unspam_comment` can restore it, and spam plugins such as Akismet are notified through core\'s hooks. Required: `comment_id`. If the comment is already spam nothing is written and `changed` is false. Returns the comment in the same shape as `wp_get_comment` — { id, post, author_name, author_email, content (raw), status, date, parent, link } — plus `changed` (bool). The caller must be able to edit the post the comment belongs to (WordPress\'s edit_comment check, as in wp-admin); otherwise the call is refused before anything is written. Related: `wp_unspam_comment`, `wp_bulk_moderate_comments`, `wp_delete_comment` for permanent deletion.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'comment_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the comment to mark as spam.',
                ),
            ),
            'required' => array(
                'comment_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Comments\\Unspam_Comment' => array(
        'description' => 'Removes a WordPress comment from spam (Not Spam on the Comments screen), restoring the status it had before it was marked as spam — usually approved or pending (pending when no previous status was recorded). Required: `comment_id`. Only acts on a comment currently in spam: for any other comment nothing is written and `changed` is false. Returns the comment in the same shape as `wp_get_comment` — { id, post, author_name, author_email, content (raw), status, date, parent, link } — plus `changed` (bool). The caller must be able to edit the post the comment belongs to (WordPress\'s edit_comment check, as in wp-admin); otherwise the call is refused before anything is written. Related: `wp_spam_comment`, `wp_approve_comment`, `wp_list_comments` with status="spam".',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'comment_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the spam comment to restore.',
                ),
            ),
            'required' => array(
                'comment_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Comments\\Trash_Comment' => array(
        'description' => 'Moves a WordPress comment to the Trash (status becomes "trash"; recoverable with `wp_untrash_comment` until WordPress empties the Trash). Required: `comment_id`. Never deletes permanently: when the site has trash disabled (EMPTY_TRASH_DAYS = 0, where WordPress would delete instead of trashing) the call is refused and nothing changes — use `wp_delete_comment` with force=true for permanent deletion. If the comment is already in the Trash nothing is written and `changed` is false. Returns the comment in the same shape as `wp_get_comment` — { id, post, author_name, author_email, content (raw), status, date, parent, link } — plus `changed` (bool). The caller must be able to edit the post the comment belongs to (WordPress\'s edit_comment check, as in wp-admin); otherwise the call is refused before anything is written. Related: `wp_untrash_comment`, `wp_bulk_moderate_comments`.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'comment_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the comment to move to the Trash.',
                ),
            ),
            'required' => array(
                'comment_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Comments\\Untrash_Comment' => array(
        'description' => 'Restores a WordPress comment from the Trash (Restore on the Comments screen), returning it to the status it had before it was trashed — approved, pending or spam (pending when no previous status was recorded). Required: `comment_id`. Only acts on a comment currently in the Trash: for any other comment nothing is written and `changed` is false. Returns the comment in the same shape as `wp_get_comment` — { id, post, author_name, author_email, content (raw), status, date, parent, link } — plus `changed` (bool). The caller must be able to edit the post the comment belongs to (WordPress\'s edit_comment check, as in wp-admin); otherwise the call is refused before anything is written. Related: `wp_trash_comment`, `wp_list_comments` with status="trash".',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'comment_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the trashed comment to restore.',
                ),
            ),
            'required' => array(
                'comment_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Comments\\Reply_To_Comment' => array(
        'description' => 'Replies to a WordPress comment as the connected user, the same as Reply on the Comments screen: the new comment is posted on the same post as the parent, threaded under it, and authored by the user the API key or OAuth grant belongs to (there is no way to reply as someone else). Required: `comment_id` (the comment being replied to), `content` (the reply text; WordPress removes HTML your account may not post). Optional: `approve_parent` (default false) — when the parent comment is pending, approve it too ("Approve and Reply"); ignored when the parent is not pending. The caller must be able to edit the post (WordPress\'s edit_post check, as in wp-admin). Refused when the post is a draft, pending review or in the Trash, when its comments are closed, when the parent comment is spam or trashed, and when the content is empty. The reply is approved automatically, as WordPress does for moderators. Returns the new reply in the same shape as `wp_get_comment` — { id, post, author_name, author_email, content (raw), status, date, parent, link } — plus `parent_approved` (bool) when approve_parent was requested. Related: `wp_approve_comment`, `wp_create_comment` for a new top-level comment, `wp_update_comment` to edit a reply.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'comment_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the comment to reply to. The reply is posted on the same post.',
                ),
                'content' => array(
                    'type' => 'string',
                    'description' => 'The reply text. HTML is allowed; WordPress removes what your account may not post.',
                ),
                'approve_parent' => array(
                    'type' => 'boolean',
                    'description' => 'When the parent comment is pending, approve it as well ("Approve and Reply"). Ignored when the parent is not pending.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'comment_id',
                'content',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Comments\\Bulk_Moderate_Comments' => array(
        'description' => 'Moderates up to 100 WordPress comments in one call, like the Bulk actions menu on the Comments screen. Required: `comment_ids` (array of comment IDs, 1–100; duplicates are ignored), `action` — "approve", "unapprove" (back to pending), "spam" or "trash". Each comment is handled on its own: one that is missing, that the caller may not edit (WordPress\'s edit_comment check — the caller must be able to edit the comment\'s post), or whose post is in the Trash is reported with an `error` and the rest still run. A comment already in the target status is not rewritten and reports changed=false. "trash" never deletes permanently: on a site with trash disabled (EMPTY_TRASH_DAYS = 0) the whole call is refused before anything changes — use `wp_delete_comment` with force=true instead. Returns { action, requested (unique IDs), changed (how many comments actually changed), results: [{ id, status, changed } or { id, error }] }. For one comment use `wp_approve_comment`, `wp_unapprove_comment`, `wp_spam_comment` or `wp_trash_comment`; to undo spam or trash use `wp_unspam_comment` / `wp_untrash_comment`; `wp_list_comments` finds the IDs (status="hold" for the moderation queue); `wp_get_comment` reads one back.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'comment_ids' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'minItems' => 1,
                    'maxItems' => 100,
                    'description' => 'IDs of the comments to moderate (1–100). Duplicates are ignored.',
                ),
                'action' => array(
                    'type' => 'string',
                    'enum' => array(
                        'approve',
                        'unapprove',
                        'spam',
                        'trash',
                    ),
                    'description' => 'What to do with every listed comment: "approve", "unapprove" (return to pending), "spam" or "trash".',
                ),
            ),
            'required' => array(
                'comment_ids',
                'action',
            ),
        ),
    ),
);
