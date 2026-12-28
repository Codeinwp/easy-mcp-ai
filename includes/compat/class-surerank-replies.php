<?php

namespace Easy_MCP_AI\Compat;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Tools\Posts\Update_Post;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Surerank_Replies {

    const SAVES = array(
        'surerank/update-post-seo'         => array( 'post', 'metaData' ),
        'surerank/update-term-seo'         => array( 'term', 'metaData' ),
        'surerank/update-global-settings'  => array( 'settings', 'settings' ),
        'surerank/update-sitemap-settings' => array( 'sitemap', 'settings' ),
        'surerank/update-robots-txt'       => array( 'robots', '' ),
    );

    const DEFAULTS_CLASS = 'SureRank\\Inc\\Functions\\Defaults';

    const GET_CLASS = 'SureRank\\Inc\\Functions\\Get';

    const SITEMAP_CLASS = 'SureRank\\Inc\\Abilities\\Settings\\Update_Sitemap_Settings';

    const SETTINGS_OPTION = 'surerank_settings';

    const ROBOTS_OPTION = 'surerank_robots_txt_content';

    const UNCHANGED = 'Nothing changed: SureRank\'s stored values are as they were before the call.';

    const STANDALONE = array(
        'surerank_usage_optin'         => 'surerank_usage_optin',
        'surerank_delete_on_uninstall' => 'surerank_delete_on_uninstall',
    );

    const NEVER_SAVED = array( 'excluded_schemas' );

    const SETTINGS_READ = 'surerank/get-global-settings';

    const NO_REASON = 'SureRank did not carry out the call and gave no reason.';

    public static function input_refusal( string $slug, $arguments ): ?string {
        return self::id_refusal( $slug, $arguments ) ?? self::unknown_keys_refusal( $slug, $arguments );
    }

    private static function id_refusal( string $slug, $arguments ): ?string {
        $kind = self::SAVES[ $slug ][0] ?? '';
        if ( ( 'post' !== $kind && 'term' !== $kind ) || ! is_array( $arguments ) || ! array_key_exists( $kind . '_id', $arguments ) ) {
            return null;
        }
        $id = $arguments[ $kind . '_id' ];
        if ( Update_Post::is_whole_number( $id ) && (int) $id >= 1 ) {
            return null;
        }
        return Refusal_Text::fit( '%2$s must be a whole number of 1 or more; got %1$s. Nothing was changed.', array( Update_Post::shown( $id ), $kind . '_id' ) );
    }

    public static function unknown_keys_refusal( string $slug, $arguments ): ?string {
        $argument = self::SAVES[ $slug ][1] ?? '';
        if ( '' === $argument || ! is_array( $arguments ) || ! isset( $arguments[ $argument ] ) || ! is_array( $arguments[ $argument ] ) ) {
            return null;
        }
        $defaults = self::defaults( self::SAVES[ $slug ][0] );
        if ( null === $defaults ) {
            return null;
        }
        $known = array_map( 'strval', array_keys( $defaults ) );
        if ( 'post' === self::SAVES[ $slug ][0] || 'term' === self::SAVES[ $slug ][0] ) {
            $known = array_values( array_diff( $known, self::NEVER_SAVED ) );
        }
        $unknown = array_values( array_diff( array_map( 'strval', array_keys( $arguments[ $argument ] ) ), $known ) );
        if ( array() === $unknown ) {
            return null;
        }
        sort( $known );
        return Refusal_Text::fit(
            'Refused: %1$s holds %2$s, which SureRank does not save: it would drop %3$s and save the other keys. Nothing was changed. SureRank saves these keys: %4$s.',
            array( $argument, implode( ', ', $unknown ), 1 === count( $unknown ) ? 'it' : 'them', implode( ', ', $known ) ),
            1,
            Detailed_Tool_Error::MAX_DETAILS
        );
    }

    public static function describe( string $slug ): string {
        $save = self::SAVES[ $slug ] ?? array( '', '' );
        if ( '' === $save[1] ) {
            return '';
        }
        $example = 'post' === $save[0] || 'term' === $save[0] ? ' (the SEO title is page_title, the meta description page_description)' : '';
        return sprintf( '%1$s takes SureRank\'s own key names%2$s; a key SureRank does not save is refused, naming every key it saves.', $save[1], $example );
    }

    public static function before( string $slug, $input ): ?array {
        return isset( self::SAVES[ $slug ] ) ? self::stored( self::SAVES[ $slug ][0], $input ) : null;
    }

    public static function reply( string $slug, $input, $result, ?array $before ) {
        if ( self::SETTINGS_READ === $slug && is_array( $result ) ) {
            return array_replace( $result, array_intersect_key( self::standalone_values(), $result ) );
        }
        if ( ! isset( self::SAVES[ $slug ] ) || ! is_array( $result ) ) {
            return $result;
        }
        $after   = null === $before ? null : self::stored( self::SAVES[ $slug ][0], $input );
        $changed = null === $after ? null : self::changed_keys( (array) $before, $after );
        if ( array_key_exists( 'success', $result ) && false === $result['success'] ) {
            throw self::refusal( $result, (array) $changed );
        }
        if ( null === $changed ) {
            return $result;
        }
        $reply = array(
            'changed'          => array() !== $changed,
            'changed_settings' => $changed,
        ) + $result;
        if ( array() === $changed ) {
            $reply['message'] = self::UNCHANGED;
        }
        return $reply;
    }

    private static function refusal( array $result, array $changed ): Detailed_Runtime_Error {
        $message = isset( $result['message'] ) && is_string( $result['message'] ) && '' !== trim( $result['message'] )
            ? trim( $result['message'] )
            : self::NO_REASON;
        if ( array() !== $changed ) {
            $message .= ' SureRank still saved ' . implode( ', ', $changed ) . '.';
        }
        return Detailed_Runtime_Error::fitted( $message );
    }

    private static function changed_keys( array $before, array $after ): array {
        $changed = array();
        foreach ( array_keys( $before + $after ) as $key ) {
            if ( ! array_key_exists( $key, $before ) || ! array_key_exists( $key, $after ) || $before[ $key ] !== $after[ $key ] ) {
                $changed[] = (string) $key;
            }
        }
        sort( $changed );
        return $changed;
    }

    private static function stored( string $kind, $input ): ?array {
        if ( 'robots' === $kind ) {
            return array( 'robots_txt_content' => (string) \get_option( self::ROBOTS_OPTION, '' ) );
        }
        if ( 'settings' === $kind || 'sitemap' === $kind ) {
            $defaults = self::defaults( 'settings' );
            $stored   = \get_option( self::SETTINGS_OPTION, array() );
            return null === $defaults ? null : array_merge( $defaults, is_array( $stored ) ? $stored : array(), self::standalone_values() );
        }
        $id       = is_array( $input ) && isset( $input[ $kind . '_id' ] ) && is_numeric( $input[ $kind . '_id' ] ) ? (int) $input[ $kind . '_id' ] : 0;
        $reader   = 'post' === $kind ? 'all_post_meta' : 'all_term_meta';
        $defaults = self::defaults( $kind );
        if ( $id <= 0 || null === $defaults || ! self::has_static( self::GET_CLASS, $reader ) ) {
            return null;
        }
        try {
            $meta = call_user_func( array( self::GET_CLASS, $reader ), $id );
        } catch ( \Throwable $e ) {
            return null;
        }
        $meta  = is_array( $meta ) ? $meta : array();
        $value = array();
        foreach ( $defaults as $key => $default ) {
            $value[ $key ] = array_key_exists( $key, $meta ) && null !== $meta[ $key ] ? $meta[ $key ] : $default;
        }
        return $value;
    }

    private static function defaults( string $kind ): ?array {
        try {
            if ( 'sitemap' === $kind ) {
                if ( ! class_exists( self::SITEMAP_CLASS ) || ! ( new \ReflectionClass( self::SITEMAP_CLASS ) )->hasConstant( 'SITEMAP_KEYS' ) ) {
                    return null;
                }
                $keys = ( new \ReflectionClassConstant( self::SITEMAP_CLASS, 'SITEMAP_KEYS' ) )->getValue();
                return is_array( $keys ) && array() !== $keys ? array_fill_keys( array_map( 'strval', $keys ), null ) : null;
            }
            if ( ! self::has_static( self::DEFAULTS_CLASS, 'get_instance' ) ) {
                return null;
            }
            $instance = call_user_func( array( self::DEFAULTS_CLASS, 'get_instance' ) );
            $method   = 'settings' === $kind ? 'get_global_defaults' : 'get_post_defaults';
            if ( ! is_object( $instance ) || ! is_callable( array( $instance, $method ) ) ) {
                return null;
            }
            $defaults = $instance->$method();
        } catch ( \Throwable $e ) {
            return null;
        }
        return is_array( $defaults ) && array() !== $defaults ? $defaults : null;
    }

    public static function merges_standalone_settings(): bool {
        $defaults = self::defaults( 'settings' );
        return null !== $defaults && array() !== array_intersect_key( $defaults, self::STANDALONE );
    }

    public static function keep_standalone_settings( $data ) {
        return is_array( $data ) ? $data + self::standalone_values() : $data;
    }

    private static function standalone_values(): array {
        $values = array();
        foreach ( self::STANDALONE as $key => $option ) {
            $values[ $key ] = 'yes' === \get_option( $option );
        }
        return $values;
    }

    private static function has_static( string $class, string $method ): bool {
        if ( ! class_exists( $class ) || ! method_exists( $class, $method ) ) {
            return false;
        }
        $reflection = new \ReflectionMethod( $class, $method );
        return $reflection->isPublic() && $reflection->isStatic();
    }
}
