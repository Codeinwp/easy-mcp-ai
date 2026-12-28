<?php

namespace Easy_MCP_AI\Tools\Eps_301_Redirects;

use Easy_MCP_AI\Ascii;
use Easy_MCP_AI\MCP\Public_Path;
use Easy_MCP_AI\Tools\Redirection\Protected_Sources;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Redirect_Rules {

    const OFF = 'inactive';

    const HIDDEN = '404';

    const MAX_LENGTH = 1024;

    const MAX_PER_PAGE = 200;

    const FUNCTIONS = array( 'get_all', 'get_redirect', '_save_redirects', '_delete' );

    public static function require_plugin(): void {
        if ( ! class_exists( 'EPS_Redirects' ) ) {
            throw new \RuntimeException( 'The 301 Redirects plugin is not active on this site.' );
        }
        foreach ( self::FUNCTIONS as $function ) {
            if ( ! method_exists( 'EPS_Redirects', $function ) ) {
                throw new \RuntimeException( sprintf( 'This version of 301 Redirects has no EPS_Redirects::%s(), which its redirects are read or saved with. Nothing was changed.', $function ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        $capability = apply_filters( 'eps_301_redirects_capability', 'manage_options' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the plugin's own filter, read as its screen reads it.
        if ( ! current_user_can( $capability ) ) {
            throw new \RuntimeException( 'This site lets only users with another capability manage the redirects of 301 Redirects (its filter eps_301_redirects_capability). Nothing was changed.' );
        }
    }

    public static function all(): array {
        $rows = \EPS_Redirects::get_all();
        self::refuse_failed_read();
        $rules = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row ) {
            $rule = self::rule( $row );
            if ( self::HIDDEN !== $rule['status'] ) {
                $rules[] = $rule;
            }
        }
        return $rules;
    }

    public static function find( int $id ): ?array {
        $row = \EPS_Redirects::get_redirect( $id );
        self::refuse_failed_read();
        if ( ! is_object( $row ) ) {
            return null;
        }
        $rule = self::rule( $row );
        return self::HIDDEN === $rule['status'] ? null : $rule;
    }

    public static function save( array $fields, ?int $id = null ): array {
        $ids   = \EPS_Redirects::_save_redirects( array( array( 'id' => $id ) + $fields ) );
        $saved = null !== $id ? $id : (int) ( is_array( $ids ) ? reset( $ids ) : 0 );
        if ( $saved < 1 ) {
            throw new \RuntimeException( '301 Redirects did not store the redirect: it returned no ID for it. Check Settings › 301 Redirects before trying again.' );
        }
        $rule = self::find( $saved );
        if ( null === $id && null !== $rule && ! self::holds( $rule, $fields ) && '0' !== $rule['url_to']
            && (string) url_to_postid( $fields['url_to'] ) === $rule['url_to'] && self::holds( $rule, array( 'url_to' => $rule['url_to'] ) + $fields ) ) {
            \EPS_Redirects::_save_redirects( array( array( 'id' => $saved ) + $fields ) );
            $rule = self::find( $saved );
        }
        if ( null === $rule || ! self::holds( $rule, $fields ) ) {
            throw new \RuntimeException( sprintf( '301 Redirects did not store redirect %d as asked. Check it under Settings › 301 Redirects before trying again.', $saved ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $rule;
    }

    public static function delete( int $id ): void {
        $delete = \Closure::bind(
            static function ( int $id ): void {
                \EPS_Redirects::_delete( $id );
            },
            null,
            \EPS_Redirects::class
        );
        $delete( $id );
    }

    public static function redirect( array $rule ): array {
        $source  = html_entity_decode( $rule['url_from'] );
        $enabled = self::OFF !== $rule['status'];
        return array(
            'id'             => $rule['id'],
            'source'         => '/' . $source,
            'source_url'     => rtrim( home_url(), '/' ) . '/' . $source,
            'target'         => self::served_target( $rule ),
            'target_post_id' => self::target_post( $rule ),
            'code'           => $enabled ? (int) $rule['status'] : null,
            'enabled'        => $enabled,
            'hits'           => $rule['count'],
        );
    }

    public static function key( string $url_from ): string {
        return Ascii::lower( rtrim( self::home_path() . '/' . trim( self::decoded( $url_from ) ), '/' ) );
    }

    public static function request_key( string $address ): string {
        return rtrim( trim( Ascii::lower( sanitize_text_field( urldecode( $address ) ) ) ), '/' );
    }

    public static function stored_source( string $source ): string {
        return trim( ltrim( str_replace( home_url() . '/', '', $source ), '/' ) );
    }

    public static function stored_target( string $target ): string {
        return self::decoded( $target ) === $target ? $target : str_replace( array( '%', '+', '&' ), array( '%25', '%2B', '%26' ), $target );
    }

    public static function target( array $rule ): ?string {
        $post_id = self::target_post( $rule );
        if ( null === $post_id ) {
            return self::decoded( $rule['url_to'] );
        }
        $url = $post_id > 0 && get_post( $post_id ) ? get_permalink( $post_id ) : false;
        return is_string( $url ) ? $url : null;
    }

    public static function target_post( array $rule ): ?int {
        return 'url' !== $rule['type'] || is_numeric( $rule['url_to'] ) ? (int) $rule['url_to'] : null;
    }

    public static function own_address( string $address ): ?string {
        $address = explode( '#', $address, 2 )[0];
        if ( '' === $address || preg_match( '#^/(?!/)#', $address ) ) {
            return $address;
        }
        $host = wp_parse_url( $address, PHP_URL_HOST );
        if ( ! is_string( $host ) || ! Protected_Sources::is_own_host( $host ) || self::port( $address ) !== self::port( home_url() ) ) {
            return null;
        }
        $rest = (string) preg_replace( '#^[^/]*//[^/?]*#', '', $address );
        return '' === $rest || '/' !== $rest[0] ? '/' . $rest : $rest;
    }

    private static function port( string $url ): ?int {
        $port   = wp_parse_url( $url, PHP_URL_PORT );
        $scheme = wp_parse_url( $url, PHP_URL_SCHEME ) ?? wp_parse_url( home_url(), PHP_URL_SCHEME );
        return is_int( $port ) && ( 'https' === strtolower( (string) $scheme ) ? 443 : 80 ) !== $port ? $port : null;
    }

    public static function home_path(): string {
        $path = wp_parse_url( home_url(), PHP_URL_PATH );
        return is_string( $path ) ? rtrim( $path, '/' ) : '';
    }

    public static function protected_page( string $url_from ): ?array {
        $pages = Protected_Sources::pages();
        $key   = self::key( $url_from );
        $parts = explode( '?', $key, 2 );
        $path  = rtrim( $parts[0], '/' );
        if ( self::request_key( $pages['home'] ) === $key ) {
            return array( 'page' => 'the home page', 'address' => $pages['home'] );
        }
        foreach ( $pages['sign_in'] as $address ) {
            if ( self::request_key( $address ) === $path ) {
                return array( 'page' => 'the sign-in page', 'address' => $address );
            }
        }
        if ( '' !== $pages['short'] && ( self::request_key( $pages['short'] ) === $path || Public_Path::answers( $key ) ) ) {
            return array( 'page' => 'the MCP address', 'address' => $pages['short'] );
        }
        foreach ( $pages['rest'] as $address ) {
            $rest = self::request_key( $address );
            if ( $rest === $path || 0 === strpos( $path, $rest . '/' ) ) {
                return array( 'page' => 'the REST API', 'address' => $address );
            }
        }
        $query = array();
        parse_str( $parts[1] ?? '', $query );
        return array_key_exists( 'rest_route', $query ) ? array( 'page' => 'the REST API', 'address' => $pages['home'] . '?rest_route=' ) : null;
    }

    public static function warnings( array $rule ): array {
        if ( self::OFF === $rule['status'] ) {
            return array();
        }
        $warnings = array();
        $running  = self::running();
        $key      = self::key( $rule['url_from'] );
        $runs     = $running[ $key ][0] ?? $rule;
        if ( $runs['id'] !== $rule['id'] ) {
            $warnings[] = sprintf( 'Redirect %1$d has the same source and is newer, so visitors get that one and redirect %2$d never runs.', $runs['id'], $rule['id'] );
        } else {
            foreach ( array_slice( $running[ $key ] ?? array(), 1 ) as $older ) {
                $warnings[] = sprintf( 'Redirect %1$d has the same source and is older, so it no longer runs: visitors get redirect %2$d.', $older['id'], $rule['id'] );
            }
            if ( self::loops( $rule, $running ) ) {
                $warnings[] = sprintf( 'Redirect %d leads back to an address that is redirected again, so visitors loop until the browser gives up.', $rule['id'] );
            }
        }
        return array_merge( $warnings, self::target_warnings( $rule ) );
    }

    private static function target_warnings( array $rule ): array {
        $post_id = self::target_post( $rule );
        $target  = self::target( $rule );
        if ( null === $target ) {
            return array( sprintf( 'Post %d, the target, no longer exists, so visitors are sent to an empty address.', $post_id ) );
        }
        $warnings = array();
        $status   = null !== $post_id ? get_post_status( $post_id ) : 'publish';
        if ( 'publish' !== $status ) {
            $warnings[] = sprintf( 'Post %1$d, the target, is not published (its status is "%2$s"), so visitors do not see it.', $post_id, $status );
        }
        if ( self::query( $rule ) && preg_match( '/[?#]/', $target ) ) {
            $warnings[] = '301 Redirects adds the query of the source after a "?" to the target, which has a query or a fragment of its own. See `target` for the address visitors are sent to.';
        }
        return $warnings;
    }

    private static function running(): array {
        $running = array();
        foreach ( self::all() as $rule ) {
            if ( self::OFF !== $rule['status'] ) {
                $running[ self::key( $rule['url_from'] ) ][] = $rule;
            }
        }
        return $running;
    }

    private static function loops( array $rule, array $running ): bool {
        $asked = array( self::key( $rule['url_from'] ) => true );
        while ( true ) {
            $address = self::own_address( (string) self::served_target( $rule ) );
            if ( null === $address || '' === $address ) {
                return false;
            }
            $key = self::request_key( $address );
            if ( isset( $asked[ $key ] ) ) {
                return true;
            }
            if ( ! isset( $running[ $key ] ) ) {
                return false;
            }
            $asked[ $key ] = true;
            $rule          = $running[ $key ][0];
        }
    }

    private static function served_target( array $rule ): ?string {
        $target = self::target( $rule );
        $query  = self::query( $rule );
        return null === $target || '' === $query ? $target : $target . '?' . $query;
    }

    private static function query( array $rule ): string {
        $query = explode( '?', Ascii::lower( trim( self::decoded( $rule['url_from'] ) ) ) )[1] ?? '';
        return '0' === $query ? '' : $query;
    }

    private static function decoded( string $address ): string {
        return urldecode( html_entity_decode( $address ) );
    }

    private static function holds( array $rule, array $fields ): bool {
        return self::stored_source( $fields['url_from'] ) === $rule['url_from']
            && $fields['url_to'] === $rule['url_to']
            && $fields['type'] === $rule['type']
            && $fields['status'] === $rule['status'];
    }

    private static function rule( object $row ): array {
        return array(
            'id'       => (int) ( $row->id ?? 0 ),
            'url_from' => (string) ( $row->url_from ?? '' ),
            'url_to'   => (string) ( $row->url_to ?? '' ),
            'type'     => (string) ( $row->type ?? 'url' ),
            'status'   => (string) ( $row->status ?? '' ),
            'count'    => (int) ( $row->count ?? 0 ),
        );
    }

    private static function refuse_failed_read(): void {
        global $wpdb;
        if ( '' !== (string) $wpdb->last_error ) {
            throw new \RuntimeException( 'The redirects of 301 Redirects could not be read from the database. Open Settings › 301 Redirects in wp-admin to check the plugin.' );
        }
    }
}
