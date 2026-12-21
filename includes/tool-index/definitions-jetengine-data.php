<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\JetEngine_Data\\List_Macros' => array(
        'description' => 'Lists JetEngine\'s macros (%current_id%, %queried_term%, %current_meta|field%…), the placeholders JetEngine\'s queries and dynamic content read, with each one\'s arguments and an example, as JetEngine\'s own macro list for AI tools gives them. Returns { macros: [{ name, label, arguments, example }] }. Requires JetEngine and manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\JetEngine_Data\\Get_Options_Page' => array(
        'description' => 'Reads the values of a JetEngine options page (a settings screen JetEngine adds to wp-admin), as JetEngine reads them. Optional: `page` (the page\'s slug); without it, lists the options pages your account can save. Returns { page, title, storage, fields: [{ name, title, type, options? }], values: { field: value } }: a value never saved is null, a date JetEngine keeps as a timestamp is that number. Without `page`: { pages: [{ slug, title, capability, storage }] }. Requires JetEngine and the page\'s own capability (manage_options unless the page names another).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'page' => array(
                    'type' => 'string',
                    'description' => 'The options page\'s slug. Leave it out to list the pages.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\JetEngine_Data\\Update_Options_Page' => array(
        'description' => 'Changes values of a JetEngine options page, saved by JetEngine itself through each field\'s own sanitizer, as its screen saves them. Required: `page` (the page\'s slug), `values`: field names and new values, e.g. { "phone": "+33 1 23 45", "show_banner": "true" }; fields not sent keep their values. A checkbox field takes the list of its ticked option keys. An unknown field name is refused. Returns { updated, page, changed, values, stored_differently? }: values holds each sent field read back, changed names the fields whose stored value changed, updated is false and nothing is saved when every value sent is already stored, and stored_differently lists any field JetEngine saved as another value. Requires JetEngine and the page\'s own capability (manage_options unless the page names another).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'page' => array(
                    'type' => 'string',
                    'description' => 'The options page\'s slug.',
                ),
                'values' => array(
                    'type' => 'object',
                    'description' => 'Field names and new values. A checkbox takes the list of its ticked option keys; a repeater a list of objects.',
                ),
            ),
            'required' => array(
                'page',
                'values',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\JetEngine_Data\\List_Related_Items' => array(
        'description' => 'Lists what a JetEngine relation connects to one object (a post, term, user or Custom Content Type item), as JetEngine\'s relation box on its edit screen shows it. Without `relation`, lists the active relations: { relations: [{ id, name, parent_object, child_object, type }] } (parent_object and child_object as JetEngine names them: posts::<post type>, terms::<taxonomy>, mix::users, cct::<slug>). Otherwise required: `relation` (its id), and `parent_id` (the object on the parent side, to list its children) or `child_id` (to list its parents). Returns { relation, parent_id | child_id, related: [{ id, title }] }. Requires JetEngine, edit_posts, and edit access to the object named, as JetEngine checks it.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'relation' => array(
                    'type' => 'string',
                    'description' => 'The relation\'s id, as JetEngine numbers it.',
                ),
                'parent_id' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'description' => 'An object on the parent side: list its children.',
                ),
                'child_id' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'description' => 'An object on the child side: list its parents.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\JetEngine_Data\\Connect_Items' => array(
        'description' => 'Connects two objects through a JetEngine relation, saved by JetEngine itself as the relation box on the parent\'s edit screen saves it. Required: `relation` (its id), `parent_id` (the object on the parent side), `child_id` (the object on the child side). In a one-to-one or one-to-many relation JetEngine replaces a connection the new one leaves no room for (the parent\'s other child in one-to-one, the child\'s other parent in either), and the reply names it. Returns { connected, relation, parent_id, child_id, replaced: [{ parent_id, child_id }] }: connected is false and nothing changes when the two are already connected. Relation meta fields are not written. Requires JetEngine, edit_posts, and edit access to both objects, as JetEngine checks it.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'relation' => array(
                    'type' => 'string',
                    'description' => 'The relation\'s id, as JetEngine numbers it.',
                ),
                'parent_id' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'description' => 'The object on the parent side.',
                ),
                'child_id' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'description' => 'The object on the child side.',
                ),
            ),
            'required' => array(
                'relation',
                'parent_id',
                'child_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\JetEngine_Data\\Disconnect_Items' => array(
        'description' => 'Removes the connection between two objects of a JetEngine relation, through JetEngine itself, as the relation box\'s disconnect does; the objects themselves are kept, and the connection\'s relation meta values are deleted with it. Required: `relation` (its id), `parent_id`, `child_id`. Two objects that are not connected are refused. Returns { disconnected: true, relation, parent_id, child_id }. Requires JetEngine, edit_posts, and edit access to both objects, as JetEngine checks it.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'relation' => array(
                    'type' => 'string',
                    'description' => 'The relation\'s id, as JetEngine numbers it.',
                ),
                'parent_id' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'description' => 'The object on the parent side.',
                ),
                'child_id' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'description' => 'The object on the child side.',
                ),
            ),
            'required' => array(
                'relation',
                'parent_id',
                'child_id',
            ),
        ),
    ),
);
