<?php
namespace Easy_MCP_AI\Tools;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\MCP\Refusal_Text;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Ability_Request_Error extends Detailed_Runtime_Error {

    const FORMAT = 'The ability %1$s did not run: %2$s Correct the arguments this names and call the tool again. Nothing was changed.';

    const DETAILS = 'The ability\'s whole reason: %s';

    public static function for_reason( string $slug, string $reason ): self {
        $reason = trim( $reason );
        if ( '' !== $reason ) {
            $reason = Refusal_Text::scrubbed( $reason );
        }
        if ( 1 !== preg_match( '/[.!?]\z/', $reason ) ) {
            $reason .= '.';
        }
        $whole = sprintf( self::FORMAT, $slug, $reason );
        if ( Refusal_Text::fits( $whole ) ) {
            return new self( $whole );
        }
        $short = Refusal_Text::fit( self::FORMAT, array( $slug, $reason ), 1 );
        if ( ! Refusal_Text::fits( $short ) ) {
            $short = Refusal_Text::fit( self::FORMAT, array( $slug, '…' ), 0 );
        }
        return new self( $short, sprintf( self::DETAILS, $reason ) );
    }

    public function is_validation(): bool {
        return true;
    }
}
