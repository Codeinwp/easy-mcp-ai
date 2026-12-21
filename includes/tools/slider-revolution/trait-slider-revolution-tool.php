<?php

namespace Easy_MCP_AI\Tools\Slider_Revolution;

use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Slider_Revolution_Tool {

    public function get_category() {
        return 'slider-revolution';
    }

    public function get_required_capability() {
        return Slider_Revolution_Store::capability();
    }

    public function records_database_writes(): bool {
        $annotations = $this->get_annotations();
        return empty( $annotations['readOnlyHint'] );
    }

    protected static function slider_id_property(): array {
        return array(
            'type'        => 'integer',
            'description' => 'The module id' . ( Post_Type_Tool_Hint::may_describe( 'wp_revslider_list_sliders' ) ? ', from wp_revslider_list_sliders' : '' ) . '.',
        );
    }

    protected static function slide_id_property(): array {
        return array(
            'type'        => 'integer',
            'description' => 'The slide id' . ( Post_Type_Tool_Hint::may_describe( 'wp_revslider_get_slider' ) ? ', from wp_revslider_get_slider' : '' ) . '.',
        );
    }

    protected function slider_id_argument( array $arguments ): int {
        $this->validate_required( $arguments, array( 'slider_id' ) );
        return $this->parse_required_id( $arguments['slider_id'], 'slider_id' );
    }

    protected function slide_id_argument( array $arguments ): int {
        $this->validate_required( $arguments, array( 'slide_id' ) );
        return $this->parse_required_id( $arguments['slide_id'], 'slide_id' );
    }

    protected static function module_summary( object $slider ): array {
        $alias = (string) $slider->get_alias();
        return array(
            'id'        => (int) $slider->get_id(),
            'title'     => (string) $slider->get_title(),
            'alias'     => $alias,
            'shortcode' => self::shortcode( $alias ),
        );
    }

    protected static function shortcode( string $alias ): string {
        return sprintf( '[rev_slider alias="%s"]', $alias );
    }
}
