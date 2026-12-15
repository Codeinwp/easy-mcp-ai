<?php
namespace Easy_MCP_AI\Tools\Builders;

use Easy_MCP_AI\Builders\Addons\Elementor_Addon_Packs;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Elementor_Addon_Modules extends Base_Tool {

    public function get_name() {
        return 'wp_get_elementor_addon_modules';
    }

    public function get_description() {
        return 'Lists the widgets and extensions an Elementor add-on pack can switch on or off on its own settings screen, with whether each is on: an Elementor widget a pack has switched off is not offered in Elementor and no longer shows on pages. Supported packs: Essential Addons for Elementor (`essential-addons`), ElementsKit Lite (`elementskit`, whose modules are listed as extensions), Premium Addons for Elementor (`premium-addons`, whose features and draw-SVG switches are listed as extensions), Happy Addons for Elementor (`happy-addons`, whose features are listed as extensions), Xpro Elementor Addons (`xpro-addons`, whose modules are listed as extensions), Piotnet Addons for Elementor (`piotnet-addons`), Element Pack Lite (`element-pack`), PowerPack Lite for Elementor (`powerpack`), HT Mega (`ht-mega`), Qi Addons for Elementor (`qi-addons`) and Unlimited Elements for Elementor (`unlimited-elements`: only the widgets installed from its catalog, background widgets listed as extensions). Optional `pack`: one pack (default: every supported pack active on this site). Returns { packs: [{ pack, label, version, modules: [{ key, kind (widget or extension), enabled, widget?, elementor_disabled?, locked? }] }] }: `widget` is the Elementor widget name a page layout uses'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_get_page_layout' ) ? ' (wp_get_page_layout shows it as an element\'s type)' : '' )
            . ', and `elementor_disabled: true` marks a widget Elementor\'s own Element Manager also switches off; `locked` says why a switch is left to the pack\'s own screen (Unlimited Elements\' `el_enable` and `enable_backgrounds`, which switch all its widgets).'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_update_elementor_addon_modules' ) ? ' Change them with wp_update_elementor_addon_modules.' : '' )
            . ' Requires the manage_options capability, as the packs\' settings screens.';
    }

    public function get_category() {
        return 'builders';
    }

    public function get_required_capability() {
        return 'manage_options';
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
                'pack' => array(
                    'type'        => 'string',
                    'description' => 'One pack. Default: every supported pack active on this site.',
                    'enum'        => array_keys( Elementor_Addon_Packs::PACKS ),
                ),
            ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        $packs = array();
        foreach ( Elementor_Addon_Packs::asked( isset( $arguments['pack'] ) ? (string) $arguments['pack'] : '' ) as $id => $class ) {
            $packs[] = array(
                'pack'    => $id,
                'label'   => $class::LABEL,
                'version' => $class::version(),
                'modules' => $class::modules(),
            );
        }
        return array( 'packs' => $packs );
    }
}
