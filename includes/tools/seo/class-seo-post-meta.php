<?php

namespace Easy_MCP_AI\Tools\SEO;

use Easy_MCP_AI\Meta\Meta_Write_Watch;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Seo_Post_Meta {

	public static function update( int $post_id, string $key, $value, array &$not_stored = array() ): bool {
		return self::watched(
			$post_id,
			$key,
			Meta_Write_Watch::ANY_VALUE,
			static function () use ( $post_id, $key, $value ): void {
				update_post_meta( $post_id, $key, $value );
			},
			$not_stored
		);
	}

	public static function delete( int $post_id, string $key, array &$not_stored = array() ): bool {
		return self::watched(
			$post_id,
			$key,
			null,
			static function () use ( $post_id, $key ): void {
				delete_post_meta( $post_id, $key );
			},
			$not_stored
		);
	}

	private static function watched( int $post_id, string $key, ?string $sent, callable $write, array &$not_stored ): bool {
		$meta_id = (int) ( wp_is_post_revision( $post_id ) ?: $post_id );
		$before  = get_post_meta( $meta_id, $key, true );
		if ( array() !== Meta_Write_Watch::unstored_keys( 'post', $meta_id, array( $key => $sent ), $write )[1] && ! in_array( $key, $not_stored, true ) ) {
			$not_stored[] = $key;
		}
		return get_post_meta( $meta_id, $key, true ) !== $before;
	}
}
