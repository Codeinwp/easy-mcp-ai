<?php

namespace Easy_MCP_AI\Tools\UpdraftPlus;

use Easy_MCP_AI\Tools\Site_Health\Site_Health_Guard;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait UpdraftPlus_Tool {

    public function get_category() {
        return 'updraftplus';
    }

    public function get_required_capability() {
        return Site_Health_Guard::required_capability();
    }

    protected static function require_access(): void {
        Site_Health_Guard::require_network_admin_on_multisite( 'manage backups' );
        UpdraftPlus_Site::require_access();
    }
}
