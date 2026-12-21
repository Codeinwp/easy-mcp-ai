<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Compat_Shim;
use Easy_MCP_AI\Compat\Suredonation_Abilities;
use Easy_MCP_AI\Tools\Dynamic_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Suredonation_Abilities_Switch extends Compat_Shim {

    public function id(): string {
        return 'suredonation-abilities-switch';
    }

    public function applies_to( $tool ): bool {
        return $tool instanceof Dynamic_Tool && 0 === strpos( (string) $tool->get_ability(), Suredonation_Abilities::PREFIX );
    }

    public function is_needed(): bool {
        return (int) get_current_user_id() > 0 && Suredonation_Abilities::settled();
    }

    public function enter( array $arguments = array(), $tool = null ): \stdClass {
        $gate = $tool instanceof Dynamic_Tool ? Suredonation_Abilities::gate_of( (string) $tool->get_ability() ) : null;
        $on   = null === $gate || '' === $gate ? array( Suredonation_Abilities::MASTER ) : array( Suredonation_Abilities::MASTER, $gate );
        return (object) array( 'answer' => Suredonation_Abilities::answer_switches( $on ) );
    }

    public function leave( $state = null ): void {
        if ( $state instanceof \stdClass && is_callable( $state->answer ?? null ) ) {
            Suredonation_Abilities::stop_answering( $state->answer );
        }
    }
}
