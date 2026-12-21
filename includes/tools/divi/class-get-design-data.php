<?php
namespace Easy_MCP_AI\Tools\Divi;

use Easy_MCP_AI\Builders\Divi5_Design_Data;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Design_Data extends Base_Tool {

    const FONTS = array(
        '--et_global_heading_font' => 'heading',
        '--et_global_body_font'    => 'body',
    );

    public function get_name() {
        return 'wp_divi_get_design_data';
    }

    public function get_description() {
        $layout = Post_Type_Tool_Hint::may_describe( 'wp_update_page_layout' )
            ? ' Ids are what wp_update_page_layout takes to bind a text, link or image field to a text, link or image variable ({ "variable": "gvid-…" }) or to set an element\'s `modulePreset` and `groupPreset.<group>`.'
            : '';
        return sprintf( 'Reads Divi 5\'s design system: the global colours, the heading and body fonts, the global variables (numbers, text, images, links, fonts, gradients), the module and option group presets, and the breakpoints the site enables. No arguments. Returns { colors: [{ id, color, label, status }], fonts: { heading, body }, variables: { <type>: [{ id, label, value, status, order }] }, presets: { module: [{ module, default, presets: [{ id, name }] }], group: [{ group, default, presets: [{ id, name, module }] }] }, breakpoints }.%s Requires the Divi theme, version 5.', $layout );
    }

    public function get_category() {
        return 'divi';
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
            'properties' => new \stdClass(),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        $refusal = Divi5_Global_Data::unavailable();
        if ( null !== $refusal ) {
            throw new \RuntimeException( $refusal ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'colors'      => self::colors(),
            'fonts'       => self::fonts(),
            'variables'   => self::variables(),
            'presets'     => self::presets(),
            'breakpoints' => Divi5_Design_Data::breakpoints(),
        );
    }

    public static function colors(): array {
        $colors = array();
        foreach ( Divi5_Design_Data::colors() as $id => $color ) {
            $colors[] = array(
                'id'     => (string) $id,
                'color'  => $color['color'] ?? '',
                'label'  => $color['label'] ?? '',
                'status' => $color['status'] ?? 'active',
            );
        }
        return $colors;
    }

    public static function fonts(): array {
        $fonts = array();
        foreach ( Divi5_Design_Data::fonts() as $id => $font ) {
            if ( isset( self::FONTS[ $id ] ) ) {
                $fonts[ self::FONTS[ $id ] ] = (string) ( $font['value'] ?? '' );
            }
        }
        return $fonts;
    }

    private static function variables(): array {
        $out = array();
        foreach ( Divi5_Design_Data::variables() as $type => $items ) {
            if ( 'colors' === $type ) {
                continue;
            }
            $out[ $type ] = array();
            foreach ( $items as $id => $item ) {
                if ( 1 !== preg_match( Divi5_Global_Data::VARIABLE_ID, (string) $id ) ) {
                    continue;
                }
                $out[ $type ][] = array(
                    'id'     => (string) $id,
                    'label'  => $item['label'] ?? '',
                    'value'  => $item['value'] ?? '',
                    'status' => $item['status'] ?? 'active',
                    'order'  => $item['order'] ?? null,
                );
            }
        }
        return $out;
    }

    private static function presets(): array {
        $catalogue = Divi5_Design_Data::presets();
        $out       = array(
            'module' => array(),
            'group'  => array(),
        );
        foreach ( array( 'module', 'group' ) as $kind ) {
            foreach ( $catalogue[ $kind ] as $name => $collection ) {
                $presets = array();
                foreach ( $collection['items'] as $id => $item ) {
                    $preset = array(
                        'id'   => (string) $id,
                        'name' => $item['name'] ?? '',
                    );
                    if ( 'group' === $kind ) {
                        $preset['module'] = $item['moduleName'] ?? '';
                    }
                    $presets[] = $preset;
                }
                $out[ $kind ][] = array(
                    'module' === $kind ? 'module' : 'group' => $name,
                    'default'                               => $collection['default'],
                    'presets'                               => $presets,
                );
            }
        }
        return $out;
    }
}
