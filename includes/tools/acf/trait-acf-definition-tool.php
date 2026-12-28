<?php

namespace Easy_MCP_AI\Tools\ACF;

use Easy_MCP_AI\Nested_Secrets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Acf_Definition_Tool {

    public function get_category() {
        return 'acf';
    }

    public function get_required_capability() {
        return Acf_Definitions::capability();
    }

    public function get_approval_policy( array $arguments ) {
        return self::is_dry_run( $arguments ) ? 'never' : 'inherit';
    }

    public function is_read_only_call( array $arguments ) {
        return self::is_dry_run( $arguments );
    }

    private static function is_dry_run( array $arguments ): bool {
        return ! isset( $arguments['dry_run'] ) || ( rest_is_boolean( $arguments['dry_run'] ) && rest_sanitize_boolean( $arguments['dry_run'] ) );
    }

    public function get_annotations() {
        return array( 'title' => $this->get_title(), 'readOnlyHint' => false, 'destructiveHint' => false, 'openWorldHint' => false );
    }

    private static function dry_run_schema(): array {
        return array(
            'type'        => 'boolean',
            'description' => 'Default true: report what would change and write nothing. false writes.',
            'default'     => true,
        );
    }

    private static function selector_arg( array $arguments, string $name ): string {
        $value = $arguments[ $name ] ?? '';
        return is_string( $value ) || is_int( $value ) ? trim( (string) $value ) : '';
    }

    private static function without_password( array $settings, string $type ): array {
        if ( 'password' === $type && ! in_array( $settings['default_value'] ?? '', array( '', null ), true ) ) {
            $settings['default_value'] = Nested_Secrets::MASK;
        }
        return $settings;
    }

    private static function differences( array $before, array $after ): array {
        $changes = array();
        foreach ( array_keys( $before + $after ) as $name ) {
            if ( Acf_Definitions::as_stored( $before[ $name ] ?? null ) !== Acf_Definitions::as_stored( $after[ $name ] ?? null ) ) {
                $changes[ $name ] = ( array_key_exists( $name, $before ) ? array( 'from' => $before[ $name ] ) : array() ) + ( array_key_exists( $name, $after ) ? array( 'to' => $after[ $name ] ) : array() );
            }
        }
        return $changes;
    }

    private static function stored_differently( array $changes, array $stored ): array {
        $different = array();
        foreach ( $changes as $name => $change ) {
            if ( Acf_Definitions::as_stored( $change['to'] ?? null ) !== Acf_Definitions::as_stored( $stored[ $name ] ?? null ) ) {
                $different[ $name ] = $stored[ $name ] ?? null;
            }
        }
        return $different;
    }

    private static function shown_outcome( array $outcome ): array {
        $left = array();
        foreach ( $outcome['left'] as $reason => $count ) {
            $left[] = array( 'count' => $count, 'reason' => $reason );
        }
        return array_merge( $outcome, array( 'left' => $left ) );
    }
}
