<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Givewp_Rest {

    protected static $givewp_ns = '/givewp/v3';

    protected static $givewp_max_per_page = 100;

    public function get_category() {
        return 'givewp';
    }

    protected function require_givewp(): void {
        if ( ! class_exists( '\\Give\\Framework\\Permissions\\UserPermission' ) ) {
            throw new \RuntimeException( 'GiveWP is not active on this site, or is older than the 4.x versions whose givewp/v3 REST API these tools use. Install and activate GiveWP.' );
        }
    }

    protected static function parse_givewp_id( $value, string $label ): int {
        $id = is_int( $value ) ? $value : ( is_string( $value ) ? self::digits( $value ) : -1 );
        if ( $id > 0 ) {
            return $id;
        }
        throw new \InvalidArgumentException( sprintf( '%s must be a whole number above 0, got: %s', $label, wp_json_encode( $value ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    protected static function sent( array $arguments, string $field ): bool {
        return array_key_exists( $field, $arguments ) && null !== $arguments[ $field ];
    }

    protected static function refuse_non_list( array $arguments, string $name, string $item, string $nothing ): void {
        if ( ! self::sent( $arguments, $name ) ) {
            return;
        }
        $value = $arguments[ $name ];
        if ( ! is_array( $value ) || array_values( $value ) !== $value ) {
            throw new \InvalidArgumentException( sprintf( '%1$s must be a list, not %2$s. %3$s', $name, is_array( $value ) ? 'an object' : wp_json_encode( $value ), $nothing ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $checks = array(
            'text'           => static function ( $v ): bool {
                return is_string( $v );
            },
            'an object'      => static function ( $v ): bool {
                return is_array( $v ) && ( array() === $v || array_values( $v ) !== $v );
            },
            'a whole number' => static function ( $v ): bool {
                return is_int( $v ) || ( is_string( $v ) && 1 === preg_match( '/^\d+$/', $v ) );
            },
        );
        foreach ( $value as $index => $entry ) {
            if ( ! $checks[ $item ]( $entry ) ) {
                throw new \InvalidArgumentException( sprintf( 'Item %1$d of %2$s must be %3$s. %4$s', $index, $name, $item, $nothing ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
    }

    protected static function refuse_non_text( array $arguments, array $names, string $nothing ): void {
        foreach ( $names as $name ) {
            if ( self::sent( $arguments, $name ) && ( ! is_scalar( $arguments[ $name ] ) || is_bool( $arguments[ $name ] ) ) ) {
                throw new \InvalidArgumentException( sprintf( '%1$s must be text, not %2$s. %3$s', $name, is_bool( $arguments[ $name ] ) ? 'true or false' : 'a list or object', $nothing ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
    }

    protected static function wants_sensitive( array $arguments ): bool {
        return self::boolean_arg( $arguments, 'include_sensitive_data', false, 'Nothing was read.' );
    }

    protected static function sensitive_property(): array {
        return array(
            'include_sensitive_data' => array(
                'type'        => 'boolean',
                'description' => 'true returns donor details in full (email, phone, address, last name, IP address, purchase key, an anonymous donor\'s name), which GiveWP allows only to a user who may view donations (donors: who may view reports). Default false: redacted, GiveWP\'s own default.',
            ),
        );
    }

    protected static function read_params( bool $sensitive, string $kind ): array {
        return array(
            'includeSensitiveData'                                     => $sensitive,
            'donation' === $kind ? 'anonymousDonations' : 'anonymousDonors' => $sensitive ? 'include' : 'redact',
        );
    }

    protected static function sensitive_fields( bool $sensitive ): array {
        if ( $sensitive ) {
            return array( 'sensitive_data' => 'included' );
        }
        return array(
            'sensitive_data'      => 'redacted',
            'sensitive_data_note' => 'Donor details are redacted, as GiveWP does by default: email, phone, address, IP address and purchase key are empty, the last name is its initial, and an anonymous donor\'s name and donor id are hidden. Send include_sensitive_data: true to read them.',
        );
    }

    protected function givewp_find( string $route, array $params = array() ): ?array {
        $response = $this->givewp_dispatch( 'GET', $route, $params, true );
        if ( null === $response ) {
            return null;
        }
        $data = $response->get_data();
        return is_array( $data ) ? self::strip_links( $data ) : array();
    }

    protected function givewp_list( string $route, array $params ): array {
        $response = $this->givewp_dispatch( 'GET', $route, $params, false );
        $data     = null === $response ? array() : $response->get_data();
        $items    = array();
        foreach ( is_array( $data ) ? $data : array() as $item ) {
            if ( is_array( $item ) ) {
                $items[] = self::strip_links( $item );
            }
        }
        $headers = null === $response ? array() : $response->get_headers();
        $total   = isset( $headers['X-WP-Total'] ) ? (int) $headers['X-WP-Total'] : count( $items );
        $pages   = isset( $headers['X-WP-TotalPages'] ) ? (int) $headers['X-WP-TotalPages'] : ( $total > 0 ? 1 : 0 );
        if ( array() === $items && 0 === $total && (int) ( $params['page'] ?? 1 ) > 1 ) {
            $total = $this->givewp_list( $route, array_merge( $params, array( 'page' => 1, 'per_page' => 1 ) ) )['total'];
            $pages = (int) ceil( $total / max( 1, (int) ( $params['per_page'] ?? 30 ) ) );
        }
        return array(
            'items'       => $items,
            'total'       => $total,
            'total_pages' => $pages,
        );
    }

    protected function givewp_write( string $method, string $route, array $body = array() ) {
        $response = $this->givewp_dispatch( $method, $route, $body, false );
        return null === $response ? null : $response->get_data();
    }

    private static function whole_number( $value ): int {
        if ( is_int( $value ) ) {
            return $value;
        }
        if ( is_string( $value ) ) {
            return self::digits( $value );
        }
        if ( is_float( $value ) && $value >= 0 && $value < PHP_INT_MAX && floor( $value ) === $value ) {
            return (int) $value;
        }
        return -1;
    }

    private static function digits( string $value ): int {
        if ( 1 !== preg_match( '/^\d+$/', $value ) ) {
            return -1;
        }
        $number = (int) $value;
        $plain  = ltrim( $value, '0' );
        return (string) $number === ( '' === $plain ? '0' : $plain ) ? $number : -1;
    }

    private function givewp_dispatch( string $method, string $route, array $params, bool $null_on_404 ) {
        $full     = self::$givewp_ns . $route;
        $request  = self::build_rest_request( $method, $full, $params );
        $response = rest_ensure_response( rest_do_request( $request ) );
        $status   = (int) $response->get_status();
        if ( $null_on_404 && 404 === $status ) {
            return null;
        }
        if ( ! $response->is_error() ) {
            $response->set_data( self::wire_data( $response->get_data() ) );
            return $response;
        }
        $data = $response->get_data();
        if ( is_array( $data ) && isset( $data['code'], $data['message'], $data['data'] ) && is_string( $data['message'] ) && ! isset( $data['error'] ) ) {
            throw self::rest_error_exception( $response->as_error(), 'GiveWP refused: ' );
        }
        $message = '';
        if ( is_string( $data ) ) {
            $message = trim( $data );
        } elseif ( is_array( $data ) ) {
            $parts   = array_filter(
                array( $data['message'] ?? '', $data['error'] ?? '' ),
                static function ( $part ): bool {
                    return is_string( $part ) && '' !== trim( $part );
                }
            );
            $message = implode( ': ', $parts );
        }
        if ( '' === $message ) {
            $message = self::rest_status_message( $method, $full, $response );
        }
        throw new \RuntimeException( 'GiveWP refused: ' . $message, self::refusal_code( $status ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function wire_data( $data ) {
        if ( ! is_array( $data ) && ! is_object( $data ) ) {
            return $data;
        }
        $json = wp_json_encode( $data );
        if ( ! is_string( $json ) ) {
            return $data;
        }
        $decoded = json_decode( $json, true );
        return null === $decoded ? $data : $decoded;
    }

    protected static function strip_links( array $item ): array {
        unset( $item['_links'], $item['_embedded'] );
        return $item;
    }

    protected static function paging( array $arguments ): array {
        $page     = isset( $arguments['page'] ) && is_numeric( $arguments['page'] ) ? max( 1, (int) $arguments['page'] ) : 1;
        $per_page = isset( $arguments['per_page'] ) && is_numeric( $arguments['per_page'] ) ? (int) $arguments['per_page'] : 30;
        return array(
            'page'     => $page,
            'per_page' => min( self::$givewp_max_per_page, max( 1, $per_page ) ),
        );
    }

    protected static function paging_properties(): array {
        return array(
            'page'     => array(
                'type'        => 'integer',
                'description' => 'Page number, 1-based. Default 1.',
            ),
            'per_page' => array(
                'type'        => 'integer',
                'description' => 'Items per page, 1-100. Default 30.',
            ),
        );
    }

    protected static function mode_property(): array {
        return array(
            'mode' => array(
                'type'        => 'string',
                'enum'        => array( 'live', 'test' ),
                'description' => 'live (default) reads real payments; test reads those made in GiveWP\'s test mode. GiveWP keeps the two apart: a site taking test donations shows none in live mode.',
            ),
        );
    }

    protected function mode_of( array $arguments ): string {
        $mode = isset( $arguments['mode'] ) && is_string( $arguments['mode'] ) && '' !== $arguments['mode'] ? $arguments['mode'] : 'live';
        $this->refuse_unless_one_of( 'mode', $mode, array( 'live', 'test' ), $mode, 'live or test' );
        return $mode;
    }

    protected function test_mode_note( string $route, array $params, string $what ): ?string {
        $params['mode']     = 'test';
        $params['page']     = 1;
        $params['per_page'] = 1;
        $test               = $this->givewp_list( $route, $params );
        if ( $test['total'] < 1 ) {
            return null;
        }
        return sprintf( 'No live-mode %1$s match, and test mode holds %2$d: send mode: "test" to read them.', $what, $test['total'] );
    }

    protected static function parse_givewp_ids( $value, string $label ): array {
        if ( ! is_array( $value ) || array() === $value ) {
            throw new \InvalidArgumentException( sprintf( '%s must be a non-empty list of ids.', $label ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $ids = array();
        foreach ( $value as $id ) {
            $ids[] = self::parse_givewp_id( $id, $label . ' item' );
        }
        return array_values( array_unique( $ids ) );
    }

    protected static function changed_fields( array $before, array $after, array $ignore = array() ): array {
        $changed = array();
        foreach ( array_unique( array_merge( array_keys( $before ), array_keys( $after ) ) ) as $key ) {
            if ( in_array( $key, $ignore, true ) ) {
                continue;
            }
            if ( wp_json_encode( $before[ $key ] ?? null ) !== wp_json_encode( $after[ $key ] ?? null ) ) {
                $changed[] = (string) $key;
            }
        }
        return $changed;
    }

    protected static function hint( string $tool, string $format ): string {
        return Post_Type_Tool_Hint::may_reach( $tool ) ? ' ' . sprintf( $format, $tool ) : '';
    }
}
