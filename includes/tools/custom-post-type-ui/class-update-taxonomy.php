<?php

namespace Easy_MCP_AI\Tools\Custom_Post_Type_UI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Taxonomy extends Update_Definition {

    protected function kind(): string {
        return 'taxonomy';
    }

    public function get_name() {
        return 'wp_cptui_update_taxonomy';
    }
}
