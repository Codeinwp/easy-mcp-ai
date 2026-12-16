<?php

namespace Easy_MCP_AI\MCP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Fault_Report {

    const REDACTOR_WARM_UP = 'https://user:pass@example.test/?api_key=sk_live_0000000000000000&token=abc&session=abc Bearer abc.def.ghi';

    const MAX_MESSAGE = 300;

    const ADVICE = 'The change may have been stored before the error, so read the item again before calling again: do not send the same edit twice.';

    private static $writes = 0;

    private static $maskers = array();

    private static $fatal = null;

    private static $redactor_loaded = false;

    public static function enter( callable $mask ): void {
        if ( ! self::$redactor_loaded ) {
            \Easy_MCP_AI\Text_Redactor::redact( self::REDACTOR_WARM_UP );
            self::$redactor_loaded = true;
        }
        self::$maskers[] = $mask;
        if ( 0 === self::$writes ) {
            add_filter( 'wp_php_error_message', array( self::class, 'fatal_message' ), 10, 2 );
        }
        ++self::$writes;
    }

    public static function leave(): void {
        self::$writes = max( 0, self::$writes - 1 );
        array_pop( self::$maskers );
        if ( 0 === self::$writes ) {
            remove_filter( 'wp_php_error_message', array( self::class, 'fatal_message' ), 10 );
        }
    }

    public static function applies( \Throwable $e ): bool {
        return $e instanceof \Error || self::from_outside( $e->getFile() );
    }

    public static function origin( \Throwable $e ): ?\Throwable {
        for ( $failure = $e; null !== $failure; $failure = $failure->getPrevious() ) {
            if ( self::applies( $failure ) ) {
                return $failure;
            }
            if ( ! $failure instanceof Detailed_Tool_Error && ! $failure instanceof Detailed_Runtime_Error ) {
                return null;
            }
        }
        return null;
    }

    public static function cause( string $type, string $message, string $file, int $line ): string {
        $message = Server::sanitize_error_message( (string) \Easy_MCP_AI\Text_Redactor::redact( $message ), self::MAX_MESSAGE );
        $owner   = self::owner( $file );
        return sprintf( '%1$s: %2$s in %3$s:%4$d%5$s', $type, $message, self::relative( $file ), $line, '' === $owner ? '' : ' (' . $owner . ')' );
    }

    public static function cause_of( \Throwable $e, string $message ): string {
        return self::cause( 'PHP ' . get_class( $e ), $message, $e->getFile(), $e->getLine() );
    }

    private static function masked( string $message ): string {
        try {
            foreach ( self::$maskers as $mask ) {
                $message = (string) $mask( $message );
            }
            return $message;
        } catch ( \Throwable $e ) {
            return '(its message could not be shown)';
        }
    }

    public static function may_see_cause(): bool {
        return function_exists( 'current_user_can' ) && current_user_can( 'manage_options' );
    }

    public static function fatal_message( $message, $error = null ): string {
        if ( is_array( $error ) ) {
            self::$fatal = $error;
        }
        $message = (string) $message . '<p>' . esc_html( self::ADVICE ) . '</p>';
        if ( is_array( $error ) && isset( $error['message'], $error['file'], $error['line'] ) && self::may_see_cause() ) {
            $message .= '<p>' . esc_html( self::cause( 'PHP Fatal error', self::masked( (string) $error['message'] ), (string) $error['file'], (int) $error['line'] ) ) . '</p>';
        }
        return $message;
    }

    public static function last_fatal( ?array $error ): string {
        $error = self::$fatal ?? $error;
        if ( array() === self::$maskers || ! is_array( $error ) || ! in_array( (int) ( $error['type'] ?? 0 ), array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR ), true ) ) {
            return '';
        }
        return self::cause( 'PHP Fatal error', self::masked( (string) $error['message'] ), (string) $error['file'], (int) $error['line'] );
    }

    private static function from_outside( string $file ): bool {
        $file = wp_normalize_path( $file );
        foreach ( self::own_folders() as $folder ) {
            if ( 0 === strpos( $file, trailingslashit( wp_normalize_path( $folder ) ) ) ) {
                return false;
            }
        }
        return ! in_array( self::owner( $file ), array( '', 'WordPress' ), true );
    }

    private static function own_folders(): array {
        $folders = array();
        if ( defined( 'EASY_MCP_AI_PLUGIN_DIR' ) ) {
            $folders[] = (string) EASY_MCP_AI_PLUGIN_DIR;
        }
        if ( class_exists( '\\Easy_MCP_AI_Code_Tools\\Autoloader', false ) ) {
            $file = ( new \ReflectionClass( '\\Easy_MCP_AI_Code_Tools\\Autoloader' ) )->getFileName();
            if ( is_string( $file ) ) {
                $folders[] = dirname( $file, 3 );
            }
        }
        return $folders;
    }

    private static function owner( string $file ): string {
        $file  = self::unresolved( $file );
        $roots = array(
            'plugin'          => defined( 'WP_PLUGIN_DIR' ) ? WP_PLUGIN_DIR : '',
            'must-use plugin' => defined( 'WPMU_PLUGIN_DIR' ) ? WPMU_PLUGIN_DIR : '',
            'theme'           => function_exists( 'get_theme_root' ) ? get_theme_root() : '',
        );
        foreach ( $roots as $kind => $root ) {
            $root = '' === $root ? '' : trailingslashit( wp_normalize_path( $root ) );
            if ( '' !== $root && 0 === strpos( $file, $root ) ) {
                return $kind . ' ' . strtok( substr( $file, strlen( $root ) ), '/' );
            }
        }
        if ( defined( 'ABSPATH' ) && ( 0 === strpos( $file, wp_normalize_path( ABSPATH ) . 'wp-includes/' ) || 0 === strpos( $file, wp_normalize_path( ABSPATH ) . 'wp-admin/' ) ) ) {
            return 'WordPress';
        }
        return '';
    }

    private static function unresolved( string $file ): string {
        global $wp_plugin_paths;
        $file = wp_normalize_path( $file );
        if ( ! is_array( $wp_plugin_paths ) || array() === $wp_plugin_paths ) {
            return $file;
        }
        $paths = $wp_plugin_paths;
        arsort( $paths );
        foreach ( $paths as $dir => $realdir ) {
            $real = trailingslashit( wp_normalize_path( (string) $realdir ) );
            if ( '/' !== $real && 0 === strpos( $file, $real ) ) {
                return trailingslashit( wp_normalize_path( (string) $dir ) ) . substr( $file, strlen( $real ) );
            }
        }
        return $file;
    }

    private static function relative( string $file ): string {
        $file = self::unresolved( $file );
        $base = defined( 'ABSPATH' ) ? wp_normalize_path( ABSPATH ) : '';
        if ( '' !== $base && 0 === strpos( $file, $base ) ) {
            return substr( $file, strlen( $base ) );
        }
        return basename( $file );
    }
}
