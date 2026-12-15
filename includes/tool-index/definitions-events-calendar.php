<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Events_Calendar\\List_Events' => array(
        'description' => 'Lists events from The Events Calendar with optional filtering by date range, venue, organizer, category, tag, post status, featured flag, and search. `per_page` is capped at 50 (TEC hard limit). Returns id, title, start_date, end_date, all_day, venue, organizer, and permalink. Note: `organizer` in the result is only the first organizer\'s name, even if the event has multiple organizers. Requires The Events Calendar plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of events per page (TEC caps this at 50).',
                    'default' => 10,
                    'minimum' => 1,
                    'maximum' => 50,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number.',
                    'default' => 1,
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Search term to filter events.',
                ),
                'start_date' => array(
                    'type' => 'string',
                    'description' => 'Filter events starting on or after this date (YYYY-MM-DD).',
                ),
                'end_date' => array(
                    'type' => 'string',
                    'description' => 'Filter events ending on or before this date (YYYY-MM-DD).',
                ),
                'venue' => array(
                    'type' => 'integer',
                    'description' => 'Filter by venue ID.',
                ),
                'organizer' => array(
                    'type' => 'integer',
                    'description' => 'Filter by organizer ID.',
                ),
                'categories' => array(
                    'type' => 'array',
                    'description' => 'Filter by event category term IDs.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'tags' => array(
                    'type' => 'array',
                    'description' => 'Filter by event tag term IDs.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'featured' => array(
                    'type' => 'boolean',
                    'description' => 'Limit results to featured events only.',
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'One status, or several joined by commas ("publish,draft"). Omit it, or pass "any", to get every status except trash.',
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Events_Calendar\\Get_Event' => array(
        'description' => 'Gets a single event from The Events Calendar by ID. Required: `id`. Returns the raw TEC REST API event object — key fields: id, title, description, start_date (YYYY-MM-DD HH:MM:SS), end_date, all_day (boolean), url (event permalink), status, cost (string), categories (array), tags (array), venue (object with id/venue/address/city/state/zip/country/phone/website), organizer (array of objects with id/organizer/phone/website/email), timezone. Requires The Events Calendar plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The event post ID.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Events_Calendar\\Create_Event' => array(
        'description' => 'Creates a new event in The Events Calendar. Required: title, start_date, end_date (YYYY-MM-DD HH:MM:SS format). Optional: description, venue, organizer, all_day, cost, url, status. Returns { id, title, start_date, end_date, url, status } (`status` as saved: a draft while Draft mode saves new content as drafts). Requires The Events Calendar plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'title' => array(
                    'type' => 'string',
                    'description' => 'The event title.',
                ),
                'start_date' => array(
                    'type' => 'string',
                    'description' => 'Event start date and time (YYYY-MM-DD HH:MM:SS).',
                ),
                'end_date' => array(
                    'type' => 'string',
                    'description' => 'Event end date and time (YYYY-MM-DD HH:MM:SS).',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'Event description.',
                ),
                'all_day' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the event is an all-day event.',
                    'default' => false,
                ),
                'venue' => array(
                    'type' => 'integer',
                    'description' => 'Venue post ID.',
                ),
                'organizer' => array(
                    'type' => 'array',
                    'description' => 'Array of organizer post IDs. Pass a single ID as a one-element array.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'cost' => array(
                    'type' => 'string',
                    'description' => 'Event cost.',
                ),
                'url' => array(
                    'type' => 'string',
                    'description' => 'Event website URL.',
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'Event post status.',
                    'enum' => array(
                        'publish',
                        'draft',
                        'pending',
                    ),
                    'default' => 'draft',
                ),
            ),
            'required' => array(
                'title',
                'start_date',
                'end_date',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Events_Calendar\\Update_Event' => array(
        'description' => 'Updates an existing event in The Events Calendar. Only the fields you send change; every other field keeps its value. Required: `id` (event post ID). Optional: `title`, `start_date` and `end_date` (YYYY-MM-DD HH:MM:SS, in the event\'s timezone; either may be sent alone), `description` (HTML allowed), `all_day` (boolean), `timezone` (e.g. "America/New_York"), `venue` (venue ID — use `wp_tec_list_venues`), `organizer` (array of organizer IDs — use `wp_tec_list_organizers`; an empty array removes every organizer), `cost` (string, e.g. "10.00"), `url` (event website URL — sets the event\'s "website" field), `status` (publish/draft/pending; publish needs permission to publish events and is refused without it, since The Events Calendar would quietly save the event as pending), `image` (attachment ID of the featured image; 0 removes it), `featured`, `sticky`, `show_map`, `show_map_link`, `hide_from_listings` (booleans). Returns { id, title, start_date, end_date, url, status } (`status` as saved). Note: the returned `url` is the event\'s permalink, NOT the website URL you set via the input `url` param — same field name, different meaning on input vs output. Requires The Events Calendar plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The event post ID.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'The event title.',
                ),
                'start_date' => array(
                    'type' => 'string',
                    'description' => 'Event start date and time (YYYY-MM-DD HH:MM:SS).',
                ),
                'end_date' => array(
                    'type' => 'string',
                    'description' => 'Event end date and time (YYYY-MM-DD HH:MM:SS).',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'Event description. HTML is allowed and filtered by WordPress for the calling user.',
                ),
                'all_day' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the event is an all-day event.',
                ),
                'timezone' => array(
                    'type' => 'string',
                    'description' => 'Event timezone, as a PHP timezone name (e.g. "America/New_York") or a UTC offset (e.g. "UTC+2").',
                ),
                'venue' => array(
                    'type' => 'integer',
                    'description' => 'Venue post ID.',
                ),
                'organizer' => array(
                    'type' => 'array',
                    'description' => 'Array of organizer post IDs. Pass a single ID as a one-element array. An empty array removes every organizer.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'cost' => array(
                    'type' => 'string',
                    'description' => 'Event cost.',
                ),
                'url' => array(
                    'type' => 'string',
                    'description' => 'Event website URL.',
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'Event post status.',
                    'enum' => array(
                        'publish',
                        'draft',
                        'pending',
                    ),
                ),
                'image' => array(
                    'type' => 'integer',
                    'description' => 'Attachment ID of an image in the media library to use as the featured image. 0 removes the featured image.',
                ),
                'featured' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the event is featured.',
                ),
                'sticky' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the event is sticky (pinned) in month view.',
                ),
                'show_map' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the venue map is shown on the event page.',
                ),
                'show_map_link' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the venue map link is shown on the event page.',
                ),
                'hide_from_listings' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the event is hidden from event listings.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Events_Calendar\\Delete_Event' => array(
        'description' => 'Moves an event to the Trash in The Events Calendar. Required: `id` (the event post ID — get it from `wp_tec_list_events`). This calls wp_trash_post() — the event is trashed, not permanently erased, so it can be restored from the WordPress Trash; on a site with no Trash (EMPTY_TRASH_DAYS is 0) WordPress deletes it for good instead. Returns { deleted: true, status, id }: `status` is "trash" when the event is in the Trash and "deleted" when it no longer exists, read from the event after the call; if a plugin stops the trash, the call is an error. To hide an event temporarily, use `wp_tec_update_event` to set status="draft" on the event instead — `wp_update_post` cannot be used because it is hardwired to the `/wp/v2/posts` REST endpoint, which rejects any post whose type is not `post` (a `tribe_events` post ID returns a 404 Invalid post ID). Requires The Events Calendar plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The event post ID to delete.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Events_Calendar\\List_Venues' => array(
        'description' => 'Lists venues in The Events Calendar. Optional: `search`, `per_page` (default 20), `page`. Returns { venues: [{ id, venue (name), address, city, state, zip, country, phone, website, geo_lat, geo_lng, permalink }], total }. Use the `id` when creating or updating events via the `venue` parameter. Requires The Events Calendar plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of venues per page (capped at 50 — The Events Calendar\'s hard limit).',
                    'default' => 20,
                    'minimum' => 1,
                    'maximum' => 50,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number.',
                    'default' => 1,
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Search term to filter venues.',
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Events_Calendar\\Get_Venue' => array(
        'description' => 'Gets a single venue from The Events Calendar by ID. Required: `id` (venue post ID — get it from `wp_tec_list_venues`). Returns the raw TEC venue object including: id, venue (name), address, city, state, province, zip, country, phone, website, show_map, geo_lat, geo_lng, permalink. Requires The Events Calendar plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The venue post ID.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Events_Calendar\\List_Organizers' => array(
        'description' => 'Lists organizers in The Events Calendar. Optional: `search`, `per_page` (default 20), `page`. Returns { organizers: [{ id, organizer (name), phone, website, email, permalink }], total }. Use the `id` when creating or updating events via the `organizer` parameter. Requires The Events Calendar plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of organizers per page (capped at 50 — The Events Calendar\'s hard limit).',
                    'default' => 20,
                    'minimum' => 1,
                    'maximum' => 50,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number.',
                    'default' => 1,
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Search term to filter organizers.',
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Events_Calendar\\Create_Venue' => array(
        'description' => 'Creates a new venue in The Events Calendar. Required: `venue` (venue name). Optional: `address`, `city`, `country`, `state`, `zip`, `phone`, `url`, `allow_duplicate`. Returns { id, venue (name), website }. If a venue with the same name already exists, nothing is written and the error names it: run `wp_tec_list_venues` with `search` first and reuse the existing ID, or set `allow_duplicate` to true when a second venue with that name is really wanted. Requires The Events Calendar plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'venue' => array(
                    'type' => 'string',
                    'description' => 'The venue name.',
                ),
                'address' => array(
                    'type' => 'string',
                    'description' => 'Street address of the venue.',
                ),
                'city' => array(
                    'type' => 'string',
                    'description' => 'City of the venue.',
                ),
                'country' => array(
                    'type' => 'string',
                    'description' => 'Country of the venue.',
                ),
                'state' => array(
                    'type' => 'string',
                    'description' => 'State or province of the venue.',
                ),
                'zip' => array(
                    'type' => 'string',
                    'description' => 'ZIP or postal code of the venue.',
                ),
                'phone' => array(
                    'type' => 'string',
                    'description' => 'Phone number of the venue.',
                ),
                'url' => array(
                    'type' => 'string',
                    'description' => 'Website URL of the venue.',
                ),
                'allow_duplicate' => array(
                    'type' => 'boolean',
                    'description' => 'Create the venue even when one with the same name already exists. Default false: the call is refused and the existing one is named.',
                ),
            ),
            'required' => array(
                'venue',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Events_Calendar\\Create_Organizer' => array(
        'description' => 'Creates a new organizer in The Events Calendar. Required: `organizer` (the organizer name). Optional: `email`, `url` (website URL — stored as the website field internally), `phone`, `allow_duplicate`. Returns { id, organizer (name), website }. Use the returned `id` when creating or updating events via the `organizer` parameter. If an organizer with the same name already exists, nothing is written and the error names it: run `wp_tec_list_organizers` with `search` first and reuse the existing ID, or set `allow_duplicate` to true when a second organizer with that name is really wanted. Requires The Events Calendar plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'organizer' => array(
                    'type' => 'string',
                    'description' => 'The organizer name.',
                ),
                'email' => array(
                    'type' => 'string',
                    'description' => 'Email address of the organizer.',
                ),
                'url' => array(
                    'type' => 'string',
                    'description' => 'Website URL of the organizer.',
                ),
                'phone' => array(
                    'type' => 'string',
                    'description' => 'Phone number of the organizer.',
                ),
                'allow_duplicate' => array(
                    'type' => 'boolean',
                    'description' => 'Create the organizer even when one with the same name already exists. Default false: the call is refused and the existing one is named.',
                ),
            ),
            'required' => array(
                'organizer',
            ),
        ),
    ),
);
