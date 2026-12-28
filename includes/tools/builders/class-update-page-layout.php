<?php
namespace Easy_MCP_AI\Tools\Builders;

use Easy_MCP_AI\Builders\Builder_Registry;
use Easy_MCP_AI\Builders\Elementor_Editor;
use Easy_MCP_AI\Builders\Layout_Adapter;
use Easy_MCP_AI\Builders\Layout_Lock;
use Easy_MCP_AI\Builders\Layout_Starter;
use Easy_MCP_AI\Builders\Shortcode_Editor;
use Easy_MCP_AI\Builders\Shortcode_Structure;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Page_Layout extends Base_Tool {

    const STARTS = array( 'elementor', 'themify', 'divi5' );

    public function get_name() {
        return 'wp_update_page_layout';
    }

    public function get_description() {
        $read = Post_Type_Tool_Hint::may_describe( 'wp_get_page_layout' ) ? 'wp_get_page_layout' : 'the layout read';
        return 'Changes elements of a page built with Elementor, Breakdance, Oxygen, Bricks, Brizy, Themify, Cornerstone, WPBakery, Flatsome or Divi, saved as the builder saves, with a revision. Read the layout with ' . $read . ' first: required `post_id`, `version` (from that read) and `ops`, applied all or none. Ops: `set_text` { element, value, field? } (default: main text); `set_link` { element, url, new_tab?, nofollow?, field? }; `set_image` { element, attachment_id, field? }; `set_fields` { element, fields: { name: value } } for other fields wp_list_layout_elements lists. All but Flatsome and Divi: `replace_text` { element, search, replace, field?, expected_count? } replaces exact text in one field found `expected_count` times (default 1). Elementor only: `replace_in_layout` { search, replace, expected_count } does it in every field holding it; `set_dynamic` { element, field, tag, settings? } and `remove_dynamic` { element, field } set and remove its dynamic tag. `list` and `item` (from the read\'s `lists`) aim a field op at one list row, and `add_item`, `remove_item` and `move_item` { element, list, item?, index? or after?, copy_of?, fields? } change the list. Elementor, Themify, WPBakery, Flatsome and Divi also take `insert` { element_type, fields?, value?, ref? }, `remove` { element }, `move` { element } and `duplicate` { element, ref? }, placed by `parent`/`index`, `after` or `before`. Addresses (`element`) mean the layout as read, before any op; `ref` names a new one for later ops. `dry_run: true` saves nothing. `start: "elementor"`, `"themify"` or `"divi5"` makes a draft no builder owns its page, from the read\'s `start` layout. Returns { changed, saved, version (next edit\'s), results, started?, parents?, revision_id?, warnings? }. Elementor V4 (`atomic`) elements: Elementor\'s abilities. Breakdance, Oxygen, Bricks: no code, dynamic data or `nofollow`; Breakdance, Oxygen 6 and Bricks abilities change structure. All but Elementor: supported versions only (the read\'s `editable`). Requires edit access to the item.';
    }

    public function get_category() {
        return 'builders';
    }

    public function get_required_capability() {
        return 'edit_posts';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        $read = Post_Type_Tool_Hint::may_describe( 'wp_get_page_layout' );
        $list = Post_Type_Tool_Hint::may_describe( 'wp_list_layout_elements' ) ? 'wp_list_layout_elements' : 'the element listing';
        return array(
            'type'       => 'object',
            'properties' => array(
                'post_id' => array(
                    'type'        => 'integer',
                    'description' => 'ID of the post, page or template.',
                ),
                'version' => array(
                    'type'        => 'string',
                    'description' => 'The `version` ' . ( $read ? 'wp_get_page_layout' : 'the layout read' ) . ' (or the previous edit) returned. The call is refused when the layout changed since.',
                ),
                'ops'     => array(
                    'type'        => 'array',
                    'description' => 'Operations, applied in order; if any is refused, nothing is saved.',
                    'items'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'op'            => array(
                                'type' => 'string',
                                'enum' => array_values( array_unique( array_merge( Elementor_Editor::OPS, Shortcode_Editor::OPS ) ) ),
                            ),
                            'element'       => array(
                                'type'        => 'string',
                                'description' => 'The element\'s address from ' . ( $read ? 'wp_get_page_layout' : 'the layout read' ) . ': an Elementor id such as "a1b2c3d", a Breakdance or Oxygen id such as "102", a Bricks, Brizy or Themify id such as "bqzxmn", or a path such as "0.1.2" for the other builders, as read with `version`; or the `ref` of an element added earlier in the call. Not for insert.',
                            ),
                            'list'          => array(
                                'type'        => 'string',
                                'description' => 'Elementor: the name of a list of items (a repeater, from the read\'s `lists`). With `item` on a set op, writes that item\'s fields; the item ops change the list, and on a nested widget (nested accordion, tabs, carousel) each item\'s `container` of content goes with it. add_item on a list the page does not store (a widget never saved in Elementor) first stores the default items it shows, named in the result\'s `defaults`.',
                            ),
                            'item'          => array(
                                'type'        => 'string',
                                'description' => 'Elementor: the id of one item of `list`, from the read\'s `lists`.',
                            ),
                            'element_type'  => array(
                                'type'        => 'string',
                                'description' => 'insert: the new element\'s type, from ' . $list . ' (e.g. "heading", "ux_banner", "et_pb_button", "divi/button"), or "container", "section" or "column" on Elementor, "row" or "subrow" (a row inside a column) on Themify, "divi/section" (on the page) or "divi/row" (in a section, or nested in a column) on Divi 5. On WPBakery an element goes in a column: "vc_row" (on the page, in a section or in a column) comes with its first one, "$row.0" for `ref` "$row"; add a "vc_column" and set the `width` field of each ("1/2") for more. New tabs, tours and accordions come with two sections, "$tabs.0" and "$tabs.1".',
                            ),
                            'before'        => array(
                                'type'        => 'string',
                                'description' => 'WPBakery, Flatsome, Divi and Themify, insert, move (and duplicate on Themify): the element it goes right before.',
                            ),
                            'after'         => array(
                                'type'        => 'string',
                                'description' => 'add_item, move_item: the item it goes after. insert, move (and duplicate on Elementor and Themify): the element (or `ref`) it goes right after; a copy goes right after its original by default.',
                            ),
                            'parent'        => array(
                                'type'        => 'string',
                                'description' => 'insert, move (and duplicate on Elementor and Themify): the element (or `ref`) it goes into, with `index`. WPBakery, Flatsome and Divi: "" for the page itself. Elementor: a container, a V4 one (`atomic`, such as e-flexbox) included, section (for a column) or column; `index` alone, without `parent`, places it at the top level. Themify: a column, for a module or a subrow; without `parent`, a row goes at the top level.',
                            ),
                            'index'         => array(
                                'type'        => 'integer',
                                'description' => 'add_item, move_item: the item\'s position in the list, from 0. insert, move, duplicate: the position among the parent\'s items once placed, from 0. Default: the end.',
                                'minimum'     => 0,
                            ),
                            'copy_of'       => array(
                                'type'        => 'string',
                                'description' => 'add_item: an item of the list to copy, with its content on a nested widget; `fields` then change the copy.',
                            ),
                            'children'      => array(
                                'type'        => 'array',
                                'description' => 'Elementor, insert of a container, section, column or nested widget: elements to insert inside it, each { element_type, fields?, value?, children?, ref? }; a section\'s are its columns, and a nested widget\'s (nested-accordion, nested-tabs) one container for each item of its list, in order, which holds that item\'s content. Themify, insert of a row or subrow: its columns, or the modules of its one column.',
                                'items'       => array( 'type' => 'object' ),
                            ),
                            'columns'       => array(
                                'type'        => 'integer',
                                'description' => 'Elementor, insert of a section without `children`: how many empty columns, 1 to 10 (default 1, and 2 for a section inside a column). Themify, of a row or subrow without `children`: how many equal columns, 1 to 6 (default 1). Divi 5, of a "divi/row": how many equal columns, 1 to 8 (default 1); of a "divi/section": adds a first row with that many (without it the section is empty). The result lists the new `columns`; later ops fill them by `ref`: row "$r" has columns "$r.0", "$r.1"; section "$s" has row "$s.0" and columns "$s.0.0", "$s.0.1".',
                            ),
                            'structure'     => array(
                                'type'        => 'string',
                                'description' => 'Elementor, insert of a section: one of Elementor\'s column presets, "<columns><preset>" ("21" is 33/66, "22" 66/33, "31" 25/25/50, "32" 50/25/25, "33" 25/50/25, "34" 16/66/16); default equal widths. Divi 5, of a "divi/row" or "divi/section": uneven columns by width, one of "3_5,2_5", "2_5,3_5", "1_2,1_4,1_4", "1_4,1_4,1_2", "2_3,1_3", "1_3,2_3", "1_2,1_6,1_6,1_6", "1_6,1_6,1_6,1_2", "3_4,1_4", "1_4,3_4", "1_4,1_2,1_4", "1_5,3_5,1_5"; or "fullwidth" for a section that holds fullwidth modules and no rows.',
                            ),
                            'ref'           => array(
                                'type'        => 'string',
                                'description' => 'insert, duplicate: a name for the new element that later ops of this call may use in place of its address; add_item on a nested widget: for the new item\'s container. WPBakery, Flatsome and Divi: it starts with $ (e.g. "$promo"), "$promo.0" is its first child, and without one it is "$op" and the op\'s number.',
                            ),
                            'field'         => array(
                                'type'        => 'string',
                                'description' => 'set_dynamic, remove_dynamic: the field the tag fills (required). set_text, set_link, set_image, replace_text: the field to write; default the element\'s main text, link or image ("content" is the HTML a WPBakery, Flatsome or Divi 4 element encloses; a Divi 5 field is a path such as "button.innerContent.text"; a field of an item of a Themify module names the item by its position from 0, such as "content_button.0.label"). Elementor: required on a widget with several such fields and no known main one; the refusal lists them. replace_text: default the one text, HTML or code field of the first tab (of an item, of its fields; Breakdance, Oxygen, Bricks, Brizy, Themify, Cornerstone, WPBakery: the one text field) that holds `search`.',
                            ),
                            'value'         => array(
                                'type'        => 'string',
                                'description' => 'set_text, insert: the new text (HTML where the field is HTML; the plain code on a WPBakery Raw HTML or Raw JS element, encoded here as WPBakery stores it); on an insert, the new element\'s main text, written where set_text without `field` writes it.',
                            ),
                            'search'        => array(
                                'type'        => 'string',
                                'description' => 'replace_text (every builder but Flatsome and Divi), replace_in_layout: the exact text to replace, as stored (HTML included' . ( $read ? ', as wp_get_page_layout with `include_settings` shows it' : '' ) . '); case, spaces and entities must match.',
                            ),
                            'replace'       => array(
                                'type'        => 'string',
                                'description' => 'replace_text, replace_in_layout: the text written in place of each match; "" removes it.',
                            ),
                            'expected_count' => array(
                                'type'        => 'integer',
                                'description' => 'replace_text: how many times `search` occurs in the field; every one is replaced. Default 1. replace_in_layout: required, how many times it occurs in the fields it writes, across the layout. Any other number found is refused, with that number and where it occurs.',
                                'minimum'     => 1,
                            ),
                            'include_links' => array(
                                'type'        => 'boolean',
                                'description' => 'replace_in_layout: also replace in the URL of every link field (a button\'s link). Default false. replace_in_layout searches every text, HTML and code field of every element (every tab) and list item, writes each as replace_text would, and leaves a match where it cannot write (a dynamic tag, a hidden or code field it may not write, a V4 element), named in `warnings` and not counted. At most ' . Elementor_Editor::MAX_LAYOUT_FIELDS . ' fields per op.',
                            ),
                            'url'           => array(
                                'type'        => 'string',
                                'description' => 'set_link: the new URL; "" removes the link. Elementor: left out on a link whose URL a dynamic tag fills, where set_link writes `new_tab` and `nofollow` only.',
                            ),
                            'new_tab'       => array(
                                'type'        => 'boolean',
                                'description' => 'set_link: open in a new tab. Omitted keeps the stored choice.',
                            ),
                            'nofollow'      => array(
                                'type'        => 'boolean',
                                'description' => 'set_link: add rel="nofollow". Omitted keeps the stored choice.',
                            ),
                            'attachment_id' => array(
                                'type'        => 'integer',
                                'description' => 'set_image: ID of an image in the media library.',
                            ),
                            'fields'        => array(
                                'type'        => 'object',
                                'description' => 'set_fields, add_item, insert: field name to new value, for fields ' . $list . ' lists for the element type, or in `item_fields` for a list item (a select takes one of its options, or a list of them where ' . $list . ' marks it `multiple`, a true/false field a boolean, a colour a value such as "#1a2b3c", a code field (an Elementor HTML widget\'s `html`) its HTML or script, saved as sent and only for an account that may post unfiltered HTML; for WPBakery and Flatsome "" removes a field other than text so the builder\'s default applies, and is refused for a `multiple` field with a `default`; for Themify it removes any field). Themify: the position after a module\'s last item adds one ("content_button.1.label" beside one button). On a WPBakery, Flatsome, Divi or Themify insert, an image field takes an attachment ID and a link field a URL. Elementor: fields of every panel tab (Content, Layout, Style, Advanced; ' . $list . ' `tab`), on widgets and on containers, sections and columns: `hide_mobile`, `_css_classes` (`css_classes` on a container, section or column), `_element_id` (without "#"), `flex_direction`, `background_image` (`set_image` on a container, section or column writes it by default; set_text, set_link and set_image without `field` pick from the first tab only); a field with `devices` takes `<name>_<device>`; a field with a `condition` needs those other fields set first, in the same call. A size takes a number or { size, unit }; spacing { top?, right?, bottom?, left?, unit? } and a gap { column?, row?, unit? } keep the sides not sent. A gallery (a slideshow background, a carousel) takes a list of image attachment IDs, set whole. A field of kind `ids` (Elementor Pro\'s and Essential Addons\' pickers of posts, templates and terms) takes a list of the post or term IDs its `ids` names, such as [12, 15], or one ID where it is not `multiple`; [] or "" empties it; a term is sent by its term ID. A shadow takes { horizontal?, vertical?, blur?, spread?, color? } (a text shadow has no spread) and keeps the parts not sent; it shows only while its group\'s toggle (such as `box_shadow_box_shadow_type`) is true, so set that in the same call. An animation field takes one of its `options`; a choice that lists "" among its `options` is cleared with "". An icon field takes { "library": "fa-solid", "value": "fas fa-star" } (a library and icon Elementor\'s picker offers), { "library": "svg", "attachment_id": 123 } (an SVG file of the media library) or { "library": "", "value": "" } (none); an older `icon` field takes the classes as text. A list (`item_fields`) is set whole, as a list of objects of its item fields, only on an insert or while the page does not store it; otherwise use the item ops. Divi 5: `module.decoration.disabledOn` takes the breakpoints to hide the element at ([] removes the setting; a preset that still hides it is named in warnings), `modulePreset` and `groupPreset.<group>` take preset ids (Divi applies them by priority, then in order; [] for the default), and a text, link or image field takes { "variable": "gvid-…" } to show a Divi global variable.',
                            ),
                            'tag'           => array(
                                'type'        => 'string',
                                'description' => 'set_dynamic (Elementor): the name of a dynamic tag such as "post-title", from ' . $list . ' with `dynamic_tags: true`, of a category the field\'s `dynamic` lists there. Elementor then shows the tag\'s output in place of the field\'s stored value, which is kept: remove_dynamic { element, field } shows it again. A field a tag fills takes no other write but set_dynamic, remove_dynamic and, on a link, set_link without `url`. Fields of the element itself only, not of a list item.',
                            ),
                            'settings'      => array(
                                'type'        => 'object',
                                'description' => 'set_dynamic: the tag\'s own settings, name to value, as that listing\'s `settings` name them; each takes what a field of its kind takes in `fields`, and an image setting { "attachment_id": 123 }. A setting left out keeps the tag\'s default; the settings sent replace the ones a tag already on the field has.',
                            ),
                            'expect'        => array(
                                'type'        => 'string',
                                'description' => 'Any op on one element: the type the element must be (e.g. "heading"); the op is refused otherwise.',
                            ),
                        ),
                        'required'   => array( 'op' ),
                    ),
                ),
                'start'   => array(
                    'type'        => 'string',
                    'enum'        => self::STARTS,
                    'description' => 'Make a draft, auto-draft or pending post no page builder owns an Elementor page, starting from the layout ' . ( $read ? 'wp_get_page_layout' : 'the layout read' ) . ' shows under `start`: the post content in one Text Editor widget, as Elementor\'s own first open makes it. Block markup, dynamic blocks and synced patterns included, is stored as saved there; Elementor renders the page\'s blocks when it prints it. "themify" makes it a Themify Builder page instead, from an empty layout; the post content stays above it. "divi5" makes it a Divi 5 page, only while it has no content. Only for such a post.',
                ),
                'dry_run' => array(
                    'type'        => 'boolean',
                    'description' => 'Check the ops and return the result without saving. Default false. A Brizy save sends the page to Brizy\'s compile server, as Brizy\'s own editor does; a dry run sends nothing.',
                    'default'     => false,
                ),
            ),
            'required'   => array( 'post_id', 'version', 'ops' ),
        );
    }

    public function get_approval_policy( array $arguments ) {
        if ( self::is_dry_run( $arguments ) ) {
            return 'never';
        }
        return array() === self::added_markup( $arguments ) ? 'inherit' : 'always';
    }

    private static function added_markup( array $arguments ): array {
        return \Easy_MCP_AI\Html_Loss::introduced( $arguments['ops'] ?? null, null );
    }

    public function is_read_only_call( array $arguments ) {
        return self::is_dry_run( $arguments );
    }

    public function describe( array $arguments ) {
        $post_id = isset( $arguments['post_id'] ) && is_scalar( $arguments['post_id'] ) ? (string) $arguments['post_id'] : '?';
        $ops     = isset( $arguments['ops'] ) && is_array( $arguments['ops'] ) ? $arguments['ops'] : array();
        $parts   = array();
        foreach ( array_slice( $ops, 0, 5 ) as $op ) {
            if ( is_array( $op ) ) {
                $parts[] = self::describe_op( $op );
            }
        }
        if ( count( $ops ) > 5 ) {
            $parts[] = sprintf( '%d more', count( $ops ) - 5 );
        }
        $starts = array(
            'elementor' => 'Start an Elementor layout on post #%s and edit it: %s',
            'themify'   => 'Start a Themify Builder layout on post #%s and edit it: %s',
            'divi5'     => 'Start a Divi 5 layout on post #%s and edit it: %s',
        );
        $start  = $arguments['start'] ?? null;
        $what   = ( is_string( $start ) ? $starts[ $start ] ?? null : null ) ?? 'Edit the page builder layout of post #%s: %s';
        $markup = self::added_markup( $arguments );
        return sprintf( $what, $post_id, array() === $parts ? 'no operations' : implode( ', ', $parts ) )
            . ( array() === $markup ? '' : sprintf( '. It adds code visitors\' browsers run: %s', \Easy_MCP_AI\Html_Loss::listed( $markup ) ) );
    }

    private static function describe_op( array $op ): string {
        $name    = isset( $op['op'] ) && is_scalar( $op['op'] ) ? (string) $op['op'] : '?';
        $element = isset( $op['element'] ) && is_scalar( $op['element'] ) ? (string) $op['element'] : '?';
        if ( Elementor_Editor::LAYOUT_OP === $name ) {
            return sprintf( '%s across the layout', $name );
        }
        if ( ! in_array( $name, array( 'insert', 'move' ), true ) ) {
            return sprintf( '%s on %s', $name, $element );
        }
        $where = '';
        foreach ( Shortcode_Structure::POSITIONS as $kind ) {
            if ( isset( $op[ $kind ] ) && is_scalar( $op[ $kind ] ) ) {
                $target = (string) $op[ $kind ];
                $where  = 'parent' === $kind ? 'into ' . ( '' === $target ? 'the page' : $target ) . ( isset( $op['index'] ) && is_scalar( $op['index'] ) ? ' at ' . (string) $op['index'] : '' ) : $kind . ' ' . $target;
                break;
            }
        }
        $what = 'insert' === $name ? ( isset( $op['element_type'] ) && is_scalar( $op['element_type'] ) ? (string) $op['element_type'] : '?' ) : $element;
        return trim( sprintf( '%s %s %s', $name, $what, $where ) );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'post_id', 'version', 'ops' ) );
        $post_id  = $this->parse_required_id( $arguments['post_id'], 'post_id' );
        $dry_run  = self::is_dry_run( $arguments );
        $start    = self::start_of( $arguments );

        $post = get_post( $post_id );
        if ( ! is_object( $post ) || empty( $post->ID ) || 'revision' === ( $post->post_type ?? '' ) ) {
            throw new \RuntimeException( sprintf( 'No post with ID %d.', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            throw new \RuntimeException( sprintf( 'You cannot edit post %d.', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $ops = $arguments['ops'];
        if ( ! is_array( $ops ) || array() === $ops ) {
            throw new \InvalidArgumentException( '`ops` must be a non-empty array of operations.' );
        }
        $starter = null === $start ? null : self::starter( $start, $post );
        $adapter = $starter ?? Builder_Registry::for_post( $post );
        if ( null === $adapter ) {
            $off = Builder_Registry::unread_layout( $post ) ?? Builder_Registry::builder_off( $post );
            if ( null !== $off ) {
                throw new \InvalidArgumentException( $off ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $ways = array_filter( array( self::edit_hint( $post ), self::start_hint( $post ) ) );
            throw new \InvalidArgumentException( sprintf( 'Post %1$d is not built with a supported page builder%2$s.', $post_id, array() === $ways ? '' : '; ' . implode( ', or ', $ways ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $refusal = null !== $starter ? null : $adapter->edit_refusal( $post );
        if ( null !== $refusal ) {
            throw Layout_Adapter::refusal( array( $refusal ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $lock = $dry_run ? '' : Layout_Lock::acquire( $post_id );
        if ( ! $dry_run && '' === $lock ) {
            throw new \RuntimeException( sprintf( 'Another edit of post %d is being saved. Read the layout again%s, then redo the edit.', $post_id, Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? ' with wp_get_page_layout' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        try {
            if ( ! $dry_run ) {
                $post = self::fresh_post( $post_id, $post );
            }
            $version = is_scalar( $arguments['version'] ) ? trim( (string) $arguments['version'] ) : '';
            $current = null !== $starter ? self::start_version( $post ) : $adapter->version_token( $post );
            if ( $version !== $current ) {
                throw new \RuntimeException( sprintf( 'The layout of post %d changed since it was read (version "%s", now "%s"). Read it again%s and redo the edit.', $post_id, $version, $current, Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? ' with wp_get_page_layout' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $revision = self::latest_revision( $post_id );
            $before   = (string) $post->post_content;
            $fence    = '' === $lock ? null : self::fence( $post_id, $lock );
            $outcome  = null !== $starter
                ? $starter->start( $post, array_values( $ops ), $dry_run, $fence )
                : $adapter->edit( $post, array_values( $ops ), $dry_run, $fence );
        } finally {
            if ( '' !== $lock ) {
                Layout_Lock::release( $post_id, $lock );
            }
        }
        $after = $outcome['saved'] ? get_post( $post_id ) : $post;
        $after = is_object( $after ) ? $after : $post;

        $reply = array(
            'post_id' => $post_id,
            'builder' => $adapter->id(),
            'dry_run' => $dry_run,
            'changed' => $outcome['saved'],
            'saved'   => $outcome['saved'],
            'version' => null !== $starter && ! $outcome['saved'] ? Builder_Registry::start_version( $after ) : $adapter->version_token( $after ),
            'results' => $outcome['results'],
        );
        if ( null !== $starter ) {
            $reply['started'] = $outcome['saved'];
            $content = isset( $outcome['kept_revision'] ) ? self::content_warning( $before, $outcome['saved'], (int) $outcome['kept_revision'] ) : null;
            if ( null !== $content ) {
                $outcome['warnings'][] = $content;
            }
        }
        if ( $dry_run ) {
            $reply['would_change'] = $outcome['changed'];
            $reply['note']         = $outcome['changed']
                ? 'Dry run: nothing was saved. Send the same call without dry_run to apply it.'
                : 'Dry run: the operations leave the layout as it is, so the call would change nothing.';
        } elseif ( ! $outcome['changed'] ) {
            $reply['note'] = 'The operations leave the layout as it was; nothing was saved.';
        }
        $latest = $outcome['saved'] ? self::latest_revision( $post_id ) : 0;
        if ( $latest > 0 && $latest !== $revision && $latest !== (int) ( $outcome['kept_revision'] ?? 0 ) ) {
            $reply['revision_id'] = $latest;
        }
        if ( isset( $outcome['parents'] ) ) {
            $reply['parents'] = $outcome['parents'];
        }
        if ( array() !== $outcome['warnings'] ) {
            $reply['warnings'] = $outcome['warnings'];
        }
        return $reply;
    }

    private static function starter( string $builder, object $post ): Layout_Adapter {
        $owner = Builder_Registry::for_post( $post );
        if ( null !== $owner && $builder !== $owner->id() ) {
            throw Layout_Adapter::refusal( array( sprintf( 'Post %1$d is built with %2$s, so no other layout can be started on it. Send the call without `start` to edit its %2$s layout.', (int) $post->ID, $owner->label() ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $starter = Builder_Registry::get( $builder );
        if ( ! $starter instanceof Layout_Starter ) {
            throw Layout_Adapter::refusal( array( sprintf( 'The builder `start` names, "%s", is not active on this site, so no layout of it can be started.', $builder ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $refusal = $starter->start_refusal( $post );
        if ( null !== $refusal ) {
            throw Layout_Adapter::refusal( array( $refusal ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $starter;
    }

    private static function start_version( object $post ): string {
        $owner = Builder_Registry::for_post( $post );
        return null === $owner ? Builder_Registry::start_version( $post ) : $owner->version_token( $post );
    }

    private static function edit_hint( object $post ): string {
        $type = (string) $post->post_type;
        if ( function_exists( 'has_blocks' ) && has_blocks( $post->post_content ) ) {
            if ( ! Post_Type_Tool_Hint::may_reach( 'wp_update_post_blocks' ) ) {
                return '';
            }
            return 'post' === $type ? 'edit it with wp_update_post_blocks' : sprintf( 'edit it with wp_update_post_blocks (post_id %1$d, post_type "%2$s")', (int) $post->ID, $type );
        }
        $tool = Post_Type_Tool_Hint::tool_for( $post, 'update' );
        if ( null === $tool ) {
            return '';
        }
        return 'post' === $type ? 'edit it with ' . $tool[0] : sprintf( 'edit it with %1$s (%2$s)', $tool[0], $tool[1] );
    }

    private static function start_hint( object $post ): string {
        $ways = array();
        foreach ( Builder_Registry::starters() as $starter ) {
            if ( null === $starter->start_refusal( $post ) ) {
                $ways[] = sprintf( '`start: "%s"`', $starter->id() );
            }
        }
        if ( array() === $ways || ! Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ) {
            return '';
        }
        return sprintf( 'make it a page builder\'s page with %s and the version wp_get_page_layout returns', implode( ' or ', $ways ) );
    }

    private static function content_warning( string $before, bool $saved, int $revision ): ?string {
        if ( '' === trim( $before ) ) {
            return null;
        }
        if ( ! $saved ) {
            return 'Saving replaces the post content with the layout\'s plain text, as Elementor\'s editor does; the page then shows the Elementor layout.';
        }
        $kept  = $revision > 0 ? get_post( $revision ) : null;
        $where = is_object( $kept ) && isset( $kept->post_content ) && (string) $kept->post_content === $before
            ? sprintf( 'the content before is kept in revision %d', $revision )
            : 'no revision of the post holds the content before';
        return sprintf( 'Elementor replaced the post content with the layout\'s plain text, as its editor does; %s.', $where );
    }

    private static function fence( int $post_id, string $lock ): callable {
        return static function () use ( $post_id, $lock ): void {
            if ( ! Layout_Lock::holds( $post_id, $lock ) ) {
                throw new \RuntimeException( sprintf( 'This edit of post %d ran longer than %d seconds and another edit took over, so nothing was saved. Read the layout again%s and redo the edit.', $post_id, Layout_Lock::TTL, Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? ' with wp_get_page_layout' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        };
    }

    private static function fresh_post( int $post_id, object $fallback ): object {
        wp_cache_delete( $post_id, 'posts' );
        wp_cache_delete( $post_id, 'post_meta' );
        $post = get_post( $post_id );
        return is_object( $post ) ? $post : $fallback;
    }

    private static function latest_revision( int $post_id ): int {
        $revisions = wp_get_post_revisions(
            $post_id,
            array(
                'numberposts' => 1,
                'fields'      => 'ids',
            )
        );
        $first = is_array( $revisions ) ? reset( $revisions ) : false;
        return is_numeric( $first ) ? (int) $first : 0;
    }

    private static function is_dry_run( array $arguments ): bool {
        return isset( $arguments['dry_run'] ) && rest_sanitize_boolean( $arguments['dry_run'] );
    }

    private static function start_of( array $arguments ): ?string {
        if ( ! isset( $arguments['start'] ) ) {
            return null;
        }
        if ( ! in_array( $arguments['start'], self::STARTS, true ) ) {
            throw new \InvalidArgumentException( sprintf( '`start` must be one of "%s", the builders a layout can be started for.', implode( '", "', self::STARTS ) ) );
        }
        return $arguments['start'];
    }
}
