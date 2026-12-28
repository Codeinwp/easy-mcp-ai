<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Tablepress\\Create_Table' => array(
        'description' => 'Creates a TablePress table. Required: `name` and `data`, the rows from the top, each a list of cells, e.g. [["Plan", "Price"], ["Basic", "10"]]; every row needs the same number of cells. The first row is the table\'s header unless `options` sets table_head to 0. A cell is text and may hold HTML, a shortcode or a formula such as "=SUM(B2:B4)". Optional: `description`, `options`. The table shows on no page until its shortcode is placed in one. Returns { created, id, name, rows, columns, shortcode, version, stored_differently? }: `stored_differently` names the cells and fields WordPress stored in another form than sent. HTML this account may not save is refused. Requires the tablepress_add_tables capability.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'name' => array(
                    'type' => 'string',
                    'description' => 'The table\'s name.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'The table\'s description.',
                ),
                'data' => array(
                    'type' => 'array',
                    'description' => 'The rows, each a list of cells.',
                    'items' => array(
                        'type' => 'array',
                        'items' => array(
                            'type' => 'string',
                        ),
                    ),
                ),
                'options' => array(
                    'type' => 'object',
                    'description' => 'Table options to set, the others left as they are. table_head and table_foot: how many rows are header and footer (0 to 9). true or false: alternating_row_colors, row_hover, print_name, print_description, use_datatables (sorting, search and pages for visitors), datatables_sort, datatables_filter, datatables_paginate, datatables_lengthchange, datatables_info, datatables_scrollx. print_name_position and print_description_position: above or below. datatables_paginate_entries: rows a page. extra_css_classes: CSS classes separated by spaces.',
                ),
            ),
            'required' => array(
                'name',
                'data',
            ),
        ),
    ),
);
