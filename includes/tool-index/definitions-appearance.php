<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Appearance\\Get_Theme_Mods' => array(
        'description' => 'Reads the active theme\'s stored theme mods (the Customizer values classic themes keep: logo, colours, layout). Returns { stylesheet, mods }. `keys` limits the result; a key with nothing stored is null (the theme uses its default), and `foo[bar]` reads inside the `foo` mod. On Astra and GeneratePress, a key of the theme\'s own options (astra-settings[<name>], generate_settings[<name>], generate_spacing_settings[<name>]) reads what the theme reads: the stored value, else the theme\'s default. `include_editable: true` also returns `editable`: the settings wp_update_theme_mod and wp_delete_theme_mod accept, as { key, default, label, control_type, choices }; it runs the theme\'s Customizer code, so it is slower. `search` keeps only the settings whose key or label holds every word of it. On the Astra and GeneratePress themes, the theme\'s own settings (keys of its astra-settings option, about a thousand, or of its generate_settings and generate_spacing_settings options, about 350) are listed only with `search`, at most 50, each as { key, label?, default, value } with `value` what the theme reads now, and `editable_note` says when more match or how to search. On Flatsome, the options of its Advanced screen are listed too, with `screen` (where they are set) and `description`. Additional CSS is read with wp_get_custom_css.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'keys' => array(
                    'type' => 'array',
                    'description' => 'Theme mod names to return; on Astra and GeneratePress also keys of the theme\'s own options. Omit for every stored mod.',
                    'items' => array(
                        'type' => 'string',
                    ),
                ),
                'include_editable' => array(
                    'type' => 'boolean',
                    'description' => 'Also list the Customizer settings you may change, with labels, control types and choices. Slower: loads the Customizer.',
                    'default' => false,
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'With include_editable: only the settings whose key or label holds every word of this text (for example "footer copyright"). Required to list Astra\'s and GeneratePress\'s own settings.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Appearance\\Update_Theme_Mod' => array(
        'description' => 'Changes one theme mod of the active theme, as publishing it in Appearance → Customize does: the setting\'s own validation and sanitizing run. `key` must be a Customizer setting the theme or a plugin registers (wp_get_theme_mods with include_editable: true lists them, with defaults and choices). On Astra and GeneratePress, the theme\'s own settings are accepted too: keys of its options, sent as astra-settings[<name>], or generate_settings[<name>] and generate_spacing_settings[<name>] (for example generate_settings[container_width]); include_editable with search lists them. On Flatsome, the options of its Advanced screen are accepted too; those only that screen has have no draft, so publish: false is refused. Send `value` in the shape the setting stores (see its default): an object or list when the default is one (it replaces the stored value whole), otherwise a string, number or boolean. Refused, with nothing written: unknown keys, site options, menu locations, custom_css_post_id, Additional CSS (use wp_update_custom_css), values of another shape and values the setting rejects. Live: { published: true, changed, key, previous, value, stored, warning?, also_changed? } — `changed` is whether the setting\'s own theme mod changed: false when the value, as the setting sanitizes it, was already stored. Not live: { published: false, staged: true, key, value, checked, preview_url, share_url, message, reason?, also_changed? } — with publish: false, or when this site stops the Customizer outside its own screen or the setting stores nothing for a changed value (`reason`), the change waits in the Customizer draft for a person to publish at preview_url (login required); share_url shows it on the site to anyone with the link, until it is published. `also_changed` lists the options and theme mods the theme\'s or a plugin\'s save code changed during the call besides this one (names and actions only); it is absent when there were none.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'key' => array(
                    'type' => 'string',
                    'description' => 'Customizer setting id of the theme mod to change; on Astra also astra-settings[<name>], on GeneratePress generate_settings[<name>] and generate_spacing_settings[<name>], on Flatsome also the options of its Advanced screen.',
                ),
                'value' => array(
                    'description' => 'New value, in the shape the setting stores (see its default): an object or list when the default is one, otherwise a string, number or boolean.',
                    'oneOf' => array(
                        array(
                            'type' => 'string',
                        ),
                        array(
                            'type' => 'number',
                        ),
                        array(
                            'type' => 'boolean',
                        ),
                        array(
                            'type' => 'object',
                        ),
                        array(
                            'type' => 'array',
                            'items' => (object) array(),
                        ),
                    ),
                ),
                'publish' => array(
                    'type' => 'boolean',
                    'description' => 'Make the change live (default true). false stages it in the Customizer draft for a person to review and publish; refused for an option only Flatsome\'s Advanced screen has.',
                ),
            ),
            'required' => array(
                'key',
                'value',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Appearance\\Delete_Theme_Mod' => array(
        'description' => 'Removes theme mods\' stored values so the theme falls back to its defaults: `key` for one, or `keys` for several in one call (the Customizer loads once per request). Accepts and refuses the same keys as wp_update_theme_mod; for `foo[bar]` only that entry is removed (on Astra, astra-settings[<name>] removes that key of Astra\'s option, so Astra uses its default, and the same for GeneratePress\'s generate_settings[<name>] and generate_spacing_settings[<name>], after which GeneratePress rebuilds the CSS it caches). With `include_unregistered: true`, a name that is no Customizer setting is removed from the stored theme mods as it is, as `wp theme mod remove` does, instead of refused. Every key is checked before anything is removed. Returns { key, deleted, previous, value } for `key`, and { removed: [{ key, deleted, previous, value, customizer }], deleted } for `keys`: `deleted` is false when nothing was stored (nothing is written), `value` is what the theme now reads, and `customizer` is false for a name removed as it is. If a plugin stops the write and a mod is still stored, the call is an error naming it (mods removed before it in the same call stay removed).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'key' => array(
                    'type' => 'string',
                    'description' => 'Customizer setting id of the theme mod to reset to its default.',
                ),
                'keys' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Several Customizer setting ids to reset in one call, instead of key (at most 50).',
                ),
                'include_unregistered' => array(
                    'type' => 'boolean',
                    'description' => 'Remove a name that is no Customizer setting from the stored theme mods as it is, instead of refusing it (default false).',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Appearance\\Get_Custom_Css' => array(
        'description' => 'Reads a theme\'s Additional CSS (Appearance → Customize → Additional CSS). `stylesheet` defaults to the active theme; each theme keeps its own. Returns { stylesheet, active, css, post_id } (post_id is null when there is none). Change it with wp_update_custom_css; block-theme global styles CSS is separate (wp_get_global_styles).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'stylesheet' => array(
                    'type' => 'string',
                    'description' => 'Theme folder name (stylesheet). Defaults to the active theme.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Appearance\\Update_Custom_Css' => array(
        'description' => 'Changes the active theme\'s Additional CSS through the Customizer\'s own checks. `mode`: `replace` (default) overwrites it all, `append` adds to the end. Only the active theme\'s CSS can be changed (read any theme\'s with wp_get_custom_css). CSS containing part of a `</style>` tag is refused and nothing is saved. Requires the edit_css capability (on multisite, super admins only). Every save keeps a revision. Returns { changed, stylesheet, mode, post_id, revision_id, length, also_changed? }; `changed` is false when WordPress stored the same CSS (and a preprocessor plugin\'s source) as before. `also_changed` lists the options and theme mods the theme\'s or a plugin\'s save code changed during the save (names and actions only); it is absent when there were none. `dry_run: true` runs the same checks and saves nothing: { dry_run: true, saved: false, stylesheet, mode, post_id, changed, length }, where `changed` says whether saving would change the CSS and `length` is that of the CSS it would save.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'css' => array(
                    'type' => 'string',
                    'description' => 'CSS to store (replace) or to add after the existing CSS (append).',
                ),
                'mode' => array(
                    'type' => 'string',
                    'description' => '`replace` (default) overwrites all Additional CSS; `append` adds to the end.',
                    'enum' => array(
                        'replace',
                        'append',
                    ),
                    'default' => 'replace',
                ),
                'stylesheet' => array(
                    'type' => 'string',
                    'description' => 'Optional. Must be the active theme\'s folder name if given; other themes are refused.',
                ),
                'dry_run' => array(
                    'type' => 'boolean',
                    'description' => 'When true, check the CSS as a save would and report the result without saving. Default false.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'css',
            ),
        ),
    ),
);
