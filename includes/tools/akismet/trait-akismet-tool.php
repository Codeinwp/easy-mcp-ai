<?php

namespace Easy_MCP_AI\Tools\Akismet;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Akismet_Tool {

    public function get_category() {
        return 'akismet';
    }

    public function get_required_capability() {
        return 'moderate_comments';
    }

    protected static function require_akismet( array $methods ): void {
        if ( ! class_exists( '\\Akismet' ) ) {
            throw new \RuntimeException( 'Akismet is not active on this site. Install and activate the Akismet Anti-spam plugin.' );
        }
        if ( isset( $methods['Akismet_Admin'] ) && ! class_exists( '\\Akismet_Admin' ) && defined( 'AKISMET__PLUGIN_DIR' ) ) {
            $file = AKISMET__PLUGIN_DIR . 'class.akismet-admin.php';
            if ( is_readable( $file ) ) {
                require_once $file;
            }
        }
        foreach ( $methods as $class => $names ) {
            foreach ( $names as $name ) {
                if ( ! self::is_public_static( $class, $name ) ) {
                    throw new \RuntimeException( sprintf( 'This Akismet version (%1$s) has no public static %2$s::%3$s(), which this tool calls. It was measured on Akismet 5.7.2.', defined( 'AKISMET_VERSION' ) ? (string) AKISMET_VERSION : 'unknown', $class, $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
            }
        }
    }

    private static function is_public_static( string $class, string $name ): bool {
        if ( ! method_exists( $class, $name ) ) {
            return false;
        }
        $method = new \ReflectionMethod( $class, $name );
        return $method->isPublic() && $method->isStatic();
    }
}
