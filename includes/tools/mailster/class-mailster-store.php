<?php

namespace Easy_MCP_AI\Tools\Mailster;

use Easy_MCP_AI\Html_Loss;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Admin_Ajax_Handler;
use Easy_MCP_AI\Tools\Mailster_Campaigns;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Mailster_Store {

    const NOTHING_CHANGED = 'Nothing was changed.';

    const DATABASE_REFUSED = 'The campaign could not be saved: the database refused a statement.';

    const STATUSES = array(
        'draft'    => 'draft',
        'pending'  => 'pending',
        'paused'   => 'paused',
        'queued'   => 'scheduled',
        'active'   => 'sending',
        'finished' => 'sent',
    );

    const TEXT_SETTINGS = array( 'subject', 'preheader', 'template', 'file', 'from_name', 'from_email', 'reply_to', 'editor_height' );

    const SWITCHES = array( 'webversion', 'track_opens', 'track_clicks', 'autoplaintext', 'timezone' );

    const ON_OFF = array( 'webversion', 'track_opens', 'track_clicks', 'autoplaintext', 'timezone', 'ignore_lists', 'auto_post_thumbnail' );

    const DERIVED = array( 'head', 'active' );

    const NOT_COPIED = array( 'active', 'date', 'timestamp', 'parent_id', 'finished', 'sent', 'error' );

    const METHODS = array(
        'campaigns' => array( 'meta', 'meta_defaults', 'duplicate', 'get_subscribers', 'get_template_by_slug', 'get_sent', 'get_opens', 'get_clicks', 'get_unsubscribes', 'get_bounces' ),
        'lists'     => array( 'get' ),
        'templates' => array( 'get_templates', 'get_files' ),
        'ajax'      => array( 'call_method' ),
    );

    public static function require_available(): void {
        if ( ! function_exists( 'mailster' ) || ! Mailster_Campaigns::owns( Mailster_Campaigns::POST_TYPE ) || ! \post_type_exists( Mailster_Campaigns::POST_TYPE ) ) {
            throw self::refusal( 'Mailster is not active on this site.' );
        }
        if ( ! function_exists( 'mailster_option' ) || ! method_exists( \mailster(), 'sanitize_content' ) ) {
            throw self::refusal( 'This version of Mailster has no mailster_option() or no mailster()->sanitize_content(), which these tools call.' );
        }
        foreach ( self::METHODS as $part => $methods ) {
            foreach ( $methods as $method ) {
                if ( ! is_object( \mailster( $part ) ) || ! method_exists( \mailster( $part ), $method ) ) {
                    throw self::refusal( sprintf( 'This version of Mailster has no %s()->%s(), which these tools call.', $part, $method ) );
                }
            }
        }
    }

    public static function refusal( string $message ): Detailed_Runtime_Error {
        return Detailed_Runtime_Error::for_validation( $message . ' ' . self::NOTHING_CHANGED );
    }

    public static function sees_others(): bool {
        return \current_user_can( 'edit_others_newsletters' );
    }

    public static function require_campaign( int $id ): array {
        self::require_available();
        $campaign = self::fresh( $id );
        if ( null === $campaign || ! isset( self::STATUSES[ $campaign['post']->post_status ] ) || null !== ( $campaign['meta']['autoresponder'] ?? null ) ) {
            throw self::refusal( sprintf( 'Mailster has no campaign %d; its automated emails and trashed campaigns are not reached here.%s', $id, Post_Type_Tool_Hint::may_reach( 'wp_mailster_list_campaigns' ) ? ' wp_mailster_list_campaigns lists the campaigns.' : '' ) );
        }
        if ( ! \current_user_can( 'edit_post', $id ) || ( \get_current_user_id() !== (int) $campaign['post']->post_author && ! self::sees_others() ) ) {
            throw self::refusal( sprintf( 'Your account may not edit Mailster campaign %d.', $id ) );
        }
        return $campaign;
    }

    private static function fresh( int $id ): ?array {
        self::forget( $id );
        return self::read( $id );
    }

    private static function read( int $id ): ?array {
        $post = \get_post( $id );
        if ( ! is_object( $post ) || Mailster_Campaigns::POST_TYPE !== $post->post_type ) {
            return null;
        }
        return array(
            'post' => $post,
            'meta' => (array) ( \mailster( 'campaigns' )->meta( $id ) ?? \mailster( 'campaigns' )->meta_defaults() ),
        );
    }

    private static function forget( int $id ): void {
        \wp_cache_delete( $id, 'posts' );
        self::forget_settings( $id );
    }

    private static function forget_settings( int $id ): void {
        \wp_cache_delete( $id, 'post_meta' );
        \wp_cache_delete( 'campaign_meta', 'mailster' );
    }

    public static function require_draft( array $campaign ): void {
        if ( 'draft' !== $campaign['post']->post_status ) {
            throw self::refusal( sprintf( 'Mailster campaign %d is not a draft (%s), and only drafts are changed here.%s', $campaign['post']->ID, self::status( $campaign['post'] ), Post_Type_Tool_Hint::may_reach( 'wp_mailster_duplicate_campaign' ) ? ' Copy it to a new draft with wp_mailster_duplicate_campaign.' : '' ) );
        }
    }

    public static function require_version( array $campaign, $sent ): void {
        if ( self::version( $campaign ) !== $sent ) {
            throw self::refusal( sprintf( 'Mailster campaign %d was changed since that version was read.%s', $campaign['post']->ID, Post_Type_Tool_Hint::may_reach( 'wp_mailster_get_campaign' ) ? ' Read it again with wp_mailster_get_campaign.' : '' ) );
        }
    }

    public static function version( array $campaign ): string {
        $post = $campaign['post'];
        return hash( 'sha256', serialize( array( $post->post_status, $post->post_author, $post->post_title, $post->post_content, $post->post_excerpt, $campaign['meta'] ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
    }

    public static function status( object $post ): string {
        return self::STATUSES[ $post->post_status ] ?? $post->post_status;
    }

    public static function edit_url( int $id ): string {
        return \admin_url( 'post.php?post=' . $id . '&action=edit' );
    }

    public static function list_ids( array $meta ): array {
        $ids = array_values( array_unique( array_map( 'intval', array_filter( (array) ( $meta['lists'] ?? array() ), 'is_numeric' ) ) ) );
        sort( $ids );
        return $ids;
    }

    public static function list_names(): array {
        $names = array();
        foreach ( (array) \mailster( 'lists' )->get() as $list ) {
            $names[ (int) $list->ID ] = (string) $list->name;
        }
        return $names;
    }

    public static function templates(): array {
        $templates = array();
        foreach ( (array) \mailster( 'templates' )->get_templates( true ) as $slug ) {
            $templates[ (string) $slug ] = (array) \mailster( 'templates' )->get_files( $slug );
        }
        return $templates;
    }

    public static function template_values( string $slug, string $file ): array {
        $templates = self::templates();
        if ( ! isset( $templates[ $slug ][ $file ] ) ) {
            $hint = Post_Type_Tool_Hint::may_reach( 'wp_mailster_list_templates' ) ? ' wp_mailster_list_templates lists them.' : '';
            throw self::refusal( ( isset( $templates[ $slug ] ) ? sprintf( 'Mailster\'s template "%s" has no file "%s".', $slug, $file ) : sprintf( 'Mailster has no template "%s".', $slug ) ) . $hint );
        }
        $html = (string) \mailster( 'campaigns' )->get_template_by_slug( $slug, $file, false, false );
        if ( '' === trim( $html ) ) {
            throw self::refusal( sprintf( 'Mailster could not read its template "%s" (%s).', $slug, $file ) );
        }
        return array(
            'template' => $slug,
            'file'     => $file,
            'html'     => $html,
        );
    }

    public static function send_test( array $campaign, string $to ): void {
        $id      = (int) $campaign['post']->ID;
        $form    = array(
            'post_ID'       => $id,
            'mailster_data' => self::settings( $campaign['meta'], $campaign['post']->post_content ) + array( 'autoresponder' => array( 'issue' => 1 ) ),
        );
        $handler = array( \mailster( 'ajax' ), 'call_method' );
        $hook    = 'wp_ajax_mailster_send_test';
        $hooked  = false !== \has_action( $hook, $handler );
        if ( ! $hooked ) {
            \add_action( $hook, $handler );
        }
        try {
            $reply = Admin_Ajax_Handler::run(
                static function () use ( $hook ): void {
                    \do_action( $hook );
                },
                array(
                    '_POST'    => \wp_slash(
                        array(
                            'to'        => $to,
                            'formdata'  => http_build_query( $form, '', '&' ),
                            'content'   => $campaign['post']->post_content,
                            'head'      => $form['mailster_data']['head'],
                            'plaintext' => $campaign['post']->post_excerpt,
                        )
                    ),
                    '_REQUEST' => array(
                        'id'       => $id,
                        '_wpnonce' => \wp_create_nonce( 'mailster_nonce' ),
                    ),
                ),
                "Mailster's send_test"
            );
        } finally {
            if ( ! $hooked ) {
                \remove_action( $hook, $handler );
            }
        }
        $answer = json_decode( $reply['output'], true );
        if ( ! is_array( $answer ) || true !== ( $answer['success'] ?? null ) ) {
            $said = trim( \wp_strip_all_tags( (string) ( $answer['data']['msg'] ?? '' ) ) );
            throw new \RuntimeException( 'The test was not sent. ' . ( '' === $said ? 'Mailster gave no reason.' : 'Mailster says: ' . $said ) );
        }
    }

    public static function prepared_html( string $html ): string {
        return (string) \wp_unslash( \mailster()->sanitize_content( \wp_slash( $html ), \wp_slash( self::head( $html ) ) ) );
    }

    private static function head( string $html ): string {
        return 1 === preg_match( '#^.*?<head[^>]*>.*?</head>#is', $html, $found ) ? $found[0] : '';
    }

    public static function lost_markup( string $before, string $after ): ?string {
        $lost = Html_Loss::lost( $before, $after );
        return array() === $lost ? null : Html_Loss::listed( $lost );
    }

    public static function add( array $values ): array {
        return self::added(
            static function () use ( $values ) {
                return \wp_insert_post(
                    \wp_slash(
                        array(
                            'post_type'   => Mailster_Campaigns::POST_TYPE,
                            'post_status' => 'draft',
                            'post_title'  => $values['title'],
                        )
                    ),
                    true
                );
            },
            'WordPress could not add the campaign',
            static function ( array $draft ) use ( $values ): array {
                return self::write( $draft, $values );
            }
        );
    }

    public static function duplicate( array $campaign, array $values ): array {
        $post  = $campaign['post'];
        $texts = array(
            'post_title'   => $values['title'] ?? self::numbered( $post->post_title ),
            'post_content' => $post->post_content,
            'post_excerpt' => $post->post_excerpt,
        );
        $meta  = array_intersect_key( $values, array( 'subject' => 1 ) ) + array_diff_key( $campaign['meta'], array_flip( self::NOT_COPIED ) );
        return self::added(
            static function () use ( $post, $texts, $meta ) {
                try {
                    return \mailster( 'campaigns' )->duplicate( $post->ID, \wp_slash( $texts ), \wp_slash( $meta ) );
                } finally {
                    \kses_init();
                }
            },
            sprintf( 'Mailster could not copy campaign %d', $post->ID ),
            static function ( array $copy ) use ( $texts, $meta ): array {
                $lost = self::changed_settings( array_diff_key( $meta, array( 'lists' => 1 ) ), $copy['meta'] );
                if ( self::list_ids( $meta ) !== self::list_ids( $copy['meta'] ) ) {
                    $lost[] = 'lists';
                }
                foreach ( $texts as $field => $text ) {
                    if ( $copy['post']->$field !== $text ) {
                        $lost[] = $field;
                    }
                }
                self::refuse_lost( $lost );
                return $copy;
            }
        );
    }

    private static function numbered( string $title ): string {
        if ( 1 === preg_match( '# \((\d+)\)$#', $title, $number ) ) {
            return substr( $title, 0, -strlen( $number[0] ) ) . sprintf( ' (%d)', $number[1] + 1 );
        }
        return '' === $title ? '' : $title . ' (2)';
    }

    private static function added( callable $add, string $failed, callable $settle ): array {
        $id = 0;
        try {
            return self::in_transaction(
                static function () use ( $add, $failed, $settle, &$id ): array {
                    $made = $add();
                    if ( ! is_int( $made ) || $made < 1 ) {
                        throw new \RuntimeException( $failed . ( \is_wp_error( $made ) ? ': ' . $made->get_error_message() : '' ) );
                    }
                    $id    = $made;
                    $draft = self::fresh( $id );
                    if ( null === $draft ) {
                        throw new \RuntimeException( 'The new campaign could not be read back.' );
                    }
                    return $settle( $draft );
                }
            );
        } catch ( \Throwable $error ) {
            self::forget( $id );
            $left = 0 !== $id && null !== \get_post( $id ) && ! \wp_delete_post( $id, true );
            throw Detailed_Runtime_Error::for_validation( rtrim( $error->getMessage(), '.' ) . '. ' . ( $left ? sprintf( 'Its draft %d could not be removed.', $id ) : self::NOTHING_CHANGED ) );
        }
    }

    public static function save( array $campaign, array $changes ): array {
        try {
            return self::store( $campaign, $changes );
        } catch ( \Throwable $failed ) {
            $left = self::fresh( (int) $campaign['post']->ID );
            throw Detailed_Runtime_Error::for_validation( rtrim( $failed->getMessage(), '.' ) . '. ' . ( null !== $left && self::version( $left ) === self::version( $campaign ) ? self::NOTHING_CHANGED : 'Read the campaign again before another change.' ) );
        }
    }

    private static function store( array $campaign, array $changes ): array {
        return self::in_transaction(
            static function () use ( $campaign, $changes ): array {
                $id = (int) $campaign['post']->ID;
                if ( ! Mailster_Campaigns::lock( $id ) ) {
                    throw new \RuntimeException( self::DATABASE_REFUSED );
                }
                self::forget_settings( $id );
                $now = self::read( $id );
                if ( null === $now || self::version( $now ) !== self::version( $campaign ) ) {
                    throw new \RuntimeException( sprintf( 'Mailster campaign %d was changed while this call ran.', $id ) );
                }
                return self::write( $campaign, $changes );
            }
        );
    }

    private static function in_transaction( callable $work ): array {
        global $wpdb;
        try {
            self::run( 'START TRANSACTION' );
            $done = $work();
            self::run( 'COMMIT' );
            return $done;
        } catch ( \Throwable $failed ) {
            $wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            throw $failed;
        }
    }

    private static function run( string $sql ): void {
        global $wpdb;
        if ( false === $wpdb->query( $sql ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
            throw new \RuntimeException( self::DATABASE_REFUSED );
        }
    }

    private static function write( array $campaign, array $changes ): array {
        $id     = (int) $campaign['post']->ID;
        $title  = $changes['title'] ?? $campaign['post']->post_title;
        $html   = $changes['html'] ?? $campaign['post']->post_content;
        $before = array_diff_key( $changes, array_flip( array( 'title', 'html' ) ) ) + $campaign['meta'];
        $post   = $GLOBALS['post'] ?? null;
        $sent   = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
        try {
            $GLOBALS['post'] = $campaign['post']; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
            $_POST           = self::form( $before, $html );
            $saved           = \wp_update_post(
                \wp_slash(
                    array(
                        'ID'           => $id,
                        'post_title'   => $title,
                        'post_content' => $html,
                    )
                ),
                true
            );
        } finally {
            $_POST           = $sent;
            $GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
            \kses_init();
        }
        if ( \is_wp_error( $saved ) ) {
            throw new \RuntimeException( 'WordPress could not save the campaign: ' . $saved->get_error_message() );
        }
        $stored = self::fresh( $id );
        if ( null === $stored || 'draft' !== $stored['post']->post_status ) {
            throw new \RuntimeException( 'The campaign is no draft after the save.' );
        }
        $lost = self::changed_settings( $before, $stored['meta'] );
        if ( $title !== $stored['post']->post_title ) {
            $lost[] = 'title';
        }
        if ( null !== self::lost_markup( self::prepared_html( $html ), $stored['post']->post_content ) ) {
            $lost[] = 'html';
        }
        self::refuse_lost( $lost );
        return $stored;
    }

    private static function refuse_lost( array $lost ): void {
        if ( array() !== $lost ) {
            throw new \RuntimeException( 'Mailster would not store the campaign as asked. What it changes: ' . implode( ', ', $lost ) );
        }
    }

    private static function form( array $meta, string $html ): array {
        $form = array(
            'mailster_data' => self::settings( $meta, $html ),
            'draft'         => '1',
        );
        if ( ! empty( $meta['auto_post_thumbnail'] ) ) {
            $form['auto_post_thumbnail'] = '1';
        }
        return \wp_slash( $form );
    }

    private static function settings( array $meta, string $html ): array {
        $settings = array( 'head' => self::head( $html ) );
        foreach ( self::TEXT_SETTINGS as $name ) {
            $settings[ $name ] = (string) ( $meta[ $name ] ?? '' );
        }
        foreach ( self::SWITCHES as $name ) {
            if ( ! empty( $meta[ $name ] ) ) {
                $settings[ $name ] = '1';
            }
        }
        $chosen = array(
            'lists'        => $meta['lists'] ?? array(),
            'ignore_lists' => empty( $meta['ignore_lists'] ) ? '' : '1',
            'conditions'   => $meta['list_conditions'] ?? array(),
            'attachments'  => $meta['attachments'] ?? array(),
        );
        return $settings + array_filter( $chosen );
    }

    private static function changed_settings( array $meant, array $stored ): array {
        $changed = array();
        foreach ( $meant as $name => $value ) {
            $now  = $stored[ $name ] ?? null;
            $same = in_array( $name, self::ON_OFF, true ) ? empty( $value ) === empty( $now ) : self::comparable( $value ) === self::comparable( $now );
            if ( ! $same && ! in_array( $name, self::DERIVED, true ) ) {
                $changed[] = $name;
            }
        }
        return $changed;
    }

    private static function comparable( $value ) {
        if ( ! is_array( $value ) ) {
            return is_scalar( $value ) ? (string) $value : '';
        }
        return array() === $value ? '' : array_map( array( __CLASS__, 'comparable' ), $value );
    }
}
