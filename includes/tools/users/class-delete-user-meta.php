<?php
namespace Easy_MCP_AI\Tools\Users;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Delete_Outcome;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_User_Meta extends Base_Tool {

    use User_Meta_Auth_Guard;

    public function get_name() {
        return 'wp_delete_user_meta';
    }

    public function get_description() {
        return 'Deletes user meta. Required: `user_id`, `key`. Optional: `value` (deletes only matching rows). Returns { deleted: bool, user_id, key, value_provided: bool }. If a plugin stops the delete (a `delete_user_metadata` filter returning true, which makes WordPress answer true and keep the rows), the call is an error. Users can delete their own meta; deleting another user\'s meta requires the `edit_user` capability for that user. Auth-sensitive keys blocked, and so is a key with a character outside printable ASCII (an accented letter, a full-width form) or a backslash: the database compares keys ignoring accents and width, and WordPress strips a backslash before matching the key, so either could reach a protected key. Protected keys (any `_`-prefixed key, and any other key WordPress reports as protected for user meta that no plugin or theme rule claims) require admin + per-key allowlist. WordPress\'s own per-key check applies on top: a key a plugin or theme registered with its own permission rule (an auth callback or auth_user_meta filter) is refused when that rule does not let this account delete it, administrators and allowlisted keys included. A Pods field Pods keeps outside the meta rows (a relationship or file field other than a simple list\'s, or any other field of a pod with table storage) is refused: deleting the rows would leave Pods reading the old value.';
    }

    public function get_category() {
        return 'users';
    }

    public function get_required_capability() {
        return 'read';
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
                'user_id' => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the user to delete meta for.',
                ),
                'key'     => array(
                    'type'        => 'string',
                    'description' => 'The meta key to delete.',
                ),
                'value'   => array(
                    'type'        => 'string',
                    'description' => 'Optional. When provided, only meta rows matching this value are deleted. For booleans use "1" / "0" (WordPress meta storage semantics); numbers are also accepted as strings. WordPress removes backslashes before it matches (`C:\\dir` matches a stored `C:dir`), so a value of one backslash is refused: it would read as empty. Caution: a value another plugin wrote as a native false is stored as an empty string, so "0" will not match it — and passing an empty string here deletes EVERY row for the key, not just the empty-valued one.',
                ),
            ),
            'required'   => array( 'user_id', 'key' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'user_id', 'key' ) );
        $user_id = $this->parse_required_id( $arguments['user_id'], 'user_id' );
        if ( ! Site_Users::reachable( get_userdata( $user_id ) ) ) {
            throw new \InvalidArgumentException( 'User not found.' );
        }
        $is_self = ( $user_id === get_current_user_id() );
        if ( ! $is_self && ! current_user_can( 'edit_user', $user_id ) ) {
            throw new \RuntimeException( 'You do not have permission to edit this user.' );
        }
        $key = sanitize_text_field( (string) $arguments['key'] );
        if ( '' === $key ) {
            throw new \InvalidArgumentException( 'Key cannot be empty.' );
        }
        if ( self::has_slash( $key ) ) {
            throw new \RuntimeException( self::slash_refusal( $key, 'deleted' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( self::is_outside_printable_ascii( $key ) ) {
            throw new \RuntimeException( self::outside_printable_ascii_refusal( $key, 'deleted' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( self::is_auth_protected( $key ) ) {
            throw new \RuntimeException( 'Auth-sensitive meta keys cannot be deleted via this tool.' );
        }
        if ( self::is_privilege_key( $key ) ) {
            throw new \RuntimeException( 'Privilege meta keys (wp_capabilities, wp_user_level) cannot be deleted via this tool.' );
        }
        if ( self::is_blocked_by_filter( $key ) ) {
            throw new \RuntimeException( 'This meta key cannot be deleted via MCP.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( self::holds_to_allowlist( $key, $user_id ) ) {
            self::refuse_protected_key( $key, $user_id );
        }
        $this->refuse_delete_value_read_as_empty( $arguments );
        self::refuse_unless_wordpress_allows( 'delete_user_meta', $user_id, $key );
        \Easy_MCP_AI\Meta\Pods_Fields::refuse( 'user', 'user', $key, true );
        $value_provided = array_key_exists( 'value', $arguments );
        $value          = '';
        if ( $value_provided ) {
            list( $deleted, $value ) = $this->delete_meta_by_value(
                'user',
                $user_id,
                $key,
                static function ( $candidate ) use ( $user_id, $key ) {
                    return delete_user_meta( $user_id, $key, $candidate );
                },
                $arguments['value']
            );
        } else {
            $deleted = delete_user_meta( $user_id, $key );
        }
        if ( $deleted ) {
            Delete_Outcome::require_meta_gone( 'user', $user_id, $key, $value, 'user ' . $user_id, $key );
        }
        return array(
            'deleted'        => (bool) $deleted,
            'user_id'        => $user_id,
            'key'            => $key,
            'value_provided' => $value_provided,
        );
    }
}
