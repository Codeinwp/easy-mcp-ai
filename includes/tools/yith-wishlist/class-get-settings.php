<?php
namespace Easy_MCP_AI\Tools\Yith_Wishlist;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Settings extends Base_Tool {

    use Yith_Wishlist_Tool;

    public function get_name() {
        return 'wp_yith_wishlist_get_settings';
    }

    public function get_description() {
        return 'Reads YITH WooCommerce Wishlist\'s settings, every one its panel lists (YITH › Wishlist), by tab: where the Add to wishlist button shows on product and shop pages, its style, icons and colours, every label, the wishlist page and its columns, and sharing. Returns { tabs: [{ tab, label, settings: [{ key, label, type, writable, value, stored, default, options, colors, min, max, depends_on }] }], notices }. `type` is checkbox, choice, number, color, colors (a group of named colours), image (a URL), page (a page ID), text, textarea, css, or other, which cannot be changed here. While `stored` is false nothing is saved yet: `value` is the panel\'s default, which the plugin saves when an administrator next opens wp-admin, and the shop may behave otherwise until then. `depends_on` names the setting and value a setting has an effect beside. A network\'s icon and colours are listed only while sharing and that network are on. Requires WooCommerce and YITH WooCommerce Wishlist, and the capability to manage options.';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => new \stdClass(),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        self::require_wishlist();
        Yith_Wishlist::require_panel_access();
        $fields = Yith_Wishlist::fields();
        $tabs   = array();
        foreach ( $fields as $key => $field ) {
            $stored = Yith_Wishlist::stored( $field['option'] );
            if ( ! isset( $tabs[ $field['tab'] ] ) ) {
                $tabs[ $field['tab'] ] = array(
                    'tab'      => $field['tab'],
                    'label'    => $field['tab_label'],
                    'settings' => array(),
                );
            }
            $tabs[ $field['tab'] ]['settings'][] = array(
                'key'        => $key,
                'label'      => $field['label'],
                'type'       => $field['kind'],
                'writable'   => 'other' !== $field['kind'],
                'value'      => self::value_of( $field, $stored ),
                'stored'     => null !== $stored,
                'default'    => self::value_of( $field, null ),
                'options'    => (object) ( 'choice' === $field['kind'] ? $field['options'] : array() ),
                'colors'     => array_keys( $field['colors'] ),
                'min'        => $field['min'],
                'max'        => $field['max'],
                'depends_on' => $field['depends_on'],
            );
        }
        return array(
            'tabs'    => array_values( $tabs ),
            'notices' => self::notices( $fields ),
        );
    }

    private static function notices( array $fields ): array {
        if ( ! isset( $fields[ Yith_Wishlist::PAGE_SETTING ] ) || Yith_Wishlist::has_wishlist_page() ) {
            return array();
        }
        return array( sprintf( 'No published page is set as the wishlist page (%s), so shoppers cannot open their wishlist. It needs a published page that shows the wishlist, such as one whose content has the shortcode [yith_wcwl_wishlist] or the YITH Wishlist block.', Yith_Wishlist::PAGE_SETTING ) );
    }

    public static function value_of( array $field, $stored ) {
        if ( 'colors' === $field['kind'] ) {
            if ( null === $stored ) {
                return $field['colors'];
            }
            $colors = array();
            foreach ( is_array( $stored ) ? $stored : array() as $name => $color ) {
                if ( isset( $field['colors'][ $name ] ) && is_scalar( $color ) ) {
                    $colors[ $name ] = (string) $color;
                }
            }
            return $colors;
        }
        $value = $stored ?? $field['default'];
        if ( 'checkbox' === $field['kind'] ) {
            return 'yes' === $value;
        }
        if ( in_array( $field['kind'], array( 'number', 'page' ), true ) ) {
            return is_numeric( $value ) ? (int) $value : null;
        }
        return is_scalar( $value ) ? (string) $value : null;
    }
}
