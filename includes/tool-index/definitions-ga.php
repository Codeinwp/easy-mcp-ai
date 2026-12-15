<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\GA\\List_Account_Summaries' => array(
        'description' => 'Lists all Google Analytics 4 accounts and their properties accessible to the configured service account. Returns the full account→property tree in one call — the recommended entry point for discovering a valid property_id.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'page_size' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 200,
                    'default' => 200,
                    'description' => 'Maximum number of account summaries to return (1-200).',
                ),
                'page_token' => array(
                    'type' => 'string',
                    'description' => 'Pagination token returned in a previous response.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\GA\\Get_Property' => array(
        'description' => 'Gets full details for a Google Analytics 4 property — display name, timezone, currency code, industry category, service level, create/update time, and parent account. Requires a Google service-account credential configured under Easy MCP AI → Tools → Connections.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'property_id' => array(
                    'type' => 'string',
                    'description' => 'Numeric GA4 property ID, or "properties/{id}". Falls back to the configured default property when omitted.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\GA\\List_Data_Streams' => array(
        'description' => 'Lists web, iOS, and Android data streams configured on a GA4 property. Useful for confirming a property is actually receiving traffic from the expected domain or app. Requires a Google service-account credential configured under Easy MCP AI → Tools → Connections.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'property_id' => array(
                    'type' => 'string',
                    'description' => 'Property id (numeric or properties/{id}). Falls back to default.',
                ),
                'page_size' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 200,
                    'default' => 200,
                ),
                'page_token' => array(
                    'type' => 'string',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\GA\\List_Custom_Dimensions' => array(
        'description' => 'Lists custom dimensions configured on a GA4 property. Call this before running a report that groups by a custom dimension so you know the exact parameterName and scope. Requires a Google service-account credential configured under Easy MCP AI → Tools → Connections.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'property_id' => array(
                    'type' => 'string',
                    'description' => 'Property id (numeric or properties/{id}). Falls back to default.',
                ),
                'page_size' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 200,
                    'default' => 200,
                ),
                'page_token' => array(
                    'type' => 'string',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\GA\\List_Custom_Metrics' => array(
        'description' => 'Lists custom metrics configured on a GA4 property. Call this before running a report that uses a custom metric so you know the exact parameterName, measurementUnit, and scope. Requires a Google service-account credential configured under Easy MCP AI → Tools → Connections.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'property_id' => array(
                    'type' => 'string',
                    'description' => 'Property id (numeric or properties/{id}). Falls back to default.',
                ),
                'page_size' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 200,
                    'default' => 200,
                ),
                'page_token' => array(
                    'type' => 'string',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\GA\\List_Conversion_Events' => array(
        'description' => 'Lists conversion events (also known as "key events" in the GA4 UI) configured on a property. Call this so an AI agent can correctly query conversion-related metrics. Returns { keyEvents: [], count } — note the return key is `keyEvents` (Google renamed "conversion events" to "key events" in the GA4 UI in 2024). Requires a Google service-account credential configured under Easy MCP AI → Tools → Connections.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'property_id' => array(
                    'type' => 'string',
                    'description' => 'Property id (numeric or properties/{id}). Falls back to default.',
                ),
                'page_size' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 200,
                    'default' => 200,
                ),
                'page_token' => array(
                    'type' => 'string',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\GA\\Get_Metadata' => array(
        'description' => 'Returns the catalog of all dimensions and metrics available for Analytics reports on a property (including custom ones). Critical discovery tool — call this to validate dimension/metric names before sending a report query. Pass property_id="universal" or omit it to get the cross-property universal catalog. Requires a Google service-account credential configured under Easy MCP AI → Tools → Connections.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'property_id' => array(
                    'type' => 'string',
                    'default' => 'universal',
                    'description' => 'Property id (numeric or properties/{id}), or the literal "universal" for the cross-property catalog. Omit for universal.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\GA\\Run_Report' => array(
        'description' => 'Runs a custom Google Analytics 4 report. Returns sessions, activeUsers, screenPageViews, eventCount, engagementRate, totalRevenue, or any other GA4 metric sliced by any combination of dimensions (country, deviceCategory, pagePath, date, etc.), with optional filtering, ordering, and pagination. Call `wp_ga_get_metadata` first to discover valid dimension/metric apiName values for the property — GA4 metrics are not the same as Universal Analytics metrics (no "clicks" metric in GA4). Requires a Google service-account credential configured under Easy MCP AI → Tools → Connections.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'property_id' => array(
                    'type' => 'string',
                    'description' => 'Property id. Falls back to default.',
                ),
                'date_ranges' => array(
                    'type' => 'array',
                    'description' => 'Array of {start_date, end_date, name?}. Dates are YYYY-MM-DD, NdaysAgo, yesterday, or today. Max 4 ranges.',
                    'maxItems' => 4,
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'start_date' => array(
                                'type' => 'string',
                            ),
                            'end_date' => array(
                                'type' => 'string',
                            ),
                            'name' => array(
                                'type' => 'string',
                            ),
                        ),
                        'required' => array(
                            'start_date',
                            'end_date',
                        ),
                    ),
                ),
                'dimensions' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'default' => array(),
                    'description' => 'Dimension apiName strings (e.g. country, deviceCategory, pagePath, date).',
                ),
                'metrics' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Metric apiName strings (e.g. activeUsers, sessions, screenPageViews, totalRevenue). REQUIRED.',
                ),
                'dimension_filter' => array(
                    'type' => 'object',
                    'description' => 'Google FilterExpression shape — {andGroup|orGroup|notExpression|filter}.',
                ),
                'metric_filter' => array(
                    'type' => 'object',
                    'description' => 'FilterExpression applied post-aggregation (HAVING clause).',
                ),
                'order_bys' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'object',
                    ),
                    'default' => array(),
                    'description' => 'OrderBy objects — {dimension|metric: ..., desc: bool}.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 250000,
                    'default' => 10000,
                ),
                'offset' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'default' => 0,
                ),
                'metric_aggregations' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                        'enum' => array(
                            'TOTAL',
                            'MINIMUM',
                            'MAXIMUM',
                            'COUNT',
                        ),
                    ),
                    'default' => array(),
                ),
                'currency_code' => array(
                    'type' => 'string',
                    'description' => 'ISO 4217 code, e.g. USD. Defaults to property currency.',
                ),
                'keep_empty_rows' => array(
                    'type' => 'boolean',
                    'default' => false,
                ),
                'return_property_quota' => array(
                    'type' => 'boolean',
                    'default' => false,
                ),
                'cohort_spec' => array(
                    'type' => 'object',
                    'description' => 'Cohort group definition. See GA4 Data API CohortSpec — defines cohort(s) and optional cohortReportSettings/cohortsRange.',
                ),
            ),
            'required' => array(
                'date_ranges',
                'metrics',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\GA\\Run_Pivot_Report' => array(
        'description' => 'Runs a pivot-table Analytics report. Example: countries down the rows and devices across the columns, with sessions in each cell. Provide pivots in Google-native shape — array of {fieldNames[], orderBys[], offset, limit, metricAggregations[]}. Requires a Google service-account credential configured under Easy MCP AI → Tools → Connections.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'property_id' => array(
                    'type' => 'string',
                    'description' => 'Property id. Falls back to default.',
                ),
                'date_ranges' => array(
                    'type' => 'array',
                    'description' => 'Array of {start_date, end_date, name?}. Max 4 ranges.',
                    'maxItems' => 4,
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'start_date' => array(
                                'type' => 'string',
                                'description' => 'YYYY-MM-DD, today, yesterday, or NdaysAgo.',
                            ),
                            'end_date' => array(
                                'type' => 'string',
                                'description' => 'YYYY-MM-DD, today, yesterday, or NdaysAgo.',
                            ),
                            'name' => array(
                                'type' => 'string',
                                'description' => 'Optional label for this range in the response.',
                            ),
                        ),
                        'required' => array(
                            'start_date',
                            'end_date',
                        ),
                    ),
                ),
                'dimensions' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'All dimensions referenced in any pivot.',
                ),
                'metrics' => array(
                    'description' => 'GA4 metric API names to report (e.g. activeUsers, sessions).',
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                ),
                'pivots' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'object',
                    ),
                    'description' => 'One Google-native Pivot object per pivot axis: {fieldNames[], orderBys[], offset, limit, metricAggregations[]}.',
                ),
                'dimension_filter' => array(
                    'type' => 'object',
                ),
                'metric_filter' => array(
                    'type' => 'object',
                ),
                'currency_code' => array(
                    'type' => 'string',
                ),
                'keep_empty_rows' => array(
                    'type' => 'boolean',
                    'default' => false,
                ),
                'return_property_quota' => array(
                    'type' => 'boolean',
                    'default' => false,
                ),
            ),
            'required' => array(
                'date_ranges',
                'dimensions',
                'metrics',
                'pivots',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\GA\\Run_Realtime_Report' => array(
        'description' => 'Runs a realtime GA4 report — active users in the last 30 minutes (60 minutes for GA 360 properties). Useful for "what is happening right now" questions. Realtime dimensions/metrics are a strict subset of the core catalog (e.g. activeUsers, screenPageViews, eventCount, country, deviceCategory, eventName, minutesAgo). Requires a Google service-account credential configured under Easy MCP AI → Tools → Connections.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'property_id' => array(
                    'type' => 'string',
                    'description' => 'Property id. Falls back to default.',
                ),
                'dimensions' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'default' => array(),
                    'description' => 'Realtime dimensions only (subset of core).',
                ),
                'metrics' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Realtime metrics. REQUIRED.',
                ),
                'minute_ranges' => array(
                    'type' => 'array',
                    'description' => 'Array of {startMinutesAgo, endMinutesAgo, name?}. Default: one range {29, 0}. Local validation: 0–59. Google enforces a 29-minute cap for standard GA4 properties (59 for GA 360) and returns a clear error for out-of-range values. endMinutesAgo must be <= startMinutesAgo.',
                    'items' => array(
                        'type' => 'object',
                    ),
                    'default' => array(
                        array(
                            'startMinutesAgo' => 29,
                            'endMinutesAgo' => 0,
                        ),
                    ),
                ),
                'dimension_filter' => array(
                    'type' => 'object',
                ),
                'metric_filter' => array(
                    'type' => 'object',
                ),
                'order_bys' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'object',
                    ),
                    'default' => array(),
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 250000,
                    'default' => 10000,
                ),
                'metric_aggregations' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                        'enum' => array(
                            'TOTAL',
                            'MINIMUM',
                            'MAXIMUM',
                            'COUNT',
                        ),
                    ),
                    'default' => array(),
                ),
                'return_property_quota' => array(
                    'type' => 'boolean',
                    'default' => false,
                ),
            ),
            'required' => array(
                'metrics',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\GA\\Check_Compatibility' => array(
        'description' => 'Lists which dimensions and metrics can be safely combined in a GA4 report request. GA4 has compatibility constraints (e.g. cost-data dimensions can only combine with cost-data metrics) — call this tool to validate a planned query before running it. Requires a Google service-account credential configured under Easy MCP AI → Tools → Connections.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'property_id' => array(
                    'type' => 'string',
                    'description' => 'Property id. Falls back to default.',
                ),
                'dimensions' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'default' => array(),
                ),
                'metrics' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'default' => array(),
                ),
                'dimension_filter' => array(
                    'type' => 'object',
                ),
                'metric_filter' => array(
                    'type' => 'object',
                ),
                'compatibility_filter' => array(
                    'type' => 'string',
                    'enum' => array(
                        'COMPATIBLE',
                        'INCOMPATIBLE',
                    ),
                    'default' => 'COMPATIBLE',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\GA\\Create_Key_Event' => array(
        'description' => 'Marks an event as a key event (a conversion) on a Google Analytics 4 property. Required: `event_name`, the event\'s name exactly as GA4 collects it (e.g. "generate_lead"). Optional: `counting_method` (ONCE_PER_EVENT, the default, or ONCE_PER_SESSION), and `default_value` with `currency_code` to give the conversion a value when the event carries none. Returns { created: true, key_event }. Refused when the event is already a key event (see wp_ga_list_conversion_events). Undo with wp_ga_delete_key_event. The configured service account needs the Editor role on the property.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'property_id' => array(
                    'type' => 'string',
                    'description' => 'Numeric GA4 property ID, or "properties/{id}". Omit it to use the configured default property; a value that names no property (such as "0" or "") is refused, never replaced by the default.',
                ),
                'event_name' => array(
                    'type' => 'string',
                    'description' => 'Event name to mark as a key event, exactly as GA4 collects it, e.g. "generate_lead". Starts with a letter; letters (any language), numbers and underscores; at most 40 characters.',
                ),
                'counting_method' => array(
                    'type' => 'string',
                    'enum' => array(
                        'ONCE_PER_EVENT',
                        'ONCE_PER_SESSION',
                    ),
                    'default' => 'ONCE_PER_EVENT',
                    'description' => 'ONCE_PER_EVENT counts every occurrence; ONCE_PER_SESSION counts at most one per session per user.',
                ),
                'default_value' => array(
                    'type' => 'number',
                    'description' => 'Value used for occurrences that carry no `value` parameter. Requires currency_code.',
                ),
                'currency_code' => array(
                    'type' => 'string',
                    'description' => 'ISO 4217 code for default_value, e.g. "USD". Requires default_value.',
                ),
            ),
            'required' => array(
                'event_name',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\GA\\Delete_Key_Event' => array(
        'description' => 'Removes a key event (a conversion) from a Google Analytics 4 property. The event is still collected; it stops counting as a key event from now on. Give exactly one of `event_name` (e.g. "generate_lead") or `key_event` (its ID or full resource name "properties/{id}/keyEvents/{id}", from wp_ga_list_conversion_events). Returns { deleted: true, key_event } with the key event as it was, once the property\'s key events no longer list it. Refused when no such key event exists, and when Google marks it as not deletable. Recreate it with wp_ga_create_key_event. The configured service account needs the Editor role on the property.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'property_id' => array(
                    'type' => 'string',
                    'description' => 'Numeric GA4 property ID, or "properties/{id}". Omit it to use the configured default property; a value that names no property (such as "0" or "") is refused, never replaced by the default. Must match the property in a full key_event resource name.',
                ),
                'event_name' => array(
                    'type' => 'string',
                    'description' => 'Name of the event whose key event to remove, e.g. "generate_lead". Give this or key_event.',
                ),
                'key_event' => array(
                    'type' => 'string',
                    'description' => 'Key event ID, or "properties/{id}/keyEvents/{id}". Give this or event_name.',
                ),
            ),
        ),
    ),
);
