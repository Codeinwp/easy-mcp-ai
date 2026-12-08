<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Compat_Shim;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Tenweb_Save_Purge extends Compat_Shim {

    const ADMIN_CLASS = 'TenWebOptimizer\\OptimizerAdmin';

    const CALLBACK = 'post_clear_all_cache';

    const PRIORITY = 10;
    const ACCEPTED_ARGS = 3;

    private $admin_class;

    private $hooked = null;

    public function __construct( string $admin_class = self::ADMIN_CLASS ) {
        $this->admin_class = $admin_class;
    }

    public function id() {
        return 'tenweb-save-purge';
    }

    public function applies_to( $tool ) {
        return is_object( $tool );
    }

    public function is_needed() {
        $callback = $this->callback();
        if ( null === $callback || false !== has_action( 'save_post', $callback ) ) {
            return false;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the same presence check 10Web makes before hooking.
        if ( isset( $_GET['two_nooptimize'] ) || isset( $_GET['two_action'] ) ) {
            return false;
        }
        return current_user_can( 'manage_options' );
    }

    public function enter( array $arguments = array(), $tool = null ) {
        if ( null !== $this->hooked ) {
            return null;
        }
        $callback = $this->callback();
        if ( null === $callback ) {
            return null;
        }
        add_action( 'save_post', $callback, self::PRIORITY, self::ACCEPTED_ARGS );
        $this->hooked = $callback;
        return null;
    }

    public function leave( $state = null ): void {
        if ( null === $this->hooked ) {
            return;
        }
        remove_action( 'save_post', $this->hooked, self::PRIORITY );
        $this->hooked = null;
    }

    private function callback(): ?array {
        if ( ! class_exists( $this->admin_class, false ) || ! method_exists( $this->admin_class, self::CALLBACK ) ) {
            return null;
        }
        try {
            $property = new \ReflectionProperty( $this->admin_class, 'instance' );
        } catch ( \ReflectionException $e ) {
            return null;
        }
        if ( ! $property->isStatic() ) {
            return null;
        }
        if ( PHP_VERSION_ID < 80100 ) {
            $property->setAccessible( true );
        }
        $instance = $property->getValue();
        if ( ! is_callable( array( $instance, self::CALLBACK ) ) ) {
            return null;
        }
        return array( $instance, self::CALLBACK );
    }
}
