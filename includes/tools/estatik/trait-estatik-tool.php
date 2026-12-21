<?php

namespace Easy_MCP_AI\Tools\Estatik;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Estatik_Tool {

    public function get_category() {
        return 'estatik';
    }

    public function get_required_capability() {
        return 'edit_es_properties';
    }

    protected function estatik_annotations( string $kind ): array {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => 'read' === $kind,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }
}
