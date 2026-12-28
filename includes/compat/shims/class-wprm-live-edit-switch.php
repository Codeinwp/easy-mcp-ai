<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Compat_Shim;
use Easy_MCP_AI\Compat\Wprm_Abilities;
use Easy_MCP_AI\Compat\Wprm_Replies;
use Easy_MCP_AI\Tools\Dynamic_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Wprm_Live_Edit_Switch extends Compat_Shim {

    public function id(): string {
        return 'wprm-live-edit-switch';
    }

    public function applies_to( $tool ): bool {
        return $tool instanceof Dynamic_Tool && in_array( (string) $tool->get_ability(), Wprm_Replies::EDITS, true );
    }

    public function is_needed(): bool {
        return (int) get_current_user_id() > 0
            && Wprm_Abilities::settled()
            && Wprm_Abilities::can_answer()
            && ! Wprm_Abilities::live_edit_reads_on();
    }

    public function enter( array $arguments = array(), $tool = null ): \stdClass {
        return (object) array( 'answer' => Wprm_Abilities::answer() );
    }

    public function leave( $state = null ): void {
        if ( $state instanceof \stdClass && ( $state->answer ?? null ) instanceof \Closure ) {
            Wprm_Abilities::remove_answer( $state->answer );
        }
    }
}
