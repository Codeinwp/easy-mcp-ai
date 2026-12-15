<?php
namespace Easy_MCP_AI\Tools;

use Easy_MCP_AI\Approvals\Unapproved_Call;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\MCP\Server;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Code_Saving_Abilities {

    const ABILITIES = array(
        'wpcode/create-snippet'         => 'WPCode',
        'wpcode/update-snippet'         => 'WPCode',
        'wpcode/set-snippet-status'     => 'WPCode',
        'wpcode/update-headers-footers' => 'WPCode',
        'woody/upsert-snippet'          => 'Woody',
        'woody/set-snippet-state'       => 'Woody',
        'woody/restore-revision'        => 'Woody',
    );

    const LEAVES_CODE_OFF = array(
        'wpcode/create-snippet'     => array( array( 'active', false ) ),
        'wpcode/set-snippet-status' => array( array( 'active', false ) ),
        'woody/set-snippet-state'   => array( array( 'state', 'inactive' ) ),
        'woody/upsert-snippet'      => array( array( 'snippet_id', null ), array( 'dry_run', true ) ),
        'woody/restore-revision'    => array( array( 'dry_run', true ) ),
    );

    public static function runs_code( string $ability, array $arguments ): ?string {
        if ( ! isset( self::ABILITIES[ $ability ] ) ) {
            return null;
        }
        foreach ( self::LEAVES_CODE_OFF[ $ability ] ?? array() as list( $name, $off ) ) {
            if ( self::argument_is( $arguments, $name, $off ) ) {
                return null;
            }
        }
        return self::ABILITIES[ $ability ];
    }

    private static function argument_is( array $arguments, string $name, $value ): bool {
        if ( false === $value ) {
            return empty( $arguments[ $name ] );
        }
        if ( null === $value ) {
            return ! array_key_exists( $name, $arguments );
        }
        return array_key_exists( $name, $arguments ) && $arguments[ $name ] === $value;
    }

    public static function refuse_unapproved( Dynamic_Tool $tool, string $ability, array $arguments, array $input ): void {
        $plugin = self::runs_code( $ability, $input );
        if ( null === $plugin || 'redeem' === Server::current_call_approval_kind() ) {
            return;
        }
        throw Detailed_Runtime_Error::for_validation( sprintf( '%1$s is refused and nothing was changed: %2$s runs the code this call saves or switches on, and this call was not approved by a person. %3$s', $tool->get_name(), $plugin, Unapproved_Call::remedy( $tool, $arguments ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }
}
