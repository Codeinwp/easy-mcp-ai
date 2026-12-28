<?php
namespace Easy_MCP_AI\Tools\Meta;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Delete_Outcome;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Post_Meta extends Base_Tool {

    public function get_name() {
        return 'wp_delete_post_meta';
    }

    public function get_description() {
        return 'Deletes post meta for a given post. Required: `post_id`, `key`. Optional: `value` — if provided, deletes only matching rows; omit to remove ALL rows for the key. Optional `exact_key` (boolean, default false): when true the key is matched exactly as stored, byte for byte; by default it is cleaned first (surrounding whitespace, tags and %xx sequences removed). Returns { deleted: bool, post_id, key, value_provided: bool } — deleted is false when no row matched. If a plugin stops the delete (a `delete_post_metadata` filter returning true, which makes WordPress answer true and keep the rows), the call is an error. Authorization is WordPress\'s own: `edit_post` on the post, then core\'s meta capability for deleting that key on that post — for a protected key (leading underscore) the key\'s registered auth callback plus any auth_post_meta filters decide; a protected key nothing has registered needs administrator privileges (manage_options). A key that an enabled SEO plugin integration exposes (Rank Math, Yoast, SEOPress, The SEO Framework) is refused when that plugin restricts the field for your role, as writing it through wp_update_post_meta would be. A Pods field Pods keeps outside the meta rows (a relationship or file field other than a simple list\'s, or any other field of a pod with table storage) is refused: deleting the rows would leave Pods reading the old value.';
    }

    public function get_category() {
        return 'meta';
    }

    public function get_required_capability() {
        return 'edit_posts';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'post_id' => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the post.',
                ),
                'key'     => array(
                    'type'        => 'string',
                    'description' => 'The meta key to delete.',
                ),
                'value'   => array(
                    'type'        => 'string',
                    'description' => 'Optional. If provided, deletes only meta rows matching this value. For booleans use "1" / "0" (WordPress meta storage semantics); numbers are also accepted as strings. WordPress removes backslashes before it matches (`C:\\dir` matches a stored `C:dir`), so a value of one backslash is refused: it would read as empty. Caution: a value another plugin wrote as a native false is stored as an empty string, so "0" will not match it — and passing an empty string here deletes EVERY row for the key, not just the empty-valued one.',
                ),
                'exact_key' => array(
                    'type'        => 'boolean',
                    'description' => 'When true, key is matched exactly as stored (spaces, backslashes, % sequences and all). Default false: key is cleaned with sanitize_text_field() first, which trims it and strips tags and %xx sequences, so such a key cannot be reached.',
                    'default'     => false,
                ),
            ),
            'required'   => array( 'post_id', 'key' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'post_id', 'key' ) );
        $post_id   = $this->parse_required_id( $arguments['post_id'], 'post_id' );
        $exact_key = isset( $arguments['exact_key'] ) && rest_sanitize_boolean( $arguments['exact_key'] );
        $key       = $exact_key ? (string) $arguments['key'] : sanitize_text_field( (string) $arguments['key'] );
        if ( '' === $key ) {
            throw new \InvalidArgumentException( 'Key cannot be empty.' );
        }
        $this->refuse_missing_post( $post_id );
        $parent    = wp_is_post_revision( $post_id );
        $target_id = $parent ? (int) $parent : $post_id;
        if ( ! current_user_can( 'edit_post', $target_id ) ) {
            throw new \RuntimeException( 'You do not have permission to edit this post.' );
        }
        $deleted_key = $exact_key ? $key : wp_unslash( $key );
        $this->authorize_key( $deleted_key, $target_id );
        $this->refuse_restricted_integration_field( $deleted_key, $target_id );
        \Easy_MCP_AI\Meta\Pods_Fields::refuse( 'post', (string) get_post_type( $target_id ), $deleted_key, true );
        \Easy_MCP_AI\Meta\Ase_Fields::refuse( 'post', $target_id, $deleted_key, true );
        $type  = (string) get_post_type( $target_id );
        $owned = \Easy_MCP_AI\Meta\Wprm_Recipe_Meta::delete_refusal( $target_id, $type, $deleted_key ) ?? \Easy_MCP_AI\Tools\Mailster_Campaigns::meta_delete_refusal( $target_id, $type, $deleted_key );
        if ( null !== $owned ) {
            throw new \RuntimeException( $owned . ' Nothing was deleted.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $this->refuse_builder_owned_write( $target_id, false, array( $deleted_key => null ) );
        $this->refuse_delete_value_read_as_empty( $arguments );
        $target         = $exact_key ? wp_slash( $key ) : $key;
        $value_provided = array_key_exists( 'value', $arguments );
        if ( $value_provided ) {
            $deleted = delete_post_meta( $post_id, $target, $arguments['value'] );
        } else {
            $deleted = delete_post_meta( $post_id, $target );
        }
        if ( $deleted ) {
            Delete_Outcome::require_meta_gone( 'post', $target_id, $target, $value_provided ? $arguments['value'] : '', 'post ' . $post_id, $deleted_key );
        }
        if ( $deleted ) {
            $this->clear_page_cache( array( $target_id ) );
        }
        return array(
            'deleted'        => (bool) $deleted,
            'post_id'        => $post_id,
            'key'            => $key,
            'value_provided' => $value_provided,
        );
    }

    private function authorize_key( string $key, int $post_id ): void {
        $cap       = 'delete_post_meta';
        $post_type = (string) get_post_type( $post_id );
        if ( ! current_user_can( $cap, $post_id, $key ) ) {
            if ( ! is_protected_meta( $key, 'post' ) ) {
                throw new \RuntimeException( sprintf( 'WordPress refused %1$s for the key "%2$s" on post %3$d: an auth_post_meta filter denied your user. Nothing was deleted.', $cap, $key, $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( \Easy_MCP_AI\Meta\Meta_Key_Rule::is_claimed( 'post', \Easy_MCP_AI\Meta\Meta_Key_Rule::subtype_of( 'post', $post_id, $post_type ), $key ) ) {
                throw new \RuntimeException( sprintf( 'WordPress refused %1$s for the protected key "%2$s" on post %3$d: the key is registered, and its auth callback or an auth_post_meta filter denied your user. Nothing was deleted.', $cap, $key, $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( ! current_user_can( 'manage_options' ) ) {
                throw new \RuntimeException( sprintf( 'Protected meta keys require administrator privileges when nothing has registered them, and nothing registers "%1$s" for post type %2$s.', $key, $post_type ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        $lookalike = \Easy_MCP_AI\Meta\Meta_Key_Rule::lookalike_denial( 'post', \Easy_MCP_AI\Meta\Meta_Key_Rule::subtype_of( 'post', $post_id, $post_type ), $post_id, $key, $cap );
        if ( null !== $lookalike ) {
            throw $lookalike;
        }
    }

    private function refuse_restricted_integration_field( string $key, int $post_id ): void {
        if ( ! class_exists( '\\Easy_MCP_AI\\Meta\\Meta_Exposure' ) ) {
            return;
        }
        foreach ( \Easy_MCP_AI\Meta\Meta_Exposure::enabled_providers() as $provider ) {
            if ( ! array_key_exists( $key, $provider->get_fields() ) ) {
                continue;
            }
            if ( ! $provider->can_edit_field( $key, get_current_user_id(), $post_id ) ) {
                throw new \RuntimeException( sprintf( 'You are not allowed to delete "%1$s" (%2$s). Nothing was deleted.', $key, $provider->edit_refusal( $key, get_current_user_id(), $post_id ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
    }
}
