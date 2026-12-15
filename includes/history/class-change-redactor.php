<?php
namespace Easy_MCP_AI\History;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Change_Redactor {
    const MAX_BYTES = 262144;

    const MASK = '[REDACTED]';

    private static $exact_keys = array(
        'user_pass', 'user_activation_key', 'session_tokens', 'user_email',
        'customer_ip_address', 'customer_user_agent',
    );

    private static $substring_keys = array(
        '_secret', '_token', 'api_key', 'apikey', 'password', 'secret',
    );

    private static $pattern_keys = '/pass|token|private|_hash$|api_?key/';

    private static $sensitive_option_names = array(
        'ninja_forms_settings',
        'srfm_security_settings_options',
        'nexter_extra_ext_options',
        'nexter_site_security',
    );

    private static $address_blocks = array( 'billing', 'shipping' );

    private static $address_personal_keys = array(
        'first_name', 'last_name', 'company',
        'address_1', 'address_2', 'postcode',
        'email', 'phone',
    );

    private static $address_flat_pattern =
        '/^_?(?:billing|shipping)_(?:first_name|last_name|company|address_1|address_2|address_index|postcode|email|phone)$/';

    private static $table_personal_columns = array(
        'wc_orders'           => array( 'ip_address', 'user_agent' ),
        'wc_order_addresses'  => array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'postcode', 'email', 'phone' ),
    );

    private static $sensitive_option_prefixes = array(
        'ppcp-bearer', 'wdkit_auth_',
    );

    public static function redact_for_table( $value, $table ) {
        $columns = self::personal_columns_for( $table );
        if ( ! $columns || ! is_array( $value ) ) {
            return self::redact( $value );
        }
        $out = array();
        foreach ( $value as $k => $v ) {
            $out[ $k ] = in_array( \Easy_MCP_AI\Ascii::lower( (string) $k ), $columns, true ) ? self::MASK : $v;
        }
        return self::redact( $out );
    }

    private static function personal_columns_for( $table ) {
        $table = \Easy_MCP_AI\Ascii::lower( (string) $table );
        if ( '' === $table ) {
            return array();
        }
        $map = self::$table_personal_columns;
        if ( function_exists( 'apply_filters' ) ) {
            $filtered = \apply_filters( 'easy_mcp_ai_change_log_table_personal_columns', $map );
            if ( is_array( $filtered ) ) {
                $map = $filtered;
            }
        }
        foreach ( $map as $name => $columns ) {
            $name = \Easy_MCP_AI\Ascii::lower( (string) $name );
            if ( $table === $name || substr( $table, -strlen( '_' . $name ) ) === '_' . $name ) {
                return array_map(
                    static function ( $column ): string {
                        return \Easy_MCP_AI\Ascii::lower( (string) $column );
                    },
                    (array) $columns
                );
            }
        }
        return array();
    }

    public static function redact( $value ) {
        $value = \Easy_MCP_AI\Nested_Secrets::for_record( $value );
        if ( ! is_array( $value ) ) {
            return array( 'value' => $value, 'truncated' => false, 'size_bytes' => is_string( $value ) ? strlen( $value ) : 0 );
        }
        $truncated = false;
        $size      = 0;
        $blocks   = self::address_blocks();
        $personal = self::address_personal_keys();
        $out      = self::walk( $value, $truncated, $size, '', $blocks, $personal );
        return array( 'value' => $out, 'truncated' => $truncated, 'size_bytes' => $size );
    }

    private static function walk( $value, &$truncated, &$size, $parent_key = '', $blocks = null, $personal = null ) {
        if ( is_array( $value ) ) {
            if ( null === $blocks ) {
                $blocks = self::address_blocks();
            }
            if ( null === $personal ) {
                $personal = self::address_personal_keys();
            }
            $in_address = in_array( (string) $parent_key, $blocks, true );

            $old_pair = isset( $value['key'] ) && is_string( $value['key'] ) && array_key_exists( 'value', $value ) && self::is_sensitive( $value['key'] );

            $out = array();
            foreach ( $value as $k => $v ) {
                $key = (string) $k;
                if ( self::is_sensitive( $key ) || ( $old_pair && 'value' === $key ) ) {
                    $out[ $k ] = self::MASK;
                    continue;
                }
                if ( $in_address && in_array( $key, $personal, true ) ) {
                    $out[ $k ] = self::MASK;
                    continue;
                }
                $out[ $k ] = self::walk( $v, $truncated, $size, $key, $blocks, $personal );
            }
            return $out;
        }
        if ( is_string( $value ) ) {
            $len   = strlen( $value );
            $size += $len;
            if ( $len > self::MAX_BYTES ) {
                $truncated = true;
                return substr( $value, 0, self::MAX_BYTES );
            }
        }
        return $value;
    }

    private static function address_blocks() {
        $list = self::$address_blocks;
        if ( function_exists( 'apply_filters' ) ) {
            $filtered = \apply_filters( 'easy_mcp_ai_change_log_address_blocks', $list );
            if ( is_array( $filtered ) ) {
                $list = $filtered;
            }
        }
        return array_map( 'strval', $list );
    }

    private static function address_personal_keys() {
        $list = self::$address_personal_keys;
        if ( function_exists( 'apply_filters' ) ) {
            $filtered = \apply_filters( 'easy_mcp_ai_change_log_address_personal_keys', $list );
            if ( is_array( $filtered ) ) {
                $list = $filtered;
            }
        }
        return array_map( 'strval', $list );
    }

    public static function key_is_sensitive( $key ) {
        return self::is_sensitive( (string) $key );
    }

    public static function user_meta_key_is_secret( string $key ): bool {
        return self::key_is_sensitive( $key ) || \Easy_MCP_AI\Tools\Users\Get_User_Meta::is_auth_sensitive( $key );
    }

    public static function redact_retained_row( array $row ): array {
        if ( in_array( $row['object_type'] ?? '', array( 'option', 'site_option', 'db_row' ), true ) ) {
            return self::member_store_row( $row );
        }
        if ( 'user_meta' !== ( $row['object_type'] ?? '' ) ) {
            return $row;
        }
        $parts = explode( ':', (string) ( $row['object_id'] ?? '' ), 2 );
        if ( ! isset( $parts[1] ) || ! self::user_meta_key_is_secret( $parts[1] ) ) {
            return $row;
        }
        foreach ( array( 'before_value', 'after_value' ) as $side ) {
            if ( isset( $row[ $side ] ) && '' !== $row[ $side ] ) {
                $row[ $side ] = (string) wp_json_encode( array( 'value' => self::MASK ) );
            }
        }
        return $row;
    }

    private static function member_store_row( array $row ): array {
        foreach ( array( 'before_value', 'after_value' ) as $side ) {
            $stored = isset( $row[ $side ] ) && is_string( $row[ $side ] ) ? json_decode( $row[ $side ], true ) : null;
            if ( ! is_array( $stored ) ) {
                continue;
            }
            $masked = 'db_row' === $row['object_type']
                ? self::member_store_image( (string) ( $row['object_subtype'] ?? '' ), $stored )
                : ( null === \Easy_MCP_AI\Credential_Options::member_store( (string) ( $row['object_id'] ?? '' ) ) ? $stored : self::member_store_side( (string) $row['object_id'], $stored ) );
            if ( $masked !== $stored ) {
                $row[ $side ] = (string) wp_json_encode( $masked );
            }
        }
        return $row;
    }

    private static function member_store_image( string $table, array $image ): array {
        $table = \Easy_MCP_AI\Ascii::lower( $table );
        if ( 1 === preg_match( '/^(?:\d+_)?options\z/', $table ) ) {
            list( $name, $value ) = array( 'option_name', 'option_value' );
        } elseif ( 'sitemeta' === $table ) {
            list( $name, $value ) = array( 'meta_key', 'meta_value' );
        } else {
            return $image;
        }
        if ( ! isset( $image[ $name ] ) || ! array_key_exists( $value, $image ) ) {
            return $image;
        }
        $image[ $value ] = \Easy_MCP_AI\Credential_Options::scrub_stored( (string) $image[ $name ], $image[ $value ] )[0];
        return $image;
    }

    public static function member_store_side( string $option, array $side ): array {
        if ( ! array_key_exists( 'value', $side ) ) {
            return $side;
        }
        $path  = isset( $side['path'] ) && is_array( $side['path'] ) ? array_values( $side['path'] ) : array();
        $whole = $side['value'];
        foreach ( array_reverse( $path ) as $key ) {
            $whole = array( $key => $whole );
        }
        $whole         = \Easy_MCP_AI\Credential_Options::scrub_stored( $option, $whole )[0];
        $side['value'] = Change_Recorder::option_slice( $whole, $path );
        return $side;
    }

    public static function option_name_is_sensitive( $name ) {
        if ( \Easy_MCP_AI\Credential_Options::is_credential( (string) $name ) ) {
            return true;
        }
        $name = \Easy_MCP_AI\Ascii::lower( (string) $name );
        if ( self::is_sensitive( $name ) ) {
            return true;
        }
        if ( '_key' === substr( $name, -4 ) ) {
            return true;
        }
        $known = (array) \apply_filters( 'easy_mcp_ai_change_log_sensitive_option_names', self::$sensitive_option_names );
        foreach ( $known as $entry ) {
            if ( \Easy_MCP_AI\Ascii::lower( (string) $entry ) === $name ) {
                return true;
            }
        }
        foreach ( self::$sensitive_option_prefixes as $prefix ) {
            if ( 0 === strpos( $name, \Easy_MCP_AI\Ascii::lower( $prefix ) ) ) {
                return true;
            }
        }
        return false;
    }

    private static function is_sensitive( $key ) {
        $lc = \Easy_MCP_AI\Ascii::lower( (string) $key );
        if ( in_array( $lc, self::$exact_keys, true ) ) {
            return true;
        }
        foreach ( self::$substring_keys as $needle ) {
            if ( strpos( $lc, $needle ) !== false ) {
                return true;
            }
        }
        if ( preg_match( self::$address_flat_pattern, $lc ) ) {
            return true;
        }
        return (bool) preg_match( self::$pattern_keys, $lc ) || \Easy_MCP_AI\Credential_Names::is_server_or_service_key( (string) $key );
    }
}
