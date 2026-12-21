<?php
namespace Easy_MCP_AI\Tools\Site;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Tools\Delete_Outcome;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Permalink_Settings {

    const FIELDS = array( 'permalink_structure', 'category_base', 'tag_base' );

    const RULES_WRITTEN = 'written';

    const RULES_UNCHANGED = 'unchanged';

    const RULES_NOT_WRITTEN = 'not_written';

    const RULES_NOT_NEEDED = 'not_needed';

    const CHECK_PASSED = 'passed';

    const CHECK_FAILED = 'failed';

    const CHECK_UNKNOWN = 'unknown';

    const CHECK_NOT_RUN = 'not_run';

    const PLAIN = 'Nothing was changed: Plain permalinks (an empty permalink_structure) are refused.';

    const PLAIN_WHY = 'WordPress then has no rewrite rules, so the /wp-json/ routes this connection may use stop resolving. Choose Plain under Settings > Permalinks in wp-admin if it is meant.';

    const NO_TAG = 'Nothing was changed: permalink_structure "%s" has no structure tag such as %%postname%%, and WordPress keeps the old structure without one.';

    const BEFORE_UNREAD = 'Nothing was changed: a database error stopped the permalink settings being read before the write.';

    const AFTER_UNREAD = 'A database error stopped the permalink settings being read back after the write, so whether WordPress stored them is not known.';

    const NOT_STORED = 'WordPress did not store the permalink settings as sent, nor put the previous ones back; a plugin or theme may have stopped the writes. Still stored: %s';

    const NOT_STORED_PUT_BACK = 'Nothing was changed: WordPress did not store the permalink settings as sent (a plugin or theme stopped or changed the write), so the previous ones were put back. It stored: %s';

    const NOT_PUT_BACK = 'A published post\'s new URL answered 404, and WordPress did not put the previous permalinks back; a plugin or theme may have stopped the write. Still stored: %s';

    const PUT_BACK_UNREAD = 'The previous permalink settings were sent to WordPress again, but a database error stopped them being read back, so which settings are stored now is not known.';

    const PUT_BACK_NOT_TRIED = 'A database error stopped the permalink settings being read before the previous ones were put back, so they were not put back, and which settings are stored now is not known.';

    const PUT_BACK_KEPT = 'Another save stored %s meanwhile; it was kept.';

    const UNREADABLE_FILE = 'Nothing was changed: PHP cannot read the site\'s %s, so WordPress could neither check nor write its rewrite rules there. Make it readable to PHP, then send the settings again.';

    const RULES_NOT_DELETED = 'The permalink settings were stored, but WordPress did not delete its stored rewrite rules, so the site still answers with the old ones.';

    const PUT_BACK = 'Nothing was changed: a published post\'s new URL answered 404, so the previous permalinks were put back.';

    const PUT_BACK_URL = 'Requested: %s';

    const PUT_BACK_RULES = 'WordPress could not write its rules to .htaccess or web.config: the file is not writable, or the server has no URL rewriting. Make the file writable, or add the rules Settings > Permalinks in wp-admin shows after choosing the structure there, then send the settings again.';

    const PUT_BACK_SERVER = 'This server does not send those URLs to WordPress: its rewrite configuration has to route them to index.php, or use a structure starting with /index.php/.';

    public static function sent( array $arguments ): array {
        $sent = array();
        foreach ( self::FIELDS as $field ) {
            if ( isset( $arguments[ $field ] ) && is_scalar( $arguments[ $field ] ) ) {
                $sent[ $field ] = (string) $arguments[ $field ];
            }
        }
        return $sent;
    }

    public function values( array $sent ): array {
        $values = array();
        foreach ( $sent as $field => $raw ) {
            $value = $this->normalised( $raw );
            if ( 'permalink_structure' === $field ) {
                $cleaned = $this->url_sanitized( $value );
                if ( '' === $cleaned ) {
                    throw new Detailed_Tool_Error( self::PLAIN, self::PLAIN_WHY ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                if ( ! preg_match( '/%[^\/%]+%/', $cleaned ) ) {
                    throw new \InvalidArgumentException( Refusal_Text::fit( self::NO_TAG, array( $raw ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
            }
            $values[ $field ] = $value;
        }
        return $values;
    }

    public function apply( array $values ): array {
        $unreadable = $this->unreadable_rules_file();
        if ( '' !== $unreadable ) {
            throw new \RuntimeException( Refusal_Text::fit( self::UNREADABLE_FILE, array( basename( $unreadable ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $before = $this->stored_rows();
        if ( null === $before ) {
            throw new \RuntimeException( self::BEFORE_UNREAD ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        $this->store( $values );
        $after = $this->stored_rows();
        if ( null === $after ) {
            throw new \RuntimeException( self::AFTER_UNREAD ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $this->require_stored( $values, $before, $after );

        $this->delete_stored_rules();
        $server = $this->write_server_rules();
        $check  = $this->check();

        if ( $before !== $after && self::CHECK_FAILED === $check['result'] ) {
            list( $stored, $kept ) = $this->put_back( $before, $after );
            $this->write_server_rules();
            $this->require_put_back( $stored, $kept, $before, self::NOT_PUT_BACK );
            throw self::refusal(
                self::PUT_BACK,
                sprintf( self::PUT_BACK_URL, $check['url'] ) . "\n" . ( self::RULES_NOT_WRITTEN === $server['server_rules'] ? self::PUT_BACK_RULES : self::PUT_BACK_SERVER ),
                $kept
            );
        }

        $changed   = array();
        $unchanged = array();
        foreach ( array_keys( $values ) as $field ) {
            if ( $before[ $field ] === $after[ $field ] ) {
                $unchanged[] = $field;
            } else {
                $changed[] = $field;
            }
        }
        return array(
            'changed'    => $changed,
            'unchanged'  => $unchanged,
            'permalinks' => array_merge( $this->read(), $server, array( 'check' => $check ) ),
        );
    }

    private function normalised( string $raw ): string {
        if ( '' === $raw ) {
            return '';
        }
        $value = (string) preg_replace( '#/+#', '/', '/' . str_replace( '#', '', $raw ) );
        if ( $this->on_subdirectory_main_site() && 0 === strpos( $this->get_option( 'permalink_structure' ), '/blog/' ) ) {
            $value = '/blog' . (string) preg_replace( '#^/blog(?=/|$)#', '', $value );
        }
        return $value;
    }

    private function require_stored( array $values, array $before, array $after ): void {
        $off = array();
        foreach ( $values as $field => $value ) {
            if ( $this->sanitized( $field, $value ) !== $after[ $field ] ) {
                $off[ $field ] = $after[ $field ];
            }
        }
        if ( ! $off ) {
            return;
        }
        list( $stored, $kept ) = $this->put_back( $before, $after );
        $this->require_put_back( $stored, $kept, $before, self::NOT_STORED );
        throw self::refusal( Refusal_Text::fit( self::NOT_STORED_PUT_BACK, array( self::shown( $off ) ) ), '', $kept );
    }

    private function put_back( array $before, array $after ): array {
        $now = $this->stored_rows();
        if ( null === $now ) {
            throw new \RuntimeException( self::PUT_BACK_NOT_TRIED ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $kept = array_diff_assoc( $now, $after );
        $this->store( array_diff_key( $before, $kept ) );
        try {
            $this->delete_stored_rules();
        } catch ( \RuntimeException $e ) {
            throw self::refusal( $e->getMessage(), '', $kept );
        }
        return array( $this->stored_rows(), $kept );
    }

    private function require_put_back( ?array $stored, array $kept, array $before, string $not_put_back ): void {
        if ( null === $stored ) {
            throw self::refusal( self::PUT_BACK_UNREAD, '', $kept );
        }
        $expected = array_merge( $before, $kept );
        if ( $stored !== $expected ) {
            throw self::refusal( Refusal_Text::fit( $not_put_back, array( self::shown( array_diff_assoc( $stored, $expected ) ) ) ), '', $kept );
        }
    }

    private static function refusal( string $message, string $details, array $kept ): \Exception {
        if ( $kept ) {
            $details = ltrim( $details . "\n" . sprintf( self::PUT_BACK_KEPT, self::shown( $kept ) ) );
        }
        return '' === $details ? new \RuntimeException( $message ) : new Detailed_Tool_Error( $message, $details );
    }

    private static function shown( array $rows ): string {
        $shown = array();
        foreach ( $rows as $field => $value ) {
            $shown[] = $field . ' ' . ( '' === $value ? '(empty)' : $value );
        }
        return implode( ', ', $shown );
    }

    private function delete_stored_rules(): void {
        $row_before = $this->stored_option( 'rewrite_rules' );
        $this->delete_option( 'rewrite_rules' );
        $row = $this->stored_option( 'rewrite_rules' );
        if ( null !== $row && $row[0] && $row === $row_before ) {
            throw new \RuntimeException( self::RULES_NOT_DELETED ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private function stored_rows(): ?array {
        $rows = array();
        foreach ( self::FIELDS as $field ) {
            $row = $this->stored_option( $field );
            if ( null === $row ) {
                return null;
            }
            $rows[ $field ] = $row[0] && is_scalar( $row[1] ) ? (string) $row[1] : '';
        }
        return $rows;
    }

    private function read(): array {
        $read = array();
        foreach ( self::FIELDS as $field ) {
            $read[ $field ] = $this->get_option( $field );
        }
        return $read;
    }

    private function store( array $values ): void {
        foreach ( $values as $field => $value ) {
            $this->set( $field, $value );
        }
    }

    protected function on_subdirectory_main_site(): bool {
        return is_multisite() && ! is_subdomain_install() && is_main_site();
    }

    protected function url_sanitized( string $value ): string {
        return str_replace( 'http://', '', (string) sanitize_url( $value ) );
    }

    protected function sanitized( string $field, string $value ): string {
        return (string) sanitize_option( $field, $value );
    }

    protected function stored_option( string $name ): ?array {
        return Delete_Outcome::stored_option( $name );
    }

    protected function get_option( string $name ): string {
        $value = get_option( $name );
        return is_scalar( $value ) ? (string) $value : '';
    }

    protected function delete_option( string $name ): void {
        delete_option( $name );
    }

    protected function set( string $field, string $value ): void {
        global $wp_rewrite;
        $external = $wp_rewrite->non_wp_rules;
        if ( 'permalink_structure' === $field ) {
            $wp_rewrite->set_permalink_structure( $value );
        } elseif ( 'category_base' === $field ) {
            $wp_rewrite->set_category_base( $value );
        } else {
            $wp_rewrite->set_tag_base( $value );
        }
        $wp_rewrite->non_wp_rules = $external;
    }

    protected function write_server_rules(): array {
        global $wp_rewrite;
        $file = $this->rules_file();
        if ( '' === $file ) {
            return array( 'server_rules' => self::RULES_NOT_NEEDED );
        }

        if ( iis7_supports_permalinks() ) {
            if ( '' !== (string) $wp_rewrite->iis7_url_rewrite_rules( false ) && iis7_rewrite_rule_exists( $file ) ) {
                return array( 'server_rules' => self::RULES_UNCHANGED );
            }
            if ( iis7_save_url_rewrite_rules() ) {
                return array( 'server_rules' => self::RULES_WRITTEN );
            }
            return array(
                'server_rules'        => self::RULES_NOT_WRITTEN,
                'server_rules_to_add' => (string) $wp_rewrite->iis7_url_rewrite_rules( true ),
            );
        }

        $rules = array_values( array_filter( explode( "\n", (string) $wp_rewrite->mod_rewrite_rules() ) ) );
        $compared = array_values(
            array_filter(
                $rules,
                static function ( string $line ): bool {
                    return 0 !== strpos( $line, '#' );
                }
            )
        );
        if ( array_values( array_filter( extract_from_markers( $file, 'WordPress' ) ) ) === $compared ) {
            return array( 'server_rules' => self::RULES_UNCHANGED );
        }
        save_mod_rewrite_rules();
        if ( array_values( array_filter( extract_from_markers( $file, 'WordPress' ) ) ) === $compared ) {
            return array( 'server_rules' => self::RULES_WRITTEN );
        }
        return array(
            'server_rules'        => self::RULES_NOT_WRITTEN,
            'server_rules_to_add' => "# BEGIN WordPress\n" . implode( "\n", $rules ) . "\n# END WordPress",
        );
    }

    protected function unreadable_rules_file(): string {
        $file = $this->rules_file();
        return '' !== $file && file_exists( $file ) && ! is_readable( $file ) ? $file : '';
    }

    private function rules_file(): string {
        global $is_nginx, $is_caddy;
        if ( is_multisite() || ! empty( $is_nginx ) || ! empty( $is_caddy ) ) {
            return '';
        }
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/misc.php';
        return get_home_path() . ( iis7_supports_permalinks() ? 'web.config' : '.htaccess' );
    }

    protected function check(): array {
        $url = '';
        foreach ( array( 'post', 'page' ) as $type ) {
            $ids = get_posts(
                array(
                    'post_type'        => $type,
                    'post_status'      => 'publish',
                    'numberposts'      => 1,
                    'orderby'          => 'date',
                    'order'            => 'DESC',
                    'fields'           => 'ids',
                    'suppress_filters' => true,
                )
            );
            $url = $ids ? (string) get_permalink( (int) $ids[0] ) : '';
            if ( '' !== $url ) {
                break;
            }
        }
        if ( '' === $url ) {
            return array( 'result' => self::CHECK_NOT_RUN );
        }
        if ( self::origin( $url ) !== self::origin( home_url() ) ) {
            return array(
                'result' => self::CHECK_UNKNOWN,
                'url'    => $url,
            );
        }

        $response = wp_remote_get(
            $url,
            array(
                'timeout'     => 10,
                'redirection' => 0,
                'sslverify'   => (bool) apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core's filter for loopback requests.
            )
        );
        if ( is_wp_error( $response ) ) {
            return array(
                'result' => self::CHECK_UNKNOWN,
                'url'    => $url,
            );
        }
        $status = (int) wp_remote_retrieve_response_code( $response );
        if ( $status >= 200 && $status < 300 ) {
            $result = self::CHECK_PASSED;
        } elseif ( 404 === $status ) {
            $result = self::CHECK_FAILED;
        } else {
            $result = self::CHECK_UNKNOWN;
        }
        return array(
            'result' => $result,
            'url'    => $url,
            'status' => $status,
        );
    }

    private static function origin( string $url ): string {
        $scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
        $port   = wp_parse_url( $url, PHP_URL_PORT );
        if ( null === $port ) {
            $port = 'https' === $scheme ? 443 : 80;
        }
        return $scheme . '://' . strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) . ':' . (int) $port;
    }
}
