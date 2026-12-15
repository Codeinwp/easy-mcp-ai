<?php
namespace Easy_MCP_AI\Tools;

use Easy_MCP_AI\Multilingual\Translation_Registry;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Site_Conditions {

    const VENDOR_BLOCKS = 'vendor_blocks';

    const TRANSLATIONS = 'translations';

    private static $none = false;

    public static function holds( string $condition ): bool {
        if ( self::$none ) {
            return false;
        }
        switch ( $condition ) {
            case self::VENDOR_BLOCKS:
                return defined( 'GENERATEBLOCKS_VERSION' ) || defined( 'UAGB_VER' );
            case self::TRANSLATIONS:
                return Translation_Registry::may_be_active();
            default:
                return true;
        }
    }

    public static function without( callable $callback ) {
        $before     = self::$none;
        self::$none = true;
        try {
            return $callback();
        } finally {
            self::$none = $before;
        }
    }
}
