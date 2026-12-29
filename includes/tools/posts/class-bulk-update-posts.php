<?php
namespace Easy_MCP_AI\Tools\Posts;

use Easy_MCP_AI\Approvals\Approval_Gate;
use Easy_MCP_AI\Approvals\Preview_Values;
use Easy_MCP_AI\Cache\Cache_Purger;
use Easy_MCP_AI\Cli_Router\Adapters\Post_Adapter;
use Easy_MCP_AI\Cli_Router\Batch;
use Easy_MCP_AI\Cli_Router\Context;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Server;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Content_Hash;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Bulk_Update_Posts extends Base_Tool {

    const MAX_POSTS = 100;

    const LISTED_MAX = 10;

    const REST_LINE = 100;

    const TOOLS = array(
        'post' => array( 'wp_update_post', 'post_id' ),
        'page' => array( 'wp_update_page', 'page_id' ),
        'cpt'  => array( 'wp_update_cpt_item', 'item_id' ),
    );

    const TIME_BUDGET = 45;

    const SAVED = array( 'clean_post_cache', 'added_post_meta', 'updated_post_meta', 'deleted_post_meta', 'added_term_relationship', 'deleted_term_relationships', 'created_term', 'post_stuck', 'post_unstuck' );

    const FIELDS = array(
        'title'          => array( 'type' => 'string' ),
        'content'        => array( 'type' => 'string' ),
        'status'         => array(
            'type'        => 'string',
            'description' => 'publish, draft, pending, private, future, or a custom status of this site; not trash.',
        ),
        'excerpt'        => array( 'type' => 'string' ),
        'slug'           => array( 'type' => 'string' ),
        'date'           => array(
            'type'        => 'string',
            'description' => 'ISO 8601, site time. Send date or date_gmt, not both.',
        ),
        'date_gmt'       => array( 'type' => 'string' ),
        'author'         => array(
            'type'        => 'integer',
            'description' => 'User ID.',
        ),
        'featured_media' => array(
            'type'        => 'integer',
            'description' => 'Image ID; 0 removes it.',
        ),
        'template'       => array( 'type' => 'string' ),
        'comment_status' => array(
            'type' => 'string',
            'enum' => array( 'open', 'closed' ),
        ),
        'ping_status'    => array(
            'type' => 'string',
            'enum' => array( 'open', 'closed' ),
        ),
        'password'       => array(
            'type'        => 'string',
            'description' => 'An empty string removes it.',
        ),
        'categories'     => array(
            'type'        => 'array',
            'items'       => array( 'type' => 'integer' ),
            'description' => 'Posts only. Category IDs; replaces the current ones.',
        ),
        'tags'           => array(
            'type'        => 'array',
            'items'       => array( 'type' => 'integer' ),
            'description' => 'Posts only. Tag IDs; replaces the current ones.',
        ),
        'tag_names'      => array(
            'type'        => 'array',
            'items'       => array( 'type' => 'string' ),
            'description' => 'Posts only. Tag names; with tags they replace the current ones, and a missing tag is created.',
        ),
        'tax_input'      => array(
            'type'        => 'object',
            'description' => 'Taxonomy slug => list of term IDs, replacing that taxonomy\'s terms.',
        ),
        'format'         => array(
            'type'        => 'string',
            'description' => 'Posts only. standard, aside, chat, gallery, link, image, quote, status, video or audio.',
        ),
        'sticky'         => array(
            'type'        => 'boolean',
            'description' => 'Posts only.',
        ),
        'parent'         => array(
            'type'        => 'integer',
            'description' => 'Pages and hierarchical types only. The parent\'s ID.',
        ),
        'menu_order'     => array(
            'type'        => 'integer',
            'description' => 'Pages and custom types only.',
        ),
        'meta'           => array(
            'type'        => 'object',
            'description' => 'Meta key => value; only keys registered for the REST API are saved, the others are named in meta_ignored.',
        ),
        'clear'          => array(
            'type'        => 'array',
            'items'       => array(
                'type' => 'string',
                'enum' => array( 'title', 'content', 'excerpt' ),
            ),
            'description' => 'Text fields to empty. An empty string sent for one of them is refused.',
        ),
        'resave'         => array(
            'type'        => 'boolean',
            'description' => 'true saves the post itself too when only meta, terms, the featured image, sticky, template or format change.',
        ),
    );

    const COLUMNS = array(
        'title'          => 'post_title',
        'content'        => 'post_content',
        'status'         => 'post_status',
        'excerpt'        => 'post_excerpt',
        'slug'           => 'post_name',
        'date'           => 'post_date',
        'date_gmt'       => 'post_date_gmt',
        'author'         => 'post_author',
        'parent'         => 'post_parent',
        'menu_order'     => 'menu_order',
        'comment_status' => 'comment_status',
        'ping_status'    => 'ping_status',
    );

    public function get_name() {
        return 'wp_bulk_update_posts';
    }

    public function get_description() {
        return 'Updates up to 100 WordPress posts, pages or custom post type items in one call; the types can be mixed. Send exactly one of two forms. The same change to each: `post_ids` (array of IDs) with `fields` (object), e.g. {"post_ids":[12,14],"fields":{"status":"draft"}}. A different change to each: `updates` (array of objects, each a `post_id` and its fields), e.g. {"updates":[{"post_id":12,"title":"A"},{"post_id":14,"title":"B","slug":"b"}]}. The fields mean what they mean in the single update tools: only the fields sent change, and `categories`, `tags` and `tax_input` lists replace the current terms. The whole call is checked first: an unknown field, an ID named twice, an item without a field, more than 100 posts or status "trash" refuses it before anything is changed. Then each post is updated on its own, under the same permission checks as a single update, and one that fails does not stop the rest. Not for media files, or for a product\'s price or stock. Returns { requested, updated, failed, not_run, results }: `results` has one entry per post with `result` "updated" (with what the single tool returns, and `audit_id`, the ID of that update in the audit log), "failed" (with `error`) or "not_run" (the call ran out of time or reached a rate limit; send those posts again). When nothing was changed the call is an error that lists the reasons.';
    }

    public function get_category() {
        return 'posts';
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

    public function is_composite( array $arguments = array() ) {
        return true;
    }

    public function previews_as_caller(): bool {
        return true;
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'post_ids' => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'integer' ),
                    'minItems'    => 1,
                    'maxItems'    => self::MAX_POSTS,
                    'description' => 'IDs of the posts, pages or items that all get the change in `fields` (1–100, each once).',
                ),
                'fields'   => array(
                    'type'        => 'object',
                    'properties'  => self::FIELDS,
                    'description' => 'The change made to every post in `post_ids`. At least one field.',
                ),
                'updates'  => array(
                    'type'        => 'array',
                    'items'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'post_id'              => array( 'type' => 'integer' ),
                            Content_Hash::EXPECTED => array(
                                'type'        => 'string',
                                'description' => 'Update this post only while its content still has this SHA-256.',
                            ),
                        ) + self::FIELDS,
                        'required'   => array( 'post_id' ),
                    ),
                    'minItems'    => 1,
                    'maxItems'    => self::MAX_POSTS,
                    'description' => 'One object per post (1–100, each post once): its `post_id` and the fields to change on it. Use this instead of `post_ids` and `fields` when the values differ.',
                ),
            ),
            'required'   => array(),
        );
    }

    public function precheck( array $arguments ): void {
        $reasons = array();
        foreach ( $this->items( $arguments ) as $item ) {
            $blocked = self::blocked( $item['id'] );
            if ( '' === $blocked ) {
                return;
            }
            $reasons[] = sprintf( 'post %1$d: %2$s', $item['id'], $blocked );
        }
        throw new Detailed_Tool_Error( 'None of these posts can be updated through this connection, so nothing was sent for approval. Nothing was changed.', implode( '; ', $reasons ) . '.' );
    }

    public function describe( array $arguments ) {
        try {
            return $this->preview( $arguments )['summary'];
        } catch ( \InvalidArgumentException $e ) {
            return self::generic_description( $this, $arguments );
        }
    }

    public function approval_details( array $arguments ): ?array {
        try {
            return $this->preview( $arguments )['details'];
        } catch ( \InvalidArgumentException $e ) {
            return null;
        }
    }

    public function execute( array $arguments ) {
        $items    = $this->items( $arguments );
        $deadline = Cache_Purger::deadline( self::TIME_BUDGET, 0.0 );
        $counts   = array(
            'updated' => 0,
            'failed'  => 0,
            'not_run' => 0,
        );
        $results  = array();
        $stopped  = '';
        foreach ( $items as $item ) {
            if ( '' === $stopped && microtime( true ) >= $deadline ) {
                $stopped = 'The call ran out of time.';
            }
            $entry = '' === $stopped ? self::update( $item ) : array( 'result' => 'not_run' );
            if ( isset( $entry['error'] ) && Batch::is_rate_limited( $entry ) ) {
                $stopped = $entry['error'];
                $entry   = array( 'result' => 'not_run' );
            }
            ++$counts[ $entry['result'] ];
            $results[] = array( 'id' => $item['id'] ) + $entry;
        }
        if ( 0 === $counts['updated'] && array() === array_column( $results, 'partly_changed' ) ) {
            throw new Detailed_Tool_Error( 'No post was updated. The reasons are below.', self::reasons( $results, $stopped ) );
        }
        $reply = array( 'requested' => count( $items ) ) + $counts;
        if ( '' !== $stopped ) {
            $reply['stopped'] = $stopped . ' Send the posts marked not_run again.';
        }
        return $reply + array( 'results' => $results );
    }

    private static function update( array $item ): array {
        $route = self::route( \get_post( $item['id'] ) ) ?? array( 'wp_update_post', array( 'post_id' => $item['id'] ) );
        $call  = $route[1] + $item['fields'];
        $saved = self::saves();
        $out = Server::call_as_current_caller( $route[0], $call, 'skip', false );
        if ( null === $out ) {
            throw new \RuntimeException( 'wp_bulk_update_posts runs only inside an MCP tools/call.' );
        }
        $error = Context::error_of( $out['response'] );
        if ( null === $error ) {
            $reply = Context::payload_of( $out['response'] );
            unset( $reply['id'], $reply['link'], $reply['modified'] );
            if ( ! isset( $call['content'] ) ) {
                unset( $reply['content_sha256'], $reply['content_bytes'] );
            }
            return array( 'result' => 'updated' ) + $reply + self::audit_id( $out );
        }
        $entry = array(
            'result' => 'failed',
            'error'  => $error,
        );
        $details = Context::details_of( $out['response'] );
        if ( null !== $details ) {
            $entry['details'] = $details;
        }
        if ( ( $out['rows_written'] ?? 0 ) > 0 || ! empty( $out['stopped'] ) || self::saves() > $saved ) {
            $entry['partly_changed'] = true;
        }
        return $entry + self::audit_id( $out );
    }

    private static function saves(): int {
        return (int) array_sum( array_map( 'did_action', self::SAVED ) );
    }

    private static function audit_id( array $out ): array {
        return empty( $out['audit_id'] ) ? array() : array( 'audit_id' => (int) $out['audit_id'] );
    }

    private static function reasons( array $results, string $stopped ): string {
        $ids = array();
        foreach ( $results as $entry ) {
            $reason           = isset( $entry['error'] ) ? rtrim( $entry['error'] . ' ' . ( $entry['details'] ?? '' ) ) : 'not run: ' . $stopped;
            $ids[ $reason ][] = $entry['id'];
        }
        $text = '';
        $left = count( $results );
        foreach ( $ids as $reason => $posts ) {
            $line = sprintf( "%1\$s %2\$s: %3\$s\n", 1 === count( $posts ) ? 'Post' : 'Posts', implode( ', ', $posts ), $reason );
            if ( '' !== $text && strlen( $text . $line ) > Detailed_Tool_Error::MAX_DETAILS - self::REST_LINE ) {
                break;
            }
            $text .= $line;
            $left -= count( $posts );
        }
        return $text . ( $left > 0 ? sprintf( '%d more failed for other reasons. Send fewer posts to read them.', $left ) : '' );
    }

    private static function route( ?object $post ): ?array {
        if ( null === $post ) {
            return null;
        }
        $target = Post_Adapter::write_target( (string) $post->post_type, 'wp_bulk_update_posts' );
        if ( ! is_array( $target ) ) {
            return null;
        }
        list( $tool, $id_argument ) = self::TOOLS[ $target[0] ];
        $named                      = array( $id_argument => (int) $post->ID );
        return array( $tool, 'cpt' === $target[0] ? array( 'rest_base' => $target[1] ) + $named : $named );
    }

    private static function blocked( int $id ): string {
        $post = \get_post( $id );
        if ( ! is_object( $post ) || ! \current_user_can( 'edit_post', $id ) ) {
            return __( 'not found, or this account may not edit it', 'easy-mcp-ai' );
        }
        $route = self::route( $post );
        if ( null === $route ) {
            return __( 'this tool does not update items of its type', 'easy-mcp-ai' );
        }
        return false === Server::current_call_may_use( $route[0] ) ? __( 'this connection cannot use the tool that updates items of its type', 'easy-mcp-ai' ) : '';
    }

    private function preview( array $arguments ): array {
        $items  = $this->items( $arguments );
        $shared = isset( $arguments['fields'] );
        $before = array();
        $after  = array();
        $long   = array();
        $stored = array();
        foreach ( $items as $item ) {
            $blocked = self::blocked( $item['id'] );
            if ( '' !== $blocked ) {
                /* translators: 1: post ID, 2: the reason */
                $line     = sprintf( __( '%1$d will not be updated: %2$s', 'easy-mcp-ai' ), $item['id'], $blocked );
                $before[] = $line;
                $after[]  = $line;
                continue;
            }
            $post = \get_post( $item['id'] );
            $name = $item['id'] . ' "' . implode( '', Preview_Values::mask( array( self::one_line( (string) $post->post_title ) ) ) ) . '"';
            $sent = Preview_Values::mask( $item['fields'] );
            $now  = self::current_values( $post, $sent );

            $stored[ $item['id'] ] = $now;
            foreach ( array_filter( $sent, array( self::class, 'needs_own_detail' ) ) as $field => $value ) {
                $label = $shared ? $field : $name . ': ' . $field;
                $long[ $label ] = array(
                    'label' => $label,
                    'after' => Preview_Values::full( $value ),
                ) + ( $shared || ! isset( $now[ $field ] ) ? array() : Preview_Values::before( $now[ $field ] ) );
            }
            $before[] = $name . ': ' . self::values_line( $sent, Preview_Values::mask( $now ), true );
            $after[]  = $name . ': ' . self::values_line( $sent, $sent, false );
        }
        $count = count( $items );
        /* translators: 1: number of posts, 2: each post with its new values */
        $listed = sprintf( _n( 'Update %1$d post: %2$s.', 'Update %1$d posts: %2$s.', $count, 'easy-mcp-ai' ), $count, implode( '; ', $after ) );
        if ( $count <= self::LISTED_MAX && array() === $long && null === Approval_Gate::preview_overflow( $listed ) ) {
            return array(
                'summary' => $listed,
                'details' => array(),
            );
        }
        $names = array();
        foreach ( $items as $item ) {
            $names += $item['fields'];
        }
        $list = array(
            'label'         => __( 'Posts', 'easy-mcp-ai' ),
            'after'         => implode( "\n", $after ),
            'before_hidden' => Preview_Values::hidden_hash( $stored ),
        );
        if ( $before !== $after ) {
            $list['before'] = implode( "\n", $before );
        }
        return array(
            /* translators: 1: number of posts, 2: field names */
            'summary' => sprintf( _n( 'Update %1$d post (%2$s).', 'Update %1$d posts (%2$s).', $count, 'easy-mcp-ai' ), $count, implode( ', ', array_keys( $names ) ) ),
            'details' => array_merge( array( $list ), array_values( $long ) ),
        );
    }

    private static function current_values( object $post, array $sent ): array {
        $now = array();
        foreach ( array_intersect_key( self::COLUMNS, $sent ) as $field => $column ) {
            $now[ $field ] = $post->$column;
        }
        return $now;
    }

    private static function values_line( array $sent, array $values, bool $now ): string {
        $parts = array();
        foreach ( array_keys( $sent ) as $field ) {
            if ( $now && ! array_key_exists( $field, $values ) ) {
                /* translators: %s: field name */
                $parts[] = sprintf( __( '%s (current value not shown)', 'easy-mcp-ai' ), $field );
                continue;
            }
            $parts[] = self::needs_own_detail( $values[ $field ] ) ? $field . ' ' . Preview_Values::size( $values[ $field ] ) : Preview_Values::named( $field, $values[ $field ] );
        }
        return implode( ', ', $parts );
    }

    private static function needs_own_detail( $value ): bool {
        return Preview_Values::is_long( $value ) || ( is_string( $value ) && false !== strpbrk( $value, "\r\n" ) );
    }

    private static function one_line( string $text ): string {
        return trim( (string) preg_replace( '/\s+/', ' ', \wp_strip_all_tags( $text ) ) );
    }

    private function items( array $arguments ): array {
        $sent = array_filter(
            array_intersect_key( $arguments, array_flip( array( 'post_ids', 'fields', 'updates' ) ) ),
            static function ( $value ): bool {
                return null !== $value;
            }
        );
        $keys = array_keys( $sent );
        sort( $keys );
        if ( array( 'updates' ) !== $keys && array( 'fields', 'post_ids' ) !== $keys ) {
            throw new \InvalidArgumentException( 'Send either post_ids with fields (the same change to each post) or updates alone (a change per post). Nothing was changed.' );
        }
        $items = array();
        if ( isset( $sent['updates'] ) ) {
            foreach ( $this->listed( $sent['updates'], 'updates' ) as $index => $update ) {
                $label  = 'updates[' . $index . ']';
                $update = $this->parse_json_param( $update, $label );
                $id     = $this->parse_required_id( $update['post_id'] ?? null, $label . '.post_id' );
                unset( $update['post_id'] );
                $items[] = array(
                    'id'     => $id,
                    'fields' => self::checked_fields( $update, $label, true ),
                );
            }
        } else {
            $fields = self::checked_fields( $this->parse_json_param( $sent['fields'], 'fields' ), 'fields', false );
            foreach ( $this->listed( $sent['post_ids'], 'post_ids' ) as $index => $id ) {
                $items[] = array(
                    'id'     => $this->parse_required_id( $id, 'post_ids[' . $index . ']' ),
                    'fields' => $fields,
                );
            }
        }
        $twice = array_filter(
            array_count_values( array_column( $items, 'id' ) ),
            static function ( int $times ): bool {
                return $times > 1;
            }
        );
        if ( array() !== $twice ) {
            throw new \InvalidArgumentException( sprintf( 'Name each post once: %s is listed more than once. Nothing was changed.', array_key_first( $twice ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $items;
    }

    private function listed( $value, string $name ): array {
        $list = array_values( $this->parse_json_param( $value, $name ) );
        if ( array() === $list || count( $list ) > self::MAX_POSTS ) {
            throw new \InvalidArgumentException( sprintf( '%1$s must name 1 to %2$d posts; it names %3$d. Nothing was changed.', $name, self::MAX_POSTS, count( $list ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $list;
    }

    private static function checked_fields( array $fields, string $label, bool $one_post ): array {
        $fields = array_filter(
            $fields,
            static function ( $value ): bool {
                return null !== $value;
            }
        );
        $known   = self::FIELDS + ( $one_post ? array( Content_Hash::EXPECTED => true ) : array() );
        $unknown = array_diff_key( $fields, $known );
        if ( array() !== $unknown ) {
            throw new Detailed_Tool_Error( sprintf( 'Unknown field in %1$s: %2$s. Nothing was changed.', $label, array_key_first( $unknown ) ), 'Fields: ' . implode( ', ', array_keys( $known ) ) . '.' );
        }
        if ( array() === array_diff_key( $fields, array( Content_Hash::EXPECTED => true ) ) ) {
            throw new \InvalidArgumentException( sprintf( '%s names no field to change. Nothing was changed.', $label ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( 'trash' === ( $fields['status'] ?? null ) ) {
            throw new \InvalidArgumentException( sprintf( '%s: status "trash" is not accepted; this tool does not delete posts. Nothing was changed.', $label ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $empty = array_keys( array_intersect_key( $fields, array_flip( self::FIELDS['clear']['items']['enum'] ) ), '', true );
        if ( array() !== $empty ) {
            throw new \InvalidArgumentException( sprintf( '%1$s: %2$s is empty. Name it in clear to empty it, or leave it out to keep it. Nothing was changed.', $label, $empty[0] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $fields;
    }
}
