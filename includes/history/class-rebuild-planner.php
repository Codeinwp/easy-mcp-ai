<?php
namespace Easy_MCP_AI\History;

use Easy_MCP_AI\Multilingual\Translation_Taxonomies;
use Easy_MCP_AI\Tools\Tablepress\Tablepress_Store;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Rebuild_Planner {

    const MAX_CALLS = 50;

    const NEW_ID = '{new_id}';

    const SITE_SETTINGS = array(
        'blogname'                   => 'title',
        'blogdescription'            => 'description',
        'timezone_string'            => 'timezone',
        'date_format'                => 'date_format',
        'time_format'                => 'time_format',
        'posts_per_page'             => 'posts_per_page',
        'show_on_front'              => 'show_on_front',
        'page_on_front'              => 'page_on_front',
        'page_for_posts'             => 'page_for_posts',
        'site_icon'                  => 'site_icon',
        'site_logo'                  => 'site_logo',
        'wp_page_for_privacy_policy' => 'page_for_privacy_policy',
    );

    const IMAGE_SETTINGS = array( 'site_icon', 'site_logo' );

    const FRONT_PAGE_OPTIONS = array( 'show_on_front', 'page_on_front', 'page_for_posts' );

    const PAGE_OPTIONS = array( 'page_on_front', 'page_for_posts' );

    const INTEGER_SETTINGS = array( 'posts_per_page', 'page_on_front', 'page_for_posts', 'site_icon', 'site_logo', 'page_for_privacy_policy' );

    const UNSUPPORTED_POST_TYPES = array(
        'revision', 'nav_menu_item', 'wp_template', 'wp_template_part', 'wp_global_styles',
        'wp_navigation', 'wp_block', 'customize_changeset', 'oembed_cache', 'user_request',
        'wp_font_family', 'wp_font_face', 'product', 'product_variation', 'shop_order',
        'shop_order_refund', 'shop_coupon',
    );

    private $new_ids = array( 'post' => array(), 'term' => array(), 'comment' => array() );

    private $own_term_rows = array();

    private $recreated_post_types = array();

    private $deleted_in_call = array();

    private $rest_meta_fields = array();

    private $role_rows = array();

    private $front_page = null;

    public function __construct( array $rows = array() ) {
        foreach ( $rows as $row ) {
            if ( 'object_terms' === ( $row['object_type'] ?? '' ) ) {
                $this->own_term_rows[ (string) $row['object_id'] ] = true;
            }
            if ( 'post' === ( $row['object_type'] ?? '' ) && 'delete' === ( $row['action'] ?? '' ) ) {
                $this->deleted_in_call[ (int) $row['object_id'] ] = true;
            }
            if ( 'user' === ( $row['object_type'] ?? '' ) && 'update' === ( $row['action'] ?? '' ) && in_array( 'roles', self::changed( $row ), true ) ) {
                $this->remember_role_row( $row );
            }
            if ( self::is_front_page_row( $row ) ) {
                $this->remember_front_page_row( $row );
            }
        }
    }

    private static function is_front_page_row( array $row ): bool {
        if ( 'option' !== ( $row['object_type'] ?? '' ) || 'update' !== ( $row['action'] ?? '' )
            || ! in_array( (string) ( $row['object_id'] ?? '' ), self::FRONT_PAGE_OPTIONS, true )
            || false !== strpos( (string) ( $row['object_subtype'] ?? '' ), ':' ) ) {
            return false;
        }
        $before = self::before( $row );
        return ! isset( $before['value_unavailable'] ) && array_key_exists( 'value', $before )
            && null === self::value_problem( $row, $before['value'] );
    }

    private function remember_front_page_row( array $row ): void {
        $id   = (int) $row['id'];
        $name = (string) $row['object_id'];
        if ( null === $this->front_page ) {
            $this->front_page = array( 'rows' => array(), 'before' => array(), 'after' => array(), 'oldest' => array(), 'latest' => array() );
        }
        $group                = &$this->front_page;
        $group['rows'][ $id ] = $name;
        if ( ! isset( $group['oldest'][ $name ] ) || $id < $group['oldest'][ $name ] ) {
            $group['oldest'][ $name ] = $id;
            $group['before'][ $name ] = self::before( $row )['value'];
        }
        if ( ! isset( $group['latest'][ $name ] ) || $id > $group['latest'][ $name ] ) {
            $group['latest'][ $name ] = $id;
            $group['after'][ $name ]  = self::after( $row )['value'] ?? null;
        }
    }

    private function remember_role_row( array $row ) {
        $user = (int) $row['object_id'];
        $id   = (int) $row['id'];
        if ( ! isset( $this->role_rows[ $user ] ) ) {
            $this->role_rows[ $user ] = array( 'newest' => $id, 'oldest' => $id, 'roles' => self::roles_of( self::before( $row ) ) );
            return;
        }
        if ( $id > $this->role_rows[ $user ]['newest'] ) {
            $this->role_rows[ $user ]['newest'] = $id;
        }
        if ( $id < $this->role_rows[ $user ]['oldest'] ) {
            $this->role_rows[ $user ]['oldest'] = $id;
            $this->role_rows[ $user ]['roles']  = self::roles_of( self::before( $row ) );
        }
    }

    private static function roles_of( array $snapshot ) {
        return array_values( array_filter( (array) ( $snapshot['roles'] ?? array() ), 'is_string' ) );
    }

    public function remember_new_id( $kind, $old, $new ) {
        if ( isset( $this->new_ids[ $kind ] ) && (int) $old > 0 && (int) $new > 0 ) {
            $this->new_ids[ $kind ][ (int) $old ] = (int) $new;
        }
    }

    public function id( $kind, $old ) {
        return $this->new_ids[ $kind ][ (int) $old ] ?? (int) $old;
    }

    public function plan( array $row ) {
        $type   = (string) ( $row['object_type'] ?? '' );
        $action = (string) ( $row['action'] ?? '' );

        $incidental = self::incidental_reason( $row );
        if ( null !== $incidental ) {
            return array( 'status' => 'incidental', 'reason' => $incidental, 'calls' => array(), 'not_restored' => array(), 'restore_fields' => array(), 'new_id_kind' => null );
        }

        if ( 'create' === $action && self::is_image_setting_creation( $row ) ) {
            return self::plan_image_setting_creation( $row );
        }
        if ( 'create' === $action ) {
            $delete = self::delete_tool_for( $row );
            if ( null !== $delete && ! \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( $delete ) ) {
                $delete = null;
            }
            $apply = self::tool_or( 'wp_history_apply', __( 'the history restore', 'easy-mcp-ai' ) );
            return self::skip(
                null === $delete
                    /* translators: %s: wp_history_apply, or "the history restore" */
                    ? sprintf( __( 'this entry records a creation; %s never deletes', 'easy-mcp-ai' ), $apply )
                    /* translators: 1: wp_history_apply, or "the history restore", 2: a delete tool name */
                    : sprintf( __( 'this entry records a creation; %1$s never deletes — %2$s removes it', 'easy-mcp-ai' ), $apply, $delete )
            );
        }

        switch ( $type ) {
            case 'post':
                return 'delete' === $action ? $this->plan_post_delete( $row ) : $this->plan_post_update( $row );
            case 'meta':
            case 'term_meta':
            case 'user_meta':
                return $this->plan_meta( $row );
            case 'object_terms':
                return $this->plan_object_terms( $row );
            case 'term':
                $polylang = self::polylang_term_refusal( $row, 'delete' === $action );
                if ( null !== $polylang ) {
                    return $polylang;
                }
                return 'delete' === $action ? $this->plan_term_delete( $row ) : $this->plan_term_update( $row );
            case 'user':
                if ( 'delete' === $action ) {
                    $reassign = self::before( $row )['reassign'] ?? null;
                    return self::refuse(
                        null === $reassign
                            ? __( 'a deleted user cannot be recreated: the email is never recorded and a new account needs a password', 'easy-mcp-ai' )
                            /* translators: %d: user id */
                            : sprintf( __( 'a deleted user cannot be recreated: the email is never recorded and a new account needs a password. Their content went to user %d', 'easy-mcp-ai' ), (int) $reassign )
                    );
                }
                return $this->plan_user_update( $row );
            case 'comment':
                return $this->plan_comment( $row );
            case 'option':
                return $this->plan_option( $row );
            case 'comment_meta':
                return self::refuse( __( 'no tool writes comment meta', 'easy-mcp-ai' ) );
            case 'site_option':
                return self::refuse( __( 'no tool writes network options', 'easy-mcp-ai' ) );
            case 'wc_product':
            case 'wc_order':
                /* translators: %s: a tool name, or the words that stand for it */
                return self::refuse( sprintf( __( 'WooCommerce objects are not rebuilt by %s yet', 'easy-mcp-ai' ), self::tool_or( 'wp_history_apply', __( 'the history restore', 'easy-mcp-ai' ) ) ) );
            case 'db_row':
            case 'db_sql':
                return self::refuse( __( 'raw database entries are a record, not something a tool can write back', 'easy-mcp-ai' ) );
            case 'external':
                return self::refuse( __( 'the change happened in another service; nothing local can put it back', 'easy-mcp-ai' ) );
        }
        /* translators: 1: wp_history_apply, or "the history restore", 2: object type */
        return self::refuse( sprintf( __( '%1$s does not rebuild %2$s entries', 'easy-mcp-ai' ), self::tool_or( 'wp_history_apply', __( 'the history restore', 'easy-mcp-ai' ) ), $type ) );
    }

    public function meta_not_restored( int $post_id, string $key, array $before, array $after ): ?string {
        $created = array() === $before;
        $row     = Change_Recorder::stored_values(
            array(
                'id'             => 0,
                'action'         => $created ? 'create' : 'update',
                'object_type'    => 'meta',
                'object_id'      => $post_id . ':' . $key,
                'object_subtype' => 'post',
                'before_value'   => $created ? null : array( 'value' => reset( $before ) ),
                'after_value'    => array() === $after ? null : array( 'value' => reset( $after ) ),
                'changed_fields' => array( 'value' ),
            )
        );
        $plan    = $this->plan( $row );
        return 'refuse' === $plan['status'] || 'skip' === $plan['status'] ? $plan['reason'] : null;
    }

    public static function restorable_fields( array $row ): array {
        if ( ! self::rebuilds_type( (string) ( $row['object_subtype'] ?? '' ) ) ) {
            return array();
        }
        $planner = new self();
        $plan    = $planner->plan( $row );
        $drift   = $planner->drift( $row, $plan, true );
        if ( ! $drift['readable'] || array() !== $drift['moved'] ) {
            return array();
        }
        $title = (string) ( $plan['calls'][0]['arguments']['title'] ?? '' );
        return array_values( array_diff( $plan['restore_fields'], \sanitize_text_field( $title ) === $title ? array() : array( 'post_title' ) ) );
    }

    public static function count_calls( array $plans ) {
        $n = 0;
        foreach ( $plans as $plan ) {
            $n += 'restore' === ( $plan['status'] ?? '' ) ? count( $plan['calls'] ) : 0;
        }
        return $n;
    }

    public static function post_tools( $post_type ) {
        if ( 'post' === $post_type ) {
            return array( 'update' => 'wp_update_post', 'create' => 'wp_create_post', 'id_arg' => 'post_id', 'kind' => 'post', 'rest_base' => 'posts' );
        }
        if ( 'page' === $post_type ) {
            return array( 'update' => 'wp_update_page', 'create' => 'wp_create_page', 'id_arg' => 'page_id', 'kind' => 'page', 'rest_base' => 'pages' );
        }
        if ( 'attachment' === $post_type ) {
            return array( 'update' => 'wp_update_media', 'create' => null, 'id_arg' => 'media_id', 'kind' => 'attachment', 'rest_base' => 'media' );
        }
        if ( '' === (string) $post_type || in_array( $post_type, self::UNSUPPORTED_POST_TYPES, true ) ) {
            return null;
        }
        $object = \function_exists( '\get_post_type_object' ) ? \get_post_type_object( $post_type ) : null;
        if ( ! $object || empty( $object->show_in_rest ) ) {
            return null;
        }
        $rest_base = ! empty( $object->rest_base ) ? (string) $object->rest_base : (string) $post_type;
        return array( 'update' => 'wp_update_cpt_item', 'create' => 'wp_create_cpt_item', 'id_arg' => 'item_id', 'kind' => 'cpt', 'rest_base' => $rest_base );
    }

    public static function rebuilds_type( string $post_type ): bool {
        return Tablepress_Store::POST_TYPE === $post_type
            || ( null !== self::post_tools( $post_type ) && ! \Easy_MCP_AI\Tools\Hidden_Post_Types::has_open( $post_type ) );
    }

    private static function post_field_map( $kind ) {
        $map = array(
            'post_title'   => 'title',
            'post_status'  => 'status',
            'post_excerpt' => 'excerpt',
            'post_name'    => 'slug',
        );
        if ( 'post' === $kind || 'page' === $kind ) {
            $map += array(
                'post_author'    => 'author',
                'comment_status' => 'comment_status',
                'ping_status'    => 'ping_status',
            );
        }
        if ( 'page' === $kind ) {
            $map += array( 'post_parent' => 'parent', 'menu_order' => 'menu_order' );
        }
        if ( 'attachment' === $kind ) {
            $map = array( 'post_title' => 'title', 'post_excerpt' => 'caption', 'post_content' => 'description' );
        }
        return $map;
    }

    private function plan_post_update( array $row ) {
        if ( Tablepress_Store::POST_TYPE === ( $row['object_subtype'] ?? '' ) ) {
            return $this->plan_table_update( $row );
        }
        $tools = self::post_tools( (string) ( $row['object_subtype'] ?? '' ) );
        if ( null === $tools ) {
            return self::unsupported_post_type( $row );
        }
        $before  = self::before( $row );
        $changed = self::changed( $row );
        if ( ! $before ) {
            return self::refuse( __( 'no previous state was recorded for this post', 'easy-mcp-ai' ) );
        }
        $kind    = $tools['kind'];
        $map     = self::post_field_map( $kind );
        $id      = $this->id( 'post', (int) $row['object_id'] );
        $locked  = self::post_lock_refusal( $id );
        if ( null !== $locked ) {
            return self::refuse( $locked );
        }
        $args    = array( $tools['id_arg'] => $id );
        if ( 'cpt' === $kind ) {
            $args = array( 'rest_base' => $tools['rest_base'], 'item_id' => $id );
        }
        $calls         = array();
        $not_restored  = array();
        $restore       = array();
        $blank_ignored = in_array( $kind, array( 'post', 'page', 'attachment' ), true );

        foreach ( $changed as $field ) {
            if ( 'post_content' === $field && 'attachment' !== $kind ) {
                $body    = $this->body_before( $row, $before );
                $refusal = isset( $body['content'] ) ? self::builder_access_refusal( $id, $body['content'] ) : null;
                if ( null !== $refusal ) {
                    $not_restored['post_content'] = $refusal;
                } elseif ( isset( $body['content'] ) ) {
                    $args['content'] = $body['content'];
                    $restore[]       = 'post_content';
                } else {
                    $not_restored['post_content'] = $body['reason'];
                }
                continue;
            }
            if ( ! isset( $map[ $field ] ) ) {
                $not_restored[ $field ] = 'post_password' === $field
                    ? __( 'redacted: the log never keeps a password', 'easy-mcp-ai' )
                    /* translators: %s: a tool name, or the words that stand for it */
                    : sprintf( __( '%s has no argument for it', 'easy-mcp-ai' ), self::tool_or( $tools['update'], __( 'the post update tool', 'easy-mcp-ai' ) ) );
                continue;
            }
            $value   = $before[ $field ] ?? null;
            $problem = self::value_problem( $row, $value );
            if ( null !== $problem ) {
                $not_restored[ $field ] = $problem;
                continue;
            }
            if ( 'post_status' === $field ) {
                $allowed = 'cpt' === $kind ? array( 'publish', 'draft', 'pending', 'private' ) : array( 'publish', 'draft', 'pending', 'private', 'future' );
                if ( 'trash' === $value ) {
                    /* translators: %s: a tool name, or the words that stand for it */
                    $not_restored[ $field ] = sprintf( __( 'putting a post back in the trash is not a rebuild; %s never trashes', 'easy-mcp-ai' ), self::tool_or( 'wp_history_apply', __( 'the history restore', 'easy-mcp-ai' ) ) );
                    continue;
                }
                if ( ! in_array( $value, $allowed, true ) ) {
                    /* translators: %s: post status */
                    $not_restored[ $field ] = sprintf( __( 'the tool cannot set the status "%s"', 'easy-mcp-ai' ), (string) $value );
                    continue;
                }
            }
            if ( $blank_ignored && in_array( $map[ $field ], array( 'title', 'excerpt', 'slug', 'caption', 'description' ), true ) && '' === (string) $value ) {
                $not_restored[ $field ] = __( 'the previous value was empty, and the tool keeps the current value when given an empty string', 'easy-mcp-ai' );
                continue;
            }
            if ( in_array( $field, array( 'post_author', 'post_parent', 'menu_order' ), true ) ) {
                $value = 'post_parent' === $field ? $this->id( 'post', (int) $value ) : (int) $value;
            }
            if ( in_array( $field, array( 'comment_status', 'ping_status' ), true ) ) {
                $value = \Easy_MCP_AI\Tools\Base_Tool::discussion_status( $value );
            }
            $args[ $map[ $field ] ] = $value;
            $restore[]              = $field;
        }

        $base_keys = 'cpt' === $kind ? array( 'rest_base', 'item_id' ) : array( $tools['id_arg'] );
        if ( array_diff( array_keys( $args ), $base_keys ) ) {
            $calls[] = array( 'tool' => $tools['update'], 'arguments' => $args );
        }
        if ( ! $calls ) {
            return $not_restored
                ? self::refuse( __( 'nothing in this entry can be written back', 'easy-mcp-ai' ), $not_restored )
                : self::skip( __( 'no recorded field changed', 'easy-mcp-ai' ) );
        }
        return self::restore( $calls, $not_restored, $restore );
    }

    private function plan_table_update( array $row ): array {
        $tool = 'wp_tablepress_update_table';
        if ( null !== Tablepress_Store::unavailable() ) {
            return self::refuse( __( 'TablePress is not active, and only it writes its tables', 'easy-mcp-ai' ) );
        }
        try {
            $table = Tablepress_Store::require_table( Tablepress_Store::table_id( (int) $row['object_id'] ) );
        } catch ( \RuntimeException $e ) {
            return self::refuse( __( 'TablePress no longer lists this table, or reports it as corrupted', 'easy-mcp-ai' ) );
        }
        $before = self::before( $row );
        if ( ! $before ) {
            return self::refuse( __( 'no previous state was recorded for this post', 'easy-mcp-ai' ) );
        }
        $sent         = array();
        $restore      = array();
        $not_restored = array();
        foreach ( self::changed( $row ) as $field ) {
            if ( 'post_content' === $field ) {
                $body = $this->body_before( $row, $before );
                $data = isset( $body['content'] ) ? json_decode( $body['content'], true ) : null;
                if ( ! is_array( $data ) || array() === $data ) {
                    $not_restored[ $field ] = $body['reason'] ?? __( 'the previous content was not a table TablePress can read', 'easy-mcp-ai' );
                    continue;
                }
                if ( self::may_show_hidden_cells( $row, $table, $data ) ) {
                    $not_restored[ $field ] = __( 'the table hides or hid rows or columns, and putting its cells back could show what they hold', 'easy-mcp-ai' );
                    continue;
                }
                $sent['operations'] = array( array( 'op' => 'replace_data', 'data' => $data ) );
            } elseif ( 'post_title' === $field || 'post_excerpt' === $field ) {
                $problem = self::value_problem( $row, $before[ $field ] ?? null );
                if ( null !== $problem ) {
                    $not_restored[ $field ] = $problem;
                    continue;
                }
                $sent[ 'post_title' === $field ? 'name' : 'description' ] = (string) $before[ $field ];
            } else {
                /* translators: %s: a tool name, or the words that stand for it */
                $not_restored[ $field ] = sprintf( __( '%s has no argument for it', 'easy-mcp-ai' ), self::tool_or( $tool, __( 'the TablePress update tool', 'easy-mcp-ai' ) ) );
                continue;
            }
            $restore[] = $field;
        }
        if ( array() === $sent ) {
            return array() === $not_restored
                ? self::skip( __( 'no recorded field changed', 'easy-mcp-ai' ) )
                : self::refuse( __( 'nothing in this entry can be written back', 'easy-mcp-ai' ), $not_restored );
        }
        $arguments = array( 'id' => $table['id'], 'version' => Tablepress_Store::version( $table ) ) + $sent;
        return self::restore( array( array( 'tool' => $tool, 'arguments' => $arguments ) ), $not_restored, $restore );
    }

    private static function may_show_hidden_cells( array $row, array $table, array $data ): bool {
        $now  = $table['visibility'];
        $then = $now;
        try {
            $change = ( new Change_Log_Repository() )->first_change_after( 'meta', $row['object_id'] . ':' . Tablepress_Store::VISIBILITY_META, (int) $row['id'] );
        } catch ( \RuntimeException $e ) {
            return true;
        }
        if ( null !== $change ) {
            $before = json_decode( (string) ( $change['before_value'] ?? '' ), true );
            $then   = json_decode( (string) ( $before['value'] ?? '' ), true );
        }
        if ( ! isset( $then['rows'], $then['columns'] ) ) {
            return true;
        }
        $hidden = array(
            'rows'    => array_keys( $now['rows'], 0, true ),
            'columns' => array_keys( $now['columns'], 0, true ),
        );
        if ( array( array(), array() ) === array_values( $hidden ) && ! in_array( 0, array_merge( $then['rows'], $then['columns'] ), true ) ) {
            return false;
        }
        if ( $then !== $now ) {
            return true;
        }
        foreach ( $hidden['rows'] as $place ) {
            if ( ( $data[ $place ] ?? null ) !== $table['data'][ $place ] ) {
                return true;
            }
        }
        foreach ( $hidden['columns'] as $place ) {
            if ( array_column( $data, $place ) !== array_column( $table['data'], $place ) ) {
                return true;
            }
        }
        return false;
    }

    private static function builder_access_refusal( int $post_id, string $body ): ?string {
        $post = $post_id > 0 && \function_exists( '\get_post' ) && \Easy_MCP_AI\Builders\Builder_Registry::any_present() ? \get_post( $post_id ) : null;
        if ( ! is_object( $post ) ) {
            return null;
        }
        $restored               = clone $post;
        $restored->post_content = $body;
        $refusal                = \Easy_MCP_AI\Builders\Builder_Registry::access_refusal( $post, array( $restored ) );
        /* translators: %s: the page builder's own reason, a sentence. */
        return null === $refusal ? null : sprintf( __( 'the page builder does not let this account change it: %s', 'easy-mcp-ai' ), $refusal );
    }

    private static function rebuilt_builder_refusal( string $post_type, string $body ): ?string {
        if ( ! \Easy_MCP_AI\Builders\Builder_Registry::any_present() ) {
            return null;
        }
        $post    = (object) array(
            'ID'           => 0,
            'post_type'    => $post_type,
            'post_status'  => 'draft',
            'post_content' => $body,
        );
        $refusal = \Easy_MCP_AI\Builders\Builder_Registry::access_refusal( $post, array() );
        /* translators: %s: the page builder's own reason, a sentence. */
        return null === $refusal ? null : sprintf( __( 'the page builder does not let this account create it: %s', 'easy-mcp-ai' ), $refusal );
    }

    private static function post_lock_refusal( int $post_id ): ?string {
        if ( null === \Easy_MCP_AI\Builders\Layout_Adapter::editing_user( $post_id ) ) {
            return null;
        }
        /* translators: %d: post id */
        return sprintf( __( 'another user has post %d open in an editor, and their next save there would replace what this entry puts back; apply it once they close it', 'easy-mcp-ai' ), $post_id );
    }

    private function body_before( array $row, array $before ) {
        if ( isset( $before['content_revision_id'] ) ) {
            $revision_id = (int) $before['content_revision_id'];
            $revision    = \function_exists( '\wp_get_post_revision' ) ? \wp_get_post_revision( $revision_id ) : null;
            if ( ! $revision ) {
                return array( 'reason' => 'revision_gone' );
            }
            if ( '' === (string) ( $revision->post_content ?? '' ) ) {
                return array( 'reason' => __( 'the previous body was empty, and the tool keeps the current body when given an empty string', 'easy-mcp-ai' ) );
            }
            if ( '0' === (string) $revision->post_content ) {
                return array( 'reason' => __( 'the previous body was "0", and WordPress\'s REST update stores that as an empty body', 'easy-mcp-ai' ) );
            }
            return array( 'content' => (string) $revision->post_content );
        }
        if ( array_key_exists( 'post_content', $before ) ) {
            $problem = self::value_problem( $row, $before['post_content'] );
            if ( null !== $problem ) {
                return array( 'reason' => $problem );
            }
            if ( '' === (string) $before['post_content'] ) {
                return array( 'reason' => __( 'the previous body was empty, and the tool keeps the current body when given an empty string', 'easy-mcp-ai' ) );
            }
            if ( '0' === (string) $before['post_content'] ) {
                return array( 'reason' => __( 'the previous body was "0", and WordPress\'s REST update stores that as an empty body', 'easy-mcp-ai' ) );
            }
            return array( 'content' => (string) $before['post_content'] );
        }
        $after = self::after( $row );
        return array( 'reason' => isset( $after['content_capture'] ) ? 'not_stored' : 'not_recorded' );
    }

    private function plan_post_delete( array $row ) {
        $subtype = (string) ( $row['object_subtype'] ?? '' );
        if ( 'revision' === $subtype ) {
            return self::skip( __( 'a revision goes with its parent post; the parent entry carries the body', 'easy-mcp-ai' ) );
        }
        if ( 'attachment' === $subtype ) {
            return self::refuse( __( 'a deleted media file cannot be rebuilt: the file itself is never recorded (the entry keeps its details and URL)', 'easy-mcp-ai' ) );
        }
        $tools = self::post_tools( $subtype );
        if ( null === $tools || null === $tools['create'] ) {
            return self::unsupported_post_type( $row );
        }
        $before = self::before( $row );
        if ( ! $before || isset( $before['value_unavailable'] ) ) {
            return self::refuse( __( 'no pre-delete snapshot was recorded', 'easy-mcp-ai' ) );
        }
        if ( ! array_key_exists( 'post_content', $before ) ) {
            return self::refuse( __( 'this entry was written before permanent deletes kept the body; recreating it would leave the post empty', 'easy-mcp-ai' ) );
        }
        foreach ( array( 'post_title', 'post_content' ) as $field ) {
            $problem = self::value_problem( $row, $before[ $field ] ?? null );
            if ( null !== $problem ) {
                return self::refuse( __( 'a value the recreated post needs cannot be given back', 'easy-mcp-ai' ), array( $field => $problem ) );
            }
        }
        if ( '' === trim( (string) ( $before['post_title'] ?? '' ) ) ) {
            return self::refuse( __( 'the post had no title, and the create tools require one', 'easy-mcp-ai' ) );
        }
        $refusal = self::rebuilt_builder_refusal( $subtype, (string) ( $before['post_content'] ?? '' ) );
        if ( null !== $refusal ) {
            return self::refuse( $refusal );
        }

        $kind         = $tools['kind'];
        $not_restored = array(
            'ID' => __( 'the recreated post gets a new id; entries after it in this call use the new one', 'easy-mcp-ai' ),
        );
        $status  = (string) ( $before['post_status'] ?? 'draft' );
        if ( 'trash' === $status ) {
            $status = (string) ( $before['status_before_trash'] ?? 'draft' );
        }
        $allowed = 'cpt' === $kind ? array( 'publish', 'draft', 'pending', 'private' ) : array( 'publish', 'draft', 'pending', 'private', 'future' );
        if ( ! in_array( $status, $allowed, true ) ) {
            /* translators: %s: post status */
            $not_restored['post_status'] = sprintf( __( 'recreated as a draft: the tool cannot set the status "%s"', 'easy-mcp-ai' ), $status );
            $status                      = 'draft';
        }
        if ( 'draft' !== $status && \class_exists( '\Easy_MCP_AI\Drafts\Draft_Mode' ) && \Easy_MCP_AI\Drafts\Draft_Mode::drafts_new() ) {
            $not_restored['post_status'] = __( 'the site\'s Draft mode setting makes the recreated post a draft', 'easy-mcp-ai' );
        }

        $args = array(
            'title'   => (string) $before['post_title'],
            'content' => (string) $before['post_content'],
            'status'  => $status,
        );
        if ( 'cpt' === $kind ) {
            $args = array( 'rest_base' => $tools['rest_base'] ) + $args;
        }
        if ( '' !== (string) ( $before['post_excerpt'] ?? '' ) ) {
            $args['excerpt'] = (string) $before['post_excerpt'];
        }
        if ( '' !== (string) ( $before['post_name'] ?? '' ) ) {
            $args['slug'] = (string) $before['post_name'];
        }
        if ( 'cpt' !== $kind ) {
            if ( ! empty( $before['post_date'] ) ) {
                $args['date'] = str_replace( ' ', 'T', (string) $before['post_date'] );
            }
            if ( ! empty( $before['post_author'] ) ) {
                $args['author'] = (int) $before['post_author'];
            }
            foreach ( array( 'comment_status', 'ping_status' ) as $field ) {
                if ( isset( $before[ $field ] ) ) {
                    $args[ $field ] = \Easy_MCP_AI\Tools\Base_Tool::discussion_status( $before[ $field ] );
                }
            }
        } else {
            foreach ( array( 'post_date', 'post_author', 'comment_status', 'ping_status' ) as $field ) {
                if ( isset( $before[ $field ] ) ) {
                    /* translators: %s: a tool name, or the words that stand for it */
                    $not_restored[ $field ] = sprintf( __( '%s has no argument for it', 'easy-mcp-ai' ), self::tool_or( 'wp_create_cpt_item', __( 'the item create tool', 'easy-mcp-ai' ) ) );
                }
            }
        }
        if ( 'page' === $kind ) {
            if ( ! empty( $before['post_parent'] ) ) {
                $args['parent'] = $this->id( 'post', (int) $before['post_parent'] );
            }
            if ( ! empty( $before['menu_order'] ) ) {
                $args['menu_order'] = (int) $before['menu_order'];
            }
        } elseif ( ! empty( $before['post_parent'] ) || ! empty( $before['menu_order'] ) ) {
            /* translators: %s: a tool name, or the words that stand for it */
            $not_restored['post_parent'] = sprintf( __( '%s has no argument for the parent or menu order', 'easy-mcp-ai' ), self::tool_or( (string) $tools['create'], __( 'the create tool', 'easy-mcp-ai' ) ) );
        }
        if ( 'post' === $kind && ! empty( $before['sticky'] ) ) {
            $args['sticky'] = true;
        }
        $not_restored['post_password'] = __( 'redacted: if the post had a password, set it again by hand', 'easy-mcp-ai' );

        $terms   = is_array( $before['terms'] ?? null ) ? $before['terms'] : array();
        $follow  = array();
        foreach ( $terms as $taxonomy => $ids ) {
            $ids = array_values( array_map( function ( $id ) {
                return $this->id( 'term', (int) $id );
            }, (array) $ids ) );
            if ( ! $ids ) {
                continue;
            }
            if ( 'post' === $kind && 'category' === $taxonomy ) {
                $args['categories'] = $ids;
            } elseif ( 'post' === $kind && 'post_tag' === $taxonomy ) {
                $args['tags'] = $ids;
            } elseif ( 'post_format' === $taxonomy ) {
                $format = 'post' === $kind ? self::format_from_term( (int) $ids[0] ) : null;
                if ( null === $format ) {
                    $not_restored['terms.post_format'] = __( 'the post format could not be set on the recreated post', 'easy-mcp-ai' );
                } elseif ( \function_exists( '\get_post_format_slugs' ) && array_key_exists( $format, \get_post_format_slugs() ) ) {
                    $args['format'] = $format;
                } else {
                    /* translators: %s: post format slug */
                    $not_restored['terms.post_format'] = sprintf( __( 'the post format "%s" is not one WordPress knows, so the recreated post has none', 'easy-mcp-ai' ), $format );
                }
            } elseif ( Translation_Taxonomies::owns( (string) $taxonomy ) ) {
                $code = 'language' === $taxonomy ? Translation_Taxonomies::language_code( (int) $ids[0] ) : null;
                if ( null !== $code ) {
                    $args['lang'] = $code;
                } else {
                    $not_restored[ 'terms.' . $taxonomy ] = self::translation_terms_note( (string) $taxonomy );
                }
            } else {
                $follow[] = array(
                    'tool'      => 'wp_add_post_terms',
                    'arguments' => array( 'post_id' => self::NEW_ID, 'taxonomy' => (string) $taxonomy, 'terms' => $ids, 'append' => false ),
                );
            }
        }

        $calls = array_merge( array( array( 'tool' => $tools['create'], 'arguments' => $args ) ), $follow );
        $this->recreated_post_types[ (int) $row['object_id'] ] = $subtype;
        return self::restore( $calls, $not_restored, array( '*' ), 'post' );
    }

    private static function template_accepted( string $template, $post, string $type ): bool {
        if ( ! $template ) {
            return true;
        }
        if ( $post && \function_exists( '\get_page_template_slug' ) && \get_page_template_slug( (int) $post->ID ) === $template ) {
            return true;
        }
        $offered = \wp_get_theme()->get_page_templates( $post ? $post : null, $type );
        return isset( $offered[ $template ] );
    }

    private static function format_from_term( $term_id ) {
        if ( ! \function_exists( '\get_term' ) ) {
            return null;
        }
        $term = \get_term( $term_id, 'post_format' );
        if ( ! is_object( $term ) || empty( $term->slug ) || 0 !== strpos( $term->slug, 'post-format-' ) ) {
            return null;
        }
        return substr( $term->slug, strlen( 'post-format-' ) );
    }

    private static function unsupported_post_type( array $row ) {
        /* translators: 1: wp_history_apply, or "the history restore", 2: post type */
        return self::refuse( sprintf( __( '%1$s does not rebuild "%2$s" posts', 'easy-mcp-ai' ), self::tool_or( 'wp_history_apply', __( 'the history restore', 'easy-mcp-ai' ) ), (string) ( $row['object_subtype'] ?? '' ) ) );
    }

    private static function tool_or( string $tool, string $otherwise ): string {
        return \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( $tool ) ? $tool : $otherwise;
    }

    private function plan_meta( array $row ) {
        $type  = (string) $row['object_type'];
        $parts = explode( ':', (string) $row['object_id'], 2 );
        if ( count( $parts ) !== 2 ) {
            return self::refuse( __( 'the entry does not name the meta key', 'easy-mcp-ai' ) );
        }
        $key    = $parts[1];
        $before = self::before( $row );
        if ( 'user_meta' === $type && self::is_role_key( $key ) ) {
            $chain = $this->role_rows[ (int) $parts[0] ] ?? null;
            if ( null !== $chain ) {
                /* translators: 1: wp_update_user, or "a user update", 2: change-history entry id */
                return self::incidental( sprintf( __( 'WordPress\'s storage of the user\'s roles, which %1$s rewrites; entry %2$d puts the roles back', 'easy-mcp-ai' ), self::tool_or( 'wp_update_user', __( 'a user update', 'easy-mcp-ai' ) ), $chain['newest'] ) );
            }
            /* translators: %s: a tool name, or the words that stand for it */
            return self::refuse( sprintf( __( 'WordPress\'s storage of the user\'s roles, which %s never writes; apply the user entry that changed the roles', 'easy-mcp-ai' ), self::tool_or( 'wp_update_user_meta', __( 'the user meta tool', 'easy-mcp-ai' ) ) ) );
        }
        if ( ! empty( $before['multiple'] ) ) {
            return self::refuse( __( 'the key held several values; the meta tools write one', 'easy-mcp-ai' ) );
        }
        if ( isset( $before['value_unavailable'] ) || ! array_key_exists( 'value', $before ) || null === $before['value'] ) {
            return self::refuse( __( 'the previous value was not captured', 'easy-mcp-ai' ), array( 'value' => 'value_unavailable' ) );
        }
        $value   = $before['value'];
        $problem = self::value_problem( $row, $value );
        if ( null !== $problem ) {
            return self::refuse( __( 'the previous value cannot be given back', 'easy-mcp-ai' ), array( 'value' => $problem ) );
        }

        if ( 'term_meta' === $type ) {
            $term_id   = $this->id( 'term', (int) $parts[0] );
            $arguments = array( 'term_id' => $term_id, 'key' => $key, 'value' => $value );
            if ( is_string( $value ) ) {
                $arguments['value_format'] = 'plaintext';
            }
            return self::restore( array( array( 'tool' => 'wp_update_term_meta', 'arguments' => $arguments ) ), array(), array( 'value' ) );
        }
        if ( 'user_meta' === $type ) {
            if ( ! is_scalar( $value ) ) {
                /* translators: %s: a tool name, or the words that stand for it */
                return self::refuse( sprintf( __( '%s writes a string, and the previous value was not one', 'easy-mcp-ai' ), self::tool_or( 'wp_update_user_meta', __( 'the user meta tool', 'easy-mcp-ai' ) ) ) );
            }
            return self::restore( array( array( 'tool' => 'wp_update_user_meta', 'arguments' => array( 'user_id' => (int) $parts[0], 'key' => $key, 'value' => (string) $value ) ) ), array(), array( 'value' ) );
        }

        $post_id = $this->id( 'post', (int) $parts[0] );
        $post    = \function_exists( '\get_post' ) ? \get_post( $post_id ) : null;
        $type    = $post ? (string) ( $post->post_type ?? '' ) : ( $this->recreated_post_types[ (int) $parts[0] ] ?? null );
        if ( null === $type ) {
            return self::refuse( __( 'the post this meta belongs to no longer exists', 'easy-mcp-ai' ) );
        }
        $locked = $post ? self::post_lock_refusal( $post_id ) : null;
        if ( null !== $locked ) {
            return self::refuse( $locked );
        }
        $tools = self::post_tools( $type );
        if ( null === $tools ) {
            return self::unsupported_post_type( array( 'object_subtype' => $type ) );
        }
        if ( '_thumbnail_id' === $key || '_wp_page_template' === $key ) {
            if ( ! in_array( $tools['kind'], array( 'post', 'page' ), true ) ) {
                /* translators: %s: a tool name, or the words that stand for it */
                return self::refuse( sprintf( __( '%s has no argument for it', 'easy-mcp-ai' ), self::tool_or( $tools['update'], __( 'the post update tool', 'easy-mcp-ai' ) ) ) );
            }
            $template = ( ! $value || 'default' === (string) $value ) ? '' : (string) $value;
            if ( '_wp_page_template' === $key && ! self::template_accepted( $template, $post, $type ) ) {
                /* translators: %s: page template file */
                return self::refuse( sprintf( __( 'the template "%s" is not one the active theme offers for this post type, so WordPress would refuse it', 'easy-mcp-ai' ), $template ) );
            }
            $arg = '_thumbnail_id' === $key ? array( 'featured_media' => (int) $value ) : array( 'template' => $template );
            return self::restore( array( array( 'tool' => $tools['update'], 'arguments' => array( $tools['id_arg'] => $post_id ) + $arg ) ), array(), array( 'value' ) );
        }
        $image_field = array_search( $key, \Easy_MCP_AI\Tools\SEO\Yoast_Update_Post_Seo::IMAGE_URLS, true );
        if ( false !== $image_field ) {
            if ( ! is_string( $value ) ) {
                return self::refuse( __( 'the previous image URL was not text', 'easy-mcp-ai' ) );
            }
            if ( false === \Easy_MCP_AI\MCP\Server::current_call_may_use( 'wp_yoast_update_post_seo' ) ) {
                /* translators: %s: a tool name, or the words that stand for it */
                return self::refuse( sprintf( __( 'Yoast\'s image URL goes back through %s, which this connection cannot use on this site', 'easy-mcp-ai' ), self::tool_or( 'wp_yoast_update_post_seo', __( 'Yoast\'s SEO tool', 'easy-mcp-ai' ) ) ) );
            }
            return self::restore( array( array( 'tool' => 'wp_yoast_update_post_seo', 'arguments' => array( 'post_id' => $post_id, $image_field => $value ) ) ), array(), array( 'value' ) );
        }
        if ( ! $this->rest_writes_meta( $type, $key ) ) {
            $direct = \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_update_post_meta' )
                && \array_key_exists( $key, \Easy_MCP_AI\Meta\Unregistered_Meta::plan( $post_id, array( $key => $value ) )['open'] );
            return self::refuse(
                $direct
                    ? __( 'the key is not registered for the REST API on this post type, so a history restore does not write it; write it with wp_update_post_meta', 'easy-mcp-ai' )
                    : __( 'the key is not registered for the REST API on this post type, so a history restore does not write it', 'easy-mcp-ai' )
            );
        }
        $unreadable = \Easy_MCP_AI\Builders\Elementor_Template_Meta::refusal( $key, $value );
        if ( null !== $unreadable ) {
            return self::refuse( $unreadable );
        }
        $provider = \Easy_MCP_AI\Meta\Meta_Exposure::exposing_provider( $type, $key );
        $why      = $provider ? (string) $provider->value_refusal( $key, $value, $post_id ) : '';
        if ( '' !== $why ) {
            return self::refuse( $why );
        }
        return self::restore(
            array( array(
                'tool'        => 'wp_update_post_meta',
                'arguments'   => array( 'post_id' => $post_id, 'meta' => array( $key => $value ), 'post_type' => $tools['rest_base'] ),
                'ignored_key' => $key,
            ) ),
            array(),
            array( 'value' )
        );
    }

    private function rest_writes_meta( $post_type, $key ) {
        if ( ! class_exists( '\\WP_REST_Post_Meta_Fields' ) ) {
            return true;
        }
        if ( ! isset( $this->rest_meta_fields[ $post_type ] ) ) {
            $schema                               = ( new \WP_REST_Post_Meta_Fields( $post_type ) )->get_field_schema();
            $this->rest_meta_fields[ $post_type ] = isset( $schema['properties'] ) ? (array) $schema['properties'] : array();
        }
        return array_key_exists( $key, $this->rest_meta_fields[ $post_type ] );
    }

    private function plan_object_terms( array $row ) {
        $parts = explode( ':', (string) $row['object_id'], 2 );
        if ( count( $parts ) !== 2 ) {
            return self::refuse( __( 'the entry does not name the taxonomy', 'easy-mcp-ai' ) );
        }
        $before = self::before( $row );
        if ( ! empty( $before['value_unavailable'] ) ) {
            return self::refuse( __( 'the previous set could not be read when the change was recorded', 'easy-mcp-ai' ), array( 'term_ids' => 'value_unavailable' ) );
        }
        if ( ! empty( $before['unresolved_term_taxonomy_ids'] ) ) {
            return self::refuse( __( 'the previous set includes terms that could not be identified', 'easy-mcp-ai' ), array( 'term_ids' => 'value_unavailable' ) );
        }
        $taxonomy = $parts[1];
        $polylang = Translation_Taxonomies::owns( $taxonomy );
        if ( $polylang && 'language' !== $taxonomy ) {
            return self::refuse( self::translation_terms_note( $taxonomy ) );
        }
        $post_id = $this->id( 'post', (int) $parts[0] );
        $locked  = self::post_lock_refusal( $post_id );
        if ( null !== $locked ) {
            return self::refuse( $locked );
        }
        $ids = $this->term_ids( $before['term_ids'] ?? array() );
        if ( $polylang ) {
            return $this->plan_post_language( $post_id, $ids );
        }
        if ( ! $ids ) {
            if ( 'post_tag' === $taxonomy ) {
                if ( empty( $before['whole_set'] ) ) {
                    return self::refuse( __( 'an earlier version recorded this entry, and recorded an added tag with an empty previous set whatever tags the post had, so restoring it could remove them', 'easy-mcp-ai' ), array( 'term_ids' => 'value_unavailable' ) );
                }
                return self::restore( array( array( 'tool' => 'wp_update_post', 'arguments' => array( 'post_id' => $post_id, 'tags' => array() ) ) ), array(), array( 'term_ids' ) );
            }
            if ( 'category' === $taxonomy ) {
                return self::refuse( __( 'WordPress always gives a post a category, so an empty category list cannot be restored', 'easy-mcp-ai' ) );
            }
            /* translators: %s: a tool name, or the words that stand for it */
            return self::refuse( sprintf( __( '%s cannot empty a taxonomy', 'easy-mcp-ai' ), self::tool_or( 'wp_add_post_terms', __( 'the post terms tool', 'easy-mcp-ai' ) ) ) );
        }
        return self::restore(
            array( array( 'tool' => 'wp_add_post_terms', 'arguments' => array( 'post_id' => $post_id, 'taxonomy' => $taxonomy, 'terms' => $ids, 'append' => false ) ) ),
            array(),
            array( 'term_ids' )
        );
    }

    private function plan_post_language( int $post_id, array $ids ) {
        if ( ! $ids ) {
            return self::refuse( __( 'the post had no Polylang language, and no tool removes one', 'easy-mcp-ai' ) );
        }
        $code  = Translation_Taxonomies::language_code( (int) $ids[0] );
        $post  = null === $code || ! \function_exists( '\get_post' ) ? null : \get_post( $post_id );
        $tools = $post ? self::post_tools( (string) $post->post_type ) : null;
        if ( null === $tools || 'attachment' === $tools['kind'] ) {
            return self::refuse( null === $tools ? self::translation_terms_note( 'language' ) : __( 'the media tools take no Polylang language', 'easy-mcp-ai' ) );
        }
        $args = 'cpt' === $tools['kind'] ? array( 'rest_base' => $tools['rest_base'], 'item_id' => $post_id ) : array( $tools['id_arg'] => $post_id );
        return self::restore( array( array( 'tool' => $tools['update'], 'arguments' => $args + array( 'lang' => $code ) ) ), array(), array( 'term_ids' ) );
    }

    private static function translation_terms_note( string $taxonomy ): string {
        if ( 'language' === $taxonomy ) {
            return __( 'the language it had is no longer one of the site\'s Polylang languages', 'easy-mcp-ai' );
        }
        if ( 'term_language' === $taxonomy ) {
            /* translators: %s: a tool name, or the words that stand for it */
            return sprintf( __( 'a term\'s Polylang language is not written back; send lang to %s', 'easy-mcp-ai' ), self::tool_or( 'wp_update_term', __( 'the term update tool', 'easy-mcp-ai' ) ) );
        }
        /* translators: %s: a tool name, or the words that stand for it */
        return sprintf( __( 'Polylang\'s translation groups are not written back; link it again with %s', 'easy-mcp-ai' ), self::tool_or( 'wp_link_translations', __( 'the translation link tool', 'easy-mcp-ai' ) ) );
    }

    private static function polylang_term_refusal( array $row, bool $deleted ) {
        $taxonomy = (string) ( $row['object_subtype'] ?? ( self::before( $row )['taxonomy'] ?? '' ) );
        if ( ! Translation_Taxonomies::owns( $taxonomy ) ) {
            return null;
        }
        if ( in_array( $taxonomy, array( 'post_translations', 'term_translations' ), true ) ) {
            return self::refuse( self::translation_terms_note( $taxonomy ) );
        }
        return self::refuse(
            $deleted
                /* translators: %s: a tool name, or the words that stand for it */
                ? sprintf( __( 'a Polylang language is not recreated as a term; add it again with %s', 'easy-mcp-ai' ), self::tool_or( 'wp_polylang_add_language', __( 'Polylang\'s languages screen', 'easy-mcp-ai' ) ) )
                /* translators: %s: a tool name, or the words that stand for it */
                : sprintf( __( 'a Polylang language is not written back as a term; change it with %s', 'easy-mcp-ai' ), self::tool_or( 'wp_polylang_update_language', __( 'Polylang\'s languages screen', 'easy-mcp-ai' ) ) )
        );
    }

    private function term_ids( $ids ) {
        $out = array();
        foreach ( (array) $ids as $id ) {
            $out[] = $this->id( 'term', (int) $id );
        }
        $out = array_values( array_unique( $out ) );
        sort( $out );
        return $out;
    }

    private function plan_term_update( array $row ) {
        $before   = self::before( $row );
        $taxonomy = (string) ( $row['object_subtype'] ?? ( $before['taxonomy'] ?? '' ) );
        if ( ! $before || '' === $taxonomy ) {
            return self::refuse( __( 'no previous state was recorded for this term', 'easy-mcp-ai' ) );
        }
        $args         = array( 'term_id' => $this->id( 'term', (int) $row['object_id'] ), 'taxonomy' => $taxonomy );
        $not_restored = array();
        $restore      = array();
        foreach ( self::changed( $row ) as $field ) {
            if ( ! in_array( $field, array( 'name', 'slug', 'description', 'parent' ), true ) ) {
                if ( ! in_array( $field, array( 'count', 'filter', 'term_taxonomy_id' ), true ) ) {
                    /* translators: %s: a tool name, or the words that stand for it */
                    $not_restored[ $field ] = sprintf( __( '%s has no argument for it', 'easy-mcp-ai' ), self::tool_or( 'wp_update_term', __( 'the term update tool', 'easy-mcp-ai' ) ) );
                }
                continue;
            }
            $value = $before[ $field ] ?? null;
            if ( 'parent' !== $field && '' === (string) $value ) {
                $not_restored[ $field ] = __( 'the previous value was empty, and the tool keeps the current value when given an empty string', 'easy-mcp-ai' );
                continue;
            }
            $args[ $field ] = 'parent' === $field ? $this->id( 'term', (int) $value ) : (string) $value;
            $restore[]      = $field;
        }
        if ( ! $restore ) {
            return $not_restored
                ? self::refuse( __( 'nothing in this entry can be written back', 'easy-mcp-ai' ), $not_restored )
                : self::skip( __( 'no recorded field changed', 'easy-mcp-ai' ) );
        }
        return self::restore( array( array( 'tool' => 'wp_update_term', 'arguments' => $args ) ), $not_restored, $restore );
    }

    private function plan_term_delete( array $row ) {
        $before   = self::before( $row );
        $taxonomy = (string) ( $row['object_subtype'] ?? ( $before['taxonomy'] ?? '' ) );
        if ( ! $before || isset( $before['value_unavailable'] ) || '' === $taxonomy || '' === (string) ( $before['name'] ?? '' ) ) {
            return self::refuse( __( 'no pre-delete snapshot was recorded', 'easy-mcp-ai' ) );
        }
        $args = array( 'name' => (string) $before['name'], 'taxonomy' => $taxonomy );
        if ( '' !== (string) ( $before['slug'] ?? '' ) ) {
            $args['slug'] = (string) $before['slug'];
        }
        if ( '' !== (string) ( $before['description'] ?? '' ) ) {
            $args['description'] = (string) $before['description'];
        }
        if ( ! empty( $before['parent'] ) ) {
            $args['parent'] = $this->id( 'term', (int) $before['parent'] );
        }
        $not_restored = array(
            'term_id' => __( 'the recreated term gets a new id; entries after it in this call use the new one', 'easy-mcp-ai' ),
        );
        if ( ! empty( $before['term_group'] ) ) {
            /* translators: %s: a tool name, or the words that stand for it */
            $not_restored['term_group'] = sprintf( __( '%s has no argument for it', 'easy-mcp-ai' ), self::tool_or( 'wp_create_term', __( 'the term create tool', 'easy-mcp-ai' ) ) );
        }

        $calls    = array( array( 'tool' => 'wp_create_term', 'arguments' => $args ) );
        $post_tax = self::taxonomy_is_for_posts( $taxonomy );
        $missing  = 0;
        foreach ( (array) ( $before['object_ids'] ?? array() ) as $object_id ) {
            $object_id = (int) $object_id;
            if ( isset( $this->own_term_rows[ $object_id . ':' . $taxonomy ] ) ) {
                continue;
            }
            if ( ! $post_tax ) {
                /* translators: %s: a tool name, or the words that stand for it */
                $not_restored['object_ids'] = sprintf( __( 'this taxonomy is not for posts; %s cannot re-attach its objects', 'easy-mcp-ai' ), self::tool_or( 'wp_add_post_terms', __( 'the post terms tool', 'easy-mcp-ai' ) ) );
                break;
            }
            $post_id = $this->id( 'post', $object_id );
            if ( \function_exists( '\get_post' ) && ! \get_post( $post_id ) ) {
                ++$missing;
                continue;
            }
            $locked = self::post_lock_refusal( $post_id );
            if ( null !== $locked ) {
                $not_restored[ 'post:' . $object_id ] = $locked;
                continue;
            }
            $calls[] = array(
                'tool'      => 'wp_add_post_terms',
                'arguments' => array( 'post_id' => $post_id, 'taxonomy' => $taxonomy, 'terms' => array( self::NEW_ID ), 'append' => true ),
            );
        }
        if ( $missing ) {
            /* translators: %d: number of posts */
            $not_restored['object_ids'] = sprintf( _n( '%d post that carried the term no longer exists', '%d posts that carried the term no longer exist', $missing, 'easy-mcp-ai' ), $missing );
        }
        if ( ! empty( $before['object_ids_truncated'] ) ) {
            $not_restored['object_ids'] = __( 'the term was on more objects than the log keeps; only the recorded ones are re-attached', 'easy-mcp-ai' );
        }
        return self::restore( $calls, $not_restored, array( '*' ), 'term' );
    }

    private static function taxonomy_is_for_posts( $taxonomy ) {
        if ( ! \function_exists( '\get_taxonomy' ) ) {
            return true;
        }
        $object = \get_taxonomy( $taxonomy );
        if ( ! $object || empty( $object->object_type ) ) {
            return false;
        }
        foreach ( (array) $object->object_type as $type ) {
            if ( \function_exists( '\post_type_exists' ) ? \post_type_exists( $type ) : true ) {
                return true;
            }
        }
        return false;
    }

    private function plan_user_update( array $row ) {
        $before       = self::before( $row );
        $not_restored = array();
        $restore      = array();
        $covered      = false;
        $user         = (int) $row['object_id'];
        $chain        = $this->role_rows[ $user ] ?? null;
        $args         = array( 'user_id' => $user );
        foreach ( self::changed( $row ) as $field ) {
            if ( 'roles' === $field ) {
                if ( null !== $chain && (int) $row['id'] !== $chain['newest'] ) {
                    $covered = true;
                    continue;
                }
                $roles = null !== $chain ? $chain['roles'] : self::roles_of( $before );
                if ( ! $roles ) {
                    /* translators: %s: a tool name, or the words that stand for it */
                    $not_restored['roles'] = sprintf( __( 'the user had no role, and %s cannot remove every role', 'easy-mcp-ai' ), self::tool_or( 'wp_update_user', __( 'the user update tool', 'easy-mcp-ai' ) ) );
                    continue;
                }
                $args['roles'] = $roles;
                $restore[]     = 'roles';
            } elseif ( 'user_email' === $field ) {
                $not_restored['user_email'] = __( 'redacted: the log never keeps an email address', 'easy-mcp-ai' );
            } else {
                /* translators: %s: a tool name, or the words that stand for it */
                $not_restored[ $field ] = sprintf( __( '%s has no argument for it', 'easy-mcp-ai' ), self::tool_or( 'wp_update_user', __( 'the user update tool', 'easy-mcp-ai' ) ) );
            }
        }
        if ( ! $restore ) {
            if ( $covered && ! $not_restored ) {
                /* translators: %d: change-history entry id */
                return self::incidental( sprintf( __( 'a step of this call\'s role change; entry %d puts the roles back', 'easy-mcp-ai' ), $chain['newest'] ) );
            }
            return $not_restored
                ? self::refuse( __( 'nothing in this entry can be written back', 'easy-mcp-ai' ), $not_restored )
                : self::skip( __( 'no recorded field changed', 'easy-mcp-ai' ) );
        }
        return self::restore( array( array( 'tool' => 'wp_update_user', 'arguments' => $args ) ), $not_restored, $restore );
    }

    private static function comment_status( $approved ) {
        $map = array( '1' => 'approve', '0' => 'hold', 'spam' => 'spam' );
        return $map[ (string) $approved ] ?? null;
    }

    private function plan_comment( array $row ) {
        $before = self::before( $row );
        $id     = $this->id( 'comment', (int) $row['object_id'] );
        if ( 'delete' === $row['action'] && 'trash' === ( $row['object_subtype'] ?? '' ) ) {
            return self::restore( array( array( 'tool' => 'wp_untrash_comment', 'arguments' => array( 'comment_id' => $id ) ) ), array(), array( 'comment_approved' ) );
        }
        if ( ! $before || isset( $before['value_unavailable'] ) ) {
            return self::refuse( __( 'no previous state was recorded for this comment', 'easy-mcp-ai' ) );
        }
        if ( 'delete' === $row['action'] ) {
            $content = (string) ( $before['comment_content'] ?? '' );
            $problem = self::value_problem( $row, $content );
            if ( null !== $problem || '' === $content ) {
                return self::refuse( __( 'the comment text cannot be given back', 'easy-mcp-ai' ), array( 'comment_content' => null !== $problem ? $problem : 'value_unavailable' ) );
            }
            $args = array(
                'post'    => $this->id( 'post', (int) ( $before['comment_post_ID'] ?? 0 ) ),
                'content' => $content,
            );
            if ( '' !== (string) ( $before['comment_author'] ?? '' ) ) {
                if ( \function_exists( '\get_option' ) && \get_option( 'require_name_email' ) ) {
                    return self::refuse( __( 'this site requires a name and an email for a new comment (Settings > Discussion), and the change history never keeps the email', 'easy-mcp-ai' ), array( 'author_email' => 'redacted' ) );
                }
                $args['author_name'] = (string) $before['comment_author'];
            }
            $status = self::comment_status( $before['comment_approved'] ?? '' );
            if ( null !== $status ) {
                $args['status'] = $status;
            }
            $not_restored = array(
                'comment_ID' => __( 'the recreated comment gets a new id', 'easy-mcp-ai' ),
                'author_email' => __( 'never recorded', 'easy-mcp-ai' ),
            );
            if ( ! empty( $before['comment_parent'] ) ) {
                /* translators: %s: a tool name, or the words that stand for it */
                $not_restored['comment_parent'] = sprintf( __( '%s cannot set a parent, so the reply is recreated outside its thread', 'easy-mcp-ai' ), self::tool_or( 'wp_create_comment', __( 'the comment create tool', 'easy-mcp-ai' ) ) );
            }
            if ( ! empty( $before['comment_date_gmt'] ) ) {
                /* translators: %s: a tool name, or the words that stand for it */
                $not_restored['comment_date_gmt'] = sprintf( __( '%s cannot set the date', 'easy-mcp-ai' ), self::tool_or( 'wp_create_comment', __( 'the comment create tool', 'easy-mcp-ai' ) ) );
            }
            if ( ! empty( $before['user_id'] ) ) {
                /* translators: %s: a tool name, or the words that stand for it */
                $not_restored['user_id'] = sprintf( __( '%s cannot set the registered author', 'easy-mcp-ai' ), self::tool_or( 'wp_create_comment', __( 'the comment create tool', 'easy-mcp-ai' ) ) );
            }
            return self::restore( array( array( 'tool' => 'wp_create_comment', 'arguments' => $args ) ), $not_restored, array( '*' ), 'comment' );
        }

        $args         = array( 'comment_id' => $id );
        $not_restored = array();
        $restore      = array();
        foreach ( self::changed( $row ) as $field ) {
            if ( 'comment_content' === $field ) {
                $value   = (string) ( $before['comment_content'] ?? '' );
                $problem = self::value_problem( $row, $value );
                if ( null !== $problem || '' === $value ) {
                    $not_restored[ $field ] = null !== $problem ? $problem : __( 'the previous text was empty', 'easy-mcp-ai' );
                    continue;
                }
                $args['content'] = $value;
                $restore[]       = $field;
            } elseif ( 'comment_approved' === $field ) {
                $status = self::comment_status( $before['comment_approved'] ?? '' );
                if ( null === $status ) {
                    /* translators: %s: comment status */
                    $not_restored[ $field ] = sprintf( __( 'the tool cannot set the status "%s"', 'easy-mcp-ai' ), (string) ( $before['comment_approved'] ?? '' ) );
                    continue;
                }
                $args['status'] = $status;
                $restore[]      = $field;
            } else {
                /* translators: %s: a tool name, or the words that stand for it */
                $not_restored[ $field ] = sprintf( __( '%s has no argument for it', 'easy-mcp-ai' ), self::tool_or( 'wp_update_comment', __( 'the comment update tool', 'easy-mcp-ai' ) ) );
            }
        }
        if ( ! $restore ) {
            return $not_restored
                ? self::refuse( __( 'nothing in this entry can be written back', 'easy-mcp-ai' ), $not_restored )
                : self::skip( __( 'no recorded field changed', 'easy-mcp-ai' ) );
        }
        return self::restore( array( array( 'tool' => 'wp_update_comment', 'arguments' => $args ) ), $not_restored, $restore );
    }

    private function plan_option( array $row ) {
        $name = (string) $row['object_id'];
        if ( false !== strpos( (string) ( $row['object_subtype'] ?? '' ), ':' ) ) {
            return self::refuse( __( 'this entry records one part of an option; no tool writes a part', 'easy-mcp-ai' ) );
        }
        if ( 'sticky_posts' === $name ) {
            return $this->plan_sticky( $row );
        }
        if ( null !== $this->front_page && isset( $this->front_page['rows'][ (int) $row['id'] ] ) ) {
            return $this->plan_front_page( $row );
        }
        if ( ! isset( self::SITE_SETTINGS[ $name ] ) ) {
            /* translators: %s: option name */
            return self::refuse( sprintf( __( 'no tool writes the option "%s"; its previous value is in this entry for a person to restore', 'easy-mcp-ai' ), $name ) );
        }
        $before = self::before( $row );
        if ( isset( $before['value_unavailable'] ) || ! array_key_exists( 'value', $before ) ) {
            return self::refuse( __( 'the previous value was not captured', 'easy-mcp-ai' ), array( 'value' => 'value_unavailable' ) );
        }
        $problem = self::value_problem( $row, $before['value'] );
        if ( null !== $problem ) {
            return self::refuse( __( 'the previous value cannot be given back', 'easy-mcp-ai' ), array( 'value' => $problem ) );
        }
        $value = self::setting_value( $name, $before['value'] );
        if ( 'wp_page_for_privacy_policy' === $name ) {
            $target  = $this->id( 'post', $value );
            $pending = $target === $value && isset( $this->recreated_post_types[ $value ] );
            $refusal = \Easy_MCP_AI\Tools\Site\Update_Site_Settings::privacy_page_refusal( $pending ? 0 : $target );
            if ( null !== $refusal ) {
                /* translators: 1: wp_update_site_settings, or the words that stand for it, 2: its refusal */
                return self::refuse( sprintf( __( '%1$s would refuse it: %2$s', 'easy-mcp-ai' ), self::tool_or( 'wp_update_site_settings', __( 'the site settings tool', 'easy-mcp-ai' ) ), $refusal ) );
            }
            $value = $target;
        }
        return self::restore(
            array( array( 'tool' => 'wp_update_site_settings', 'arguments' => array( self::SITE_SETTINGS[ $name ] => $value ) ) ),
            array(),
            array( 'value' )
        );
    }

    private static function is_image_setting_creation( array $row ): bool {
        $name = (string) ( $row['object_id'] ?? '' );
        return 'option' === ( $row['object_type'] ?? '' )
            && in_array( $name, self::IMAGE_SETTINGS, true )
            && $name === (string) ( $row['object_subtype'] ?? $name );
    }

    private static function plan_image_setting_creation( array $row ): array {
        $name = (string) $row['object_id'];
        if ( 'site_logo' === $name ) {
            $theme_logo = (int) ( \get_theme_mods()['custom_logo'] ?? 0 );
            if ( 0 !== $theme_logo ) {
                $reason = \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_update_theme_mod' )
                    /* translators: %d: attachment id */
                    ? __( 'site_logo did not exist before this entry, so WordPress showed the theme\'s own custom_logo then; it names attachment %d now, and writing 0 would hide it. wp_update_theme_mod sets custom_logo', 'easy-mcp-ai' )
                    /* translators: %d: attachment id */
                    : __( 'site_logo did not exist before this entry, so WordPress showed the theme\'s own custom_logo then; it names attachment %d now, and writing 0 would hide it', 'easy-mcp-ai' );
                return self::refuse( sprintf( $reason, $theme_logo ) );
            }
        }
        return self::restore( array( array( 'tool' => 'wp_update_site_settings', 'arguments' => array( $name => 0 ) ) ), array(), array( 'value' ) );
    }

    private function plan_front_page( array $row ): array {
        $kept_off = $this->front_page_ids_kept_off();
        $name     = (string) $row['object_id'];
        if ( isset( $kept_off[ $name ] ) ) {
            return self::refuse( $kept_off[ $name ] );
        }
        $carrier = $this->front_page_carrier();
        if ( (int) $row['id'] !== $carrier ) {
            /* translators: %d: change-history entry id */
            return self::incidental( sprintf( __( 'a step of this call\'s homepage change; entry %d puts the homepage settings back', 'easy-mcp-ai' ), $carrier ) );
        }
        $args = array();
        foreach ( $this->front_page_written() as $option ) {
            $value           = self::setting_value( $option, $this->front_page['before'][ $option ] );
            $args[ $option ] = 'show_on_front' === $option ? $value : $this->id( 'post', $value );
        }
        return self::restore( array( array( 'tool' => 'wp_update_site_settings', 'arguments' => $args ) ), array(), array( 'value' ) );
    }

    private function front_page_written(): array {
        $kept_off = $this->front_page_ids_kept_off();
        return array_values( array_filter( self::FRONT_PAGE_OPTIONS, function ( $option ) use ( $kept_off ) {
            return array_key_exists( $option, $this->front_page['before'] ) && ! isset( $kept_off[ $option ] );
        } ) );
    }

    private function front_page_carrier(): int {
        $written = $this->front_page_written();
        $ids     = array_keys( array_filter( $this->front_page['rows'], function ( $option ) use ( $written ) {
            return in_array( $option, $written, true );
        } ) );
        return max( $ids );
    }

    private function front_page_ids_kept_off(): array {
        $before = $this->front_page['before'];
        if ( ! array_key_exists( 'show_on_front', $before ) || 'page' === (string) $before['show_on_front'] ) {
            return array();
        }
        $kept_off = array();
        foreach ( self::PAGE_OPTIONS as $option ) {
            if ( array_key_exists( $option, $before ) && 0 !== (int) $before[ $option ] ) {
                /* translators: %s: a tool name, or the words that stand for it */
                $kept_off[ $option ] = sprintf( __( 'a page ID the site kept while its homepage showed the latest posts; it had no effect there, and %s refuses one sent with show_on_front "posts"', 'easy-mcp-ai' ), self::tool_or( 'wp_update_site_settings', __( 'the site settings tool', 'easy-mcp-ai' ) ) );
            }
        }
        return $kept_off;
    }

    private static function setting_value( string $name, $value ) {
        return in_array( self::SITE_SETTINGS[ $name ], self::INTEGER_SETTINGS, true ) ? (int) $value : (string) $value;
    }

    private function plan_sticky( array $row ) {
        $before = self::before( $row );
        if ( isset( $before['value_unavailable'] ) || ! array_key_exists( 'value', $before ) ) {
            return self::refuse( __( 'the previous value was not captured', 'easy-mcp-ai' ), array( 'value' => 'value_unavailable' ) );
        }
        $was = self::post_ids( $before['value'] );
        $now = 'delete' === (string) $row['action'] ? array() : self::post_ids( self::after( $row )['value'] ?? array() );

        $changes = array();
        foreach ( array_diff( $was, $now ) as $id ) {
            $changes[ $id ] = true;
        }
        foreach ( array_diff( $now, $was ) as $id ) {
            $changes[ $id ] = false;
        }
        ksort( $changes );

        $calls        = array();
        $not_restored = array();
        $covered      = false;
        foreach ( $changes as $old_id => $sticky ) {
            if ( isset( $this->deleted_in_call[ $old_id ] ) ) {
                $covered = true;
                continue;
            }
            $post_id = $this->id( 'post', $old_id );
            if ( \function_exists( '\get_post' ) && ! \get_post( $post_id ) ) {
                $not_restored[ 'post:' . $old_id ] = __( 'the post no longer exists', 'easy-mcp-ai' );
                continue;
            }
            $locked = self::post_lock_refusal( $post_id );
            if ( null !== $locked ) {
                return self::refuse( $locked );
            }
            $calls[] = array( 'tool' => 'wp_update_post', 'arguments' => array( 'post_id' => $post_id, 'sticky' => $sticky ) );
        }
        if ( ! $calls ) {
            if ( $not_restored ) {
                return self::refuse( __( 'no post it names exists any more', 'easy-mcp-ai' ), $not_restored );
            }
            return self::skip(
                $covered
                    ? __( 'the post is recreated by this same call, with its sticky flag', 'easy-mcp-ai' )
                    : __( 'no post was stuck or unstuck', 'easy-mcp-ai' )
            );
        }
        return self::restore( $calls, $not_restored, array( 'value' ) );
    }

    private static function post_ids( $value ) {
        $ids = array();
        foreach ( (array) $value as $id ) {
            if ( is_scalar( $id ) && (int) $id > 0 ) {
                $ids[] = (int) $id;
            }
        }
        $ids = array_values( array_unique( $ids ) );
        sort( $ids );
        return $ids;
    }

    private static function timestamps_only( array $row ) {
        foreach ( array( self::before( $row ), self::after( $row ) ) as $side ) {
            if ( array_key_exists( 'value', $side ) && null !== $side['value'] && ! ( is_scalar( $side['value'] ) && ctype_digit( (string) $side['value'] ) ) ) {
                return false;
            }
        }
        return true;
    }

    private static function incidental_reason( array $row ) {
        $type = (string) ( $row['object_type'] ?? '' );
        $id   = (string) ( $row['object_id'] ?? '' );
        if ( 'meta' === $type ) {
            $key = explode( ':', $id, 2 )[1] ?? '';
            if ( '_pingme' === $key || '_encloseme' === $key ) {
                return __( 'WordPress\'s queue of pings and enclosures to send; it fills it again when the post is published', 'easy-mcp-ai' );
            }
            if ( '_wp_desired_post_slug' === $key || 0 === strpos( $key, '_wp_trash_meta_' ) ) {
                return __( 'WordPress\'s own record of a trash, not content of the post', 'easy-mcp-ai' );
            }
            if ( in_array( $key, \Easy_MCP_AI\Tools\SEO\Yoast_Update_Post_Seo::IMAGE_IDS, true ) ) {
                /* translators: %s: a tool name, or the words that stand for it */
                return sprintf( __( 'Yoast\'s attachment id for a social image, which %s sets from the image URL each time it writes one; applying the URL\'s entry sets it again, and an id repaired on its own is not put back', 'easy-mcp-ai' ), self::tool_or( 'wp_yoast_update_post_seo', __( 'Yoast\'s SEO tool', 'easy-mcp-ai' ) ) );
            }
            if ( in_array( $key, array_column( \Easy_MCP_AI\Tools\SEO\Rankmath_Update_Post_Seo::SOCIAL_IMAGES, 'id' ), true ) ) {
                return __( 'Rank Math\'s attachment id for a social image, which is set from the image URL each time the URL is written; applying the URL\'s entry sets it again', 'easy-mcp-ai' );
            }
            return null;
        }
        if ( 'user_meta' === $type && 'last_update' === ( explode( ':', $id, 2 )[1] ?? '' )
            && \function_exists( '\wc_set_user_last_update_time' ) && self::timestamps_only( $row ) ) {
            return __( 'WooCommerce\'s record of when the customer last changed; it stamps it again on the next profile update', 'easy-mcp-ai' );
        }
        if ( 'option' === $type && '_children' === substr( $id, -9 ) ) {
            $taxonomy = substr( $id, 0, -9 );
            if ( '' !== $taxonomy && \function_exists( '\is_taxonomy_hierarchical' ) && \is_taxonomy_hierarchical( $taxonomy ) ) {
                /* translators: %s: taxonomy name */
                return sprintf( __( 'WordPress\'s cache of the %s hierarchy; it rebuilds it itself', 'easy-mcp-ai' ), $taxonomy );
            }
        }
        return null;
    }

    public function drift( array $row, array $plan, $can_view_all ) {
        $type   = (string) $row['object_type'];
        $action = (string) $row['action'];
        $after  = self::after( $row );
        $fields = (array) ( $plan['restore_fields'] ?? array() );

        switch ( $type ) {
            case 'post':
                if ( 'delete' === $action ) {
                    return self::moved_if( \function_exists( '\get_post' ) && \get_post( (int) $row['object_id'] ) ? array( '*' ) : array() );
                }
                $id   = $this->id( 'post', (int) $row['object_id'] );
                $live = Live_State::read( 'post', $id, $can_view_all, $row['object_subtype'] ?? null );
                if ( null === $live ) {
                    return self::unreadable();
                }
                if ( array() === $live ) {
                    return self::moved_if( array( '*' ) );
                }
                $moved = self::compare( $fields, $after, $live );
                if ( in_array( 'post_content', $fields, true ) ) {
                    $expected = $this->body_after( $row, $after );
                    $same     = null === $expected ? null : Live_State::body_matches( $id, $expected, $can_view_all );
                    if ( null === $same ) {
                        return self::unreadable();
                    }
                    if ( ! $same ) {
                        $moved[] = 'post_content';
                    }
                }
                return self::moved_if( $moved );

            case 'meta':
            case 'term_meta':
            case 'user_meta':
                $parts = explode( ':', (string) $row['object_id'], 2 );
                $kind  = 'term_meta' === $type ? 'term' : ( 'user_meta' === $type ? null : 'post' );
                $id    = null === $kind ? (int) $parts[0] : $this->id( $kind, (int) $parts[0] );
                $same  = Live_State::meta_matches( $type, $id . ':' . ( $parts[1] ?? '' ), $after['value'] ?? null, 'delete' === $action, $can_view_all );
                return null === $same ? self::unreadable() : self::moved_if( $same ? array() : array( 'value' ) );

            case 'object_terms':
                $parts = explode( ':', (string) $row['object_id'], 2 );
                $live  = Live_State::read( 'object_terms', $this->id( 'post', (int) $parts[0] ) . ':' . ( $parts[1] ?? '' ), $can_view_all );
                if ( null === $live ) {
                    return self::unreadable();
                }
                return self::moved_if( $this->term_ids( $after['term_ids'] ?? array() ) === ( $live['term_ids'] ?? null ) ? array() : array( 'term_ids' ) );

            case 'term':
                $taxonomy = (string) ( $row['object_subtype'] ?? '' );
                if ( 'delete' === $action ) {
                    $moved = array();
                    $term  = \function_exists( '\get_term' ) ? \get_term( (int) $row['object_id'], $taxonomy ) : null;
                    if ( is_object( $term ) && ! ( $term instanceof \WP_Error ) ) {
                        $moved[] = '*';
                    }
                    $slug = (string) ( self::before( $row )['slug'] ?? '' );
                    if ( '' !== $slug && \function_exists( '\term_exists' ) && \term_exists( $slug, $taxonomy ) ) {
                        $moved[] = 'slug';
                    }
                    return self::moved_if( $moved );
                }
                $live = Live_State::read( 'term', $this->id( 'term', (int) $row['object_id'] ), $can_view_all, $taxonomy );
                if ( null === $live ) {
                    return self::unreadable();
                }
                return self::moved_if( array() === $live ? array( '*' ) : self::compare( $fields, $after, $live ) );

            case 'user':
                $live = Live_State::read( 'user', (int) $row['object_id'], $can_view_all );
                if ( null === $live ) {
                    return self::unreadable();
                }
                if ( array() === $live ) {
                    return self::moved_if( array( '*' ) );
                }
                $a = (array) ( $after['roles'] ?? array() );
                $b = (array) ( $live['roles'] ?? array() );
                sort( $a );
                sort( $b );
                return self::moved_if( $a === array_values( $b ) ? array() : array( 'roles' ) );

            case 'comment':
                if ( 'delete' === $action && 'trash' !== ( $row['object_subtype'] ?? '' ) ) {
                    return self::moved_if( \function_exists( '\get_comment' ) && \get_comment( (int) $row['object_id'] ) ? array( '*' ) : array() );
                }
                $live = Live_State::read( 'comment', $this->id( 'comment', (int) $row['object_id'] ), $can_view_all );
                if ( null === $live ) {
                    return self::unreadable();
                }
                if ( array() === $live ) {
                    return self::moved_if( array( '*' ) );
                }
                if ( 'delete' === $action ) {
                    return self::moved_if( 'trash' === ( $live['comment_approved'] ?? null ) ? array() : array( 'comment_approved' ) );
                }
                return self::moved_if( self::compare( $fields, $after, $live ) );

            case 'option':
                if ( 'sticky_posts' === (string) $row['object_id'] ) {
                    $moved = array();
                    foreach ( (array) ( $plan['calls'] ?? array() ) as $call ) {
                        $post_id = (int) ( $call['arguments']['post_id'] ?? 0 );
                        $same    = Live_State::sticky_matches( $post_id, empty( $call['arguments']['sticky'] ), $can_view_all );
                        if ( null === $same ) {
                            return self::unreadable();
                        }
                        if ( ! $same ) {
                            $moved[] = 'post:' . $post_id;
                        }
                    }
                    return self::moved_if( $moved );
                }
                if ( null !== $this->front_page && (int) $row['id'] === $this->front_page_carrier() ) {
                    $moved = array();
                    foreach ( $this->front_page_written() as $name ) {
                        $value = $this->front_page['after'][ $name ];
                        $live  = Live_State::read( 'option', (string) $name, $can_view_all );
                        if ( null === $live ) {
                            return self::unreadable();
                        }
                        if ( ! Live_State::same_value( $value, $live['value'] ?? null ) ) {
                            $moved[] = (string) $name;
                        }
                    }
                    return self::moved_if( $moved );
                }
                $live = Live_State::read( 'option', (string) $row['object_id'], $can_view_all, $row['object_subtype'] ?? null );
                if ( null === $live ) {
                    return self::unreadable();
                }
                if ( 'delete' === $action ) {
                    return self::moved_if( false === ( $live['value'] ?? false ) ? array() : array( 'value' ) );
                }
                return self::moved_if( Live_State::same_value( $after['value'] ?? null, $live['value'] ?? null ) ? array() : array( 'value' ) );
        }
        return self::unreadable();
    }

    private function body_after( array $row, array $after ) {
        if ( array_key_exists( 'post_content', $after ) ) {
            return (string) $after['post_content'];
        }
        $revision_id = (int) ( $row['revision_id'] ?? 0 );
        if ( $revision_id <= 0 || ! \function_exists( '\wp_get_post_revision' ) ) {
            return null;
        }
        $revision = \wp_get_post_revision( $revision_id );
        return $revision ? (string) ( $revision->post_content ?? '' ) : null;
    }

    private static function compare( array $fields, array $after, array $live ) {
        $moved = array();
        foreach ( $fields as $field ) {
            if ( 'post_content' === $field || ! array_key_exists( $field, $after ) || ! array_key_exists( $field, $live ) ) {
                continue;
            }
            if ( ! Live_State::same_value( $after[ $field ], $live[ $field ] ) ) {
                $moved[] = $field;
            }
        }
        return $moved;
    }

    public static function value_problem( array $row, $value ) {
        if ( '[REDACTED]' === $value || ( is_string( $value ) && null !== \Easy_MCP_AI\Nested_Secrets::placeholder_path( array( $value ) ) ) ) {
            return 'redacted';
        }
        if ( is_array( $value ) ) {
            foreach ( $value as $inner ) {
                $problem = self::value_problem( $row, $inner );
                if ( null !== $problem ) {
                    return $problem;
                }
            }
            return null;
        }
        $max = \class_exists( '\Easy_MCP_AI\History\Change_Redactor' ) ? Change_Redactor::MAX_BYTES : 262144;
        if ( ! empty( $row['truncated'] ) && is_string( $value ) && strlen( $value ) === $max ) {
            return 'truncated';
        }
        return null;
    }

    private static function delete_tool_for( array $row ) {
        switch ( (string) ( $row['object_type'] ?? '' ) ) {
            case 'post':
                $by_type = array( 'post' => 'wp_delete_post', 'page' => 'wp_delete_page', 'attachment' => 'wp_delete_media', Tablepress_Store::POST_TYPE => 'wp_tablepress_delete_table' );
                return $by_type[ (string) ( $row['object_subtype'] ?? '' ) ] ?? 'wp_delete_cpt_item';
            case 'term':
                $taxonomy = (string) ( $row['object_subtype'] ?? ( $row['after_value']['taxonomy'] ?? '' ) );
                return Translation_Taxonomies::owns( $taxonomy ) ? null : 'wp_delete_term';
            case 'comment':
                return 'wp_delete_comment';
            case 'user':
                return 'wp_delete_user';
            case 'meta':
                return 'wp_delete_post_meta';
            case 'term_meta':
                return 'wp_delete_term_meta';
            case 'user_meta':
                return 'wp_delete_user_meta';
        }
        return null;
    }

    private static function before( array $row ) {
        return is_array( $row['before_value'] ?? null ) ? $row['before_value'] : array();
    }

    private static function after( array $row ) {
        return is_array( $row['after_value'] ?? null ) ? $row['after_value'] : array();
    }

    private static function changed( array $row ) {
        return array_values( array_map( 'strval', is_array( $row['changed_fields'] ?? null ) ? $row['changed_fields'] : array() ) );
    }

    private static function restore( array $calls, array $not_restored, array $restore_fields, $new_id_kind = null ) {
        return array(
            'status'         => 'restore',
            'reason'         => '',
            'calls'          => $calls,
            'not_restored'   => $not_restored,
            'restore_fields' => $restore_fields,
            'new_id_kind'    => $new_id_kind,
        );
    }

    private static function skip( $reason ) {
        return array( 'status' => 'skip', 'reason' => $reason, 'calls' => array(), 'not_restored' => array(), 'restore_fields' => array(), 'new_id_kind' => null );
    }

    private static function incidental( $reason ) {
        return array( 'status' => 'incidental', 'reason' => $reason, 'calls' => array(), 'not_restored' => array(), 'restore_fields' => array(), 'new_id_kind' => null );
    }

    private static function is_role_key( $key ) {
        global $wpdb;
        $prefixes = array( 'wp_' );
        if ( isset( $wpdb ) && ! empty( $wpdb->base_prefix ) ) {
            $prefixes[] = $wpdb->base_prefix;
        }
        foreach ( array_unique( $prefixes ) as $prefix ) {
            if ( preg_match( '/^' . preg_quote( $prefix, '/' ) . '(\d+_)?(capabilities|user_level)$/', $key ) ) {
                return true;
            }
        }
        return false;
    }

    private static function refuse( $reason, array $not_restored = array() ) {
        return array( 'status' => 'refuse', 'reason' => $reason, 'calls' => array(), 'not_restored' => $not_restored, 'restore_fields' => array(), 'new_id_kind' => null );
    }

    private static function unreadable() {
        return array( 'readable' => false, 'moved' => array() );
    }

    private static function moved_if( array $moved ) {
        return array( 'readable' => true, 'moved' => array_values( array_unique( $moved ) ) );
    }
}
