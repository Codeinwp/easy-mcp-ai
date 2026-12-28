<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Compat_Shim;
use Easy_MCP_AI\Compat\Surerank_Abilities;
use Easy_MCP_AI\Tools\Dynamic_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Surerank_Abilities_Switch extends Compat_Shim {

    public function id(): string {
        return 'surerank-abilities-switch';
    }

    public function applies_to( $tool ): bool {
        return $tool instanceof Dynamic_Tool && 0 === strpos( (string) $tool->get_ability(), Surerank_Abilities::PREFIX );
    }

    public function is_needed(): bool {
        if ( (int) get_current_user_id() <= 0 || ! Surerank_Abilities::settled() ) {
            return false;
        }
        return ! Surerank_Abilities::switch_reads_on();
    }

    public function enter( array $arguments = array(), $tool = null ): \stdClass {
        return (object) array( 'answer' => Surerank_Abilities::answer() );
    }

    public function leave( $state = null ): void {
        if ( $state instanceof \stdClass && ( $state->answer ?? null ) instanceof \Closure ) {
            Surerank_Abilities::remove_answer( $state->answer );
        }
    }
}
