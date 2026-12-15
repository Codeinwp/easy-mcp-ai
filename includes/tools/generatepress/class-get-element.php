<?php
namespace Easy_MCP_AI\Tools\GeneratePress;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Element extends Base_Tool {

    use GP_Elements_Tool;

    public function get_name() {
        return 'wp_gp_get_element';
    }

    public function get_description() {
        return 'Reads one GP Premium Element (Appearance › Elements). Required: element_id. Returns { id, title, status, type (hook, block, header or layout), content (a hook or header element\'s content, a block element\'s block markup), hook: { hook, custom_hook, priority (null: GP Premium uses 10), and for a hook element disable_site_header, disable_site_footer, execute_shortcodes, execute_php }, block_type (block elements: the kind its block editor set), conditions_from (a loop content template: the parent element whose display rules GP Premium uses), php_runs (hook elements: whether its content runs as PHP on this site), display_conditions and exclude_conditions: [{ rule, object }], user_conditions: [rules], notes, other_fields: { meta key: value } (a header\'s or layout\'s own _generate_* settings, as stored; a page hero\'s own image is the post\'s featured image) }. Only published elements run on the site. Requires GeneratePress with GP Premium\'s Elements module, and the capability GP Premium\'s Elements screen asks (manage_options by default).';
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
                'element_id' => array(
                    'type'        => 'integer',
                    'description' => 'The Element\'s ID' . ( Post_Type_Tool_Hint::may_describe( 'wp_gp_list_elements' ) ? ' (wp_gp_list_elements lists them).' : '.' ),
                ),
            ),
            'required'   => array( 'element_id' ),
        );
    }

    public function execute( array $arguments ) {
        self::require_elements();
        return self::element( $this->element_target( $arguments ) );
    }
}
