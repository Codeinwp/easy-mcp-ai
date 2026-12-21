<?php

namespace Easy_MCP_AI\Tools\W3_Total_Cache;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait W3TC_Tool {

    public function get_category() {
        return 'w3-total-cache';
    }

    public function get_required_capability() {
        return 'manage_options';
    }
}
