<?php

namespace Easy_MCP_AI\Tools\Slider_Revolution;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Sliders extends Base_Tool {

    use Slider_Revolution_Tool;

    public function get_name() {
        return 'wp_revslider_list_sliders';
    }

    public function get_description() {
        return 'Lists the Slider Revolution modules (sliders, carousels, hero blocks), folders and the trash left out. Returns { sliders: [{ id, title, alias, shortcode, type, premium, slide_count }], total }: `shortcode` places it in content, `premium` marks a module built from a premium template.' . ( Post_Type_Tool_Hint::may_describe( 'wp_revslider_get_slider' ) ? ' Read one with wp_revslider_get_slider.' : '' ) . ' Requires the capability Slider Revolution\'s Permission setting gives its screens (administrators by default).';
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
        Slider_Revolution_Store::require_access();
        $sliders = array();
        foreach ( Slider_Revolution_Store::modules() as $module ) {
            $sliders[] = array(
                'id'          => $module['id'],
                'title'       => $module['title'],
                'alias'       => $module['alias'],
                'shortcode'   => self::shortcode( $module['alias'] ),
                'type'        => $module['type'],
                'premium'     => $module['premium'],
                'slide_count' => $module['slides'],
            );
        }
        return array(
            'sliders' => $sliders,
            'total'   => count( $sliders ),
        );
    }
}
