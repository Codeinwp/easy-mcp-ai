<?php

namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Credential_Options {

    const FILTER = 'easy_mcp_ai_credential_options';

    const AKISMET_OPTION = 'wordpress_api_key';

    const NAMED = array(
        'jetpack_private_options' => "Jetpack's connection to WordPress.com",
        'wc_square_access_tokens' => 'Square for WooCommerce',
    );

    const MEMBER_STORES = array(
        'wpcf7'                        => array(
            'member' => 'recaptcha',
            'owner'  => "Contact Form 7's reCAPTCHA integration",
            'screen' => 'Contact › Integration',
        ),
        'cookie_notice_options'        => array(
            'member' => 'app_key',
            'owner'  => "Cookie Notice's Cookie Compliance connection",
            'screen' => 'Compliance › Cookie Consent',
        ),
        'wpforms_lite_connect'         => array(
            'member' => 'site',
            'owner'  => "WPForms' Lite Connect registration",
            'screen' => 'WPForms › Settings › General',
        ),
        'wpforms_lite_connect_staging' => array(
            'member' => 'site',
            'owner'  => "WPForms' Lite Connect registration",
            'screen' => 'WPForms › Settings › General',
        ),
    );

    const MEMBER_REFUSAL = "'%1\$s' keeps the credential of %3\$s under '%2\$s', and tool calls never replace or remove it. Nothing was changed. Change another setting with `%5\$s <key> <value>`; an administrator changes the credential in wp-admin under %4\$s.";

    const CONNECTOR_PREFIX = 'connectors_';

    const CONNECTOR_PREFIX_LIKE = 'connectors\\_%';

    const NOTHING_CHANGED = ' Nothing was changed.';

    const MASK = '[REDACTED]';

    const MIN_VALUE_BYTES = 8;

    public static function lookup( string $name ): ?array {
        $lc = Ascii::lower( trim( $name ) );
        if ( '' === $lc ) {
            return null;
        }
        $declared = self::declared();
        if ( isset( $declared[ $lc ] ) ) {
            return $declared[ $lc ];
        }
        if ( 0 === strpos( $lc, self::CONNECTOR_PREFIX ) ) {
            return array(
                'name'   => trim( $name ),
                'owner'  => 'a connector under Settings › Connectors',
                'member' => null,
                'kind'   => 'connector',
            );
        }
        return null;
    }

    public static function is_credential( string $name ): bool {
        return null !== self::lookup( $name );
    }

    public static function names(): array {
        $names = array_map(
            static function ( array $credential ): string {
                return $credential['name'];
            },
            self::declared()
        );
        return array_values( array_unique( array_merge( array_values( $names ), array_keys( self::MEMBER_STORES ) ) ) );
    }

    public static function member_store( string $name ): ?array {
        $lc = Ascii::lower( trim( $name ) );
        if ( ! isset( self::MEMBER_STORES[ $lc ] ) ) {
            return null;
        }
        return array( 'name' => $lc ) + self::MEMBER_STORES[ $lc ];
    }

    public static function member_refusal( string $name, string $action, array $path = array(), string $patch = '' ): ?string {
        $store = self::member_store( $name );
        if ( null === $store || 'set-autoload' === $action ) {
            return null;
        }
        if ( 'patch' === $action && ( array() === $path || (string) $path[0] !== $store['member'] ) ) {
            return null;
        }
        return sprintf( self::MEMBER_REFUSAL, trim( $name ), $store['member'], $store['owner'], $store['screen'], '' === $patch ? 'option patch update ' . trim( $name ) : $patch );
    }

    public static function scrub_stored( string $name, $value ): array {
        if ( null === self::member_store( $name ) ) {
            return array( $value, array() );
        }
        return Scrub_Bounds::run(
            static function () use ( $name, $value ): array {
                if ( ! Scrub_Bounds::fits( $value ) ) {
                    return array( self::MASK, array( '(value)' ) );
                }
                return self::scrub_member_store( $name, $value );
            },
            static function (): array {
                return array( self::MASK, array( '(value)' ) );
            }
        );
    }

    private static function scrub_member_store( string $name, $value ): array {
        $store = (array) self::member_store( $name );
        if ( is_string( $value ) ) {
            list( $status, $decoded ) = Scrub_Bounds::read( $value );
            if ( Scrub_Bounds::LOSSY === $status || Scrub_Bounds::BOUND === $status || ( Scrub_Bounds::UNREADABLE === $status && Scrub_Bounds::holds_member( $value ) ) ) {
                return array( self::MASK, array( '(value)' ) );
            }
            if ( Scrub_Bounds::READ !== $status || ! is_array( $decoded ) ) {
                return array( $value, array() );
            }
            list( $masked, $paths ) = self::scrub_member_store( $name, $decoded );
            if ( array() === $paths ) {
                return array( $value, array() );
            }
            // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- written back in the form it was read in.
            return array( Scrub_Bounds::is_serialized_array( $value ) ? serialize( $masked ) : (string) json_encode( $masked, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), $paths );
        }
        if ( ! is_array( $value ) && ! $value instanceof \stdClass ) {
            return array( $value, array() );
        }
        $member = $store['member'];
        $held   = is_array( $value ) ? ( $value[ $member ] ?? null ) : ( $value->{$member} ?? null );
        if ( Nested_Secrets::holds_nothing( $held ) || array() === $held ) {
            return array( $value, array() );
        }
        if ( ! is_array( $held ) && ! $held instanceof \stdClass ) {
            return array( Scrub_Bounds::rebuilt( $value, array( $member => self::MASK ) ), array( $member ) );
        }
        $paths   = array();
        $changes = array();
        foreach ( $held as $key => $item ) {
            Scrub_Bounds::spend();
            if ( Nested_Secrets::holds_nothing( $item ) ) {
                continue;
            }
            $changes[ $key ] = self::MASK;
            $paths[]         = $member . '.' . $key;
        }
        if ( array() === $changes ) {
            return array( $value, array() );
        }
        return array( Scrub_Bounds::rebuilt( $value, array( $member => Scrub_Bounds::rebuilt( $held, $changes ) ) ), $paths );
    }

    public static function refusal( string $name ): ?string {
        $credential = self::lookup( $name );
        if ( null === $credential ) {
            return null;
        }
        return sprintf(
            "'%1\$s' stores the credential of %2\$s, and tool calls never change it.%3\$s An administrator can change it in wp-admin under %4\$s.",
            trim( $name ),
            $credential['owner'],
            self::NOTHING_CHANGED,
            self::screen( $credential )
        );
    }

    public static function rest_settings(): array {
        if ( ! function_exists( 'get_registered_settings' ) ) {
            return array();
        }
        $out = array();
        foreach ( (array) \get_registered_settings() as $option => $args ) {
            $credential = self::lookup( (string) $option );
            if ( null === $credential || ! is_array( $args ) || empty( $args['show_in_rest'] ) ) {
                continue;
            }
            $rest = is_array( $args['show_in_rest'] ) && isset( $args['show_in_rest']['name'] ) && is_string( $args['show_in_rest']['name'] ) && '' !== $args['show_in_rest']['name']
                ? $args['show_in_rest']['name']
                : (string) $option;
            $out[ $rest ] = $credential;
        }
        return $out;
    }

    public static function value_masks(): array {
        $values = array();
        $stored = array();
        foreach ( self::declared() as $credential ) {
            $value = \get_option( $credential['name'], '' );
            if ( is_array( $value ) && null !== $credential['member'] ) {
                $value = $value[ $credential['member'] ] ?? '';
            }
            $stored[] = $value;
        }
        foreach ( self::MEMBER_STORES as $option => $store ) {
            $copies = array( \get_option( $option, array() ) );
            if ( function_exists( 'is_multisite' ) && \is_multisite() && function_exists( 'get_site_option' ) ) {
                $copies[] = \get_site_option( $option, array() );
            }
            foreach ( $copies as $value ) {
                $stored[] = is_array( $value ) && isset( $value[ $store['member'] ] ) ? $value[ $store['member'] ] : '';
            }
        }
        $texts = array();
        Scrub_Bounds::run(
            static function () use ( $stored, &$texts ): void {
                $seen = array();
                foreach ( array_merge( $stored, self::namespace_values( self::declared() ) ) as $value ) {
                    self::texts( $value, 0, $texts, $seen );
                }
            },
            static function (): void {
            }
        );
        foreach ( $texts as $text ) {
            if ( strlen( $text ) >= self::MIN_VALUE_BYTES ) {
                $values[] = $text;
            }
        }
        $values = array_values( array_unique( $values ) );
        usort(
            $values,
            static function ( string $a, string $b ): int {
                return strlen( $b ) - strlen( $a );
            }
        );
        return $values;
    }

    public static function mask_values( $data, array $values ): array {
        if ( array() === $values ) {
            return array( $data, 0 );
        }
        return Scrub_Bounds::run(
            static function () use ( $data, $values ): array {
                if ( ! Scrub_Bounds::fits( $data ) ) {
                    return array( self::MASK, 1 );
                }
                return self::masked_values( $data, $values, 0 );
            },
            static function (): array {
                return array( self::MASK, 1 );
            }
        );
    }

    private static function masked_values( $data, array $values, int $depth ): array {
        Scrub_Bounds::spend();
        if ( is_string( $data ) ) {
            $masked = str_replace( $values, self::MASK, $data );
            return array( $masked, $masked === $data ? 0 : 1 );
        }
        if ( ( is_array( $data ) || is_object( $data ) ) && $depth >= Scrub_Bounds::MAX_DEPTH ) {
            return array( self::MASK, 1 );
        }
        if ( is_array( $data ) || $data instanceof \stdClass ) {
            $count   = 0;
            $changes = array();
            foreach ( $data as $key => $item ) {
                list( $masked, $changed ) = self::masked_values( $item, $values, $depth + 1 );
                if ( $changed > 0 ) {
                    $count          += $changed;
                    $changes[ $key ] = $masked;
                }
            }
            return array( Scrub_Bounds::rebuilt( $data, $changes ), $count );
        }
        if ( is_object( $data ) ) {
            $encoded = function_exists( 'wp_json_encode' ) ? \wp_json_encode( $data ) : json_encode( $data );
            list( $masked, $count ) = self::masked_values( is_string( $encoded ) ? json_decode( $encoded ) : null, $values, $depth );
            return $count > 0 ? array( $masked, $count ) : array( $data, 0 );
        }
        return array( $data, 0 );
    }

    private static function declared(): array {
        $out = array(
            self::AKISMET_OPTION => array(
                'name'   => self::AKISMET_OPTION,
                'owner'  => 'Akismet',
                'member' => null,
                'kind'   => 'akismet',
            ),
        );
        foreach ( self::NAMED as $lc => $owner ) {
            $out[ $lc ] = array(
                'name'   => $lc,
                'owner'  => $owner,
                'member' => null,
                'kind'   => 'named',
            );
        }
        foreach ( self::registry() as $id => $connector ) {
            if ( ! is_array( $connector ) || ! isset( $connector['authentication'] ) || ! is_array( $connector['authentication'] ) ) {
                continue;
            }
            $auth    = $connector['authentication'];
            $setting = $auth['setting_name'] ?? null;
            if ( ! is_string( $setting ) || '' === trim( $setting ) ) {
                continue;
            }
            $label = isset( $connector['name'] ) && is_string( $connector['name'] ) && '' !== trim( $connector['name'] ) ? trim( $connector['name'] ) : (string) $id;
            $member = 'application_password' === ( $auth['method'] ?? null ) ? 'password' : null;

            $out[ Ascii::lower( trim( $setting ) ) ] = array(
                'name'   => trim( $setting ),
                'owner'  => sprintf( 'the %s connector', $label ),
                'member' => $member,
                'kind'   => 'akismet' === $id ? 'akismet' : 'connector',
            );
        }
        foreach ( self::filtered( array_keys( $out ) ) as $name ) {
            $lc = Ascii::lower( $name );
            if ( ! isset( $out[ $lc ] ) ) {
                $out[ $lc ] = array(
                    'name'   => $name,
                    'owner'  => 'a service this site lists as a credential',
                    'member' => null,
                    'kind'   => 'filter',
                );
            }
        }
        return $out;
    }

    private static function registry(): array {
        if ( ! function_exists( 'wp_get_connectors' ) ) {
            return array();
        }
        try {
            $all = \wp_get_connectors();
        } catch ( \Throwable $e ) {
            return array();
        }
        return is_array( $all ) ? $all : array();
    }

    private static function filtered( array $built_in ): array {
        $extra = \apply_filters( self::FILTER, array(), $built_in );
        if ( ! is_array( $extra ) ) {
            return array();
        }
        $names = array();
        foreach ( $extra as $name ) {
            if ( is_string( $name ) && '' !== trim( $name ) ) {
                $names[] = trim( $name );
            }
        }
        return $names;
    }

    private static function screen( array $credential ): string {
        $connectors = function_exists( 'wp_get_connectors' );
        if ( 'akismet' === $credential['kind'] ) {
            return $connectors ? 'Settings › Connectors (or Settings › Akismet Anti-spam)' : 'Settings › Akismet Anti-spam';
        }
        if ( 'filter' === $credential['kind'] || 'named' === $credential['kind'] || ! $connectors ) {
            return 'the settings screen of the plugin that uses it';
        }
        return 'Settings › Connectors';
    }

    private static function namespace_values( array $declared = array() ): array {
        global $wpdb;
        if ( ! is_object( $wpdb ) || ! isset( $wpdb->options ) || ! method_exists( $wpdb, 'get_results' ) || ! method_exists( $wpdb, 'prepare' ) ) {
            return array();
        }
        $where = array( 'option_name LIKE %s' );
        $args  = array( self::CONNECTOR_PREFIX_LIKE );
        foreach ( $declared as $credential ) {
            $where[] = 'option_name = %s';
            $args[]  = $credential['name'];
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- core's options table; the names are what is read; every value is a placeholder.
        $rows   = (array) $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE " . implode( ' OR ', $where ), ...$args ) );
        $values = array();
        foreach ( $rows as $row ) {
            $row = array_values( (array) $row );
            if ( count( $row ) < 2 ) {
                continue;
            }
            list( $value, $whole ) = self::decoded_row( (string) $row[1] );
            $lc                    = Ascii::lower( trim( (string) $row[0] ) );
            if ( ! $whole && isset( $declared[ $lc ] ) && null !== $declared[ $lc ]['member'] ) {
                $value = is_array( $value ) ? ( $value[ $declared[ $lc ]['member'] ] ?? '' ) : '';
            }
            $values[] = $value;
        }
        return $values;
    }

    private static function decoded_row( string $value ) {
        if ( 0 === strncmp( $value, 's:', 2 ) && 0 !== preg_match( '/^s:\d+:"/', $value ) ) {
            // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- no class is allowed, so nothing is instantiated.
            $decoded = @unserialize( $value, array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a malformed row is read as text.
            return array( is_string( $decoded ) ? $decoded : $value, false );
        }
        if ( ! Scrub_Bounds::is_serialized_array( $value ) ) {
            return array( $value, false );
        }
        list( $status, $decoded ) = Scrub_Bounds::read( $value );
        if ( Scrub_Bounds::READ === $status ) {
            return array( $decoded, false );
        }
        $texts = array_merge( array( $value ), (array) Scrub_Bounds::strings_in( $value ) );
        return array( $texts, true );
    }

    private static function texts( $value, int $depth, array &$texts, array &$seen ): void {
        Scrub_Bounds::spend();
        if ( is_string( $value ) ) {
            $texts[] = $value;
            return;
        }
        if ( ! is_array( $value ) || $depth >= Scrub_Bounds::MAX_DEPTH ) {
            return;
        }
        foreach ( $value as $key => $item ) {
            $reference = \ReflectionReference::fromArrayElement( $value, $key );
            if ( null !== $reference ) {
                $id = $reference->getId();
                if ( isset( $seen[ $id ] ) ) {
                    continue;
                }
                $seen[ $id ] = true;
            }
            self::texts( $item, $depth + 1, $texts, $seen );
        }
    }
}
