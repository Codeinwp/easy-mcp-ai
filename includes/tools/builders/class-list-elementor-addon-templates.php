<?php
namespace Easy_MCP_AI\Tools\Builders;

use Easy_MCP_AI\Builders\Addons\Elementor_Addon_Packs;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Elementor_Addon_Templates extends Base_Tool {

    public function get_name() {
        return 'wp_list_elementor_addon_templates';
    }

    public function get_description() {
        return 'Lists the templates an Elementor add-on pack keeps itself, outside Elementor\'s own template library: Essential Addons\' Theme Builder headers, footers, archive and single templates (`essential-addons`), with their type, status, priority, whether each is active, and the conditions saying where it applies; ElementsKit\'s Header Footer templates (`elementskit`), with their type, status, whether each is active, and its own condition fields condition_a, condition_singular and condition_singular_id (it shows a template only while it is published and active); Happy Addons\' Theme Builder templates (`happy-addons`), with their type, status and conditions; Xpro\'s saved templates (`xpro-addons`), the content its widgets embed; PowerPack\'s Site Builder headers and footers (`powerpack`), as its own screen lists them; HT Mega\'s Theme Builder templates (`ht-mega`), with their type, status, whether each is its type\'s default and where it applies. Optional `pack` (default: every supported pack active on this site). Returns { packs: [{ pack, label, templates: [...] }] }: Essential Addons, ElementsKit, Happy Addons, Xpro and HT Mega give { id, title, status, edit_url, and the pack\'s own fields }, newest first, up to 200 per pack; PowerPack gives its screen\'s fields (id, title, type, active, rules, priority, editUrl), by title. A pack whose templates this account may not read has `refused` (why) in place of `templates`, and the call is refused when no pack\'s can be read. Premium Addons (`premium-addons`), Piotnet Addons (`piotnet-addons`), Element Pack (`element-pack`), Qi Addons (`qi-addons`) and Unlimited Elements (`unlimited-elements`) keep no templates of their own, so their entries are always `refused`.'
            . self::layout_sentence()
            . ' Requires the manage_options capability, as the packs\' theme builders.';
    }

    private static function layout_sentence(): string {
        $read = Post_Type_Tool_Hint::may_describe( 'wp_get_page_layout' );
        $edit = Post_Type_Tool_Hint::may_describe( 'wp_update_page_layout' );
        if ( $read && $edit ) {
            return ' Read or edit a template\'s layout with wp_get_page_layout and wp_update_page_layout, passing its id as post_id.';
        }
        if ( $read ) {
            return ' Read a template\'s layout with wp_get_page_layout, passing its id as post_id.';
        }
        return $edit ? ' Edit a template\'s layout with wp_update_page_layout, passing its id as post_id.' : '';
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
        $packs    = array();
        $refusals = array();
        foreach ( Elementor_Addon_Packs::asked( isset( $arguments['pack'] ) ? (string) $arguments['pack'] : '' ) as $id => $class ) {
            $pack    = array(
                'pack'  => $id,
                'label' => $class::LABEL,
            );
            $refusal = $class::templates_refusal();
            if ( null === $refusal ) {
                $pack['templates'] = $class::templates();
            } else {
                $pack['refused'] = $refusal;
                $refusals[]      = $refusal;
            }
            $packs[] = $pack;
        }
        if ( count( $refusals ) === count( $packs ) ) {
            throw new \RuntimeException( implode( ' ', $refusals ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array( 'packs' => $packs );
    }
}
