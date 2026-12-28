<?php

namespace Easy_MCP_AI\Tools\Newsletter;

use Easy_MCP_AI\Database_Read;
use Easy_MCP_AI\Html_Loss;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Newsletter_Store {

    const NOTHING_CHANGED = 'Nothing was changed.';

    const TYPE = 'message';

    const DRAFT = 'new';

    const SUBJECT_LENGTH = 250;

    const EDITORS = array(
        0 => 'visual',
        1 => 'html',
        2 => 'composer',
    );

    const TABLES = array( 'NEWSLETTER_EMAILS_TABLE', 'NEWSLETTER_USERS_TABLE', 'NEWSLETTER_SENT_TABLE', 'NEWSLETTER_STATS_TABLE' );

    const METHODS = array( 'get_email', 'save_email', 'get_lists', 'get_test_users', 'get_user', 'get_dummy_user', 'get_token', 'get_mailer', 'get_option', 'get_main_option', 'get_email_status_slug', 'is_html_allowed', 'send' );

    public static function plugin(): object {
        return \Newsletter::instance();
    }

    private static function unavailable(): ?string {
        if ( ! class_exists( 'Newsletter', false ) ) {
            return 'The Newsletter Plugin is not active on this site.';
        }
        foreach ( self::TABLES as $table ) {
            if ( ! defined( $table ) ) {
                return sprintf( 'This version of The Newsletter Plugin does not define %s, the table these tools read.', $table );
            }
        }
        foreach ( self::METHODS as $method ) {
            if ( ! method_exists( 'Newsletter', $method ) ) {
                return sprintf( 'This version of The Newsletter Plugin has no %s(), which these tools call.', $method );
            }
        }
        return null;
    }

    public static function require_access(): void {
        $missing = self::unavailable();
        if ( null !== $missing ) {
            throw self::refusal( $missing );
        }
        $admitted = array_merge( array( 'administrator' ), (array) self::plugin()->get_main_option( 'roles' ) );
        if ( ! ( \is_multisite() && \is_super_admin() ) && array() === array_intersect( $admitted, (array) \wp_get_current_user()->roles ) ) {
            throw self::refusal( 'The Newsletter Plugin does not admit this account: it is no administrator and none of its roles is ticked under "Allowed roles" in the plugin\'s settings.' );
        }
    }

    public static function refusal( string $message ): Detailed_Runtime_Error {
        return Detailed_Runtime_Error::for_validation( $message . ' ' . self::NOTHING_CHANGED );
    }

    public static function require_newsletter( int $id ): object {
        $email = self::asked(
            static function () use ( $id ) {
                return self::plugin()->get_email( $id );
            }
        );
        if ( ! is_object( $email ) || self::TYPE !== $email->type ) {
            throw self::refusal( sprintf( 'The Newsletter Plugin has no newsletter %d.%s', $id, Post_Type_Tool_Hint::may_reach( 'wp_newsletter_list_newsletters' ) ? ' wp_newsletter_list_newsletters lists them.' : '' ) );
        }
        return $email;
    }

    public static function require_draft( object $email ): void {
        if ( self::DRAFT !== $email->status ) {
            throw self::refusal( sprintf( 'Newsletter %d is not a draft (%s), and only drafts are changed here.%s', $email->id, self::status( $email ), Post_Type_Tool_Hint::may_reach( 'wp_newsletter_duplicate_newsletter' ) ? ' Copy it to a new draft with wp_newsletter_duplicate_newsletter.' : '' ) );
        }
    }

    public static function require_version( object $email, $sent ): void {
        if ( self::version( $email ) !== $sent ) {
            throw self::refusal( sprintf( 'Newsletter %d was changed since that version was read.%s', $email->id, Post_Type_Tool_Hint::may_reach( 'wp_newsletter_get_newsletter' ) ? ' Read it again with wp_newsletter_get_newsletter.' : '' ) );
        }
    }

    public static function version( object $email ): string {
        return hash( 'sha256', (string) \wp_json_encode( array( $email->status, $email->editor, $email->subject, $email->message, $email->message_text, $email->options, $email->track, $email->updated ) ) );
    }

    public static function status( object $email ): string {
        $status = (string) self::plugin()->get_email_status_slug( $email );
        return self::DRAFT === $status ? 'draft' : $status;
    }

    public static function editor( object $email ): string {
        return isset( $email->options['composer'] ) ? 'composer' : ( self::EDITORS[ (int) $email->editor ] ?? 'visual' );
    }

    public static function edit_url( object $email ): string {
        $pages = array(
            'composer' => 'newsletter_emails_composer',
            'html'     => 'newsletter_emails_editorhtml',
            'visual'   => 'newsletter_emails_editortinymce',
        );
        $page  = self::DRAFT === $email->status ? $pages[ self::editor( $email ) ] : 'newsletter_emails_edit';
        return \admin_url( 'admin.php?page=' . $page . '&id=' . (int) $email->id );
    }

    public static function checked_subject( $sent ): string {
        if ( ! is_string( $sent ) || '' === trim( $sent ) ) {
            throw self::refusal( '`subject` must be text and not empty.' );
        }
        $subject = trim( $sent );
        if ( \wp_strip_all_tags( $subject ) !== $subject ) {
            throw self::refusal( '`subject` must be plain text: The Newsletter Plugin removes HTML tags from it, and reads "<" before a letter or a digit as a tag.' );
        }
        if ( mb_strlen( $subject, 'UTF-8' ) > self::SUBJECT_LENGTH ) {
            throw self::refusal( sprintf( '`subject` has %d characters; The Newsletter Plugin keeps %d.', mb_strlen( $subject, 'UTF-8' ), self::SUBJECT_LENGTH ) );
        }
        self::refuse_lost_characters( $subject, 'subject' );
        return $subject;
    }

    public static function checked_body( $sent, string $argument ): string {
        if ( ! is_string( $sent ) ) {
            throw self::refusal( sprintf( '`%s` must be text.', $argument ) );
        }
        self::refuse_lost_characters( $sent, $argument );
        if ( self::plugin()->is_html_allowed() ) {
            return $sent;
        }
        $kept = \wp_kses_post( $sent );
        $lost = Html_Loss::lost( $sent, $kept );
        if ( array() !== $lost ) {
            throw self::refusal( sprintf( 'Saving would remove %s from `%s`: %s.', Html_Loss::listed( $lost ), $argument, Html_Loss::short_reason() ) );
        }
        return $kept;
    }

    public static function refuse_empty_html( string $html ): void {
        if ( '' === trim( $html ) ) {
            throw self::refusal( '`html` must not be empty.' );
        }
    }

    private static function refuse_lost_characters( string $text, string $argument ): void {
        global $wpdb;
        if ( 0 !== strpos( (string) $wpdb->charset, 'utf8mb4' ) && 1 === preg_match( '/[\x{10000}-\x{10FFFF}]/u', $text ) ) {
            throw self::refusal( sprintf( '`%s` has emoji or other four-byte characters, which this site\'s database connection (%s) does not store.', $argument, $wpdb->charset ) );
        }
    }

    public static function add( array $values ): object {
        $columns = array(
            'status'  => self::DRAFT,
            'type'    => self::TYPE,
            'token'   => self::plugin()->get_token(),
            'send_on' => time(),
        ) + Newsletter_Audience::of( $values['options'], $values['query'] ?? '', $values['preferences'] ?? '' )->columns() + $values;
        return self::in_transaction(
            static function () use ( $columns ): object {
                return self::saved( $columns, $columns['message'] );
            }
        );
    }

    public static function save( object $email, array $changes ): object {
        return self::in_transaction(
            static function () use ( $email, $changes ): object {
                global $wpdb;
                $id    = (int) $email->id;
                $found = self::run( $wpdb->prepare( 'SELECT id FROM ' . NEWSLETTER_EMAILS_TABLE . ' WHERE id = %d FOR UPDATE', $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
                if ( 1 !== $found || self::version( self::require_newsletter( $id ) ) !== self::version( $email ) ) {
                    throw self::refusal( sprintf( 'Newsletter %d was changed, or its sending began, while this call ran.', $id ) );
                }
                return self::saved(
                    array(
                        'id'      => $id,
                        'updated' => max( time(), (int) $email->updated + 1 ),
                    ) + $changes,
                    $changes['message'] ?? null
                );
            }
        );
    }

    private static function in_transaction( callable $save ): object {
        global $wpdb;
        try {
            self::run( 'START TRANSACTION' );
            $saved = $save();
            self::run( 'COMMIT' );
        } catch ( \Throwable $failed ) {
            $wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            throw $failed;
        }
        return $saved;
    }

    private static function run( string $sql ): int {
        global $wpdb;
        $answer = $wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
        if ( false === $answer ) {
            throw new \RuntimeException( 'The newsletter could not be saved: the database refused a statement. Read the newsletters again before another change.' );
        }
        return (int) $answer;
    }

    private static function saved( array $values, ?string $message ): object {
        global $wpdb;
        try {
            $saved = self::plugin()->save_email( $values );
        } catch ( \Error $failed ) {
            if ( '' === $wpdb->last_error ) {
                throw $failed;
            }
            $saved = null;
        }
        if ( \is_wp_error( $saved ) ) {
            throw new \RuntimeException( sprintf( 'The Newsletter Plugin could not save the newsletter%s. Its text was not changed.', '' !== $saved->get_error_message() ? ': ' . $saved->get_error_message() : '' ) );
        }
        if ( ! isset( $saved->id ) ) {
            throw new \RuntimeException( 'The Newsletter Plugin could not read the newsletter back after saving it, so the save was undone where the database can. Read the newsletters again before another change.' );
        }
        $email = self::require_newsletter( (int) $saved->id );
        if ( null !== $message && class_exists( 'Newsletter\\Logs' ) ) {
            \Newsletter\Logs::add( 'newsletter-version-' . $email->id, gmdate( 'Y-m-d H:i:s' ), 0, (string) $email->message );
        }
        return $email;
    }

    public static function test_users(): array {
        return array_values(
            (array) self::asked(
                static function () {
                    return self::plugin()->get_test_users();
                }
            )
        );
    }

    public static function asked( callable $read ) {
        global $wpdb;
        $suppressed = $wpdb->suppress_errors( true );
        try {
            $statement = new Database_Read( $wpdb );
            $answer    = $read();
            $failed    = $statement->failed();
        } finally {
            $wpdb->suppress_errors( $suppressed );
        }
        if ( $failed ) {
            throw new \RuntimeException( 'The Newsletter Plugin\'s tables could not be read: the database refused the query, or it never ran. This does not mean there is nothing in them.' );
        }
        return $answer;
    }

    public static function read( string $sql, array $values = array() ): array {
        $rows = self::asked(
            static function () use ( $sql, $values ) {
                global $wpdb;
                return $wpdb->get_results( $values ? $wpdb->prepare( $sql, $values ) : $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
            }
        );
        return is_array( $rows ) ? array_values( $rows ) : array();
    }
}
