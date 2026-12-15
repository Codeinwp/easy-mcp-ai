<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\BuddyPress\\List_Members' => array(
        'description' => 'Lists BuddyPress community members with optional filtering by type and search, paginated via `per_page` (default 20, max 100) and `page`. `include` limits results to the given user IDs while other filters (search, type, pagination) still apply normally. `user_ids`, when passed, overrides all other filters — the result is built from exactly those user IDs only, ignoring search/type/pagination. Returns id, name, profile URL, avatar, and last active date. Requires BuddyPress active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'per_page' => array(
                    'type' => 'integer',
                    'default' => 20,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'default' => 1,
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Search members by name or username.',
                ),
                'type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'newest',
                        'active',
                        'popular',
                        'online',
                        'alphabetical',
                    ),
                    'default' => 'newest',
                ),
                'user_ids' => array(
                    'type' => 'array',
                    'description' => 'Filter to a specific list of user IDs.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'include' => array(
                    'type' => 'array',
                    'description' => 'Limit results to these user IDs.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'exclude' => array(
                    'type' => 'array',
                    'description' => 'Exclude these user IDs from results.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\BuddyPress\\Get_Member' => array(
        'description' => 'Gets a BuddyPress member\'s profile by ID. Required: `id` (the WordPress user ID). Returns the raw BuddyPress REST API member object — key fields: id, name, mention_name, link (profile URL), user_login, registered_date, roles, avatar_urls, last_activity (object with date/timediff), total_friend_count, xprofile (extended profile fields array, if XProfile component enabled), friendship_status (boolean), friendship_status_slug. Use `wp_bp_list_members` to discover member IDs.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The BuddyPress member ID (WordPress user ID).',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\BuddyPress\\List_Activity' => array(
        'description' => 'Lists the BuddyPress sitewide activity stream. Optional: `type` (filter by activity type slug, e.g. activity_update/new_blog_post/friendship_created), `component` (filter by component, e.g. activity/groups/friends), `user_id` (filter by author), `primary_id` (filter by primary object ID, e.g. group ID), `secondary_id` (filter by secondary object ID), `search` (search activity content), `per_page` (default 20), `page`. Returns { activity: [...], page } where each item includes id, type, component, content ({ raw, rendered }), date (+ date_gmt), user_id, and link. Requires BuddyPress Activity component enabled.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'per_page' => array(
                    'type' => 'integer',
                    'default' => 20,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'default' => 1,
                ),
                'type' => array(
                    'type' => 'string',
                    'description' => 'Filter by activity type (e.g. activity_update, new_blog_post).',
                ),
                'component' => array(
                    'type' => 'string',
                    'description' => 'Filter by BuddyPress component (e.g. activity, groups, friends).',
                ),
                'user_id' => array(
                    'type' => 'integer',
                    'description' => 'Filter activity by author user ID.',
                ),
                'primary_id' => array(
                    'type' => 'integer',
                    'description' => 'Filter by primary item ID (e.g. group ID for group activity).',
                ),
                'secondary_id' => array(
                    'type' => 'integer',
                    'description' => 'Filter by secondary item ID.',
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Search term to filter activity content.',
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\BuddyPress\\Create_Activity' => array(
        'description' => 'Posts a new activity item to the BuddyPress activity stream. Required: `content`. Optional: `type` (activity type slug — default "activity_update"; other values include new_blog_post, new_blog_comment, friendship_created), `component` (default "activity"), `primary_item_id` (primary object ID, e.g. group ID for group-scoped activity — you MUST also set `component` to "groups". With the default `component` of "activity" the call does not merely lose group scoping, it FAILS: on any site with the Groups component active BuddyPress routes an activity_update carrying primary_item_id through groups_post_update(), which resolves group_id to 0, refuses, and returns HTTP 500 bp_rest_user_cannot_create_activity), `secondary_item_id`, `hidden` (boolean — hides from sitewide stream, shows only in group/member streams). For an activity_update, which BuddyPress saves without either, a `secondary_item_id` or `hidden: true` is refused: it shows a member\'s update sitewide and hides a group update exactly when the group is not public. Returns { id, type, content }. Requires BuddyPress Activity component enabled.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'content' => array(
                    'description' => 'The activity text to post.',
                    'type' => 'string',
                ),
                'type' => array(
                    'type' => 'string',
                    'default' => 'activity_update',
                ),
                'component' => array(
                    'type' => 'string',
                    'default' => 'activity',
                ),
                'primary_item_id' => array(
                    'type' => 'integer',
                    'description' => 'ID of the primary item being acted on (e.g. group ID). Maps to the BuddyPress REST primary_item_id field.',
                ),
                'secondary_item_id' => array(
                    'type' => 'integer',
                    'description' => 'ID of a secondary item. Refused for an activity_update, which BuddyPress saves without one.',
                ),
                'hidden' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to hide the activity from the global sitewide stream. `true` is refused for an activity_update: BuddyPress shows a member\'s update sitewide and hides a group update exactly when the group is not public.',
                ),
            ),
            'required' => array(
                'content',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\BuddyPress\\Delete_Activity' => array(
        'description' => 'Permanently deletes a BuddyPress activity item from the stream. Required: `id` (the activity item ID — get it from `wp_bp_list_activity`). Deletion is immediate and irreversible. Returns { deleted: true, id }; if BuddyPress\'s read still finds the item afterwards, or does not answer that it is gone, the call is an error. Requires BuddyPress Activity component enabled.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The BuddyPress activity item ID to delete.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\BuddyPress\\List_Groups' => array(
        'description' => 'Lists BuddyPress groups. Optional: `search`, `status` (public/private/hidden — default: all visible to user), `per_page` (default 20), `page`. Returns { groups: [...], page } where each group includes id, name, slug, description, status, total_member_count, date_created, link. Private and hidden groups are only returned if the authenticated user is a member or admin. Requires BuddyPress Groups component enabled.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'per_page' => array(
                    'type' => 'integer',
                    'default' => 20,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'default' => 1,
                ),
                'search' => array(
                    'type' => 'string',
                ),
                'status' => array(
                    'type' => 'string',
                    'enum' => array(
                        'public',
                        'private',
                        'hidden',
                    ),
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\BuddyPress\\Get_Group' => array(
        'description' => 'Gets a single BuddyPress group by ID. Required: `id`. Returns the raw BuddyPress REST API group object — key fields: id, name, slug, link, description (object with raw/rendered), status (public/private/hidden), total_member_count, date_created, creator_id, admins (array of user objects), mods (array of user objects), types, last_activity, avatar_urls. Use `wp_bp_list_groups` to discover group IDs. Requires BuddyPress Groups component enabled.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The BuddyPress group ID.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\BuddyPress\\List_Group_Members' => array(
        'description' => 'Lists members of a BuddyPress group. Required: `group_id`. Optional: `per_page` (default 20), `page`. Returns { members: [...], group_id, page } where each member includes id, name, user_login, avatar_urls, profile_url, role (member/mod/admin), last_activity. Use `wp_bp_list_groups` to find the group_id. Requires BuddyPress Groups component enabled.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'group_id' => array(
                    'type' => 'integer',
                    'description' => 'The BuddyPress group ID whose members to list.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'default' => 20,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'default' => 1,
                ),
            ),
            'required' => array(
                'group_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\BuddyPress\\List_Message_Threads' => array(
        'description' => 'Lists the authenticated user\'s private message threads. Optional: `box` (inbox/sentbox/starred — default "inbox"), `per_page` (default 20), `page`. Returns { threads: [...], page } where each thread includes id, subject, sender info, last message date, message_count, unread_count. Use `wp_bp_get_message_thread` to fetch all messages in a thread. Requires authentication and BuddyPress Messages component enabled.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'per_page' => array(
                    'type' => 'integer',
                    'default' => 20,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'default' => 1,
                ),
                'box' => array(
                    'type' => 'string',
                    'enum' => array(
                        'inbox',
                        'sentbox',
                        'starred',
                    ),
                    'default' => 'inbox',
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\BuddyPress\\Get_Message_Thread' => array(
        'description' => 'Gets a single BuddyPress private message thread by ID, including all messages in the thread. Required: `id` (thread ID — get it from `wp_bp_list_message_threads`). Returns the raw BuddyPress REST API thread object — fields: id, message_id (last message id), last_sender_id, subject ({raw, rendered}), excerpt ({raw, rendered}), message ({raw, rendered} — latest message body), date, date_gmt, unread_count, sender_ids (array), recipients (array of user objects), messages (array — each with id, thread_id, sender_id, subject ({raw,rendered}), message ({raw,rendered}), date_sent), starred_message_ids (when Messages-Star sub-component enabled). Only the authenticated user\'s own threads are accessible. Requires BuddyPress Messages component enabled.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'description' => 'The message thread ID (from wp_bp_list_message_threads).',
                    'type' => 'integer',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
);
