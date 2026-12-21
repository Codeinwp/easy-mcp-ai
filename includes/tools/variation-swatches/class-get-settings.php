<?php
namespace Easy_MCP_AI\Tools\Variation_Swatches;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Settings extends Base_Tool {

    use Swatches_Tool;

    public function get_name() {
        return 'wp_swatches_get_settings';
    }

    public function get_description() {
        return 'Reads Variation Swatches for WooCommerce\'s global settings, every one its settings page lists (WooCommerce › Swatches Settings), grouped by the page\'s sections: whether select attributes show as buttons (default_to_button), the default shape, tooltips, the swatch width, height and font size, the tick and cross colours, the out-of-stock style, the image size and the product page label. Returns { sections: [{ section, label, settings: [{ key, label, type, value, default, options, min, max, step, pro_only, depends_on }] }], notice }: value is what the plugin reads: the stored value, or while none is stored the active theme\'s swatches default if it declares one, else the page\'s default; a checkbox reads true or false; pro_only settings belong to Variation Swatches Pro and the free plugin ignores them; depends_on names the settings a setting is shown only beside. Requires WooCommerce and Variation Swatches for WooCommerce, and the capability to manage options.';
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
        self::require_swatches();
        $stored   = Variation_Swatches::stored_settings();
        $sections = array();
        foreach ( Variation_Swatches::fields() as $key => $field ) {
            if ( ! isset( $sections[ $field['section'] ] ) ) {
                $sections[ $field['section'] ] = array(
                    'section'  => $field['section'],
                    'label'    => $field['section_label'],
                    'settings' => array(),
                );
            }
            $raw = Variation_Swatches::setting( $stored, $key, $field['default'] );
            $sections[ $field['section'] ]['settings'][] = array(
                'key'        => $key,
                'label'      => $field['label'],
                'type'       => $field['type'],
                'value'      => self::value_of( $field['type'], $raw ),
                'default'    => self::value_of( $field['type'], $field['default'] ),
                'options'    => (object) $field['options'],
                'min'        => $field['min'],
                'max'        => $field['max'],
                'step'       => $field['step'],
                'pro_only'   => $field['pro_only'],
                'depends_on' => $field['depends_on'],
            );
        }
        $reply = array( 'sections' => array_values( $sections ) );
        if ( null === $stored ) {
            $reply['notice'] = sprintf( 'The stored settings (option %s) are not a list, so the plugin reads every setting at its default, as shown; a change cannot be saved until an administrator saves the settings page.', Variation_Swatches::SETTINGS );
        }
        return $reply;
    }

    public static function value_of( string $type, $value ) {
        if ( null === $value ) {
            return null;
        }
        if ( 'checkbox' === $type ) {
            return Variation_Swatches::is_on( $value );
        }
        if ( 'number' === $type && is_numeric( $value ) ) {
            return (int) $value;
        }
        return is_scalar( $value ) ? (string) $value : null;
    }
}
