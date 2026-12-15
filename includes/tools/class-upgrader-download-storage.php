<?php
namespace Easy_MCP_AI\Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Upgrader_Download_Storage {

    const ERROR_CODE = 'easy_mcp_ai_download_storage';

    private $own;

    private $last;

    private $armed = array();

    private $sent = array();

    private $refused = array();

    public static function run( callable $run, string $outcome ) {
        $watch = new self();
        try {
            return $watch->watch( $run );
        } catch ( \RuntimeException $e ) {
            if ( $watch->refused() ) {
                throw Streamed_Download::refusal( $outcome );
            }
            throw $e;
        }
    }

    public function watch( callable $run ) {
        $arm   = array( $this, 'arm' );
        $check = array( $this, 'check_target' );
        $read  = array( $this, 'check_body' );
        add_filter( 'upgrader_pre_download', $arm, PHP_INT_MAX, 2 );
        add_filter( 'pre_http_request', $check, PHP_INT_MAX, 3 );
        add_filter( 'http_response', $read, PHP_INT_MAX, 3 );
        try {
            return $run();
        } finally {
            remove_filter( 'upgrader_pre_download', $arm, PHP_INT_MAX );
            remove_filter( 'pre_http_request', $check, PHP_INT_MAX );
            remove_filter( 'http_response', $read, PHP_INT_MAX );
        }
    }

    public function refused(): bool {
        return null !== $this->own && isset( $this->refused[ $this->own ] );
    }

    public function caused( \WP_Error $error ): bool {
        return null !== $this->last
            && isset( $this->refused[ $this->last ] )
            && in_array( $error->get_error_code(), array( 'download_failed', self::ERROR_CODE ), true );
    }

    public function arm( $reply, $package ) {
        $package = is_string( $package ) ? $package : '';
        if ( null === $this->own && ! doing_action( 'upgrader_process_complete' ) ) {
            $this->own = $package;
        }
        if ( false === $reply && '' !== $package ) {
            $this->armed[ $package ] = true;
            $this->last              = $package;
            unset( $this->refused[ $package ] );
        }
        return $reply;
    }

    public function check_target( $pre, $args, $url ) {
        $file = $this->armed_file( $args, $url );
        if ( null === $file ) {
            return $pre;
        }
        unset( $this->armed[ $url ] );
        if ( false !== $pre ) {
            if ( self::is_refusal( $pre ) ) {
                $this->refused[ $url ] = true;
            }
            return $pre;
        }
        if ( self::core_refuses_first( $args, $url ) ) {
            return $pre;
        }
        if ( Streamed_Download::target_unwritable( $file, true ) ) {
            return $this->refuse( $url );
        }
        $this->sent[ $file ] = $url;
        return $pre;
    }

    public function check_body( $response, $args, $url ) {
        $file = is_array( $args ) && isset( $args['filename'] ) && is_string( $args['filename'] ) ? $args['filename'] : '';
        if ( '' === $file || ! isset( $this->sent[ $file ] ) ) {
            return $response;
        }
        $package = $this->sent[ $file ];
        unset( $this->sent[ $file ] );
        if ( self::is_refusal( $response ) ) {
            $this->refused[ $package ] = true;
            return $response;
        }
        if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
            return $response;
        }
        if ( ! Streamed_Download::can_grow( $file ) ) {
            return $this->refuse( $package );
        }
        return $response;
    }

    private function armed_file( $args, $url ): ?string {
        if ( ! is_string( $url ) || ! isset( $this->armed[ $url ] ) || ! is_array( $args ) || empty( $args['stream'] ) ) {
            return null;
        }
        $file = isset( $args['filename'] ) && is_string( $args['filename'] ) ? $args['filename'] : '';
        return '' === $file ? null : $file;
    }

    private static function core_refuses_first( array $args, string $url ): bool {
        if ( function_exists( 'wp_kses_bad_protocol' ) ) {
            if ( ! empty( $args['reject_unsafe_urls'] ) && function_exists( 'wp_http_validate_url' ) ) {
                $url = (string) wp_http_validate_url( $url );
            }
            if ( '' !== $url ) {
                $url = (string) wp_kses_bad_protocol( $url, array( 'http', 'https', 'ssl' ) );
            }
        }
        if ( '' === $url || '' === (string) wp_parse_url( $url, PHP_URL_SCHEME ) ) {
            return true;
        }
        return class_exists( 'WP_Http', false ) && ( new \WP_Http() )->block_request( $url );
    }

    private static function is_refusal( $answer ): bool {
        return is_wp_error( $answer ) && self::ERROR_CODE === $answer->get_error_code();
    }

    private function refuse( string $package ): \WP_Error {
        $this->refused[ $package ] = true;
        return new \WP_Error( self::ERROR_CODE, Streamed_Download::refusal( 'the package was not downloaded' )->getMessage() );
    }
}
