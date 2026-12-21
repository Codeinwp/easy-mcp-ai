<?php
namespace Easy_MCP_AI\Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Lifecycle_Guard {

    protected function load_plugin_admin_functions() {
        if ( ! function_exists( 'activate_plugin' ) || ! function_exists( 'is_plugin_active_for_network' ) || ! function_exists( 'validate_plugin' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
    }

    protected function load_upgrader() {
        if ( ! function_exists( 'request_filesystem_credentials' ) || ! function_exists( 'show_message' ) ) {
            require_once ABSPATH . 'wp-admin/includes/admin.php';
        }
        if ( ! class_exists( 'Plugin_Upgrader', false ) || ! class_exists( 'Theme_Upgrader', false ) || ! class_exists( 'WP_Ajax_Upgrader_Skin', false ) ) {
            require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        }
    }

    protected function parse_plugin_argument( array $arguments ) {
        $raw = isset( $arguments['plugin'] ) ? $arguments['plugin'] : '';
        if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
            throw new \InvalidArgumentException( 'Missing required parameters: plugin' );
        }
        $plugin = plugin_basename( trim( $raw ) );
        if ( '' === $plugin || 0 !== validate_file( $plugin ) || '.php' !== substr( $plugin, -4 ) ) {
            throw new \InvalidArgumentException(
                sprintf( 'Invalid plugin "%s". Pass the plugin file relative to the plugins directory, e.g. "hello-dolly/hello.php", as returned in the `plugin` field of wp_list_plugins.', $raw ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
        return $plugin;
    }

    protected function parse_network_wide( array $arguments ) {
        return isset( $arguments['network_wide'] ) && rest_sanitize_boolean( $arguments['network_wide'] );
    }

    protected function is_own_plugin( $plugin ) {
        $own = defined( 'EASY_MCP_AI_PLUGIN_BASENAME' ) ? (string) EASY_MCP_AI_PLUGIN_BASENAME : '';
        return '' !== $own && $plugin === $own;
    }

    protected function assert_network_wide_allowed() {
        if ( ! is_multisite() ) {
            throw new \RuntimeException( 'network_wide is only available on a multisite network. On a single site, omit it (or pass false).' );
        }
        if ( ! is_super_admin() || ! current_user_can( 'manage_network_plugins' ) ) {
            throw new \RuntimeException( 'Sorry, network-wide plugin changes require a super admin with the manage_network_plugins capability.' );
        }
    }

    protected function assert_network_update_allowed( $network_cap ) {
        if ( is_multisite() && ( ! is_super_admin() || ! current_user_can( $network_cap ) ) ) {
            throw new \RuntimeException(
                sprintf( 'Sorry, on a multisite network updates require a super admin with the %s capability.', $network_cap ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
    }

    protected function assert_file_mods_allowed( $what ) {
        if ( ! wp_is_file_mod_allowed( 'capability_update_core' ) ) {
            throw new \RuntimeException(
                sprintf( 'File modifications are disabled on this site (DISALLOW_FILE_MODS is set in wp-config.php, or a file_mod_allowed filter refuses them), so %s cannot be updated over MCP or in wp-admin.', $what ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
    }

    protected function assert_filesystem_available( string $context ) {
        if ( 'direct' === Filesystem_State::method( $context ) ) {
            return;
        }
        if ( ! Filesystem_State::stored_credentials( $context ) ) {
            throw new \RuntimeException( 'Filesystem credentials required: WordPress cannot write here directly and no FTP/SSH credentials are stored (FTP_HOST, FTP_USER, FTP_PASS in wp-config.php). wp-admin would prompt; MCP cannot.' );
        }
    }

    protected function raise_time_limit() {
        if ( function_exists( 'set_time_limit' ) ) {
            @set_time_limit( 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, Squiz.PHP.DiscouragedFunctions.Discouraged -- may be disabled by the host; a failure only leaves the default limit.
        }
    }

    protected function interpret_upgrade_result( $result, \WP_Ajax_Upgrader_Skin $skin, $upgrader, $key, $failed ) {
        if ( is_wp_error( $skin->result ) ) {
            throw $this->upgrader_failure( $this->upgrader_error_text( $skin->result ), $skin->result, $skin );
        }
        if ( $skin->get_errors()->has_errors() ) {
            throw $this->upgrader_failure( $this->safe_message( (string) $skin->get_error_messages() ), $skin->get_errors(), $skin );
        }
        if ( is_array( $result ) && ! empty( $result[ $key ] ) ) {
            if ( true === $result[ $key ] ) {
                $up_to_date = isset( $upgrader->strings['up_to_date'] ) ? $upgrader->strings['up_to_date'] : 'Already up to date.';
                throw new \RuntimeException( $up_to_date ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return $result[ $key ];
        }
        if ( false === $result ) {
            throw $this->upgrader_failure( $this->safe_message( $this->filesystem_error_message() ), $this->filesystem_error(), $skin );
        }
        throw $this->upgrader_failure( $failed, null, $skin );
    }

    protected function safe_message( string $text ): string {
        return $this->relative_paths( $this->redact_urls( $text ) );
    }

    protected function relative_paths( string $text ): string {
        global $wp_theme_directories, $wp_filesystem;
        $content = defined( 'WP_CONTENT_DIR' ) ? (string) WP_CONTENT_DIR : '';
        $outer   = array( 'wp-content/' => array( $content ) );
        $named   = array(
            'plugins/'    => array( defined( 'WP_PLUGIN_DIR' ) ? (string) WP_PLUGIN_DIR : '' ),
            'mu-plugins/' => array( defined( 'WPMU_PLUGIN_DIR' ) ? (string) WPMU_PLUGIN_DIR : '' ),
            'themes/'     => is_array( $wp_theme_directories ) ? array_values( array_filter( $wp_theme_directories, 'is_string' ) ) : array(),
        );
        foreach ( $named as $as => $dirs ) {
            $outer[ $as ] = self::folders_outside( $dirs, $content );
        }
        $outer['[temp]/'] = array( function_exists( 'get_temp_dir' ) ? (string) get_temp_dir() : '' );
        return self::paths_relative_to(
            $text,
            (string) ABSPATH,
            $outer,
            self::remote_folders( (string) ABSPATH, $outer, self::filesystem_folders( $wp_filesystem ) )
        );
    }

    protected static function folders_outside( array $dirs, string $content ): array {
        $content = rtrim( str_replace( '\\', '/', $content ), '/' ) . '/';
        $kept    = array();
        foreach ( $dirs as $dir ) {
            $slashed = rtrim( str_replace( '\\', '/', $dir ), '/' ) . '/';
            if ( '/' === $content || 0 !== strpos( $slashed, $content ) ) {
                $kept[] = $dir;
            }
        }
        return $kept;
    }

    protected static function filesystem_folders( $filesystem ): array {
        if ( ! is_object( $filesystem ) || ! isset( $filesystem->method ) || 'direct' === $filesystem->method ) {
            return array();
        }
        $folders = array();
        foreach ( array(
            'FTP_BASE'        => 'ABSPATH',
            'FTP_CONTENT_DIR' => 'WP_CONTENT_DIR',
            'FTP_PLUGIN_DIR'  => 'WP_PLUGIN_DIR',
        ) as $remote => $local ) {
            if ( defined( $remote ) && defined( $local ) ) {
                $folders[ (string) constant( $remote ) ] = (string) constant( $local );
            }
        }
        if ( isset( $filesystem->cache ) && is_array( $filesystem->cache ) ) {
            foreach ( $filesystem->cache as $local => $remote ) {
                if ( is_string( $remote ) ) {
                    $folders[ $remote ] = (string) $local;
                }
            }
        }
        return $folders;
    }

    protected static function remote_folders( string $root, array $outer, array $remotes ): array {
        $slashed = static function ( string $dir ): string {
            return rtrim( str_replace( '\\', '/', $dir ), '/' ) . '/';
        };
        $named = array();
        $known = array( $root );
        foreach ( $outer as $dirs ) {
            $known = array_merge( $known, (array) $dirs );
        }
        foreach ( $remotes as $remote => $local ) {
            $remote = $slashed( (string) $remote );
            $local  = $slashed( $local );
            $names  = array();
            $locals = self::on_their_drives( $local, $known );
            foreach ( $locals as $candidate ) {
                $as = self::paths_relative_to( $candidate, $root, $outer );
                if ( $as !== $candidate ) {
                    $names[ $as ] = true;
                }
            }
            if ( in_array( $remote, $locals, true ) || array() === $names ) {
                continue;
            }
            $named[ 1 === count( $names ) ? (string) key( $names ) : 'ftp/' ][] = $remote;
        }
        return $named;
    }

    protected static function on_their_drives( string $local, array $known ): array {
        $drives = array();
        foreach ( $known as $dir ) {
            $dir = rtrim( str_replace( '\\', '/', (string) $dir ), '/' ) . '/';
            if ( 1 === preg_match( '#^([A-Za-z]:)(/.*)$#', $dir, $match ) && 0 === strpos( $local, $match[2] ) ) {
                $drives[ strtoupper( $match[1] ) ] = $match[1] . $local;
            }
        }
        return array() === $drives ? array( $local ) : array_values( $drives );
    }

    protected static function paths_relative_to( string $text, string $root, array $outer, array $remote = array() ): string {
        $slashed = static function ( string $dir ): string {
            return rtrim( str_replace( '\\', '/', $dir ), '/' ) . '/';
        };
        $root    = $slashed( $root );
        $folders = array( $root => '' );
        $remote_dirs = array();
        foreach ( array( $outer, $remote ) as $i => $named ) {
            foreach ( $named as $as => $dirs ) {
                foreach ( (array) $dirs as $dir ) {
                    $dir = $slashed( (string) $dir );
                    if ( 0 !== strpos( $dir, $root ) && ! isset( $folders[ $dir ] ) ) {
                        $folders[ $dir ] = (string) $as;
                        if ( 1 === $i ) {
                            $remote_dirs[ $dir ] = true;
                        }
                    }
                }
            }
        }
        unset( $folders['/'] );
        uksort(
            $folders,
            static function ( string $a, string $b ): int {
                return strlen( $b ) - strlen( $a );
            }
        );
        foreach ( $folders as $dir => $as ) {
            if ( '[temp]/' === $as ) {
                $start = '(?<![^\s"\'`])';
            } elseif ( isset( $remote_dirs[ $dir ] ) ) {
                $start = '(?<![A-Za-z0-9_~:)\\]}\\\\/-])';
            } else {
                $text = str_replace( array( $dir, str_replace( '/', '\\', $dir ) ), $as, $text );
                continue;
            }
            $parts = array_map(
                static function ( string $part ): string {
                    return preg_quote( $part, '#' );
                },
                explode( '/', rtrim( $dir, '/' ) )
            );
            $text = preg_replace_callback(
                '#' . $start . implode( '[\\\\/]', $parts ) . '[\\\\/]#',
                static function () use ( $as ): string {
                    return $as;
                },
                $text
            );
            if ( null === $text ) {
                return '[message withheld: it could not be checked for server paths]';
            }
        }
        return $text;
    }

    private function filesystem_error_message() {
        $error = $this->filesystem_error();
        return null === $error ? 'Unable to connect to the filesystem. Please confirm your credentials.' : $error->get_error_message();
    }

    protected function filesystem_error(): ?\WP_Error {
        global $wp_filesystem;
        if ( is_object( $wp_filesystem ) && isset( $wp_filesystem->errors ) && is_wp_error( $wp_filesystem->errors ) && $wp_filesystem->errors->has_errors() ) {
            return $wp_filesystem->errors;
        }
        return null;
    }

    protected function redact_urls( $text ) {
        $redacted = \Easy_MCP_AI\Ascii::replace_callback(
            '~(?:(?<![a-z0-9_])([a-z][a-z0-9+.\-]*):)?//(?:[^\s/?#<>"\']*@)?([a-z0-9](?:[a-z0-9.\-]*[a-z0-9])?|\[[0-9a-f:.]+\])(:\d+)?(?:(?!&\#\d+;)[^\s<>"\'])*~',
            function ( $m ) {
                $scheme = '' !== $m[1] ? \Easy_MCP_AI\Ascii::lower( $m[1] ) . ':' : '';
                $port   = isset( $m[3] ) ? $m[3] : '';
                return $scheme . '//' . $m[2] . $port . '/[redacted]';
            },
            (string) $text
        );
        return null === $redacted ? '[message withheld: it could not be checked for credentials]' : $redacted;
    }

    protected function upgrade_messages( \WP_Ajax_Upgrader_Skin $skin ) {
        $messages = method_exists( $skin, 'get_upgrade_messages' ) ? (array) $skin->get_upgrade_messages() : array();
        $out      = array();
        foreach ( array_slice( $messages, -20 ) as $message ) {
            $line = trim( $this->safe_message( wp_strip_all_tags( (string) $message ) ) );
            if ( '' === $line ) {
                continue;
            }
            $out[] = strlen( $line ) > 300 ? substr( $line, 0, 297 ) . '...' : $line;
        }
        return $out;
    }

    protected function upgrader_error_text( \WP_Error $error ): string {
        $text = wp_strip_all_tags( (string) $error->get_error_message() );
        $data = $error->get_error_data();
        if ( is_string( $data ) && '' !== trim( $data ) ) {
            $text .= ' ' . wp_strip_all_tags( $data );
        }
        $text = trim( $this->safe_message( $text ) );
        return '' === $text ? 'WordPress refused the operation without giving a reason.' : $text;
    }

    protected function upgrader_failure( string $message, ?\WP_Error $error, \WP_Ajax_Upgrader_Skin $skin ): \Easy_MCP_AI\MCP\Detailed_Runtime_Error {
        $line  = \Easy_MCP_AI\MCP\Detailed_Runtime_Error::fitted( $message );
        $whole = $line->get_details();
        $fixed = array();
        if ( null !== $error && $error->has_errors() ) {
            $fixed[] = sprintf( 'WordPress error code: %s.', implode( ', ', $error->get_error_codes() ) );
            $fixed[] = $this->copy_failure_note( $error );
        }
        $fixed = array_values( array_filter( $fixed, 'strlen' ) );
        $limit = \Easy_MCP_AI\MCP\Detailed_Tool_Error::MAX_DETAILS;
        $room  = $limit - \Easy_MCP_AI\MCP\Refusal_Text::length( implode( "\n", $fixed ) ) - 2;
        $log   = $this->upgrader_log_tail( $skin, $room - min( \Easy_MCP_AI\MCP\Refusal_Text::length( $whole ), intdiv( $room, 2 ) ) );
        $rest  = implode( "\n", array_filter( array_merge( $fixed, array( $log ) ), 'strlen' ) );
        if ( '' === $whole ) {
            return new \Easy_MCP_AI\MCP\Detailed_Runtime_Error( $line->getMessage(), $rest );
        }
        $format = '' === $rest ? '%s' : '%s' . "\n" . str_replace( '%', '%%', $rest );
        return new \Easy_MCP_AI\MCP\Detailed_Runtime_Error( $line->getMessage(), \Easy_MCP_AI\MCP\Refusal_Text::fit( $format, array( $whole ), 0, $limit ) );
    }

    private function copy_failure_note( \WP_Error $error ): string {
        $files = array();
        foreach ( $error->get_error_codes() as $code ) {
            $data = $error->get_error_data( $code );
            if ( 0 === strpos( (string) $code, 'copy_failed' ) && is_string( $data ) && '' !== trim( $data ) ) {
                $files[] = trim( $this->safe_message( wp_strip_all_tags( $data ) ) );
            }
        }
        if ( array() === $files ) {
            return '';
        }
        $note = sprintf( 'WordPress could not copy %s.', implode( ', ', $files ) );
        foreach ( $files as $file ) {
            if ( '.php' === substr( \Easy_MCP_AI\Ascii::lower( $file ), -4 ) ) {
                return $note . ' Some managed hosts refuse PHP file writes from requests that do not come from a signed-in wp-admin page. On such a host another call here will fail the same way: run it from wp-admin, or with the host\'s own tools, instead of retrying. File permissions or a full disk give the same error.';
            }
        }
        return $note;
    }

    private function upgrader_log_tail( \WP_Ajax_Upgrader_Skin $skin, int $budget ): string {
        $title = 'Upgrader log, last lines:';
        $used  = strlen( $title );
        $kept  = array();
        foreach ( array_reverse( array_slice( $this->upgrade_messages( $skin ), -10 ) ) as $line ) {
            $used += \Easy_MCP_AI\MCP\Refusal_Text::length( "\n- " . $line );
            if ( $used > $budget ) {
                break;
            }
            array_unshift( $kept, $line );
        }
        return array() === $kept ? '' : $title . "\n- " . implode( "\n- ", $kept );
    }

    protected function update_field( $entry, $field ) {
        if ( is_object( $entry ) && isset( $entry->$field ) ) {
            return $entry->$field;
        }
        if ( is_array( $entry ) && isset( $entry[ $field ] ) ) {
            return $entry[ $field ];
        }
        return null;
    }

    protected function update_response( $transient ): array {
        return ( is_object( $transient ) && isset( $transient->response ) && is_array( $transient->response ) ) ? $transient->response : array();
    }

    protected function is_active_in_scope( string $plugin, bool $network_wide ): bool {
        return $network_wide ? is_plugin_active_for_network( $plugin ) : is_plugin_active( $plugin );
    }
}
