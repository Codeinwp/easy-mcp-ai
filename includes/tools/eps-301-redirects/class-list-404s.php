<?php

namespace Easy_MCP_AI\Tools\Eps_301_Redirects;

use Easy_MCP_AI\Ascii;
use Easy_MCP_AI\Text_Redactor;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Url_Secrets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_404s extends Base_Tool {

    use Redirect_Arguments;

    const LOG = 'eps_redirects_404_log';

    const PER_PAGE = 50;

    public function get_name() {
        return 'wp_301_list_404s';
    }

    public function get_description() {
        return 'Lists the 404 (page not found) log the 301 Redirects plugin keeps, newest first: the last 50 requests, so a URL that appears often is worth a redirect. Optional: `search` (part of the requested URL), `per_page` (1-200, default 50), `page`. Returns { entries: [{ url (path and query, from the domain root), time (the site\'s time), user_agent }], total, page, per_page, total_pages }. Many entries are scanners looking for files the site never had; those need no redirect. Credentials in a URL are masked.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'search'   => array(
                    'type'        => 'string',
                    'description' => 'Only requests whose URL contains this text, in any letter case.',
                ),
            ) + self::paging_properties( 'Entries', self::PER_PAGE ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        Redirect_Rules::require_plugin();
        $log     = get_option( self::LOG, array() );
        $search  = isset( $arguments['search'] ) ? Ascii::lower( trim( (string) $arguments['search'] ) ) : '';
        $entries = array_map( array( __CLASS__, 'entry' ), array_values( array_filter( is_array( $log ) ? $log : array(), 'is_array' ) ) );
        if ( '' !== $search ) {
            $entries = array_values(
                array_filter(
                    $entries,
                    static function ( array $entry ) use ( $search ): bool {
                        return false !== strpos( Ascii::lower( $entry['url'] ), $search );
                    }
                )
            );
        }
        list( $shown, $paging ) = self::page_of( $entries, $arguments, self::PER_PAGE );
        return array( 'entries' => $shown ) + $paging;
    }

    private static function entry( array $entry ): array {
        $time = (int) ( $entry['timestamp'] ?? 0 );
        return array(
            'url'        => self::without_logins_in_url( self::masked( $entry['url'] ?? '' ) ),
            'time'       => $time > 0 ? gmdate( 'Y-m-d H:i:s', $time ) : null,
            'user_agent' => self::without_logins( self::masked( $entry['user_agent'] ?? '' ) ),
        );
    }

    private static function masked( $text ): string {
        return is_scalar( $text ) ? Text_Redactor::redact( Url_Secrets::mask( (string) $text ), false ) : '';
    }

    private static function without_logins_in_url( string $url, int $depth = 2 ): string {
        $parts = explode( '?', $url, 2 );
        return self::without_logins( $parts[0], '', $depth ) . ( isset( $parts[1] ) ? '?' . self::without_logins( $parts[1], '&', $depth ) : '' );
    }

    private static function without_logins( string $text, string $end = '', int $depth = 2 ): string {
        $text = (string) preg_replace( '~(?:(?<=/)|(?<![^\s"\'(<=,;])(?!(?i:mailto):))[^\s/:@"\'(<=,;]+:[^\s/?#@' . $end . ']*@~', Text_Redactor::MASK . '@', $text );
        if ( $depth < 1 ) {
            return $text;
        }
        return (string) preg_replace_callback(
            '~(?:[^\s/?&=%:]+=\K)?[^\s/?' . $end . ']+~',
            static function ( array $value ) use ( $depth ): string {
                $decoded = rawurldecode( $value[0] );
                return $decoded !== $value[0] && self::without_logins_in_url( $decoded, $depth - 1 ) !== $decoded ? Text_Redactor::MASK : $value[0];
            },
            $text
        );
    }
}
