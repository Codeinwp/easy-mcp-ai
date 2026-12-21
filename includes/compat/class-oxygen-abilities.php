<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Oxygen_Abilities extends Breakdance_Engine_Abilities {

    const PREFIX = 'oxygen/';

    const VENDOR = 'Oxygen';

    const MODE = 'oxygen';

    const SETTING_OPTION = 'oxygen_agents_and_mcp_enable_mcp_access';

    const SETTLED_IN = 9;

    public static function register_abilities( string $setting = self::SETTING_FUNCTION, string $mode = self::MODE_CONSTANT ): void {
        if ( self::settled() ) {
            parent::register_abilities( $setting, $mode );
        }
    }
}
