<?php
namespace Easy_MCP_AI\Tools\Builders;

use Easy_MCP_AI\Builders\Elementor_Conditions;
use Easy_MCP_AI\Builders\Elementor_Theme_Template;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Elementor_List_Theme_Templates extends Base_Tool {

    public function get_name() {
        return 'wp_elementor_list_theme_templates';
    }

    public function get_description() {
        return 'Lists the templates of Elementor Pro\'s Theme Builder, the newest first: headers, footers, single and archive pages, popups. Each has its `id`, `title`, `type`, `status`, `has_content`, the `conditions` that say where it shows, such as "include/general" (the entire site) or "include/singular/page/12", `shown`: true when it is published, has content and a condition includes a page, and `conflicts`, the other templates of the same place with the same condition, of which a page shows only one. Also returns `types`, the template types this site has, and `condition_choices`, every condition it has: "include" or "exclude", then a name, then one of its `sub_names`, then an ID where that one has `takes_id`. Templates in the trash are left out.'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_elementor_save_theme_template' ) ? ' Create a template or change where it shows with wp_elementor_save_theme_template.' : '' )
            . ( Post_Type_Tool_Hint::may_describe( 'wp_get_page_layout' ) ? ' Read its content with wp_get_page_layout.' : '' )
            . ' Requires the capability Elementor asks for its Theme Builder, publish_posts.';
    }

    public function get_category() {
        return 'builders';
    }

    public function get_required_capability() {
        return 'publish_posts';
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
                'type'     => array(
                    'type'        => 'string',
                    'description' => 'Only templates of this type, such as "header", "footer", "single-post" or "popup".',
                ),
                'page'     => array(
                    'type'        => 'integer',
                    'description' => 'Page of results. Default 1.',
                    'default'     => 1,
                    'minimum'     => 1,
                ),
                'per_page' => array(
                    'type'        => 'integer',
                    'description' => 'Templates per page, 1 to 100. Default 50.',
                    'default'     => 50,
                    'minimum'     => 1,
                    'maximum'     => 100,
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        $types = Elementor_Theme_Template::types();
        $type  = $arguments['type'] ?? '';
        if ( '' !== $type && ! isset( $types[ $type ] ) ) {
            throw new \InvalidArgumentException( sprintf( 'This site has no template type "%1$s"; it has %2$s.', $type, implode( ', ', array_keys( $types ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $page     = max( 1, (int) ( $arguments['page'] ?? 1 ) );
        $per_page = min( 100, max( 1, (int) ( $arguments['per_page'] ?? 50 ) ) );
        $listed   = Elementor_Theme_Template::listed( '' === $type ? array_keys( $types ) : array( $type ), $page, $per_page );
        $choices  = array();
        foreach ( $types as $name => $about ) {
            $choices[] = array( 'type' => $name ) + $about;
        }
        return array(
            'templates'         => $listed['templates'],
            'total'             => $listed['total'],
            'page'              => $page,
            'total_pages'       => (int) ceil( $listed['total'] / $per_page ),
            'types'             => $choices,
            'condition_choices' => Elementor_Conditions::choices(),
        );
    }
}
