<?php

namespace Easy_MCP_AI\Tools\Custom_Post_Type_UI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Cptui_Tool {

    public function get_category() {
        return Cptui_Definitions::GROUP;
    }

    public function get_required_capability() {
        return 'manage_options';
    }
}
