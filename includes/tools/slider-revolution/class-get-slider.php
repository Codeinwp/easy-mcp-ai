<?php

namespace Easy_MCP_AI\Tools\Slider_Revolution;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Slider extends Base_Tool {

    use Slider_Revolution_Tool;

    const DEFAULT_LEVELS_ON = array( false, true, false, false, true );

    const DEFAULT_WIDTHS = array( 1600, 1240, 1024, 778, 480 );

    public function get_name() {
        return 'wp_revslider_get_slider';
    }

    public function get_description() {
        return 'Reads one Slider Revolution module. Required: `slider_id`' . ( Post_Type_Tool_Hint::may_describe( 'wp_revslider_list_sliders' ) ? ' (from wp_revslider_list_sliders)' : '' ) . '. Returns { id, title, alias, shortcode, version, levels: [{ level, on, width }], slides: [{ id, title, order, published, global }], editable, not_editable? }. `levels` are the five device levels (large_desktop, desktop, notebook, tablet, mobile) with the grid width of each; only a level that is `on` has values of its own, and a level that is off shows the nearest level below it that is on (by default desktop and mobile are on). A `global` slide holds the layers shown over every slide.' . ( Post_Type_Tool_Hint::may_describe( 'wp_revslider_get_slide' ) ? ' Read a slide\'s layers with wp_revslider_get_slide.' : '' ) . ' `editable` is false, with the reason in `not_editable`, when no slide of the module can have its layers changed here' . ( Post_Type_Tool_Hint::may_describe( 'wp_revslider_update_layers' ) ? ' (wp_revslider_update_layers)' : '' ) . '. Requires the capability Slider Revolution\'s Permission setting gives its screens.';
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
            ),
            'required'   => array( 'slider_id' ),
        );
    }

    public function execute( array $arguments ) {
        Slider_Revolution_Store::require_access();
        $slider = Slider_Revolution_Store::require_slider( $this->slider_id_argument( $arguments ) );
        $slides = array();
        foreach ( Slider_Revolution_Store::slides( $slider ) as $slide ) {
            $state    = $slide['settings']['publish']['state'] ?? 'published';
            $slides[] = array(
                'id'        => $slide['id'],
                'title'     => is_scalar( $slide['settings']['title'] ?? null ) ? (string) $slide['settings']['title'] : '',
                'order'     => $slide['order'],
                'published' => 'unpublished' !== $state,
                'global'    => $slide['global'],
            );
        }
        $reply = self::module_summary( $slider ) + array(
            'version'  => Slider_Revolution_Store::module_version( $slider ),
            'levels'   => self::levels( $slider ),
            'slides'   => $slides,
            'editable' => true,
        );
        $refusal = self::module_refusal( $slider );
        if ( null !== $refusal ) {
            $reply['editable']     = false;
            $reply['not_editable'] = $refusal;
        }
        return $reply;
    }

    public static function levels( object $slider ): array {
        $on     = $slider->get_param( 'uSize', self::DEFAULT_LEVELS_ON );
        $on     = Layer_Properties::is_levels( $on ) ? $on : self::DEFAULT_LEVELS_ON;
        $widths = $slider->get_param( array( 'size', 'width' ), self::DEFAULT_WIDTHS );
        $widths = Layer_Properties::is_levels( $widths ) ? $widths : self::DEFAULT_WIDTHS;
        $levels = array();
        foreach ( Layer_Properties::LEVELS as $index => $name ) {
            $levels[] = array(
                'level' => $name,
                'on'    => true === $on[ $index ],
                'width' => is_scalar( $widths[ $index ] ) ? $widths[ $index ] : self::DEFAULT_WIDTHS[ $index ],
            );
        }
        return $levels;
    }

    public static function module_refusal( object $slider ): ?string {
        if ( ! Slider_Revolution_Store::writes_here() ) {
            return sprintf( 'Slider Revolution %s is not a version these tools were checked against (%s and its later patch releases).', Slider_Revolution_Store::version(), implode( ', ', Slider_Revolution_Store::TESTED_VERSIONS ) );
        }
        if ( version_compare( Slider_Revolution_Store::module_version( $slider ), Slider_Revolution_Store::LAYERS_VERSION, '<' ) ) {
            return 'The module was last saved by Slider Revolution before 7.0, whose editor converts it when it opens it. Open and save it once in Slider Revolution\'s editor.';
        }
        if ( Slider_Revolution_Store::premium_locked( $slider ) ) {
            return 'The module is built from a premium template, which Slider Revolution lets you change only with a registered licence.';
        }
        return null;
    }
}
