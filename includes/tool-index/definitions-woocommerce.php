<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Products' => array(
        'description' => 'Lists WooCommerce products with optional filtering by status, category, price range, stock status, and search. Returns { products: [ { id, name, sku, status, price, regular_price, sale_price, stock_status, stock_quantity, type, permalink, global_unique_id (GTIN, UPC, EAN or ISBN, "" when none; WooCommerce 9.2+) } ], total, total_pages, page, per_page }, where total and total_pages count every product that matches the filters.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of products per page (1–100).',
                    'default' => 10,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number.',
                    'default' => 1,
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Words to find in the product name, SKU, description or short description, in full or in part: every word must appear in one of them. Words are read as WordPress\'s search reads them (stopwords such as "the", single letters a to z and 0 are skipped), but a leading minus stays part of the word. Matching variations are listed too. A "phrase" in double quotes, a text with no word left or more than nine words, `sku` sent as well, or WooCommerce before 10.1 searches the name, short description and description only.',
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'Filter by product status.',
                    'enum' => array(
                        'publish',
                        'draft',
                        'pending',
                        'private',
                        'any',
                    ),
                ),
                'category' => array(
                    'type' => 'string',
                    'description' => 'Filter by product category term ID (numeric, not the slug) — WooCommerce\'s REST layer resolves this value as a term ID; a slug string does not match any product. Use wp_list_categories or wp_get_category to look up the ID.',
                ),
                'stock_status' => array(
                    'type' => 'string',
                    'description' => 'Filter by stock status.',
                    'enum' => array(
                        'instock',
                        'outofstock',
                        'onbackorder',
                    ),
                ),
                'orderby' => array(
                    'type' => 'string',
                    'description' => 'Sort products by field.',
                    'enum' => array(
                        'date',
                        'id',
                        'title',
                        'slug',
                        'price',
                        'popularity',
                        'rating',
                    ),
                    'default' => 'date',
                ),
                'order' => array(
                    'type' => 'string',
                    'description' => 'Sort direction.',
                    'enum' => array(
                        'asc',
                        'desc',
                    ),
                    'default' => 'desc',
                ),
                'type' => array(
                    'type' => 'string',
                    'description' => 'Filter by product type.',
                    'enum' => array(
                        'simple',
                        'variable',
                        'grouped',
                        'external',
                    ),
                ),
                'sku' => array(
                    'type' => 'string',
                    'description' => 'Filter by product SKU (exact match).',
                ),
                'on_sale' => array(
                    'type' => 'boolean',
                    'description' => 'Filter to only products currently on sale.',
                ),
                'min_price' => array(
                    'type' => 'string',
                    'description' => 'Filter products with price greater than or equal to this value.',
                ),
                'max_price' => array(
                    'type' => 'string',
                    'description' => 'Filter products with price less than or equal to this value.',
                ),
                'after' => array(
                    'type' => 'string',
                    'description' => 'Filter products created after this date (ISO 8601 format).',
                ),
                'before' => array(
                    'type' => 'string',
                    'description' => 'Filter products created before this date (ISO 8601 format).',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Get_Product' => array(
        'description' => 'Gets a single WooCommerce product by ID. Required: `id`. Returns the full WooCommerce REST API v3 product object — key fields: id, name, slug, permalink, type (simple/variable/grouped/external), status, featured, description, short_description, sku, global_unique_id (GTIN, UPC, EAN or ISBN; WooCommerce 9.2+), price, regular_price, sale_price, on_sale, manage_stock, stock_quantity, stock_status (instock/outofstock/onbackorder), weight, dimensions (object with length/width/height), categories (array of {id,name,slug}), tags, images (featured image first, if any, then the gallery), attributes (array), variations (array of IDs — fetch each with wp_wc_get_product_variation), meta_data. SEO head markup (yoast_head*, aioseo_head*, aioseo_breadcrumb*) is omitted. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the product to retrieve.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Create_Product' => array(
        'description' => 'Creates a new WooCommerce product. Required: name. Optional: type (simple/variable/grouped/external), regular_price, sale_price, description, short_description, sku, global_unique_id (GTIN, UPC, EAN or ISBN, as text), stock_quantity, manage_stock, stock_status, status (draft/publish/pending/private), virtual, downloadable, weight, categories (array of {id}), tags (array of {id}), images (first = featured image, rest = gallery in order; prefer {id} from the media library, since each {src} is downloaded as a new media item), featured (boolean), catalog_visibility (visible/catalog/search/hidden), tax_status (taxable/shipping/none), tax_class, date_on_sale_from, date_on_sale_to, backorders (no/notify/yes), sold_individually (boolean), dimensions (object with length/width/height), attributes, upsell_ids (array of product IDs), cross_sell_ids (array of product IDs), meta_data (custom fields: array of {key, value}). Returns id, name, status, permalink, plus images, global_unique_id and meta_data as saved, each when sent.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'name' => array(
                    'type' => 'string',
                    'description' => 'The product name.',
                ),
                'type' => array(
                    'type' => 'string',
                    'description' => 'Product type.',
                    'enum' => array(
                        'simple',
                        'variable',
                        'grouped',
                        'external',
                    ),
                    'default' => 'simple',
                ),
                'regular_price' => array(
                    'type' => 'string',
                    'description' => 'Product regular price.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'Product description.',
                ),
                'short_description' => array(
                    'type' => 'string',
                    'description' => 'Product short description.',
                ),
                'sku' => array(
                    'type' => 'string',
                    'description' => 'Unique product SKU.',
                ),
                'global_unique_id' => array(
                    'type' => 'string',
                    'description' => 'GTIN, UPC, EAN or ISBN (WooCommerce 9.2+), as text so leading zeros are kept; "" removes it. Digits and hyphens, plus a final ISBN-10 X from WooCommerce 10.9; spaces, tabs and line breaks are dropped. Refused when another product or variation already has it.',
                ),
                'stock_quantity' => array(
                    'type' => 'integer',
                    'description' => 'Stock quantity.',
                ),
                'manage_stock' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to manage stock.',
                ),
                'stock_status' => array(
                    'type' => 'string',
                    'description' => 'Stock status.',
                    'enum' => array(
                        'instock',
                        'outofstock',
                        'onbackorder',
                    ),
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'Product status.',
                    'enum' => array(
                        'draft',
                        'publish',
                        'pending',
                        'private',
                    ),
                    'default' => 'draft',
                ),
                'categories' => array(
                    'type' => 'array',
                    'description' => 'Array of category objects with id.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'id' => array(
                                'type' => 'integer',
                            ),
                        ),
                    ),
                ),
                'images' => array(
                    'type' => 'array',
                    'description' => 'First = featured image, rest = gallery, in order.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'id' => array(
                                'type' => 'integer',
                                'description' => 'Media library image ID (wp_list_media, wp_upload_media_from_url). Preferred: nothing is downloaded.',
                            ),
                            'src' => array(
                                'type' => 'string',
                                'description' => 'Image URL, downloaded as a NEW media item on every call. Use `id` for images already in the library.',
                            ),
                            'alt' => array(
                                'type' => 'string',
                                'description' => 'Alt text, saved on the image itself. "" and "0" are ignored.',
                            ),
                            'name' => array(
                                'type' => 'string',
                                'description' => 'Image title in the media library. "" and "0" are ignored.',
                            ),
                        ),
                    ),
                ),
                'sale_price' => array(
                    'type' => 'string',
                    'description' => 'Product sale price.',
                ),
                'tags' => array(
                    'type' => 'array',
                    'description' => 'Array of tag objects with id.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'id' => array(
                                'type' => 'integer',
                            ),
                        ),
                    ),
                ),
                'weight' => array(
                    'type' => 'string',
                    'description' => 'Product weight.',
                ),
                'virtual' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the product is virtual (no shipping required).',
                ),
                'downloadable' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the product is downloadable.',
                ),
                'featured' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the product is featured.',
                ),
                'catalog_visibility' => array(
                    'type' => 'string',
                    'description' => 'Catalog visibility.',
                    'enum' => array(
                        'visible',
                        'catalog',
                        'search',
                        'hidden',
                    ),
                ),
                'tax_status' => array(
                    'type' => 'string',
                    'description' => 'Tax status.',
                    'enum' => array(
                        'taxable',
                        'shipping',
                        'none',
                    ),
                ),
                'tax_class' => array(
                    'type' => 'string',
                    'description' => 'Tax class slug.',
                ),
                'date_on_sale_from' => array(
                    'type' => 'string',
                    'description' => 'Sale start date in ISO 8601 format.',
                ),
                'date_on_sale_to' => array(
                    'type' => 'string',
                    'description' => 'Sale end date in ISO 8601 format.',
                ),
                'backorders' => array(
                    'type' => 'string',
                    'description' => 'Backorders policy.',
                    'enum' => array(
                        'no',
                        'notify',
                        'yes',
                    ),
                ),
                'sold_individually' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to limit purchases to one item per order.',
                ),
                'dimensions' => array(
                    'type' => 'object',
                    'description' => 'Product dimensions object with length, width, height (strings).',
                    'properties' => array(
                        'length' => array(
                            'type' => 'string',
                        ),
                        'width' => array(
                            'type' => 'string',
                        ),
                        'height' => array(
                            'type' => 'string',
                        ),
                    ),
                ),
                'attributes' => array(
                    'type' => 'array',
                    'description' => 'Array of product attribute objects (id, name, position, visible, variation, options).',
                    'items' => array(
                        'type' => 'object',
                    ),
                ),
                'upsell_ids' => array(
                    'type' => 'array',
                    'description' => 'Array of upsell product IDs. Each must be the ID of a product or a variation of this site; one that is not is refused before anything is saved.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'cross_sell_ids' => array(
                    'type' => 'array',
                    'description' => 'Array of cross-sell product IDs. Each must be the ID of a product or a variation of this site; one that is not is refused before anything is saved.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'meta_data' => array(
                    'type' => 'array',
                    'description' => 'Custom fields other plugins or the theme keep on the item. Fields not sent stay as they are. Refused before anything is saved: a field WooCommerce, an SEO plugin, ACF or a page builder has its own argument or tool for, true or false (send the text the plugin stores, such as "yes" or "1").',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'key' => array(
                                'type' => 'string',
                                'description' => 'The field\'s name (its meta key).',
                            ),
                            'value' => array(
                                'description' => 'Text, a number, a list or an object, stored whole.',
                            ),
                        ),
                        'required' => array(
                            'key',
                            'value',
                        ),
                    ),
                ),
            ),
            'required' => array(
                'name',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Update_Product' => array(
        'description' => 'Updates an existing WooCommerce product (PATCH semantics). Required: `id`. Optional: `name`, `status` (draft/publish/pending/private), `regular_price` (string, e.g. "29.99"), `sale_price` (string — set to "" to remove a sale), `description`, `short_description`, `sku`, `global_unique_id` (GTIN, UPC, EAN or ISBN, as text; "" removes it), `manage_stock` (boolean), `stock_quantity` (integer), `stock_status` (instock/outofstock/onbackorder), `categories` (array of { id }), `tags` (array of { id }), `images` (see below), `featured` (boolean), `catalog_visibility` (visible/catalog/search/hidden), `tax_status` (taxable/shipping/none), `tax_class`, `date_on_sale_from`, `date_on_sale_to`, `backorders` (no/notify/yes), `sold_individually` (boolean), `virtual`, `downloadable` (booleans), `weight`, `dimensions` (object with length/width/height), `attributes`, `upsell_ids`, `cross_sell_ids` (arrays of product IDs), `author` (user ID the product belongs to: WordPress emails that user new reviews while comment notifications are on, and marketplace plugins read it as the vendor; another user needs edit_others_products), `meta_data` (custom fields: { key, value }; null deletes). `categories`, `tags`, `attributes`, `upsell_ids` and `cross_sell_ids` replace the stored list; `[]` empties it (categories fall back to the store default category). Images: the first is the featured image, the rest the gallery in order; the list replaces both and `[]` removes all. Prefer { id } (media library) over { src }, which is downloaded again as a new media item. To change the gallery, send the whole list read from wp_wc_get_product (if the product has no featured image, that list is the gallery alone and its first image becomes featured). Returns `id`, `name`, `status`, `permalink`, plus `images`, `global_unique_id` and `meta_data` as saved, each when sent, and `author` and `author_changed` (false when the product already had that author) when `author` is sent. To unpublish/hide without deleting set status="draft". Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the product to update.',
                ),
                'name' => array(
                    'type' => 'string',
                    'description' => 'Product name.',
                ),
                'regular_price' => array(
                    'type' => 'string',
                    'description' => 'Product regular price.',
                ),
                'sale_price' => array(
                    'type' => 'string',
                    'description' => 'Product sale price.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'Product description.',
                ),
                'short_description' => array(
                    'type' => 'string',
                    'description' => 'Product short description.',
                ),
                'sku' => array(
                    'type' => 'string',
                    'description' => 'Unique product SKU.',
                ),
                'global_unique_id' => array(
                    'type' => 'string',
                    'description' => 'GTIN, UPC, EAN or ISBN (WooCommerce 9.2+), as text so leading zeros are kept; "" removes it. Digits and hyphens, plus a final ISBN-10 X from WooCommerce 10.9; spaces, tabs and line breaks are dropped. Refused when another product or variation already has it.',
                ),
                'stock_quantity' => array(
                    'type' => 'integer',
                    'description' => 'Stock quantity.',
                ),
                'manage_stock' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to manage stock.',
                ),
                'stock_status' => array(
                    'type' => 'string',
                    'description' => 'Stock status.',
                    'enum' => array(
                        'instock',
                        'outofstock',
                        'onbackorder',
                    ),
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'Product status.',
                    'enum' => array(
                        'draft',
                        'publish',
                        'pending',
                        'private',
                    ),
                ),
                'categories' => array(
                    'type' => 'array',
                    'description' => 'Array of category objects with id.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'id' => array(
                                'type' => 'integer',
                            ),
                        ),
                    ),
                ),
                'tags' => array(
                    'type' => 'array',
                    'description' => 'Array of tag objects with id.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'id' => array(
                                'type' => 'integer',
                            ),
                        ),
                    ),
                ),
                'images' => array(
                    'type' => 'array',
                    'description' => 'First = featured image, rest = gallery, in order. Replaces both; [] removes all.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'id' => array(
                                'type' => 'integer',
                                'description' => 'Media library image ID (wp_list_media, wp_upload_media_from_url). Preferred: nothing is downloaded.',
                            ),
                            'src' => array(
                                'type' => 'string',
                                'description' => 'Image URL, downloaded as a NEW media item on every call. Use `id` for images already in the library.',
                            ),
                            'alt' => array(
                                'type' => 'string',
                                'description' => 'Alt text, saved on the image itself. "" and "0" are ignored.',
                            ),
                            'name' => array(
                                'type' => 'string',
                                'description' => 'Image title in the media library. "" and "0" are ignored.',
                            ),
                        ),
                    ),
                ),
                'featured' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the product is featured.',
                ),
                'catalog_visibility' => array(
                    'type' => 'string',
                    'description' => 'Catalog visibility.',
                    'enum' => array(
                        'visible',
                        'catalog',
                        'search',
                        'hidden',
                    ),
                ),
                'tax_status' => array(
                    'type' => 'string',
                    'description' => 'Tax status.',
                    'enum' => array(
                        'taxable',
                        'shipping',
                        'none',
                    ),
                ),
                'tax_class' => array(
                    'type' => 'string',
                    'description' => 'Tax class slug.',
                ),
                'date_on_sale_from' => array(
                    'type' => 'string',
                    'description' => 'Sale start date in ISO 8601 format.',
                ),
                'date_on_sale_to' => array(
                    'type' => 'string',
                    'description' => 'Sale end date in ISO 8601 format.',
                ),
                'backorders' => array(
                    'type' => 'string',
                    'description' => 'Backorders policy.',
                    'enum' => array(
                        'no',
                        'notify',
                        'yes',
                    ),
                ),
                'sold_individually' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to limit purchases to one per order.',
                ),
                'virtual' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the product is virtual (no shipping required).',
                ),
                'downloadable' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the product is downloadable.',
                ),
                'weight' => array(
                    'type' => 'string',
                    'description' => 'Product weight.',
                ),
                'dimensions' => array(
                    'type' => 'object',
                    'description' => 'Product dimensions object with length, width, height (strings).',
                    'properties' => array(
                        'length' => array(
                            'type' => 'string',
                        ),
                        'width' => array(
                            'type' => 'string',
                        ),
                        'height' => array(
                            'type' => 'string',
                        ),
                    ),
                ),
                'attributes' => array(
                    'type' => 'array',
                    'description' => 'Array of product attribute objects.',
                    'items' => array(
                        'type' => 'object',
                    ),
                ),
                'upsell_ids' => array(
                    'type' => 'array',
                    'description' => 'Array of upsell product IDs. Each must be the ID of a product or a variation of this site; one that is not is refused before anything is saved.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'cross_sell_ids' => array(
                    'type' => 'array',
                    'description' => 'Array of cross-sell product IDs. Each must be the ID of a product or a variation of this site; one that is not is refused before anything is saved.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'author' => array(
                    'type' => 'integer',
                    'description' => 'ID of the user to reassign the product to (its post author). WooCommerce\'s own API has no such field, so WordPress saves the whole product for it. Assigning it to another user needs the edit_others_products capability.',
                ),
                'meta_data' => array(
                    'type' => 'array',
                    'description' => 'Custom fields other plugins or the theme keep on the item. Fields not sent stay as they are. Refused before anything is saved: a field WooCommerce, an SEO plugin, ACF or a page builder has its own argument or tool for, true or false (send the text the plugin stores, such as "yes" or "1"), and text over a stored list or object or the reverse.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'key' => array(
                                'type' => 'string',
                                'description' => 'The field\'s name (its meta key).',
                            ),
                            'value' => array(
                                'description' => 'Text, a number, a list or an object, stored whole. null deletes the field.',
                            ),
                            'id' => array(
                                'type' => 'integer',
                                'description' => 'The stored row\'s id, needed only when the key has several values.',
                            ),
                        ),
                        'required' => array(
                            'key',
                            'value',
                        ),
                    ),
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Delete_Product' => array(
        'description' => 'Permanently deletes a WooCommerce product by ID. Required: `id`. Deletion is immediate and irreversible — the product, its images (media records), and all its variations are deleted. Orders that included this product are preserved. To hide without deleting, use `wp_wc_update_product` with status="draft" instead. Returns { deleted: true, id }; if a plugin stops the delete, the call is an error. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the product to delete.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Product_Variations' => array(
        'description' => 'Lists variations for a WooCommerce variable product, paginated (default per_page 10). Returns { variations, product_id, total, total_pages, page, per_page }: total and total_pages count every variation of the product, so page through them with `page` until it reaches total_pages. Each variation carries its id, sku, price, stock_status, stock_quantity, and attributes; `_links` is omitted. Variations are read in WooCommerce\'s edit context, the one the variation write tools reply in: `image` is the variation\'s own image and null when it has none (the store then shows the parent product\'s image), `tax_class` reads "parent" when the variation uses the parent\'s tax class, and `downloads` lists its files even when the variation is not downloadable.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'product_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the variable product.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of variations per page.',
                    'default' => 10,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number.',
                    'default' => 1,
                ),
            ),
            'required' => array(
                'product_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Get_Product_Variation' => array(
        'description' => 'Gets a single WooCommerce product variation by parent product ID and variation ID. Required: `product_id`, `id`. Returns the full WC REST API v3 variation object — key fields: id, sku, global_unique_id (GTIN, UPC, EAN or ISBN; WooCommerce 9.2+), regular_price, sale_price, price, on_sale, status, stock_status, stock_quantity, manage_stock, weight, dimensions, attributes (array of {id,name,option}), image (or null), gallery_image_ids (WooCommerce 11.1+), description, downloadable, virtual, meta_data. The variation is read in WooCommerce\'s edit context, the one the variation write tools reply in: `image` is the variation\'s own image and null when it has none (the store then shows the parent product\'s image), `tax_class` reads "parent" when the variation uses the parent\'s tax class, and `downloads` lists its files even when the variation is not downloadable. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'product_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the parent variable product.',
                ),
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the variation to retrieve.',
                ),
            ),
            'required' => array(
                'product_id',
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Create_Product_Variation' => array(
        'description' => 'Creates a variation for a WooCommerce variable product. Required: product_id, attributes (array of {name, option}). Optional: regular_price, sale_price, sku, global_unique_id (GTIN, UPC, EAN or ISBN, as text), stock_quantity, manage_stock, stock_status, weight, description, status, virtual, downloadable, image ({id} or {src}, as for product images), gallery_image_ids (WooCommerce 11.1+: media library image IDs in order; the main image is left out), meta_data (custom fields: array of {key, value}). Returns the variation summary, plus image / gallery_image_ids / global_unique_id / meta_data as saved, each when sent. If **Easy MCP AI → Settings → Draft mode** saves new content as drafts (New content or Strict), status is silently overridden to `draft` regardless of the value supplied — outside the declared publish/private enum.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'product_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the parent variable product.',
                ),
                'attributes' => array(
                    'type' => 'array',
                    'description' => 'Array of attribute objects. Each item: { "name": "pa_size", "option": "Large" }.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'name' => array(
                                'type' => 'string',
                            ),
                            'option' => array(
                                'type' => 'string',
                            ),
                        ),
                    ),
                ),
                'regular_price' => array(
                    'type' => 'string',
                    'description' => 'Variation regular price.',
                ),
                'sale_price' => array(
                    'type' => 'string',
                    'description' => 'Variation sale price.',
                ),
                'sku' => array(
                    'type' => 'string',
                    'description' => 'Variation SKU.',
                ),
                'global_unique_id' => array(
                    'type' => 'string',
                    'description' => 'GTIN, UPC, EAN or ISBN (WooCommerce 9.2+), as text so leading zeros are kept; "" removes it. Digits and hyphens, plus a final ISBN-10 X from WooCommerce 10.9; spaces, tabs and line breaks are dropped. Refused when another product or variation already has it.',
                ),
                'stock_quantity' => array(
                    'type' => 'integer',
                    'description' => 'Stock quantity.',
                ),
                'manage_stock' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to manage stock.',
                ),
                'stock_status' => array(
                    'type' => 'string',
                    'description' => 'Stock status.',
                    'enum' => array(
                        'instock',
                        'outofstock',
                        'onbackorder',
                    ),
                ),
                'weight' => array(
                    'type' => 'string',
                    'description' => 'Variation weight.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'Variation description.',
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'Variation status.',
                    'enum' => array(
                        'publish',
                        'private',
                    ),
                    'default' => 'publish',
                ),
                'virtual' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the variation is virtual.',
                ),
                'downloadable' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the variation is downloadable.',
                ),
                'image' => array(
                    'type' => 'object',
                    'properties' => array(
                        'id' => array(
                            'type' => 'integer',
                            'description' => 'Media library image ID (wp_list_media, wp_upload_media_from_url). Preferred: nothing is downloaded.',
                        ),
                        'src' => array(
                            'type' => 'string',
                            'description' => 'Image URL, downloaded as a NEW media item on every call. Use `id` for images already in the library.',
                        ),
                        'alt' => array(
                            'type' => 'string',
                            'description' => 'Alt text, saved on the image itself. "" and "0" are ignored.',
                        ),
                        'name' => array(
                            'type' => 'string',
                            'description' => 'Image title in the media library. "" and "0" are ignored.',
                        ),
                    ),
                    'description' => 'Main variation image.',
                ),
                'gallery_image_ids' => array(
                    'type' => 'array',
                    'description' => 'WooCommerce 11.1+: media library image IDs, in order.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'meta_data' => array(
                    'type' => 'array',
                    'description' => 'Custom fields other plugins or the theme keep on the item. Fields not sent stay as they are. Refused before anything is saved: a field WooCommerce, an SEO plugin, ACF or a page builder has its own argument or tool for, true or false (send the text the plugin stores, such as "yes" or "1").',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'key' => array(
                                'type' => 'string',
                                'description' => 'The field\'s name (its meta key).',
                            ),
                            'value' => array(
                                'description' => 'Text, a number, a list or an object, stored whole.',
                            ),
                        ),
                        'required' => array(
                            'key',
                            'value',
                        ),
                    ),
                ),
            ),
            'required' => array(
                'product_id',
                'attributes',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Update_Product_Variation' => array(
        'description' => 'Updates an existing WooCommerce product variation (PUT/PATCH semantics). Required: `product_id`, `id`. Optional: `regular_price`, `sale_price` (set "" to remove a sale), `sku`, `global_unique_id` (GTIN, UPC, EAN or ISBN, as text; "" removes it), `stock_quantity`, `manage_stock`, `stock_status` (instock/outofstock/onbackorder), `status` (publish/private), `weight`, `description`, `virtual`, `downloadable`, `attributes` (array of {name, option}; [] clears them, so the variation matches any value), `image` ({id} or {src}, as for product images; {} removes it), `gallery_image_ids` (WooCommerce 11.1+: media library image IDs in order; replaces the gallery, [] clears it, the main image is left out), `meta_data` (custom fields: array of {key, value}; value null deletes one). Returns the updated variation summary, plus `image` / `gallery_image_ids` / `global_unique_id` / `meta_data` as saved, each when sent. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'product_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the parent variable product.',
                ),
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the variation to update.',
                ),
                'regular_price' => array(
                    'type' => 'string',
                    'description' => 'Variation regular price.',
                ),
                'sale_price' => array(
                    'type' => 'string',
                    'description' => 'Variation sale price. Pass "" to remove a sale.',
                ),
                'sku' => array(
                    'type' => 'string',
                    'description' => 'Variation SKU.',
                ),
                'global_unique_id' => array(
                    'type' => 'string',
                    'description' => 'GTIN, UPC, EAN or ISBN (WooCommerce 9.2+), as text so leading zeros are kept; "" removes it. Digits and hyphens, plus a final ISBN-10 X from WooCommerce 10.9; spaces, tabs and line breaks are dropped. Refused when another product or variation already has it.',
                ),
                'stock_quantity' => array(
                    'type' => 'integer',
                    'description' => 'Stock quantity.',
                ),
                'manage_stock' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to manage stock.',
                ),
                'stock_status' => array(
                    'type' => 'string',
                    'description' => 'Stock status.',
                    'enum' => array(
                        'instock',
                        'outofstock',
                        'onbackorder',
                    ),
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'Variation status.',
                    'enum' => array(
                        'publish',
                        'private',
                    ),
                ),
                'weight' => array(
                    'type' => 'string',
                    'description' => 'Variation weight.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'Variation description.',
                ),
                'virtual' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the variation is virtual.',
                ),
                'downloadable' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the variation is downloadable.',
                ),
                'attributes' => array(
                    'type' => 'array',
                    'description' => 'Array of attribute objects. Each item: { "name": "pa_size", "option": "Large" }.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'name' => array(
                                'type' => 'string',
                            ),
                            'option' => array(
                                'type' => 'string',
                            ),
                        ),
                    ),
                ),
                'image' => array(
                    'type' => 'object',
                    'properties' => array(
                        'id' => array(
                            'type' => 'integer',
                            'description' => 'Media library image ID (wp_list_media, wp_upload_media_from_url). Preferred: nothing is downloaded.',
                        ),
                        'src' => array(
                            'type' => 'string',
                            'description' => 'Image URL, downloaded as a NEW media item on every call. Use `id` for images already in the library.',
                        ),
                        'alt' => array(
                            'type' => 'string',
                            'description' => 'Alt text, saved on the image itself. "" and "0" are ignored.',
                        ),
                        'name' => array(
                            'type' => 'string',
                            'description' => 'Image title in the media library. "" and "0" are ignored.',
                        ),
                    ),
                    'description' => 'Main variation image. {} removes it.',
                ),
                'gallery_image_ids' => array(
                    'type' => 'array',
                    'description' => 'WooCommerce 11.1+: media library image IDs, in order. Replaces the gallery; [] clears it.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'meta_data' => array(
                    'type' => 'array',
                    'description' => 'Custom fields other plugins or the theme keep on the item. Fields not sent stay as they are. Refused before anything is saved: a field WooCommerce, an SEO plugin, ACF or a page builder has its own argument or tool for, true or false (send the text the plugin stores, such as "yes" or "1"), and text over a stored list or object or the reverse.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'key' => array(
                                'type' => 'string',
                                'description' => 'The field\'s name (its meta key).',
                            ),
                            'value' => array(
                                'description' => 'Text, a number, a list or an object, stored whole. null deletes the field.',
                            ),
                            'id' => array(
                                'type' => 'integer',
                                'description' => 'The stored row\'s id, needed only when the key has several values.',
                            ),
                        ),
                        'required' => array(
                            'key',
                            'value',
                        ),
                    ),
                ),
            ),
            'required' => array(
                'product_id',
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Delete_Product_Variation' => array(
        'description' => 'Permanently deletes a WooCommerce product variation by parent product ID and variation ID. Required: `product_id`, `id`. Deletion is immediate and irreversible (force=true). Orders that included this variation are preserved. Returns { deleted: true, id, product_id }; if a plugin stops the delete, the call is an error. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'product_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the parent variable product.',
                ),
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the variation to delete.',
                ),
            ),
            'required' => array(
                'product_id',
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Product_Categories' => array(
        'description' => 'Lists WooCommerce product categories. Optional: `search`, `per_page` (default 100 — high default to get all categories in one call), `page`, `hide_empty` (boolean, default false — true returns only categories with products). Returns array of { id, name, slug, parent (0 if top-level), count, description, image }; each category\'s SEO head markup (yoast_head*, aioseo_head*, aioseo_breadcrumb*) and `_links` are omitted. Categories are hierarchical — use the `id` when assigning categories to products via the `categories` field. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of categories per page.',
                    'default' => 100,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number.',
                    'default' => 1,
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Search term.',
                ),
                'hide_empty' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to hide empty categories.',
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Orders' => array(
        'description' => 'Lists WooCommerce orders with optional filtering by status, customer, and date range. Returns id, number, status, total, customer_id, billing (name, email), date_created, and rest_url (the REST API self-link for the order, not a public permalink).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'status' => array(
                    'type' => 'string',
                    'description' => 'Filter by order status.',
                    'enum' => array(
                        'pending',
                        'processing',
                        'on-hold',
                        'completed',
                        'cancelled',
                        'refunded',
                        'failed',
                        'trash',
                        'any',
                    ),
                    'default' => 'any',
                ),
                'customer' => array(
                    'type' => 'integer',
                    'description' => 'Customer user ID.',
                ),
                'after' => array(
                    'type' => 'string',
                    'description' => 'ISO 8601 date. Filter orders created after this date.',
                ),
                'before' => array(
                    'type' => 'string',
                    'description' => 'ISO 8601 date. Filter orders created before this date.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of orders per page.',
                    'default' => 10,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number.',
                    'default' => 1,
                ),
                'orderby' => array(
                    'type' => 'string',
                    'description' => 'Sort field.',
                    'enum' => array(
                        'date',
                        'id',
                        'title',
                        'modified',
                    ),
                    'default' => 'date',
                ),
                'order' => array(
                    'type' => 'string',
                    'description' => 'Sort direction.',
                    'enum' => array(
                        'asc',
                        'desc',
                    ),
                    'default' => 'desc',
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Get_Order' => array(
        'description' => 'Gets a single WooCommerce order by ID. Required: `id`. Returns the full WooCommerce REST API v3 order object — key fields: id, number, status, currency, date_created, date_modified, customer_id, customer_note, billing (address object), shipping (address object), payment_method, payment_method_title, transaction_id, date_paid, date_completed, discount_total, shipping_total, cart_tax, total, total_tax, line_items (array with product_id/name/quantity/total), shipping_lines, coupon_lines, fee_lines, tax_lines, refunds, meta_data. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the order to retrieve.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Create_Order' => array(
        'description' => 'Creates a new WooCommerce order programmatically. Required: line_items (array of objects with product_id and quantity; also accepts variation_id, required when product_id refers to a variable product). Optional: status (Setting the status to "refunded" returns no money: WooCommerce records a refund of the remaining total without asking the payment gateway, and restocks nothing. To return money, refund the order from its WooCommerce order screen instead; once this status is set the order has nothing left to refund there, and the money must be returned through the payment gateway separately.), customer_id, billing (object), shipping (object), coupon_lines (array), set_paid, currency, customer_note, shipping_lines, fee_lines, meta_data, transaction_id. Returns id, number, status, total, and rest_url (the REST API self-link for the order, not a public permalink).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'line_items' => array(
                    'type' => 'array',
                    'description' => 'Array of line item objects with product_id and quantity.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'product_id' => array(
                                'type' => 'integer',
                            ),
                            'variation_id' => array(
                                'type' => 'integer',
                                'description' => 'Variation ID, required when product_id refers to a variable product.',
                            ),
                            'quantity' => array(
                                'type' => 'integer',
                            ),
                        ),
                    ),
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'Order status.',
                    'enum' => array(
                        'pending',
                        'processing',
                        'on-hold',
                        'completed',
                        'cancelled',
                        'refunded',
                        'failed',
                    ),
                    'default' => 'pending',
                ),
                'customer_id' => array(
                    'type' => 'integer',
                    'description' => 'Customer user ID.',
                ),
                'billing' => array(
                    'type' => 'object',
                    'description' => 'Billing address object.',
                ),
                'shipping' => array(
                    'type' => 'object',
                    'description' => 'Shipping address object.',
                ),
                'coupon_lines' => array(
                    'type' => 'array',
                    'description' => 'Array of coupon objects. Each item: { "code": "COUPON_CODE" }.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'code' => array(
                                'type' => 'string',
                            ),
                        ),
                    ),
                ),
                'set_paid' => array(
                    'type' => 'boolean',
                    'description' => 'Mark the order as paid (true) or pending payment (false).',
                ),
                'currency' => array(
                    'type' => 'string',
                    'description' => 'Currency the order was created with, in ISO format (e.g. USD, EUR).',
                ),
                'customer_note' => array(
                    'type' => 'string',
                    'description' => 'Note left by customer during checkout.',
                ),
                'shipping_lines' => array(
                    'type' => 'array',
                    'description' => 'Array of shipping line objects (method_id, method_title, total, meta_data).',
                    'items' => array(
                        'type' => 'object',
                    ),
                ),
                'fee_lines' => array(
                    'type' => 'array',
                    'description' => 'Array of fee line objects (name, total, tax_status, meta_data).',
                    'items' => array(
                        'type' => 'object',
                    ),
                ),
                'meta_data' => array(
                    'type' => 'array',
                    'description' => 'Array of meta data objects with key and value.',
                    'items' => array(
                        'type' => 'object',
                    ),
                ),
                'transaction_id' => array(
                    'type' => 'string',
                    'description' => 'Unique transaction ID for the order.',
                ),
            ),
            'required' => array(
                'line_items',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Update_Order' => array(
        'description' => 'Updates a WooCommerce order (PATCH semantics). Required: `id`. Optional: `status` (pending/processing/on-hold/completed/cancelled/refunded/failed — changing to "completed" triggers completion hooks including stock reduction and download access; Setting the status to "refunded" returns no money: WooCommerce records a refund of the remaining total without asking the payment gateway, and restocks nothing. To return money, refund the order from its WooCommerce order screen instead; once this status is set the order has nothing left to refund there, and the money must be returned through the payment gateway separately.), `customer_note` (visible to customer), `billing` (object: first_name, last_name, company, address_1, address_2, city, state, postcode, country, email, phone), `shipping` (same fields minus email/phone). This tool does not currently support editing order line items (WooCommerce itself allows it via REST, but this tool does not expose those parameters). Returns a summary of the updated order: `id`, `number`, `status`, `total`, and a `note` when the call set the status to refunded. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the order to update.',
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'New order status.',
                    'enum' => array(
                        'pending',
                        'processing',
                        'on-hold',
                        'completed',
                        'cancelled',
                        'refunded',
                        'failed',
                    ),
                ),
                'customer_note' => array(
                    'type' => 'string',
                    'description' => 'Note left by customer during checkout.',
                ),
                'billing' => array(
                    'type' => 'object',
                    'description' => 'Billing address object.',
                ),
                'shipping' => array(
                    'type' => 'object',
                    'description' => 'Shipping address object.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Order_Notes' => array(
        'description' => 'Lists all notes attached to a WooCommerce order. Required: `order_id`. Returns { notes: [...] } where each note includes id, note (text), date_created, customer_note (true = customer-visible, false = private/internal), added_by (system/admin username); `_links` is omitted. Includes system-generated status-change notes (e.g. "Order status changed from pending to processing"). Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'order_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the order.',
                ),
            ),
            'required' => array(
                'order_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Create_Order_Note' => array(
        'description' => 'Adds a note to a WooCommerce order. Required: `order_id`, `note` (the note text). Optional: `customer_note` (boolean, default false — true makes the note visible to the customer in their order emails and account page; false = private/internal note only). Returns the created note object including id, note content, date_created, customer_note flag. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'order_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the order.',
                ),
                'note' => array(
                    'type' => 'string',
                    'description' => 'The note content.',
                ),
                'customer_note' => array(
                    'type' => 'boolean',
                    'description' => 'If true, the note is visible to the customer in their order emails and account.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'order_id',
                'note',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Order_Refunds' => array(
        'description' => 'Lists all refunds issued for a WooCommerce order. Required: `order_id`. Returns { refunds: [...] } where each refund includes id, date_created, amount (string), reason, refunded_by (user ID), line_items (which items/quantities were refunded). Use `wp_wc_get_order` to get the parent order\'s total and status first. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'order_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the order.',
                ),
            ),
            'required' => array(
                'order_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Customers' => array(
        'description' => 'Lists WooCommerce customers. Optional: `search` (name/email), `email` (exact email filter), `role` (WordPress role slug — default "all" which returns all roles; use "customer" to filter to WooCommerce customers only), `orderby` (id/include/name/registered_date — default registered_date; these are the only values the WooCommerce API accepts), `order` (asc/desc — default desc), `per_page` (default 10), `page`. Returns { customers: [ { id, email, first_name, last_name, username, date_created } ], total, total_pages, page, per_page }, where total and total_pages count every customer that matches the filters. Order counts and lifetime spend are NOT available — the WooCommerce v3 customers API does not return them. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of customers per page.',
                    'default' => 10,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number.',
                    'default' => 1,
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Search by name/email.',
                ),
                'email' => array(
                    'type' => 'string',
                    'description' => 'Filter by email address.',
                ),
                'role' => array(
                    'type' => 'string',
                    'description' => 'Filter by WordPress user role. Default "all" returns all roles; use "customer" to filter to WooCommerce customers only.',
                    'default' => 'all',
                ),
                'orderby' => array(
                    'type' => 'string',
                    'description' => 'Sort field.',
                    'enum' => array(
                        'id',
                        'include',
                        'name',
                        'registered_date',
                    ),
                    'default' => 'registered_date',
                ),
                'order' => array(
                    'type' => 'string',
                    'description' => 'Sort direction.',
                    'enum' => array(
                        'asc',
                        'desc',
                    ),
                    'default' => 'desc',
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Get_Customer' => array(
        'description' => 'Gets a single WooCommerce customer by ID. Required: `id` (WooCommerce customer ID — same as WordPress user ID; get it from `wp_wc_list_customers`). Returns WooCommerce\'s `/wc/v3/customers/<id>` response verbatim: id, email, first_name, last_name, username, role, avatar_url, is_paying_customer, billing (address object), shipping (address object), meta_data, date_created, date_modified. `meta_data` (administrators only) leaves out auth-sensitive user meta, such as a two-factor secret or session tokens, and `withheld_keys` names what it left out. Note `orders_count` and `total_spent` are NOT returned — WooCommerce dropped them from the v3 customer schema (they remain only in the deprecated v1/v2 controllers). For this customer\'s orders use `wp_wc_list_orders` with `customer` set to this ID: its default `status` (`any`) includes cancelled, refunded, failed and pending orders, so filter by `status` for paid ones, and its top-level `total` is the number of orders, not a sum of money (each order\'s own `total` is its amount). Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the customer to retrieve.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Create_Customer' => array(
        'description' => 'Creates a new WooCommerce customer account. Required: email. Optional: first_name, last_name, username, password, billing, shipping.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'email' => array(
                    'type' => 'string',
                    'description' => 'Customer email address.',
                ),
                'first_name' => array(
                    'type' => 'string',
                    'description' => 'Customer first name.',
                ),
                'last_name' => array(
                    'type' => 'string',
                    'description' => 'Customer last name.',
                ),
                'username' => array(
                    'type' => 'string',
                    'description' => 'Customer username.',
                ),
                'password' => array(
                    'type' => 'string',
                    'description' => 'Customer password.',
                ),
                'billing' => array(
                    'type' => 'object',
                    'description' => 'Billing address object.',
                ),
                'shipping' => array(
                    'type' => 'object',
                    'description' => 'Shipping address object.',
                ),
            ),
            'required' => array(
                'email',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Update_Customer' => array(
        'description' => 'Updates a WooCommerce customer account (PATCH semantics). Required: `id`. Optional: `email`, `first_name`, `last_name`, `username`, `password` (hashed on save, not returned), `billing` (object: first_name, last_name, company, address_1, address_2, city, state, postcode, country, email, phone), `shipping` (object: first_name, last_name, company, address_1, address_2, city, state, postcode, country). Returns a summary of the updated customer: `id`, `email`, `first_name`, `last_name`. Setting a password or changing the email address is the kind of call the site\'s approval switch pauses (when it is on and nothing in the approval settings exempts it), as for `wp_update_user`. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the customer to update.',
                ),
                'email' => array(
                    'type' => 'string',
                    'description' => 'Customer email address.',
                ),
                'first_name' => array(
                    'type' => 'string',
                    'description' => 'Customer first name.',
                ),
                'last_name' => array(
                    'type' => 'string',
                    'description' => 'Customer last name.',
                ),
                'billing' => array(
                    'type' => 'object',
                    'description' => 'Billing address object.',
                ),
                'shipping' => array(
                    'type' => 'object',
                    'description' => 'Shipping address object.',
                ),
                'password' => array(
                    'type' => 'string',
                    'description' => 'Customer password.',
                ),
                'username' => array(
                    'type' => 'string',
                    'description' => 'Customer username.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Delete_Customer' => array(
        'description' => 'Permanently deletes a WooCommerce customer account by ID. Required: `id`. Deletion is immediate and irreversible — no trash. On a single site the WordPress user account is deleted with it. Orders placed by this customer are preserved (they retain the billing info). Returns { deleted: true, id, scope }: `scope` is "account" when the account was deleted, and on multisite "site", because WooCommerce then removes the customer from this site only and keeps the network account (as `wp_delete_user` without `network` does); for a customer who is not a member of this site the call is an error, because nothing is removed. If a plugin stops the delete, the call is an error. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the customer to delete.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Coupons' => array(
        'description' => 'Lists WooCommerce coupons. Optional: `search`, `code` (filter by exact coupon code), `per_page` (default 10), `page`. Returns `{ coupons, page }` where each coupon has { id, code, discount_type (percent/fixed_cart/fixed_product), amount, usage_count, usage_limit, date_expires }. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of coupons per page.',
                    'default' => 10,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number.',
                    'default' => 1,
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Search term.',
                ),
                'code' => array(
                    'type' => 'string',
                    'description' => 'Filter by exact coupon code.',
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Get_Coupon' => array(
        'description' => 'Gets a single WooCommerce coupon by ID. Required: `id` (get it from `wp_wc_list_coupons`). Returns WooCommerce\'s `/wc/v3/coupons/<id>` response verbatim: id, code, amount, discount_type (percent/fixed_cart/fixed_product), description, date_created, date_modified, date_expires, usage_count, individual_use, product_ids, excluded_product_ids, usage_limit, usage_limit_per_user, limit_usage_to_x_items, free_shipping, product_categories, excluded_product_categories, exclude_sale_items, minimum_amount, maximum_amount, email_restrictions, used_by, meta_data. Use this to verify fields that `wp_wc_update_coupon` accepts but does not echo back. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the coupon to retrieve.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Create_Coupon' => array(
        'description' => 'Creates a WooCommerce coupon. Required: code, discount_type (percent/fixed_cart/fixed_product), amount (string, e.g. "10" = 10% or $10, depending on discount_type). Optional: date_expires, usage_limit, minimum_amount, maximum_amount, free_shipping. Returns id, code, discount_type, amount, and rest_url (the REST API self-link for the coupon, not a public permalink).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'code' => array(
                    'type' => 'string',
                    'description' => 'Coupon code.',
                ),
                'discount_type' => array(
                    'type' => 'string',
                    'description' => 'Discount type.',
                    'enum' => array(
                        'percent',
                        'fixed_cart',
                        'fixed_product',
                    ),
                ),
                'amount' => array(
                    'type' => 'string',
                    'description' => 'Coupon amount (string, e.g. "10" = 10% or $10, depending on discount_type).',
                ),
                'date_expires' => array(
                    'type' => 'string',
                    'description' => 'Coupon expiry date in YYYY-MM-DD format.',
                ),
                'usage_limit' => array(
                    'type' => 'integer',
                    'description' => 'How many times the coupon can be used in total.',
                ),
                'minimum_amount' => array(
                    'type' => 'string',
                    'description' => 'Minimum order amount that needs to be in the cart.',
                ),
                'maximum_amount' => array(
                    'type' => 'string',
                    'description' => 'Maximum order amount allowed when using the coupon.',
                ),
                'free_shipping' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to grant free shipping.',
                ),
            ),
            'required' => array(
                'code',
                'discount_type',
                'amount',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Update_Coupon' => array(
        'description' => 'Updates an existing WooCommerce coupon (PATCH semantics). Required: `id`. Optional: `code`, `discount_type` (percent/fixed_cart/fixed_product), `amount` (string, e.g. "10" = 10% or $10), `date_expires` (YYYY-MM-DD format, or "" empty string to remove expiry), `usage_limit` (max total uses, null = unlimited), `usage_limit_per_user`, `minimum_amount`, `maximum_amount`, `free_shipping` (boolean), `individual_use`, `exclude_sale_items`, `product_ids`, `excluded_product_ids`. Returns a summary of the updated coupon: `id`, `code`, `discount_type`, `amount`.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the coupon to update.',
                ),
                'code' => array(
                    'type' => 'string',
                    'description' => 'Coupon code.',
                ),
                'discount_type' => array(
                    'type' => 'string',
                    'description' => 'Discount type.',
                    'enum' => array(
                        'percent',
                        'fixed_cart',
                        'fixed_product',
                    ),
                ),
                'amount' => array(
                    'type' => 'string',
                    'description' => 'Coupon amount.',
                ),
                'date_expires' => array(
                    'type' => 'string',
                    'description' => 'Coupon expiry date in YYYY-MM-DD format, or an empty string ("") to remove the expiry.',
                ),
                'usage_limit' => array(
                    'type' => 'integer',
                    'description' => 'How many times the coupon can be used in total.',
                ),
                'minimum_amount' => array(
                    'type' => 'string',
                    'description' => 'Minimum order amount.',
                ),
                'maximum_amount' => array(
                    'type' => 'string',
                    'description' => 'Maximum order amount.',
                ),
                'free_shipping' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to grant free shipping.',
                ),
                'individual_use' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the coupon can only be used alone.',
                ),
                'exclude_sale_items' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to exclude sale items from the coupon.',
                ),
                'usage_limit_per_user' => array(
                    'type' => 'integer',
                    'description' => 'How many times each individual user can use the coupon.',
                ),
                'product_ids' => array(
                    'type' => 'array',
                    'description' => 'List of product IDs the coupon applies to. Each must be the ID of a product or a variation of this site; one that is not is refused before anything is saved.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'excluded_product_ids' => array(
                    'type' => 'array',
                    'description' => 'List of product IDs the coupon does not apply to. Each must be the ID of a product or a variation of this site; one that is not is refused before anything is saved.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Delete_Coupon' => array(
        'description' => 'Permanently deletes a WooCommerce coupon by ID. Required: `id`. Deletion is immediate and irreversible — no trash. Returns { deleted: true, id }; if a plugin stops the delete, the call is an error. Use `wp_wc_list_coupons` to find the ID by code. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the coupon to delete.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Report_Sales' => array(
        'description' => 'Gets the WooCommerce sales summary. Optional: `period` (week/month/last_month/year — defaults to month when no dates given), `date_min` (YYYY-MM-DD), `date_max` (YYYY-MM-DD). Use `date_min`/`date_max` for custom ranges; use `period` for predefined windows — do not combine both. Returns { total_sales, net_sales, average_sales, total_orders, total_items, total_tax, total_shipping, total_refunds, total_discount, orders (daily breakdown array) }. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'date_min' => array(
                    'type' => 'string',
                    'description' => 'Start date YYYY-MM-DD.',
                ),
                'date_max' => array(
                    'type' => 'string',
                    'description' => 'End date YYYY-MM-DD.',
                ),
                'period' => array(
                    'type' => 'string',
                    'description' => 'Reporting period.',
                    'enum' => array(
                        'week',
                        'month',
                        'last_month',
                        'year',
                    ),
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Report_Top_Sellers' => array(
        'description' => 'Gets the top-selling WooCommerce products ranked by quantity sold. Optional: `period` (week/month/last_month/year), `date_min` / `date_max` (YYYY-MM-DD for custom range). Always returns a fixed 12 rows — WooCommerce\'s top-sellers report endpoint has no row-count parameter, so there is nothing to tune. Returns array of { name, product_id, quantity } ordered by quantity descending — the product name is in `name`, not `title`. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'date_min' => array(
                    'type' => 'string',
                    'description' => 'Start date YYYY-MM-DD.',
                ),
                'date_max' => array(
                    'type' => 'string',
                    'description' => 'End date YYYY-MM-DD.',
                ),
                'period' => array(
                    'type' => 'string',
                    'description' => 'Reporting period.',
                    'enum' => array(
                        'week',
                        'month',
                        'last_month',
                        'year',
                    ),
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Report_Orders' => array(
        'description' => 'Gets WooCommerce order counts broken down by status. No parameters. Returns array of { slug, name, total } — one entry per order status (e.g. pending, processing, completed, refunded, cancelled). Use for a quick overview of order pipeline health. For filtered order lists use `wp_wc_list_orders`. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Report_Products' => array(
        'description' => 'Gets WooCommerce product counts broken down by type. No parameters. Returns array of { slug, name, total } — one entry per product type (e.g. simple, variable, grouped, external). Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Report_Customers' => array(
        'description' => 'Gets WooCommerce customer counts broken down by customer type. No parameters. Returns array of { slug, name, total } — typically entries for "paying_customer" and "non_paying_customer". Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Webhooks' => array(
        'description' => 'Lists all configured WooCommerce webhooks with their topic, delivery URL, and status.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of webhooks per page.',
                    'default' => 20,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number.',
                    'default' => 1,
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'Filter by status.',
                    'enum' => array(
                        'active',
                        'paused',
                        'disabled',
                    ),
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Search webhooks by name.',
                ),
                'after' => array(
                    'type' => 'string',
                    'description' => 'Filter webhooks created after this date (ISO 8601).',
                ),
                'before' => array(
                    'type' => 'string',
                    'description' => 'Filter webhooks created before this date (ISO 8601).',
                ),
                'order' => array(
                    'type' => 'string',
                    'description' => 'Sort direction.',
                    'enum' => array(
                        'asc',
                        'desc',
                    ),
                    'default' => 'desc',
                ),
                'orderby' => array(
                    'type' => 'string',
                    'description' => 'Sort field.',
                    'enum' => array(
                        'id',
                        'date',
                    ),
                    'default' => 'id',
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Create_Webhook' => array(
        'description' => 'Creates a WooCommerce webhook. Required: name, topic (e.g. order.created, product.updated, customer.created), delivery_url. The webhook fires when the topic event occurs.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'name' => array(
                    'type' => 'string',
                    'description' => 'Webhook name.',
                ),
                'topic' => array(
                    'type' => 'string',
                    'description' => 'Event topic. Examples: order.created, order.updated, order.deleted, product.created, product.updated, product.deleted, customer.created, customer.updated.',
                ),
                'delivery_url' => array(
                    'type' => 'string',
                    'description' => 'URL where the webhook will deliver its payload.',
                ),
                'secret' => array(
                    'type' => 'string',
                    'description' => 'Secret key for HMAC-SHA256 signature verification.',
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'Webhook status.',
                    'enum' => array(
                        'active',
                        'paused',
                        'disabled',
                    ),
                    'default' => 'active',
                ),
            ),
            'required' => array(
                'name',
                'topic',
                'delivery_url',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Update_Webhook' => array(
        'description' => 'Updates a WooCommerce webhook (PATCH semantics). Required: `id`. Optional: `name`, `delivery_url` (URL that receives the payload), `topic` (e.g. order.created/product.updated/customer.created), `status` (active/paused/disabled — use "paused" to temporarily stop deliveries without deleting). `api_version` is refused: the WooCommerce REST API ignores it, and an update keeps the stored version. Returns { id, name, topic, delivery_url, status }. Use `wp_wc_list_webhooks` to find the ID. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the webhook to update.',
                ),
                'name' => array(
                    'type' => 'string',
                    'description' => 'Webhook name.',
                ),
                'delivery_url' => array(
                    'type' => 'string',
                    'description' => 'URL where the webhook will deliver its payload.',
                ),
                'topic' => array(
                    'type' => 'string',
                    'description' => 'Event topic.',
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'Webhook status.',
                    'enum' => array(
                        'active',
                        'paused',
                        'disabled',
                    ),
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Delete_Webhook' => array(
        'description' => 'Permanently deletes a WooCommerce webhook by ID. Required: `id`. Deletion stops all future deliveries immediately and is irreversible. To temporarily stop deliveries without deleting, use `wp_wc_update_webhook` with status="paused" instead. Returns { deleted: true, id }; if a plugin stops the delete, the call is an error. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the webhook to delete.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Shipping_Zones' => array(
        'description' => 'Lists all WooCommerce shipping zones. No parameters. Returns the array of zones from the WooCommerce API, each including id, name, order (display sort order) and locations (each { code, type }: country "US", state "US:CA", continent "EU" or postcode); `_links` is omitted. Zone id=0 is the special "Rest of the World" fallback zone: it covers every location no other zone does, so its locations list is empty. Use the `id` with `wp_wc_list_shipping_methods` to see what shipping options are configured per zone. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Shipping_Methods' => array(
        'description' => 'Lists the shipping methods configured for a specific WooCommerce shipping zone. Required: `zone_id` (get it from `wp_wc_list_shipping_zones`). Returns { methods: [...], zone_id } where each method includes id, instance_id, title, method_id (e.g. flat_rate/free_shipping/local_pickup), enabled (boolean), settings (cost, requires, etc.). Use `wp_wc_list_shipping_zones` first to discover zone IDs. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'zone_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the shipping zone.',
                ),
            ),
            'required' => array(
                'zone_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Tax_Rates' => array(
        'description' => 'Lists all WooCommerce tax rates with country, state, rate, name, and tax class.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of tax rates per page.',
                    'default' => 100,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'class' => array(
                    'type' => 'string',
                    'description' => 'Filter by tax class slug (e.g. standard, reduced-rate, zero-rate).',
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number.',
                    'default' => 1,
                ),
                'country' => array(
                    'type' => 'string',
                    'description' => 'Filter by country code (ISO 3166-1 alpha-2, e.g. US).',
                ),
                'state' => array(
                    'type' => 'string',
                    'description' => 'Filter by state code (e.g. CA).',
                ),
                'postcode' => array(
                    'type' => 'string',
                    'description' => 'Filter by postcode.',
                ),
                'city' => array(
                    'type' => 'string',
                    'description' => 'Filter by city name.',
                ),
                'order' => array(
                    'type' => 'string',
                    'description' => 'Sort direction.',
                    'enum' => array(
                        'asc',
                        'desc',
                    ),
                    'default' => 'asc',
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Payment_Gateways' => array(
        'description' => 'Lists all WooCommerce payment gateways, returning only safe metadata per gateway: id, title, description, enabled, method_title, method_description, order. The raw `settings` block (which may contain API credentials for gateways like Stripe/PayPal) is deliberately omitted.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Logs' => array(
        'description' => 'List WooCommerce\'s own logs (WooCommerce › Status › Logs): fatal errors, payment gateway, webhook and extension logs. The PHP error log is wp_get_error_log. Read a log with wp_wc_get_log, by its `source` or `file_id`. Optional: `source` (prefix, e.g. "stripe"), `limit` (default 50, max 200). Returns { storage ("file", "database", or "other" for a custom handler that cannot be read), handler, logging_enabled, level_threshold, retention_days, files: [{ file_id, source, rotation, date, size_bytes, modified }] newest first (database storage: sources: [{ source, entries, oldest, newest }]), total, returned }. Requires manage_woocommerce.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'source' => array(
                    'type' => 'string',
                    'description' => 'Only logs whose source starts with this text (case-insensitive), e.g. "fatal-errors" or "stripe".',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 200,
                    'default' => 50,
                    'description' => 'How many files (or database sources) to return, 1-200.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Get_Log' => array(
        'description' => 'Get the newest lines of one WooCommerce log (WooCommerce › Status › Logs), newest last: fatal errors, a payment gateway, webhook deliveries. Pass `source` (e.g. "fatal-errors": its newest day, or the day in `date`) or a `file_id` from wp_wc_list_logs, not both. Optional: `date` (YYYY-MM-DD, UTC), `level` (minimum: emergency, alert, critical, error, warning, notice, info, debug), `lines` (default 100, max 1000), `grep` (case-insensitive text, matched after redaction). Secrets are redacted; customer names, emails and addresses are not. Returns { storage, source, date, lines: [...], returned, truncated (a size, scan or time limit cut the result) }, plus file_id, rotation, size_bytes, modified, scanned_bytes for file storage or scanned_entries for database storage. A source with no log that day returns `reason`, not an error. PHP errors outside WooCommerce: wp_get_error_log. Requires manage_woocommerce.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'source' => array(
                    'type' => 'string',
                    'description' => 'Exact log source, e.g. "fatal-errors", "stripe", "webhooks-delivery". Reads the newest day of that source, or the day in `date`.',
                ),
                'file_id' => array(
                    'type' => 'string',
                    'description' => 'A file_id from wp_wc_list_logs, e.g. "fatal-errors-2026-10-09". File storage only; use instead of `source`.',
                ),
                'date' => array(
                    'type' => 'string',
                    'description' => 'Day to read, YYYY-MM-DD in UTC (WooCommerce starts a new file each UTC day). With `source` only.',
                ),
                'level' => array(
                    'type' => 'string',
                    'enum' => array(
                        'emergency',
                        'alert',
                        'critical',
                        'error',
                        'warning',
                        'notice',
                        'info',
                        'debug',
                    ),
                    'description' => 'Only entries at this level or more severe.',
                ),
                'lines' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 1000,
                    'default' => 100,
                    'description' => 'How many of the most recent (matching) lines to return, 1-1000.',
                ),
                'grep' => array(
                    'type' => 'string',
                    'description' => 'Only lines containing this text (case-insensitive, not a regex).',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Update_Store_Settings' => array(
        'description' => 'Changes WooCommerce store settings in one group. Required: `group` ("general", "tax" or "shipping") and `settings`, an object of setting id to new value, e.g. { "woocommerce_currency": "EUR", "woocommerce_price_num_decimals": "2" }. Find the ids, types and allowed values with wp_wc_get_store_settings. Checkboxes take true/false or "yes"/"no"; a select takes one of its options; a multiselect (e.g. woocommerce_specific_allowed_countries) takes the full list of codes and replaces the current one. Every value is checked before anything is saved, and an unknown id or value is refused. Changing woocommerce_currency does not convert any price: products keep their numbers in the new currency. Returns { group, changed, unchanged, settings: [{ id, value }], adjusted? }, read back after saving: `adjusted` lists each setting WooCommerce saved differently from what was sent (e.g. a negative number of decimals saved as positive), as { id, sent, saved }. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'group' => array(
                    'type' => 'string',
                    'description' => 'Settings group.',
                    'enum' => array(
                        'general',
                        'tax',
                        'shipping',
                    ),
                ),
                'settings' => array(
                    'type' => 'object',
                    'description' => 'Setting id to new value. Any setting id of the group (wp_wc_get_store_settings); values are strings, true/false for a checkbox, or a list of codes for a multiselect.',
                ),
            ),
            'required' => array(
                'group',
                'settings',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Countries' => array(
        'description' => 'Lists the country and state codes WooCommerce uses for shipping zone locations, tax rates and the store\'s selling and shipping countries. No arguments: every country as { code, name, states_count }. Optional: `code` (e.g. "US") for that country with its states, each { code, name }; a zone location for a state is written "US:CA". Continent codes for zone locations: AF, AN, AS, EU, NA, OC, SA. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'code' => array(
                    'type' => 'string',
                    'description' => 'Two-letter country code, e.g. "US", to list its states.',
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Delete_Shipping_Zone' => array(
        'description' => 'Permanently deletes a WooCommerce shipping zone together with its locations and every shipping method in it; addresses it covered fall to the next matching zone or to "Rest of the world". Required: `id` (wp_wc_list_shipping_zones). Zone 0 ("Rest of the world") cannot be deleted. There is no trash and no undo. Returns { deleted: true, id, name }; if a plugin stops the delete, the call is an error. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'Zone id.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Add_Shipping_Method' => array(
        'description' => 'Adds a shipping method to a WooCommerce shipping zone. Required: `zone_id` (wp_wc_list_shipping_zones; 0 is "Rest of the world") and `method_id`: "flat_rate", "free_shipping", "local_pickup", or another method a shipping plugin adds (an unknown id is refused with the list). Optional: `enabled` (default true) and `settings`, an object of setting id to value, e.g. flat_rate { "title": "Standard", "cost": "5", "tax_status": "taxable" } (cost may be a formula such as "5 + 2 * [qty]"), free_shipping { "requires": "min_amount", "min_amount": "50" }. A setting the method does not have is refused. Returns { zone_id, instance_id, method_id, title, enabled, order, settings }. Change it later with wp_wc_update_shipping_method. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'zone_id' => array(
                    'type' => 'integer',
                    'description' => 'Zone id; 0 is "Rest of the world".',
                ),
                'method_id' => array(
                    'type' => 'string',
                    'description' => 'Method type, e.g. flat_rate, free_shipping, local_pickup.',
                ),
                'enabled' => array(
                    'type' => 'boolean',
                    'description' => 'Whether customers can choose it. Default true.',
                ),
                'settings' => array(
                    'type' => 'object',
                    'description' => 'Setting id to value, e.g. { "title": "Standard", "cost": "5" }.',
                ),
            ),
            'required' => array(
                'zone_id',
                'method_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Update_Shipping_Method' => array(
        'description' => 'Changes a shipping method in a WooCommerce shipping zone. Required: `zone_id` and `instance_id` (both from wp_wc_list_shipping_methods; zone 0 is "Rest of the world"). Optional: `enabled` (true/false), `order` (integer) and `settings`, an object of setting id to value, e.g. { "cost": "7.50" }; settings not sent keep their value, and a setting the method does not have is refused. Returns { zone_id, instance_id, method_id, title, enabled, order, settings, changed }, where `changed` lists what differs from before ("enabled", "order", "settings.cost"); it is empty when the method already had these values. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'zone_id' => array(
                    'type' => 'integer',
                    'description' => 'Zone id; 0 is "Rest of the world".',
                ),
                'instance_id' => array(
                    'type' => 'integer',
                    'description' => 'The method\'s instance id in the zone.',
                ),
                'enabled' => array(
                    'type' => 'boolean',
                    'description' => 'Whether customers can choose it.',
                ),
                'order' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'Sort order within the zone.',
                ),
                'settings' => array(
                    'type' => 'object',
                    'description' => 'Setting id to new value, e.g. { "cost": "7.50" }.',
                ),
            ),
            'required' => array(
                'zone_id',
                'instance_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Delete_Shipping_Method' => array(
        'description' => 'Permanently removes a shipping method from a WooCommerce shipping zone, with its settings. Required: `zone_id` and `instance_id` (wp_wc_list_shipping_methods; zone 0 is "Rest of the world"). To stop offering it but keep its settings, use wp_wc_update_shipping_method with enabled=false instead. Returns { deleted: true, zone_id, instance_id, method_id, title }; if WooCommerce\'s read still finds the method afterwards, or does not answer that it is gone, the call is an error. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'zone_id' => array(
                    'type' => 'integer',
                    'description' => 'Zone id; 0 is "Rest of the world".',
                ),
                'instance_id' => array(
                    'type' => 'integer',
                    'description' => 'The method\'s instance id in the zone.',
                ),
            ),
            'required' => array(
                'zone_id',
                'instance_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Shipping_Classes' => array(
        'description' => 'Lists WooCommerce shipping classes, which group products for shipping costs (a flat rate method can charge per class). No arguments. Returns every class, sorted by name: { shipping_classes: [{ id, name, slug, description, count }] }, where `count` is the number of products in the class. Create, change or delete them with wp_wc_create_shipping_class, wp_wc_update_shipping_class and wp_wc_delete_shipping_class. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Create_Shipping_Class' => array(
        'description' => 'Creates a WooCommerce shipping class, used to give a group of products its own shipping cost (a flat rate method then gets a cost setting for the class). Required: `name`. Optional: `slug`, `description`. A name or slug that already exists is refused (find it with wp_wc_list_shipping_classes). Returns { id, name, slug, description, count }. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'name' => array(
                    'type' => 'string',
                    'description' => 'Class name, e.g. "Bulky items".',
                ),
                'slug' => array(
                    'type' => 'string',
                    'description' => 'URL-friendly identifier; made from the name when omitted.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'Description shown in the admin.',
                ),
            ),
            'required' => array(
                'name',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Update_Shipping_Class' => array(
        'description' => 'Changes a WooCommerce shipping class. Required: `id` (wp_wc_list_shipping_classes). Optional: `name`, `slug`, `description`. Products keep their class when its slug changes. Returns { id, name, slug, description, count, changed }, where `changed` lists the fields that differ from before (empty when the class already had these values). Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'Shipping class id.',
                ),
                'name' => array(
                    'type' => 'string',
                    'description' => 'New name.',
                ),
                'slug' => array(
                    'type' => 'string',
                    'description' => 'New slug.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'New description; an empty string clears it.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Delete_Shipping_Class' => array(
        'description' => 'Permanently deletes a WooCommerce shipping class. Required: `id` (wp_wc_list_shipping_classes). Its products are left with no shipping class. There is no trash and no undo. Returns { deleted: true, id, name, slug }; if the class still exists after WooCommerce answers, the call is an error. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'Shipping class id.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Update_Payment_Gateway' => array(
        'description' => 'Switches a WooCommerce payment method on or off, or changes the title and description customers see at checkout, or its position. Required: `id`, the gateway id from wp_wc_list_payment_gateways (e.g. "bacs", "cheque", "cod"). Optional: `enabled` (true/false), `title`, `description`, `order` (integer; lower shows first). Gateway settings such as API keys, accounts or modes are not changed by this tool; set those in WooCommerce › Settings › Payments. WooCommerce does not check that a gateway\'s account is set up before switching it on. Returns { id, title, description, enabled, order, changed }, where `changed` lists the fields that differ from before (empty when the gateway already had these values). Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'string',
                    'description' => 'Gateway id, e.g. "cod".',
                ),
                'enabled' => array(
                    'type' => 'boolean',
                    'description' => 'Whether customers can pay with it.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'Name shown at checkout.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'Text shown at checkout under the name.',
                ),
                'order' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'Position at checkout; lower shows first.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Create_Tax_Rate' => array(
        'description' => 'Creates a WooCommerce tax rate. Required: `rate` (percentage as a decimal string, e.g. "20") and `name` (shown to customers, e.g. "VAT"). Optional: `country` (two-letter code; empty for every country), `state` (e.g. "CA"), `postcodes` and `cities` (lists), `priority` (default 1; only one matching rate per priority applies), `compound` (default false), `shipping` (also tax shipping, default true), `order`, `class` (tax class slug from wp_wc_list_tax_classes, default "standard"). Taxes apply only while "woocommerce_calc_taxes" is "yes" (wp_wc_get_store_settings group "general"). Returns the rate { id, country, state, postcodes, cities, rate, name, priority, compound, shipping, order, class }. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'country' => array(
                    'type' => 'string',
                    'description' => 'Two-letter country code (wp_wc_list_countries); empty for every country.',
                ),
                'state' => array(
                    'type' => 'string',
                    'description' => 'State code without the country, e.g. "CA"; empty for every state.',
                ),
                'postcodes' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Postcodes the rate applies to; "902*" and ranges "90210...90299" work. Replaces the current list.',
                ),
                'cities' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Cities the rate applies to. Replaces the current list.',
                ),
                'rate' => array(
                    'type' => 'string',
                    'description' => 'Percentage as a decimal string, e.g. "20" or "7.25".',
                ),
                'name' => array(
                    'type' => 'string',
                    'description' => 'Name shown to customers, e.g. "VAT".',
                ),
                'priority' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'Priority; one rate per priority applies. Default 1.',
                ),
                'compound' => array(
                    'type' => 'boolean',
                    'description' => 'Applied on top of the other taxes. Default false.',
                ),
                'shipping' => array(
                    'type' => 'boolean',
                    'description' => 'Also applied to shipping. Default true.',
                ),
                'order' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'Sort order.',
                ),
                'class' => array(
                    'type' => 'string',
                    'description' => 'Tax class slug (wp_wc_list_tax_classes). Default "standard".',
                ),
            ),
            'required' => array(
                'rate',
                'name',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Update_Tax_Rate' => array(
        'description' => 'Changes a WooCommerce tax rate. Required: `id` (wp_wc_list_tax_rates). Optional: `country`, `state` (an empty string means every country or state), `postcodes` and `cities` (each replaces the current list), `rate`, `name`, `priority`, `compound`, `shipping`, `order`, `class`. WooCommerce cannot remove all of a rate\'s postcodes or cities through this route, so an empty list is refused: delete the rate and create it again without them. Returns the rate with `changed`, the fields that differ from before (empty when the rate already had these values). Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'Tax rate id.',
                ),
                'country' => array(
                    'type' => 'string',
                    'description' => 'Two-letter country code (wp_wc_list_countries); empty for every country.',
                ),
                'state' => array(
                    'type' => 'string',
                    'description' => 'State code without the country, e.g. "CA"; empty for every state.',
                ),
                'postcodes' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Postcodes the rate applies to; "902*" and ranges "90210...90299" work. Replaces the current list.',
                ),
                'cities' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Cities the rate applies to. Replaces the current list.',
                ),
                'rate' => array(
                    'type' => 'string',
                    'description' => 'Percentage as a decimal string, e.g. "20" or "7.25".',
                ),
                'name' => array(
                    'type' => 'string',
                    'description' => 'Name shown to customers, e.g. "VAT".',
                ),
                'priority' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'Priority; one rate per priority applies. Default 1.',
                ),
                'compound' => array(
                    'type' => 'boolean',
                    'description' => 'Applied on top of the other taxes. Default false.',
                ),
                'shipping' => array(
                    'type' => 'boolean',
                    'description' => 'Also applied to shipping. Default true.',
                ),
                'order' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'Sort order.',
                ),
                'class' => array(
                    'type' => 'string',
                    'description' => 'Tax class slug (wp_wc_list_tax_classes). Default "standard".',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Delete_Tax_Rate' => array(
        'description' => 'Permanently deletes a WooCommerce tax rate with its postcodes and cities. Required: `id` (wp_wc_list_tax_rates). Orders already placed keep the tax they were charged. There is no trash and no undo. Returns { deleted: true, id, name, rate, country }; if WooCommerce\'s read still finds the rate afterwards, or does not answer that it is gone, the call is an error. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'Tax rate id.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Tax_Classes' => array(
        'description' => 'Lists WooCommerce tax classes (e.g. standard, reduced-rate, zero-rate). No arguments. Returns { tax_classes: [{ slug, name }] }. A tax rate belongs to one class by its slug (wp_wc_list_tax_rates, wp_wc_create_tax_rate). Create or delete classes with wp_wc_create_tax_class and wp_wc_delete_tax_class. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Create_Tax_Class' => array(
        'description' => 'Creates a WooCommerce tax class, e.g. "Reduced rate", for products taxed differently. Required: `name`; the slug is made from it. A class that already exists is refused. Tax classes cannot be renamed. Add its rates with wp_wc_create_tax_rate `class` = the returned slug. Returns { slug, name }. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'name' => array(
                    'type' => 'string',
                    'description' => 'Class name, e.g. "Reduced rate".',
                ),
            ),
            'required' => array(
                'name',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Delete_Tax_Class' => array(
        'description' => 'Permanently deletes a WooCommerce tax class AND every tax rate in it. Required: `slug` (wp_wc_list_tax_classes). The "standard" class cannot be deleted. There is no trash and no undo. Returns { deleted: true, slug, name, rates_deleted }; if WooCommerce\'s read still finds the class afterwards, or does not answer that it is gone, the call is an error. Requires WooCommerce active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'slug' => array(
                    'type' => 'string',
                    'description' => 'Tax class slug, e.g. "reduced-rate".',
                ),
            ),
            'required' => array(
                'slug',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Batch_Update_Products' => array(
        'description' => 'Create, update, and/or delete up to 100 WooCommerce products in a single REST batch call. Provide any combination of `create` (array of product objects), `update` (array of product objects with `id`), `delete` (array of integer IDs). Default soft cap is 25 items per branch (raise via `easy_mcp_ai_wc_batch_soft_cap` filter). WooCommerce caps the combined total of create+update+delete at 100 items per request (not per branch) via `woocommerce_rest_batch_items_limit` filter. Returns { create: [...], update: [...], delete: [...] }, one row per item: its `id`, `status`, WooCommerce\'s `error` for an item it refused, and each field the item sent, as WooCommerce saved it (read the whole product with `wp_wc_get_product`); a deleted item is { id, status: "deleted", deleted: true }, and a delete WooCommerce refused { id, deleted: false, error }, and so is a delete WooCommerce answered as done while a plugin kept the product. WC REST permission_callback enforces per-item edit_product cap — partial failures are possible (failed items appear with error key). Each create and update item\'s `categories` must be product categories of this site as `{ id }` objects, and its `tags` product tags of this site as `{ id }` objects, or `{ name }` objects, which WooCommerce assigns, creating a tag that does not exist yet: WooCommerce drops an ID that names nothing and saves the rest, so one refuses the whole call before anything is sent, naming the item. Each item\'s `upsell_ids` and `cross_sell_ids` are checked the same way: every ID must be a product or a variation of this site. If **Easy MCP AI → Settings → Draft mode** saves new content as drafts (New content or Strict), every `create` item has its status silently overridden to `draft` regardless of the value supplied; `update` items are unaffected.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'create' => array(
                    'type' => 'array',
                    'description' => 'Array of product objects to create (any field accepted by the WC REST product schema, e.g. name, regular_price, sku, categories; extra/unrecognized keys are passed through).',
                    'items' => array(
                        'type' => 'object',
                    ),
                ),
                'update' => array(
                    'type' => 'array',
                    'description' => 'Array of product objects to update, each with `id` (any field accepted by the WC REST product schema; extra/unrecognized keys are passed through).',
                    'items' => array(
                        'type' => 'object',
                    ),
                ),
                'delete' => array(
                    'type' => 'array',
                    'description' => 'Array of product IDs to delete.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Batch_Update_Orders' => array(
        'description' => 'Create, update, and/or delete up to 100 WooCommerce orders in a single REST batch call. Provide any combination of `create`, `update` (each item needs `id`), `delete` (integer IDs). Default soft cap is 25 items per branch (raise via `easy_mcp_ai_wc_batch_soft_cap` filter). WooCommerce caps the combined total of create+update+delete at 100 items per request (not per branch) via `woocommerce_rest_batch_items_limit` filter. Returns { create, update, delete }, one row per item: its `id`, `status`, WooCommerce\'s `error` for an item it refused, and each field the item sent, as WooCommerce saved it (read the whole order with `wp_wc_get_order`); a deleted item is { id, status: "deleted", deleted: true }, and a delete WooCommerce refused { id, deleted: false, error }, and so is a delete WooCommerce answered as done while a plugin kept the order (posts store; with HPOS a delete cannot be stopped that way). Setting the status to "refunded" returns no money: WooCommerce records a refund of the remaining total without asking the payment gateway, and restocks nothing. To return money, refund the order from its WooCommerce order screen instead; once this status is set the order has nothing left to refund there, and the money must be returned through the payment gateway separately.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'create' => array(
                    'type' => 'array',
                    'description' => 'Array of order objects to create (any field accepted by the WC REST order schema, e.g. line_items, billing, shipping, status; extra/unrecognized keys are passed through).',
                    'items' => array(
                        'type' => 'object',
                    ),
                ),
                'update' => array(
                    'type' => 'array',
                    'description' => 'Array of order objects to update, each with `id` (any field accepted by the WC REST order schema; extra/unrecognized keys are passed through).',
                    'items' => array(
                        'type' => 'object',
                    ),
                ),
                'delete' => array(
                    'type' => 'array',
                    'description' => 'Array of order IDs to delete.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Batch_Update_Variations' => array(
        'description' => 'Create, update, and/or delete up to 100 WooCommerce product variations under a parent product in one REST batch call. Required: `product_id` (parent product ID). Plus any combination of `create`, `update`, `delete`. Default soft cap is 25 items per branch (raise via `easy_mcp_ai_wc_batch_soft_cap` filter). WooCommerce caps the combined total of create+update+delete at 100 items per request (not per branch) via `woocommerce_rest_batch_items_limit` filter. Returns { create, update, delete }, one row per item: its `id`, `status`, WooCommerce\'s `error` for an item it refused, and each field the item sent, as WooCommerce saved it (read the whole variation with `wp_wc_get_product_variation`); a deleted item is { id, status: "deleted", deleted: true }, and a delete WooCommerce refused { id, deleted: false, error }, and so is a delete WooCommerce answered as done while a plugin kept the variation. If **Easy MCP AI → Settings → Draft mode** saves new content as drafts (New content or Strict), every `create` item has its status silently overridden to `draft` regardless of the value supplied; `update` items are unaffected.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'product_id' => array(
                    'type' => 'integer',
                    'description' => 'Parent product ID.',
                ),
                'create' => array(
                    'type' => 'array',
                    'description' => 'Array of variation objects to create (any field accepted by the WC REST variation schema, e.g. regular_price, sku, attributes; extra/unrecognized keys are passed through).',
                    'items' => array(
                        'type' => 'object',
                    ),
                ),
                'update' => array(
                    'type' => 'array',
                    'description' => 'Array of variation objects to update, each with `id` (any field accepted by the WC REST variation schema; extra/unrecognized keys are passed through).',
                    'items' => array(
                        'type' => 'object',
                    ),
                ),
                'delete' => array(
                    'type' => 'array',
                    'description' => 'Array of variation IDs to delete.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
            ),
            'required' => array(
                'product_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\List_Product_Attributes' => array(
        'description' => 'Lists global WooCommerce product attributes (e.g. Color, Size, Material) from the attribute registry. Returns array of { id, name, slug, type, order_by, has_archives }. Use these slugs as taxonomy names (prefixed `pa_`) when building variable products.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Create_Product_Attribute' => array(
        'description' => 'Creates a new global WooCommerce product attribute. Required: `name` (display label). Optional: `slug` (taxonomy slug — WC auto-generates if omitted, will be prefixed with `pa_`), `type` (default \'select\'), `order_by` (menu_order|name|name_num|id), `has_archives` (boolean). Returns the created attribute.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'name' => array(
                    'type' => 'string',
                    'description' => 'Attribute display label.',
                ),
                'slug' => array(
                    'type' => 'string',
                    'description' => 'Taxonomy slug (WC will prefix with `pa_`).',
                ),
                'type' => array(
                    'type' => 'string',
                    'description' => 'Attribute type (e.g. select, button, color, image). WooCommerce validates this server-side; custom types from swatch plugins are also accepted.',
                ),
                'order_by' => array(
                    'type' => 'string',
                    'description' => 'Default term sort order.',
                    'enum' => array(
                        'menu_order',
                        'name',
                        'name_num',
                        'id',
                    ),
                ),
                'has_archives' => array(
                    'type' => 'boolean',
                    'description' => 'Whether to enable attribute archives on the front-end.',
                ),
            ),
            'required' => array(
                'name',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\WooCommerce\\Set_Product_Attributes' => array(
        'description' => 'Attaches attribute values to an existing WooCommerce product (REPLACES the product\'s current attribute set). Required: `product_id`, `attributes` (array of objects per WC schema, each with `id` or `name`, `position` integer, `visible` boolean, `variation` boolean, `options` array of strings). Returns the updated product object, without its SEO head markup (yoast_head*, aioseo_head*, aioseo_breadcrumb*). Use `wp_wc_list_product_attributes` to discover available attribute IDs first.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'product_id' => array(
                    'type' => 'integer',
                    'description' => 'The product ID to set attributes on.',
                ),
                'attributes' => array(
                    'type' => 'array',
                    'description' => 'Array of attribute objects (id or name, position, visible, variation, options[]; extra/unrecognized keys are passed through).',
                    'items' => array(
                        'type' => 'object',
                    ),
                ),
            ),
            'required' => array(
                'product_id',
                'attributes',
            ),
        ),
    ),
);
