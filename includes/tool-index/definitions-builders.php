<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Builders\\List_Layout_Elements' => array(
        'description' => 'Lists the element types of a page builder active on this site (Elementor, Breakdance, Oxygen, Bricks, Brizy, WPBakery, Flatsome UX Builder, Divi 4 or 5), or the fields of one type. Optional: `builder` (`elementor`, `breakdance`, `oxygen`, `oxygen_classic`, `bricks`, `brizy`, `wpbakery`, `flatsome`, `divi4` or `divi5`; default: the only one active, required when several are: a Divi 5 site also reads pages still in the Divi 4 format), `type` (an element type such as `heading`, `EssentialElements\\FText`, `ux_banner`, `et_pb_button` or `divi/button`; returns its fields), `search` (filters by type or label), `tab` (Elementor only: `content`, `layout`, `style`, `advanced` or `all`; default the type\'s first tab: Content, or Layout for a container, section or column). Returns { builder, builder_version, types: [{ type, label, category, atomic?, code? }] } or { builder, type, fields: [{ name, kind, label, tab?, responsive?, devices?, options?, multiple?, ids?, parts?, default?, condition? }] }; `multiple: true` marks a field that takes a list; `ids`, the IDs a field takes. An Elementor field with `devices` also takes one value per device, named `<name>_<device>`; its `condition` names the other field values Elementor shows it for, which a write must meet. Kinds: text, html, link, image, select, number, size, color, boolean, spacing, gap, gallery, ids, shadow, list, icon, code, other. An Elementor list of items (a repeater) also has `item_fields` (each item\'s fields, same shape), `min_items`, `max_items` and `default_items` (shown while the page does not store the list); an icon field, `legacy` (the Font Awesome 4 field it replaced) and `excludes` (what its picker leaves out). Every builder but Flatsome, Oxygen Classic and Brizy reads its own registry (a Breakdance or Oxygen 6 field\'s name is its path, such as `content.content.text`, and `condition` says which other field value it shows for); their lists ship with this plugin. A Divi 5 field is named by where Divi stores it, such as `button.innerContent.text`.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'builder' => array(
                    'type' => 'string',
                    'description' => 'The builder: "elementor", "breakdance", "oxygen" (Oxygen 6), "oxygen_classic" (Oxygen 4 and earlier), "bricks", "brizy", "wpbakery", "flatsome", "divi4" or "divi5". Default: the only one active on this site.',
                ),
                'type' => array(
                    'type' => 'string',
                    'description' => 'An element type, e.g. "heading", "EssentialElements\\FText", "ct_headline", "vc_btn", "ux_banner", "et_pb_button" or "divi/button". Returns its fields instead of the list.',
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Only types whose name or label contains this text (case-insensitive).',
                ),
                'tab' => array(
                    'type' => 'string',
                    'enum' => array(
                        'content',
                        'layout',
                        'style',
                        'advanced',
                        'all',
                    ),
                    'description' => 'Elementor only, with `type`: the panel tab whose fields to list, or "all". Default: the type\'s first tab (Content for a widget, Layout for container, section and column).',
                ),
            ),
        ),
    ),
);
