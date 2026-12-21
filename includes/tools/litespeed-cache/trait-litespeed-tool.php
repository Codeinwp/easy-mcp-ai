<?php

namespace Easy_MCP_AI\Tools\LiteSpeed_Cache;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait LiteSpeed_Tool {

    public function get_category() {
        return 'litespeed-cache';
    }

    public function get_required_capability() {
        return 'manage_options';
    }
}
