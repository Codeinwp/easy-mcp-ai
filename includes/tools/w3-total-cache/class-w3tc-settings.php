<?php

namespace Easy_MCP_AI\Tools\W3_Total_Cache;

use Easy_MCP_AI\Cache\Cache_Purger;
use Easy_MCP_AI\Cache\Layer_Result;
use Easy_MCP_AI\Cache\Purge_Request;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class W3TC_Settings {

    const TESTED_VERSION = '2.11.1';

    const CACHE_LAYER = 'w3-total-cache';

    const PURGE_BUDGET = 10;

    const SECTIONS = array(
        'general'       => array(
            'pgcache.enabled'      => 'switch',
            'pgcache.engine'       => 'page_engine',
            'minify.enabled'       => 'switch',
            'minify.auto'          => 'switch',
            'dbcache.enabled'      => 'switch',
            'dbcache.engine'       => 'engine',
            'objectcache.enabled'  => 'switch',
            'objectcache.engine'   => 'engine',
            'browsercache.enabled' => 'switch',
        ),
        'browser_cache' => array(
            'browsercache.no404wp'             => 'switch',
            'browsercache.rewrite'             => 'switch',
            'browsercache.cssjs.last_modified' => 'switch',
            'browsercache.cssjs.expires'       => 'switch',
            'browsercache.cssjs.lifetime'      => 'number',
            'browsercache.cssjs.cache.control' => 'switch',
            'browsercache.cssjs.cache.policy'  => 'policy',
            'browsercache.cssjs.etag'          => 'switch',
            'browsercache.cssjs.w3tc'          => 'switch',
            'browsercache.cssjs.compression'   => 'switch',
            'browsercache.cssjs.brotli'        => 'switch',
            'browsercache.cssjs.replace'       => 'switch',
            'browsercache.cssjs.querystring'   => 'switch',
            'browsercache.cssjs.nocookies'     => 'switch',
            'browsercache.html.last_modified'  => 'switch',
            'browsercache.html.expires'        => 'switch',
            'browsercache.html.lifetime'       => 'number',
            'browsercache.html.cache.control'  => 'switch',
            'browsercache.html.cache.policy'   => 'html_policy',
            'browsercache.html.etag'           => 'switch',
            'browsercache.html.w3tc'           => 'switch',
            'browsercache.html.compression'    => 'switch',
            'browsercache.html.brotli'         => 'switch',
            'browsercache.other.last_modified' => 'switch',
            'browsercache.other.expires'       => 'switch',
            'browsercache.other.lifetime'      => 'number',
            'browsercache.other.cache.control' => 'switch',
            'browsercache.other.cache.policy'  => 'policy',
            'browsercache.other.etag'          => 'switch',
            'browsercache.other.w3tc'          => 'switch',
            'browsercache.other.compression'   => 'switch',
            'browsercache.other.brotli'        => 'switch',
            'browsercache.other.replace'       => 'switch',
            'browsercache.other.querystring'   => 'switch',
            'browsercache.other.nocookies'     => 'switch',
        ),
    );

    const CHOICES = array(
        'page_engine' => array(
            'file'            => 'Disk: Basic',
            'file_generic'    => 'Disk: Enhanced',
            'apc'             => 'Opcode: Alternative PHP Cache (APC / APCu)',
            'eaccelerator'    => 'Opcode: eAccelerator',
            'xcache'          => 'Opcode: XCache',
            'wincache'        => 'Opcode: WinCache',
            'memcached'       => 'Memcached',
            'nginx_memcached' => 'Nginx + Memcached',
            'redis'           => 'Redis',
        ),
        'engine'      => array(
            'file'         => 'Disk',
            'apc'          => 'Opcode: Alternative PHP Cache (APC / APCu)',
            'eaccelerator' => 'Opcode: eAccelerator',
            'xcache'       => 'Opcode: XCache',
            'wincache'     => 'Opcode: WinCache',
            'memcached'    => 'Memcached',
            'redis'        => 'Redis',
        ),
        'policy'      => array(
            'cache'                    => 'cache ("public")',
            'cache_public_maxage'      => 'cache with max-age ("public, max-age=EXPIRES_SECONDS")',
            'cache_validation'         => 'cache with validation ("public, must-revalidate, proxy-revalidate")',
            'cache_maxage'             => 'cache with max-age and validation ("max-age=EXPIRES_SECONDS, public, must-revalidate, proxy-revalidate")',
            'cache_noproxy'            => 'cache without proxy ("private, must-revalidate")',
            'no_cache'                 => 'don\'t cache ("private, no-cache")',
            'no_store'                 => 'don\'t store ("no-store")',
            'cache_immutable'          => 'cache immutable ("public, max-age=EXPIRES_SECONDS, immutable")',
            'cache_immutable_nomaxage' => 'cache immutable no max-age ("public, immutable")',
        ),
    );

    const INSTALL_CHECKS = array(
        'apc'          => 'apc',
        'eaccelerator' => 'eaccelerator',
        'xcache'       => 'xcache',
        'wincache'     => 'wincache',
    );

    const FILTERED = array( 'objectcache.enabled' );

    const MODULES = array( 'pgcache', 'dbcache', 'objectcache' );

    const SERVER_ENGINES = array( 'memcached', 'nginx_memcached', 'redis' );

    const NGINX_EXPIRES_POLICIES = array( 'cache_public_maxage', 'cache_maxage' );

    const LABEL_CLASSES = array( 'W3TC\\Generic_ConfigLabels', 'W3TC\\PgCache_ConfigLabels', 'W3TC\\Minify_ConfigLabels', 'W3TC\\DbCache_ConfigLabels', 'W3TC\\ObjectCache_ConfigLabels', 'W3TC\\BrowserCache_ConfigLabels' );

    const NOTES = array(
        'empty_static_files_cache' => 'common.show_note.flush_statics_needed',
        'empty_page_cache'         => 'common.show_note.flush_posts_needed',
        'reload_nginx'             => 'common.show_note.nginx_restart_required',
    );

    public static function unavailable(): ?string {
        if ( ! defined( 'W3TC' ) || ! class_exists( 'W3TC\\Config' ) || ! class_exists( 'W3TC\\Dispatcher' ) ) {
            return 'W3 Total Cache is not active on this site. Nothing was changed.';
        }
        foreach ( array( array( 'W3TC\\Util_Admin', 'config_save' ), array( 'W3TC\\Root_Environment', 'fix_in_wpadmin' ), array( 'W3TC\\Config', 'getf' ), array( 'W3TC\\Config', 'is_preview' ), array( 'W3TC\\Config', 'load' ), array( 'W3TC\\Util_Installed', 'apc' ), array( 'W3TC\\Util_Environment', 'is_nginx' ), array( 'W3TC\\Util_Rule', 'can_check_rules' ) ) as $method ) {
            if ( ! method_exists( $method[0], $method[1] ) ) {
                return sprintf( 'This W3 Total Cache release has no %s::%s(), which these tools call (read from %s). Nothing was changed.', $method[0], $method[1], self::TESTED_VERSION );
            }
        }
        if ( is_multisite() ) {
            return 'W3 Total Cache on a network keeps its settings for every site in the network admin, which these tools do not change yet. Use W3 Total Cache\'s Network Admin › Performance screens. Nothing was changed.';
        }
        if ( \W3TC\Dispatcher::config()->is_preview() ) {
            return 'W3 Total Cache\'s preview mode is on for this request, so a change would go to the preview settings, not the site\'s. Nothing was changed.';
        }
        return null;
    }

    public static function require_available(): void {
        $reason = self::unavailable();
        if ( null !== $reason ) {
            throw new \RuntimeException( $reason ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $capability = apply_filters( 'w3tc_capability_config_save', 'manage_options' );
        if ( ! current_user_can( 'manage_options' ) || ! is_string( $capability ) || empty( $capability ) || ! current_user_can( $capability ) ) {
            throw new \RuntimeException( 'W3 Total Cache lets only users who may save its settings see them, and this user may not. Nothing was changed.' );
        }
    }

    public static function section_of( string $key ): ?string {
        foreach ( self::SECTIONS as $section => $keys ) {
            if ( isset( $keys[ $key ] ) ) {
                return $section;
            }
        }
        return null;
    }

    public static function read( array $sections = array() ): array {
        $config = \W3TC\Dispatcher::config();
        $labels = self::labels();
        $reply  = array(
            'version'        => defined( 'W3TC_VERSION' ) ? (string) W3TC_VERSION : '',
            'tested_version' => self::TESTED_VERSION,
            'pro'            => self::is_pro(),
            'server'         => self::server(),
            'rules_file'     => self::rules_file(),
            'rules_writable' => self::rules_writable(),
            'pending'        => self::pending(),
            'sections'       => array(),
        );
        foreach ( self::SECTIONS as $section => $keys ) {
            if ( array() !== $sections && ! in_array( $section, $sections, true ) ) {
                continue;
            }
            $reply['sections'][ $section ] = array();
            foreach ( $keys as $key => $kind ) {
                $reply['sections'][ $section ][] = self::describe( $config, $key, $kind, $labels );
            }
        }
        return $reply;
    }

    public static function plan( array $settings ): array {
        $config  = \W3TC\Dispatcher::config();
        $refused = array();
        $plan    = array(
            'changes'   => array(),
            'before'    => array(),
            'unchanged' => array(),
        );
        foreach ( $settings as $key => $value ) {
            $key    = (string) $key;
            $reason = self::refusal( $key, $value );
            if ( null !== $reason ) {
                $refused[] = $reason;
                continue;
            }
            $before = self::stored( $config, $key );
            if ( $before === $value ) {
                $plan['unchanged'][] = $key;
                continue;
            }
            $plan['changes'][ $key ] = $value;
            $plan['before'][ $key ]  = $before;
        }
        $refused = array_merge( $refused, self::conflicts( $config, $plan['changes'] ) );
        if ( array() !== $refused ) {
            throw new \InvalidArgumentException( implode( ' ', $refused ) . ' Nothing was changed.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $plan;
    }

    public static function write( array $changes ): array {
        $current         = \W3TC\Dispatcher::config();
        $disk_object_dir = $current->get_boolean( 'objectcache.enabled' ) && 'file' === $current->get_string( 'objectcache.engine' );
        $new             = new \W3TC\Config();
        foreach ( $changes as $key => $value ) {
            $new->set( $key, $value );
        }
        $saving = false;
        $mark   = static function ( $config ) use ( $new, &$saving ): void {
            $saving = $saving || $config === $new;
        };
        add_action( 'w3tc_config_save', $mark, PHP_INT_MAX );
        $failures = array();
        $error    = null;
        try {
            \W3TC\Util_Admin::config_save( $current, $new );
        } catch ( \Exception $e ) {
            $error = $e;
        } finally {
            remove_action( 'w3tc_config_save', $mark, PHP_INT_MAX );
        }
        if ( null !== $error ) {
            if ( ! $saving || count( self::missed( $changes ) ) === count( $changes ) ) {
                throw new \RuntimeException( sprintf( 'W3 Total Cache could not save its settings: %s Nothing was changed.', self::plain( $error->getMessage() ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $failures[] = $error;
        }
        $current->load();
        try {
            \W3TC\Dispatcher::component( 'Root_Environment' )->fix_in_wpadmin( $current, true );
        } catch ( \Exception $e ) {
            $failures[] = $e;
        }
        $stored = new \W3TC\Config();
        if ( $disk_object_dir && ( ! $stored->get_boolean( 'objectcache.enabled' ) || 'file' !== $stored->get_string( 'objectcache.engine' ) ) ) {
            \W3TC\Util_File::rmdir( \W3TC\Util_Environment::cache_blog_dir( 'object' ) );
        }
        $missed = self::missed( $changes );
        if ( array() !== $missed && null === $error ) {
            throw new \RuntimeException( sprintf( 'W3 Total Cache did not store %s.', implode( ', ', $missed ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( array() !== $missed ) {
            throw new \RuntimeException( sprintf( 'W3 Total Cache could not save its settings: %s It stored %s and not %s.', self::plain( $error->getMessage() ), implode( ', ', array_diff( array_keys( $changes ), $missed ) ), implode( ', ', $missed ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'applied'      => array() === $failures,
            'manual_steps' => self::manual_steps( $failures ),
        );
    }

    public static function follow_up( array $keys, ?Cache_Purger $purger = null ): array {
        $statics = \W3TC\Dispatcher::config()->get_boolean( 'browsercache.enabled' ) && array() !== array_filter(
            $keys,
            static function ( string $key ): bool {
                return 0 === strpos( $key, 'browsercache.' );
            }
        );
        $flush   = \W3TC\Dispatcher::component( 'CacheFlush' );
        if ( $statics && is_object( $flush ) && method_exists( $flush, 'browsercache_flush' ) ) {
            $flush->browsercache_flush();
        }
        $layer = self::purge( $purger );
        if ( in_array( $layer['status'] ?? '', Layer_Result::CHANGED, true ) ) {
            $notes = \W3TC\Dispatcher::config_state_note();
            if ( $statics ) {
                $notes->set( self::NOTES['empty_static_files_cache'], false );
            }
            $notes->set( self::NOTES['empty_page_cache'], false );
        }
        return $layer;
    }

    public static function pending(): array {
        $notes   = \W3TC\Dispatcher::config_state_note();
        $state   = \W3TC\Dispatcher::config_state();
        $pending = array();
        foreach ( self::NOTES as $name => $note ) {
            $on = 'reload_nginx' === $name ? $state->get_boolean( $note ) : (bool) $notes->get( $note );
            if ( $on ) {
                $pending[] = $name;
            }
        }
        return $pending;
    }

    private static function purge( ?Cache_Purger $purger ): array {
        $request           = new Purge_Request( Purge_Request::SCOPE_SITE );
        $request->caches   = array( self::CACHE_LAYER );
        $request->deadline = Cache_Purger::deadline( self::PURGE_BUDGET );
        $reply             = ( $purger ?? new Cache_Purger() )->run( $request );
        foreach ( $reply['layers'] as $layer ) {
            if ( self::CACHE_LAYER === ( $layer['id'] ?? '' ) ) {
                return $layer;
            }
        }
        return array(
            'id'     => self::CACHE_LAYER,
            'status' => 'skipped',
            'reason' => 'api_missing',
            'detail' => 'W3 Total Cache\'s page cache was not found on this request, so it was not cleared.' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_clear_cache' ) ? ' Clear it with wp_clear_cache.' : '' ),
        );
    }

    private static function refusal( string $key, $value ): ?string {
        $section = self::section_of( $key );
        if ( null === $section ) {
            return sprintf( '%s is not a setting these tools change (General Settings switches and engines, and the Browser Cache settings).', $key );
        }
        if ( in_array( $key, self::FILTERED, true ) && has_filter( 'w3tc_config_item_' . $key ) ) {
            return sprintf( '%s is decided by a filter (w3tc_config_item_%s) on this site, so a stored value would not be used.', $key, $key );
        }
        $kind = self::SECTIONS[ $section ][ $key ];
        if ( 'switch' === $kind ) {
            return is_bool( $value ) ? self::switch_refusal( $key, $value ) : sprintf( '%s must be true or false.', $key );
        }
        if ( 'number' === $kind ) {
            return is_int( $value ) && $value >= 0 ? null : sprintf( '%s must be a whole number of seconds, 0 or more.', $key );
        }
        $choices = self::choices( $kind );
        if ( ! is_string( $value ) || ! isset( $choices[ $value ] ) ) {
            return sprintf( '%s must be one of %s.', $key, implode( ', ', array_keys( $choices ) ) );
        }
        $why = self::unavailable_choice( $value );
        return null === $why ? null : sprintf( '%s cannot be %s here: %s', $key, $value, $why );
    }

    private static function switch_refusal( string $key, bool $value ): ?string {
        if ( ! $value ) {
            return null;
        }
        if ( '.brotli' === substr( $key, -7 ) && ! function_exists( 'brotli_compress' ) ) {
            return sprintf( '%s needs PHP\'s Brotli extension (brotli_compress()), which this server does not have; W3 Total Cache\'s screen disables it too.', $key );
        }
        if ( 'browsercache.no404wp' === $key && ! \W3TC\Util_Rule::can_check_rules() ) {
            return 'browsercache.no404wp needs a web server W3 Total Cache writes rules for (Apache, LiteSpeed, Nginx or IIS); its screen disables it on this one.';
        }
        return null;
    }

    private static function conflicts( $config, array $changes ): array {
        $after = static function ( string $key ) use ( $config, $changes ) {
            return array_key_exists( $key, $changes ) ? $changes[ $key ] : self::stored( $config, $key );
        };
        $pretty  = (bool) get_option( 'permalink_structure' );
        $refused = array();
        foreach ( self::MODULES as $module ) {
            $engine = $module . '.engine';
            $why    = true === ( $changes[ $module . '.enabled' ] ?? null ) ? self::unavailable_choice( (string) $after( $engine ) ) : null;
            if ( null !== $why ) {
                $refused[] = sprintf( '%s cannot be switched on while %s is %s: %s Send another %s with it.', $module . '.enabled', $engine, $after( $engine ), $why, $engine );
            }
        }
        if ( ! $pretty && ( isset( $changes['pgcache.enabled'] ) || isset( $changes['pgcache.engine'] ) ) && true === $after( 'pgcache.enabled' ) && 'file_generic' === $after( 'pgcache.engine' ) ) {
            $refused[] = 'Page Cache on Disk: Enhanced needs pretty permalinks (Settings › Permalinks), and W3 Total Cache switches it off without them. Choose Disk: Basic (file), or set a permalink structure first.';
        }
        if ( ! $pretty && ( isset( $changes['browsercache.no404wp'] ) || isset( $changes['browsercache.enabled'] ) ) && true === $after( 'browsercache.no404wp' ) && true === $after( 'browsercache.enabled' ) ) {
            $refused[] = 'browsercache.no404wp needs pretty permalinks (Settings › Permalinks) while Browser Cache is on, and W3 Total Cache\'s Browser Cache screen switches it off without them. Switch browsercache.no404wp off with it, or set a permalink structure first.';
        }
        if ( \W3TC\Util_Environment::is_nginx() ) {
            foreach ( array( 'cssjs', 'html', 'other' ) as $type ) {
                $policy = 'browsercache.' . $type . '.cache.policy';
                if ( ( isset( $changes[ $policy ] ) || isset( $changes[ 'browsercache.' . $type . '.expires' ] ) ) && true === $after( 'browsercache.' . $type . '.expires' ) && in_array( $after( $policy ), self::NGINX_EXPIRES_POLICIES, true ) ) {
                    $refused[] = sprintf( '%s cannot be %s on Nginx while browsercache.%s.expires is on: Nginx sends its own max-age then, and W3 Total Cache\'s screen disables that policy.', $policy, $after( $policy ), $type );
                }
            }
        }
        return $refused;
    }

    private static function unavailable_choice( string $value ): ?string {
        if ( in_array( $value, self::SERVER_ENGINES, true ) ) {
            return 'it needs server addresses set on W3 Total Cache\'s General Settings screen and does nothing when none answers, so these tools do not choose it. Set it there.';
        }
        if ( isset( self::INSTALL_CHECKS[ $value ] ) && ! self::installed( $value ) ) {
            return 'this server does not have it, and W3 Total Cache\'s screen does not offer it.';
        }
        return null;
    }

    private static function installed( string $engine ): bool {
        $check = self::INSTALL_CHECKS[ $engine ];
        return method_exists( 'W3TC\\Util_Installed', $check ) && (bool) call_user_func( array( 'W3TC\\Util_Installed', $check ) );
    }

    private static function describe( $config, string $key, string $kind, array $labels ): array {
        $stored  = self::stored( $config, $key );
        $value   = self::effective( $config, $key );
        $choices = self::choices( $kind );
        $row     = array(
            'key'   => $key,
            'label' => $labels[ $key ] ?? $key,
            'kind'  => array() === $choices ? $kind : 'choice',
            'value' => $value,
        );
        if ( array() !== $choices ) {
            $row['choices'] = array();
            foreach ( $choices as $choice => $label ) {
                $why    = self::unavailable_choice( $choice );
                $option = array(
                    'value'     => $choice,
                    'label'     => $label,
                    'available' => null === $why,
                );
                if ( null !== $why ) {
                    $option['why'] = $why;
                }
                $row['choices'][] = $option;
            }
        }
        if ( $value !== $stored ) {
            $row['stored']        = $stored;
            $row['overridden_by'] = 'filter';
        }
        return $row;
    }

    private static function stored( $config, string $key ) {
        $kind = self::SECTIONS[ (string) self::section_of( $key ) ][ $key ];
        if ( 'switch' === $kind ) {
            return $config->get_boolean( $key );
        }
        return 'number' === $kind ? $config->get_integer( $key ) : $config->get_string( $key );
    }

    private static function effective( $config, string $key ) {
        return in_array( $key, self::FILTERED, true ) ? (bool) $config->getf( $key ) : self::stored( $config, $key );
    }

    private static function choices( string $kind ): array {
        if ( 'html_policy' === $kind ) {
            return array_diff_key( self::CHOICES['policy'], array_flip( array( 'cache_immutable', 'cache_immutable_nomaxage' ) ) );
        }
        return self::CHOICES[ $kind ] ?? array();
    }

    private static function missed( array $changes ): array {
        $fresh  = new \W3TC\Config();
        $missed = array();
        foreach ( $changes as $key => $value ) {
            if ( self::stored( $fresh, $key ) !== $value ) {
                $missed[] = $key;
            }
        }
        return $missed;
    }

    private static function manual_steps( array $failures ): array {
        $steps = array();
        foreach ( $failures as $failure ) {
            $exceptions = $failure instanceof \W3TC\Util_Environment_Exceptions ? $failure->exceptions() : array( $failure );
            foreach ( $exceptions as $exception ) {
                $step = self::manual_step( $exception );
                if ( ! in_array( $step, $steps, true ) ) {
                    $steps[] = $step;
                }
            }
        }
        return $steps;
    }

    private static function manual_step( \Exception $exception ): array {
        $message = self::plain( $exception->getMessage() );
        $heading = 'W3 Total Cache could not finish setting the server up and gave no reason. Its General Settings screen in wp-admin lists what it needs.';
        $step    = array();
        if ( $exception instanceof \W3TC\Util_WpFile_FilesystemModifyException ) {
            $message      = trim( $message . ' ' . self::plain( $exception->modification_description() ) );
            $step['file'] = (string) $exception->filename();
            $step['text'] = (string) $exception->file_contents();
        } elseif ( $exception instanceof \W3TC\Util_WpFile_FilesystemWriteException ) {
            $heading      = sprintf( 'Create the %s file and paste the following text into it.', $exception->filename() );
            $step['file'] = (string) $exception->filename();
            $step['text'] = (string) $exception->file_contents();
        } elseif ( $exception instanceof \W3TC\Util_WpFile_FilesystemCopyException ) {
            $step['commands'] = array( 'cp ' . self::shell_quote( $exception->source_filename() ) . ' ' . self::shell_quote( $exception->destination_filename() ) );
        } elseif ( $exception instanceof \W3TC\Util_WpFile_FilesystemMkdirException ) {
            $step['commands'] = array( 'mkdir ' . self::shell_quote( $exception->folder() ), 'chmod 777 ' . self::shell_quote( $exception->folder() ) );
        } elseif ( $exception instanceof \W3TC\Util_WpFile_FilesystemRmException ) {
            $step['commands'] = array( 'rm ' . self::shell_quote( $exception->filename() ) );
        } elseif ( $exception instanceof \W3TC\Util_WpFile_FilesystemRmdirException ) {
            $step['commands'] = array( 'rm -rf ' . self::shell_quote( $exception->folder() ) );
        } elseif ( $exception instanceof \W3TC\Util_WpFile_FilesystemChmodException ) {
            $step['commands'] = array( 'chmod 777 ' . self::shell_quote( $exception->filename() ) );
        }
        if ( isset( $step['commands'] ) ) {
            $heading = 'Execute next commands in a shell:';
        }
        return array( 'message' => '' === $message ? $heading : $message ) + $step;
    }

    private static function shell_quote( string $path ): string {
        return "'" . str_replace( "'", "'\\''", $path ) . "'";
    }

    private static function labels(): array {
        $labels = array();
        foreach ( self::LABEL_CLASSES as $class ) {
            if ( class_exists( $class ) && method_exists( $class, 'config_labels' ) ) {
                $labels = ( new $class() )->config_labels( $labels );
            }
        }
        $plain = array();
        foreach ( self::SECTIONS as $keys ) {
            foreach ( array_keys( $keys ) as $key ) {
                if ( isset( $labels[ $key ] ) && is_string( $labels[ $key ] ) ) {
                    $plain[ $key ] = rtrim( self::plain( $labels[ $key ] ), ': ' );
                }
            }
        }
        return $plain;
    }

    private static function is_pro(): bool {
        return method_exists( 'W3TC\\Util_Environment', 'is_w3tc_pro' ) && (bool) \W3TC\Util_Environment::is_w3tc_pro( \W3TC\Dispatcher::config() );
    }

    private static function server(): string {
        foreach ( array( 'litespeed', 'nginx', 'apache', 'iis' ) as $server ) {
            $check = 'is_' . $server;
            if ( method_exists( 'W3TC\\Util_Environment', $check ) && \W3TC\Util_Environment::$check() ) {
                return $server;
            }
        }
        return 'other';
    }

    private static function rules_file(): string {
        $path = method_exists( 'W3TC\\Util_Rule', 'get_pgcache_rules_core_path' ) ? (string) \W3TC\Util_Rule::get_pgcache_rules_core_path() : '';
        return 0 === strpos( $path, ABSPATH ) ? substr( $path, strlen( ABSPATH ) ) : $path;
    }

    private static function rules_writable(): ?bool {
        $path = method_exists( 'W3TC\\Util_Rule', 'get_pgcache_rules_core_path' ) ? (string) \W3TC\Util_Rule::get_pgcache_rules_core_path() : '';
        if ( '' === $path ) {
            return null;
        }
        return file_exists( $path ) ? is_writable( $path ) : is_writable( dirname( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- a question about the file, not a write.
    }

    private static function plain( string $html ): string {
        return trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) );
    }
}
