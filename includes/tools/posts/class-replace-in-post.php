<?php
namespace Easy_MCP_AI\Tools\Posts;

use Easy_MCP_AI\Approvals\Approval_Gate;
use Easy_MCP_AI\Builders\Builder_Registry;
use Easy_MCP_AI\Builders\Layout_Adapter;
use Easy_MCP_AI\Builders\Layout_Lock;
use Easy_MCP_AI\Builders\Shortcode_Adapter;
use Easy_MCP_AI\Builders\WPBakery_Adapter;
use Easy_MCP_AI\Builders\WPBakery_Text_Edit;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\Tools\Appearance\Customizer_Changeset;
use Easy_MCP_AI\Tools\Appearance\Update_Custom_Css;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Blocks\Vendor_Block_Rules;
use Easy_MCP_AI\Tools\Content_Hash;
use Easy_MCP_AI\Tools\Mailster_Campaigns;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;
use Easy_MCP_AI\Tools\Privacy_Requests;
use Easy_MCP_AI\Tools\Theme_Posts;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Replace_In_Post extends Base_Tool {

    const MAX_SUBJECT_BYTES = Text_Matcher::MAX_SUBJECT_BYTES;

    const MAX_RESULT_BYTES = 2097152;

    const MAX_REGEX_SUBJECT_BYTES = Text_Matcher::MAX_REGEX_SUBJECT_BYTES;

    const MAX_PATTERN_LENGTH   = Text_Matcher::MAX_PATTERN_LENGTH;
    const PCRE_BACKTRACK_LIMIT = Text_Matcher::PCRE_BACKTRACK_LIMIT;

    const LOCK_WAIT = 10;

    const SITE_CSS_TYPES = array( 'wp_global_styles', 'custom_css' );

    const STORED_SETTINGS_TYPES = array(
        'wpforms'             => array( 'WPForms', 'a WPForms form' ),
        'wpforms-template'    => array( 'WPForms', 'a WPForms form template' ),
        'mb-post-type'        => array( 'Meta Box', 'a Meta Box post type definition' ),
        'mb-taxonomy'         => array( 'Meta Box', 'a Meta Box taxonomy definition' ),
        'acf-field-group'     => array( 'ACF', 'an ACF field group' ),
        'acf-field'           => array( 'ACF', 'an ACF field' ),
        'acf-post-type'       => array( 'ACF', 'an ACF post type definition' ),
        'acf-taxonomy'        => array( 'ACF', 'an ACF taxonomy definition' ),
        'acf-ui-options-page' => array( 'ACF', 'an ACF options page definition' ),
    );

    public function get_name() {
        return 'wp_replace_in_post';
    }

    public function get_description() {
        return 'Performs search-and-replace inside ONE field of a post without re-uploading the full content. Required: `id`, `field` (post_content|post_excerpt|post_title), `search`, `replace`. Optional: `regex` (default false), `max_replacements` (-1 = unlimited), `expected_count` (refuse unless `search` matches exactly this many times). Refused with nothing written: no match, `search` equal to `replace` (literal mode), and in post_content an edit that would change which blocks there are or their order or nesting, or change a block\'s settings without its HTML (use wp_update_post_blocks for those). A Customizer changeset (pending Customizer changes) is refused: use wp_update_theme_mod. A post holding a plugin\'s own settings (a WPForms form or template, a Meta Box or ACF definition, or a revision of one) is refused, whether or not the plugin is active. In post_content, a page Flatsome or Divi builds from its content is refused, and one WPBakery builds needs `expected_count` and takes only an edit of text or attribute values that leaves every shortcode in place. A template, template part, the global styles, Additional CSS or another theme post needs what its own appearance tool needs. Limits: field 1 MB (20 KB in regex mode), result 2 MB, pattern 500 chars. Regex mode also rejects nested quantifiers and lowers pcre.backtrack_limit. Site owners can disable regex entirely via the `easy_mcp_ai_replace_in_post_allow_regex` filter. Returns { id, field, changed, matches_found, replacements_count, content_length_before, content_length_after, blocks_changed (post_content with blocks, when the edit changed any), ' . Content_Hash::WRITE_FIELDS . ' }. To count or locate the matches first without editing, use wp_find_in_post with the same search. Major token-saver for small edits to large posts.';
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
        return array(
            'type'       => 'object',
            'properties' => array(
                'id'               => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the post to modify.',
                ),
                'field'            => array(
                    'type'        => 'string',
                    'description' => 'Which field to operate on.',
                    'enum'        => array( 'post_content', 'post_excerpt', 'post_title' ),
                ),
                'search'           => array(
                    'type'        => 'string',
                    'description' => 'String (or regex pattern body) to find.',
                ),
                'replace'          => array(
                    'type'        => 'string',
                    'description' => 'Replacement string. Pass an empty string to delete each match.' . Vendor_Block_Rules::description( false ),
                ),
                'regex'            => array(
                    'type'        => 'boolean',
                    'description' => 'Treat `search` as a PCRE pattern body (delimiter-less; / will be used). Default false.',
                    'default'     => false,
                ),
                'max_replacements' => array(
                    'type'        => 'integer',
                    'description' => 'Cap on number of replacements; -1 = unlimited. Default -1.',
                    'default'     => -1,
                ),
                'expected_count'   => array(
                    'type'        => 'integer',
                    'description' => 'Optional. How many times `search` must match in the field. Any other number is refused before anything is written, with the number found. Counts every match, also those max_replacements leaves. Required for the post_content of a page built with WPBakery.',
                ),
            ),
            'required'   => array( 'id', 'field', 'search', 'replace' ),
        );
    }

    public function get_approval_policy( array $arguments ) {
        try {
            return null !== $this->site_css_target( $arguments ) ? 'always' : 'inherit';
        } catch ( \Throwable $e ) {
            return 'always';
        }
    }

    public function describe( array $arguments ) {
        $target = $this->site_css_target( $arguments );
        if ( null === $target ) {
            return parent::describe( $arguments );
        }
        $max    = isset( $arguments['max_replacements'] ) ? (int) $arguments['max_replacements'] : -1;
        $format = 'custom_css' === $target['type']
            /* translators: 1: post ID, 2: post field, e.g. post_content */
            ? __( 'Edit the Additional CSS (post %1$d, field %2$s): the CSS its theme prints on every page.', 'easy-mcp-ai' )
            /* translators: 1: post ID, 2: post field, e.g. post_content */
            : __( 'Edit the site\'s global styles (post %1$d, field %2$s): the block theme styles, Additional CSS included, that every page prints.', 'easy-mcp-ai' );
        $text   = sprintf( $format, $target['id'], self::as_text( $arguments['field'] ?? '' ) );
        $text  .= ' ' . sprintf(
            /* translators: %s: the text or pattern to find, as a JSON string */
            ! empty( $arguments['regex'] ) ? __( 'Find the regular expression: %s', 'easy-mcp-ai' ) : __( 'Find: %s', 'easy-mcp-ai' ),
            self::shown( self::as_text( $arguments['search'] ?? '' ) )
        );
        $replace = self::as_text( $arguments['replace'] ?? '' );
        $text   .= ' ' . ( '' === $replace
            ? __( 'Delete each match.', 'easy-mcp-ai' )
            /* translators: %s: the replacement text, as a JSON string */
            : sprintf( __( 'Replace with: %s', 'easy-mcp-ai' ), self::shown( $replace ) ) );
        if ( $max > 0 ) {
            /* translators: %d: the most matches replaced */
            $text .= ' ' . sprintf( __( '(at most %d matches)', 'easy-mcp-ai' ), $max );
        }
        return $text;
    }

    public function approval_refusal( array $arguments ): ?string {
        try {
            $preview = Approval_Gate::flatten( (string) $this->describe( $arguments ) );
        } catch ( \Throwable $e ) {
            return null;
        }
        $length = function_exists( 'mb_strlen' ) ? mb_strlen( $preview ) : strlen( $preview );
        if ( $length <= Approval_Gate::PREVIEW_MAX ) {
            return null;
        }
        return sprintf(
            /* translators: 1: preview length, 2: the most the approval page shows */
            __( 'This change to the site\'s CSS has an approval preview of %1$d characters and the approval page shows %2$d, so it was not sent for approval: a person must see every change they approve. Make it in shorter replacements.', 'easy-mcp-ai' ),
            $length,
            Approval_Gate::PREVIEW_MAX
        );
    }

    public function precheck( array $arguments ): void {
        $post = $this->target_post( $arguments );
        if ( null !== $post && ! Privacy_Requests::may_read( $post ) ) {
            throw new \RuntimeException( 'You do not have permission to edit this post.' );
        }
        $refusal = null !== $post ? self::stored_settings_refusal( $post ) : null;
        if ( null !== $refusal && current_user_can( 'edit_post', (int) $post->ID ) ) {
            throw new \InvalidArgumentException( $refusal ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $target  = $this->site_css_target( $arguments );
        $checked = null;
        if ( null !== $post && null !== $target ) {
            $checked = $this->check_arguments( $arguments );
            self::refuse_uneditable( $post );
            self::refuse_ungranted_theme_post( $post );
        } elseif ( null !== $post ) {
            $layout = 'post_content' === ( $arguments['field'] ?? null ) ? Builder_Registry::layout_in_content( $post ) : null;
            if ( ( null !== $layout || null !== Theme_Posts::update_tool( (string) $post->post_type ) ) && current_user_can( 'edit_post', (int) $post->ID ) ) {
                self::refuse_ungranted_theme_post( $post );
                self::builder_layout_edit( $post, $layout, isset( $arguments['expected_count'] ) );
            }
        }
        if ( null !== $checked && null !== $checked['pattern'] ) {
            $previous = $this->lower_backtrack_limit();
            if ( false !== $previous ) {
                @ini_set( 'pcre.backtrack_limit', (string) $previous ); // phpcs:ignore WordPress.PHP.IniSet.Risky, Squiz.PHP.DiscouragedFunctions.Discouraged -- Restoring the PCRE backtrack limit this check lowered.
            }
            Text_Matcher::check_regex_bound( $checked['search'], false !== $previous );
        }
    }

    private static function regex_result_budget( string $subject, string $replace ): \Closure {
        $refs  = (int) preg_match_all( '/[\\\\$]\{?\d/', $replace );
        $bound = strlen( $subject );
        return static function ( array $match ) use ( $replace, $refs, &$bound ): string {
            $bound += strlen( $replace ) + $refs * max( array_map( 'strlen', $match ) ) - strlen( $match[0] );
            if ( $bound > self::MAX_RESULT_BYTES ) {
                throw new \InvalidArgumentException(
                    sprintf( 'The edit could make the field more than %d bytes, the most an edit may write. Replace fewer matches (max_replacements) or with shorter text.', self::MAX_RESULT_BYTES ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                );
            }
            return '';
        };
    }

    protected function lower_backtrack_limit() {
        return Text_Matcher::lower_backtrack_limit();
    }

    private function site_css_target( array $arguments ): ?array {
        $post = $this->target_post( $arguments );
        if ( null === $post || ! in_array( $post->post_type, self::SITE_CSS_TYPES, true ) ) {
            return null;
        }
        return array(
            'id'   => (int) $post->ID,
            'type' => $post->post_type,
        );
    }

    private function target_post( array $arguments ): ?object {
        try {
            $post = get_post( $this->parse_required_id( $arguments['id'] ?? null, 'id' ) );
        } catch ( \InvalidArgumentException $e ) {
            return null;
        }
        return is_object( $post ) ? $post : null;
    }

    private static function stored_settings_refusal( object $post ): ?string {
        $type   = (string) $post->post_type;
        $prefix = '';
        if ( 'revision' === $type ) {
            $parent_id = (int) $post->post_parent;
            if ( $parent_id <= 0 ) {
                return null;
            }
            wp_cache_delete( $parent_id, 'posts' );
            $parent = get_post( $parent_id );
            $type   = is_object( $parent ) ? (string) $parent->post_type : '';
            $prefix = 'a revision of ';
        }
        $refusal = self::stored_settings_sentence( (int) $post->ID, $type, $prefix );
        if ( null === $refusal ) {
            return null;
        }
        $owner = self::STORED_SETTINGS_TYPES[ $type ][0];
        if ( null === get_post_type_object( $type ) ) {
            $refusal .= sprintf( ' Edit it in %s once its type is registered.', $owner );
        } elseif ( 'WPForms' === $owner && '' === $prefix && Post_Type_Tool_Hint::may_reach( 'wp_ability_wpforms_update_field' ) ) {
            $refusal .= ' Change a field with wp_ability_wpforms_update_field.';
        } else {
            $refusal .= sprintf( ' Edit it in %s\'s own screens.', $owner );
        }
        return $refusal . ' Nothing was changed.';
    }

    public static function stored_settings_sentence( int $post_id, string $type, string $prefix = '' ): ?string {
        if ( ! isset( self::STORED_SETTINGS_TYPES[ $type ] ) ) {
            return null;
        }
        list( $owner, $what ) = self::STORED_SETTINGS_TYPES[ $type ];
        return sprintf( 'Post %1$d is %2$s%3$s, which only %4$s\'s own save keeps valid.', $post_id, $prefix, $what, $owner );
    }

    public static function unfiltered_save_refusal( object $post, string $doing, string $how, string $screen, string $task ): ?Detailed_Tool_Error {
        $sentence = self::stored_settings_sentence( (int) $post->ID, (string) $post->post_type );
        if ( null === $sentence || current_user_can( 'unfiltered_html' ) ) {
            return null;
        }
        return new Detailed_Tool_Error(
            sprintf( '%s %s as this account could break it; nothing was changed.', $sentence, $doing ),
            sprintf( '%s, which for an account that may not post unfiltered HTML rewrites any HTML in it, and that can leave those settings unreadable.%s Ask an account that may post unfiltered HTML (an administrator on a single site, a super admin on a network; none may while DISALLOW_UNFILTERED_HTML is set) to %s.', $how, '' === $screen ? '' : ' ' . $screen, $task )
        );
    }

    private static function as_text( $value ): string {
        return is_array( $value ) ? 'Array' : (string) $value;
    }

    private static function shown( string $value ): string {
        $json = (string) wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE );
        return (string) preg_replace_callback(
            '/(?<= ) |\x7f|&(?=#?[A-Za-z0-9]+;)/',
            static function ( array $match ): string {
                return sprintf( '\\u%04x', ord( $match[0] ) );
            },
            $json
        );
    }

    private function check_arguments( array $arguments ): array {
        $this->validate_required( $arguments, array( 'id', 'field', 'search' ) );
        if ( ! array_key_exists( 'replace', $arguments ) ) {
            throw new \InvalidArgumentException( 'Missing required parameters: replace' );
        }
        $post_id = $this->parse_required_id( $arguments['id'], 'id' );

        $field = self::as_text( $arguments['field'] );
        if ( ! in_array( $field, array( 'post_content', 'post_excerpt', 'post_title' ), true ) ) {
            throw new \InvalidArgumentException( 'field must be one of: post_content, post_excerpt, post_title' );
        }

        $search = self::as_text( $arguments['search'] );
        Text_Matcher::check_length( $search );

        $max = isset( $arguments['max_replacements'] ) ? (int) $arguments['max_replacements'] : -1;
        if ( 0 === $max ) {
            throw new \InvalidArgumentException( 'max_replacements must be -1 (unlimited) or a positive integer.' );
        }

        $expected = null;
        if ( isset( $arguments['expected_count'] ) ) {
            $expected = filter_var( $arguments['expected_count'], FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
            if ( false === $expected || is_bool( $arguments['expected_count'] ) ) {
                throw new \InvalidArgumentException( 'expected_count must be a positive integer: the number of times search must match.' );
            }
        }

        $replace = self::as_text( $arguments['replace'] );
        if ( empty( $arguments['regex'] ) && $search === $replace ) {
            throw new \InvalidArgumentException( 'search and replace are the same text, so the edit would change nothing. Nothing was changed.' );
        }

        $pattern = null;
        if ( ! empty( $arguments['regex'] ) ) {
            if ( ! Text_Matcher::regex_allowed() ) {
                throw new \InvalidArgumentException( 'Regex replacement is disabled on this site (filter: easy_mcp_ai_replace_in_post_allow_regex).' );
            }
            $pattern = Text_Matcher::pattern( $search );
        }

        return array(
            'post_id'  => $post_id,
            'field'    => $field,
            'search'   => $search,
            'replace'  => $replace,
            'max'      => $max,
            'expected' => $expected,
            'pattern'  => $pattern,
        );
    }

    public function execute( array $arguments ) {
        $checked = $this->check_arguments( $arguments );
        $post_id = $checked['post_id'];

        $post = get_post( $post_id );
        if ( ! $post ) {
            throw new \InvalidArgumentException( 'Post not found.' );
        }

        self::refuse_uneditable( $post );
        if ( Customizer_Changeset::POST_TYPE === $post->post_type ) {
            $this->refuse_switched_off_post_update( $post );
            throw new \InvalidArgumentException( sprintf( 'Post %d is a Customizer changeset: its content holds pending Customizer changes, which wp_replace_in_post does not edit. Change a Customizer setting with wp_update_theme_mod. Nothing was changed.', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        self::refuse_ungranted_theme_post( $post );
        $this->refuse_builder_owned_write( $post_id, 'post_content' === $checked['field'] );

        $lock = Layout_Lock::acquire_waiting( $post_id, static::LOCK_WAIT );
        try {
            return $this->edit( $checked, $lock );
        } finally {
            Layout_Lock::release( $post_id, $lock );
        }
    }

    private static function refuse_uneditable( object $post ): void {
        if ( 'custom_css' === $post->post_type ) {
            if ( ! current_user_can( 'customize' ) ) {
                throw new \RuntimeException( 'You do not have permission to edit this post.' );
            }
            Update_Custom_Css::assert_can_edit();
            return;
        }
        if ( Privacy_Requests::may_read( $post ) && current_user_can( 'edit_post', (int) $post->ID ) ) {
            return;
        }
        if ( Customizer_Changeset::POST_TYPE !== $post->post_type || ! current_user_can( 'customize' ) ) {
            throw new \RuntimeException( 'You do not have permission to edit this post.' );
        }
    }

    private static function refuse_ungranted_theme_post( object $post ): void {
        $refusal = Theme_Posts::refusal( (int) $post->ID, (string) $post->post_type );
        if ( null !== $refusal ) {
            throw $refusal;
        }
    }

    private static function builder_layout_edit( object $post, ?Layout_Adapter $adapter, bool $counted ): ?WPBakery_Text_Edit {
        if ( null === $adapter ) {
            return null;
        }
        $opened    = Builder_Registry::for_post( $post );
        $reachable = Post_Type_Tool_Hint::may_reach( 'wp_update_page_layout' ) && null !== $opened && $opened->id() === $adapter->id() && null === $adapter->edit_refusal( $post );
        $text_edit = $adapter instanceof WPBakery_Adapter ? new WPBakery_Text_Edit( $adapter ) : null;
        if ( null !== $text_edit && $text_edit->runs_here() ) {
            $refusal = $text_edit->refusal( $post, $counted, $reachable ? ' Or change one field of an element with wp_update_page_layout.' : '' );
            if ( null !== $refusal ) {
                throw $refusal;
            }
            return $text_edit;
        }
        $refusal = sprintf( 'Post %1$d is built with %2$s, whose layout is its content: a text replacement can break it. Nothing was changed.', (int) $post->ID, $adapter->label() )
            . ( $reachable ? ' Change its text with wp_update_page_layout.' : sprintf( ' Change it in %s.', $adapter->label() ) );
        throw new \InvalidArgumentException( $refusal ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function stored_content_note( string $saved, string $stored ): ?string {
        if ( $saved === $stored ) {
            return null;
        }
        foreach ( Builder_Registry::present() as $adapter ) {
            $note = $adapter instanceof Shortcode_Adapter ? $adapter->conversion_note( $saved, $stored ) : null;
            if ( null !== $note ) {
                return $note;
            }
        }
        return 'WordPress stored the content differently from what this edit saved: a plugin filter changed it, or it held HTML this account may not post. Read the post again to see what it holds.';
    }

    private function edit( array $checked, string $lock ): array {
        $post_id = $checked['post_id'];
        $field   = $checked['field'];
        $search  = $checked['search'];
        $replace = $checked['replace'];
        $max     = $checked['max'];

        wp_cache_delete( $post_id, 'posts' );
        wp_cache_delete( $post_id, 'post_meta' );
        $post = get_post( $post_id );
        if ( ! $post ) {
            throw new \InvalidArgumentException( 'Post not found.' );
        }

        $refusal = self::stored_settings_refusal( $post );
        if ( null !== $refusal ) {
            if ( ! current_user_can( 'edit_post', $post_id ) ) {
                throw new \RuntimeException( 'You do not have permission to edit this post.' );
            }
            throw new \InvalidArgumentException( $refusal ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        self::refuse_uneditable( $post );
        $layout_edit = null;
        if ( 'post_content' === $field ) {
            $this->refuse_builder_owned_write( $post_id, true );
            $layout_edit = self::builder_layout_edit( $post, Builder_Registry::layout_in_content( $post ), null !== $checked['expected'] );
        }

        $subject = (string) $post->{$field};
        $before_len = strlen( $subject );
        if ( $before_len > self::MAX_SUBJECT_BYTES ) {
            throw new \InvalidArgumentException(
                sprintf( 'Field is too large for in-place replacement (%d bytes; max %d).', $before_len, self::MAX_SUBJECT_BYTES ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
        if ( null !== $checked['pattern'] && $before_len > self::MAX_REGEX_SUBJECT_BYTES ) {
            throw new \InvalidArgumentException(
                sprintf( 'Field is too large for a regular expression (%d bytes; max %d). Send the exact text with regex: false, which edits fields up to %d bytes.', $before_len, self::MAX_REGEX_SUBJECT_BYTES, self::MAX_SUBJECT_BYTES ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }

        if ( null !== $checked['pattern'] ) {
            $pattern = $checked['pattern'];

            $previous_backtrack = ini_get( 'pcre.backtrack_limit' );
            $lowered            = $this->lower_backtrack_limit();
            Text_Matcher::check_regex_bound( $search, false !== $lowered );

            $limit  = $max > 0 ? $max : -1;
            $count  = 0;
            $found  = 0;
            try {
                $result  = null;
                $matches = preg_match_all( $pattern, $subject );
                if ( false !== $matches ) {
                    $found = $matches;
                    self::check_found( $found, $checked, $subject, $post_id );
                    if ( null !== preg_replace_callback( $pattern, self::regex_result_budget( $subject, $replace ), $subject, $limit ) ) {
                        $result = preg_replace( $pattern, $replace, $subject, $limit, $count );
                    }
                }
            } finally {
                if ( false !== $previous_backtrack ) {
                    @ini_set( 'pcre.backtrack_limit', (string) $previous_backtrack ); // phpcs:ignore WordPress.PHP.IniSet.Risky, Squiz.PHP.DiscouragedFunctions.Discouraged -- Restoring previous PCRE backtrack limit.
                }
            }

            if ( null === $result ) {
                $err = preg_last_error();
                if ( PREG_BACKTRACK_LIMIT_ERROR === $err ) {
                    throw new \RuntimeException( 'Regex hit the backtracking limit; simplify the pattern.' );
                }
                if ( defined( 'PREG_BAD_UTF8_ERROR' ) && PREG_BAD_UTF8_ERROR === $err ) {
                    throw new \RuntimeException( 'Post field contains invalid UTF-8 sequences; use literal mode or repair the post content first.' );
                }
                throw new \RuntimeException( 'Regex replacement failed (preg_last_error=' . (int) $err . ').' );
            }
            $new_value = $result;
            $replacements_count = $count;
        } else {
            $found = '' === $search ? 0 : substr_count( $subject, $search );
            self::check_found( $found, $checked, $subject, $post_id );
            $replaced = $max > 0 ? min( $found, $max ) : $found;
            $new_len  = $before_len + $replaced * ( strlen( $replace ) - strlen( $search ) );
            if ( $new_len > self::MAX_RESULT_BYTES ) {
                throw new \InvalidArgumentException(
                    sprintf( 'The edit would make the field %d bytes; the most an edit may write is %d. Replace fewer matches (max_replacements) or with shorter text.', $new_len, self::MAX_RESULT_BYTES ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                );
            }
            if ( $max > 0 ) {
                $new_value = $this->str_replace_limited( $search, $replace, $subject, $max, $replacements_count );
            } else {
                $count     = 0;
                $new_value = str_replace( $search, $replace, $subject, $count );
                $replacements_count = $count;
            }
        }

        $reply = array(
            'id'                    => $post_id,
            'field'                 => $field,
            'changed'               => false,
            'matches_found'         => $found,
            'replacements_count'    => $replacements_count,
            'content_length_before' => $before_len,
            'content_length_after'  => $before_len,
        );
        if ( $new_value === $subject ) {
            return $reply + self::content_hash( $field, $subject, $post_id );
        }

        $blocks = array();
        if ( 'post_content' === $field ) {
            $inspection = Block_Structure_Guard::inspect( $subject, $new_value );
            if ( null !== $inspection['refusal'] ) {
                throw $inspection['refusal'];
            }
            $blocks = $inspection['changed'];
            $reply += $this->refuse_broken_vendor_blocks( $new_value, $post_id );
            if ( null !== $layout_edit ) {
                $layout_edit->check( $post_id, $subject, $new_value );
            }
        }

        if ( ! Layout_Lock::holds( $post_id, $lock ) ) {
            throw new \RuntimeException( sprintf( 'This edit of post %d ran longer than %d seconds and another edit took over, so nothing was saved. Call again.', $post_id, Layout_Lock::TTL ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        $this->refuse_switched_off_post_update( get_post( $post_id ), true );

        $saved_content = 'post_content' === $field ? $new_value : (string) $post->post_content;

        $update = array(
            'ID'            => $post_id,
            $field          => $new_value,
            'page_template' => null,
        );
        $updated = Mailster_Campaigns::while_held(
            $post_id,
            static function () use ( $update ) {
                return wp_update_post( wp_slash( $update ), true );
            }
        );
        if ( is_wp_error( $updated ) ) {
            throw new \RuntimeException( $updated->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        $css_warning = null !== $layout_edit ? $layout_edit->rebuild_css( $post_id ) : null;
        $this->invalidate_post_cache( $post_id );

        $after_post = get_post( $post_id );
        $stored     = $after_post ? (string) $after_post->{$field} : $new_value;

        $content_note = $after_post ? self::stored_content_note( $saved_content, (string) $after_post->post_content ) : null;
        $warnings     = array_values( array_filter( array( $css_warning, $content_note ) ) );
        if ( array() !== $warnings ) {
            $reply['warnings'] = $warnings;
        }

        $reply['changed']              = $stored !== $subject;
        $reply['content_length_after'] = strlen( $stored );
        if ( $reply['changed'] && $stored !== $new_value && 'post_content' === $field ) {
            $blocks = Block_Structure_Guard::inspect( $subject, $stored )['changed'];
        }
        if ( $reply['changed'] && array() !== $blocks ) {
            $reply['blocks_changed'] = $blocks;
        }
        return $reply + self::content_hash( $field, $stored, $post_id );
    }

    private static function content_hash( string $field, string $value, int $post_id ): array {
        return 'post_content' === $field ? Content_Hash::of( $value ) : Content_Hash::of_post( $post_id, false );
    }

    private static function check_found( int $found, array $checked, string $subject, int $post_id ): void {
        if ( 0 === $found ) {
            $encoded = null === $checked['pattern'] ? htmlspecialchars( $checked['search'], ENT_NOQUOTES | ENT_HTML5, 'UTF-8', false ) : $checked['search'];
            if ( $encoded !== $checked['search'] && false !== strpos( $subject, $encoded ) ) {
                throw new \RuntimeException( sprintf( 'search matched nothing in %s, so nothing was changed. The text is stored with HTML entities: in search, write < as &lt;, > as &gt;, and & as &amp; unless it starts an entity.', $checked['field'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $percent = null === $checked['pattern'] ? rawurlencode( $checked['search'] ) : $checked['search'];
            if ( $percent !== $checked['search'] && false !== strpos( $subject, $percent ) ) {
                throw new \RuntimeException( sprintf( 'search matched nothing in %s, so nothing was changed. The text is stored percent-encoded: write search and replace that way (https://a.b/ is https%%3A%%2F%%2Fa.b%%2F).', $checked['field'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            throw new \RuntimeException( sprintf( 'search matched nothing in %s of post %d, so nothing was changed.', $checked['field'], $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( null !== $checked['expected'] && $checked['expected'] !== $found ) {
            throw new \RuntimeException( sprintf( 'expected_count is %d but search matched %d %s in %s of post %d, so nothing was changed.', $checked['expected'], $found, 1 === $found ? 'time' : 'times', $checked['field'], $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private function str_replace_limited( $needle, $replacement, $haystack, $max, &$count ) {
        $count = 0;
        if ( '' === $needle ) {
            return $haystack;
        }
        $needle_len = strlen( $needle );
        $offset     = 0;
        $result     = '';
        while ( $count < $max ) {
            $pos = strpos( $haystack, $needle, $offset );
            if ( false === $pos ) {
                break;
            }
            $result .= substr( $haystack, $offset, $pos - $offset ) . $replacement;
            $offset  = $pos + $needle_len;
            ++$count;
        }
        $result .= substr( $haystack, $offset );
        return $result;
    }
}
