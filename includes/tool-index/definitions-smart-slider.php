<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Smart_Slider\\List_Sliders' => array(
        'description' => 'Lists the Smart Slider 3 sliders and groups, as its dashboard does. Optional: `status` (published, the default, or trash). Returns { sliders: [{ id, title, alias, type, status, shortcode, slide_count | slider_count }], total }: `type` is the slider type (simple, block, carousel, …) or group, `slide_count` a slider\'s slides, `slider_count` a group\'s sliders, and `shortcode` places it in content. Read one with wp_smartslider_get_slider. Requires Smart Slider\'s own permission to edit sliders (and to delete, for the trash), which also needs unfiltered_html.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'status' => array(
                    'type' => 'string',
                    'enum' => array(
                        'published',
                        'trash',
                    ),
                    'description' => 'Which sliders: published (default) or trash.',
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Smart_Slider\\Get_Slider' => array(
        'description' => 'Reads one Smart Slider 3 slider and its slides, in their order. Required: `slider_id` (from wp_smartslider_list_sliders). Returns { slider: { id, title, alias, type, status, shortcode }, slides: [{ slide_id, title, published, first, dynamic, static_overlay, publish_up?, publish_down?, layer_count, texts }] }: `texts` are the first heading, button and text layers\' text, shortened; `dynamic` slides are built by a generator, so their layers are the template of every generated slide; a `static_overlay` slide is shown over every slide. For a group, `sliders` lists its sliders instead of `slides`. Read a slide\'s layers with wp_smartslider_get_slide. Requires Smart Slider\'s own permission to edit sliders, which also needs unfiltered_html.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'slider_id' => array(
                    'type' => 'integer',
                    'description' => 'The slider or group id, from wp_smartslider_list_sliders.',
                ),
            ),
            'required' => array(
                'slider_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Smart_Slider\\Get_Slide' => array(
        'description' => 'Reads one Smart Slider 3 slide and its layers, as its slide editor shows them. Required: `slide_id` (from wp_smartslider_get_slider). Returns { slide_id, slider_id, title, published, dynamic, static_overlay, editable, version, layers: [{ address, type, label, name, fields?, hidden_on? }] }: `address` is the layer\'s dot-joined zero-based path in the slide (e.g. "0.0.1.2"); `type` is the item type (heading, button, text, image, …) and `label` Smart Slider\'s name for it; `fields` holds the text and link of heading, button and text layers as Smart Slider shows them (a text layer\'s tablet or mobile text only while its switch is on), the fields wp_smartslider_update_slide changes; `hidden_on` lists the devices the layer is switched off for. `version` is what wp_smartslider_update_slide sends back; `editable` is false for a slide Smart Slider last saved before 3.4, which must be saved once in its editor first. A `dynamic` slide is built by a generator: its layers, with {placeholders}, are the template of every generated slide. Requires Smart Slider\'s own permission to edit sliders, which also needs unfiltered_html.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'slide_id' => array(
                    'type' => 'integer',
                    'description' => 'The slide id, from wp_smartslider_get_slider.',
                ),
            ),
            'required' => array(
                'slide_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Smart_Slider\\Update_Slide' => array(
        'description' => 'Changes a Smart Slider 3 slide as its slide editor saves it: the text and links of heading, button and text layers, the slide\'s title, and whether it is published (false hides it). Required: `slide_id` and `version` (both from wp_smartslider_get_slide), and at least one of `title`, `published` or `layers`: [{ address, fields: { name: value } }], the address from wp_smartslider_get_slide and these fields, each a string stored as sent (heading: heading, title, href, href-target, href-rel; button: content, href, href-target, href-rel; text: content, contenttablet, contentmobile). An unknown address or field, a tablet or mobile text whose switch is off, or a version that is no longer the slide\'s, refuses the call and nothing is changed; so does a slide Smart Slider last saved before 3.4 (editable: false on the read). Smart Slider rebuilds the slider on its next view; a page cache may still serve the old page (wp_clear_cache). Returns { updated, changed: [{ address?, field, before, after }], version }: updated is false when every value sent was already stored. Editing a dynamic slide changes the template of every slide its generator builds. Requires Smart Slider\'s own permission to edit sliders, which also needs unfiltered_html.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'slide_id' => array(
                    'type' => 'integer',
                    'description' => 'The slide id, from wp_smartslider_get_slider.',
                ),
                'version' => array(
                    'type' => 'string',
                    'description' => 'The slide\'s version, from wp_smartslider_get_slide.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'The slide\'s new title.',
                ),
                'published' => array(
                    'type' => 'boolean',
                    'description' => 'true shows the slide, false hides it.',
                ),
                'layers' => array(
                    'type' => 'array',
                    'description' => 'Layer edits: each layer\'s address and the fields to set.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'address' => array(
                                'type' => 'string',
                                'description' => 'The layer\'s address, e.g. "0.0.1.2", from wp_smartslider_get_slide.',
                            ),
                            'fields' => array(
                                'type' => 'object',
                                'description' => 'Field name => new text, for the fields wp_smartslider_get_slide lists for that layer.',
                            ),
                        ),
                        'required' => array(
                            'address',
                            'fields',
                        ),
                    ),
                ),
            ),
            'required' => array(
                'slide_id',
                'version',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Smart_Slider\\Reorder_Slides' => array(
        'description' => 'Sets the order of a Smart Slider 3 slider\'s slides, as dragging them in its slide list does. Required: `slider_id` and `slide_ids`, every slide of the slider exactly once, first to last (wp_smartslider_get_slider lists them). Returns { updated, slider_id, slide_ids }: updated is false when the slides were already in that order. Smart Slider rebuilds the slider on its next view; a page cache may still serve the old page (wp_clear_cache). Requires Smart Slider\'s own permission to edit sliders, which also needs unfiltered_html.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'slider_id' => array(
                    'type' => 'integer',
                    'description' => 'The slider id, from wp_smartslider_list_sliders.',
                ),
                'slide_ids' => array(
                    'type' => 'array',
                    'description' => 'Every slide id of the slider, in the new order.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
            ),
            'required' => array(
                'slider_id',
                'slide_ids',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Smart_Slider\\Duplicate_Slide' => array(
        'description' => 'Copies a Smart Slider 3 slide into the same slider, next to it, as Duplicate in its slide list does: the copy takes the original\'s place in the order, its layers get new ids, and a dynamic slide\'s generator is copied too. Required: `slide_id` (from wp_smartslider_get_slider). Returns { duplicated, slide_id (the copy), source_slide_id, slider_id, title, published }. Change the copy with wp_smartslider_update_slide. Requires Smart Slider\'s own permission to edit sliders, which also needs unfiltered_html.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'slide_id' => array(
                    'type' => 'integer',
                    'description' => 'The slide to copy, from wp_smartslider_get_slider.',
                ),
            ),
            'required' => array(
                'slide_id',
            ),
        ),
    ),
);
