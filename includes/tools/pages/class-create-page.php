<?php
namespace Easy_MCP_AI\Tools\Pages;

use Easy_MCP_AI\Multilingual\Translation_Write;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Blocks\Vendor_Block_Rules;
use Easy_MCP_AI\Tools\Stored_Post_Fields;
use Easy_MCP_AI\Tools\CPT\Create_CPT_Item;
use Easy_MCP_AI\Tools\CPT\Status_Taxonomy;
use Easy_MCP_AI\Tools\Posts\Update_Post;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Page extends Base_Tool {

    public function get_name() {
        return 'wp_create_page';
    }

    public function get_description() {
        return 'Creates a new WordPress page. Required: `title` (unless `allow_empty_title` is true and `content` or `excerpt` is given). Optional: `content` (HTML/Gutenberg blocks; markup WordPress would remove for the calling user is refused), `status` (default draft; publish/draft/pending/private/future or a custom status registered on this site; use "future" with `date` or `date_gmt` to schedule), `date` (ISO 8601, site time) or `date_gmt` (UTC) — never both, `excerpt`, `parent` (parent page ID — 0 = top-level; pages support hierarchical nesting), `template` (theme template file slug), `menu_order` (integer, for ordering), `slug`, `author` (user ID), `featured_media` (attachment ID), `comment_status` (open/closed), `ping_status` (open/closed), `password` (protects the content and excerpt), `tax_input` ({ taxonomy slug: [term IDs] } for taxonomies registered on pages and shown in the REST API — core registers none; every term must exist in that taxonomy), `allow_empty_title` (boolean, default false). If **Easy MCP AI → Settings → Draft mode** saves new content as drafts (New content or Strict), `status` is silently overridden to `draft` regardless of the value supplied. Optional `meta` (object of meta key-value pairs; only REST-registered keys persist, including the SEO keys of enabled plugin integrations, and dropped keys are reported back as `meta_ignored` with a `notice`). Returns { id, title, status, link }.' . Translation_Write::description();
    }

    public function get_category() {
        return 'pages';
    }

    public function get_required_capability() {
        return 'edit_pages';
    }

    public function get_redacted_arguments() {
        return array( 'password' );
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
                'title'      => array(
                    'type'        => 'string',
                    'description' => 'The title for the page. Required unless allow_empty_title is true.',
                ),
                'content'    => array(
                    'type'        => 'string',
                    'description' => 'The content for the page. HTML is allowed; markup WordPress would remove for your account (a script, an iframe) is refused, naming it.' . Vendor_Block_Rules::description( true ),
                ),
                'status'     => array(
                    'type'        => 'string',
                    'description' => 'The status for the page: any status the REST API accepts on this site (core: publish, draft, pending, private, future; plus custom statuses plugins registered). "future" needs date or date_gmt.',
                    'enum'        => Create_CPT_Item::status_enum(),
                    'default'     => 'draft',
                ),
                'parent'     => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the parent page.',
                ),
                'template'   => array(
                    'type'        => 'string',
                    'description' => 'The page template to use.',
                ),
                'menu_order' => array(
                    'type'        => 'integer',
                    'description' => 'The order of the page in menus and lists.',
                ),
                'slug'       => array(
                    'type'        => 'string',
                    'description' => 'URL-friendly slug for the page.',
                ),
                'date'       => array(
                    'type'        => 'string',
                    'description' => 'Publication date in ISO 8601 format. Use with status "future" to schedule.',
                ),
                'date_gmt'   => array(
                    'type'        => 'string',
                    'description' => 'Publication date in UTC, ISO 8601 (e.g. 2026-06-01T09:00:00). Use instead of date, never with it: WordPress uses date and ignores date_gmt when both are present.',
                ),
                'password'   => array(
                    'type'        => 'string',
                    'description' => 'Password that protects the page\'s content and excerpt.',
                ),
                'tax_input'  => array(
                    'type'        => 'object',
                    'description' => 'Terms to assign, as { taxonomy slug: [term IDs] }. Only taxonomies registered for pages and shown in the REST API are accepted (WordPress core registers none for pages; a plugin may); every term ID must exist in that taxonomy.',
                ),
                'excerpt'    => array(
                    'type'        => 'string',
                    'description' => 'Page excerpt. HTML is accepted; markup WordPress would remove for your account is refused, naming it.',
                ),
                'author'     => array(
                    'type'        => 'integer',
                    'description' => 'The user ID to assign as the page author.',
                ),
                'featured_media' => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the featured media attachment.',
                ),
                'comment_status' => array(
                    'type'        => 'string',
                    'description' => 'Whether comments are open or closed.',
                    'enum'        => array( 'open', 'closed' ),
                ),
                'ping_status' => array(
                    'type'        => 'string',
                    'description' => 'Whether pingbacks/trackbacks are open or closed.',
                    'enum'        => array( 'open', 'closed' ),
                ),
                'meta'           => array(
                    'type'        => 'object',
                    'description' => 'Meta key-value pairs to set. Only keys registered for the REST API persist, including the SEO keys of enabled plugin integrations (Rank Math, Yoast, SEOPress, The SEO Framework — see wp_update_post_meta for the list on this site); dropped keys are reported back as meta_ignored.',
                ),
                'allow_empty_title' => array(
                    'type'        => 'boolean',
                    'description' => 'When true, title may be omitted or empty as long as content or excerpt is given. Default false, which keeps title required.',
                    'default'     => false,
                ),
            ),
        );
        $schema['properties'] += Translation_Write::properties();
        return $schema;
    }

    public function precheck( array $arguments ): void {
        $params = array( 'status' => self::sent_status( $arguments ) );
        self::take_new_status( $params );
        if ( isset( $arguments['featured_media'] ) ) {
            Update_Post::featured_media_param( $arguments['featured_media'] );
        }
    }

    public function execute( array $arguments ) {
        if ( Create_CPT_Item::allows_empty_title( $arguments ) ) {
            Create_CPT_Item::require_title_content_or_excerpt( $arguments );
        } else {
            $this->validate_required( $arguments, array( 'title' ) );
        }

        $translation = Translation_Write::plan( $arguments, 'page', null, true );

        $params = array_merge(
            $this->content_params( $arguments ),
            self::detail_params( $arguments ),
            self::cli_params( $arguments )
        );

        $taxonomy = self::take_new_status( $params );

        $meta_sent = $this->apply_meta_argument( $arguments, $params );
        \Easy_MCP_AI\Meta\Sent_Meta_Keys::refuse_one_row_twice( $params['meta'] ?? array(), 'post', 'page' );
        self::refuse_new_post_layout_meta( $params['meta'] ?? array() );

        if ( isset( $arguments['tax_input'] ) ) {
            $params += Create_CPT_Item::tax_input_params( $arguments['tax_input'], 'page', $params );
        }

        self::refuse_future_without_date( $params );
        $vendor_blocks = $this->settle_vendor_blocks( $params );

        if ( '' === $taxonomy ) {
            $this->maybe_force_draft( $params );
        }

        $params += $translation->create_params();
        list( $data, $unstored ) = $this->with_meta_watched(
            $params,
            'post',
            'page',
            0,
            function () use ( $translation, $params, $meta_sent ) {
                return $translation->save(
                    function () use ( $params, $meta_sent ) {
                        return $this->rest_request( 'POST', '/wp/v2/pages', $params, 'id,title,status,link' . ( $meta_sent ? ',meta' : '' ) );
                    }
                );
            }
        );

        $result = array(
            'id'     => $data['id'],
            'title'  => $data['title']['raw'] ?? $data['title']['rendered'],
            'status' => Status_Taxonomy::status_of( $data ),
            'link'   => $data['link'],
        );
        if ( $meta_sent ) {
            $result = array_merge( $result, $this->ignored_meta_report( $params['meta'], $data['meta'] ?? null, $unstored, 'post', 'page' ) );
        }

        $result += $vendor_blocks + $translation->finish( (int) $data['id'] );
        Stored_Post_Fields::refuse_unstored( (int) $data['id'], 'page', Stored_Post_Fields::expected( $params, false ), 'created', $result );
        return $result;
    }

    private static function sent_status( array $arguments ): string {
        return isset( $arguments['status'] ) ? sanitize_text_field( $arguments['status'] ) : 'draft';
    }

    private static function take_new_status( array &$params ): string {
        return Status_Taxonomy::take_status( $params, 'page', 'draft', 'New page items are saved as drafts', 'Send no status, or draft. Nothing was written.' );
    }

    private function content_params( array $arguments ): array {
        $params = array(
            'status' => self::sent_status( $arguments ),
        );
        if ( Create_CPT_Item::has_text( $arguments, 'title' ) ) {
            $this->validate_title_length( $arguments['title'] );
            $params['title'] = sanitize_text_field( $arguments['title'] );
        }

        if ( isset( $arguments['content'] ) ) {
            $params['content'] = $arguments['content'];
        }

        if ( isset( $arguments['parent'] ) ) {
            $params['parent'] = self::optional_id_arg( $arguments['parent'], 'parent', 'the ID of a page, or 0 for the top level' );
        }

        if ( isset( $arguments['template'] ) ) {
            $params['template'] = sanitize_text_field( $arguments['template'] );
        }

        if ( isset( $arguments['menu_order'] ) && ! self::is_empty_arg( $arguments['menu_order'] ) ) {
            $params['menu_order'] = self::whole_number_arg( $arguments['menu_order'], 'menu_order', 'a whole number (the page\'s order, such as 0, 1 or -1)' );
        }
        return $params;
    }

    private static function detail_params( array $arguments ): array {
        $params = array();
        if ( ! empty( $arguments['slug'] ) ) {
            $params['slug'] = sanitize_title( $arguments['slug'] );
        }

        if ( ! empty( $arguments['date'] ) ) {
            $params['date'] = sanitize_text_field( $arguments['date'] );
        }

        if ( isset( $arguments['excerpt'] ) ) {
            $params['excerpt'] = $arguments['excerpt'];
        }

        $author = isset( $arguments['author'] ) ? self::optional_id_arg( $arguments['author'], 'author', 'the ID of a user' ) : 0;
        if ( $author > 0 ) {
            $params['author'] = $author;
        }

        if ( isset( $arguments['featured_media'] ) ) {
            $params['featured_media'] = Update_Post::featured_media_param( $arguments['featured_media'] );
        }

        if ( isset( $arguments['comment_status'] ) ) {
            $params['comment_status'] = sanitize_text_field( $arguments['comment_status'] );
        }

        if ( isset( $arguments['ping_status'] ) ) {
            $params['ping_status'] = sanitize_text_field( $arguments['ping_status'] );
        }
        return $params;
    }

    private static function cli_params( array $arguments ): array {
        $params = array();
        Create_CPT_Item::refuse_both_dates( $arguments );
        if ( ! empty( $arguments['date_gmt'] ) ) {
            $params['date_gmt'] = sanitize_text_field( (string) $arguments['date_gmt'] );
        }
        if ( isset( $arguments['password'] ) ) {
            if ( ! is_string( $arguments['password'] ) ) {
                throw new \InvalidArgumentException( 'Invalid password: must be a string.' );
            }
            $params['password'] = $arguments['password'];
        }
        return $params;
    }

    private static function refuse_future_without_date( array $params ): void {
        if ( isset( $params['status'] ) && 'future' === $params['status'] && empty( $params['date'] ) && empty( $params['date_gmt'] ) ) {
            throw new \InvalidArgumentException( 'The "date" or "date_gmt" field is required when status is "future".' );
        }
    }
}
