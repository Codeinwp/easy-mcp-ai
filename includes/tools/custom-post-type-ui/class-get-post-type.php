<?php

namespace Easy_MCP_AI\Tools\Custom_Post_Type_UI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Post_Type extends Get_Definition {

    protected function kind(): string {
        return 'post_type';
    }

    public function get_name() {
        return 'wp_cptui_get_post_type';
    }
}
