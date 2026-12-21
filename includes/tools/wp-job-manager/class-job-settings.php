<?php

namespace Easy_MCP_AI\Tools\WP_Job_Manager;

use Easy_MCP_AI\Builders\Addons\Stored_Option;
use Easy_MCP_AI\Text_Redactor;
use Easy_MCP_AI\Tools\Delete_Outcome;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Job_Settings {

    const MINIMUMS = array( 'job_manager_per_page' => 1 );

    const MASK = \Easy_MCP_AI\History\Change_Redactor::MASK;

    public static function require_available(): void {
        Job_Listings::require_available();
        if ( ! class_exists( 'WP_Job_Manager_Settings' ) || ! method_exists( 'WP_Job_Manager_Settings', 'get_settings' ) || ! method_exists( 'WP_Job_Manager_Settings', 'register_settings' ) ) {
            throw new \RuntimeException( 'This WP Job Manager version lacks the settings list these tools read (they were built on 2.4.13). Nothing was read or changed.' );
        }
    }

    public static function all(): array {
        if ( ! function_exists( 'get_editable_roles' ) ) {
            require_once ABSPATH . 'wp-admin/includes/user.php';
        }
        $settings = array();
        foreach ( \WP_Job_Manager_Settings::instance()->get_settings() as $section => $entry ) {
            foreach ( is_array( $entry[1] ?? null ) ? $entry[1] : array() as $option ) {
                if ( isset( $option['name'] ) && is_string( $option['name'] ) ) {
                    $settings[ $option['name'] ] = self::setting( $option, (string) $section );
                }
            }
        }
        return $settings;
    }

    private static function setting( array $option, string $section ): array {
        $kind    = self::kind( $option );
        $enable  = 'group' === $kind ? (array) ( $option['enable_field'] ?? array() ) : array();
        $setting = array(
            'key'      => (string) $option['name'],
            'section'  => $section,
            'label'    => wp_strip_all_tags( implode( ': ', array_filter( array( $option['label'] ?? '', $option['cb_label'] ?? ( $enable['cb_label'] ?? '' ) ), 'strlen' ) ) ),
            'kind'     => $kind,
            'default'  => $option['std'] ?? '',
            'options'  => 'choice' === $kind ? array_map( 'strval', (array) ( $option['options'] ?? array() ) ) : array(),
            'min'      => isset( $option['attributes']['min'] ) && is_numeric( $option['attributes']['min'] ) ? (int) $option['attributes']['min'] : ( self::MINIMUMS[ (string) $option['name'] ] ?? null ),
            'secret'   => 'text' === $kind && Text_Redactor::is_sensitive_key( (string) $option['name'] ),
            'locked'   => false,
            'sanitize' => is_callable( $option['sanitize_callback'] ?? null ) ? $option['sanitize_callback'] : null,
            'fields'   => array(),
        );
        if ( 'group' === $kind ) {
            $defaults = is_array( $option['std'] ?? null ) ? $option['std'] : array();
            $enabled  = (string) ( $enable['name'] ?? 'enabled' );
            $setting['fields'][ $enabled ] = array( 'locked' => is_bool( $enable['force_value'] ?? null ) ) + self::setting(
                array(
                    'name' => $enabled,
                    'type' => 'checkbox',
                    'std'  => $defaults[ $enabled ] ?? '0',
                ),
                $section
            );
            foreach ( (array) ( $option['settings'] ?? array() ) as $field ) {
                $setting['fields'][ (string) $field['name'] ] = self::setting( $field, $section );
            }
        }
        return $setting;
    }

    private static function kind( array $option ): string {
        $kinds = array(
            'checkbox'            => 'checkbox',
            'radio'               => 'choice',
            'select'              => 'choice',
            'number'              => 'number',
            'page'                => 'page',
            'capabilities'        => 'roles',
            'multi_enable_expand' => 'group',
            'text'                => 'text',
            'input'               => 'text',
            'textarea'            => 'text',
            'password'            => 'text',
        );
        if ( empty( $option['type'] ) ) {
            return is_numeric( $option['std'] ?? null ) ? 'number' : 'text';
        }
        return $kinds[ $option['type'] ] ?? 'other';
    }

    public static function value( array $setting ) {
        return self::shown( $setting, get_option( $setting['key'], $setting['default'] ) );
    }

    public static function is_stored( array $setting ): bool {
        return null !== get_option( $setting['key'], null );
    }

    private static function shown( array $setting, $stored ) {
        switch ( $setting['kind'] ) {
            case 'checkbox':
                return (bool) $stored;
            case 'number':
                return is_numeric( $stored ) ? (int) $stored : null;
            case 'page':
                return is_numeric( $stored ) ? (int) $stored : 0;
            case 'roles':
                return array_values( array_filter( array_map( 'strval', array_filter( (array) $stored, 'is_scalar' ) ), 'strlen' ) );
            case 'group':
                $values = array();
                foreach ( $setting['fields'] as $name => $field ) {
                    $values[ $name ] = self::shown( $field, is_array( $stored ) && array_key_exists( $name, $stored ) ? $stored[ $name ] : $field['default'] );
                }
                return $values;
        }
        return is_scalar( $stored ) ? (string) $stored : $stored;
    }

    public static function row( array $setting ): array {
        $row = array(
            'key'   => $setting['key'],
            'label' => $setting['label'],
            'type'  => self::type_name( $setting ),
        );
        if ( $setting['secret'] ) {
            $row['set'] = '' !== self::value( $setting );
            return $row;
        }
        $row['value'] = self::value( $setting );
        if ( 'choice' === $setting['kind'] ) {
            $row['options'] = (object) $setting['options'];
        }
        if ( 'group' === $setting['kind'] ) {
            $row['fields'] = array();
            foreach ( $setting['fields'] as $name => $field ) {
                $row['fields'][ $name ] = array( 'type' => $field['locked'] ? 'fixed by WP Job Manager' : self::type_name( $field ) ) + ( 'choice' === $field['kind'] ? array( 'options' => (object) $field['options'] ) : array() );
            }
        }
        if ( 'other' === $setting['kind'] ) {
            $row['read_only'] = true;
        }
        return $row;
    }

    private static function type_name( array $setting ): string {
        $names = array(
            'checkbox' => 'true or false',
            'choice'   => 'one of options',
            'number'   => null === $setting['sanitize'] ? 'whole number' : 'whole number or null',
            'page'     => 'page ID or 0',
            'roles'    => 'list of roles or capabilities',
            'group'    => 'object',
        );
        return $names[ $setting['kind'] ] ?? $setting['kind'];
    }

    public static function problem( array $setting, $value ): ?string {
        $not = $setting['secret'] ? '' : ', not ' . (string) wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
        switch ( $setting['kind'] ) {
            case 'checkbox':
                return is_bool( $value ) ? null : 'must be true or false' . $not;
            case 'choice':
                return ( is_string( $value ) || is_int( $value ) ) && array_key_exists( (string) $value, $setting['options'] ) ? null : sprintf( 'must be one of %s', (string) wp_json_encode( array_map( 'strval', array_keys( $setting['options'] ) ) ) ) . $not;
            case 'number':
                return self::number_problem( $setting, $value );
            case 'page':
                return 0 === $value || ( is_int( $value ) && 'page' === get_post_type( $value ) && 'publish' === get_post_status( $value ) ) ? null : 'must be the ID of a published page, or 0 for none' . $not;
            case 'roles':
                return self::roles_problem( $value );
            case 'group':
                return self::group_problem( $setting, $value );
            case 'text':
                return is_string( $value ) && sanitize_text_field( $value ) === $value ? null : 'must be plain text on one line, without tags or spaces at the ends' . $not;
        }
        return 'is of a kind this tool cannot write';
    }

    private static function number_problem( array $setting, $value ): ?string {
        if ( null === $value && null !== $setting['sanitize'] ) {
            return null;
        }
        $sent = (string) wp_json_encode( $value );
        if ( ! is_int( $value ) || $value < max( 0, (int) $setting['min'] ) ) {
            return sprintf( 'must be a whole number of %1$d or more%2$s, not %3$s', max( 0, (int) $setting['min'] ), null === $setting['sanitize'] ? '' : ', or null for none', $sent );
        }
        return null !== $setting['sanitize'] && (string) call_user_func( $setting['sanitize'], (string) $value ) !== (string) $value
            ? sprintf( 'is outside the range WP Job Manager accepts for it: it would store none instead of %s (null means none)', $sent )
            : null;
    }

    private static function roles_problem( $value ): ?string {
        if ( ! is_array( $value ) || array_values( $value ) !== $value ) {
            return 'must be a list of role slugs or capabilities, [] for everyone';
        }
        $roles = wp_roles()->roles;
        $known = array_fill_keys( array_map( 'strval', array_keys( $roles ) ), true );
        foreach ( $roles as $role ) {
            $known += array_filter( (array) $role['capabilities'] );
        }
        foreach ( $value as $one ) {
            if ( ! is_string( $one ) || ! isset( $known[ $one ] ) ) {
                return sprintf( 'has %1$s, which is neither a role of this site nor a capability a role holds; roles: %2$s', (string) wp_json_encode( $one ), implode( ', ', array_keys( $roles ) ) );
            }
        }
        return null;
    }

    private static function group_problem( array $setting, $value ): ?string {
        if ( ! is_array( $value ) || array() === $value ) {
            return sprintf( 'must be an object of what changes in it: %s', implode( ', ', array_keys( $setting['fields'] ) ) );
        }
        foreach ( $value as $name => $one ) {
            $field = $setting['fields'][ $name ] ?? null;
            if ( null === $field ) {
                return sprintf( 'has no field "%1$s"; it has %2$s', (string) $name, implode( ', ', array_keys( $setting['fields'] ) ) );
            }
            if ( $field['locked'] ) {
                return sprintf( '%s is fixed by WP Job Manager', (string) $name );
            }
            $problem = self::problem( $field, $one );
            if ( null === $problem && 'email_to' === $name ) {
                $problem = self::recipients_problem( $one );
            }
            if ( null !== $problem ) {
                return $name . ' ' . $problem;
            }
        }
        return null;
    }

    private static function recipients_problem( string $value ): ?string {
        if ( '' === $value ) {
            return null;
        }
        foreach ( (array) preg_split( '/[,|;]\s?/', $value ) as $recipient ) {
            if ( ! is_email( trim( $recipient ) ) ) {
                return sprintf( 'must be email addresses separated by commas, or "" for the admin email; %s is not one', (string) wp_json_encode( $recipient ) );
            }
        }
        return null;
    }

    public static function wanted( array $setting, $value ) {
        if ( 'group' === $setting['kind'] ) {
            foreach ( $value as $name => $one ) {
                $value[ $name ] = self::wanted( $setting['fields'][ $name ], $one );
            }
            return array_merge( self::value( $setting ), $value );
        }
        return 'choice' === $setting['kind'] ? (string) $value : $value;
    }

    public static function save( array $changes, array $settings, array $sent ): string {
        \WP_Job_Manager_Settings::instance()->register_settings();
        foreach ( $changes as $key => $value ) {
            $posted = self::posted( $settings[ $key ], $value );
            if ( is_array( $posted ) && 'group' === $settings[ $key ]['kind'] ) {
                Stored_Option::forget( array( $key ) );
                $stored = get_option( $key );
                if ( is_array( $stored ) ) {
                    $posted = array_merge( $stored, array_intersect_key( $posted, (array) ( $sent[ $key ] ?? array() ) ) );
                }
            }
            update_option( $key, $posted );
        }
        delete_option( 'rewrite_rules' );
        $row = Delete_Outcome::stored_option( 'rewrite_rules' );
        return null === $row || ( $row[0] && ! empty( $row[1] ) ) ? 'WordPress\'s stored rewrite rules may still be the old ones; saving Settings › Permalinks rebuilds them.' : '';
    }

    private static function posted( array $setting, $value ) {
        if ( 'checkbox' === $setting['kind'] ) {
            return $value ? '1' : '0';
        }
        if ( 'group' === $setting['kind'] ) {
            $posted = array();
            foreach ( $value as $name => $one ) {
                $posted[ $name ] = self::posted( $setting['fields'][ $name ], $one );
            }
            return $posted;
        }
        if ( 'page' === $setting['kind'] ) {
            return 0 === $value ? '' : (string) $value;
        }
        return is_array( $value ) ? $value : (string) $value;
    }

    public static function masked( $sent ) {
        if ( is_string( $sent ) ) {
            $sent = json_decode( $sent, true );
        }
        if ( ! is_array( $sent ) ) {
            return self::MASK;
        }
        foreach ( $sent as $key => $value ) {
            if ( ! is_bool( $value ) && Text_Redactor::is_sensitive_key( (string) $key ) ) {
                $sent[ $key ] = self::MASK;
            }
        }
        return $sent;
    }
}
