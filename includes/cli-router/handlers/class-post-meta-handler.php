<?php
namespace Easy_MCP_AI\Cli_Router\Handlers;

use Easy_MCP_AI\Cli_Router\Adapters\Post_Adapter;
use Easy_MCP_AI\Cli_Router\Context;
use Easy_MCP_AI\Cli_Router\Fetchers;
use Easy_MCP_AI\Cli_Router\Ids;
use Easy_MCP_AI\Cli_Router\Invocation;
use Easy_MCP_AI\Cli_Router\Meta_Command;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Post_Meta_Handler extends Meta_Command {

    protected $meta_type = 'post';

    const META_CAPS = array(
        'add'              => 'add_post_meta',
        'update'           => 'edit_post_meta',
        'patch'            => 'edit_post_meta',
        'clean-duplicates' => 'delete_post_meta',
    );

    const KEY_INDEX = array(
        'add'              => 1,
        'update'           => 1,
        'patch'            => 2,
        'clean-duplicates' => 1,
    );

    const MSG_REFUSED_REGISTERED = "WordPress refused %s for the protected key '%s' on post %d: the key is registered, and its auth callback or an auth_post_meta filter denied your user.";

    const MSG_REFUSED_PROTECTED = "Protected meta keys need the manage_options capability when nothing registers them, and nothing registers '%s' for post type %s.";

    const MSG_REFUSED_KEY = "WordPress refused %s for the key '%s' on post %d: an auth_post_meta filter denied your user.";

    const MSG_REFUSED_INTEGRATION = "You are not allowed to change '%s' (%s). Nothing was changed.";

    const MSG_REFUSED_VALUE = '%s Nothing was changed.';

    const WRITES = array( 'add', 'update', 'patch' );

    const MSG_REVISION_ORPHAN = "Could not find the post with ID %2\$d, the parent of revision %1\$d. WordPress writes a revision's meta on its parent, so wp_cli_run cannot check your capabilities for it.";

    const MSG_ORPHAN_ROWS = "Could not find the post with ID %d. wp_cli_run does not clean meta rows of a post that does not exist: it cannot check your capabilities on a missing post.";

    const MSG_KEY_CASE = "wp_cli_run refuses the key '%1\$s' on post %2\$d: '%3\$s' is a registered key for post type %4\$s, and the meta table compares keys without regard to case, so '%1\$s' would reach the rows of '%3\$s' without the checks that apply to it. Use '%3\$s'.";

    public function preflight_id( Invocation $inv, Context $ctx ): void {
        Ids::require_digits( $ctx, self::id_arg( $inv ), 'a post ID' );
        $this->refuse_written_key( $inv, $ctx );
    }

    public function is_rest_key( Invocation $inv ): bool {
        $sub  = isset( $inv->leaf['name'] ) ? (string) $inv->leaf['name'] : '';
        $args = array_values( $inv->args );
        $id   = self::id_arg( $inv );
        $key  = isset( self::KEY_INDEX[ $sub ], $args[ self::KEY_INDEX[ $sub ] ] ) ? (string) $args[ self::KEY_INDEX[ $sub ] ] : '';
        if ( '' === $key || ! function_exists( 'get_post' ) ) {
            return false;
        }
        $post = \get_post( (int) $id );
        if ( ! $post ) {
            return false;
        }
        $type = (string) $post->post_type;
        return is_array( Post_Adapter::meta_read_base( $type, $inv->command ) ) && Post_Adapter::is_rest_meta_key( $type, $key );
    }

    private static function id_arg( Invocation $inv ): string {
        $args = array_values( $inv->args );
        $sub  = isset( $inv->leaf['name'] ) ? (string) $inv->leaf['name'] : '';
        $at   = 'patch' === $sub ? 1 : 0;
        return isset( $args[ $at ] ) ? $args[ $at ] : '';
    }

    protected function check_object_id( $object_id, string $subcommand ) {
        $post = Fetchers::of( 'post' )->get_check( $object_id, $this->ctx->out );
        $this->gate( $post, $subcommand );
        return $post->ID;
    }

    protected function get_metadata( $object_id, string $meta_key = '', bool $single = false ) {
        return \get_post_meta( $object_id, $meta_key, $single );
    }

    protected function add_metadata( $object_id, string $meta_key, $meta_value ): bool {
        return (bool) \add_post_meta( $object_id, $meta_key, $meta_value );
    }

    protected function update_metadata( $object_id, string $meta_key, $meta_value ): bool {
        return (bool) \update_post_meta( $object_id, $meta_key, $meta_value );
    }

    protected function stored_values( $object_id, string $meta_key ) {
        return $this->table_values( $object_id, $meta_key );
    }

    protected function write_object_id( $object_id ) {
        $parent = self::rows_owner( (int) $object_id );
        return $parent === (int) $object_id ? $object_id : $parent;
    }

    public static function rows_owner( int $post_id ): int {
        $parent = function_exists( 'wp_is_post_revision' ) ? \wp_is_post_revision( $post_id ) : false;
        return $parent ? (int) $parent : $post_id;
    }

    protected function field_owner( $object_id ): ?array {
        $owner = self::rows_owner( (int) $object_id );
        return array( 'post', (string) \get_post_type( $owner ), $owner );
    }

    protected function delete_metadata( $object_id, string $meta_key, $meta_value = '' ): bool {
        throw new \LogicException( 'post meta delete is delegated (Post_Meta_Adapter).' );
    }

    protected function meta_rows( $object_id, string $meta_key ): array {
        global $wpdb;
        $post = \get_post( (int) $object_id );
        if ( $post ) {
            $this->gate( $post, 'clean-duplicates' );
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WP-CLI's own query (Post_Meta_Command::clean_duplicates()).
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->postmeta} WHERE meta_key=%s AND post_id=%d", $meta_key, $object_id ) );
        $rows = is_array( $rows ) ? array_values( $rows ) : array();
        if ( $rows && ! $post ) {
            $this->ctx->out->error( sprintf( self::MSG_ORPHAN_ROWS, (int) $object_id ) );
        }
        return $rows;
    }

    protected function delete_meta_by_mid( int $meta_id ): bool {
        return (bool) \delete_metadata_by_mid( 'post', $meta_id );
    }

    private function gate( object $post, string $subcommand ): void {
        if ( 'clean-duplicates' !== $subcommand ) {
            $parent = function_exists( 'wp_is_post_revision' ) ? \wp_is_post_revision( $post ) : false;
            $owner  = $parent ? \get_post( (int) $parent ) : null;
            if ( $parent && ! $owner ) {
                $this->ctx->out->error( sprintf( self::MSG_REVISION_ORPHAN, (int) $post->ID, (int) $parent ) );
            }
            $post = $owner ? $owner : $post;
        }
        $post_id = (int) $post->ID;
        $this->ctx->require_cap( 'edit_post', $post_id );

        $args = array_values( $this->inv->args );
        $key  = isset( self::KEY_INDEX[ $subcommand ], $args[ self::KEY_INDEX[ $subcommand ] ] ) ? (string) $args[ self::KEY_INDEX[ $subcommand ] ] : '';
        $type = (string) $post->post_type;
        if ( in_array( $subcommand, self::WRITES, true ) && in_array( $type, \Easy_MCP_AI\Meta\Unregistered_Meta::CODE_POST_TYPES, true ) && ! Post_Adapter::is_rest_meta_key( $type, $key ) ) {
            $this->ctx->out->error( sprintf( self::MSG_REFUSED_VALUE, \Easy_MCP_AI\Meta\Unregistered_Meta::item_refusal( $type, $key, $post_id ) ) );
        }
        $owned = in_array( $subcommand, self::WRITES, true ) ? \Easy_MCP_AI\Meta\Wprm_Recipe_Meta::refusal( $type, $key ) ?? \Easy_MCP_AI\Tools\Mailster_Campaigns::meta_refusal( $type, $key ) : null;
        if ( null !== $owned ) {
            $this->ctx->out->error( sprintf( self::MSG_REFUSED_VALUE, $owned ) );
        }
        if ( in_array( $subcommand, self::WRITES, true ) && '' !== $key ) {
            $layout = \Easy_MCP_AI\Builders\Builder_Registry::layout_write_refusal( $post, array( $key => $key ) );
            if ( null !== $layout ) {
                $this->ctx->out->error( $layout );
            }
        }
        $cap  = isset( self::META_CAPS[ $subcommand ] ) ? self::META_CAPS[ $subcommand ] : 'edit_post_meta';
        $subtype = \Easy_MCP_AI\Meta\Meta_Key_Rule::subtype_of( 'post', $post_id, (string) $post->post_type );

        $registered = self::registered_case_variant( $key, (string) $post->post_type );
        if ( null !== $registered ) {
            $this->ctx->out->error( sprintf( self::MSG_KEY_CASE, $key, $post_id, $registered, (string) $post->post_type ) );
        }

        $this->require_meta_cap( $cap, $key, $post_id, (string) $post->post_type, $subtype );
        if ( '' !== $key ) {
            $lookalike = \Easy_MCP_AI\Meta\Meta_Key_Rule::lookalike_denial( 'post', $subtype, $post_id, $key, $cap );
            if ( null !== $lookalike ) {
                $this->ctx->out->error( $lookalike->getMessage() );
            }
        }
        $this->require_integration_field( $key, $post_id );
    }

    private function require_meta_cap( string $cap, string $key, int $post_id, string $post_type, string $subtype ): void {
        if ( \is_protected_meta( $key, 'post' ) ) {
            if ( ! \current_user_can( $cap, $post_id, $key ) ) {
                if ( \Easy_MCP_AI\Meta\Meta_Key_Rule::is_claimed( 'post', $subtype, $key ) ) {
                    $this->ctx->out->error( sprintf( self::MSG_REFUSED_REGISTERED, $cap, $key, $post_id ) );
                }
                if ( ! \current_user_can( 'manage_options' ) ) {
                    $this->ctx->out->error( sprintf( self::MSG_REFUSED_PROTECTED, $key, $post_type ) );
                }
            }
        } elseif ( ! \current_user_can( $cap, $post_id, $key ) ) {
            $this->ctx->out->error( sprintf( self::MSG_REFUSED_KEY, $cap, $key, $post_id ) );
        }
    }

    private function require_integration_field( string $key, int $post_id ): void {
        if ( ! class_exists( '\\Easy_MCP_AI\\Meta\\Meta_Exposure' ) ) {
            return;
        }
        foreach ( \Easy_MCP_AI\Meta\Meta_Exposure::enabled_providers() as $provider ) {
            if ( array_key_exists( $key, $provider->get_fields() ) && ! $provider->can_edit_field( $key, \get_current_user_id(), $post_id ) ) {
                $this->ctx->out->error( sprintf( self::MSG_REFUSED_INTEGRATION, $key, $provider->edit_refusal( $key, \get_current_user_id(), $post_id ) ) );
            }
        }
    }

    protected function check_value( $object_id, string $meta_key, $meta_value ): void {
        $elementor = \Easy_MCP_AI\Builders\Elementor_Template_Meta::refusal( $meta_key, $meta_value );
        if ( null !== $elementor ) {
            $this->ctx->out->error( sprintf( self::MSG_REFUSED_VALUE, $elementor ) );
        }
        if ( ! class_exists( '\\Easy_MCP_AI\\Meta\\Meta_Exposure' ) ) {
            return;
        }
        $post_id  = self::rows_owner( (int) $object_id );
        $provider = \Easy_MCP_AI\Meta\Meta_Exposure::exposing_provider( (string) \get_post_type( $post_id ), $meta_key );
        $why      = null === $provider ? '' : (string) $provider->value_refusal( $meta_key, $meta_value, $post_id );
        if ( '' !== $why ) {
            $this->ctx->out->error( sprintf( self::MSG_REFUSED_VALUE, $why ) );
        }
    }

    private static function registered_case_variant( string $key, string $post_type ): ?string {
        $names = array();
        if ( function_exists( 'get_registered_meta_keys' ) ) {
            foreach ( array( $post_type, '' ) as $subtype ) {
                foreach ( array_keys( (array) \get_registered_meta_keys( 'post', $subtype ) ) as $name ) {
                    $names[] = (string) $name;
                }
            }
        }
        if ( class_exists( '\\Easy_MCP_AI\\Meta\\Meta_Exposure' ) ) {
            foreach ( \Easy_MCP_AI\Meta\Meta_Exposure::enabled_providers() as $provider ) {
                foreach ( array_keys( $provider->get_fields() ) as $name ) {
                    $names[] = (string) $name;
                }
            }
        }
        if ( in_array( $key, $names, true ) ) {
            return null;
        }
        foreach ( $names as $name ) {
            if ( 0 === strcasecmp( $name, $key ) ) {
                return $name;
            }
        }
        return null;
    }
}
