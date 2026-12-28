<?php

namespace Easy_MCP_AI\Tools\Ase;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Option_Lock;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Ase_Tool {

    private static $ase_lock_name = 'easy_mcp_ai_ase_lock';

    private static $ase_lock_ttl = 30;

    private $ase_lock = '';

    public function get_category() {
        return 'ase';
    }

    protected function ase_annotations( string $kind ): array {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => 'read' === $kind,
            'destructiveHint' => 'delete' === $kind,
            'idempotentHint'  => 'read' === $kind,
            'openWorldHint'   => false,
        );
    }

    protected static function status_of( array $arguments, string $current ): string {
        $status = $arguments['status'] ?? $current;
        if ( 'publish' !== $status && 'draft' !== $status ) {
            throw Definitions::refused( 'status must be publish or draft.' );
        }
        return $status;
    }

    protected static function settings_of( array $arguments ): array {
        $settings = $arguments['settings'] ?? array();
        if ( ! is_array( $settings ) || isset( $settings[0] ) ) {
            throw Definitions::refused( 'settings must be an object of setting names and values.' );
        }
        return $settings;
    }

    protected static function target_properties(): array {
        return array(
            'post_id'      => array(
                'type'        => 'integer',
                'description' => 'The post, page or custom post type item. Send exactly one of post_id, term_id and options_page.',
            ),
            'term_id'      => array(
                'type'        => 'integer',
                'description' => 'The taxonomy term.',
            ),
            'options_page' => array(
                'type'        => 'string',
                'description' => 'The menu slug of an ASE options page.',
            ),
        );
    }

    protected function target( array $arguments ): Values_Target {
        foreach ( array( 'post_id', 'term_id' ) as $name ) {
            if ( isset( $arguments[ $name ] ) ) {
                $arguments[ $name ] = $this->parse_required_id( $arguments[ $name ], $name );
            }
        }
        return Values_Target::named_by( $arguments );
    }

    protected function while_locked( callable $write ) {
        $this->ase_lock = Option_Lock::acquire_waiting( self::$ase_lock_name, self::$ase_lock_ttl, 10, 'ASE' );
        try {
            Ase::forget_definitions();
            return $write(
                function ( string $outcome = 'so nothing was saved.' ): void {
                    $this->keep_lock( $outcome );
                }
            );
        } finally {
            Option_Lock::release( self::$ase_lock_name, $this->ase_lock );
            $this->ase_lock = '';
        }
    }

    private function keep_lock( string $outcome ): void {
        $renewed = Option_Lock::renew( self::$ase_lock_name, $this->ase_lock );
        if ( '' === $renewed ) {
            throw Detailed_Runtime_Error::fitted( Option_Lock::lost_cause( 'ASE', self::$ase_lock_ttl ) . ', ' . $outcome ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $this->ase_lock = $renewed;
    }
}
