<?php
namespace Easy_MCP_AI\Tools\Posts;

use Easy_MCP_AI\Multilingual\Translation_Write;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Blocks\Vendor_Block_Rules;
use Easy_MCP_AI\Tools\Content_Hash;
use Easy_MCP_AI\Tools\CPT\Status_Taxonomy;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Post extends Base_Tool {

    const CLEARABLE = array( 'title', 'content', 'excerpt' );

    const ECHOED_FIELDS = array( 'slug', 'date', 'date_gmt', 'author', 'sticky', 'comment_status', 'ping_status', 'format', 'template', 'featured_media', 'categories', 'tags' );

    public function get_name() {
        return 'wp_update_post';
    }

    public function get_description() {
        return 'Updates an existing WordPress post (only supplied fields change). Required: `post_id`. Optional: `title`, `content` (HTML/Gutenberg blocks), `status` (publish/draft/pending/private/future, or any other non-internal status registered on this site — "trash" is NOT accepted here and throws' . ( Post_Type_Tool_Hint::may_describe( 'wp_delete_post' ) ? '; to move a post to trash use `wp_delete_post`' : '' ) . '), `date` (ISO 8601 site time, use with status="future" to reschedule), `date_gmt` (ISO 8601 GMT; send `date` or `date_gmt`, not both), `excerpt`, `categories` (array of IDs, replaces existing), `tags` (array of IDs, replaces existing), `tag_names` (array of tag names or slugs; with `tags` they replace the post\'s tags, and a missing tag is created), `tax_input` (object: taxonomy slug → array of term IDs; each list replaces that taxonomy\'s terms), `password` (an empty string removes it), `featured_media`, `slug`, `format`, `author`, `template` (theme file slug for the post template), `comment_status`, `ping_status`, `sticky`, `clear` (array of title/content/excerpt to set to an empty string). Optional `meta` (object of meta key-value pairs; only REST-registered keys persist, including the SEO keys of enabled plugin integrations, and dropped keys are reported back as `meta_ignored` with a `notice`). Returns { id, title, status, link, modified, updated, ' . Content_Hash::WRITE_FIELDS . ' }, where `updated` maps each sent field among slug, date, date_gmt, author, sticky, comment_status, ping_status, format, template, featured_media, categories, tags and excerpt to the value WordPress stored (a taken slug comes back with its suffix), plus `created_tag_ids` when `tag_names` was given. Passing an empty string for a text field (`title`, `content`, `excerpt`) preserves the existing value (it is not cleared) — name the field in `clear` to blank it. For CPT items use `wp_update_cpt_item` instead. Meta, terms, the featured image, sticky, template or format sent alone are written without the post itself being saved (its modified date stays); `resave: true` saves it too.' . Translation_Write::description();
    }

    public function get_redacted_arguments() {
        return array( 'password' );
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

    public function get_input_schema() {
        $schema = array(
            'type'       => 'object',
            'properties' => array(
                'post_id'        => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the post to update.',
                ),
                'title'          => array(
                    'type'        => 'string',
                    'description' => 'The new title for the post.',
                ),
                'content'        => array(
                    'type'        => 'string',
                    'description' => 'The new content for the post. HTML is allowed; markup WordPress would remove for your account (a script, an iframe) is refused, naming it.' . Vendor_Block_Rules::description( true ),
                ),
                'status'         => array(
                    'type'        => 'string',
                    'description' => 'The new status for the post. Besides the core statuses, any non-internal status registered on this site (a custom status) is accepted.' . ( Post_Type_Tool_Hint::may_describe( 'wp_delete_post' ) ? ' To move a post to trash, use wp_delete_post instead.' : '' ),
                    'enum'        => Create_Post::status_enum(),
                ),
                'excerpt'        => array(
                    'type'        => 'string',
                    'description' => 'The new excerpt for the post. HTML is accepted; markup WordPress would remove for your account is refused, naming it.',
                ),
                'categories'     => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'integer' ),
                    'description' => 'Array of category IDs to assign to the post.',
                ),
                'tags'           => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'integer' ),
                    'description' => 'Array of tag IDs to assign to the post.',
                ),
                'tag_names'      => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'string' ),
                    'description' => 'Tag names or slugs. Together with any tags IDs they REPLACE the post\'s tags. An existing tag is matched by slug, then by name; a missing tag is created first (WordPress lets anyone who may assign tags create one). A tag created for a call that is then refused stays, unused.',
                ),
                'tax_input'      => array(
                    'type'        => 'object',
                    'description' => 'Terms per taxonomy: keys are taxonomy slugs registered for posts and shown in the REST API, values are arrays of term IDs, e.g. {"genre":[4,9]}. Each list REPLACES that taxonomy\'s terms (an empty list removes them). Do not name a taxonomy that categories, tags or tag_names already sets (category, post_tag). post_format is set with format.',
                ),
                'featured_media' => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the featured media attachment.',
                ),
                'slug'           => array(
                    'type'        => 'string',
                    'description' => 'URL-friendly slug for the post.',
                ),
                'date'           => array(
                    'type'        => 'string',
                    'description' => 'Publication date in ISO 8601 format, site time. Useful for rescheduling.',
                ),
                'date_gmt'       => array(
                    'type'        => 'string',
                    'description' => 'Publication date in GMT, ISO 8601. Send date or date_gmt, not both: the REST API ignores date_gmt when date is set.',
                ),
                'password'       => array(
                    'type'        => 'string',
                    'description' => 'Password that protects the post; an empty string removes the password. A password-protected post cannot be sticky.',
                ),
                'format'         => array(
                    'type'        => 'string',
                    'description' => 'The post format.',
                    'enum'        => array( 'standard', 'aside', 'chat', 'gallery', 'link', 'image', 'quote', 'status', 'video', 'audio' ),
                ),
                'author'         => array(
                    'type'        => 'integer',
                    'description' => 'Reassign the post to this user ID.',
                ),
                'template'       => array(
                    'type'        => 'string',
                    'description' => 'The theme file slug to use as the post template.',
                ),
                'comment_status' => array(
                    'type'        => 'string',
                    'description' => 'Whether comments are open or closed.',
                    'enum'        => array( 'open', 'closed' ),
                ),
                'ping_status'    => array(
                    'type'        => 'string',
                    'description' => 'Whether pingbacks/trackbacks are open or closed.',
                    'enum'        => array( 'open', 'closed' ),
                ),
                'sticky'         => array(
                    'type'        => 'boolean',
                    'description' => 'Whether the post should be sticky.',
                ),
                'meta'           => array(
                    'type'        => 'object',
                    'description' => 'Meta key-value pairs to set. Only keys registered for the REST API persist, including the SEO keys of enabled plugin integrations (Rank Math, Yoast, SEOPress, The SEO Framework — see wp_update_post_meta for the list on this site); dropped keys are reported back as meta_ignored.',
                ),
                'clear'          => array(
                    'type'        => 'array',
                    'items'       => array(
                        'type' => 'string',
                        'enum' => self::CLEARABLE,
                    ),
                    'description' => 'Fields to set to an empty string: any of title, content, excerpt. An empty string passed for one of those fields keeps the current value; naming it here is how to blank it. WordPress refuses an update that would leave title, content and excerpt all empty.',
                ),
                'resave'         => self::resave_property( 'meta, terms, the featured image, sticky, template or format' ),
                Content_Hash::EXPECTED => Content_Hash::expected_property(),
            ),
            'required'   => array( 'post_id' ),
        );
        $schema['properties'] += Translation_Write::properties();
        return $schema;
    }

    public function precheck( array $arguments ): void {
        $this->precheck_other_type( $arguments, 'post_id', 'post', 'update' );
        Status_Taxonomy::refuse_unwritable( 'post', $arguments['post_id'] ?? 0, self::text_params( $arguments )['status'] ?? null );
        $params = $this->term_and_media_params( $arguments );
        Create_Post::prepare_term_arguments( $arguments, $params );
        if ( isset( $arguments['post_id'] ) && Translation_Write::asked( $arguments ) ) {
            Translation_Write::plan( $arguments, 'post', $this->parse_required_id( $arguments['post_id'], 'post_id' ) );
        }
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'post_id' ) );

        if ( isset( $arguments['status'] ) && 'trash' === $arguments['status'] ) {
            throw new \InvalidArgumentException( 'Cannot set status to "trash" via wp_update_post.' . ( Post_Type_Tool_Hint::may_reach( 'wp_delete_post' ) ? ' To move a post to trash, use wp_delete_post instead.' : '' ) );
        }

        $this->validate_title_length( $arguments['title'] ?? null );

        $post_id = $this->parse_required_id( $arguments['post_id'], 'post_id' );
        $this->refuse_other_type( $post_id, 'post', 'update' );
        $translation = Translation_Write::plan( $arguments, 'post', $post_id, true );

        $clear  = $this->parse_clear( $arguments );
        $params = array_merge(
            self::text_params( $arguments ),
            $this->term_and_media_params( $arguments ),
            self::detail_params( $arguments )
        );

        Create_Post::apply_date_gmt_and_password( $arguments, $params );

        $meta_sent = $this->apply_meta_argument( $arguments, $params );
        \Easy_MCP_AI\Meta\Sent_Meta_Keys::refuse_one_row_twice( $params['meta'] ?? array(), 'post', 'post' );

        foreach ( $clear as $field ) {
            $params[ $field ] = '';
        }

        $this->refuse_builder_owned_write( $post_id, array_key_exists( 'content', $params ), (array) ( $params['meta'] ?? array() ) );
        $vendor_blocks = $this->settle_vendor_blocks( $params, $post_id );

        $tag_names       = Create_Post::prepare_term_arguments( $arguments, $params );
        $created_tag_ids = null;
        $sent = null === $tag_names ? $params : $params + array( 'tags' => array() );

        $echoed = self::echoed_fields( $sent, self::ECHOED_FIELDS );
        $fields = implode( ',', array_merge( array( 'id', 'title', 'status', 'modified', 'link' ), $echoed, $meta_sent ? array( 'meta' ) : array() ) );
        $alone = $translation->alone( $sent, $arguments );
        if ( $alone ) {
            Content_Hash::refuse_if_changed( $post_id, $arguments );
        }
        list( $data, $unstored ) = $alone
            ? array( $this->rest_request( 'GET', '/wp/v2/posts/' . $post_id, array( 'context' => 'edit' ), $fields ), array() )
            : $this->with_meta_watched(
                $params,
                'post',
                'post',
                $post_id,
                function () use ( $post_id, $params, $fields, $arguments, $tag_names, &$created_tag_ids ) {
                    return Content_Hash::while_unchanged(
                        $post_id,
                        $arguments,
                        function () use ( $post_id, $params, $fields, $arguments, $tag_names, &$created_tag_ids ) {
                            if ( null !== $tag_names ) {
                                $created_tag_ids = Create_Post::resolve_tag_names( $tag_names, $params );
                            }
                            return $this->rest_post_update( 'PUT', '/wp/v2/posts/' . $post_id, $params, $fields, $post_id, ! empty( $arguments['resave'] ) );
                        }
                    );
                }
            );

        $result     = $this->result( $data, $params, $created_tag_ids, $meta_sent, $unstored );
        $translated = $translation->finish( $post_id );
        return array_merge( self::with_updated( $result, $data, $echoed, $params, $post_id ), $translated ) + $vendor_blocks + Content_Hash::of_post( $post_id, true );
    }

    private static function text_params( array $arguments ): array {
        $params = array();
        if ( isset( $arguments['title'] ) && '' !== $arguments['title'] ) {
            $params['title'] = sanitize_text_field( $arguments['title'] );
        }

        if ( isset( $arguments['content'] ) && '' !== $arguments['content'] ) {
            $params['content'] = $arguments['content'];
        }

        if ( isset( $arguments['status'] ) ) {
            $params['status'] = sanitize_text_field( $arguments['status'] );
        }

        if ( isset( $arguments['excerpt'] ) && '' !== $arguments['excerpt'] ) {
            $params['excerpt'] = $arguments['excerpt'];
        }
        return $params;
    }

    private function term_and_media_params( array $arguments ): array {
        $params = array();
        if ( isset( $arguments['categories'] ) ) {
            $params['categories'] = Create_Post::checked_term_ids( $this->parse_json_param( $arguments['categories'], 'categories' ), 'categories', 'category' );
        }

        if ( isset( $arguments['tags'] ) ) {
            $params['tags'] = Create_Post::checked_term_ids( $this->parse_json_param( $arguments['tags'], 'tags' ), 'tags', 'post_tag' );
        }

        if ( isset( $arguments['featured_media'] ) ) {
            $params['featured_media'] = self::featured_media_param( $arguments['featured_media'] );
        }
        return $params;
    }

    public static function is_whole_number( $value ): bool {
        if ( is_int( $value ) ) {
            return true;
        }
        if ( is_string( $value ) && 1 === preg_match( '/^\s*([+-]?)0*([0-9]+)\s*$/', $value, $digits ) ) {
            return '0' === $digits[2] || ( '-' === $digits[1] ? '-' : '' ) . $digits[2] === (string) (int) $value;
        }
        if ( ( ! is_float( $value ) && ! is_string( $value ) ) || ! is_numeric( $value ) ) {
            return false;
        }
        $number = (float) $value;
        return is_finite( $number ) && abs( $number ) < PHP_INT_MAX && floor( $number ) === $number;
    }

    public static function shown( $value ): string {
        $json = wp_json_encode( $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        if ( is_string( $json ) ) {
            return $json;
        }
        return is_float( $value ) ? (string) $value : gettype( $value );
    }

    public static function featured_media_param( $value ): int {
        if ( ! self::is_whole_number( $value ) || (int) $value < 0 ) {
            throw new \InvalidArgumentException( \Easy_MCP_AI\MCP\Refusal_Text::fit( 'featured_media must be the ID of an image in the media library (a positive integer), or 0 to remove the featured image; got %s. Nothing was saved.', array( self::shown( $value ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $id = (int) $value;
        if ( $id > 0 ) {
            self::refuse_unusable_featured_media( $id );
        }
        return $id;
    }

    public static function refuse_unusable_featured_media( int $id ): void {
        if ( ! get_post( $id ) ) {
            throw new \InvalidArgumentException( sprintf( 'featured_media: %d not found. Nothing was saved.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! wp_get_attachment_image( $id, 'thumbnail' ) ) {
            throw new \InvalidArgumentException( sprintf( 'featured_media: %d is not an image in the media library, so WordPress would remove the featured image. Nothing was saved.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function detail_params( array $arguments ): array {
        $params = array();
        if ( ! empty( $arguments['slug'] ) ) {
            $params['slug'] = sanitize_title( $arguments['slug'] );
        }

        if ( ! empty( $arguments['date'] ) ) {
            $params['date'] = sanitize_text_field( $arguments['date'] );
        }

        if ( ! empty( $arguments['format'] ) ) {
            $params['format'] = sanitize_text_field( $arguments['format'] );
        }

        $author = isset( $arguments['author'] ) ? self::optional_id_arg( $arguments['author'], 'author', 'the ID of a user' ) : 0;
        if ( $author > 0 ) {
            $params['author'] = $author;
        }

        if ( ! empty( $arguments['template'] ) ) {
            $params['template'] = sanitize_text_field( $arguments['template'] );
        }

        if ( isset( $arguments['comment_status'] ) ) {
            $params['comment_status'] = sanitize_text_field( $arguments['comment_status'] );
        }

        if ( isset( $arguments['ping_status'] ) ) {
            $params['ping_status'] = sanitize_text_field( $arguments['ping_status'] );
        }

        if ( isset( $arguments['sticky'] ) ) {
            $params['sticky'] = (bool) $arguments['sticky'];
        }
        return $params;
    }

    private function result( array $data, array $params, ?array $created_tag_ids, bool $meta_sent, array $unstored ): array {
        $result = array(
            'id'       => $data['id'],
            'title'    => $data['title']['raw'] ?? $data['title']['rendered'],
            'status'   => Status_Taxonomy::status_of( $data ),
            'modified' => $data['modified'],
            'link'     => $data['link'],
        );
        if ( null !== $created_tag_ids ) {
            $result['created_tag_ids'] = $created_tag_ids;
        }
        if ( $meta_sent ) {
            $result = array_merge( $result, $this->ignored_meta_report( $params['meta'], $data['meta'] ?? null, $unstored, 'post', 'post' ) );
        }
        return $result;
    }

    public static function echoed_fields( array $params, array $echoable ): array {
        return array_values( array_filter( $echoable, static function ( $key ) use ( $params ) {
            return array_key_exists( $key, $params );
        } ) );
    }

    public static function with_updated( array $result, array $data, array $echoed, array $params, int $post_id ): array {
        $updated = array();
        foreach ( $echoed as $key ) {
            if ( array_key_exists( $key, $data ) ) {
                $updated[ $key ] = $data[ $key ];
            }
        }
        if ( array_key_exists( 'excerpt', $params ) ) {
            $post               = get_post( $post_id );
            $updated['excerpt'] = is_object( $post ) && isset( $post->post_excerpt ) ? (string) $post->post_excerpt : null;
        }
        if ( array() !== $updated ) {
            $result['updated'] = $updated;
        }
        return $result;
    }

    private function parse_clear( array $arguments ): array {
        if ( ! isset( $arguments['clear'] ) ) {
            return array();
        }
        $clear = $arguments['clear'];
        if ( is_string( $clear ) ) {
            $decoded = json_decode( $clear, true );
            $clear   = is_array( $decoded ) ? $decoded : array( $clear );
        }
        if ( ! is_array( $clear ) ) {
            throw new \InvalidArgumentException( 'clear must be an array of field names: title, content, excerpt.' );
        }
        $out = array();
        foreach ( $clear as $field ) {
            $field = is_string( $field ) ? $field : '';
            if ( ! in_array( $field, self::CLEARABLE, true ) ) {
                throw new \InvalidArgumentException( sprintf( 'clear: unknown field "%s". Use title, content or excerpt.', $field ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( isset( $arguments[ $field ] ) && '' !== $arguments[ $field ] ) {
                throw new \InvalidArgumentException( sprintf( '%1$s is both given a value and named in clear; send one of them.', $field ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $out[] = $field;
        }
        return array_values( array_unique( $out ) );
    }
}
