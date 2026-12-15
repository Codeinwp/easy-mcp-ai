<?php
namespace Easy_MCP_AI\Approvals;

use Easy_MCP_AI\MCP\Server;
use Easy_MCP_AI\MCP\Tool_Status;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Unapproved_Call {

    public static function remedy( Base_Tool $tool, array $arguments ): string {
        $unattended = Server::current_call_unattended()
            ? sprintf( 'This API key is set to never pause for approval. An administrator can switch off Unattended for the key in %s.', Tool_Status::in_admin( \Easy_MCP_AI\Config::brand( Tool_Status::API_TOKENS_PATH ) ) )
            : '';
        $setting    = self::setting_remedy( $tool, $arguments );
        if ( '' === $setting ) {
            return '' !== $unattended
                ? $unattended
                : sprintf( 'This call could not pause for approval. Send %s as a call of its own, so a person can approve it.', $tool->get_name() );
        }
        return '' === $unattended ? $setting : $setting . ' ' . $unattended;
    }

    private static function setting_remedy( Base_Tool $tool, array $arguments ): string {
        $name   = $tool->get_name();
        $reason = Approval_Gate::skip_reason( $tool, $arguments );
        if ( null === $reason ) {
            return '';
        }
        if ( 'filter' === $reason ) {
            return 'Site code (the easy_mcp_ai_requires_approval filter) exempts this call from approval, so only a change to that code lets it pause.';
        }
        if ( Approval_Gate::settings_deployed() ) {
            return 'Which calls ask for approval is set in this site\'s configuration, where only the site owner can change it.';
        }
        if ( 'policy' === $reason ) {
            return sprintf( '%s does not ask for approval for this call.', $name );
        }
        $why = array(
            'explicit'   => sprintf( 'Require approval is switched off for %s', $name ),
            'disabled'   => 'Approvals are off on this site',
            'never'      => sprintf( '%s is on this site\'s list of tools that never ask for approval', $name ),
            'annotation' => sprintf( '%s asks for approval only when switched on', $name ),
        );
        return sprintf( '%1$s. An administrator can switch on Require approval for %2$s in %3$s.', $why[ $reason ], $name, Tool_Status::in_admin( Tool_Status::switch_path() ) );
    }
}
