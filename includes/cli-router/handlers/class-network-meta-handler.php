<?php
namespace Easy_MCP_AI\Cli_Router\Handlers;

use Easy_MCP_AI\Cli_Router\Context;
use Easy_MCP_AI\Cli_Router\Invocation;
use Easy_MCP_AI\Cli_Router\Meta_Command;
use Easy_MCP_AI\Cli_Router\Output;
use Easy_MCP_AI\Cli_Router\Read_Value;
use Easy_MCP_AI\Cli_Router\Self_Protection;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Network_Meta_Handler extends Meta_Command {

    protected $meta_type = 'site';

    const NOT_MULTISITE = 'This is not a multisite installation.';

    const OTHER_NETWORK = 'wp_cli_run reads and writes only the network this MCP connection belongs to (network %1$d); network %2$s is another network, whose super admins may differ.';

    const NOT_CAPTURED = Site_Option_Handler::NOT_CAPTURED;

    const NOTE_LIST = "WP-CLI 3 lists no network meta: 'network meta list' reads the network option named '', which holds nothing. List the network options with `site option list`, or read one with `network meta get <id> <key>`.";

    const MASK = '[REDACTED]';

    public function preflight( Invocation $inv, Context $ctx ): void {
        if ( ! $this->is_multisite() ) {
            $ctx->out->error( self::NOT_MULTISITE );
        }
        $this->begin( $inv, $ctx );
        $this->refuse_before_preview( $inv, $ctx, 'patch' === ( $inv->leaf['name'] ?? '' ) ? 2 : 1, \Closure::fromCallable( array( $this, 'protect_key' ) ) );
        $leaf   = (string) ( $inv->leaf['name'] ?? '' );
        $args   = array_values( array_map( 'strval', $inv->args ) );
        $id     = (string) ( $args[ 'patch' === $leaf ? 1 : 0 ] ?? '' );
        $member = Self_Protection::member_store_write( 'network meta', $id, $leaf, $args, 1 );
        if ( null !== $member ) {
            $ctx->out->error( $member );
        }
    }

    public function list_( Invocation $inv, Context $ctx ): void {
        parent::list_( $inv, $ctx );
        $ctx->note( self::NOTE_LIST );
    }

    public function add( Invocation $inv, Context $ctx ): void {
        $ctx->not_captured( self::NOT_CAPTURED );
        parent::add( $inv, $ctx );
    }

    public function update( Invocation $inv, Context $ctx ): void {
        $ctx->not_captured( self::NOT_CAPTURED );
        parent::update( $inv, $ctx );
    }

    public function delete( Invocation $inv, Context $ctx ): void {
        $ctx->not_captured( self::NOT_CAPTURED );
        parent::delete( $inv, $ctx );
    }

    public function patch( Invocation $inv, Context $ctx ): void {
        $ctx->not_captured( self::NOT_CAPTURED );
        parent::patch( $inv, $ctx );
    }

    public function describe( Invocation $inv ): array {
        $this->begin( $inv, self::silent_context() );
        $sub   = isset( $inv->leaf['name'] ) ? (string) $inv->leaf['name'] : '';
        $args  = array_values( $inv->args );
        $patch = 'patch' === $sub;
        $id    = $this->check_object_id( isset( $args[ $patch ? 1 : 0 ] ) ? $args[ $patch ? 1 : 0 ] : '', $sub );
        $key   = isset( $args[ $patch ? 2 : 1 ] ) ? (string) $args[ $patch ? 2 : 1 ] : '';
        $refusal = $this->protect_key( $key, true );
        if ( null !== $refusal ) {
            return array( sprintf( "Network %d meta '%s': refused → %s", $id, $key, $refusal ) );
        }
        $stored = $this->get_metadata( $id, $key, true );
        $label  = sprintf( "Network %d meta '%s': %s", $id, $key, self::stored( $stored, $this->shown( $key, $stored, true ) ) );

        if ( 'delete' === $sub ) {
            return array( $label . ' → delete' );
        }
        if ( $patch ) {
            $path   = array_slice( $args, 3 );
            $value  = 'delete' === $args[0] ? null : array_pop( $path );
            $effect = null === $value ? 'delete ' . implode( '.', $path ) : $args[0] . ' ' . implode( '.', $path ) . ' = ' . ( Option_Handler::path_is_secret( array_map( 'strval', $path ), $value ) ? self::MASK : $this->shown( $key, $this->as_stored( $inv, $value ) ) );
            return array( $label . ' → ' . $effect );
        }
        return array( $label . ' → ' . ( 'add' === $sub ? 'add ' : '' ) . $this->shown( $key, $this->as_stored( $inv, isset( $args[2] ) ? $args[2] : '' ) ) );
    }

    private function as_stored( Invocation $inv, string $value ) {
        $new = $value;
        if ( 'json' === Read_Value::flag( $inv->assoc, 'format' ) ) {
            $decoded = json_decode( $value, true );
            $new     = null === $decoded ? $value : $decoded;
        }
        return function_exists( 'wp_slash' ) ? \wp_slash( $new ) : $new;
    }

    private function shown( string $key, $value, bool $stored = false ): string {
        if ( $this->key_is_secret( $key ) ) {
            return self::MASK;
        }
        if ( $stored && false === $value ) {
            return '(not set)';
        }
        return Option_Handler::preview( $key, $value );
    }

    private static function silent_context(): Context {
        return new Context(
            new Output(),
            static function (): ?array {
                return null;
            },
            static function (): bool {
                return false;
            }
        );
    }

    protected function check_object_id( $object_id, string $subcommand ) {
        $network = $this->current_network_id();
        $id      = is_scalar( $object_id ) ? (int) $object_id : -1;
        if ( 0 === $id ) {
            $id = $network;
        }
        if ( $id !== $network ) {
            $this->ctx->out->error( sprintf( self::OTHER_NETWORK, $network, is_scalar( $object_id ) ? (string) $object_id : '' ) );
        }
        return $id;
    }

    protected function protect_key( string $key, bool $write ): ?string {
        $refusal = parent::protect_key( $key, $write );
        if ( null !== $refusal ) {
            return $refusal;
        }
        return Self_Protection::option( $key, $write );
    }

    protected function unslashes_keys(): bool {
        return false;
    }

    protected function get_metadata( $object_id, string $meta_key = '', bool $single = false ) {
        return \get_network_option( (int) $object_id, $meta_key );
    }

    protected function absent_value() {
        return false;
    }

    protected function reads_one_value(): bool {
        return true;
    }

    protected function add_metadata( $object_id, string $meta_key, $meta_value ): bool {
        return (bool) \add_network_option( (int) $object_id, $meta_key, $meta_value );
    }

    protected function update_metadata( $object_id, string $meta_key, $meta_value ): bool {
        return (bool) \update_network_option( (int) $object_id, $meta_key, $meta_value );
    }

    protected function delete_metadata( $object_id, string $meta_key, $meta_value = '' ): bool {
        return (bool) \delete_network_option( (int) $object_id, $meta_key );
    }

    protected function stored_values( $object_id, string $meta_key ) {
        return $this->table_values( $object_id, $meta_key );
    }

    protected function stored_text( $object_id, string $meta_key, $slashed ): string {
        $value = function_exists( 'sanitize_option' ) ? \sanitize_option( $meta_key, $slashed ) : $slashed;
        return (string) ( function_exists( 'maybe_serialize' ) ? \maybe_serialize( $value ) : $value );
    }

    protected function meta_kept( $object_id, string $meta_key, string $meta_value = '' ): ?bool {
        return $this->table_meta_kept( $object_id, $meta_key, '' );
    }

    protected function is_multisite(): bool {
        return function_exists( 'is_multisite' ) && \is_multisite();
    }

    protected function current_network_id(): int {
        return function_exists( 'get_current_network_id' ) ? (int) \get_current_network_id() : 1;
    }
}
