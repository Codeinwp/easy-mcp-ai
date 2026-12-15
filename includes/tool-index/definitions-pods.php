<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Pods\\Get_Pod' => array(
        'description' => 'Reads one pod of the Pods plugin in full: its settings, its field groups and every field with its type and options, as Pods exports it. Required: `pod` (its name). Returns { pod: { id, name, label, type, storage, …settings, groups: [ { id, name, label, fields: [ { id, name, label, type, …options } ] } ] } }. Requires Pods 3.1+ and a Pods administrator.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'pod' => array(
                    'type' => 'string',
                    'description' => 'The pod\'s name.',
                ),
            ),
            'required' => array(
                'pod',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Pods\\Delete_Pod' => array(
        'description' => 'Deletes a pod of the Pods plugin with its groups and field definitions. What goes with it depends on the pod: an Advanced Content Type, or any pod stored in a table, loses its own table (pods_<name> after the table prefix) and every item and value in it; a post type or taxonomy the pod created keeps its posts or terms in the database, but they are no longer registered, so WordPress no longer shows or serves them; an extended post type, taxonomy, user, media or comment keeps its own objects, and values stored in meta stay there unread. Relationship fields of other pods paired with its fields are unpaired and can lose their values, and fields relating to it as an Advanced Content Type are left relating to no pod; `removed` names them. Posts, terms and users are never deleted by this tool. Required: `pod` (its name). Returns { deleted: true, pod: { name, type, storage, object }, removed }. Requires Pods 3.1+ and a Pods administrator.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'pod' => array(
                    'type' => 'string',
                    'description' => 'The pod\'s name.',
                ),
            ),
            'required' => array(
                'pod',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Pods\\Update_Group' => array(
        'description' => 'Changes the label or description of a field group of a pod of the Pods plugin. Required: `pod`, `group` (its name), and `label` or `description`. Returns { updated: true, group: { id, name, label, description, fields } }. Requires Pods 3.1+ and a Pods administrator.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'pod' => array(
                    'type' => 'string',
                    'description' => 'The pod\'s name.',
                ),
                'group' => array(
                    'type' => 'string',
                    'description' => 'The group\'s name.',
                ),
                'label' => array(
                    'type' => 'string',
                    'description' => 'The new label.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'The new description.',
                ),
            ),
            'required' => array(
                'pod',
                'group',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Pods\\Create_Field' => array(
        'description' => 'Adds a field to a group of a pod of the Pods plugin. Required: `pod`, `group` (a group of the pod), `name` (lowercase letters, digits and underscores), `type`: a Pods field type such as text, paragraph, wysiwyg, code, number, currency, email, phone, website, date, datetime, time, boolean, color, file, oembed, pick (relationship) or heading. Optional: `label`, `description`, `options` by their Pods names, e.g. { "required": 1 }, a relationship\'s { "pick_object": "post_type", "pick_val": "page", "pick_format_type": "multi" }, a file\'s { "file_format_type": "single", "file_type": "images" }. Returns { created: true, field: { id, name, label, type, group, …options } }. Requires Pods 3.1+ and a Pods administrator.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'pod' => array(
                    'type' => 'string',
                    'description' => 'The pod\'s name.',
                ),
                'group' => array(
                    'type' => 'string',
                    'description' => 'The name of the group the field goes in.',
                ),
                'name' => array(
                    'type' => 'string',
                    'description' => 'The field\'s name, unique in the pod.',
                ),
                'type' => array(
                    'type' => 'string',
                    'description' => 'A Pods field type (text, paragraph, wysiwyg, number, date, boolean, file, pick, …).',
                ),
                'label' => array(
                    'type' => 'string',
                    'description' => 'The field\'s label; defaults to the name.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'The field\'s help text.',
                ),
                'options' => array(
                    'type' => 'object',
                    'description' => 'Further Pods options of the field by their Pods names (required, default_value, pick_object, pick_val, pick_format_type, file_type, …).',
                ),
            ),
            'required' => array(
                'pod',
                'group',
                'name',
                'type',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Pods\\Delete_Field' => array(
        'description' => 'Deletes a field of a pod of the Pods plugin. On a pod stored in a table (every Advanced Content Type) its column is dropped with every value in it; on a meta-stored pod the values stay in meta, unread. Required: `pod`, `field` (its name). Returns { deleted: true, field: { id, name, type }, removed }. Requires Pods 3.1+ and a Pods administrator.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'pod' => array(
                    'type' => 'string',
                    'description' => 'The pod\'s name.',
                ),
                'field' => array(
                    'type' => 'string',
                    'description' => 'The field\'s name.',
                ),
            ),
            'required' => array(
                'pod',
                'field',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Pods\\List_Items' => array(
        'description' => 'Lists the items of an Advanced Content Type of the Pods plugin (a pod of type "pod", whose items live in a table of their own and no post tool reaches), with every field value; relationship and file fields as ids. Required: `pod` (its name). Optional: `search` (Pods\' own search of the pod\'s title field), `limit` (1–100, default 20), `page` (default 1). Returns { items: [ { id, fields: { name: value } } ], total, page, limit }. Posts of a post-type pod are listed by the post and CPT tools. Requires Pods 3.1+ and Pods\' read access to the pod.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'pod' => array(
                    'type' => 'string',
                    'description' => 'The name of an Advanced Content Type (a pod of type "pod").',
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Text to search for in the pod\'s title field.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 100,
                    'description' => 'Items per page, 1–100 (default 20).',
                ),
                'page' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'description' => 'The page, from 1 (default 1).',
                ),
            ),
            'required' => array(
                'pod',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Pods\\Get_Item' => array(
        'description' => 'Reads one item of an Advanced Content Type of the Pods plugin with every field value, as Pods reads it; relationship and file fields as ids. Required: `pod` (its name), `id` (an item id). Returns { item: { id, fields: { name: value } } }. Requires Pods 3.1+ and Pods\' read access to the item.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'pod' => array(
                    'type' => 'string',
                    'description' => 'The Advanced Content Type\'s name.',
                ),
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The item\'s id.',
                ),
            ),
            'required' => array(
                'pod',
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Pods\\Update_Item' => array(
        'description' => 'Changes field values of an item of an Advanced Content Type of the Pods plugin, validated and saved by Pods; fields not sent keep their values. Required: `pod`, `id` (an item id), `values`: field names and values (relationship and file fields take a list of ids, which replaces the current list). An unknown field name is refused. Returns { updated, item: { id, fields? }, hidden_fields?, stored_differently?, notice? } where updated is false, with a notice, when every value sent already reads as stored, and stored_differently lists any field Pods saved as another value; fields is left out, with a notice, when Pods lets this account edit the item but not read it. Requires Pods 3.1+ and Pods\' edit access to the item (pods_edit_<pod>, and pods_edit_others_<pod> for an item another user authored).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'pod' => array(
                    'type' => 'string',
                    'description' => 'The Advanced Content Type\'s name.',
                ),
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The item\'s id.',
                ),
                'values' => array(
                    'type' => 'object',
                    'description' => 'Field name => value. Text, numbers, true/false, null, or a list of ids for relationship and file fields.',
                ),
            ),
            'required' => array(
                'pod',
                'id',
                'values',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Pods\\Delete_Item' => array(
        'description' => 'Permanently deletes an item of an Advanced Content Type of the Pods plugin (there is no trash), with its relationships. Required: `pod`, `id`. Returns { deleted: true, item: { id } }. Requires Pods 3.1+ and Pods\' delete access to the item (pods_delete_<pod>, and pods_delete_others_<pod> for an item another user authored). Posts of a post-type pod are deleted with the post and CPT tools.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'pod' => array(
                    'type' => 'string',
                    'description' => 'The Advanced Content Type\'s name.',
                ),
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The item\'s id.',
                ),
            ),
            'required' => array(
                'pod',
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Pods\\Get_Field_Values' => array(
        'description' => 'Reads the Pods field values of a post, page, custom post type item or media item whose type a pod of the Pods plugin covers (created or extended), as Pods reads them: from post meta, the pod\'s own table or Pods\' relationship table. Relationship and file fields come back as ids. Required: `post_id`. Optional: `fields` (names; default every field of the pod). Returns { post_id, pod, fields: { name: value } }. Requires Pods 3.1+ and permission to edit the post.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The post\'s id.',
                ),
                'fields' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Field names to read; default every field of the pod.',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
);
