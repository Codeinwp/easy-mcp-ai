<?php

namespace Easy_MCP_AI\Tools\WP_Mail_Logging;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Mail_Log_Store {

    const MODEL = 'No3x\\WPML\\Model\\WPML_Mail';

    const UTILS      = 'No3x\\WPML\\WPML_Utils';
    const INIT       = 'No3x\\WPML\\WPML_Init';
    const ATTACHMENT = 'No3x\\WPML\\WPML_Attachment';

    const DEFAULT_CAPABILITY = 'manage_options';

    const METHODS = array(
        self::MODEL      => array( 'get_table', 'get_searchable_fields', 'find_one', 'create', 'to_array' ),
        self::UTILS      => array( 'can_current_user_access_wp_mail_logging_submissions' ),
        self::INIT       => array( 'getInstance', 'getService' ),
        self::ATTACHMENT => array( 'fromRelPath', 'isGone' ),
    );

    public static function capability(): string {
        $plugin = self::plugin();
        if ( null === $plugin ) {
            return self::DEFAULT_CAPABILITY;
        }
        $capability = $plugin->getSetting( 'can-see-submission-data', self::DEFAULT_CAPABILITY );
        return is_string( $capability ) && '' !== $capability ? $capability : self::DEFAULT_CAPABILITY;
    }

    public static function require_access(): void {
        if ( ! class_exists( '\\' . self::MODEL ) ) {
            throw new \RuntimeException( 'WP Mail Logging is not active on this site. Install and activate the WP Mail Logging plugin.' );
        }
        foreach ( self::METHODS as $class => $methods ) {
            foreach ( $methods as $method ) {
                if ( ! method_exists( '\\' . $class, $method ) ) {
                    throw new \RuntimeException( sprintf( 'This WP Mail Logging version (%1$s) has no %2$s::%3$s(), which this tool reads. It was measured on WP Mail Logging 1.17.1.', self::version(), $class, $method ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
            }
        }
        if ( ! call_user_func( array( '\\' . self::UTILS, 'can_current_user_access_wp_mail_logging_submissions' ) ) ) {
            throw new \RuntimeException( sprintf( 'WP Mail Logging shows its email log only to administrators and to accounts with the %s capability (its "Can see submission data" setting), and this account has neither.', self::capability() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function shows_host(): bool {
        $plugin = self::plugin();
        return null !== $plugin && '1' === (string) $plugin->getSetting( 'display-host', '0' );
    }

    public static function find( int $id ): ?array {
        $mail = call_user_func( array( '\\' . self::MODEL, 'find_one' ), $id );
        self::refuse_failed_read();
        return is_object( $mail ) ? (array) $mail->to_array() : null;
    }

    public static function page( array $filters, int $limit, int $offset ): array {
        global $wpdb;
        $table = (string) call_user_func( array( '\\' . self::MODEL, 'get_table' ) );
        list( $where, $values ) = self::where( $filters );

        $from  = '`' . str_replace( '`', '``', $table ) . '` WHERE ' . $where;
        $total = (int) $wpdb->get_var( $values ? $wpdb->prepare( "SELECT COUNT(*) FROM {$from}", $values ) : "SELECT COUNT(*) FROM {$from}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
        self::refuse_failed_read();
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$from} ORDER BY `timestamp` DESC, `mail_id` DESC LIMIT %d OFFSET %d", array_merge( $values, array( $limit, $offset ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        self::refuse_failed_read();

        $model = '\\' . self::MODEL;
        $read  = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row ) {
            $read[] = (array) call_user_func( array( $model, 'create' ), (array) $row )->to_array();
        }
        return array(
            'rows'  => $read,
            'total' => $total,
        );
    }

    private static function refuse_failed_read(): void {
        global $wpdb;
        if ( '' !== (string) $wpdb->last_error ) {
            throw new \RuntimeException( 'WP Mail Logging\'s email log could not be read: the database refused the query. Nothing was returned.' );
        }
    }

    public static function split( $stored ): array {
        if ( ! is_string( $stored ) || '' === $stored ) {
            return array();
        }
        $items = array();
        foreach ( explode( "\n", str_replace( array( '\r\n', '\n', "\r\n" ), "\n", $stored ) ) as $item ) {
            $item = trim( rtrim( trim( $item ), ',' ) );
            if ( '' !== $item ) {
                $items[] = $item;
            }
        }
        return $items;
    }

    public static function attachment_exists( string $relative_path ): bool {
        return ! call_user_func( array( '\\' . self::ATTACHMENT, 'fromRelPath' ), $relative_path )->isGone();
    }

    private static function version(): string {
        $version = apply_filters( 'wpml_get_plugin_version', '' );
        return is_string( $version ) && '' !== $version ? $version : 'unknown';
    }

    private static function where( array $filters ): array {
        global $wpdb;
        $clauses = array( '1=1' );
        $values  = array();
        foreach ( array( 'recipient' => 'receiver', 'subject' => 'subject' ) as $filter => $column ) {
            if ( '' !== $filters[ $filter ] ) {
                $clauses[] = "`{$column}` LIKE %s";
                $values[]  = '%' . $wpdb->esc_like( $filters[ $filter ] ) . '%';
            }
        }
        if ( '' !== $filters['search'] ) {
            $any = array();
            foreach ( self::search_columns() as $column ) {
                $any[]    = "`{$column}` LIKE %s";
                $values[] = '%' . $wpdb->esc_like( $filters['search'] ) . '%';
            }
            $clauses[] = '(' . implode( ' OR ', $any ) . ')';
        }
        if ( 'sent' === $filters['status'] ) {
            $clauses[] = "(`error` IS NULL OR `error` = '')";
        } elseif ( 'failed' === $filters['status'] ) {
            $clauses[] = "(`error` IS NOT NULL AND `error` != '')";
        }
        if ( null !== $filters['since'] ) {
            $clauses[] = '`timestamp` >= %s';
            $values[]  = $filters['since'];
        }
        if ( null !== $filters['until'] ) {
            $clauses[] = '`timestamp` < %s';
            $values[]  = $filters['until'];
        }
        return array( implode( ' AND ', $clauses ), $values );
    }

    private static function search_columns(): array {
        $columns = array();
        foreach ( (array) call_user_func( array( '\\' . self::MODEL, 'get_searchable_fields' ) ) as $column ) {
            if ( is_string( $column ) && 1 === preg_match( '/^[a-z_]+$/', $column ) && ( 'host' !== $column || self::shows_host() ) ) {
                $columns[] = $column;
            }
        }
        return $columns;
    }

    private static function plugin() {
        $init = '\\' . self::INIT;
        if ( ! class_exists( $init ) || ! method_exists( $init, 'getInstance' ) ) {
            return null;
        }
        try {
            $plugin = $init::getInstance()->getService( 'plugin' );
        } catch ( \Exception $e ) {
            return null;
        }
        return is_object( $plugin ) && method_exists( $plugin, 'getSetting' ) ? $plugin : null;
    }
}
