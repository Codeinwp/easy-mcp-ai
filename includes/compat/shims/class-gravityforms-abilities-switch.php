<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Compat_Shim;
use Easy_MCP_AI\Compat\Gravityforms_Abilities;
use Easy_MCP_AI\Tools\Dynamic_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Gravityforms_Abilities_Switch extends Compat_Shim {

    public function id(): string {
        return 'gravityforms-abilities-switch';
    }

    public function applies_to( $tool ): bool {
        return $tool instanceof Dynamic_Tool && Gravityforms_Abilities::is_gravityforms_ability( $tool->get_ability() );
    }

    public function is_needed(): bool {
        return (int) get_current_user_id() > 0 && Gravityforms_Abilities::settled();
    }

    public function enter( array $arguments = array(), $tool = null ): \stdClass {
        $name = $tool instanceof Dynamic_Tool ? (string) $tool->get_ability() : '';
        return (object) array( 'answers' => Gravityforms_Abilities::answer_for( $name ) );
    }

    public function leave( $state = null ): void {
        if ( $state instanceof \stdClass && is_array( $state->answers ?? null ) ) {
            Gravityforms_Abilities::stop_answering( $state->answers );
        }
    }
}
