<?php
namespace Easy_MCP_AI\Tools\OceanWP;

use Easy_MCP_AI\MCP\Wp_Die_Trap;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Ocean_Extra {

    const BOX_MANAGER = 'oceanwp_mb_settings';

    const LIST_OPTIONS = array( 'oe_widgets_settings', 'oe_metabox_posttypes_settings' );

    const SWITCHES = array(
        'oe_library_active_status'                        => 'yes',
        'oe_display_front_end_style_editor_active_status' => 'yes',
    );

    const SWITCH_DEFAULTS = array(
        'oe_library_active_status'                        => 'yes',
        'oe_display_front_end_style_editor_active_status' => 'no',
        'oe_svg_support_active_status'                    => 'no',
    );

    const WIDGETS = array( 'about-me', 'contact-info', 'custom-links', 'custom-menu', 'facebook', 'flickr', 'instagram', 'mailchimp', 'recent-posts', 'social', 'social-share', 'tags', 'twitter', 'video', 'custom-header-logo', 'custom-header-nav' );

    const SAVE_LIST = 'oceanwp_cp_save_panel_settings';

    const SAVE_PANELS = 'oceanwp_cp_save_customizer_settings';

    const SAVE_SWITCH = 'oceanwp_cp_save_single_option';

    const HANDLER_METHODS = array(
        self::SAVE_LIST   => 'save_panel_settings',
        self::SAVE_PANELS => 'save_customizer_settings',
        self::SAVE_SWITCH => 'save_single_option',
    );

    const NOT_ADMINISTRATOR = 'You do not have sufficient privileges for this action.';

    public static function present(): bool {
        return function_exists( 'get_template' ) && 'oceanwp' === \get_template() && function_exists( 'ocean_post_setting_data' );
    }

    public static function box( string $post_type ): array {
        foreach ( array( 'get_instance', 'register_control_types', 'register', 'posts_register' ) as $method ) {
            if ( ! method_exists( 'OceanWP_Post_Metabox', $method ) ) {
                throw self::changed( 'OceanWP_Post_Metabox::' . $method . '()' );
            }
        }
        if ( ! function_exists( 'butterbean_loader_100' ) ) {
            throw self::changed( 'butterbean_loader_100()' );
        }
        return self::with_screen(
            $post_type,
            static function () use ( $post_type ): array {
                \butterbean_loader_100();
                if ( ! function_exists( 'butterbean' ) || ! class_exists( 'ButterBean_Manager', false ) ) {
                    throw self::changed( 'ButterBean' );
                }
                $butterbean = \butterbean();
                foreach ( array( 'register_manager_types', 'register_section_types', 'register_control_types', 'register_setting_types', 'get_manager', 'unregister_manager' ) as $method ) {
                    if ( ! method_exists( $butterbean, $method ) ) {
                        throw self::changed( 'ButterBean::' . $method . '()' );
                    }
                }
                $earlier = is_array( $butterbean->managers ?? null ) && isset( $butterbean->managers[ self::BOX_MANAGER ] ) ? $butterbean->managers[ self::BOX_MANAGER ] : null;
                $butterbean->unregister_manager( self::BOX_MANAGER );
                $manager = null;
                try {
                    $box = \OceanWP_Post_Metabox::get_instance();
                    $box->register_control_types( $butterbean );
                    $butterbean->register_manager_types();
                    $butterbean->register_section_types();
                    $butterbean->register_control_types();
                    $butterbean->register_setting_types();
                    $box->register( $butterbean, $post_type );
                    $box->posts_register( $butterbean, $post_type );
                    $manager = $butterbean->get_manager( self::BOX_MANAGER );
                    if ( ! is_object( $manager ) ) {
                        throw self::changed( 'its box manager ' . self::BOX_MANAGER );
                    }
                    return self::controls_of( $manager );
                } finally {
                    if ( null === $earlier && is_object( $manager ) ) {
                        self::unhook_sanitizers( $manager );
                    }
                    $butterbean->unregister_manager( self::BOX_MANAGER );
                    if ( null !== $earlier ) {
                        $butterbean->managers[ self::BOX_MANAGER ] = $earlier;
                    }
                }
            }
        );
    }

    private static function unhook_sanitizers( $manager ): void {
        foreach ( is_array( $manager->settings ?? null ) ? $manager->settings : array() as $setting ) {
            if ( is_object( $setting ) && ! empty( $setting->sanitize_callback ) && isset( $setting->name ) && is_string( $setting->name ) ) {
                \remove_filter( 'butterbean_' . self::BOX_MANAGER . '_sanitize_' . $setting->name, $setting->sanitize_callback, 10 );
            }
        }
    }

    private static function controls_of( $manager ): array {
        $sections = is_array( $manager->sections ?? null ) ? $manager->sections : array();
        $controls = array();
        foreach ( is_array( $manager->controls ?? null ) ? $manager->controls : array() as $name => $control ) {
            if ( ! is_object( $control ) ) {
                continue;
            }
            $section = isset( $control->section ) && is_string( $control->section ) ? $control->section : '';
            $entry   = array(
                'label'         => self::text( $control->label ?? '' ),
                'section'       => $section,
                'section_label' => isset( $sections[ $section ] ) && is_object( $sections[ $section ] ) ? self::text( $sections[ $section ]->label ?? '' ) : '',
                'type'          => isset( $control->type ) && is_string( $control->type ) ? $control->type : '',
                'choices'       => self::choices_of( $control->choices ?? array() ),
            );
            $keys = isset( $control->settings ) && is_array( $control->settings ) && array() !== $control->settings ? $control->settings : array( 'default' => (string) $name );
            foreach ( $keys as $part => $key ) {
                if ( ! is_string( $key ) || '' === $key ) {
                    continue;
                }
                $controls[ $key ] = 'default' === $part ? $entry : array_merge(
                    $entry,
                    array(
                        'label'   => $entry['label'] . ': ' . str_replace( '_', ' ', (string) $part ),
                        'choices' => array(),
                    )
                );
            }
        }
        return $controls;
    }

    private static function choices_of( $choices ): array {
        $list = array();
        foreach ( is_array( $choices ) ? $choices : array() as $value => $label ) {
            $list[ $value ] = self::text( $label );
        }
        return $list;
    }

    public static function is_choice( array $choices, $value ): bool {
        if ( ! is_string( $value ) && ! is_int( $value ) ) {
            return false;
        }
        $value = (string) $value;
        return array_key_exists( $value, $choices ) || ( '' === $value && array_key_exists( '0', $choices ) );
    }

    public static function post_types_with_box(): array {
        if ( ! function_exists( 'oe_metabox_support_post_types' ) ) {
            throw self::changed( 'oe_metabox_support_post_types()' );
        }
        return self::names(
            self::with_library_type(
                static function () {
                    return \oe_metabox_support_post_types();
                }
            )
        );
    }

    public static function registered_settings( string $post_type ): array {
        if ( ! function_exists( 'ocean_post_setting_data' ) ) {
            throw self::changed( 'ocean_post_setting_data()' );
        }
        $settings = array();
        foreach ( (array) \ocean_post_setting_data() as $key => $data ) {
            $subtype = is_array( $data ) && isset( $data['subType'] ) ? (string) $data['subType'] : '';
            if ( ! is_string( $key ) || ( '' !== $subtype && $subtype !== $post_type ) || ! \registered_meta_key_exists( 'post', $key, $subtype ) ) {
                continue;
            }
            $settings[ $key ] = array(
                'type'    => isset( $data['type'] ) ? (string) $data['type'] : 'string',
                'default' => $data['value'] ?? null,
            );
        }
        return $settings;
    }

    public static function panels(): array {
        self::require_theme_panel_reads();
        $panels = array();
        foreach ( (array) \Ocean_Extra_New_Theme_Panel::get_panels() as $name => $panel ) {
            $panels[] = array(
                'name'  => (string) $name,
                'label' => is_array( $panel ) ? self::text( $panel['label'] ?? '' ) : '',
                'on'    => (bool) \Ocean_Extra_New_Theme_Panel::get_setting( (string) $name ),
            );
        }
        return $panels;
    }

    private static function customizer_search_on(): bool {
        self::require_theme_panel_reads();
        return (bool) \Ocean_Extra_New_Theme_Panel::get_setting( 'customizer-search' );
    }

    private static function widgets(): array {
        return self::names(
            self::without_switch(
                'ocean_custom_widgets',
                'control_widgets',
                static function () {
                    return \apply_filters( 'ocean_custom_widgets', self::WIDGETS );
                }
            )
        );
    }

    private static function with_library_type( callable $read ) {
        $hook     = 'ocean_main_metaboxes_post_types';
        $callback = array( 'Ocean_Extra_My_Library', 'add_metabox' );
        if ( ! class_exists( 'Ocean_Extra_My_Library', false ) || ! is_callable( $callback ) ) {
            return $read();
        }
        \add_filter( $hook, $callback, 20 );
        try {
            return $read();
        } finally {
            \remove_filter( $hook, $callback, 20 );
        }
    }

    private static function box_post_types_all(): array {
        if ( ! function_exists( 'oe_metabox_support_post_types' ) ) {
            throw self::changed( 'oe_metabox_support_post_types()' );
        }
        $types = self::names(
            self::with_library_type(
                static function () {
                    return self::without_switch(
                        'ocean_main_metaboxes_post_types',
                        'control_metaboxes',
                        static function () {
                            return \oe_metabox_support_post_types();
                        }
                    );
                }
            )
        );
        if ( in_array( 'ae_global_templates', $types, true ) && ! self::anywhere_elementor_active() ) {
            $types = array_values( array_diff( $types, array( 'ae_global_templates' ) ) );
        }
        return $types;
    }

    private static function list_on( string $option, array $all ): array {
        $stored = \get_option( $option, -1 );
        if ( -1 === $stored ) {
            return $all;
        }
        $on = array();
        foreach ( $all as $name ) {
            if ( is_array( $stored ) && ! empty( $stored[ $name ] ) ) {
                $on[] = $name;
            }
        }
        return $on;
    }

    public static function modules(): array {
        $lists = array(
            'widgets'        => array( 'oe_widgets_settings', self::widgets() ),
            'box_post_types' => array( 'oe_metabox_posttypes_settings', self::box_post_types_all() ),
        );
        $modules = array( 'panels' => array_column( self::panels(), 'on', 'name' ) );
        foreach ( $lists as $module => list( $option, $all ) ) {
            $on                 = self::list_on( $option, $all );
            $modules[ $module ] = array();
            foreach ( $all as $name ) {
                $modules[ $module ][ $name ] = in_array( $name, $on, true );
            }
        }
        $modules['library']                = self::switch_on( 'oe_library_active_status' );
        $modules['front_end_style_editor'] = self::switch_on( 'oe_display_front_end_style_editor_active_status' );
        $modules['svg_uploads']            = self::switch_on( 'oe_svg_support_active_status' );
        return $modules;
    }

    public static function forget_cached_modules(): void {
        \wp_cache_delete( 'alloptions', 'options' );
        \wp_cache_delete( 'notoptions', 'options' );
        foreach ( array_merge( array( 'oe_panels_settings' ), self::LIST_OPTIONS, array_keys( self::SWITCH_DEFAULTS ) ) as $option ) {
            \wp_cache_delete( $option, 'options' );
        }
    }

    private static function switch_on( string $option ): bool {
        return 'yes' === \get_option( $option, self::SWITCH_DEFAULTS[ $option ] );
    }

    public static function user_is_administrator(): bool {
        return \current_user_can( 'administrator' );
    }

    public static function save_list( string $option, array $on ): string {
        if ( ! in_array( $option, self::LIST_OPTIONS, true ) ) {
            throw new \InvalidArgumentException( sprintf( '%s is not a module list Ocean Extra\'s theme panel saves.', $option ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return self::fire(
            self::SAVE_LIST,
            static function () use ( $option, $on ): array {
                return array(
                    'nonce'       => \wp_create_nonce( 'oceanwp_theme_panel' ),
                    'form_fields' => http_build_query(
                        array(
                            'option_name' => $option,
                            $option       => array_fill_keys( $on, 'true' ),
                        )
                    ),
                );
            }
        );
    }

    public static function save_panels( array $on ): string {
        $fields = array_fill_keys( $on, 'true' );
        if ( self::customizer_search_on() ) {
            $fields['customizer-search'] = 'true';
        }
        return self::fire(
            self::SAVE_PANELS,
            static function () use ( $fields ): array {
                return array(
                    'form_fields' => http_build_query(
                        array(
                            'customizer_control_nonce' => \wp_create_nonce( 'customizer_control' ),
                            'option_name'              => 'oe_panels_settings',
                            'oe_panels_settings'       => $fields,
                        )
                    ),
                );
            }
        );
    }

    public static function save_switch( string $option, bool $on ): string {
        if ( ! isset( self::SWITCHES[ $option ] ) ) {
            throw new \InvalidArgumentException( sprintf( '%s is not a module switch this tool changes.', $option ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return self::fire(
            self::SAVE_SWITCH,
            static function () use ( $option, $on ): array {
                return array(
                    '_nonce'      => \wp_create_nonce( 'ocean_save_single_option' ),
                    'option_name' => $option,
                    'value'       => $on ? 'yes' : 'no',
                );
            }
        );
    }

    public static function require_handlers( array $actions ): void {
        self::load_theme_panel();
        foreach ( $actions as $action ) {
            if ( ! self::hooks_own_handler( $action ) ) {
                throw self::changed( 'its wp_ajax_' . $action . ' handler' );
            }
        }
    }

    private static function hooks_own_handler( string $action ): bool {
        $method = self::HANDLER_METHODS[ $action ] ?? null;
        foreach ( self::hooked( 'wp_ajax_' . $action ) as $at_priority ) {
            foreach ( $at_priority as $entry ) {
                $callback = $entry['function'] ?? null;
                if ( is_array( $callback ) && isset( $callback[0], $callback[1] ) && $callback[0] instanceof \Ocean_Extra_New_Theme_Panel && $method === $callback[1] ) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function hooked( string $hook ): array {
        $registry = $GLOBALS['wp_filter'] ?? null;
        $hooks    = is_array( $registry ) || $registry instanceof \ArrayAccess ? $registry : array();
        $entry    = isset( $hooks[ $hook ] ) ? $hooks[ $hook ] : null;
        return is_object( $entry ) && isset( $entry->callbacks ) && is_array( $entry->callbacks ) ? $entry->callbacks : array();
    }

    private static function fire( string $action, callable $post ): string {
        self::load_theme_panel();
        $hook = 'wp_ajax_' . $action;
        if ( ! self::hooks_own_handler( $action ) ) {
            throw self::changed( 'its ' . $hook . ' handler' );
        }
        $replied    = new \RuntimeException( 'Ocean Extra replied.' );
        $guard      = array( Wp_Die_Trap::class, 'refuse_send_json' );
        $guard_at   = \has_action( 'doing_it_wrong_run', $guard );
        $doing_ajax = static function (): bool {
            return true;
        };
        $quiet      = static function ( $trigger, $function = '' ) {
            return 'wp_send_json' === $function ? false : $trigger;
        };
        $die        = Wp_Die_Trap::filter_for(
            static function () use ( $replied ): void {
                throw $replied;
            }
        );
        $saved_post    = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $saved_request = $_REQUEST; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $level         = ob_get_level();
        $output     = '';
        $finished   = false;
        $_POST      = $post();
        try {
            Wp_Die_Trap::run(
                static function () use ( $hook, $guard, $guard_at, $doing_ajax, $quiet, $die ): void {
                    if ( false !== $guard_at ) {
                        \remove_action( 'doing_it_wrong_run', $guard, $guard_at );
                    }
                    \add_filter( 'wp_doing_ajax', $doing_ajax, PHP_INT_MAX );
                    \add_filter( 'doing_it_wrong_trigger_error', $quiet, PHP_INT_MAX, 2 );
                    foreach ( Wp_Die_Trap::FILTERS as $filter ) {
                        \add_filter( $filter, $die, PHP_INT_MAX );
                    }
                    ob_start();
                    \do_action( $hook );
                },
                'Ocean Extra\'s ' . $action
            );
        } catch ( \RuntimeException $e ) {
            if ( $e !== $replied ) {
                throw $e;
            }
            $finished = true;
        } finally {
            while ( ob_get_level() > $level ) {
                $output = (string) ob_get_clean() . $output;
            }
            foreach ( Wp_Die_Trap::FILTERS as $filter ) {
                \remove_filter( $filter, $die, PHP_INT_MAX );
            }
            \remove_filter( 'doing_it_wrong_trigger_error', $quiet, PHP_INT_MAX );
            \remove_filter( 'wp_doing_ajax', $doing_ajax, PHP_INT_MAX );
            if ( false !== $guard_at && false === \has_action( 'doing_it_wrong_run', $guard ) ) {
                \add_action( 'doing_it_wrong_run', $guard, $guard_at, 1 );
            }
            $_POST    = $saved_post;
            $_REQUEST = $saved_request;
        }
        return self::reply_message( $action, $finished, $output );
    }

    private static function reply_message( string $action, bool $finished, string $output ): string {
        $reply   = json_decode( $output, true );
        $message = is_array( $reply ) && isset( $reply['data']['message'] ) && is_string( $reply['data']['message'] ) ? $reply['data']['message'] : '';
        if ( ! $finished || ! is_array( $reply ) || ! isset( $reply['success'] ) ) {
            throw new \RuntimeException( sprintf( 'Ocean Extra\'s %s handler did not answer with its reply, so whether it saved is unknown.%s It printed: "%s".', $action, Post_Type_Tool_Hint::may_reach( 'wp_oceanwp_get_modules' ) ? ' Read the modules again with wp_oceanwp_get_modules.' : '', self::text( substr( $output, 0, 200 ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( true !== $reply['success'] ) {
            throw new \RuntimeException( sprintf( 'Ocean Extra refused the change: %s Nothing was changed.', '' === $message ? 'it gave no reason.' : rtrim( $message, '.' ) . '.' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $message;
    }

    private static function load_theme_panel(): void {
        if ( ! class_exists( 'OceanWP_Theme_Panel', false ) ) {
            if ( ! function_exists( 'oceanwp_includes' ) ) {
                throw self::changed( 'the theme\'s oceanwp_includes()' );
            }
            self::with_screen(
                'dashboard',
                static function (): void {
                    \oceanwp_includes();
                }
            );
        }
        if ( ! method_exists( 'OceanWP_Theme_Panel', 'check_ajax_access' ) ) {
            throw self::changed( 'OceanWP_Theme_Panel::check_ajax_access()' );
        }
    }

    private static function anywhere_elementor_active(): bool {
        self::load_theme_panel();
        if ( ! function_exists( 'oceanwp_theme_panel' ) || ! method_exists( 'OceanWP_Theme_Panel', 'find_plugin_path' ) ) {
            throw self::changed( 'oceanwp_theme_panel()->find_plugin_path()' );
        }
        if ( ! function_exists( 'is_plugin_active' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        $path = \oceanwp_theme_panel()->find_plugin_path( 'anywhere-elementor' );
        return is_string( $path ) && \is_plugin_active( $path );
    }

    private static function without_switch( string $hook, string $method, callable $fn ) {
        $switch   = array( 'Ocean_Extra_New_Theme_Panel', $method );
        $priority = \has_filter( $hook, $switch );
        if ( false === $priority ) {
            return $fn();
        }
        $priority = (int) $priority;
        $own      = null;
        $later    = array();
        foreach ( self::hooked( $hook )[ $priority ] ?? array() as $entry ) {
            if ( ! isset( $entry['function'] ) ) {
                continue;
            }
            if ( null !== $own ) {
                $later[] = $entry;
            } elseif ( $switch === $entry['function'] ) {
                $own = $entry;
            }
        }
        \remove_filter( $hook, $switch, $priority );
        try {
            return $fn();
        } finally {
            \add_filter( $hook, $switch, $priority, (int) ( $own['accepted_args'] ?? 1 ) );
            foreach ( $later as $entry ) {
                \remove_filter( $hook, $entry['function'], $priority );
                \add_filter( $hook, $entry['function'], $priority, (int) ( $entry['accepted_args'] ?? 1 ) );
            }
        }
    }

    private static function with_screen( string $screen, callable $fn ) {
        if ( ! class_exists( 'WP_Screen', false ) ) {
            require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
        }
        if ( ! function_exists( 'get_current_screen' ) ) {
            require_once ABSPATH . 'wp-admin/includes/screen.php';
        }
        $had   = array_key_exists( 'current_screen', $GLOBALS );
        $saved = $had ? $GLOBALS['current_screen'] : null;
        $GLOBALS['current_screen'] = \WP_Screen::get( $screen ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
        try {
            return $fn();
        } finally {
            if ( $had ) {
                $GLOBALS['current_screen'] = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
            } else {
                unset( $GLOBALS['current_screen'] );
            }
        }
    }

    private static function require_theme_panel_reads(): void {
        foreach ( array( 'get_panels', 'get_setting' ) as $method ) {
            if ( ! method_exists( 'Ocean_Extra_New_Theme_Panel', $method ) ) {
                throw self::changed( 'Ocean_Extra_New_Theme_Panel::' . $method . '()' );
            }
        }
    }

    private static function changed( string $what ): \RuntimeException {
        $theme = function_exists( 'wp_get_theme' ) ? (string) \wp_get_theme( (string) \get_template() )->get( 'Version' ) : '';
        return new \RuntimeException(
            sprintf(
                'Ocean Extra %1$s with OceanWP %2$s changed what this tool calls (%3$s is missing), so nothing was read or changed. The tools are measured on Ocean Extra 2.6.5.',
                defined( 'OE_VERSION' ) ? (string) OE_VERSION : '(unknown version)',
                '' === $theme ? '(unknown version)' : $theme,
                $what
            )
        );
    }

    private static function names( $list ): array {
        $names = array();
        foreach ( is_array( $list ) ? $list : array() as $name ) {
            if ( is_string( $name ) && '' !== $name && ! in_array( $name, $names, true ) ) {
                $names[] = $name;
            }
        }
        return $names;
    }

    private static function text( $value ): string {
        return is_scalar( $value ) ? trim( html_entity_decode( \wp_strip_all_tags( (string) $value ), ENT_QUOTES, 'UTF-8' ) ) : '';
    }
}
