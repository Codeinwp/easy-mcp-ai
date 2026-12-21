<?php

namespace Easy_MCP_AI\Tools\Slider_Revolution;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Slide extends Base_Tool {

    use Slider_Revolution_Tool;

    public function get_name() {
        return 'wp_revslider_get_slide';
    }

    public function get_description() {
        return 'Reads one Slider Revolution slide\'s layers. Required: `slider_id` and `slide_id`' . ( Post_Type_Tool_Hint::may_describe( 'wp_revslider_get_slider' ) ? ' (from wp_revslider_get_slider)' : '' ) . '. Returns { slider_id, slide_id, title, global, version, levels: [{ level, on, width }], editable, not_editable?, layers: [{ id, parent, type, subtype, name, properties, defaults? }] }. `parent` is the id of the zone, row, column or group holding the layer ("-1" for none); `type` is text (a button is subtype button), container (zone, row, column, group), shape (image, video), svg. `properties` holds the editable values: `text`, and per device as five values in the order large_desktop, desktop, notebook, tablet, mobile: font_size, line_height, letter_spacing, text_align, x, y, h_align, v_align, width, height, visible (a value stored in another form is shown as stored). "#a" inherits the nearest level that is `on`, scaled by the grid widths; `defaults` lists the properties the layer does not store, shown at Slider Revolution\'s default.' . ( Post_Type_Tool_Hint::may_describe( 'wp_revslider_update_layers' ) ? ' Change them with wp_revslider_update_layers, sending `version` back.' : '' ) . ' Requires the capability Slider Revolution\'s Permission setting gives its screens.';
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
            'properties' => array(
                'slider_id' => self::slider_id_property(),
                'slide_id'  => self::slide_id_property(),
            ),
            'required'   => array( 'slider_id', 'slide_id' ),
        );
    }

    public function execute( array $arguments ) {
        Slider_Revolution_Store::require_access();
        $slider = Slider_Revolution_Store::require_slider( $this->slider_id_argument( $arguments ) );
        $slide  = Slider_Revolution_Store::require_slide( $slider, $this->slide_id_argument( $arguments ) );
        $layers = array();
        foreach ( $slide['layers'] as $id => $layer ) {
            if ( is_array( $layer ) ) {
                $layers[] = self::layer( (string) $id, $layer );
            }
        }
        $reply = array(
            'slider_id' => (int) $slider->get_id(),
            'slide_id'  => $slide['id'],
            'title'     => is_scalar( $slide['settings']['title'] ?? null ) ? (string) $slide['settings']['title'] : '',
            'global'    => $slide['global'],
            'version'   => Slider_Revolution_Store::layers_version( $slide['layers'] ),
            'levels'    => Get_Slider::levels( $slider ),
            'editable'  => true,
        );
        $refusal = self::slide_refusal( $slider, $slide );
        if ( null !== $refusal ) {
            $reply['editable']     = false;
            $reply['not_editable'] = $refusal;
        }
        $reply['layers'] = $layers;
        return $reply;
    }

    public static function slide_refusal( object $slider, array $slide ): ?string {
        $refusal = Get_Slider::module_refusal( $slider );
        if ( null !== $refusal ) {
            return $refusal;
        }
        if ( Slider_Revolution_Store::has_code_action( $slide['settings'] ) ) {
            return 'The slide runs custom JavaScript on a click (a Callback action), which Slider Revolution removes when it saves the slide outside wp-admin. Edit it in Slider Revolution\'s editor.';
        }
        return null;
    }

    private static function layer( string $id, array $layer ): array {
        $entry      = array(
            'id'      => $id,
            'parent'  => is_scalar( $layer['pid'] ?? null ) ? (string) $layer['pid'] : '-1',
            'type'    => is_string( $layer['type'] ?? null ) ? $layer['type'] : '',
            'subtype' => is_string( $layer['subtype'] ?? null ) ? $layer['subtype'] : '',
            'name'    => is_scalar( $layer['alias'] ?? null ) ? (string) $layer['alias'] : '',
        );
        $properties = array();
        $defaults   = array();
        foreach ( Layer_Properties::of( $layer ) as $name ) {
            $properties[ $name ] = Layer_Properties::value( $layer, $name );
            if ( ! Layer_Properties::is_stored( $layer, $name ) ) {
                $defaults[] = $name;
            }
        }
        $entry['properties'] = $properties;
        if ( array() !== $defaults ) {
            $entry['defaults'] = $defaults;
        }
        return $entry;
    }
}
