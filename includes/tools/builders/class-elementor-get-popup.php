<?php
namespace Easy_MCP_AI\Tools\Builders;

use Easy_MCP_AI\Builders\Elementor_Conditions;
use Easy_MCP_AI\Builders\Elementor_Popup;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Elementor_Get_Popup extends Base_Tool {

    public function get_name() {
        return 'wp_elementor_get_popup';
    }

    public function get_description() {
        return 'Reads when and where an Elementor Pro popup opens. Required: `popup_id`, the popup\'s template ID'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_list_cpt_items' ) ? ' (wp_list_cpt_items with `rest_base: "elementor_library"` lists the templates)' : '' )
            . '. Returns `triggers` (page load, scroll, scroll to an element, click, inactivity, exit intent, ad blocker) and `timing`, which Elementor calls Advanced Rules (page views, sessions, how many times, URL, source, logged-in users, devices, browsers, schedule): each is a list of groups { name, label, on, options }, and each option has its `value`, its type, choices and limits, and `needs` when it also depends on another option. An option does nothing while its group is off. `conditions` says where the popup shows, such as "include/general" (the entire site) or "include/singular/page/12"; `condition_choices` lists every condition this site has: "include" or "exclude", then a name, then one of its `sub_names`, then an ID where that one has `takes_id`. `opens_on_its_own` is false while the popup is not published, has no content, has no condition that includes a page or has no trigger on, and `notes` says which.'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_elementor_update_popup' ) ? ' Change them with wp_elementor_update_popup.' : '' )
            . ( Post_Type_Tool_Hint::may_describe( 'wp_get_page_layout' ) ? ' The popup\'s content is read with wp_get_page_layout.' : '' )
            . ' Requires edit access to the popup.';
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
                'popup_id' => array(
                    'type'        => 'integer',
                    'description' => 'The popup\'s template ID.',
                ),
            ),
            'required'   => array( 'popup_id' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'popup_id' ) );
        $id         = (int) $arguments['popup_id'];
        $popup      = Elementor_Popup::open( $id );
        $settings   = $popup->stored();
        $conditions = $popup->conditions();
        return array_merge(
            array(
                'popup_id'   => $id,
                'title'      => get_the_title( $id ),
                'status'     => (string) get_post_status( $id ),
                'conditions' => $conditions,
            ),
            $popup->outlook( $settings, $conditions ),
            array(
                'triggers'          => $popup->groups( 'triggers', $settings['triggers'] ),
                'timing'            => $popup->groups( 'timing', $settings['timing'] ),
                'condition_choices' => Elementor_Conditions::choices(),
            )
        );
    }
}
