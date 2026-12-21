<?php

namespace Easy_MCP_AI\Tools\Avada_Forms;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Avada_Forms_Tool {

    public function get_category() {
        return 'avada-forms';
    }

    public function get_required_capability() {
        return Avada_Forms_Store::capability();
    }

    protected function form_id_argument( array $arguments ): int {
        $this->validate_required( $arguments, array( 'form_id' ) );
        return $this->parse_required_id( $arguments['form_id'], 'form_id' );
    }

    protected static function field_list( array $entries ): array {
        return array_map(
            static function ( array $entry ): array {
                return array(
                    'position' => $entry['position'],
                    'type'     => $entry['type'],
                    'name'     => Avada_Forms_Store::address( $entry ),
                    'label'    => isset( $entry['item']['atts']['label'] ) ? (string) $entry['item']['atts']['label'] : '',
                );
            },
            $entries
        );
    }
}
