<?php

namespace Easy_MCP_AI\Tools\Media;

use Easy_MCP_AI\Meta\Meta_Write_Watch;
use Easy_MCP_AI\Tools\Delete_Outcome;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Alt_Text_Write {

    const KEY = '_wp_attachment_image_alt';

    private $media_id;

    private $site;

    private $sent;

    private $unstored = null;

    private $touched = false;

    private $written = null;

    private $read_after_write = false;

    private function __construct( int $media_id, string $sent ) {
        $this->media_id = $media_id;
        $this->site     = (int) get_current_blog_id();
        $this->sent     = $sent;
    }

    public static function check( int $media_id, string $sent, string $context, callable $update ) {
        $watch   = new self( $media_id, $sent );
        $claimed = new Meta_Write_Watch( 'post', array( self::KEY => array( $watch->value_sent() ) ), $media_id );
        $asked   = array( $watch, 'asked' );
        $wrote   = array( $watch, 'wrote' );
        $filters = array( 'update_post_metadata', 'add_post_metadata' );
        $actions = array( 'updated_post_meta', 'added_post_meta' );
        foreach ( $filters as $hook ) {
            add_filter( $hook, $asked, PHP_INT_MAX, 4 );
        }
        foreach ( $actions as $hook ) {
            add_action( $hook, $wrote, PHP_INT_MAX, 4 );
        }
        try {
            $result = $claimed->during( $update );
        } finally {
            foreach ( $filters as $hook ) {
                remove_filter( $hook, $asked, PHP_INT_MAX );
            }
            foreach ( $actions as $hook ) {
                remove_action( $hook, $wrote, PHP_INT_MAX );
            }
        }
        $why = $watch->unstored;
        if ( ! $watch->touched ) {
            $why = 'alt_text was not saved: nothing wrote it (a plugin removed it or answered the request).';
        }
        if ( null === $why && array() !== $claimed->verdict( $media_id )[0] ) {
            $why = 'alt_text was not saved: a plugin answered the write as done without storing it.';
        }
        if ( null !== $why ) {
            throw new \RuntimeException( '' === $context ? $why : $why . ' ' . $context );
        }
        return $result;
    }

    public function asked( $check, $object_id, $meta_key, $meta_value ) {
        if ( ! $this->is_attachment_key( $object_id, $meta_key ) ) {
            return $check;
        }
        $this->touched = true;
        if ( ! $this->is_value_sent( $meta_value ) ) {
            return $check;
        }
        $this->written          = array( $meta_value );
        $this->read_after_write = false;
        if ( null !== $check ) {
            $this->unstored = $check ? null : 'alt_text was not saved: a plugin refused the write.';
            return $check;
        }
        $this->unstored = $this->rows_verdict();
        return $check;
    }

    public function wrote( $meta_id, $object_id, $meta_key, $meta_value ): void {
        if ( null === $this->written || $this->read_after_write || ! $this->is_attachment_key( $object_id, $meta_key ) || $this->written[0] !== $meta_value ) {
            return;
        }
        $this->read_after_write = true;
        $this->unstored         = $this->rows_verdict();
    }

    private function rows_verdict(): ?string {
        $rows = Delete_Outcome::stored_meta_values( 'post', $this->media_id, self::KEY );
        if ( null === $rows ) {
            return 'alt_text may not have been saved: the database could not be read to check it.';
        }
        $unsaved = 'alt_text was not saved: the database does not hold it after the write.';
        $value   = $this->written[0];
        foreach ( $rows as $row ) {
            if ( (string) maybe_serialize( $value ) === $row ) {
                continue;
            }
            $stored = maybe_unserialize( $row );
            if ( is_scalar( $stored ) && is_scalar( $value ) ? (string) $stored !== (string) $value : $stored !== $value ) {
                return $unsaved;
            }
        }
        return array() === $rows ? $unsaved : null;
    }

    private function is_attachment_key( $object_id, $meta_key ): bool {
        return self::KEY === $meta_key && $this->media_id === (int) $object_id && (int) get_current_blog_id() === $this->site;
    }

    private function is_value_sent( $meta_value ): bool {
        return $this->value_sent() === $meta_value;
    }

    private function value_sent() {
        return sanitize_meta( self::KEY, wp_unslash( $this->sent ), 'post', 'attachment' );
    }
}
