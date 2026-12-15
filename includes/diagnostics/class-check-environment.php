<?php

namespace Easy_MCP_AI\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Check_Environment {

    const MIN_EXECUTION_TIME = 60;

    const MIN_MEMORY_BYTES = 134217728;

    const MIN_MEMORY_BYTES_WITHOUT_OPCACHE = 201326592;

    const ADVISED_MEMORY_BYTES = 268435456;

    const FAILURE_WINDOW = 604800;

    const MIN_POST_MAX_SIZE = 8388608;
    const MIN_INPUT_VARS    = 1000;

    const KEY_PLACEHOLDER = 'put your unique phrase here';

    public static function run() {
        return array(
            self::evaluate_max_execution_time( (int) ini_get( 'max_execution_time' ) ),
            self::evaluate_memory_limit( self::rest_memory_limit_bytes(), \Easy_MCP_AI\Memory_Failures::opcache_enabled(), \Easy_MCP_AI\Memory_Failures::read()['recent'] ),
            self::evaluate_input_limits(
                self::bytes_from_ini( ini_get( 'post_max_size' ) ),
                (int) ini_get( 'max_input_vars' )
            ),
            self::evaluate_cipher_support( self::cipher_available() ),
            self::evaluate_auth_keys(
                defined( 'SECURE_AUTH_KEY' ) ? SECURE_AUTH_KEY : '',
                defined( 'SECURE_AUTH_SALT' ) ? SECURE_AUTH_SALT : '',
                self::undecryptable_credentials()
            ),
        );
    }

    public static function evaluate_max_execution_time( $seconds ) {
        $label = __( 'PHP max execution time', 'easy-mcp-ai' );

        if ( 0 === (int) $seconds ) {
            return Diagnostic_Result::pass( 'g1', Diagnostic_Result::TIER_WARNING, $label, __( 'No limit set.', 'easy-mcp-ai' ), array( 'max_execution_time' => 0 ) );
        }

        if ( (int) $seconds < self::MIN_EXECUTION_TIME ) {
            return Diagnostic_Result::warn(
                'g1',
                Diagnostic_Result::TIER_WARNING,
                $label,
                sprintf(
                    /* translators: %d: configured max_execution_time in seconds. */
                    __( 'Set to %d seconds. Writing a large page or post through MCP can exceed this and fail midway.', 'easy-mcp-ai' ),
                    (int) $seconds
                ),
                __( 'Raise max_execution_time to 60 seconds or more in php.ini, or ask your host to.', 'easy-mcp-ai' ),
                array( 'max_execution_time' => (int) $seconds )
            );
        }

        return Diagnostic_Result::pass( 'g1', Diagnostic_Result::TIER_WARNING, $label, sprintf( '%ds', (int) $seconds ), array( 'max_execution_time' => (int) $seconds ) );
    }

    public static function rest_memory_limit_bytes() {
        $captured = isset( $GLOBALS['easy_mcp_ai_ini_memory_limit'] )
            ? (string) $GLOBALS['easy_mcp_ai_ini_memory_limit']
            : '';

        if ( '' !== $captured ) {
            return self::bytes_from_ini( $captured );
        }

        return self::bytes_from_ini( ini_get( 'memory_limit' ) );
    }

    public static function bytes_from_ini( $value ) {
        return self::parse_ini_bytes( $value );
    }

    public static function unanswered_memory_failures( $bytes, $opcache, array $failures, $now ) {
        return array_values(
            array_filter(
                $failures,
                static function ( array $failure ) use ( $bytes, $opcache, $now ) {
                    return $failure['at'] > $now - self::FAILURE_WINDOW && $failure['at'] <= $now && $failure['limit'] >= (int) $bytes && ( $failure['opcache'] || ! $opcache );
                }
            )
        );
    }

    public static function evaluate_memory_limit( $bytes, $opcache = true, array $failures = array(), $now = null ) {
        $label    = __( 'PHP memory limit', 'easy-mcp-ai' );
        $bytes    = (int) $bytes;
        $evidence = array(
            'memory_limit' => $bytes < 0 ? -1 : $bytes,
            'opcache'      => (bool) $opcache,
        );

        if ( $bytes < 0 ) {
            return Diagnostic_Result::pass( 'g2', Diagnostic_Result::TIER_WARNING, $label, __( 'No limit set.', 'easy-mcp-ai' ), $evidence );
        }

        $failed = self::unanswered_memory_failures( $bytes, (bool) $opcache, $failures, null === $now ? time() : (int) $now );
        $detail = array();
        if ( $bytes < self::MIN_MEMORY_BYTES ) {
            $detail[] = sprintf(
                /* translators: %s: configured memory limit, e.g. "64M". */
                __( 'Set to %s. Listing the full tool set can exhaust this on sites with many plugin abilities.', 'easy-mcp-ai' ),
                \size_format( $bytes )
            );
        } elseif ( ! $opcache && $bytes < self::MIN_MEMORY_BYTES_WITHOUT_OPCACHE ) {
            $detail[] = sprintf(
                /* translators: %s: configured memory limit, e.g. "128 MB". */
                __( 'Set to %s with OPcache off. Without OPcache PHP compiles every file on each request, and requests from AI clients can run out of memory on a site with large plugins.', 'easy-mcp-ai' ),
                \size_format( $bytes )
            );
        }
        if ( array() !== $failed ) {
            $latest                    = end( $failed );
            $evidence['failures']      = count( $failed );
            $evidence['last_failure']  = $latest['at'];
            $evidence['failure_limit'] = $latest['limit'];
            $date                      = \wp_date( \get_option( 'date_format', 'Y-m-d' ), $latest['at'] );
            $sentence = count( $failures ) >= \Easy_MCP_AI\Memory_Failures::RECENT
                /* translators: 1: number of requests, 2: a date, 3: a memory limit, e.g. "128 MB". */
                ? _n(
                    'At least %1$d request to this plugin ran out of memory in the last 7 days, on %2$s at a limit of %3$s.',
                    'At least %1$d requests to this plugin ran out of memory in the last 7 days, the latest on %2$s at a limit of %3$s.',
                    count( $failed ),
                    'easy-mcp-ai'
                )
                /* translators: 1: number of requests, 2: a date, 3: a memory limit, e.g. "128 MB". */
                : _n(
                    '%1$d request to this plugin ran out of memory in the last 7 days, on %2$s at a limit of %3$s.',
                    '%1$d requests to this plugin ran out of memory in the last 7 days, the latest on %2$s at a limit of %3$s.',
                    count( $failed ),
                    'easy-mcp-ai'
                );
            $detail[] = sprintf( $sentence, count( $failed ), $date, \size_format( $latest['limit'] ) );
        }

        if ( array() === $detail ) {
            return Diagnostic_Result::pass( 'g2', Diagnostic_Result::TIER_WARNING, $label, \size_format( $bytes ), $evidence );
        }

        $raise = $bytes < self::ADVISED_MEMORY_BYTES
            ? __( 'Raise memory_limit to 256M, or set WP_MEMORY_LIMIT to 256M in wp-config.php.', 'easy-mcp-ai' )
            : sprintf(
                /* translators: %s: the current memory limit as PHP writes it, e.g. "512M". */
                __( 'Raise memory_limit above %s, in php.ini or with WP_MEMORY_LIMIT in wp-config.php.', 'easy-mcp-ai' ),
                self::ini_size( $bytes )
            );

        return Diagnostic_Result::warn(
            'g2',
            Diagnostic_Result::TIER_WARNING,
            $label,
            implode( ' ', $detail ),
            $opcache ? $raise : $raise . ' ' . __( 'Or ask your host to turn on OPcache.', 'easy-mcp-ai' ),
            $evidence
        );
    }

    private static function ini_size( int $bytes ): string {
        foreach ( array( 'M' => MB_IN_BYTES, 'K' => KB_IN_BYTES ) as $unit => $size ) {
            if ( 0 === $bytes % $size ) {
                return ( $bytes / $size ) . $unit;
            }
        }
        return (string) $bytes;
    }

    public static function evaluate_input_limits( $post_max_bytes, $max_input_vars ) {
        $label   = __( 'PHP input limits', 'easy-mcp-ai' );
        $small   = array();
        $post_ok = (int) $post_max_bytes <= 0 || (int) $post_max_bytes >= self::MIN_POST_MAX_SIZE;
        $vars_ok = (int) $max_input_vars <= 0 || (int) $max_input_vars >= self::MIN_INPUT_VARS;

        if ( ! $post_ok ) {
            $small[] = 'post_max_size=' . \size_format( (int) $post_max_bytes );
        }
        if ( ! $vars_ok ) {
            $small[] = 'max_input_vars=' . (int) $max_input_vars;
        }

        $evidence = array(
            'post_max_size'  => (int) $post_max_bytes,
            'max_input_vars' => (int) $max_input_vars,
        );

        if ( ! empty( $small ) ) {
            return Diagnostic_Result::warn(
                'g3',
                Diagnostic_Result::TIER_WARNING,
                $label,
                sprintf(
                    /* translators: %s: comma-separated list of undersized PHP settings. */
                    __( 'Undersized: %s. Large tool arguments can be truncated before the tool sees them.', 'easy-mcp-ai' ),
                    implode( ', ', $small )
                ),
                __( 'Raise post_max_size to at least 8M and max_input_vars to at least 1000 in php.ini.', 'easy-mcp-ai' ),
                $evidence
            );
        }

        return Diagnostic_Result::pass( 'g3', Diagnostic_Result::TIER_WARNING, $label, '', $evidence );
    }

    public static function evaluate_cipher_support( $available ) {
        $label = __( 'AES-256-GCM encryption available', 'easy-mcp-ai' );

        if ( ! $available ) {
            return Diagnostic_Result::warn(
                'g4',
                Diagnostic_Result::TIER_WARNING,
                $label,
                __( 'This PHP build cannot perform AES-256-GCM. Stored External Data credentials (Google, DataForSEO, Semrush, SE Ranking) cannot be decrypted.', 'easy-mcp-ai' ),
                __( 'Upgrade PHP or enable the OpenSSL extension with AES-256-GCM support.', 'easy-mcp-ai' ),
                array( 'aes_256_gcm' => false )
            );
        }

        return Diagnostic_Result::pass( 'g4', Diagnostic_Result::TIER_WARNING, $label, '', array( 'aes_256_gcm' => true ) );
    }

    public static function evaluate_auth_keys( $key, $salt, array $undecryptable = array() ) {
        $label   = __( 'WordPress security keys usable for encryption', 'easy-mcp-ai' );
        $unusable = array();

        foreach ( array( 'SECURE_AUTH_KEY' => $key, 'SECURE_AUTH_SALT' => $salt ) as $name => $value ) {
            if ( ! is_string( $value ) || '' === trim( $value ) || false !== stripos( $value, self::KEY_PLACEHOLDER ) ) {
                $unusable[] = $name;
            }
        }

        if ( ! empty( $unusable ) ) {
            return Diagnostic_Result::warn(
                'g5',
                Diagnostic_Result::TIER_WARNING,
                $label,
                sprintf(
                    /* translators: %s: comma-separated list of WordPress constant names. */
                    __( 'Missing or unedited: %s. External Data credentials are encrypted with keys derived from these.', 'easy-mcp-ai' ),
                    implode( ', ', $unusable )
                ),
                __( 'Generate fresh values at https://api.wordpress.org/secret-key/1.1/salt/ and set them in wp-config.php. Note that changing them makes already-saved External Data credentials unreadable, so re-enter those afterwards.', 'easy-mcp-ai' ),
                array( 'unusable_keys' => $unusable )
            );
        }

        if ( ! empty( $undecryptable ) ) {
            return self::credentials_unreadable( $label, $undecryptable );
        }

        return Diagnostic_Result::pass( 'g5', Diagnostic_Result::TIER_WARNING, $label, '', array( 'unusable_keys' => array() ) );
    }

    const CREDENTIAL_OPTIONS = array(
        array( 'label' => 'Google Analytics',  'option' => 'easy_mcp_ai_ga_service_account_json',  'class' => '\Easy_MCP_AI\GA\GA_Client' ),
        array( 'label' => 'Search Console',    'option' => 'easy_mcp_ai_gsc_service_account_json', 'class' => '\Easy_MCP_AI\GSC\GSC_Client' ),
        array( 'label' => 'DataForSEO login',  'option' => 'easy_mcp_ai_dfs_login',                'class' => '\Easy_MCP_AI\DFS\DataforSEO_Client' ),
        array( 'label' => 'DataForSEO password', 'option' => 'easy_mcp_ai_dfs_api_password',       'class' => '\Easy_MCP_AI\DFS\DataforSEO_Client' ),
        array( 'label' => 'Semrush',           'option' => 'easy_mcp_ai_semrush_api_key',          'class' => '\Easy_MCP_AI\Semrush\Semrush_Client' ),
        array( 'label' => 'SE Ranking',        'option' => 'easy_mcp_ai_seranking_api_key',        'class' => '\Easy_MCP_AI\SeRanking\SeRanking_Client' ),
    );

    public static function undecryptable_credentials() {
        $failed = array();

        foreach ( self::CREDENTIAL_OPTIONS as $provider ) {
            $owner = \Easy_MCP_AI\Provider_Credentials::provider_of( $provider['option'] );
            if ( null !== $owner && \Easy_MCP_AI\Provider_Credentials::is_deployed( $owner ) ) {
                continue;
            }
            $stored = \get_option( $provider['option'], '' );
            if ( ! is_string( $stored ) || '' === trim( $stored ) ) {
                continue;
            }

            if ( ! class_exists( $provider['class'] ) || ! method_exists( $provider['class'], 'decrypt' ) ) {
                continue;
            }

            try {
                $plain = call_user_func( array( $provider['class'], 'decrypt' ), $stored );
            } catch ( \Throwable $e ) {
                $plain = false;
            }

            if ( false === $plain || '' === (string) $plain ) {
                $failed[] = $provider['label'];
            }
            unset( $plain );
        }

        return $failed;
    }

    private static function credentials_unreadable( $label, array $undecryptable ) {
        return Diagnostic_Result::warn(
            'g5',
            Diagnostic_Result::TIER_WARNING,
            $label,
            sprintf(
                /* translators: %s: comma-separated provider names. */
                __( 'Saved credentials for %s can no longer be read. This happens when the WordPress security keys in wp-config.php are changed after the credentials were saved — the keys they were encrypted with no longer exist, so the tools for those services fail on every call.', 'easy-mcp-ai' ),
                implode( ', ', $undecryptable )
            ),
            __( 'Open Easy MCP AI → Tools → Connections and re-enter the credentials for the services listed above.', 'easy-mcp-ai' ),
            array( 'undecryptable_credentials' => $undecryptable )
        );
    }

    private static function cipher_available() {
        if ( ! function_exists( 'openssl_get_cipher_methods' ) ) {
            return false;
        }
        $methods = openssl_get_cipher_methods();
        return is_array( $methods ) && in_array( 'aes-256-gcm', array_map( 'strtolower', $methods ), true );
    }

    private static function parse_ini_bytes( $value ) {
        $value = trim( (string) $value );
        if ( '' === $value ) {
            return 0;
        }
        if ( '-1' === $value ) {
            return -1;
        }

        $unit   = strtolower( substr( $value, -1 ) );
        $number = (int) $value;

        switch ( $unit ) {
            case 'g':
                return $number * 1024 * 1024 * 1024;
            case 'm':
                return $number * 1024 * 1024;
            case 'k':
                return $number * 1024;
            default:
                return $number;
        }
    }
}
