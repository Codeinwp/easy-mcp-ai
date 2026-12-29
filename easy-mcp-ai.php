<?php
/**
 * Plugin Name: Easy MCP AI - Connector for Claude, ChatGPT & SEO Data
 * Plugin URI:  https://easymcpai.com
 * Description: Connect Claude, ChatGPT & any AI to WordPress. Manage your entire site by chat: content, media, GA4, Search Console, SEO & more. 450+ tools. Free.
 * Version:     2.9.1
 * Author:      EasyMCPAI
 * Author URI:  https://easymcpai.com/
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: easy-mcp-ai
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * WordPress Available:  yes
 * Requires License:    no
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once __DIR__ . '/includes/class-autoloader.php';
Easy_MCP_AI\Autoloader::register();

require_once __DIR__ . '/includes/functions.php';

$GLOBALS['easy_mcp_ai_ini_memory_limit'] = ini_get( 'memory_limit' );

$easy_mcp_ai_short_path = (string) Easy_MCP_AI\Config::get( 'mcp_path' );
if ( '' !== $easy_mcp_ai_short_path ) {
    Easy_MCP_AI\MCP\Public_Path::route_request();
}

if ( isset( $_SERVER['REQUEST_URI'] ) && false !== stripos( rawurldecode( (string) $_SERVER['REQUEST_URI'] ), '/easy-mcp-ai' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- read-only path match, not stored/output.
    Easy_MCP_AI\Memory_Failures::watch();
}

$easy_mcp_ai_rest_route    = $_POST['rest_route'] ?? $_GET['rest_route'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- read-only route match, not stored/output.
$easy_mcp_ai_path          = isset( $_SERVER['REQUEST_URI'] ) ? explode( '?', (string) $_SERVER['REQUEST_URI'], 2 )[0] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- read-only path match, not stored/output.
$easy_mcp_ai_method        = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- read-only method match, not stored/output.
$easy_mcp_ai_root_endpoint = ( 'POST' === $easy_mcp_ai_method && 1 === preg_match( '#/(?:register|token)/*$#', $easy_mcp_ai_path ) ) || ( 'GET' === $easy_mcp_ai_method && 1 === preg_match( '#/authorize/*$#', $easy_mcp_ai_path ) );
$easy_mcp_ai_discovery_path = isset( $easy_mcp_ai_path[4096] ) ? Easy_MCP_AI\OAuth\Parameter_Limits::without_octets( $easy_mcp_ai_path ) : $easy_mcp_ai_path;
while ( preg_match( '/%[a-f0-9]{2}/i', $easy_mcp_ai_discovery_path, $easy_mcp_ai_octet ) ) {
    $easy_mcp_ai_discovery_path = str_replace( $easy_mcp_ai_octet[0], '', $easy_mcp_ai_discovery_path );
}
$easy_mcp_ai_own_page = false !== strpos( $easy_mcp_ai_discovery_path, '/.well-known/oauth-' ) || false !== strpos( $easy_mcp_ai_discovery_path, '/.well-known/openid-configuration' )
    || isset( $_GET['easy_mcp_ai_oauth'] ) || isset( $_GET['easy_mcp_ai_approve'] ) || isset( $_POST['easy_mcp_ai_approve'] ) || false !== strpos( $easy_mcp_ai_path, '/easy-mcp-ai/authorize' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- read-only routing match, not stored/output.
if ( isset( $_SERVER['REQUEST_URI'] ) && ( $easy_mcp_ai_root_endpoint || $easy_mcp_ai_own_page || false !== stripos( rawurldecode( (string) $_SERVER['REQUEST_URI'] ), '/easy-mcp-ai' ) || ( is_string( $easy_mcp_ai_rest_route ) && 0 === stripos( ltrim( $easy_mcp_ai_rest_route, '/' ), 'easy-mcp-ai' ) ) ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- read-only path match, not stored/output.
    Easy_MCP_AI\MCP\Output_Guard::begin( (string) $_SERVER['REQUEST_URI'], $easy_mcp_ai_rest_route, $easy_mcp_ai_root_endpoint, $easy_mcp_ai_own_page ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- read-only route match, not stored/output.
}
unset( $easy_mcp_ai_rest_route, $easy_mcp_ai_path, $easy_mcp_ai_method, $easy_mcp_ai_root_endpoint, $easy_mcp_ai_discovery_path, $easy_mcp_ai_octet, $easy_mcp_ai_own_page );

if ( isset( $_SERVER['REQUEST_URI'] ) ) {
    $easy_mcp_ai_req = (string) $_SERVER['REQUEST_URI']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- read-only path match, not stored/output.
    $easy_mcp_ai_short_return = '#/' . $easy_mcp_ai_short_path . '/authorize/*(?:[?&\#]|$)#D';
    $easy_mcp_ai_own = (
        false !== strpos( $easy_mcp_ai_req, '/.well-known/oauth-' )
        || false !== strpos( $easy_mcp_ai_req, '/.well-known/openid-configuration' )
        || false !== strpos( $easy_mcp_ai_req, '/easy-mcp-ai/v1/' )
        || false !== strpos( $easy_mcp_ai_req, 'easy_mcp_ai_oauth=' )
        || false !== strpos( $easy_mcp_ai_req, '/easy-mcp-ai/authorize' )
    );

    if ( ! $easy_mcp_ai_own ) {
        $easy_mcp_ai_path   = rtrim( (string) wp_parse_url( $easy_mcp_ai_req, PHP_URL_PATH ), '/' );
        $easy_mcp_ai_method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : 'GET'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- read-only comparison.
        $easy_mcp_ai_ctype  = isset( $_SERVER['CONTENT_TYPE'] ) ? strtolower( (string) $_SERVER['CONTENT_TYPE'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- read-only comparison.
        $easy_mcp_ai_own    = (
            ( '/authorize' === $easy_mcp_ai_path && 'GET' === $easy_mcp_ai_method && false !== strpos( $easy_mcp_ai_req, 'response_type=code' ) )
            || ( '/register' === $easy_mcp_ai_path && 'POST' === $easy_mcp_ai_method && 0 === strpos( $easy_mcp_ai_ctype, 'application/json' ) )
            || ( '/token' === $easy_mcp_ai_path && 'POST' === $easy_mcp_ai_method )
        );
        unset( $easy_mcp_ai_path, $easy_mcp_ai_method, $easy_mcp_ai_ctype );
    }

    if ( ! $easy_mcp_ai_own
        && (
            false !== strpos( $easy_mcp_ai_req, 'wp-login.php' )
            || false !== strpos( $easy_mcp_ai_req, 'rest_route=' )
        )
    ) {
        $easy_mcp_ai_decoded = rawurldecode( $easy_mcp_ai_req );
        $easy_mcp_ai_own     = (
            false !== strpos( $easy_mcp_ai_decoded, '/easy-mcp-ai/v1/' )
            || false !== strpos( $easy_mcp_ai_decoded, 'easy_mcp_ai_oauth=' )
            || false !== strpos( $easy_mcp_ai_decoded, '/easy-mcp-ai/authorize' )
            || ( '' !== $easy_mcp_ai_short_path && 1 === preg_match( $easy_mcp_ai_short_return, $easy_mcp_ai_decoded ) )
        );
        unset( $easy_mcp_ai_decoded );
    }

    if ( ! $easy_mcp_ai_own
        && isset( $_SERVER['REQUEST_METHOD'] )
        && 'POST' === strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- read-only comparison.
        && false !== strpos( $easy_mcp_ai_req, 'wp-login.php' )
        && ! empty( $_POST['redirect_to'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only substring match; nothing is acted on or stored.
        && is_string( $_POST['redirect_to'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- see above.
    ) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- read-only substring match; nothing is acted on, stored or output.
        $easy_mcp_ai_rt = (string) $_POST['redirect_to'];

        foreach ( array( $easy_mcp_ai_rt, rawurldecode( $easy_mcp_ai_rt ) ) as $easy_mcp_ai_candidate ) {
            if ( false !== strpos( $easy_mcp_ai_candidate, '/easy-mcp-ai/v1/' )
                || false !== strpos( $easy_mcp_ai_candidate, 'easy_mcp_ai_oauth=' )
                || false !== strpos( $easy_mcp_ai_candidate, '/easy-mcp-ai/authorize' )
                || ( '' !== $easy_mcp_ai_short_path && 1 === preg_match( $easy_mcp_ai_short_return, $easy_mcp_ai_candidate ) ) ) {
                $easy_mcp_ai_own = true;
                break;
            }
        }
        unset( $easy_mcp_ai_rt, $easy_mcp_ai_candidate );
    }

    if ( $easy_mcp_ai_own ) {
        @ini_set( 'display_errors', '0' ); // phpcs:ignore WordPress.PHP.IniSet.display_errors_Disallowed, PluginCheck.CodeAnalysis.PHPErrorReporting.IniDirectiveDisplay_errors, WordPress.PHP.NoSilencedErrors.Discouraged, Squiz.PHP.DiscouragedFunctions.Discouraged -- Intentional & request-scoped: stop other plugins' PHP notices from corrupting our OAuth/MCP JSON responses. Suppresses display only (logging unaffected).
        @ini_set( 'display_startup_errors', '0' ); // phpcs:ignore WordPress.PHP.IniSet.Risky, WordPress.PHP.NoSilencedErrors.Discouraged, Squiz.PHP.DiscouragedFunctions.Discouraged -- See above; display suppression only, scoped to our own JSON endpoints.

        $GLOBALS['easy_mcp_ai_server_had_auth_header'] = ! empty( $_SERVER['HTTP_AUTHORIZATION'] );

        if ( empty( $_SERVER['HTTP_AUTHORIZATION'] ) ) {
            $easy_mcp_ai_hdrs = Easy_MCP_AI\Auth_Header::request_headers();
            if ( null !== $easy_mcp_ai_hdrs ) {
                $easy_mcp_ai_bearer = Easy_MCP_AI\Auth_Header::recover_bearer( $easy_mcp_ai_hdrs );
                if ( null !== $easy_mcp_ai_bearer ) {
                    $_SERVER['HTTP_AUTHORIZATION'] = $easy_mcp_ai_bearer;
                } elseif ( ! isset( $_SERVER['PHP_AUTH_USER'] ) && ! isset( $_SERVER['PHP_AUTH_PW'] ) ) {
                    $easy_mcp_ai_basic = Easy_MCP_AI\Auth_Header::recover_basic_api_key( $easy_mcp_ai_hdrs );
                    if ( null !== $easy_mcp_ai_basic ) {
                        $_SERVER['HTTP_AUTHORIZATION'] = $easy_mcp_ai_basic;
                    }
                    unset( $easy_mcp_ai_basic );
                }
                unset( $easy_mcp_ai_bearer );
            }
            unset( $easy_mcp_ai_hdrs );
        }
    }
    unset( $easy_mcp_ai_req, $easy_mcp_ai_own, $easy_mcp_ai_short_return );
}
unset( $easy_mcp_ai_short_path );

define( 'EASY_MCP_AI_VERSION', '2.9.1' );
define( 'EASY_MCP_AI_PLUGIN_FILE', __FILE__ );
define( 'EASY_MCP_AI_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'EASY_MCP_AI_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'EASY_MCP_AI_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

$easy_mcp_ai_autoload = EASY_MCP_AI_PLUGIN_DIR . 'vendor/autoload.php';
if ( is_readable( $easy_mcp_ai_autoload ) ) {
    require_once $easy_mcp_ai_autoload;
}
unset( $easy_mcp_ai_autoload );
Easy_MCP_AI\Themeisle_SDK::register( __FILE__ );

register_activation_hook( __FILE__, array( 'Easy_MCP_AI\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Easy_MCP_AI\\Deactivator', 'deactivate' ) );

Easy_MCP_AI\Plugin::instance();

add_filter(
    'plugin_action_links_' . EASY_MCP_AI_PLUGIN_BASENAME,
    function ( $links ) {
        if ( \Easy_MCP_AI\Config::get( 'hide_admin' ) ) {
            return $links;
        }
        $prepend = array(
            'dashboard' => '<a href="' . esc_url( admin_url( 'admin.php?page=easy-mcp-ai' ) ) . '">' . esc_html__( 'Getting Started', 'easy-mcp-ai' ) . '</a>',
            'tools'          => '<a href="' . esc_url( admin_url( 'admin.php?page=easy-mcp-ai-tools' ) ) . '">' . esc_html__( 'Tools', 'easy-mcp-ai' ) . '</a>',
            'connections'    => '<a href="' . esc_url( admin_url( 'admin.php?page=easy-mcp-ai-tools&panel=connections' ) ) . '">' . esc_html__( 'Connections', 'easy-mcp-ai' ) . '</a>',
        );
        $append = array(
            'settings' => '<a href="' . esc_url( admin_url( 'admin.php?page=easy-mcp-ai-settings' ) ) . '">' . esc_html__( 'Settings', 'easy-mcp-ai' ) . '</a>',
        );
        return array_merge( $prepend, $links, $append );
    }
);

add_filter(
    'plugin_row_meta',
    function ( $links, $file ) {
        if ( EASY_MCP_AI_PLUGIN_BASENAME !== $file || \Easy_MCP_AI\Config::get( 'hide_admin' ) ) {
            return $links;
        }
        $links[] = '<a href="https://wordpress.org/support/plugin/easy-mcp-ai/reviews/" target="_blank" rel="noopener">' . esc_html__( 'Rate Plugin', 'easy-mcp-ai' ) . '</a>';
        return $links;
    },
    10,
    2
);
