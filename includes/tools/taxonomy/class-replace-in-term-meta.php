<?php
namespace Easy_MCP_AI\Tools\Taxonomy;

use Easy_MCP_AI\History\Change_Recorder;
use Easy_MCP_AI\History\Rebuild_Planner;
use Easy_MCP_AI\Meta\Meta_Key;
use Easy_MCP_AI\Meta\Pods_Fields;
use Easy_MCP_AI\Nested_Secrets;
use Easy_MCP_AI\Privileged\Search_Replace\Replacer;
use Easy_MCP_AI\Privileged\Search_Replace\Runner;
use Easy_MCP_AI\Tools\ACF\Acf_Password_Values;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Posts\Replace_In_Post;
use Easy_MCP_AI\Tools\Posts\Text_Matcher;
use Easy_MCP_AI\Tools\Stored_Meta;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Replace_In_Term_Meta extends Base_Tool {

    use Term_Meta_Auth_Guard;
    use Term_Meta_Write_Rules;

    const MAX_TERMS = 50;

    const SAMPLES = 2;

    const SAMPLE_CONTEXT = 40;

    const MAX_REFERENCE_BYTES = 255;

    public function get_name() {
        return 'wp_replace_in_term_meta';
    }

    public function get_description() {
        return 'Search and replace a text in one meta key across the terms of a taxonomy (categories, tags, product categories, any custom taxonomy), without reading and sending each value back. Required: `taxonomy`, `key`, `search`, `replace` (may be empty). Dry run by default: it returns each term with its number of matches and before/after excerpts and writes nothing; send `dry_run` false to write. Case-sensitive, no regular expressions. Serialized arrays are replaced inside and stay valid, and the JSON-escaped form of the text (`https:\/\/`) is replaced too. A call takes up to 50 terms in ID order; while `more` is true, call again with `after_term_id` set to `next_after_term_id`, and do not repeat a finished call: a replacement that contains the search text would be applied twice. `expected_count` (the dry run\'s `matches_total`) refuses the call when the number has changed. A term is left as it is and listed in `skipped` with the reason when this account may not edit it or the key, the key holds several values, or its value holds a PHP object, is over 1 MB, holds JSON that would become invalid, or could not be put back by the change history, which hides credentials and cuts a text over 256 KB. Returns { changed, dry_run, taxonomy, key, matches_total, terms: [{ term_id, name, matches, samples }], skipped, failed, more, next_after_term_id, notice }.';
    }

    public function get_category() {
        return 'taxonomy';
    }

    public function get_required_capability() {
        return 'read';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => false,
            'openWorldHint'   => false,
        );
    }

    public function get_approval_policy( array $arguments ) {
        return self::is_dry_run( $arguments ) ? 'never' : 'inherit';
    }

    public function is_read_only_call( array $arguments ) {
        return self::is_dry_run( $arguments );
    }

    private static function is_dry_run( array $arguments ): bool {
        return ! isset( $arguments['dry_run'] ) || ( rest_is_boolean( $arguments['dry_run'] ) && rest_sanitize_boolean( $arguments['dry_run'] ) );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'taxonomy'       => array(
                    'type'        => 'string',
                    'description' => 'The taxonomy whose terms are searched, e.g. category, post_tag or product_cat.',
                ),
                'key'            => array(
                    'type'        => 'string',
                    'description' => 'The meta key whose values are changed. Every other key is left alone.',
                ),
                'search'         => array(
                    'type'        => 'string',
                    'description' => 'Text to find, byte for byte and case-sensitive. At most 500 bytes.',
                ),
                'replace'        => array(
                    'type'        => 'string',
                    'description' => 'Replacement text. An empty string deletes each match.',
                ),
                'dry_run'        => array(
                    'type'        => 'boolean',
                    'description' => 'Default true: report what would change and write nothing. false writes.',
                    'default'     => true,
                ),
                'term_ids'       => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'integer' ),
                    'description' => 'Only these terms of the taxonomy, at most 50. Default: every term.',
                ),
                'expected_count' => array(
                    'type'        => 'integer',
                    'description' => 'The matches this call must find in the terms it can change. Any other number is refused before anything is written.',
                ),
                'after_term_id'  => array(
                    'type'        => 'integer',
                    'description' => 'Go on after this term: the previous call\'s `next_after_term_id`.',
                ),
            ),
            'required'   => array( 'taxonomy', 'key', 'search', 'replace' ),
        );
    }

    public function execute( array $arguments ) {
        $request  = $this->request( $arguments );
        $replacer = new Replacer(
            $request['search'],
            $request['replace'],
            array(
                'recurse_objects' => false,
                'log'             => $request['dry_run'],
                'shown'           => array( Runner::class, 'shown' ),
            )
        );
        $found    = self::matching_terms( $request, $replacer );
        if ( array() === $found && ! Term_Meta_Rows::key_is_used( $request['taxonomy'], $request['key'] ) ) {
            throw new \InvalidArgumentException( sprintf( 'No term of the taxonomy %1$s has the meta key "%2$s". Nothing was changed.', $request['taxonomy'], $request['key'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $more  = count( $found ) > self::MAX_TERMS;
        $found = array_slice( $found, 0, self::MAX_TERMS );

        list( $planned, $skipped ) = $this->plan( $found, $request, $replacer );
        $total                     = array_sum( array_column( $planned, 'matches' ) );
        if ( null !== $request['expected_count'] && $request['expected_count'] !== $total ) {
            throw new \InvalidArgumentException( sprintf( 'expected_count is %1$d, but this call would replace %2$d matches in %3$d terms. Nothing was changed. Run it with dry_run true to see them.', $request['expected_count'], $total, count( $planned ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $done = $request['dry_run']
            ? array( 'terms' => self::shown_terms( $planned ), 'failed' => array(), 'changed' => false )
            : self::write( $planned, $request, $replacer );

        $reply = array(
            'changed'       => $done['changed'],
            'dry_run'       => $request['dry_run'],
            'taxonomy'      => $request['taxonomy'],
            'key'           => $request['key'],
            'matches_total' => (int) array_sum( array_column( $done['terms'], 'matches' ) ),
            'terms'         => $done['terms'],
            'skipped'       => $skipped,
            'failed'        => $done['failed'],
            'more'          => $more,
        );
        if ( $more ) {
            $reply['next_after_term_id'] = (int) end( $found );
        }
        $notice = self::notice( $reply );
        return null === $notice ? $reply : $reply + array( 'notice' => $notice );
    }

    private function request( array $arguments ): array {
        $this->validate_required( $arguments, array( 'taxonomy', 'key', 'search' ) );
        foreach ( array( 'taxonomy', 'key', 'search', 'replace' ) as $name ) {
            if ( ! isset( $arguments[ $name ] ) || is_bool( $arguments[ $name ] ) || ! is_scalar( $arguments[ $name ] ) ) {
                throw new \InvalidArgumentException( sprintf( '%s must be text. Nothing was changed.', $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $arguments[ $name ] = (string) $arguments[ $name ];
        }
        if ( $arguments['search'] === $arguments['replace'] ) {
            throw new \InvalidArgumentException( 'search and replace are the same text, so there is nothing to change.' );
        }
        Text_Matcher::check_length( $arguments['search'] );
        $key = $this->changeable_key( $arguments );
        return array(
            'taxonomy'       => $arguments['taxonomy'],
            'key'            => $key,
            'search'         => $arguments['search'],
            'replace'        => $arguments['replace'],
            'dry_run'        => self::boolean_arg( $arguments, 'dry_run', true, 'Nothing was changed.' ),
            'term_ids'       => $this->term_ids_arg( $arguments ),
            'expected_count' => isset( $arguments['expected_count'] ) ? self::whole_number_arg( $arguments['expected_count'], 'expected_count', 'the number of matches (0 or more)', 0 ) : null,
            'after'          => isset( $arguments['after_term_id'] ) ? self::whole_number_arg( $arguments['after_term_id'], 'after_term_id', 'the ID of a term (1 or more)', 1 ) : 0,
        );
    }

    private function changeable_key( array $arguments ): string {
        $taxonomy = get_taxonomy( $arguments['taxonomy'] );
        if ( ! $taxonomy ) {
            throw new \InvalidArgumentException( sprintf( 'There is no taxonomy "%s". Nothing was changed.', $arguments['taxonomy'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! current_user_can( $taxonomy->cap->edit_terms ) ) {
            throw new \RuntimeException( sprintf( 'Insufficient capability for taxonomy %s.', $arguments['taxonomy'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $key = $this->meta_key_arg( $arguments );
        if ( Meta_Key::reads_every_row( $key ) ) {
            throw new \InvalidArgumentException( 'The meta key "0" is read by WordPress as no key. Nothing was changed.' );
        }
        if ( is_protected_meta( $key, 'term' ) && ! current_user_can( 'manage_options' ) ) {
            throw new \RuntimeException( 'Protected meta keys require administrator privileges.' );
        }
        if ( Nested_Secrets::is_secret_key( $key ) ) {
            throw new \RuntimeException( sprintf( 'The name of the meta key "%s" says it holds a credential, whose value this tool does not search. Nothing was changed.', $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $this->refuse_blocked_key( $key );
        Pods_Fields::refuse( 'term', $arguments['taxonomy'], $key, false );
        return $key;
    }

    private function term_ids_arg( array $arguments ): array {
        if ( ! isset( $arguments['term_ids'] ) ) {
            return array();
        }
        $sent = $arguments['term_ids'];
        if ( ! is_array( $sent ) || array() === $sent || count( $sent ) > self::MAX_TERMS ) {
            throw new \InvalidArgumentException( sprintf( 'term_ids must be a list of 1 to %d term IDs. Nothing was changed.', self::MAX_TERMS ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $ids = array();
        foreach ( $sent as $value ) {
            $id   = $this->parse_required_id( $value, 'term_ids' );
            $term = get_term( $id, $arguments['taxonomy'] );
            if ( ! $term || is_wp_error( $term ) || $term->taxonomy !== $arguments['taxonomy'] ) {
                throw new \InvalidArgumentException( sprintf( 'Term %1$d is not in the taxonomy %2$s. Nothing was changed.', $id, $arguments['taxonomy'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $ids[] = $id;
        }
        return array_values( array_unique( $ids ) );
    }

    private static function matching_terms( array $request, Replacer $replacer ): array {
        $terms = array();
        $after = $request['after'];
        do {
            $found = Term_Meta_Rows::terms_holding( $request['taxonomy'], $request['key'], $replacer->needles(), $after, $request['term_ids'], self::MAX_TERMS + 1 );
            foreach ( $found as $term_id ) {
                $after = $term_id;
                if ( self::is_acf_password( $term_id, $request['key'] ) || ! self::shows_a_match( $term_id, $request['key'], $replacer ) ) {
                    continue;
                }
                $terms[] = $term_id;
                if ( count( $terms ) > self::MAX_TERMS ) {
                    return $terms;
                }
            }
        } while ( count( $found ) > self::MAX_TERMS );
        return $terms;
    }

    private function plan( array $term_ids, array $request, Replacer $replacer ): array {
        $planned = array();
        $skipped = array();
        foreach ( $term_ids as $term_id ) {
            try {
                $term = $this->editable_term( $term_id, $request['taxonomy'] );
                $this->assert_term_meta_key_allowed( $request['key'], $term, 'edit_term_meta' );
                $value  = self::single_value( Term_Meta_Rows::of_term( $term_id, $request['key'] ), $request['key'] );
                $result = self::replaced( $value, $request, $replacer );
                self::refuse_without_undo( $request['key'], $value, $result['value'] );
            } catch ( \RuntimeException | \InvalidArgumentException $e ) {
                $skipped[] = array( 'term_id' => $term_id, 'reason' => $e->getMessage() );
                continue;
            }
            $planned[] = array(
                'term_id' => $term_id,
                'name'    => (string) $term->name,
                'matches' => $result['occurrences'],
                'hash'    => md5( $value ),
                'samples' => self::samples( $result['log_data'] ?? array(), $request, $replacer ),
            );
        }
        return array( $planned, $skipped );
    }

    private static function is_acf_password( int $term_id, string $key ): bool {
        $references = Term_Meta_Rows::spelled( Term_Meta_Rows::of_term( $term_id, '_' . $key, self::MAX_REFERENCE_BYTES ), '_' . $key );
        return Acf_Password_Values::is_password_reference( $references[0]['value'] ?? null );
    }

    private static function shows_a_match( int $term_id, string $key, Replacer $replacer ): bool {
        foreach ( Term_Meta_Rows::spelled( Term_Meta_Rows::of_term( $term_id, $key ), $key ) as $row ) {
            if ( null === $row['value'] || $replacer->shows( $row['value'] ) ) {
                return true;
            }
        }
        return false;
    }

    private static function single_value( array $rows, string $key ): string {
        if ( array() === $rows ) {
            throw new \RuntimeException( 'The key was removed from the term meanwhile.' );
        }
        foreach ( $rows as $row ) {
            if ( $row['meta_key'] !== $key ) {
                throw new \RuntimeException( sprintf( 'The term holds the key in another spelling too: "%s".', $row['meta_key'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        if ( count( $rows ) > 1 ) {
            throw new \RuntimeException( 'The term holds several values under this key.' );
        }
        if ( null === $rows[0]['value'] ) {
            throw new \RuntimeException( sprintf( 'The value is %1$d bytes long and this tool changes at most %2$d.', $rows[0]['bytes'], Text_Matcher::MAX_SUBJECT_BYTES ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $rows[0]['value'];
    }

    private static function replaced( string $value, array $request, Replacer $replacer ): array {
        self::refuse_too_large( $value, $request, $replacer );
        $result = $replacer->replace( $value );
        if ( ! empty( $result['kept'] ) ) {
            throw new \RuntimeException( 'A match touches a stored credential.' );
        }
        if ( 'unchanged' === $result['status'] ) {
            throw new \RuntimeException( 'The text is only in the keys or the structure of a serialized array, which are not changed.' );
        }
        if ( 'changed' !== $result['status'] ) {
            throw new \RuntimeException(
                'partial' === $result['status'] || 'unsafe_object' === $result['status']
                    ? 'The value holds a PHP object.'
                    : 'The value is serialized PHP data that cannot be read, or is nested too deeply.'
            );
        }
        if ( self::breaks_json( self::for_core( $value ), self::for_core( $result['value'] ) ) ) {
            throw new \RuntimeException( 'JSON in the value would stop being valid JSON.' );
        }
        return $result;
    }

    private static function refuse_without_undo( string $key, string $before, string $after ): void {
        $row = array(
            'object_type'  => 'term_meta',
            'object_id'    => '0:' . $key,
            'before_value' => array( 'value' => self::for_core( $before ) ),
            'after_value'  => array( 'value' => self::for_core( $after ) ),
        );
        if ( Change_Recorder::stored_values( $row ) !== $row || null !== Rebuild_Planner::value_problem( $row, $row['before_value'] ) ) {
            throw new \RuntimeException( 'The change could not be undone: the change history hides credentials and cuts a text over 256 KB, and this value has one or the other.' );
        }
    }

    private static function breaks_json( $before, $after ): bool {
        if ( is_array( $before ) ) {
            foreach ( $before as $key => $member ) {
                if ( self::breaks_json( $member, $after[ $key ] ?? null ) ) {
                    return true;
                }
            }
            return false;
        }
        if ( is_string( $before ) && is_serialized( $before ) ) {
            // phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize, WordPress.PHP.NoSilencedErrors.Discouraged -- no class is allowed, and text that only looks serialized must not print a notice.
            return self::breaks_json(
                @unserialize( $before, array( 'allowed_classes' => false ) ),
                is_string( $after ) ? @unserialize( $after, array( 'allowed_classes' => false ) ) : null
            );
            // phpcs:enable
        }
        $data = is_string( $before ) ? json_decode( $before, true ) : null;
        if ( ! is_array( $data ) && ! is_string( $data ) ) {
            return false;
        }
        json_decode( is_string( $after ) ? $after : '', true );
        return JSON_ERROR_NONE !== json_last_error();
    }

    private static function refuse_too_large( string $value, array $request, Replacer $replacer ): void {
        $bound = strlen( $value );
        foreach ( $replacer->needles() as $needle ) {
            $bound += substr_count( $value, $needle ) * strlen( Replacer::json_inner( $request['replace'] ) );
        }
        if ( $bound > Replace_In_Post::MAX_RESULT_BYTES ) {
            throw new \RuntimeException( sprintf( 'The value could become longer than %d bytes.', Replace_In_Post::MAX_RESULT_BYTES ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function for_core( string $stored ) {
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize, WordPress.PHP.NoSilencedErrors.Discouraged -- no class is allowed; text that only looks serialized is refused below and must not print a notice.
        $value = is_serialized( $stored ) ? @unserialize( $stored, array( 'allowed_classes' => false ) ) : $stored;
        if ( Stored_Meta::form( wp_unslash( wp_slash( $value ) ) ) !== $stored ) {
            throw new \RuntimeException( 'WordPress would store the value in another form than it is in now.' );
        }
        return $value;
    }

    private static function samples( array $texts, array $request, Replacer $replacer ): array {
        $new     = array( $request['replace'], Replacer::json_inner( $request['replace'] ) );
        $samples = array();
        foreach ( $texts as $text ) {
            foreach ( $replacer->needles() as $needle ) {
                $at = strpos( $text, $needle );
                while ( false !== $at && count( $samples ) < self::SAMPLES ) {
                    $before    = Text_Matcher::window( $text, $at, strlen( $needle ), self::SAMPLE_CONTEXT );
                    $after     = str_replace( $replacer->needles(), $new, $before );
                    $samples[] = array(
                        'before' => $before,
                        'after'  => Text_Matcher::window( $after, 0, strlen( $after ), 0 ),
                    );
                    $at        = strpos( $text, $needle, min( strlen( $text ), $at + strlen( $needle ) + self::SAMPLE_CONTEXT ) );
                }
            }
        }
        return $samples;
    }

    private static function write( array $planned, array $request, Replacer $replacer ): array {
        $terms   = array();
        $failed  = array();
        $changed = false;
        foreach ( $planned as $plan ) {
            $written = false;
            try {
                $before = self::single_value( Term_Meta_Rows::of_term( $plan['term_id'], $request['key'] ), $request['key'] );
                if ( md5( $before ) !== $plan['hash'] ) {
                    throw new \RuntimeException( 'Something else changed the value meanwhile, so it was left as it is.' );
                }
                $wanted = self::replaced( $before, $request, $replacer )['value'];
                $written = true === update_term_meta( $plan['term_id'], $request['key'], wp_slash( self::for_core( $wanted ) ), self::for_core( $before ) );
                $stored  = Term_Meta_Rows::of_term( $plan['term_id'], $request['key'], Replace_In_Post::MAX_RESULT_BYTES )[0]['value'] ?? null;
                if ( $stored === $wanted ) {
                    $changed = true;
                    $terms[] = array( 'term_id' => $plan['term_id'], 'name' => $plan['name'], 'matches' => $plan['matches'] );
                    continue;
                }
                $changed = $changed || $stored !== $before;
                $reason  = $stored === $before
                    ? 'WordPress did not store the value: a plugin or the database refused it.'
                    : 'The value stored is not the one sent: a plugin changed it, or something else wrote it meanwhile.';
            } catch ( \RuntimeException | \InvalidArgumentException $e ) {
                $reason  = $e->getMessage();
                $changed = $changed || $written;
            }
            $failed[] = array( 'term_id' => $plan['term_id'], 'reason' => $reason );
        }
        return array( 'terms' => $terms, 'failed' => $failed, 'changed' => $changed );
    }

    private static function shown_terms( array $planned ): array {
        return array_map(
            static function ( array $plan ): array {
                unset( $plan['hash'] );
                return $plan;
            },
            $planned
        );
    }

    private static function notice( array $reply ): ?string {
        if ( $reply['changed'] ) {
            return null;
        }
        if ( $reply['dry_run'] && $reply['matches_total'] > 0 ) {
            return sprintf( 'Dry run: nothing was written. To write these terms, call again with dry_run false, expected_count %d and otherwise the same arguments.', $reply['matches_total'] );
        }
        return array() !== $reply['failed']
            ? 'Nothing was changed: no value was stored.'
            : 'Nothing was changed: no value this call could change holds the search text.';
    }
}
