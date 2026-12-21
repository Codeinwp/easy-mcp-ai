<?php

namespace Easy_MCP_AI\Meta\Providers;

use Easy_MCP_AI\Meta\Meta_Field_Provider;
use Easy_MCP_AI\Tools\SEO\Aioseo_Update_Post_Seo;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Aioseo_Meta_Provider extends Meta_Field_Provider {

    const MIRRORED = array(
        '_aioseo_title'               => 'title',
        '_aioseo_description'         => 'description',
        '_aioseo_keywords'            => 'keywords',
        '_aioseo_focus_keyword'       => 'focus_keyword',
        '_aioseo_additional_keywords' => 'additional_keywords',
        '_aioseo_og_title'            => 'og_title',
        '_aioseo_og_description'      => 'og_description',
        '_aioseo_og_article_section'  => 'og_article_section',
        '_aioseo_og_article_tags'     => 'og_article_tags',
        '_aioseo_twitter_title'       => 'twitter_title',
        '_aioseo_twitter_description' => 'twitter_description',
    );

    const JSON_FIELDS = array( 'keywords', 'og_article_tags', 'additional_keywords' );

    public function get_group_slug() {
        return 'aioseo';
    }

    public function get_label() {
        return 'AIOSEO';
    }

    public function get_key_prefixes() {
        return array( '_aioseo_' );
    }

    public function is_active() {
        return function_exists( 'aioseo' );
    }

    public function get_dedicated_tool() {
        return 'wp_aioseo_update_post_seo';
    }

    public function get_dedicated_tool_class(): string {
        return Aioseo_Update_Post_Seo::class;
    }

    public function mirrored_field( string $key ): string {
        return self::MIRRORED[ $key ] ?? '';
    }

    public function hands_off_to_tool( string $field ): bool {
        return ! in_array( $field, self::JSON_FIELDS, true );
    }

    public function get_fields() {
        return array();
    }
}
