<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Added_Hooks;
use Easy_MCP_AI\Compat\Compat_Shim;
use Easy_MCP_AI\Compat\Manager_Previewing;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Flatsome_Customizer_Loader extends Compat_Shim {

    const TOOLS = array( 'wp_get_theme_mods', 'wp_update_theme_mod', 'wp_delete_theme_mod', 'wp_update_custom_css', 'wp_cli_run' );

    const PRIORITY = PHP_INT_MIN;

    const FILE = 'inc/admin/admin-init.php';

    const INIT_PRIORITY = 5;

    const LOADED_FUNCTION = 'flatsome_customizer_nav_elements';

    const KIRKI_NOTICE = 'Kirki::add_field';

    private $theme_class;

    private $theme_dir;

    private $loaded_function;

    private $callback = null;

    private $added = array();

    public function __construct( string $theme_class = 'Flatsome_Option', ?string $theme_dir = null, string $loaded_function = self::LOADED_FUNCTION ) {
        $this->theme_class     = $theme_class;
        $this->theme_dir       = $theme_dir;
        $this->loaded_function = $loaded_function;
    }

    public function id(): string {
        return 'flatsome-customizer-loader';
    }

    public function applies_to( $tool ): bool {
        return is_object( $tool ) && method_exists( $tool, 'get_name' ) && in_array( $tool->get_name(), self::TOOLS, true );
    }

    public function is_needed(): bool {
        return '' !== $this->file() && ! function_exists( $this->loaded_function ) && current_user_can( 'manage_options' );
    }

    public function enter( array $arguments = array(), $tool = null ): ?\stdClass {
        if ( null !== $this->callback ) {
            return null;
        }
        $this->added    = array();
        $this->callback = function ( $manager ): void {
            $this->load( $manager );
        };
        add_action( 'customize_register', $this->callback, self::PRIORITY );
        return new \stdClass();
    }

    public function leave( $state = null ): void {
        if ( null === $this->callback || ! $state instanceof \stdClass ) {
            return;
        }
        remove_action( 'customize_register', $this->callback, self::PRIORITY );
        Added_Hooks::remove( $this->added );
        $this->added    = array();
        $this->callback = null;
    }

    private function load( object $manager ): void {
        if ( ! $this->is_needed() || ! property_exists( $manager, 'previewing' ) ) {
            return;
        }
        Added_Hooks::record(
            function () use ( $manager ): void {
                $file = $this->file();
                if ( ! in_array( realpath( $file ), get_included_files(), true ) ) {
                    require $file;
                }
                $include_options = self::init_callback_of( $file );
                if ( null !== $include_options ) {
                    self::include_options( $manager, $include_options );
                }
            },
            $this->added
        );
    }

    private static function include_options( object $manager, \Closure $include_options ): void {
        $quiet = static function ( $trigger, $function_name = '' ) {
            return self::KIRKI_NOTICE === $function_name ? false : $trigger;
        };
        add_filter( 'doing_it_wrong_trigger_error', $quiet, 10, 2 );
        $previewing = Manager_Previewing::set( $manager, true );
        $late       = array();
        try {
            Added_Hooks::record( $include_options, $late );
            foreach ( $late as $hooked ) {
                if ( 'init' === $hooked['hook'] ) {
                    call_user_func( $hooked['function'] );
                }
            }
        } finally {
            Manager_Previewing::set( $manager, $previewing );
            remove_filter( 'doing_it_wrong_trigger_error', $quiet, 10 );
        }
    }

    private static function init_callback_of( string $file ): ?\Closure {
        $init = $GLOBALS['wp_filter']['init'] ?? null;
        foreach ( (array) ( is_object( $init ) ? $init->callbacks[ self::INIT_PRIORITY ] ?? array() : array() ) as $hooked ) {
            $callback = $hooked['function'] ?? null;
            if ( $callback instanceof \Closure && realpath( $file ) === ( new \ReflectionFunction( $callback ) )->getFileName() ) {
                return $callback;
            }
        }
        return null;
    }

    private function file(): string {
        if ( ! class_exists( $this->theme_class, false ) ) {
            return '';
        }
        $dir  = null !== $this->theme_dir ? $this->theme_dir : (string) get_template_directory();
        $path = '' === $dir ? '' : trailingslashit( $dir ) . self::FILE;
        return '' !== $path && is_readable( $path ) ? $path : '';
    }
}
