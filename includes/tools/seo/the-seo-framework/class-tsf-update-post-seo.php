<?php

namespace Easy_MCP_AI\Tools\SEO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Easy_MCP_AI\Meta\Meta_Write_Watch;
use Easy_MCP_AI\Tools\Base_Tool;

class Tsf_Update_Post_Seo extends Base_Tool {

	public function get_name() {
		return 'wp_tsf_update_post_seo';
	}

	public function get_description() {
		return 'Updates The SEO Framework SEO metadata for a post or page (SEO title, description, canonical URL, noindex/nofollow/noarchive, Open Graph and Twitter title/description, social image) via the WordPress post meta API. The noindex, nofollow and noarchive fields are tri-state strings: "-1" (force off), "0" (default), "1" (force on) — booleans are rejected. Only the fields you provide are changed.';
	}

	public function get_category() {
		return 'the-seo-framework';
	}

	public function get_required_capability() {
		return 'edit_posts';
	}

	public function get_annotations() {
		return array(
			'title'           => $this->get_title(),
			'readOnlyHint'    => false,
			'destructiveHint' => false,
			'openWorldHint'   => false,
		);
	}

	public function get_input_schema() {
		return array(
			'type'       => 'object',
			'properties' => array(
				'post_id'         => array(
					'type'        => 'integer',
					'description' => 'The ID of the post or page.',
				),
				'title'           => array(
					'type'        => 'string',
					'description' => 'The SEO title (_genesis_title).',
				),
				'description'     => array(
					'type'        => 'string',
					'description' => 'The meta description (_genesis_description).',
				),
				'canonical'       => array(
					'type'        => 'string',
					'description' => 'The canonical URL (_genesis_canonical_uri).',
				),
				'noindex'         => array(
					'type'        => 'string',
					'enum'        => array( '-1', '0', '1' ),
					'description' => 'Tri-state robots noindex: "-1" force off, "0" default, "1" force on.',
				),
				'nofollow'        => array(
					'type'        => 'string',
					'enum'        => array( '-1', '0', '1' ),
					'description' => 'Tri-state robots nofollow: "-1" force off, "0" default, "1" force on.',
				),
				'noarchive'       => array(
					'type'        => 'string',
					'enum'        => array( '-1', '0', '1' ),
					'description' => 'Tri-state robots noarchive: "-1" force off, "0" default, "1" force on.',
				),
				'og_title'        => array(
					'type'        => 'string',
					'description' => 'The Open Graph title (_open_graph_title).',
				),
				'og_description'  => array(
					'type'        => 'string',
					'description' => 'The Open Graph description (_open_graph_description).',
				),
				'twitter_title'   => array(
					'type'        => 'string',
					'description' => 'The Twitter card title (_twitter_title).',
				),
				'twitter_description' => array(
					'type'        => 'string',
					'description' => 'The Twitter card description (_twitter_description).',
				),
				'social_image_url' => array(
					'type'        => 'string',
					'description' => 'The social image URL (_social_image_url). Sent without social_image_id, the id of its Media Library image is stored with it, or none for another image.',
				),
				'social_image_id'  => array(
					'type'        => 'integer',
					'description' => 'The social image attachment ID (_social_image_id): an image in the media library; 0 clears it.',
				),
			),
			'required'   => array( 'post_id' ),
		);
	}

	public function execute( array $arguments ) {
		if ( ! function_exists( 'tsf' ) ) {
			throw new \RuntimeException( 'The SEO Framework is not active on this site. Please install and activate The SEO Framework to use this tool.' );
		}

		$post_id = $this->parse_required_id( $arguments['post_id'] ?? null, 'post_id' );
		$this->refuse_missing_post( $post_id );

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			throw new \RuntimeException( 'You do not have permission to edit this post.' );
		}

		$qubits   = self::qubit_values( $arguments );
		$image_id = self::social_image_id( $arguments );
		$urls     = array();
		foreach ( array( 'canonical' => '_genesis_canonical_uri', 'social_image_url' => '_social_image_url' ) as $arg => $key ) {
			if ( isset( $arguments[ $arg ] ) ) {
				$urls[ $key ] = Seo_Url::to_send( $arg, $arguments[ $arg ] );
			}
		}

		$updated   = array();
		$writes    = array();
		$id_before = (string) get_post_meta( $post_id, '_social_image_id', true );

		$text_map = array(
			'title'               => '_genesis_title',
			'description'         => '_genesis_description',
			'og_title'            => '_open_graph_title',
			'og_description'      => '_open_graph_description',
			'twitter_title'       => '_twitter_title',
			'twitter_description' => '_twitter_description',
		);
		foreach ( $text_map as $arg => $key ) {
			if ( isset( $arguments[ $arg ] ) ) {
				$writes[ $key ] = wp_slash( Seo_Text::clean( (string) $arguments[ $arg ] ) );
			}
		}
		$writes += $urls + $qubits;
		$not_stored = array();
		foreach ( $writes as $key => $value ) {
			if ( Seo_Post_Meta::update( $post_id, $key, $value, $not_stored ) ) {
				$updated[] = $key;
			}
		}

		if ( null !== $image_id ) {
			Seo_Post_Meta::update( $post_id, '_social_image_id', $image_id, $not_stored );
		} elseif ( isset( $urls['_social_image_url'] ) ) {
			Image_Attachment_Id::store_for_post( $post_id, '_social_image_id', $urls['_social_image_url'], $not_stored );
		}
		if ( ( null !== $image_id || isset( $urls['_social_image_url'] ) ) && (string) get_post_meta( $post_id, '_social_image_id', true ) !== $id_before ) {
			$updated[] = '_social_image_id';
		}

		if ( array() !== $updated ) {
			$this->clear_page_cache( array( $post_id ) );
		}

		return Meta_Write_Watch::with_not_stored(
			array(
				'post_id'        => $post_id,
				'updated_fields' => $updated,
			),
			$not_stored
		);
	}

	private static function qubit_values( array $arguments ): array {
		$qubit_map = array(
			'noindex'   => '_genesis_noindex',
			'nofollow'  => '_genesis_nofollow',
			'noarchive' => '_genesis_noarchive',
		);
		$values    = array();
		foreach ( $qubit_map as $arg => $key ) {
			if ( ! isset( $arguments[ $arg ] ) ) {
				continue;
			}
			$value = $arguments[ $arg ];
			if ( is_bool( $value ) ) {
				throw new \InvalidArgumentException( sprintf( 'Field "%s" must be a tri-state value ("-1", "0", or "1"), not a boolean.', $arg ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			}
			if ( is_numeric( $value ) ) {
				$value = (int) $value;
			}
			if ( ! is_int( $value ) || ! in_array( $value, array( -1, 0, 1 ), true ) ) {
				throw new \InvalidArgumentException( sprintf( 'Field "%s" must be one of -1, 0, or 1.', $arg ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			}
			$values[ $key ] = $value;
		}
		return $values;
	}

	private static function social_image_id( array $arguments ): ?int {
		if ( ! isset( $arguments['social_image_id'] ) ) {
			return null;
		}
		$value = $arguments['social_image_id'];
		if ( is_string( $value ) && '' !== $value && ctype_digit( $value ) ) {
			$value = (int) $value;
		}
		if ( ! is_int( $value ) || $value < 0 ) {
			throw new \InvalidArgumentException( 'social_image_id must be the attachment ID of an image in the media library (an integer), or 0 to clear it. Nothing was changed.' );
		}
		if ( 0 === $value ) {
			return 0;
		}
		$attachment = get_post( $value );
		if ( ! $attachment || 'attachment' !== $attachment->post_type || ! wp_attachment_is_image( $value ) ) {
			throw new \InvalidArgumentException( sprintf( 'social_image_id: %d is not the ID of an image in the media library. Nothing was changed.', $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		return $value;
	}
}
