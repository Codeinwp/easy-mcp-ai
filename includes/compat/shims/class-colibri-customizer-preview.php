<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Customizer_Registration_Shim;
use Easy_MCP_AI\Compat\Manager_Previewing;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Colibri_Customizer_Preview extends Customizer_Registration_Shim {

    const BEFORE_OPTIONS = -1;

    const AFTER_OPTIONS = 1;

    private $theme_class;

    private $changed = null;

    public function __construct( string $theme_class = 'ColibriWP\\Theme\\Theme' ) {
        $this->theme_class = $theme_class;
    }

    public function id(): string {
        return 'colibri-customizer-preview';
    }

    public function is_needed(): bool {
        if ( ! class_exists( $this->theme_class, false ) ) {
            return false;
        }
        $gate = array( call_user_func( array( $this->theme_class, 'getInstance' ) )->getCustomizer(), 'isCustomizer' );
        if ( ! is_callable( $gate ) ) {
            return false;
        }
        $gated = true;
        call_user_func(
            $gate,
            static function () use ( &$gated ): void {
                $gated = false;
            }
        );
        return $gated;
    }

    protected function callbacks(): array {
        return array(
            self::BEFORE_OPTIONS => function ( object $manager ): void {
                if ( property_exists( $manager, 'previewing' ) ) {
                    $this->changed = array(
                        'manager'    => $manager,
                        'previewing' => Manager_Previewing::set( $manager, true ),
                    );
                }
            },
            self::AFTER_OPTIONS  => function (): void {
                $this->restore();
            },
        );
    }

    protected function restore(): void {
        if ( null !== $this->changed ) {
            Manager_Previewing::set( $this->changed['manager'], $this->changed['previewing'] );
            $this->changed = null;
        }
    }
}
