<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Compat_Shim;
use Easy_MCP_AI\Compat\Surerank_Replies;
use Easy_MCP_AI\Tools\Dynamic_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Surerank_Keep_Standalone_Settings extends Compat_Shim {

    const ABILITIES = array( 'surerank/update-global-settings', 'surerank/update-sitemap-settings' );

    const FILTER = 'surerank_update_admin_settings_data';

    public function id(): string {
        return 'surerank-keep-standalone-settings';
    }

    public function applies_to( $tool ): bool {
        return $tool instanceof Dynamic_Tool && in_array( (string) $tool->get_ability(), self::ABILITIES, true );
    }

    public function is_needed(): bool {
        return Surerank_Replies::merges_standalone_settings();
    }

    public function enter( array $arguments = array(), $tool = null ): \stdClass {
        $keep = static function ( $data ) {
            return Surerank_Replies::keep_standalone_settings( $data );
        };
        add_filter( self::FILTER, $keep, PHP_INT_MIN );
        return (object) array( 'keep' => $keep );
    }

    public function leave( $state = null ): void {
        if ( $state instanceof \stdClass && ( $state->keep ?? null ) instanceof \Closure ) {
            remove_filter( self::FILTER, $state->keep, PHP_INT_MIN );
        }
    }
}
