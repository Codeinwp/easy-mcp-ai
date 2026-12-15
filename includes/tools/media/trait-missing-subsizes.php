<?php
namespace Easy_MCP_AI\Tools\Media;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Missing_Subsizes {

    protected function registered_subsizes(): array {
        $this->load_image_functions();
        return \wp_get_registered_image_subsizes();
    }

    protected function missing_subsizes( int $media_id, array $source, array $without = array() ): array {
        $upright = $this->upright_size_of_rotated( $source['path'] );
        if ( null === $upright ) {
            return $this->core_missing_without( $media_id, $without );
        }
        $fits = array();
        foreach ( $this->registered_subsizes() as $name => $size ) {
            if ( $this->resize_dimensions( $upright[0], $upright[1], (int) $size['width'], (int) $size['height'], ! empty( $size['crop'] ) ) ) {
                $fits[ $name ] = $size;
            }
        }
        $meta = $this->attachment_metadata( $media_id );
        $meta = is_array( $meta ) ? $meta : array();
        $have = array_diff_key( isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ? $meta['sizes'] : array(), array_flip( $without ) );
        if ( isset( $meta['sizes'] ) ) {
            $meta['sizes'] = $have;
        }
        return (array) \apply_filters( 'wp_get_missing_image_subsizes', array_diff_key( $fits, $have ), $meta, $media_id );
    }

    private function core_missing_without( int $media_id, array $without ): array {
        if ( array() === $without ) {
            return $this->core_missing_subsizes( $media_id );
        }
        $hide = static function ( $meta, $attachment_id ) use ( $media_id, $without ) {
            if ( (int) $attachment_id === $media_id && is_array( $meta ) && isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
                $meta['sizes'] = array_diff_key( $meta['sizes'], array_flip( $without ) );
            }
            return $meta;
        };
        \add_filter( 'wp_get_attachment_metadata', $hide, PHP_INT_MAX, 2 );
        try {
            return $this->core_missing_subsizes( $media_id );
        } finally {
            \remove_filter( 'wp_get_attachment_metadata', $hide, PHP_INT_MAX );
        }
    }

    private function upright_size_of_rotated( string $path ): ?array {
        $stored_as = $this->stored_orientation( $path );
        $orientation = (int) \apply_filters( 'wp_image_maybe_exif_rotate', 0 === $stored_as ? null : $stored_as, $path );
        if ( $orientation < 5 || $orientation > 8 ) {
            return null;
        }
        $stored = $this->image_size( $path );
        return is_array( $stored ) ? array( (int) $stored[1], (int) $stored[0] ) : null;
    }

    protected function core_missing_subsizes( int $media_id ): array {
        return (array) \wp_get_missing_image_subsizes( $media_id );
    }

    protected function reading_current_image( int $media_id, array $source, callable $run ): array {
        if ( $source['path'] === $source['original'] ) {
            return $run();
        }
        $current = static function ( $path, $attachment_id ) use ( $media_id, $source ) {
            return (int) $attachment_id === $media_id ? $source['path'] : $path;
        };
        \add_filter( 'wp_get_original_image_path', $current, PHP_INT_MAX, 2 );
        try {
            return $run();
        } finally {
            \remove_filter( 'wp_get_original_image_path', $current, PHP_INT_MAX );
        }
    }
}
