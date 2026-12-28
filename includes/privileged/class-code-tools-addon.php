<?php

namespace Easy_MCP_AI\Privileged;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Code_Tools_Addon {

    const SLUG = 'easy-mcp-ai-code-tools';

    const MAIN_FILE = 'easy-mcp-ai-code-tools.php';

    const PAGE_URL = 'https://easymcpai.com/code-tools-addon/';

    const CATALOG_URL = 'https://api.themeisle.com/catalog/';

    const ABSENT   = 'absent';
    const INACTIVE = 'inactive';
    const ACTIVE   = 'active';

    const AGENT_GROUP = 'addon:code-tools';

    const FOR_AGENTS = array(
        'wp_privileged_execute_php_run'        => array(
            'title'    => 'Run PHP',
            'summary'  => 'Runs PHP code inside WordPress, like `wp eval`.',
            'doing'    => 'Running PHP code',
            'covers'   => 'run PHP code, execute PHP, wp eval, wp shell',
            'commands' => array( 'eval', 'eval-file', 'shell' ),
        ),
        'wp_privileged_sql_run'                => array(
            'title'    => 'Run SQL',
            'summary'  => 'Runs one SQL statement on the site\'s database, like `wp db query`.',
            'doing'    => 'Running SQL',
            'covers'   => 'run SQL, database query, wp db query',
            'commands' => array( 'db query' ),
        ),
        'wp_privileged_files_write_apply'      => array(
            'title'    => 'Write Files',
            'summary'  => 'Creates, changes or deletes a theme or plugin file under wp-content.',
            'doing'    => 'Writing theme and plugin files',
            'covers'   => 'write a file, edit a theme file, edit functions.php, create a plugin file',
            'commands' => array(),
        ),
        'wp_privileged_files_write_debug_mode' => array(
            'title'    => 'Debug Mode',
            'summary'  => 'Switches WP_DEBUG and WP_DEBUG_LOG on or off in wp-config.php.',
            'doing'    => 'Switching WP_DEBUG and WP_DEBUG_LOG on or off',
            'covers'   => 'turn on debug logging, enable WP_DEBUG, WP_DEBUG_LOG, debug.log, wp config set',
            'commands' => array( 'config set', 'config update', 'config add' ),
        ),
    );

    const AGENT_SITES = 'A tool of the Code Tools add-on, for staging, development and local sites.';

    public static function tools(): array {
        return array(
            'wp_privileged_execute_php_run'        => \__( 'Runs PHP code on this site. Part of the Code Tools add-on, for staging, development and local sites.', 'easy-mcp-ai' ),
            'wp_privileged_sql_run'                => \__( 'Runs SQL on this site’s database. Part of the Code Tools add-on, for staging, development and local sites.', 'easy-mcp-ai' ),
            'wp_privileged_files_write_apply'      => \__( 'Creates, changes and deletes files under wp-content. Part of the Code Tools add-on, for staging, development and local sites.', 'easy-mcp-ai' ),
            'wp_privileged_files_write_debug_mode' => \__( 'Switches WP_DEBUG and WP_DEBUG_LOG on or off in wp-config.php. Part of the Code Tools add-on, for staging, development and local sites.', 'easy-mcp-ai' ),
        );
    }

    public static function offered(): bool {
        return ! \Easy_MCP_AI\Config::is_white_labelled();
    }

    public static function missing(): ?string {
        if ( ! self::offered() ) {
            return null;
        }
        $state = self::state()['state'];

        return self::ACTIVE === $state ? null : $state;
    }

    public static function agent_where( string $missing, string $tool ): string {
        $left_out = ! \Easy_MCP_AI\MCP\Server::matches_tool_patterns( $tool, (array) \Easy_MCP_AI\Config::get( 'allowed_tool_patterns' ) );
        if ( ! $left_out && ! \Easy_MCP_AI\MCP\Tool_Status::switch_locked( $tool ) ) {
            return \Easy_MCP_AI\MCP\Tool_Status::place( \Easy_MCP_AI\MCP\Tool_Status::TOOLS_PATH )
                . ( self::ABSENT === $missing
                    ? '. The tool\'s switch there shows where to download the Code Tools add-on, which an administrator then uploads under Plugins.'
                    : '. The tool\'s switch there activates the Code Tools add-on, which is installed but not active.' );
        }

        if ( $left_out ) {
            $kept = 'The tool ' . \Easy_MCP_AI\MCP\Tool_Status::predicate( array( 'status' => 'pattern' ) );
        } elseif ( true === \Easy_MCP_AI\Tools\Tool_State::override_of( $tool ) ) {
            $kept = 'This site\'s configuration switches the tool on already.';
        } else {
            $kept = 'The tool is also ' . sprintf( \Easy_MCP_AI\MCP\Tool_Status::IN_CONFIGURATION, 'it' ) . '.';
        }

        return ( self::ABSENT === $missing
                ? 'the Code Tools add-on\'s page, ' . self::PAGE_URL . ', where an administrator downloads the add-on to upload it under Plugins'
                : 'wp-admin: Plugins, where an administrator activates the Code Tools add-on, which is installed but not active' )
            . '. ' . $kept;
    }

    public static function last_resort_note(): string {
        $missing = self::missing();
        if ( null === $missing ) {
            return '';
        }

        return ' For a task no tool covers: the Code Tools add-on adds tools that run PHP code, run SQL and write theme and plugin files, on staging, development and local sites. It is '
            . ( self::ABSENT === $missing ? 'not installed on this site' : 'installed on this site but not active' )
            . '. Call this tool with `group` "' . self::AGENT_GROUP . '" for those tools and where an administrator gets them.';
    }

    public static function cli_note( string $command ): ?string {
        $missing = self::missing();
        if ( null === $missing ) {
            return null;
        }
        foreach ( self::FOR_AGENTS as $name => $tool ) {
            if ( in_array( $command, $tool['commands'], true ) ) {
                return $tool['doing'] . ' is what the ' . $name . ' tool of the Code Tools add-on does, on staging, development and local sites. The add-on is '
                    . ( self::ABSENT === $missing ? 'not installed on this site' : 'installed on this site but not active' )
                    . '. Where an administrator gets it: ' . self::agent_where( $missing, $name );
            }
        }

        return null;
    }

    public static function state(): array {
        $file  = self::plugin_file();
        $state = self::ABSENT;
        if ( null !== $file ) {
            $state = \is_plugin_active( $file ) ? self::ACTIVE : self::INACTIVE;
        }

        return array(
            'state'       => $state,
            'canActivate' => self::INACTIVE === $state && \current_user_can( 'activate_plugin', $file ) && ! ( \is_multisite() && \is_network_only_plugin( $file ) ),
            'downloadUrl' => self::CATALOG_URL . self::SLUG . '/stable/download',
            'pageUrl'     => self::PAGE_URL,
            'uploadUrl'   => \current_user_can( 'upload_plugins' ) ? ( \is_multisite() ? \network_admin_url( 'plugin-install.php?tab=upload' ) : \admin_url( 'plugin-install.php?tab=upload' ) ) : '',
        );
    }

    public static function activate() {
        $now = self::state();
        if ( self::ACTIVE === $now['state'] ) {
            return $now;
        }
        if ( self::ABSENT === $now['state'] ) {
            return new \WP_Error( 'easy_mcp_ai_code_tools_absent', \__( 'The Code Tools add-on is not on this site yet. Upload its ZIP under Plugins first.', 'easy-mcp-ai' ), array( 'status' => 409 ) );
        }
        if ( ! $now['canActivate'] ) {
            return new \WP_Error( 'easy_mcp_ai_code_tools_forbidden', \__( 'Sorry, you are not allowed to activate plugins on this site.', 'easy-mcp-ai' ), array( 'status' => 403 ) );
        }

        $result = \activate_plugin( (string) self::plugin_file() );
        if ( \is_wp_error( $result ) ) {
            return $result;
        }

        return self::state();
    }

    private static function plugin_file(): ?string {
        if ( ! function_exists( 'get_plugins' ) || ! function_exists( 'is_plugin_active' ) || ! function_exists( 'activate_plugin' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        $found = null;
        foreach ( array_keys( \get_plugins() ) as $file ) {
            if ( self::MAIN_FILE !== basename( (string) $file ) ) {
                continue;
            }
            if ( \is_plugin_active( $file ) ) {
                return (string) $file;
            }
            $found = $found ?? (string) $file;
        }

        return $found;
    }
}
