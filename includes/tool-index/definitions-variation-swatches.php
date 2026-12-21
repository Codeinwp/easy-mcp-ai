<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Variation_Swatches\\Get_Settings' => array(
        'description' => 'Reads Variation Swatches for WooCommerce\'s global settings, every one its settings page lists (WooCommerce › Swatches Settings), grouped by the page\'s sections: whether select attributes show as buttons (default_to_button), the default shape, tooltips, the swatch width, height and font size, the tick and cross colours, the out-of-stock style, the image size and the product page label. Returns { sections: [{ section, label, settings: [{ key, label, type, value, default, options, min, max, step, pro_only, depends_on }] }], notice }: value is what the plugin reads: the stored value, or while none is stored the active theme\'s swatches default if it declares one, else the page\'s default; a checkbox reads true or false; pro_only settings belong to Variation Swatches Pro and the free plugin ignores them; depends_on names the settings a setting is shown only beside. Requires WooCommerce and Variation Swatches for WooCommerce, and the capability to manage options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
            'required' => array(),
        ),
    ),
);
