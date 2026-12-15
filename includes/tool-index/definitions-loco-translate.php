<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Loco_Translate\\List_Files' => array(
        'description' => 'Lists the translation files (PO) Loco Translate knows for this site\'s plugins, themes and WordPress core, with how many strings each has translated, untranslated and fuzzy. Optional: `type` (plugin, theme or core), `search` (text in the plugin or theme name or the text domain), `locale` (e.g. de_DE). Each file\'s `location` is where Loco keeps it: `custom` (languages/loco, kept through updates; edit these), `system` (languages/plugins or languages/themes, replaced by WordPress language pack updates) or `author` (inside the plugin or theme, replaced by its updates). Read a file with wp_loco_get_translations and change it with wp_loco_update_translations, passing its `path`. `readable: false` marks a file Loco\'s own settings keep from being read; the other tools refuse it. Returns { files: [{ path, bundle, bundle_name, type, domain, locale, location, readable, writable, total, translated, untranslated, fuzzy }] }.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'plugin',
                        'theme',
                        'core',
                    ),
                    'description' => 'Only files of plugins, themes or WordPress core.',
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Only files whose plugin or theme name, or text domain, contains this text.',
                ),
                'locale' => array(
                    'type' => 'string',
                    'description' => 'Only files of this locale, e.g. de_DE.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Loco_Translate\\Get_Translations' => array(
        'description' => 'Reads the strings of one Loco Translate PO file. Required: `path` (as wp_loco_list_files returns it). Optional: `filter` (all, untranslated, fuzzy or translated; default all), `search` (text in the source or a translation, plural forms included), `page` and `per_page` (default 50, at most 200). Each entry has `source`, `context` (msgctxt, "" for none), `plural_source`, `translation`, `plural_translations`, `fuzzy` and `format` ("php" when the string is a PHP format string: keep its placeholders). Send `source` and `context` back unchanged to wp_loco_update_translations. Returns { path, locale, total, entries, page, per_page, total_pages }.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'path' => array(
                    'type' => 'string',
                    'description' => 'The PO file, relative to wp-content, as wp_loco_list_files returns it.',
                ),
                'filter' => array(
                    'type' => 'string',
                    'enum' => array(
                        'all',
                        'untranslated',
                        'fuzzy',
                        'translated',
                    ),
                    'description' => 'Which strings: all (default), untranslated, fuzzy (marked as needing review) or translated.',
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Only strings whose source or translation, plural forms included, contains this text (case-insensitive).',
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number, from 1.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Strings per page, 1 to 200 (default 50).',
                ),
            ),
            'required' => array(
                'path',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Loco_Translate\\Update_Translations' => array(
        'description' => 'Translates strings in a Loco Translate PO file and recompiles its MO, JSON and PHP translation files, as saving in Loco\'s editor does (Loco keeps a backup of the PO as its settings say). Required: `path` (as wp_loco_list_files returns it; prefer a `custom` location file, which updates never replace) and `translations`: a list of { source, context, translation, plurals, fuzzy } where `source` and `context` are exactly as wp_loco_get_translations returned them, `plurals` the other plural forms in order, and `fuzzy` (default false) marks the translation as needing review. Every entry is checked first and nothing is written if one is refused: a file whose name holds no locale (Loco saves it as a template), a source the file does not hold, a translation whose printf placeholders go past the source\'s (a fatal error where it prints) or format a value as another kind (`%d` for `%s`), or HTML this account may not publish. Returns { path, updated, unchanged, changed, files_written, warnings }; `warnings` (only when there are any) carries what Loco reported while saving, such as a JavaScript (JSON) file it could not write; changed is false when every translation was already so (the files are then written only when the MO is missing or does not hold what the PO compiles to).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'path' => array(
                    'type' => 'string',
                    'description' => 'The PO file, relative to wp-content, as wp_loco_list_files returns it.',
                ),
                'translations' => array(
                    'type' => 'array',
                    'description' => 'The strings to translate, each { source, context, translation, plurals, fuzzy }.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'source' => array(
                                'type' => 'string',
                                'description' => 'The source string (msgid), exactly as wp_loco_get_translations returned it.',
                            ),
                            'context' => array(
                                'type' => 'string',
                                'description' => 'Its context (msgctxt), "" or left out for none.',
                            ),
                            'translation' => array(
                                'type' => 'string',
                                'description' => 'The translation ("" to clear it).',
                            ),
                            'plurals' => array(
                                'type' => 'array',
                                'items' => array(
                                    'type' => 'string',
                                ),
                                'description' => 'For a plural string, the other forms in order (msgstr[1], msgstr[2], …).',
                            ),
                            'fuzzy' => array(
                                'type' => 'boolean',
                                'description' => 'Mark the translation as needing review. Default false, which clears the mark.',
                            ),
                        ),
                        'required' => array(
                            'source',
                            'translation',
                        ),
                    ),
                ),
            ),
            'required' => array(
                'path',
                'translations',
            ),
        ),
    ),
);
