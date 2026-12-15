<?php

namespace Easy_MCP_AI\Tools\Custom_Post_Type_UI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Taxonomy extends Create_Definition {

    protected function kind(): string {
        return 'taxonomy';
    }

    public function get_name() {
        return 'wp_cptui_create_taxonomy';
    }
}
