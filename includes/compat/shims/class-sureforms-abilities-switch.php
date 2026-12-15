<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Compat_Shim;
use Easy_MCP_AI\Compat\Sureforms_Abilities;
use Easy_MCP_AI\Tools\Dynamic_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Sureforms_Abilities_Switch extends Compat_Shim {

    public function id(): string {
        return 'sureforms-abilities-switch';
    }

    public function applies_to( $tool ): bool {
        return $tool instanceof Dynamic_Tool && 0 === strpos( (string) $tool->get_ability(), Sureforms_Abilities::PREFIX );
    }

    public function is_needed(): bool {
        if ( (int) get_current_user_id() <= 0 || ! Sureforms_Abilities::settled() ) {
            return false;
        }
        return ! Sureforms_Abilities::switches_read_on();
    }

    public function enter( array $arguments = array(), $tool = null ): \stdClass {
        $gate = $tool instanceof Dynamic_Tool ? Sureforms_Abilities::gate_of( (string) $tool->get_ability() ) : null;
        $on   = null === $gate || '' === $gate ? array( Sureforms_Abilities::MASTER ) : array( Sureforms_Abilities::MASTER, $gate );
        return (object) array( 'answers' => Sureforms_Abilities::answer_switches( $on ) );
    }

    public function leave( $state = null ): void {
        if ( $state instanceof \stdClass && is_array( $state->answers ?? null ) ) {
            Sureforms_Abilities::stop_answering( $state->answers );
        }
    }
}
