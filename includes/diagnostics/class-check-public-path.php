<?php

namespace Easy_MCP_AI\Diagnostics;

use Easy_MCP_AI\Config;
use Easy_MCP_AI\Config_Admin;
use Easy_MCP_AI\MCP\Public_Path;
use Easy_MCP_AI\OAuth\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Check_Public_Path {

    public static function run(): array {
        $path   = (string) Config::get( 'mcp_path' );
        $pretty = Discovery::has_pretty_permalinks();
        $state  = array(
            'path'   => $path,
            'url'    => Public_Path::short_url(),
            'valid'  => ! in_array( Config::constant_name( 'mcp_path' ), Config_Admin::invalid_settings(), true ),
            'pretty' => $pretty,
            'folder' => '' !== $path && file_exists( ABSPATH . $path ),
            'page'   => '' === $path ? '' : self::published_page( $path ),
        );
        $probe  = null;
        if ( '' !== $path && $pretty ) {
            try {
                $probe = Check_Edge_Block::probe( Check_Edge_Block::control_agent(), $state['url'] );
            } catch ( \Throwable $e ) {
                $probe = null;
            }
        }
        return array( self::evaluate( $state, $probe ) );
    }

    public static function evaluate( array $state, ?array $probe ): Diagnostic_Result {
        $label    = __( 'Short MCP address reaches the plugin', 'easy-mcp-ai' );
        $evidence = array(
            'path'   => $state['path'],
            'status' => null === $probe ? null : $probe['status'],
        );
        if ( ! $state['valid'] ) {
            return self::warn(
                $label,
                __( 'EASY_MCP_AI_MCP_PATH is set to a value that cannot be used, so it is ignored and the site has only its default MCP address.', 'easy-mcp-ai' ),
                __( 'Use letters, digits, hyphens and underscores, such as mcp or ai/connect, and not one of WordPress\'s own addresses.', 'easy-mcp-ai' ),
                $evidence
            );
        }
        if ( '' === $state['path'] ) {
            return Diagnostic_Result::pass( 'a15', Diagnostic_Result::TIER_INFO, $label, __( 'None is set. AI clients use the default MCP address.', 'easy-mcp-ai' ), $evidence );
        }
        if ( ! $state['pretty'] ) {
            return self::warn(
                $label,
                /* translators: %s: the short MCP address. */
                sprintf( __( '%s needs permalinks that WordPress can rewrite, and this site\'s are Plain or start with index.php. The default MCP address is shown instead.', 'easy-mcp-ai' ), $state['url'] ),
                __( 'Choose another structure under Settings › Permalinks.', 'easy-mcp-ai' ),
                $evidence
            );
        }
        if ( null === $probe ) {
            /* translators: %s: the short MCP address. */
            return Diagnostic_Result::unknown( 'a15', Diagnostic_Result::TIER_WARNING, $label, sprintf( __( 'This site could not ask itself for %s, so this was not verified either way.', 'easy-mcp-ai' ), $state['url'] ), $evidence );
        }
        if ( ! Check_Edge_Block::is_our_challenge( $probe, Public_Path::resource_metadata_urls() ) ) {
            return self::warn(
                $label,
                $state['folder']
                    /* translators: 1: the short MCP address; 2: HTTP status code. */
                    ? sprintf( __( 'Something else answered %1$s (HTTP %2$d): the site has a file or folder of that name, which the web server serves before WordPress. AI clients given that address cannot connect.', 'easy-mcp-ai' ), $state['url'], $probe['status'] )
                    /* translators: 1: the short MCP address; 2: HTTP status code. */
                    : sprintf( __( 'Something else answered %1$s (HTTP %2$d) before the plugin could. AI clients given that address cannot connect.', 'easy-mcp-ai' ), $state['url'], $probe['status'] ),
                __( 'Set EASY_MCP_AI_MCP_PATH to another path, or have your host or security plugin let this one through. The default MCP address keeps working.', 'easy-mcp-ai' ),
                $evidence
            );
        }
        if ( '' !== $state['page'] ) {
            return self::warn(
                $label,
                /* translators: 1: the short MCP address; 2: a page's title. */
                sprintf( __( '%1$s reaches the plugin, and hides the published page "%2$s", which has the same address.', 'easy-mcp-ai' ), $state['url'], $state['page'] ),
                __( 'Change the page\'s address, or set EASY_MCP_AI_MCP_PATH to another path.', 'easy-mcp-ai' ),
                $evidence
            );
        }
        /* translators: %s: the short MCP address. */
        return Diagnostic_Result::pass( 'a15', Diagnostic_Result::TIER_WARNING, $label, sprintf( __( 'Confirmed: %s reaches the plugin.', 'easy-mcp-ai' ), $state['url'] ), $evidence );
    }

    private static function warn( string $label, string $detail, string $fix, array $evidence ): Diagnostic_Result {
        return Diagnostic_Result::warn( 'a15', Diagnostic_Result::TIER_WARNING, $label, $detail, $fix, $evidence );
    }

    private static function published_page( string $path ): string {
        $page = \get_page_by_path( $path );
        return is_object( $page ) && 'publish' === $page->post_status ? ( '' === $page->post_title ? $path : $page->post_title ) : '';
    }
}
