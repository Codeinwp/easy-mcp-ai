<?php

namespace Easy_MCP_AI\Tools\GeneratePress;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class GP_Elements {

    const POST_TYPE = 'gp_elements';

    const TYPES = array( 'block', 'header', 'hook', 'layout' );

    const TYPE_KEY = '_generate_element_type';

    const CONTENT_KEY = '_generate_element_content';

    const NOTES_KEY = '_generate_element_internal_notes';

    const BLOCK_TYPE_KEY = '_generate_block_type';

    const LOOP_ITEM_KEY = '_generate_post_loop_item_display';

    const LANGUAGES_KEY = '_generate_element_ignore_languages';

    const HOOK_FIELDS = array(
        'hook'                => '_generate_hook',
        'custom_hook'         => '_generate_custom_hook',
        'priority'            => '_generate_hook_priority',
        'disable_site_header' => '_generate_hook_disable_site_header',
        'disable_site_footer' => '_generate_hook_disable_site_footer',
        'execute_shortcodes'  => '_generate_hook_execute_shortcodes',
        'execute_php'         => '_generate_hook_execute_php',
    );

    const BLOCK_HOOK_FIELDS = array( 'hook', 'custom_hook', 'priority' );

    const SWITCHES = array( 'disable_site_header', 'disable_site_footer', 'execute_shortcodes', 'execute_php' );

    const CONDITIONS = array(
        'display_conditions' => '_generate_element_display_conditions',
        'exclude_conditions' => '_generate_element_exclude_conditions',
        'user_conditions'    => '_generate_element_user_conditions',
    );

    const CONDITION_FIELDS = array(
        'display_conditions' => array( 'display-condition', 'display-condition-object' ),
        'exclude_conditions' => array( 'exclude-condition', 'exclude-condition-object' ),
        'user_conditions'    => array( 'user-condition', null ),
    );

    const HEADER_UNGUARDED = array(
        '_generate_hero_padding_top_mobile',
        '_generate_hero_padding_right_mobile',
        '_generate_hero_padding_bottom_mobile',
        '_generate_hero_padding_left_mobile',
    );

    const NONCE_FIELD  = 'generate_elements_nonce';
    const NONCE_ACTION = 'class-metabox.php';

    const MEASURED = 'GP Premium 2.5.0';

    public static function present(): bool {
        return function_exists( 'get_template' ) && 'generatepress' === \get_template() && class_exists( 'GeneratePress_Elements_Helper', false ) && class_exists( 'GeneratePress_Conditions', false );
    }

    public static function hooks(): array {
        self::require_method( 'GeneratePress_Elements_Helper', 'get_available_hooks' );
        $hooks = array();
        foreach ( (array) \GeneratePress_Elements_Helper::get_available_hooks() as $group ) {
            foreach ( (array) ( is_array( $group ) && isset( $group['hooks'] ) ? $group['hooks'] : array() ) as $hook ) {
                if ( is_string( $hook ) && '' !== $hook ) {
                    $hooks[] = $hook;
                }
            }
        }
        return array_values( array_unique( $hooks ) );
    }

    public static function location_rules(): array {
        self::require_method( 'GeneratePress_Conditions', 'get_conditions' );
        return self::flatten( (array) \GeneratePress_Conditions::get_conditions(), 'locations' );
    }

    public static function user_rules(): array {
        self::require_method( 'GeneratePress_Conditions', 'get_user_conditions' );
        if ( ! function_exists( 'get_editable_roles' ) && defined( 'ABSPATH' ) && is_readable( ABSPATH . 'wp-admin/includes/user.php' ) ) {
            require_once ABSPATH . 'wp-admin/includes/user.php';
        }
        if ( ! function_exists( 'get_editable_roles' ) ) {
            throw new \RuntimeException( "GP Premium's user rules cannot be read: WordPress's get_editable_roles() is not available. Nothing was read or changed." );
        }
        return self::flatten( (array) \GeneratePress_Conditions::get_user_conditions(), 'rules' );
    }

    public static function custom_hook_kept( string $hook, string $type ): bool {
        self::require_method( 'GeneratePress_Block_Elements', 'get_instance' );
        self::require_method( 'GeneratePress_Block_Elements', 'sanitize_custom_hook' );
        if ( '0' === $hook || ( 'hook' === $type && 'zero' === $hook ) ) {
            return false;
        }
        return $hook === \GeneratePress_Block_Elements::get_instance()->sanitize_custom_hook( $hook );
    }

    public static function tools_write( string $key, int $element ): bool {
        $type = $element > 0 ? (string) \get_post_meta( $element, self::TYPE_KEY, true ) : '';
        if ( $element > 0 && ! in_array( $type, self::TYPES, true ) ) {
            return false;
        }
        $fields = array( self::NOTES_KEY );
        if ( 0 === self::loop_parent( $element ) ) {
            $fields = array_merge( $fields, array_values( self::CONDITIONS ) );
        }
        if ( in_array( $type, array( '', 'hook', 'header' ), true ) ) {
            $fields[] = self::CONTENT_KEY;
        }
        if ( in_array( $type, array( '', 'hook' ), true ) ) {
            $fields = array_merge( $fields, array_values( self::HOOK_FIELDS ) );
        } elseif ( 'block' === $type && in_array( (string) \get_post_meta( $element, self::BLOCK_TYPE_KEY, true ), array( '', 'hook' ), true ) ) {
            $fields = array_merge( $fields, array_values( array_intersect_key( self::HOOK_FIELDS, array_flip( self::BLOCK_HOOK_FIELDS ) ) ) );
        }
        return in_array( $key, $fields, true );
    }

    public static function loop_parent( int $element ): int {
        if ( $element <= 0 || 'content-template' !== \get_post_meta( $element, self::BLOCK_TYPE_KEY, true ) || ! \get_post_meta( $element, self::LOOP_ITEM_KEY, true ) ) {
            return 0;
        }
        $post = \get_post( $element );
        return is_object( $post ) ? (int) ( $post->post_parent ?? 0 ) : 0;
    }

    public static function php_runs(): bool {
        return method_exists( 'GeneratePress_Elements_Helper', 'should_execute_php' ) && (bool) \GeneratePress_Elements_Helper::should_execute_php();
    }

    public static function form( int $post_id, string $type, array $fields, array $conditions ): array {
        $form = array(
            self::NONCE_FIELD => \wp_create_nonce( self::NONCE_ACTION ),
            self::TYPE_KEY    => $type,
        );
        $skip = array_merge( array( self::TYPE_KEY, self::CONTENT_KEY, self::NOTES_KEY ), array_values( self::CONDITIONS ) );
        foreach ( array_keys( (array) \get_post_meta( $post_id ) ) as $key ) {
            $key = (string) $key;
            if ( 0 !== strpos( $key, '_generate_' ) || in_array( $key, $skip, true ) ) {
                continue;
            }
            $value = \get_post_meta( $post_id, $key, true );
            if ( is_scalar( $value ) ) {
                $form[ $key ] = self::posted_as( $key, (string) $value, $type );
            }
        }
        if ( 'header' === $type ) {
            foreach ( self::HEADER_UNGUARDED as $key ) {
                $form += array( $key => '' );
            }
        }
        foreach ( $fields as $key => $value ) {
            if ( null === $value ) {
                unset( $form[ $key ] );
            } else {
                $form[ $key ] = $value;
            }
        }
        foreach ( self::CONDITION_FIELDS as $argument => $names ) {
            $list = $conditions[ $argument ];
            if ( null === $names[1] ) {
                $form[ $names[0] ] = array_values( array_map( 'strval', $list ) );
                continue;
            }
            $form[ $names[0] ] = array_values( array_map( static function ( array $condition ): string { return $condition['rule']; }, $list ) );
            $form[ $names[1] ] = array_values( array_map( static function ( array $condition ): string { return $condition['object']; }, $list ) );
        }
        return $form;
    }

    private static function posted_as( string $key, string $value, string $type ): string {
        $posted_as_is = in_array( $key, array( self::HOOK_FIELDS['priority'], self::LANGUAGES_KEY ), true ) || in_array( $key, self::HEADER_UNGUARDED, true );
        if ( '0' === $value && in_array( $type, array( 'hook', 'header' ), true ) && ! $posted_as_is ) {
            return 'zero';
        }
        return $value;
    }

    public static function save( int $post_id, array $form ): void {
        $metabox = self::metabox();
        $post    = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Kept to put back.
        $request = $_REQUEST; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Kept to put back.
        try {
            $_POST    = \wp_slash( $form );
            $_REQUEST = array_merge( $request, $_POST );
            $metabox->save( $post_id );
        } catch ( \Throwable $e ) {
            throw new \Easy_MCP_AI\MCP\Detailed_Runtime_Error( sprintf( 'GP Premium\'s save of element %d stopped partway, so some of its fields may be saved and others not. Read the element again before trying again.', $post_id ), 'GP Premium said: ' . (string) \Easy_MCP_AI\Text_Redactor::redact( $e->getMessage() ), $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        } finally {
            $_POST    = $post;
            $_REQUEST = $request;
        }
    }

    public static function require_save(): void {
        self::metabox();
    }

    private static function metabox(): object {
        if ( ! class_exists( 'GeneratePress_Elements_Metabox', false ) ) {
            self::require_method( 'GeneratePress_Elements_Helper', 'get_available_hooks' );
            $reflection = new \ReflectionClass( 'GeneratePress_Elements_Helper' );
            $file       = dirname( (string) $reflection->getFileName() ) . '/class-metabox.php';
            if ( ! is_readable( $file ) ) {
                throw self::changed( 'its Element screen file, elements/class-metabox.php' );
            }
            require_once $file;
            self::unhook_metabox();
        }
        self::require_method( 'GeneratePress_Elements_Metabox', 'get_instance' );
        self::require_method( 'GeneratePress_Elements_Metabox', 'save' );
        return \GeneratePress_Elements_Metabox::get_instance();
    }

    private static function unhook_metabox(): void {
        $registry = $GLOBALS['wp_filter'] ?? array();
        if ( ! is_iterable( $registry ) ) {
            return;
        }
        $bound = array();
        foreach ( $registry as $hook => $wp_hook ) {
            $callbacks = is_object( $wp_hook ) && isset( $wp_hook->callbacks ) ? $wp_hook->callbacks : array();
            foreach ( (array) $callbacks as $priority => $at ) {
                foreach ( (array) $at as $callback ) {
                    $function = is_array( $callback ) && isset( $callback['function'] ) ? $callback['function'] : null;
                    if ( is_array( $function ) && isset( $function[0] ) && $function[0] instanceof \GeneratePress_Elements_Metabox ) {
                        $bound[] = array( (string) $hook, $function, (int) $priority );
                    }
                }
            }
        }
        foreach ( $bound as $hooked ) {
            \remove_action( $hooked[0], $hooked[1], $hooked[2] );
        }
    }

    private static function flatten( array $groups, string $items ): array {
        $rules = array();
        foreach ( $groups as $group ) {
            if ( ! is_array( $group ) || ! isset( $group[ $items ] ) || ! is_array( $group[ $items ] ) ) {
                continue;
            }
            foreach ( $group[ $items ] as $rule => $label ) {
                $rules[ (string) $rule ] = is_scalar( $label ) ? html_entity_decode( (string) $label, ENT_QUOTES ) : (string) $rule;
            }
        }
        return $rules;
    }

    private static function require_method( string $class, string $method ): void {
        if ( ! method_exists( $class, $method ) ) {
            throw self::changed( $class . '::' . $method . '()' );
        }
    }

    private static function changed( string $what ): \RuntimeException {
        return new \RuntimeException( sprintf( 'This GP Premium release no longer has %s, which the Elements tools use (measured on %s). Nothing was read or changed.', $what, self::MEASURED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }
}
