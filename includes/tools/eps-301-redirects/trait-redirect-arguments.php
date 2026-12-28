<?php

namespace Easy_MCP_AI\Tools\Eps_301_Redirects;

use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;
use Easy_MCP_AI\Tools\Redirection\Protected_Sources;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Redirect_Arguments {

    protected static $codes = array( 301, 302, 307 );

    public function get_category() {
        return 'eps-301-redirects';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    protected static function write_properties( bool $create ): array {
        return array(
            'source'                    => array(
                'type'        => 'string',
                'description' => 'The address to redirect, as a path from the site\'s address ("/old-page") or a full URL on this site. It matches that whole address only: letter case and a trailing slash do not matter, but a query string must be the same, and there are no wildcards.',
            ),
            'target'                    => array(
                'type'        => 'string',
                'description' => 'Where to send visitors: a full URL, a path from the domain root ("/new-page"), or the ID of a post or page. A URL of a post or page of this site is stored as its ID, so the redirect follows it when its address changes.',
            ),
            'code'                      => array(
                'type'        => 'integer',
                'description' => $create ? '301 (permanent, the default), 302 or 307 (temporary).' : '301 (permanent), 302 or 307 (temporary). A redirect that is switched off has no code: send it with `enabled: true`, or 301 is used.',
            ),
            'enabled'                   => array(
                'type'        => 'boolean',
                'description' => $create ? 'false saves the redirect switched off. Default: true.' : 'false switches the redirect off, which loses its code; true switches it on.',
            ),
            Protected_Sources::OVERRIDE => array(
                'type'        => 'boolean',
                'description' => 'true only when the user asked for this exact redirect of the home page, the sign-in page (wp-login.php) or the REST API (/wp-json/, ?rest_route=). Without it, ' . ( $create ? 'a source that would redirect one of them is refused.' : 'a change that leaves such a redirect switched on is refused.' ),
            ),
        );
    }

    protected static function paging_properties( string $items, int $per_page ): array {
        return array(
            'per_page' => array(
                'type'        => 'integer',
                'description' => sprintf( '%1$s per page, 1-%2$d.', $items, Redirect_Rules::MAX_PER_PAGE ),
                'default'     => $per_page,
                'minimum'     => 1,
                'maximum'     => Redirect_Rules::MAX_PER_PAGE,
            ),
            'page'     => array(
                'type'        => 'integer',
                'description' => 'Page number, starting at 1.',
                'default'     => 1,
                'minimum'     => 1,
            ),
        );
    }

    protected static function page_of( array $items, array $arguments, int $per_page ): array {
        $per_page = min( Redirect_Rules::MAX_PER_PAGE, max( 1, (int) ( $arguments['per_page'] ?? $per_page ) ) );
        $page     = max( 1, (int) ( $arguments['page'] ?? 1 ) );
        return array(
            array_slice( $items, ( $page - 1 ) * $per_page, $per_page ),
            array(
                'total'       => count( $items ),
                'page'        => $page,
                'per_page'    => $per_page,
                'total_pages' => (int) ceil( count( $items ) / $per_page ),
            ),
        );
    }

    protected static function parse_id( $value, string $label ): int {
        if ( ( is_int( $value ) || ( is_string( $value ) && ctype_digit( $value ) ) ) && (int) $value > 0 ) {
            return (int) $value;
        }
        throw new \InvalidArgumentException( sprintf( '%s must be a redirect ID, a whole number of 1 or more.', $label ) . self::list_hint() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    protected static function list_hint(): string {
        return Post_Type_Tool_Hint::may_reach( 'wp_301_list_redirects' ) ? ' List redirects with wp_301_list_redirects.' : '';
    }

    protected static function parse_source( $value ): string {
        $source = is_string( $value ) ? trim( $value ) : '';
        if ( '' === $source ) {
            throw new \InvalidArgumentException( 'source is required: the address to redirect, such as "old-page" on this site. Nothing was saved.' );
        }
        if ( false !== strpos( $source, '#' ) ) {
            throw new \InvalidArgumentException( 'source cannot hold a "#": browsers do not send that part of an address, so the redirect would never run. Nothing was saved.' );
        }
        if ( false !== strpos( $source, '*' ) ) {
            throw new \InvalidArgumentException( 'source cannot hold a "*": 301 Redirects has no wildcards and matches one whole address per redirect. Create one redirect for each address. Nothing was saved.' );
        }
        if ( preg_match( '#^(?:[a-z][a-z0-9+.-]*:|//)#i', $source ) ) {
            $source = self::below_home( $source );
        }
        $stored = Redirect_Rules::stored_source( $source );
        if ( mb_strlen( $stored ) > Redirect_Rules::MAX_LENGTH ) {
            throw new \InvalidArgumentException( sprintf( 'source is longer than the %d characters 301 Redirects stores. Nothing was saved.', Redirect_Rules::MAX_LENGTH ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( Redirect_Rules::key( $stored ) !== Redirect_Rules::request_key( Redirect_Rules::home_path() . '/' . ltrim( $source, '/' ) ) ) {
            throw new \InvalidArgumentException( 'source holds characters 301 Redirects removes from a visitor\'s address before it compares them (a tag, a line break, a percent code left after decoding), so the redirect would never run. Nothing was saved.' );
        }
        return $stored;
    }

    private static function below_home( string $url ): string {
        $address = Redirect_Rules::own_address( $url );
        $home    = Redirect_Rules::home_path();
        if ( null === $address || ( '' !== $home && ! preg_match( '#^' . preg_quote( $home, '#' ) . '(?=[/?]|$)#i', $address ) ) ) {
            throw new \InvalidArgumentException( 'source is not an address on this site. 301 Redirects redirects only addresses below the site\'s own. Nothing was saved.' );
        }
        return substr( $address, strlen( $home ) );
    }

    protected static function parse_target( $value ): array {
        $target = is_int( $value ) ? (string) $value : ( is_string( $value ) ? trim( $value ) : '' );
        if ( ctype_digit( $target ) ) {
            $post_id = (int) $target;
            if ( $post_id < 1 || ! get_post( $post_id ) ) {
                throw new \InvalidArgumentException( sprintf( 'target names post %s, which does not exist. Nothing was saved.', $target ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return self::post_target( $post_id );
        }
        $url = preg_match( '#^(?:https?://[^/]|/(?!/))#i', $target ) ? esc_url_raw( $target, array( 'http', 'https' ) ) : '';
        if ( '' === $url ) {
            throw new \InvalidArgumentException( 'target must be a full http or https URL, a path that starts with a slash, or the ID of a post or page. Nothing was saved.' );
        }
        $post_id = url_to_postid( $url );
        if ( $post_id > 0 && self::is_address_of( $url, $post_id ) ) {
            return self::post_target( $post_id );
        }
        $stored = Redirect_Rules::stored_target( $url );
        if ( mb_strlen( $stored ) > Redirect_Rules::MAX_LENGTH ) {
            throw new \InvalidArgumentException( sprintf( 'target is longer than the %d characters 301 Redirects stores. Nothing was saved.', Redirect_Rules::MAX_LENGTH ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'url_to' => $stored,
            'type'   => 'url',
        );
    }

    private static function post_target( int $post_id ): array {
        return array(
            'url_to' => (string) $post_id,
            'type'   => 'post',
        );
    }

    private static function is_address_of( string $url, int $post_id ): bool {
        if ( false !== strpos( $url, '#' ) ) {
            return false;
        }
        $address   = Redirect_Rules::own_address( $url );
        $permalink = get_permalink( $post_id );
        return null !== $address && is_string( $permalink ) && rtrim( $address, '/' ) === rtrim( (string) Redirect_Rules::own_address( $permalink ), '/' );
    }

    protected static function parse_code( $value ): string {
        $code = is_int( $value ) || ( is_string( $value ) && ctype_digit( $value ) ) ? (int) $value : 0;
        if ( ! in_array( $code, self::$codes, true ) ) {
            throw new \InvalidArgumentException( 'code must be 301, 302 or 307, the codes 301 Redirects sends. Nothing was saved.' );
        }
        return (string) $code;
    }

    protected static function refuse_protected( string $url_from, string $subject, array $arguments ): void {
        $taken = self::boolean_arg( $arguments, Protected_Sources::OVERRIDE, false, 'Nothing was saved.' ) ? null : Redirect_Rules::protected_page( $url_from );
        if ( null !== $taken ) {
            throw new \InvalidArgumentException( Protected_Sources::refusal( $subject, $taken ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }
}
