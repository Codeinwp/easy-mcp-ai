<?php
namespace Easy_MCP_AI\Cli_Router\Handlers;

use Easy_MCP_AI\Cli_Router\Command_Handler;
use Easy_MCP_AI\Cli_Router\Context;
use Easy_MCP_AI\Cli_Router\Invocation;
use Easy_MCP_AI\Cli_Router\Read_Value;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Site_Health_Handler extends Command_Handler {

    const RUN_ASYNC_AND_SKIP_CRON_TESTS = false;

    const RESULT_FIELDS = array( 'status', 'label', 'test', 'description', 'type' );

    const NOTE_NOT_RUN = 'Not run and printed as empty rows (%1$d): %2$s. WordPress runs these Site Health checks from its Site Health screen in a browser, most by a request back to this site, which wp_cli_run does not wait for inside its own request. `site-health status` counts only the checks that ran.';

    const NOTE_PRIVATE_SECTIONS = 'Left out of --all: %s. Each is marked private by the plugin that adds it, and wp_cli_run does not print what WordPress leaves out of its own "Copy site info to clipboard" text.';

    const REASON_PRIVATE_SECTION = "wp_cli_run does not print the '%s' section: the plugin that adds it marked it private, so WordPress leaves it out of its own \"Copy site info\" text.";

    private $info;

    private $checks = array();

    public function preflight( Invocation $inv, Context $ctx ): void {
        if ( version_compare( str_replace( '-src', '', (string) $this->wp( 'wp_version' ) ), '5.2', '<' ) ) {
            $ctx->out->error( 'Requires WordPress 5.2 or greater.' );
        }
    }

    public function check( Invocation $inv, Context $ctx ): void {
        $assoc  = $inv->assoc;
        $fields = array( 'check', 'type', 'status', 'label' );

        $results = $this->run_checks( $ctx );

        foreach ( $results as $key => $item ) {
            foreach ( $fields as $field ) {
                if ( ! array_key_exists( $field, $assoc ) ) {
                    continue;
                }

                $field_filter = $assoc[ $field ];
                if (
                    $item[ $field ] !== $field_filter
                    && ! in_array( $item[ $field ], array_map( 'trim', explode( ',', (string) $field_filter ) ), true )
                ) {
                    unset( $results[ $key ] );
                }
            }
        }

        $results = self::masked_results( $results, $assoc, $fields, $ctx );

        $this->formatter( $ctx, $assoc, $fields )->display_items( $results );
    }

    private static function masked_results( array $results, array $assoc, array $default, Context $ctx ): array {
        $shown = $default;
        foreach ( array( 'fields', 'field' ) as $named ) {
            if ( isset( $assoc[ $named ] ) ) {
                $shown = is_array( $assoc[ $named ] ) ? $assoc[ $named ] : array_map( 'trim', explode( ',', is_scalar( $assoc[ $named ] ) ? (string) $assoc[ $named ] : '' ) );
            }
        }
        $columns = array_diff( $shown, self::RESULT_FIELDS, array( 'check' ) ) ? self::RESULT_FIELDS : array_intersect( self::RESULT_FIELDS, $shown );
        foreach ( $results as $key => $item ) {
            $name = is_scalar( $item['check'] ) ? (string) $item['check'] : '';
            foreach ( $columns as $column ) {
                $results[ $key ][ $column ] = self::masked( $item[ $column ], $column, "{$column} of check '{$name}'", $ctx );
            }
        }
        return $results;
    }

    public function status( Invocation $inv, Context $ctx ): void {
        $site_status = 'good';

        $count_details = self::get_status_count_details( $this->run_checks( $ctx ) );

        if ( $count_details['total'] > 0 ) {
            if ( $count_details['critical'] > 1 ) {
                $site_status = 'critical';
            } else {
                $good_percent = ( $count_details['good'] * 100 ) / $count_details['total'];

                if ( $good_percent < 80 ) {
                    $site_status = 'recommended';
                }
            }
        }

        $ctx->out->line( $site_status );
    }

    public function list_info_sections( Invocation $inv, Context $ctx ): void {
        $assoc = $inv->assoc;
        $this->formatter( $ctx, $assoc, array( 'label', 'section' ) )->display_items( $this->get_sections() );
    }

    public function info( Invocation $inv, Context $ctx ): void {
        $assoc   = $inv->assoc;
        $args    = array_values( $inv->args );
        $section = isset( $args[0] ) ? $args[0] : false;

        $all = Read_Value::flag( $assoc, 'all', false );

        if ( ( empty( $section ) && ! $all ) || ( ! empty( $section ) && $all ) ) {
            $ctx->out->error( 'Please specify a section, or use the --all flag.' );
        }

        $default_fields = array( 'field', 'label', 'value', 'debug' );

        if ( $all ) {
            $details  = array();
            $left_out = array();
            foreach ( $this->get_sections() as $listed ) {
                if ( $this->section_is_private( $listed['section'] ) ) {
                    $left_out[] = (string) $listed['section'];
                    continue;
                }
                $details = array_merge( $details, $this->get_section_info( $listed['section'] ) );
            }
            if ( $left_out ) {
                $ctx->note( sprintf( self::NOTE_PRIVATE_SECTIONS, implode( ', ', $left_out ) ) );
            }
        } else {
            $this->validate_section( (string) $section, $ctx );
            if ( $this->section_is_private( (string) $section ) ) {
                $ctx->out->error( sprintf( self::REASON_PRIVATE_SECTION, $section ) );
            }
            $details = $this->get_section_info( (string) $section );
        }

        foreach ( $details as $key => $item ) {
            if ( $item['private'] ) {
                unset( $details[ $key ] );
            }
        }

        if ( empty( $assoc['fields'] ) ) {
            $assoc['fields'] = $default_fields;
        }

        $shown = is_array( $assoc['fields'] ) ? $assoc['fields'] : array_map( 'trim', explode( ',', (string) $assoc['fields'] ) );
        foreach ( array_intersect( array( 'value', 'debug' ), $shown ) as $column ) {
            foreach ( $details as $key => $item ) {
                $details[ $key ][ $column ] = self::masked( $item[ $column ], (string) $item['field'], "{$column} of '{$item['field']}' in '{$item['section']}'", $ctx );
            }
        }

        $this->formatter( $ctx, $assoc, $default_fields )->display_items( $details );
    }

    private function get_info(): array {
        if ( null === $this->info ) {
            $info       = $this->wp( 'debug_data' );
            $this->info = is_array( $info ) ? $info : array();
        }
        return $this->info;
    }

    private function get_sections(): array {
        $sections = array();

        foreach ( $this->get_info() as $info_key => $info_item ) {
            $sections[] = array(
                'label'   => is_array( $info_item ) && isset( $info_item['label'] ) ? $info_item['label'] : null,
                'section' => $info_key,
            );
        }

        return $sections;
    }

    private function section_is_private( $section ): bool {
        $info = $this->get_info();
        return isset( $info[ $section ] ) && is_array( $info[ $section ] ) && ! empty( $info[ $section ]['private'] );
    }

    private function get_section_info( $section ): array {
        $details = array();

        $info = $this->get_info();

        if ( ! isset( $info[ $section ] ) ) {
            return $details;
        }

        $sizes_data = array();
        if ( 'wp-paths-sizes' === $section ) {
            $sizes_data = (array) $this->wp( 'sizes' );
        }

        $fields = is_array( $info[ $section ] ) && isset( $info[ $section ]['fields'] ) && is_array( $info[ $section ]['fields'] ) ? $info[ $section ]['fields'] : array();
        foreach ( $fields as $field_key => $field ) {
            $field = is_array( $field ) ? $field : array();
            $item  = array();

            $item['field']   = $field_key;
            $item['section'] = $section;
            $item['label']   = isset( $field['label'] ) ? $field['label'] : null;
            $item['value']   = isset( $field['value'] ) ? $field['value'] : null;
            $item['debug']   = isset( $field['debug'] ) ? $field['debug'] : null;
            $item['private'] = isset( $field['private'] ) ? (bool) $field['private'] : false;

            if ( 'wp-paths-sizes' === $section ) {
                if ( isset( $sizes_data[ $field_key ]['size'] ) ) {
                    $item['value'] = $sizes_data[ $field_key ]['size'];
                }

                if ( isset( $sizes_data[ $field_key ]['debug'] ) ) {
                    $item['debug'] = $sizes_data[ $field_key ]['debug'];
                }
            }

            $details[] = $item;
        }

        return $details;
    }

    private static function masked( $value, string $key, string $label, Context $ctx ) {
        if ( null === $value || '' === $value || is_bool( $value ) ) {
            return $value;
        }
        $named = \Easy_MCP_AI\Text_Redactor::redact_value( $value, $key );
        if ( $named !== $value ) {
            $ctx->redacted( $label );
        }
        return $ctx->scrubbed( $named, $label );
    }

    private function validate_section( string $section, Context $ctx ): void {
        foreach ( $this->get_sections() as $listed ) {
            if ( $listed['section'] == $section ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- wp_list_filter() compares loosely.
                return;
            }
        }
        $ctx->out->error( 'Invalid section.' );
    }

    private function run_checks( Context $ctx ): array {
        $results = array();
        $not_run = array();

        foreach ( (array) $this->wp( 'checks' ) as $index => $check ) {
            $result = array(
                'check'       => $check['label'],
                'status'      => '',
                'label'       => '',
                'test'        => '',
                'description' => '',
                'type'        => '',
            );

            $runners = self::runners( $check );
            if ( $runners && ! static::RUN_ASYNC_AND_SKIP_CRON_TESTS && ( 'async' === $check['check_type'] || $check['skip_cron'] ) ) {
                $not_run[] = is_scalar( $check['label'] ) ? (string) $check['label'] : '';
                $runners   = array();
            }
            foreach ( $runners as $runner ) {
                $result = array_merge( $result, self::result_fields( $this->wp( 'run_check', array( (int) $index, $runner ) ) ) );
            }

            $results[] = $result;
        }

        if ( $not_run ) {
            $ctx->note( sprintf( self::NOTE_NOT_RUN, count( $not_run ), implode( ', ', $not_run ) ) . ( $ctx->may_use( 'wp_get_site_health' ) ? ' wp_get_site_health with include_async true runs those that can run outside a browser.' : '' ) );
        }

        return $results;
    }

    private static function runners( array $check ): array {
        if ( 'direct' === $check['check_type'] ) {
            if ( $check['test_is_string'] ) {
                return $check['has_method'] ? array( 'method' ) : array();
            }
            return $check['is_callable'] ? array( 'callable' ) : array();
        }

        $runners = array();
        if ( 'async' === $check['check_type'] ) {
            if ( $check['async_direct'] ) {
                $runners[] = 'async_direct';
            }
            if ( $check['authorization_header'] ) {
                $runners[] = 'authorization_header';
            }
        }
        return $runners;
    }

    private static function result_fields( $test_result ): array {
        $test_result = is_array( $test_result ) ? $test_result : array();
        $badge       = isset( $test_result['badge'] ) && is_array( $test_result['badge'] ) ? $test_result['badge'] : array();
        $description = isset( $test_result['description'] ) && is_scalar( $test_result['description'] ) ? (string) $test_result['description'] : '';
        return array(
            'status'      => isset( $test_result['status'] ) ? $test_result['status'] : null,
            'label'       => isset( $test_result['label'] ) ? $test_result['label'] : null,
            'test'        => isset( $test_result['test'] ) ? $test_result['test'] : null,
            'description' => \wp_strip_all_tags( $description ),
            'type'        => isset( $badge['label'] ) ? $badge['label'] : null,
        );
    }

    private static function get_status_count_details( array $results ): array {
        $output = array(
            'critical'    => 0,
            'recommended' => 0,
            'good'        => 0,
        );
        foreach ( $results as $result ) {
            foreach ( array_keys( $output ) as $status ) {
                if ( $status == $result['status'] ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- WP_List_Util::filter() compares loosely.
                    ++$output[ $status ];
                }
            }
        }

        $output['total'] = array_sum( $output );

        return $output;
    }

    protected function wp( string $call, array $args = array() ) {
        return $this->{'call_' . $call}( ...$args );
    }

    protected function call_wp_version(): string {
        return isset( $GLOBALS['wp_version'] ) ? (string) $GLOBALS['wp_version'] : '';
    }

    protected function call_checks(): array {
        $instance     = $this->site_health();
        $this->checks = array();
        $out          = array();

        $all_checks = \WP_Site_Health::get_tests();
        if ( empty( $all_checks ) || ! is_array( $all_checks ) ) {
            return $out;
        }

        foreach ( $all_checks as $check_type => $check_items ) {
            foreach ( is_array( $check_items ) ? $check_items : array() as $check_item ) {
                $check          = array_merge( array( 'check_type' => $check_type ), (array) $check_item );
                $test           = isset( $check['test'] ) ? $check['test'] : null;
                $this->checks[] = $check;
                $out[]          = array(
                    'check_type'           => (string) $check['check_type'],
                    'label'                => isset( $check['label'] ) ? $check['label'] : null,
                    'skip_cron'            => ! empty( $check['skip_cron'] ),
                    'test_is_string'       => is_string( $test ),
                    'has_method'           => is_string( $test ) && method_exists( $instance, 'get_test_' . $test ) && is_callable( array( $instance, 'get_test_' . $test ) ),
                    'is_callable'          => is_callable( $test ),
                    'async_direct'         => isset( $check['async_direct_test'] ) && is_callable( $check['async_direct_test'] ),
                    'authorization_header' => is_string( $test ) && false !== strpos( $test, 'authorization-header' ) && method_exists( $instance, 'get_test_authorization_header' ),
                );
            }
        }

        return $out;
    }

    protected function call_run_check( int $index, string $runner ) {
        $instance = $this->site_health();
        $check    = isset( $this->checks[ $index ] ) ? $this->checks[ $index ] : array();
        switch ( $runner ) {
            case 'method':
                return $instance->{'get_test_' . $check['test']}();
            case 'callable':
                return call_user_func( $check['test'] );
            case 'async_direct':
                return call_user_func( $check['async_direct_test'] );
            case 'authorization_header':
                return $instance->get_test_authorization_header();
        }
        return null;
    }

    protected function call_debug_data(): array {
        $this->load_core();
        return (array) \WP_Debug_Data::debug_data();
    }

    protected function call_sizes(): array {
        $this->load_core();
        return (array) \WP_Debug_Data::get_sizes();
    }

    private function site_health(): \WP_Site_Health {
        $this->load_core();
        return method_exists( 'WP_Site_Health', 'get_instance' ) ? \WP_Site_Health::get_instance() : new \WP_Site_Health();
    }

    private function load_core(): void {
        require_once ABSPATH . 'wp-admin/includes/admin.php';
        if ( ! class_exists( 'WP_Site_Health' ) ) {
            require_once ABSPATH . 'wp-admin/includes/class-wp-site-health.php';
        }
        if ( ! class_exists( 'WP_Debug_Data' ) ) {
            require_once ABSPATH . 'wp-admin/includes/class-wp-debug-data.php';
        }
        if ( ! \is_admin() ) {
            $locale = \determine_locale();
            \load_textdomain( 'default', WP_LANG_DIR . "/admin-$locale.mo", $locale );
        }
    }
}
