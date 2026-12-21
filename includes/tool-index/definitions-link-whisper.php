<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Link_Whisper\\Delete_Autolink_Rules' => array(
        'description' => 'Deletes up to 50 Link Whisper Premium auto-linking rules, as Delete on Link Whisper\'s Autolinking screen does. Required: `rule_ids`, `remove_links` (true takes each rule\'s links out of every post and term, leaving the text; false keeps them in the content as ordinary links Link Whisper no longer manages). Link Whisper stops near its time limit: a rule it did not reach is left as it was and listed in `remaining_rule_ids`, as is one whose row the database kept; call again with those. Returns { deleted, deleted_rule_ids, remaining_rule_ids, links_removed, links_kept }. Refused while Draft mode is Strict. Requires the capability Link Whisper requires to open its Autolinking screen (manage_categories by default).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'rule_ids' => array(
                    'type' => 'array',
                    'minItems' => 1,
                    'maxItems' => 50,
                    'items' => array(
                        'type' => 'integer',
                        'minimum' => 1,
                    ),
                    'description' => 'The rules to delete.',
                ),
                'remove_links' => array(
                    'type' => 'boolean',
                    'description' => 'true: take the rules\' links out of the content, leaving the text. false: keep them as ordinary links.',
                ),
            ),
            'required' => array(
                'rule_ids',
                'remove_links',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Link_Whisper\\Run_Autolink_Rules' => array(
        'description' => 'Inserts the links of up to 50 Link Whisper Premium auto-linking rules into the site\'s posts and terms, as the insert run on Link Whisper\'s Autolinking screen does: wherever a post\'s text has a rule\'s keyword and the rule\'s settings allow, Link Whisper turns it into a link (or, for a rule with select_links, holds it for a person to pick). Link Whisper writes the content itself and stops near its time limit: call again with `remaining_rule_ids` until it is empty. Required: `rule_ids`. Returns { rules: [ { id, keyword, links_before, links_after, waiting_before, waiting_after } ], links_inserted, finished, remaining_rule_ids, cache_notice (only when the caches of posts linked during the run could not all be found) }. Refused while Draft mode is Strict. Requires the capability Link Whisper requires to open its Autolinking screen (manage_categories by default).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'rule_ids' => array(
                    'type' => 'array',
                    'minItems' => 1,
                    'maxItems' => 50,
                    'items' => array(
                        'type' => 'integer',
                        'minimum' => 1,
                    ),
                    'description' => 'The rules to run.',
                ),
            ),
            'required' => array(
                'rule_ids',
            ),
        ),
    ),
);
