<?php
namespace Easy_MCP_AI\Tools\Builders;

use Easy_MCP_AI\Builders\Builder_Registry;
use Easy_MCP_AI\Builders\Divi4_Adapter;
use Easy_MCP_AI\Builders\Elementor_Adapter;
use Easy_MCP_AI\Builders\Layout_Adapter;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Posts\Text_Matcher;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Layout_Elements extends Base_Tool {

    public function get_name() {
        return 'wp_list_layout_elements';
    }

    public function get_description() {
        return 'Lists the element types of a page builder active on this site (Elementor, Breakdance, Oxygen, Bricks, Brizy, Themify, Cornerstone, WPBakery, Flatsome, Divi 4 or 5), or the fields of one type. Optional: `builder` (`elementor`, `breakdance`, `oxygen`, `oxygen_classic`, `bricks`, `brizy`, `themify`, `cornerstone`, `wpbakery`, `flatsome`, `divi4` or `divi5`; default: the only one active, required when several are: a Divi 5 site also reads Divi 4 pages), `type` (an element type such as `heading`, `EssentialElements\\FText` or `divi/button`; returns its fields), `search` (by type or label), `tab` (Elementor and Divi 4: the panel tab whose fields to list, or `all`; Divi 4\'s are `content`, the default, and `design`), `dynamic_tags` (Elementor\'s dynamic tags). Returns { builder, builder_version, types: [{ type, label, category, atomic?, code? }] } or { builder, type, fields: [{ name, kind, label, tab?, responsive?, devices?, options?, multiple?, ids?, parts?, dynamic?, default?, condition? }] }; `multiple: true` marks a field that takes a list; `ids`, the IDs a field takes. An Elementor field with `devices` also takes one value per device, named `<name>_<device>`; its `condition` names the other field values Elementor shows it for, which a write must meet. Kinds: text, html, link, image, select, number, size, color, boolean, spacing, gap, gallery, ids, shadow, list, icon, code, other. An Elementor list of items (a repeater) also has `item_fields` (each item\'s fields, same shape), `min_items`, `max_items` and `default_items` (shown while the page does not store the list); an icon field, `legacy` (the Font Awesome 4 field it replaced) and `excludes` (what its picker leaves out). Every builder but Oxygen Classic and Brizy reads its own registry (a Breakdance or Oxygen 6 field\'s name is its path, such as `content.content.text`, and `condition` says which other field value it shows for). A Divi 5 field is named by where Divi stores it (`button.innerContent.text`); N in a Themify field\'s name is an item\'s position, from 0.';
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
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'builder' => array(
                    'type'        => 'string',
                    'description' => 'The builder: "elementor", "breakdance", "oxygen" (Oxygen 6), "oxygen_classic" (Oxygen 4 and earlier), "bricks", "brizy", "themify" (Themify Builder), "cornerstone", "wpbakery", "flatsome", "divi4" or "divi5". Default: the only one active on this site.',
                ),
                'type'    => array(
                    'type'        => 'string',
                    'description' => 'An element type, e.g. "heading", "EssentialElements\\FText", "ct_headline", "vc_btn", "ux_banner", "et_pb_button" or "divi/button". Returns its fields instead of the list.',
                ),
                'search'  => array(
                    'type'        => 'string',
                    'description' => 'Only types whose name or label contains this text (case-insensitive).',
                ),
                'tab'     => array(
                    'type'        => 'string',
                    'enum'        => array_values( array_unique( array_merge( Elementor_Adapter::TABS, Divi4_Adapter::TABS, array( 'all' ) ) ) ),
                    'description' => 'With `type`, Elementor and Divi 4 only: the panel tab whose fields to list, or "all". Elementor: content, layout, style or advanced; default the type\'s first tab (Content for a widget, Layout for container, section and column). Divi 4: content or design; default content.',
                ),
                'dynamic_tags' => array(
                    'type'        => 'boolean',
                    'description' => 'Elementor only: true lists, instead of the element types, the dynamic tags a layout edit can set with `set_dynamic` for this account: { tags: [{ name, title, group, categories, settings }] }. A field listed with `dynamic` (the categories of tag it takes) takes a tag that shares one of them, and then shows the tag\'s output in place of its stored value; `dynamic_default` is the tag a new element gets there. `settings` are the tag\'s own options, each shaped like a field. With `search`, only tags whose name or title contains it. Not with `type` or `tab`. The list holds Elementor Pro\'s own tags, without `shortcode` and `request-arg`; the four that print a stored value by a key (`post-custom-field`, `author-meta`, `archive-meta`, `user-info`) only for an administrator.',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        $adapter = $this->adapter( isset( $arguments['builder'] ) ? strtolower( trim( (string) $arguments['builder'] ) ) : '' );
        $type    = isset( $arguments['type'] ) ? trim( (string) $arguments['type'] ) : '';
        $search  = isset( $arguments['search'] ) ? trim( (string) $arguments['search'] ) : '';

        if ( ! empty( $arguments['dynamic_tags'] ) ) {
            if ( ! $adapter instanceof Elementor_Adapter ) {
                throw new \InvalidArgumentException( sprintf( '`dynamic_tags` lists Elementor\'s dynamic tags; the layout edits set none on %s.', $adapter->label() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( '' !== $type || isset( $arguments['tab'] ) ) {
                throw new \InvalidArgumentException( '`dynamic_tags` lists the tags of the whole site: send it without `type` and `tab`.' );
            }
            $tags = self::matching( array_values( $adapter->dynamic_tags() ), $search, 'name', 'title' );
            return array(
                'builder'         => $adapter->id(),
                'builder_version' => $adapter->version(),
                'count'           => count( $tags ),
                'tags'            => $tags,
            );
        }

        if ( '' !== $type ) {
            $fields = $this->fields( $adapter, $type, isset( $arguments['tab'] ) ? (string) $arguments['tab'] : '' );
            if ( null === $fields ) {
                throw new \InvalidArgumentException( sprintf( '%1$s has no element type "%2$s". Call this tool without `type` to list them.', $adapter->label(), $type ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return array(
                'builder'         => $adapter->id(),
                'builder_version' => $adapter->version(),
                'type'            => $type,
                'fields'          => $fields,
            );
        }

        $types = self::matching( $adapter->element_types(), $search, 'type', 'label' );
        return array(
            'builder'         => $adapter->id(),
            'builder_version' => $adapter->version(),
            'count'           => count( $types ),
            'types'           => $types,
        );
    }

    private static function matching( array $entries, string $search, string $name, string $label ): array {
        if ( '' === $search ) {
            return $entries;
        }
        return array_values(
            array_filter(
                $entries,
                static function ( array $entry ) use ( $search, $name, $label ): bool {
                    return Text_Matcher::contains( $entry[ $name ] . ' ' . $entry[ $label ], $search );
                }
            )
        );
    }

    private function fields( Layout_Adapter $adapter, string $type, string $tab ): ?array {
        if ( $adapter instanceof Divi4_Adapter ) {
            $tabs = array_merge( array_values( Divi4_Adapter::TABS ), array( 'all' ) );
            if ( '' !== $tab && ! in_array( $tab, $tabs, true ) ) {
                throw new \InvalidArgumentException( sprintf( '`tab` must be one of %s for Divi 4, not "%s".', implode( ', ', $tabs ), $tab ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return $adapter->tab_fields( $type, '' === $tab ? 'content' : $tab );
        }
        if ( '' === $tab ) {
            return $adapter->element_fields( $type );
        }
        if ( ! $adapter instanceof Elementor_Adapter ) {
            throw new \InvalidArgumentException( sprintf( '`tab` is for Elementor\'s and Divi 4\'s panel tabs; %s fields are listed without it.', $adapter->label() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $tabs = array_merge( Elementor_Adapter::TABS, array( 'all' ) );
        if ( ! in_array( $tab, $tabs, true ) ) {
            throw new \InvalidArgumentException( sprintf( '`tab` must be one of %s, not "%s".', implode( ', ', $tabs ), $tab ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $adapter->tab_fields( $type, $tab );
    }

    private function adapter( string $id ): Layout_Adapter {
        $present = Builder_Registry::present();
        $ids     = array_map(
            static function ( Layout_Adapter $adapter ): string {
                return $adapter->id();
            },
            $present
        );
        if ( '' === $id ) {
            if ( 1 === count( $present ) ) {
                return $present[0];
            }
            if ( array() === $present ) {
                throw new \RuntimeException( 'No supported page builder (Elementor, Breakdance, Oxygen, Bricks, Brizy, Themify Builder, Cornerstone, WPBakery, Flatsome UX Builder or Divi) is active on this site.' );
            }
            throw new \InvalidArgumentException( sprintf( 'Several page builders are active (%s); name one in `builder`.', implode( ', ', $ids ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $adapter = Builder_Registry::get( $id );
        if ( null === $adapter ) {
            throw new \InvalidArgumentException( sprintf( '"%1$s" is not an active page builder here. Active: %2$s.', $id, array() === $ids ? 'none' : implode( ', ', $ids ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $adapter;
    }
}
