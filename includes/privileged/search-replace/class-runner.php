<?php
namespace Easy_MCP_AI\Privileged\Search_Replace;

use Easy_MCP_AI\MCP\Server;
use Easy_MCP_AI\Cli_Router\Handlers\Option_Handler;
use Easy_MCP_AI\Credential_Names;
use Easy_MCP_AI\Nested_Secrets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Runner {

    const SLICE_SECONDS  = 20;
    const BATCH          = 100;
    const NAMED_MAX      = 20;
    const SAMPLES_MAX    = 20;
    const SAMPLE_CONTEXT = 40;
    const REPORT_MAX     = 200;
    const LOCK_TTL       = 120;
    const SAVE_EVERY = 2;
    const STALLED_AFTER = 300;
    const LOG_MAX   = 200;
    const LOG_BYTES = 16384;
    const CHECKED_MAX = 1000;
    const RESULT_BUDGET = 60000;

    const PLUGIN_MARK          = 'easy_mcp_ai_';
    const PLUGIN_LIKE          = '%easy\\_mcp\\_ai\\_%';
    const SITE_ADDRESS_OPTIONS = array( 'siteurl', 'home' );
    const NAME_COLUMNS         = array( 'option_name', 'meta_key' );
    const CREDENTIAL_COLUMNS = array( 'user_activation_key', 'activation_key' );

    const ACF_TABLES = array(
        'commentmeta' => array( 'comment_id', 'meta_value' ),
        'postmeta'    => array( 'post_id', 'meta_value' ),
        'termmeta'    => array( 'term_id', 'meta_value' ),
        'usermeta'    => array( 'user_id', 'meta_value' ),
        'options'     => array( '', 'option_value' ),
    );

    const ACF_NAMES_BATCH = 100;

    const ACF_FIELD_POSTS_PAGE = 1000;

    private $db;
    private $store;
    private $clock;
    private $on_finish;
    private $flush_cache;
    private $reverse = null;
    private $acf_keys = array();
    private $acf_rows = array();

    public function __construct( Database $db, Job_Store $store, ?callable $clock = null, ?callable $on_finish = null, ?callable $flush_cache = null ) {
        $this->db          = $db;
        $this->store       = $store;
        $this->clock       = $clock ? $clock : static function () {
            return microtime( true );
        };
        $this->on_finish   = $on_finish;
        $this->flush_cache = $flush_cache;
    }

    public static function resolve_tables( array $all, array $args, array $site ): array {
        $prefix      = (string) $site['prefix'];
        $base        = (string) $site['base_prefix'];
        $multisite   = ! empty( $site['multisite'] );
        $base_site   = $multisite && $prefix === $base;
        $globals     = array_map( 'strval', (array) ( $site['global_tables'] ?? array() ) );
        $network_ok  = ! empty( $site['network_user'] );
        $all_tables  = ! empty( $args['all_tables'] );
        $network     = ! empty( $args['network'] );
        $named       = (array) ( $args['tables'] ?? array() );
        $other_site  = '/^' . preg_quote( $base, '/' ) . '\d+_/';

        if ( $network && ! $multisite ) {
            throw new \InvalidArgumentException( '`network` applies only to a multisite network; this is a single site.' );
        }
        $ours       = array();
        $candidates = array();
        foreach ( $all as $table ) {
            if ( false !== strpos( $table, self::PLUGIN_MARK ) ) {
                $ours[] = $table;
            } else {
                $candidates[] = $table;
            }
        }

        if ( $all_tables ) {
            $scope = $candidates;
        } elseif ( $network ) {
            $scope = array_values( array_filter( $candidates, static function ( $t ) use ( $base ) {
                return 0 === strpos( $t, $base );
            } ) );
        } else {
            $scope = array_values( array_filter( $candidates, static function ( $t ) use ( $prefix, $base_site, $other_site ) {
                return 0 === strpos( $t, $prefix ) && ! ( $base_site && preg_match( $other_site, $t ) );
            } ) );
        }

        if ( $named ) {
            $picked = array();
            foreach ( $named as $pattern ) {
                $pattern = (string) $pattern;
                foreach ( $ours as $table ) {
                    if ( fnmatch( $pattern, $table ) ) {
                        throw new \InvalidArgumentException( sprintf( 'The table %s belongs to Easy MCP AI and is never changed by a search-replace.', $table ) );
                    }
                }
                $matched = array_values( array_filter( $scope, static function ( $t ) use ( $pattern ) {
                    return fnmatch( $pattern, $t );
                } ) );
                if ( ! $matched ) {
                    throw new \InvalidArgumentException( sprintf( 'No table in scope matches "%s". Other sites\' tables need network (multisite, super admin); tables without this site\'s prefix need all_tables.', $pattern ) );
                }
                $picked = array_merge( $picked, $matched );
            }
            $scope = array_values( array_filter( $scope, static function ( $t ) use ( $picked ) {
                return in_array( $t, $picked, true );
            } ) );
        }

        foreach ( (array) ( $args['skip_tables'] ?? array() ) as $pattern ) {
            $scope = array_values( array_filter( $scope, static function ( $t ) use ( $pattern ) {
                return ! fnmatch( (string) $pattern, $t );
            } ) );
        }

        $foreign = array();
        if ( $multisite ) {
            foreach ( $scope as $table ) {
                $own = 0 === strpos( $table, $prefix ) && ! ( $base_site && ( preg_match( $other_site, $table ) || in_array( $table, $globals, true ) ) );
                if ( ! $own ) {
                    $foreign[] = $table;
                }
            }
        }
        $left_out = array();
        if ( $foreign && ! $network_ok ) {
            if ( $all_tables || $network || $named ) {
                throw new \InvalidArgumentException( sprintf( 'Changing %s needs a super admin with manage_network_options: it is not this site\'s own table.', $foreign[0] ) );
            }
            $left_out = $foreign;
            $scope    = array_values( array_diff( $scope, $foreign ) );
            $foreign  = array();
        }
        if ( ! $scope ) {
            throw new \InvalidArgumentException( 'No table is in scope.' );
        }
        return array(
            'tables'        => $scope,
            'left_out'      => $left_out,
            'needs_network' => (bool) $foreign,
        );
    }

    public function create( array $args, array $site, array $identity, string $args_hash ): array {
        try {
            $listed = $this->db->base_tables();
        } catch ( Database_Unread $e ) {
            throw new \RuntimeException( $e->getMessage() . ' No job was started and nothing was changed.', 0, $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $scope  = self::resolve_tables( $listed, $args, $site );
        $now   = (int) floor( ( $this->clock )() );
        $job   = array(
            'id'            => Job_Store::new_id(),
            'status'        => 'running',
            'dry_run'       => (bool) $args['dry_run'],
            'args'          => $args,
            'args_hash'     => $args_hash,
            'user_id'       => (int) ( $identity['user_id'] ?? 0 ),
            'blog_id'       => (int) ( $site['blog_id'] ?? 1 ),
            'own_tables'    => self::own_site_tables( $listed, (string) $site['prefix'] ),
            'identity'      => $identity,
            'needs_network' => $scope['needs_network'],
            'tables'        => $scope['tables'],
            'created'       => $now,
            'updated'       => $now,
            'heartbeat'     => $now,
            'finished'      => '',
            'stop_reason'   => '',
            'cursor'        => array(
                'phase'   => 'scan',
                't'       => 0,
                'table'   => null,
                'c'       => 0,
                'after'   => null,
                'started' => false,
                'count_after' => null,
            ),
            'report'        => array(),
            'totals'        => array( 'cells' => 0, 'occurrences' => 0 ),
            'new_present'   => 0,
            'skipped'       => array( 'network_tables' => self::named_list( $scope['left_out'] ) ),
            'credential_options' => \Easy_MCP_AI\Credential_Options::names(),
            'site_address'  => array(),
            'samples'       => array(),
            'cache'         => array( 'flushed' => false ),
        );
        if ( ! $this->store->save( $job ) ) {
            throw new Job_Not_Stored( 'WordPress did not store the search-replace job, so no table was read and nothing was changed.' );
        }
        return $job;
    }

    public function run_slice( array $job, float $seconds = self::SLICE_SECONDS ): array {
        if ( 'running' !== $job['status'] ) {
            return $job;
        }
        if ( ! empty( $job['in_batch'] ) ) {
            self::add_named( $job, 'interrupted', (string) $job['in_batch'] );
            $job['in_batch'] = '';
        }
        $deadline  = ( $this->clock )() + $seconds;
        $last_save = ( $this->clock )();
        $options   = self::replacer_options( $job['args'] ) + array( 'shown' => array( self::class, 'shown' ) );
        $replacer  = new Replacer( (string) $job['args']['old'], (string) $job['args']['new'], $options );
        $this->reverse = ( '' === (string) $job['args']['new'] || $replacer->is_regex() )
            ? null
            : new Replacer( (string) $job['args']['new'], (string) $job['args']['old'], array( 'recurse_objects' => $options['recurse_objects'], 'shown' => $options['shown'] ) );
        do {
            try {
                $job = $this->step( $job, $replacer );
            } catch ( Database_Unread $e ) {
                return $this->stop_unread( $job, $e );
            }
            if ( 'running' !== $job['status'] ) {
                return $job;
            }
            $job['heartbeat'] = (int) floor( ( $this->clock )() );
            $job['updated']   = $job['heartbeat'];
            if ( 'done' === $job['cursor']['phase'] ) {
                return $this->complete( $job );
            }
            if ( ( $this->clock )() - $last_save >= self::SAVE_EVERY ) {
                $this->save_progress( $job );
                $last_save = ( $this->clock )();
            }
        } while ( ( $this->clock )() < $deadline );
        $this->save_progress( $job );
        return $job;
    }

    private function save_progress( array $job ): void {
        if ( ! $this->store->save( $job ) ) {
            throw self::unstored_progress(
                $job,
                $job['dry_run']
                    ? 'A dry run changes nothing.'
                    : 'Batches it already wrote keep their new values; one the stored job does not count is listed under skipped.interrupted when the job continues.'
            );
        }
    }

    private static function unstored_progress( array $job, string $effect ): Job_Not_Stored {
        return new Job_Not_Stored(
            sprintf( 'Search-replace job %1$s stopped: WordPress did not store its progress. It is still stored as running; read it with {"job_id": "%1$s"} to continue it, or cancel it.', (string) $job['id'] ),
            sprintf(
                'WordPress did not store the progress of search-replace job %1$s, so the job stopped working. %2$s It is still stored as running from its last stored step: read it with {"job_id": "%1$s"} to continue it, or cancel it with {"job_id": "%1$s", "cancel": true}.',
                (string) $job['id'],
                $effect
            )
        );
    }

    public function stop( array $job, string $status, string $reason ): array {
        if ( 'running' !== $job['status'] ) {
            return $job;
        }
        $job['status']      = $status;
        $job['stop_reason'] = $reason;
        return $this->end( $job );
    }

    private function needs_flush( array $job ): bool {
        return ! $job['dry_run'] && $job['totals']['cells'] > 0 && empty( $job['cache']['flushed'] ) && null !== $this->flush_cache;
    }

    private function stop_unread( array $job, Database_Unread $e ): array {
        return $this->stop( $job, 'stopped', $e->getMessage() . ' The job stopped there: what it changed before stays changed, and nothing after it was read or changed.' );
    }

    private function step( array $job, Replacer $replacer ): array {
        self::remember_credentials( $job );
        $phase = $job['cursor']['phase'];
        if ( 'site_address' === $phase ) {
            $job = $this->site_address( $job, $replacer );
            if ( 'running' === $job['status'] ) {
                $job['cursor']['phase'] = 'done';
            }
            return $job;
        }
        $t = (int) $job['cursor']['t'];
        if ( $t >= count( $job['tables'] ) ) {
            $job['cursor']['phase'] = 'site_address';
            return $job;
        }
        $name = $job['tables'][ $t ];
        if ( null === $job['cursor']['table'] ) {
            $table = $this->open_table( $job, $name );
            if ( null === $table ) {
                return self::next_table( $job );
            }
            $job['cursor']['table'] = $table;
            return $job;
        }
        $table = $job['cursor']['table'];
        $c     = (int) $job['cursor']['c'];
        if ( $c >= count( $table['columns'] ) ) {
            return self::next_table( $job );
        }
        $column = $table['columns'][ $c ];
        if ( self::is_credential_column( $column['name'] ) ) {
            self::add_named( $job, 'credential_columns', $name . '.' . $column['name'] );
            $job['cursor']['c']       = $c + 1;
            $job['cursor']['after']   = null;
            $job['cursor']['started'] = false;
            return $job;
        }
        if ( ! $job['cursor']['started'] ) {
            if ( empty( $job['args']['regex'] ) && null !== $this->reverse ) {
                $job = $this->count_new( $job, $name, $table, $column, $this->reverse );
                if ( null !== $job['cursor']['count_after'] ) {
                    return $job;
                }
            }
            $job                      = $this->open_column( $job, $replacer, $name, $table, $column );
            $job['cursor']['started'] = true;
            return $job;
        }
        $from = $job['cursor']['after'];
        $rows = $this->db->fetch( $name, $column['name'], $table['pk'], $replacer->needles(), $from, self::BATCH, $this->conditions( $job, $name, $table, 'scan' ), (string) $table['name_column'] );
        if ( count( $rows ) < self::BATCH ) {
            $job['cursor']['c']       = $c + 1;
            $job['cursor']['after']   = null;
            $job['cursor']['started'] = false;
        } else {
            $last                   = end( $rows );
            $job['cursor']['after'] = array_map( static function ( $key ) use ( $last ) {
                return (string) $last[ $key ];
            }, $table['pk'] );
        }
        if ( $rows && ! $job['dry_run'] ) {
            $first = reset( $rows );
            $last  = end( $rows );
            $ahead = $job;
            $ahead['in_batch'] = sprintf(
                '%s.%s %s to %s',
                $name,
                $column['name'],
                implode( ',', self::shown_key( self::row_key( $table['pk'], $first ) ) ),
                implode( ',', self::shown_key( self::row_key( $table['pk'], $last ) ) )
            );
            if ( ! $this->store->save( $ahead ) ) {
                throw self::unstored_progress( $job, sprintf( 'It stopped before batch %s and wrote none of it.', $ahead['in_batch'] ) );
            }
        }
        foreach ( $rows as $row ) {
            $job = $this->process_row( $job, $replacer, $name, $table, $column, $row );
        }
        return $job;
    }

    private static function next_table( array $job ): array {
        $job['cursor']['t']       = (int) $job['cursor']['t'] + 1;
        $job['cursor']['table']   = null;
        $job['cursor']['c']       = 0;
        $job['cursor']['after']   = null;
        $job['cursor']['started'] = false;
        return $job;
    }

    private function open_table( array &$job, string $name ) {
        $pk = $this->db->primary_key( $name );
        if ( ! $pk ) {
            self::add_named( $job, 'no_primary_key', $name );
            return null;
        }
        $args     = $job['args'];
        $include  = array_map( 'strval', (array) ( $args['include_columns'] ?? array() ) );
        $skip     = array_map( 'strval', (array) ( $args['skip_columns'] ?? array() ) );
        $all_cols = $this->db->text_columns( $name );
        $names    = array_map( static function ( $c ) {
            return $c['name'];
        }, $all_cols );
        $columns  = array();
        foreach ( $all_cols as $column ) {
            $col = $column['name'];
            $ids = array( $col, $name . '.' . $col );
            if ( array_intersect( $ids, $skip ) ) {
                continue;
            }
            if ( $include && ! array_intersect( $ids, $include ) ) {
                continue;
            }
            if ( self::is_credential_column( $col ) ) {
                self::add_named( $job, 'credential_columns', $name . '.' . $col );
                continue;
            }
            if ( 'guid' === $col && empty( $args['include_guid'] ) && ! array_intersect( $ids, $include ) ) {
                continue;
            }
            if ( in_array( $col, $pk, true ) ) {
                self::add_named( $job, 'primary_key_column', $name . '.' . $col );
                continue;
            }
            $columns[] = $column;
        }
        if ( ! $columns ) {
            return null;
        }
        $protect     = array();
        $name_column = '';
        foreach ( self::NAME_COLUMNS as $candidate ) {
            if ( in_array( $candidate, $names, true ) ) {
                $name_column = $candidate;
                $protect[]   = array( $candidate, 'not_like', self::PLUGIN_LIKE );
                break;
            }
        }
        if ( self::is_credential_table( $name, $name_column ) ) {
            $this->note_credentials( $job, $name, $name_column, $this->credential_conditions( $job, $name_column ) );
        }
        $scan = $protect;
        if ( self::is_options_table( $name, $names ) ) {
            $scan[] = array( 'option_name', 'not_in', self::SITE_ADDRESS_OPTIONS );
        }
        return array(
            'pk'          => $pk,
            'columns'     => $columns,
            'scan'        => $scan,
            'protect'     => $protect,
            'name_column' => $name_column,
            'acf_names'   => $this->acf_names( $name, $name_column, $pk ),
        );
    }

    private function open_column( array $job, Replacer $replacer, string $name, array $table, array $column ): array {
        if ( ! empty( $job['args']['verbose'] ) ) {
            self::add_checked( $job, $name . '.' . $column['name'] );
        }
        if ( ! empty( $job['args']['regex'] ) ) {
            return $job;
        }
        if ( '' !== $table['name_column'] ) {
            $rows = $this->db->fetch( $name, $column['name'], $table['pk'], $replacer->needles(), null, self::BATCH, array( array( $table['name_column'], 'like', self::PLUGIN_LIKE ) ), $table['name_column'] );
            foreach ( $rows as $row ) {
                if ( ! $this->is_hidden_row( $name, $table, $column, $row ) && $replacer->shows( (string) $row[ $column['name'] ] ) ) {
                    self::add_named( $job, 'protected', $name . '.' . $row[ $table['name_column'] ] );
                }
            }
        }
        return $job;
    }

    private function count_new( array $job, string $name, array $table, array $column, Replacer $reverse ): array {
        $rows = $this->db->fetch( $name, $column['name'], $table['pk'], $reverse->needles(), $job['cursor']['count_after'] ?? null, self::BATCH, $this->conditions( $job, $name, $table, 'protect' ), (string) $table['name_column'] );
        foreach ( $rows as $row ) {
            if ( ! $this->is_hidden_row( $name, $table, $column, $row ) && $reverse->shows( (string) $row[ $column['name'] ] ) ) {
                $job['new_present'] = (int) $job['new_present'] + 1;
            }
        }
        $last = end( $rows );
        $job['cursor']['count_after'] = count( $rows ) === self::BATCH ? array_values( self::row_key( $table['pk'], $last ) ) : null;
        return $job;
    }

    private function is_hidden_row( string $name, array $table, array $column, array $row ): bool {
        $name_column = (string) $table['name_column'];
        if ( '' === $name_column || $column['name'] === $name_column || ! isset( $row[ $name_column ] ) ) {
            return false;
        }
        $row_name = (string) $row[ $name_column ];
        if ( Option_Handler::key_is_secret( $row_name ) ) {
            return true;
        }
        return in_array( $row_name, (array) ( $table['acf_names'] ?? array() ), true ) && $this->acf_hides( $name, $table, $row );
    }

    private function acf_names( string $name, string $name_column, array $pk ): array {
        $table = self::acf_table( $name, $name_column, $pk );
        if ( null === $table ) {
            return array();
        }
        $keys = array_keys( $this->acf_keys( $table['prefix'] ) );
        if ( array() === $keys ) {
            return array();
        }
        $found = array();
        do {
            $conditions = array( array( $name_column, 'like', '\\_%' ) );
            if ( array() !== $found ) {
                $conditions[] = array( $name_column, 'not_in', array_values( $found ) );
            }
            $references = $this->db->column_values( $name, $name_column, $table['value'], $keys, $conditions, self::ACF_NAMES_BATCH, true );
            $found      = array_merge( $found, $references );
        } while ( array() !== $references );
        return array_values( array_filter( array_map( static function ( string $reference ): string {
            return (string) substr( $reference, 1 );
        }, $found ) ) );
    }

    private function acf_hides( string $name, array $table, array $row ): bool {
        $acf = self::acf_table( $name, (string) $table['name_column'], $table['pk'] );
        if ( null === $acf ) {
            return false;
        }
        $pk_value = (string) ( $row[ $table['pk'][0] ] ?? '' );
        $id       = $name . '|' . $pk_value;
        if ( isset( $this->acf_rows[ $id ] ) ) {
            return $this->acf_rows[ $id ];
        }
        $name_column = (string) $table['name_column'];
        $reference   = '_' . (string) $row[ $name_column ];
        $conditions  = array( array( $name_column, 'in', array( $reference ) ) );
        if ( '' !== $acf['object'] ) {
            $object = $this->db->column_values( $name, $acf['object'], $table['pk'][0], array( $pk_value ), array( array( $table['pk'][0], 'in', array( $pk_value ) ) ), 1 );
            if ( array() === $object ) {
                $this->acf_rows[ $id ] = false;
                return false;
            }
            $conditions[] = array( $acf['object'], 'in', array( $object[0] ) );
        }
        $hides = false;
        foreach ( $this->db->column_values( $name, $acf['value'], $name_column, array( $reference ), $conditions, 5 ) as $stored ) {
            $hides = $hides || \Easy_MCP_AI\Tools\ACF\Acf_Password_Values::is_password_reference( $stored, $this->acf_keys( $acf['prefix'] ) );
        }
        $this->acf_rows[ $id ] = $hides;
        return $hides;
    }

    private static function acf_table( string $name, string $name_column, array $pk ): ?array {
        if ( '' === $name_column || 1 !== count( $pk ) ) {
            return null;
        }
        foreach ( self::ACF_TABLES as $suffix => list( $object, $value ) ) {
            $prefix = (string) substr( $name, 0, -strlen( $suffix ) );
            if ( '' !== $prefix && $prefix . $suffix === $name && ( '' === $object ? 'option_name' : 'meta_key' ) === $name_column ) {
                return array( 'prefix' => $prefix, 'object' => $object, 'value' => $value );
            }
        }
        return null;
    }

    private function acf_keys( string $prefix ): array {
        if ( isset( $this->acf_keys[ $prefix ] ) ) {
            return $this->acf_keys[ $prefix ];
        }
        $keys  = \Easy_MCP_AI\Tools\ACF\Acf_Password_Values::field_keys();
        $posts = $prefix . 'posts';
        if ( in_array( $posts, $this->db->base_tables(), true ) ) {
            $after = null;
            do {
                $rows = $this->db->fetch( $posts, 'post_content', array( 'ID' ), array( \Easy_MCP_AI\Tools\ACF\Acf_Password_Values::STORED_TYPE ), $after, self::ACF_FIELD_POSTS_PAGE, array( array( 'post_type', 'in', array( 'acf-field' ) ) ), 'post_name' );
                foreach ( $rows as $row ) {
                    if ( '' !== (string) $row['post_name'] ) {
                        $keys[ (string) $row['post_name'] ] = true;
                    }
                    $after = array( (string) $row['ID'] );
                }
            } while ( self::ACF_FIELD_POSTS_PAGE === count( $rows ) );
        }
        $this->acf_keys[ $prefix ] = $keys;
        return $keys;
    }

    private static function is_credential_column( string $column ): bool {
        return in_array( \Easy_MCP_AI\Ascii::lower( $column ), self::CREDENTIAL_COLUMNS, true ) || Credential_Names::is_secret( $column );
    }

    public static function shown( string $text ): string {
        $read = trim( $text );
        if ( $read === $text || ! Replacer::looks_serialized( $read ) ) {
            return (string) Nested_Secrets::for_reply( $text )[0];
        }
        $start = strlen( $text ) - strlen( ltrim( $text ) );
        return substr( $text, 0, $start ) . (string) Nested_Secrets::for_reply( $read )[0] . substr( $text, $start + strlen( $read ) );
    }

    private function process_row( array $job, Replacer $replacer, string $name, array $table, array $column, array $row ): array {
        $col   = $column['name'];
        $value = $row[ $col ] ?? null;
        if ( null === $value || $this->is_hidden_row( $name, $table, $column, $row ) ) {
            return $job;
        }
        $key = self::row_key( $table['pk'], $row );
        if ( '' === (string) $value && $replacer->is_regex() ) {
            return $job;
        }
        $label  = $name . '.' . $col . ' ' . implode( ',', self::shown_key( $key ) );
        $result = $replacer->replace( (string) $value );
        if ( ! empty( $result['kept'] ) ) {
            self::add_named( $job, 'credential_values', $label );
        }
        if ( self::note_result( $job, $result, $label ) || $result['value'] === $value ) {
            return $job;
        }
        if ( $col === $table['name_column'] && self::refuses_rename( $job, $name, $col, (string) $value, $result['value'] ) ) {
            self::add_named( $job, 'secret_name', $label );
            return $job;
        }
        $refused = $this->write_cell( (bool) $job['dry_run'], $name, $column, $key, $result['value'] );
        if ( null !== $refused ) {
            self::add_named( $job, $refused, $label );
            return $job;
        }
        $cell = array(
            'table'  => $name,
            'column' => $col,
            'key'    => $key,
            'label'  => $label,
            'before' => (string) $value,
            'after'  => $result['value'],
        );
        return $this->record_change( $job, $replacer, $cell, $result, true );
    }

    private static function row_key( array $pk, array $row ): array {
        $key = array();
        foreach ( $pk as $column ) {
            $key[ $column ] = (string) $row[ $column ];
        }
        return $key;
    }

    private static function shown_key( array $key ): array {
        foreach ( $key as $column => $value ) {
            if ( self::is_credential_column( (string) $column ) ) {
                $key[ $column ] = Nested_Secrets::MASK;
            }
        }
        return $key;
    }

    private static function note_result( array &$job, array $result, string $label ): bool {
        if ( in_array( $result['status'], array( 'corrupt', 'too_deep', 'unsafe_object', 'regex_error' ), true ) ) {
            self::add_named( $job, $result['status'], $label );
            return true;
        }
        if ( 'partial' === $result['status'] ) {
            self::add_named( $job, 'partial', $label . ' (' . implode( ', ', $result['classes'] ) . ')' );
        }
        return false;
    }

    private static function reaches_plugin_name( string $name ): bool {
        return false !== strpos( \Easy_MCP_AI\Ascii::lower( $name ), self::PLUGIN_MARK ) || 1 === preg_match( '/[^\x20-\x7E]/', $name );
    }

    private function write_cell( bool $dry_run, string $name, array $column, array $key, string $new ): ?string {
        if ( in_array( $column['name'], self::NAME_COLUMNS, true ) && self::reaches_plugin_name( $new ) ) {
            return 'protected';
        }
        if ( self::too_long( $new, $column ) ) {
            return 'too_long';
        }
        if ( ! $dry_run && ! $this->db->update( $name, $column['name'], $key, $new ) ) {
            return 'failed';
        }
        return null;
    }

    private function record_change( array $job, Replacer $replacer, array $cell, array $result, bool $with_sample ): array {
        $table  = $cell['table'];
        $column = $cell['column'];
        if ( ! isset( $job['report'][ $table ][ $column ] ) ) {
            $job['report'][ $table ][ $column ] = array( 'cells' => 0, 'occurrences' => 0 );
        }
        $job['report'][ $table ][ $column ]['cells']       += 1;
        $job['report'][ $table ][ $column ]['occurrences'] += $result['occurrences'];
        $job['totals']['cells']       += 1;
        $job['totals']['occurrences'] += $result['occurrences'];
        $job = $this->note_reverse( $job, $cell['before'], $cell['after'] );
        if ( $with_sample && ! empty( $job['args']['samples'] ) && count( $job['samples'] ) < self::SAMPLES_MAX ) {
            $job['samples'][] = self::sample( $cell['label'], $cell['before'], $cell['after'], $replacer );
        }
        if ( ! empty( $job['args']['log'] ) ) {
            $job = self::add_log( $job, $table, $column, $cell['key'], (array) ( $result['log_data'] ?? array() ), $replacer );
        }
        return $job;
    }

    private function site_address( array $job, Replacer $replacer ): array {
        $unread = null;
        try {
            foreach ( $job['tables'] as $name ) {
                $pk = $this->site_address_key( $job, $name );
                if ( null === $pk ) {
                    continue;
                }
                foreach ( self::SITE_ADDRESS_OPTIONS as $option ) {
                    $job = $this->replace_site_address( $job, $replacer, $name, $pk, $option );
                }
            }
        } catch ( Database_Unread $e ) {
            $unread = $e;
        }
        if ( $this->needs_flush( $job ) ) {
            ( $this->flush_cache )();
            $job['cache']['flushed'] = true;
        }
        return null === $unread ? $job : $this->stop_unread( $job, $unread );
    }

    private function site_address_key( array $job, string $name ): ?array {
        $names = array_map(
            static function ( array $c ): string {
                return $c['name'];
            },
            $this->db->text_columns( $name )
        );
        if ( ! self::is_options_table( $name, $names ) || ! in_array( 'option_value', $names, true ) ) {
            return null;
        }
        if ( ! self::column_in_scope( $job['args'], $name, 'option_value' ) ) {
            return null;
        }
        $pk = $this->db->primary_key( $name );
        return $pk ? $pk : null;
    }

    private static function column_in_scope( array $args, string $table, string $column ): bool {
        $skip    = array_map( 'strval', (array) ( $args['skip_columns'] ?? array() ) );
        $include = array_map( 'strval', (array) ( $args['include_columns'] ?? array() ) );
        $ids     = array( $column, $table . '.' . $column );
        return ! ( array_intersect( $ids, $skip ) || ( $include && ! array_intersect( $ids, $include ) ) );
    }

    private function replace_site_address( array $job, Replacer $replacer, string $name, array $pk, string $option ): array {
        $rows = $this->db->fetch( $name, 'option_value', $pk, $replacer->needles(), null, 1, array( array( 'option_name', 'in', array( $option ) ) ) );
        if ( ! $rows ) {
            return $job;
        }
        $row    = $rows[0];
        $value  = (string) ( $row['option_value'] ?? '' );
        $result = $replacer->replace( $value );
        if ( ! empty( $result['kept'] ) ) {
            self::add_named( $job, 'credential_values', $name . '.option_value ' . $option );
        }
        if ( $result['value'] === $value ) {
            return $job;
        }
        $key = self::row_key( $pk, $row );
        if ( ! $job['dry_run'] && ! $this->db->update( $name, 'option_value', $key, $result['value'] ) ) {
            self::add_named( $job, 'failed', $name . '.option_value ' . $option );
            return $job;
        }
        $job['site_address'][] = array(
            'table'  => $name,
            'option' => $option,
            'before' => $replacer->as_shown( $value ),
            'after'  => $replacer->as_shown( $result['value'] ),
        );
        $cell = array(
            'table'  => $name,
            'column' => 'option_value',
            'key'    => $key,
            'label'  => $name . '.option_value ' . $option,
            'before' => $value,
            'after'  => $result['value'],
        );
        return $this->record_change( $job, $replacer, $cell, $result, false );
    }

    private function complete( array $job ): array {
        $job['status'] = 'completed';
        return $this->end( $job );
    }

    private function end( array $job ): array {
        $job['finished'] = gmdate( 'Y-m-d H:i:s', (int) floor( ( $this->clock )() ) );
        $job['updated']  = (int) floor( ( $this->clock )() );
        $flush           = $this->needs_flush( $job );
        if ( $flush ) {
            $job['cache']['flushed'] = true;
        }
        if ( ! $this->store->save( $job ) ) {
            throw self::unstored_end( $job );
        }
        if ( $flush ) {
            ( $this->flush_cache )();
        }
        if ( $this->on_finish ) {
            ( $this->on_finish )( $job );
        }
        return $job;
    }

    private static function unstored_end( array $job ): Job_Not_Stored {
        $id = (string) $job['id'];
        if ( 'completed' !== $job['status'] ) {
            return new Job_Not_Stored( sprintf( 'Search-replace job %1$s was not %2$s: WordPress did not store that, and the job is still stored as running. Try again.', $id, (string) $job['status'] ) );
        }
        $cells  = (int) $job['totals']['cells'];
        $tables = count( $job['report'] );
        if ( $job['dry_run'] ) {
            return new Job_Not_Stored(
                sprintf( 'The dry run of search-replace job %1$s reached its end, but WordPress did not store that, so it is still stored as running. Read it with {"job_id": "%1$s"} to finish it.', $id ),
                sprintf( 'The dry run of search-replace job %1$s reached its end (%2$d cells in %3$d tables would change), but WordPress did not store its final state, and the job is still stored as running. Reading it with {"job_id": "%1$s"} lets it finish again; a dry run changes nothing.', $id, $cells, $tables )
            );
        }
        return new Job_Not_Stored(
            sprintf( 'Job %1$s changed %2$d cells but WordPress did not store its end; it is still stored as running. Cancel it with {"job_id": "%1$s", "cancel": true}.', $id, $cells ),
            sprintf(
                'Search-replace job %1$s reached its end and changed %2$d cells in %3$d tables%4$s, but WordPress did not store its final state, and the job is still stored as running. Cancel it with {"job_id": "%1$s", "cancel": true} so that it does not run its last step again; the cancelled job may count fewer cells than were changed.',
                $id,
                $cells,
                $tables,
                $job['site_address'] ? ', the site address among them' : ''
            )
        );
    }

    public function summary( array $job, bool $with_lists = false ): array {
        $now     = (int) floor( ( $this->clock )() );
        $status  = (string) $job['status'];
        $stalled = 'running' === $status && $now - (int) $job['heartbeat'] > self::STALLED_AFTER;

        list( $rows, $more ) = self::report_rows( $job['report'] );
        $out                 = array(
            'job_id'   => (string) $job['id'],
            'status'   => $stalled ? 'stalled' : $status,
            'dry_run'  => (bool) $job['dry_run'],
            'old'      => (string) $job['args']['old'],
            'new'      => (string) $job['args']['new'],
            'progress' => self::progress( $job, $status ),
            'totals'   => array(
                'cells'       => (int) $job['totals']['cells'],
                'occurrences' => (int) $job['totals']['occurrences'],
                'tables'      => count( $job['report'] ),
            ),
            'report'   => $rows,
        );
        if ( $more ) {
            $out['report_more'] = $more;
        }
        if ( ! $job['dry_run'] ) {
            $out['changed'] = (int) $job['totals']['cells'] > 0;
        }
        $out         = self::with_outcome( $out, $job, $status );
        $out['next'] = self::next_hint( $job, $stalled );
        if ( $with_lists ) {
            $out = self::fit( self::with_lists( $out, $job ) );
        }
        return $out;
    }

    private static function report_rows( array $report ): array {
        $rows = array();
        $more = 0;
        foreach ( $report as $table => $columns ) {
            foreach ( $columns as $column => $counts ) {
                if ( count( $rows ) >= self::REPORT_MAX ) {
                    ++$more;
                    continue;
                }
                $rows[] = array(
                    'table'       => (string) $table,
                    'column'      => (string) $column,
                    'cells'       => (int) $counts['cells'],
                    'occurrences' => (int) $counts['occurrences'],
                );
            }
        }
        return array( $rows, $more );
    }

    private static function progress( array $job, string $status ): array {
        return array(
            'tables_done'  => min( (int) $job['cursor']['t'], count( $job['tables'] ) ),
            'tables_total' => count( $job['tables'] ),
            'current'      => 'running' === $status && isset( $job['tables'][ $job['cursor']['t'] ] ) ? (string) $job['tables'][ $job['cursor']['t'] ] : '',
        );
    }

    private static function with_outcome( array $out, array $job, string $status ): array {
        $skipped = array_filter(
            (array) $job['skipped'],
            static function ( $list ): bool {
                return is_array( $list ) && ! empty( $list['count'] );
            }
        );
        if ( $skipped ) {
            $out['skipped'] = $skipped;
        }
        if ( 'running' !== $status ) {
            $out['reversible'] = self::reversible( $job );
        }
        if ( $job['site_address'] ) {
            $out['site_address'] = self::site_address_summary( $job );
        }
        if ( ! $job['dry_run'] && 'running' !== $status ) {
            $out['cache'] = array(
                'object_cache_flushed' => (bool) $job['cache']['flushed'],
                'note'                 => 'Page caches (caching plugins, the host, a CDN) were not purged.',
            );
        }
        if ( $job['samples'] ) {
            $out['samples'] = $job['samples'];
        }
        if ( '' !== (string) $job['stop_reason'] ) {
            $out['stop_reason'] = (string) $job['stop_reason'];
        }
        return $out;
    }

    private static function site_address_summary( array $job ): array {
        return array(
            'changed' => ! $job['dry_run'],
            'rows'    => $job['site_address'],
            'note'    => $job['dry_run']
                ? 'The live run will change the site address. API keys are bound to the site\'s host and are refused on a new host until re-bound (Connections > API tokens > Re-bind to this site); OAuth grants issued for the old address stop working.'
                : 'The site address changed. API keys bound to the old host are refused until re-bound (Connections > API tokens > Re-bind to this site); OAuth grants issued for the old address stop working, and clients must authorize again.',
        );
    }

    private static function with_lists( array $out, array $job ): array {
        if ( ! empty( $job['args']['log'] ) ) {
            $out['log']      = array_values( (array) ( $job['log'] ?? array() ) );
            $out['log_more'] = (int) ( $job['log_more'] ?? 0 );
        }
        if ( ! empty( $job['args']['verbose'] ) ) {
            $out['checked']      = array_values( (array) ( $job['checked'] ?? array() ) );
            $out['checked_more'] = (int) ( $job['checked_more'] ?? 0 );
        }
        return $out;
    }

    private static function fit( array $out ): array {
        $size = static function ( $value ): int {
            $json = \wp_json_encode( $value, Server::RESULT_JSON_FLAGS );
            return is_string( $json ) ? strlen( $json ) : 0;
        };
        $budget = \Easy_MCP_AI\MCP\Reply_Limit::budget( self::RESULT_BUDGET );
        $total  = $size( $out );
        foreach ( array( 'log', 'checked' ) as $list ) {
            while ( $total > $budget && ! empty( $out[ $list ] ) ) {
                $dropped = array_pop( $out[ $list ] );
                ++$out[ $list . '_more' ];
                $total -= $size( $dropped ) + 1;
                if ( $total <= $budget ) {
                    $total = $size( $out );
                }
            }
        }
        return $out;
    }

    public static function replacer_options( array $args ): array {
        return array(
            'regex'           => ! empty( $args['regex'] ),
            'regex_flags'     => (string) ( $args['regex_flags'] ?? '' ),
            'regex_delimiter' => (string) ( $args['regex_delimiter'] ?? '' ),
            'regex_limit'     => isset( $args['regex_limit'] ) ? (int) $args['regex_limit'] : -1,
            'recurse_objects' => ! array_key_exists( 'recurse_objects', $args ) || (bool) $args['recurse_objects'],
            'log'             => ! empty( $args['log'] ),
        );
    }

    private static function add_log( array $job, string $table, string $column, array $key, array $leaves, Replacer $replacer ): array {
        $row   = $table . '.' . $column . ( $key ? ':' . implode( ',', array_values( self::shown_key( $key ) ) ) : '' );
        $entry = self::log_entry( $job['args'], $row, $leaves, $replacer );
        if ( null === $entry ) {
            return $job;
        }
        $bytes = strlen( $entry['row'] ) + strlen( $entry['old'] ) + strlen( $entry['new'] );
        $used  = (int) ( $job['log_bytes'] ?? 0 );
        if ( ! empty( $job['log_more'] ) || count( (array) ( $job['log'] ?? array() ) ) >= self::LOG_MAX || $used + $bytes > self::LOG_BYTES ) {
            $job['log_more'] = (int) ( $job['log_more'] ?? 0 ) + 1;
            return $job;
        }
        $job['log'][]     = $entry;
        $job['log_bytes'] = $used + $bytes;
        return $job;
    }

    private static function log_entry( array $args, string $row, array $leaves, Replacer $replacer ): ?array {
        $before   = isset( $args['before_context'] ) ? (int) $args['before_context'] : 40;
        $after    = isset( $args['after_context'] ) ? (int) $args['after_context'] : 40;
        $old_bits = array();
        $new_bits = array();
        foreach ( $leaves as $leaf ) {
            list( $o, $n ) = $replacer->log_bits( (string) $leaf, $before, $after );
            $old_bits      = array_merge( $old_bits, $o );
            $new_bits      = array_merge( $new_bits, $n );
        }
        if ( ! $old_bits ) {
            return null;
        }
        return array(
            'row' => $row,
            'old' => str_replace( array( "\r\n", "\n" ), ' ', implode( ' [...] ', $old_bits ) ),
            'new' => str_replace( array( "\r\n", "\n" ), ' ', implode( ' [...] ', $new_bits ) ),
        );
    }

    private static function add_checked( array &$job, string $item ): void {
        if ( count( (array) ( $job['checked'] ?? array() ) ) >= self::CHECKED_MAX ) {
            $job['checked_more'] = (int) ( $job['checked_more'] ?? 0 ) + 1;
            return;
        }
        $job['checked'][] = $item;
    }

    private function note_reverse( array $job, string $before, string $after ): array {
        if ( null !== $this->reverse && $this->reverse->replace( $after )['value'] !== $before ) {
            $job['reverse_differs'] = (int) ( $job['reverse_differs'] ?? 0 ) + 1;
        }
        return $job;
    }

    public static function reversible( array $job ): array {
        if ( ! empty( $job['args']['regex'] ) ) {
            return array( 'value' => false, 'reason' => 'regex' );
        }
        if ( '' === (string) $job['args']['new'] ) {
            return array( 'value' => false, 'reason' => 'empty_new' );
        }
        if ( (int) ( $job['reverse_differs'] ?? 0 ) > 0 ) {
            return array( 'value' => false, 'reason' => 'reverse_differs', 'cells_not_restored' => (int) $job['reverse_differs'] );
        }
        if ( (int) $job['new_present'] > 0 ) {
            return array( 'value' => false, 'reason' => 'new_already_present', 'cells_with_new' => (int) $job['new_present'] );
        }
        return array( 'value' => true, 'reason' => 'new_absent_before' );
    }

    private static function next_hint( array $job, bool $stalled ): string {
        $id = (string) $job['id'];
        if ( $stalled ) {
            return sprintf( 'No background step for over %d minutes. WP-Cron may be off (DISABLE_WP_CRON without a system cron) or not triggered on this site. Polling with {"job_id": "%s"} nudges WP-Cron; ask the site owner to check WP-Cron if it stays stalled.', (int) ( self::STALLED_AFTER / 60 ), $id );
        }
        switch ( (string) $job['status'] ) {
            case 'running':
                return sprintf( 'Still running in the background. Call this tool again with only {"job_id": "%s"} in about 30 seconds to see progress; do not start the same run again.', $id );
            case 'completed':
                if ( $job['dry_run'] ) {
                    return 0 === (int) $job['totals']['cells']
                        ? 'Dry run: nothing in scope would change.'
                        : 'Dry run: nothing was changed. To apply exactly this, call the tool again with the same arguments and dry_run false.';
                }
                return 0 === (int) $job['totals']['cells'] ? 'Nothing in scope matched; nothing was changed.' : 'Done. To undo, run the opposite replacement only when reversible.value is true.';
            case 'cancelled':
                return 'Cancelled. Tables before the stopping point keep their changes; none after it were touched.';
        }
        return 'Stopped. Tables before the stopping point keep their changes; none after it were touched. Read stop_reason.';
    }

    private static function too_long( string $value, array $column ): bool {
        if ( null !== ( $column['max_chars'] ?? null ) ) {
            $length = function_exists( 'mb_strlen' ) ? mb_strlen( $value, 'UTF-8' ) : strlen( $value );
            return $length > (int) $column['max_chars'];
        }
        if ( null !== ( $column['max_bytes'] ?? null ) ) {
            return strlen( $value ) > (int) $column['max_bytes'];
        }
        return false;
    }

    private static function is_credential_table( string $table, string $name_column ): bool {
        return ( 'option_name' === $name_column && 'options' === substr( $table, -7 ) )
            || ( 'meta_key' === $name_column && 'sitemeta' === substr( $table, -8 ) );
    }

    private static function refuses_rename( array $job, string $table, string $column, string $old, string $new ): bool {
        if ( self::another_sites_names( $job, $table, $column ) ) {
            return true;
        }
        if ( 'option_name' === $column && 'options' === substr( $table, -7 ) && in_array( \Easy_MCP_AI\Ascii::lower( rtrim( $new, ' ' ) ), self::SITE_ADDRESS_OPTIONS, true ) ) {
            return true;
        }
        if ( Option_Handler::key_is_secret( $old ) !== Option_Handler::key_is_secret( $new ) ) {
            return true;
        }
        return self::is_credential_table( $table, $column ) && ( self::kept_out( $job, $old ) || self::kept_out( $job, $new ) );
    }

    private const SITE_NAME_TABLES = array(
        'option_name' => array( 'options' ),
        'meta_key'    => array( 'postmeta', 'termmeta', 'commentmeta' ),
    );

    private static function own_site_tables( array $listed, string $prefix ): array {
        $own = array();
        foreach ( self::SITE_NAME_TABLES as $suffixes ) {
            foreach ( $suffixes as $suffix ) {
                $name = $prefix . $suffix;
                if ( in_array( $name, $listed, true ) ) {
                    $own[] = $name;
                    continue;
                }
                $folded = array_values(
                    array_filter(
                        $listed,
                        static function ( $table ) use ( $name ) {
                            return \Easy_MCP_AI\Ascii::lower( (string) $table ) === \Easy_MCP_AI\Ascii::lower( $name );
                        }
                    )
                );
                if ( 1 === count( $folded ) ) {
                    $own[] = (string) $folded[0];
                }
            }
        }
        return $own;
    }

    private static function another_sites_names( array $job, string $table, string $column ): bool {
        foreach ( self::SITE_NAME_TABLES[ $column ] ?? array() as $suffix ) {
            if ( \Easy_MCP_AI\Ascii::lower( $suffix ) === \Easy_MCP_AI\Ascii::lower( substr( $table, -strlen( $suffix ) ) ) ) {
                return ! in_array( $table, (array) ( $job['own_tables'] ?? array() ), true );
            }
        }
        return false;
    }

    private static function kept_out( array $job, string $row_name ): bool {
        $name = \Easy_MCP_AI\Ascii::lower( trim( $row_name ) );
        if ( 0 === strpos( $name, \Easy_MCP_AI\Credential_Options::CONNECTOR_PREFIX ) ) {
            return true;
        }
        return in_array( $name, array_map( array( \Easy_MCP_AI\Ascii::class, 'lower' ), $job['credential_options'] ), true );
    }

    private function conditions( array $job, string $name, array $table, string $key ): array {
        $column = (string) ( $table['name_column'] ?? '' );
        if ( ! self::is_credential_table( $name, $column ) ) {
            return $table[ $key ];
        }
        return array_merge( $table[ $key ], $this->credential_conditions( $job, $column ) );
    }

    private static function remember_credentials( array &$job ): void {
        $job['credential_options'] = array_values( array_unique( array_merge( array_map( 'strval', (array) ( $job['credential_options'] ?? array() ) ), \Easy_MCP_AI\Credential_Options::names() ) ) );
    }

    private function credential_conditions( array $job, string $column ): array {
        $names = array_merge( array_map( 'strval', (array) ( $job['credential_options'] ?? array() ) ), \Easy_MCP_AI\Credential_Options::names() );
        return array(
            array( $column, 'not_in', array_values( array_unique( $names ) ) ),
            array( $column, 'not_like', \Easy_MCP_AI\Credential_Options::CONNECTOR_PREFIX_LIKE ),
        );
    }

    private function note_credentials( array &$job, string $table, string $column, array $conditions ): void {
        $groups = array(
            array( (array) $conditions[0][2], array( array( $column, 'in', $conditions[0][2] ) ) ),
            array( array( \Easy_MCP_AI\Credential_Options::CONNECTOR_PREFIX ), array( array( $column, 'like', $conditions[1][2] ), $conditions[0] ) ),
        );
        foreach ( $groups as list( $needles, $where ) ) {
            $count = $this->db->count( $table, $column, $needles, $where );
            if ( $count < 1 ) {
                continue;
            }
            if ( ! isset( $job['skipped']['credential_options'] ) ) {
                $job['skipped']['credential_options'] = array( 'count' => 0, 'items' => array() );
            }
            $job['skipped']['credential_options']['count'] += $count;
            $room = self::NAMED_MAX - count( $job['skipped']['credential_options']['items'] );
            if ( $room > 0 ) {
                foreach ( $this->db->column_values( $table, $column, $column, $needles, $where, $room ) as $row_name ) {
                    $job['skipped']['credential_options']['items'][] = $table . '.' . $row_name;
                }
            }
        }
    }

    private static function is_options_table( string $table, array $names ): bool {
        return '' !== $table && 'options' === substr( $table, -7 ) && in_array( 'option_name', $names, true );
    }

    private static function named_list( array $items ): array {
        return array(
            'count' => count( $items ),
            'items' => array_slice( array_values( $items ), 0, self::NAMED_MAX ),
        );
    }

    private static function add_named( array &$job, string $bucket, string $item ): void {
        if ( ! isset( $job['skipped'][ $bucket ] ) ) {
            $job['skipped'][ $bucket ] = array( 'count' => 0, 'items' => array() );
        }
        ++$job['skipped'][ $bucket ]['count'];
        if ( count( $job['skipped'][ $bucket ]['items'] ) < self::NAMED_MAX ) {
            $job['skipped'][ $bucket ]['items'][] = $item;
        }
    }

    private static function sample( string $label, string $before, string $after, Replacer $replacer ): array {
        $before = $replacer->as_shown( $before );
        $after  = $replacer->as_shown( $after );
        $pos    = $replacer->first_match( $before );
        $start = max( 0, (int) $pos - self::SAMPLE_CONTEXT );
        $cut   = static function ( string $text ) use ( $start ): string {
            $piece = function_exists( 'mb_strcut' ) ? mb_strcut( $text, $start, 2 * self::SAMPLE_CONTEXT + 60, 'UTF-8' ) : substr( $text, $start, 2 * self::SAMPLE_CONTEXT + 60 );
            return (string) $piece;
        };
        return array(
            'cell'   => $label,
            'before' => $cut( $before ),
            'after'  => $cut( $after ),
        );
    }
}
