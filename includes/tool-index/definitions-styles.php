<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Styles\\Get_Global_Styles' => array(
        'description' => 'Gets the current global styles (theme.json) settings and styles. Requires an active block theme. Returns { id, settings, styles, title }: the styles saved over the theme\'s. While none are saved, id is null, settings and styles are empty and a `notice` says so; nothing is created. Optional `include_variations` (default false) adds `available_variations: [{ slug, title, scope }]` — the style variations the active theme ships (its /styles/*.json files, shown as "Browse styles" in the Site Editor). `scope` is `full`, `color` (a colour-only partial) or `typography` (a typography-only partial); when a theme ships a full variation and a partial under the same title, the full one keeps the bare slug and the partials are `<slug>-color` / `<slug>-typography`; every slug in the list is unique — a later variation whose slug is already taken gets `-2`, `-3`, … appended (so a full "Noon Color" next to a colour-only "Noon" is `noon-color-2`). Pass a slug exactly as listed to wp_update_global_styles `variation_slug` to apply one. Optional `merged` (default false) adds `merged_settings: { color: { palette, gradients }, typography: { fontFamilies, fontSizes }, spacing: { spacingSizes }, layout: { contentSize, wideSize } }`, the presets the block editor offers (core defaults unless the theme switches them off, the theme\'s presets and the saved user styles, each list keyed by origin `default` / `theme` / `custom`, entries as WordPress stores them; `contentSize` and `wideSize` are null where WordPress does not apply them to a block that inherits the default layout, as on most themes without theme.json), and also works on a classic theme, where the result is just `{ merged_settings }`.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'include_variations' => array(
                    'type' => 'boolean',
                    'description' => 'When true, also list the theme\'s available style variations as available_variations: [{ slug, title, scope }].',
                    'default' => false,
                ),
                'merged_only' => array(
                    'type' => 'boolean',
                    'description' => 'When true, return only merged_settings, on any theme.',
                    'default' => false,
                ),
                'merged' => array(
                    'type' => 'boolean',
                    'description' => 'When true, also return merged_settings: the palette, gradients, font families, font sizes, spacing sizes (each keyed by origin default / theme / custom) and layout sizes the block editor offers. Works on a classic theme too.',
                    'default' => false,
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Styles\\Update_Global_Styles' => array(
        'description' => 'Updates the site\'s global styles (theme.json user overrides; block themes only). To change some values, pass `merge: true` with only those values. Without `merge`, `styles` and `settings` each REPLACE the whole stored object: every key you leave out is deleted, including `styles.css` (Additional CSS); an object you do not send is kept. To delete a key on purpose, send the full object without it and no `merge`. If a write deleted stored keys, the reply starts with `removed_keys` (path: previous value). They stay deleted until you call again with `merge: true` and those previous values put back in `styles`/`settings`. To apply a theme style variation instead, pass `variation_slug` exactly as wp_get_global_styles lists it with `include_variations: true`; `variation_mode` `merge` (default) keeps your other overrides, `replace` discards them. A variation cannot be combined with `styles`, `settings` or `merge`. Returns { id, settings, styles, title }, plus `applied_variation: { slug, title, scope, mode }` for a variation.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'styles' => array(
                    'type' => 'object',
                    'description' => 'theme.json styles object (color, typography, spacing, elements, blocks, css). Replaces the whole stored styles object unless `merge` is true: omitted keys are deleted, including `css` (Additional CSS).',
                ),
                'settings' => array(
                    'type' => 'object',
                    'description' => 'theme.json settings object. Replaces the whole stored settings object unless `merge` is true: omitted keys are deleted.',
                ),
                'merge' => array(
                    'type' => 'boolean',
                    'description' => 'true: deep-merge `styles`/`settings` into the stored objects, so omitted keys are kept. Lists such as a color palette are still replaced whole, and no key can be deleted. Default false: replace. Not for variations.',
                    'default' => false,
                ),
                'variation_slug' => array(
                    'type' => 'string',
                    'description' => 'Slug of a theme style variation to apply (from wp_get_global_styles with include_variations). Cannot be combined with styles, settings or merge.',
                ),
                'variation_mode' => array(
                    'type' => 'string',
                    'description' => 'How to apply the variation (variation_slug only; for styles/settings see `merge`): `merge` (default — deep-merge over the current user styles/settings) or `replace` (the variation becomes the whole user configuration).',
                    'enum' => array(
                        'merge',
                        'replace',
                    ),
                    'default' => 'merge',
                ),
            ),
        ),
    ),
);
