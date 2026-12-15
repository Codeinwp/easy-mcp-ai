<?php

namespace Easy_MCP_AI\Tools\SEO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Hidden_Post_Types;

class Slimseo_Update_Post_Seo extends Base_Tool {

	public function get_name() {
		return 'wp_slimseo_update_post_seo';
	}

	public function get_description() {
		return 'Updates the Slim SEO metadata for a post or page (title, description, facebook_image, twitter_image, canonical, noindex) via the WordPress core REST API. Slim SEO stores all fields in a single object, so this tool reads the stored values and merges your changes over them — fields you omit stay as stored, unset ones included (a template-rendered title is not saved in their place). Only the SEO fields are written: the post itself is not saved (its modified date and revisions stay as they are); send `resave: true` to save the whole post too.';
	}

	public function get_category() {
		return 'slim-seo';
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
				'post_id'        => array(
					'type'        => 'integer',
					'description' => 'The ID of the post or page.',
				),
				'title'          => array(
					'type'        => 'string',
					'description' => 'The Slim SEO title.',
				),
				'description'    => array(
					'type'        => 'string',
					'description' => 'The Slim SEO meta description.',
				),
				'facebook_image' => array(
					'type'        => 'string',
					'description' => 'The Open Graph (Facebook) image URL.',
				),
				'twitter_image'  => array(
					'type'        => 'string',
					'description' => 'The Twitter card image URL.',
				),
				'canonical'      => array(
					'type'        => 'string',
					'description' => 'The canonical URL.',
				),
				'noindex'        => array(
					'type'        => 'boolean',
					'description' => 'Set true to mark this post as noindex.',
				),
				'resave'         => self::resave_property( 'SEO fields' ),
			),
			'required'   => array( 'post_id' ),
		);
	}

	public function execute( array $arguments ) {
		if ( ! class_exists( 'SlimSEO\\Container' ) ) {
			throw new \RuntimeException( 'Slim SEO is not active on this site. Please install and activate Slim SEO to use this tool.' );
		}

		$post_id = $this->parse_required_id( $arguments['post_id'] ?? null, 'post_id' );
		$this->refuse_missing_post( $post_id );

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			throw new \RuntimeException( 'You do not have permission to edit this post.' );
		}

		$urls = array();
		foreach ( array( 'facebook_image', 'twitter_image', 'canonical' ) as $field ) {
			if ( isset( $arguments[ $field ] ) ) {
				$urls[ $field ] = Seo_Url::to_send( $field, $arguments[ $field ] );
			}
		}

		$merged = Hidden_Post_Types::run_for_post(
			$post_id,
			function () use ( $arguments, $post_id, $urls ): array {
				return $this->write( $arguments, $post_id, $urls );
			}
		);

		return array(
			'post_id'  => $post_id,
			'slim_seo' => $merged,
		);
	}

	private function write( array $arguments, int $post_id, array $urls ): array {
		$route = $this->post_rest_route( $post_id );

		$merged = get_post_meta( $post_id, 'slim_seo', true );
		if ( ! is_array( $merged ) ) {
			$merged = array();
		}

		$text_fields = array( 'title', 'description' );
		foreach ( $text_fields as $field ) {
			if ( isset( $arguments[ $field ] ) ) {
				$merged[ $field ] = Seo_Text::clean( (string) $arguments[ $field ] );
			}
		}

		$merged = array_merge( $merged, $urls );

		if ( isset( $arguments['noindex'] ) ) {
			$merged['noindex'] = (bool) $arguments['noindex'];
		}

		$this->rest_post_update( 'POST', $route, array( 'meta' => array( 'slim_seo' => $merged ) ), null, $post_id, ! empty( $arguments['resave'] ) );

		return $merged;
	}
}
