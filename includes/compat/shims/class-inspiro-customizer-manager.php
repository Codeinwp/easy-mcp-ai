<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Customizer_Registration_Shim;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Inspiro_Customizer_Manager extends Customizer_Registration_Shim {

    const PRIORITY = PHP_INT_MIN;

    private $theme_class;

    private $before = null;

    public function __construct( string $theme_class = 'Inspiro_Customizer' ) {
        $this->theme_class = $theme_class;
    }

    public function id(): string {
        return 'inspiro-customizer-manager';
    }

    public function is_needed(): bool {
        return array() !== self::without_manager( $this->configurations() );
    }

    protected function callbacks(): array {
        return array(
            self::PRIORITY => function ( object $manager ): void {
                $this->rebuild( $manager );
            },
        );
    }

    protected function restore(): void {
        if ( null !== $this->before ) {
            $this->theme()->config_class_names = $this->before;
            $this->before                      = null;
        }
    }

    private function rebuild( object $manager ): void {
        $configurations = $this->configurations();
        $rebuilt        = array();
        foreach ( self::without_manager( $configurations ) as $class ) {
            $rebuilt[ $class ] = (object) call_user_func( array( $class, 'config' ), $manager );
        }
        if ( array() !== $rebuilt ) {
            $this->before                      = $configurations;
            $this->theme()->config_class_names = array_replace( $configurations, $rebuilt );
        }
    }

    private function theme(): ?object {
        $get = array( $this->theme_class, 'get_instance' );
        return class_exists( $this->theme_class, false ) && is_callable( $get ) ? call_user_func( $get ) : null;
    }

    private function configurations(): array {
        $theme          = $this->theme();
        $configurations = null === $theme ? null : ( get_object_vars( $theme )['config_class_names'] ?? null );
        return is_array( $configurations ) ? $configurations : array();
    }

    private static function without_manager( array $configurations ): array {
        $classes = array();
        foreach ( $configurations as $class => $configuration ) {
            $controls = $configuration->control ?? array();
            foreach ( isset( $controls['id'] ) ? array( $controls ) : $controls as $control ) {
                if ( in_array( null, $control['callable_choices'][1] ?? array(), true ) ) {
                    $classes[] = $class;
                    break;
                }
            }
        }
        return $classes;
    }
}
