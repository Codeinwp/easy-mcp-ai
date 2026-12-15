<?php

namespace Easy_MCP_AI\TranslatePress;

use Easy_MCP_AI\Builders\Layout_Adapter;
use Easy_MCP_AI\Loco\String_Check;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class TranslatePress_Store {

    const TESTED_VERSIONS = array( '3.4.2' );

    const CLASSES = array( 'TRP_Translate_Press', 'TRP_Query', 'TRP_Editor_Api_Regular_Strings', 'TRP_Gettext_Insert_Update', 'TRP_Plural_Forms', 'TRP_Process_Gettext' );

    const FUNCTIONS = array( 'trp_sanitize_string' );

    const TYPES = array( 'content', 'interface' );

    const STATUSES = array(
        0 => 'untranslated',
        1 => 'machine_translated',
        2 => 'reviewed',
        3 => 'similar_translated',
        4 => 'language_file',
    );

    const NOT_STORED = 'not_stored';

    const STATUS_FILTERS = array( 'untranslated', 'machine_translated', 'reviewed' );

    const BLOCK_TYPES = array(
        0 => 'string',
        1 => 'translation_block',
        2 => 'deprecated_block',
    );

    const MAX_WRITE = 50;

    const NO_CONTEXT = 'trp_context';

    const LOCK_PREFIX = 'easy_mcp_ai_translatepress_lock_';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;

    public static function is_active(): bool {
        return class_exists( 'TRP_Translate_Press' ) && defined( 'TRP_PLUGIN_VERSION' );
    }

    public static function missing(): ?string {
        foreach ( self::CLASSES as $class ) {
            if ( ! class_exists( $class ) ) {
                return $class;
            }
        }
        foreach ( self::FUNCTIONS as $function ) {
            if ( ! function_exists( $function ) ) {
                return $function . '()';
            }
        }
        return null;
    }

    public static function require_translatepress(): void {
        if ( ! self::is_active() ) {
            throw new \RuntimeException( 'TranslatePress is not active on this site.' );
        }
        $missing = self::missing();
        if ( null !== $missing ) {
            throw new \RuntimeException( sprintf( 'This version of TranslatePress (%1$s) has no %2$s, which these tools use. Update Easy MCP AI, or edit the string in TranslatePress.', self::version(), $missing ) );
        }
    }

    public static function version(): string {
        return defined( 'TRP_PLUGIN_VERSION' ) ? (string) TRP_PLUGIN_VERSION : '';
    }

    public static function writes_here(): bool {
        return Layout_Adapter::writes_on( self::version(), self::TESTED_VERSIONS, array() );
    }

    public static function require_tested_version(): void {
        if ( ! self::writes_here() ) {
            throw new \RuntimeException( sprintf( 'Saving translations is tested with TranslatePress %1$s and its later patch releases, and this site runs %2$s, whose tables or save may differ. Nothing was changed. Edit the string in TranslatePress, or update Easy MCP AI.', implode( ', ', self::TESTED_VERSIONS ), self::version() ) );
        }
    }

    public static function capability(): string {
        if ( ! self::is_active() ) {
            return 'manage_options';
        }
        $capability = apply_filters( 'trp_translating_capability', 'manage_options' );
        return is_string( $capability ) && '' !== trim( $capability ) ? $capability : 'manage_options';
    }

    public static function languages(): array {
        $settings  = self::settings();
        $default   = isset( $settings['default-language'] ) && is_string( $settings['default-language'] ) ? $settings['default-language'] : '';
        $languages = array();
        foreach ( (array) ( $settings['translation-languages'] ?? array() ) as $code ) {
            if ( is_string( $code ) && $code !== $default ) {
                $languages[] = $code;
            }
        }
        return array(
            'default'               => $default,
            'translation_languages' => $languages,
        );
    }

    public static function require_language( $value ): string {
        $languages = self::languages();
        if ( is_string( $value ) && in_array( $value, $languages['translation_languages'], true ) ) {
            return $value;
        }
        if ( is_string( $value ) && $value === $languages['default'] ) {
            throw new \InvalidArgumentException( sprintf( 'language_code %1$s is TranslatePress\'s default language, which holds the originals and has no translations. Use one of %2$s. Nothing was changed.', $value, self::named( $languages['translation_languages'] ) ) );
        }
        throw new \InvalidArgumentException( sprintf( 'language_code must be one of %1$s (the languages TranslatePress translates into on this site), not %2$s. Nothing was changed.', self::named( $languages['translation_languages'] ), is_string( $value ) ? '"' . $value . '"' : 'that value' ) );
    }

    public static function require_type( $value ): string {
        if ( is_string( $value ) && in_array( $value, self::TYPES, true ) ) {
            return $value;
        }
        throw new \InvalidArgumentException( 'type must be content (the text of pages and posts) or interface (theme and plugin strings). Nothing was changed.' );
    }

    public static function strings( string $type, ?string $language, array $filters, int $page, int $per_page ): array {
        global $wpdb;
        $languages = null === $language ? self::languages()['translation_languages'] : array( $language );
        $originals = self::originals_table( $type );
        if ( ! self::table_exists( $originals ) ) {
            return array(
                'total'   => 0,
                'strings' => array(),
            );
        }
        $tables = array();
        foreach ( $languages as $code ) {
            $table           = self::rows_table( $type, $code );
            $tables[ $code ] = self::table_exists( $table ) ? $table : null;
        }
        $where = self::where( $type, $tables, $filters );
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names come from TranslatePress; values are prepared in where().
        $total = (int) self::read( "SELECT COUNT(*) AS n FROM `{$originals}` o WHERE {$where}" )[0]['n'];
        $rows  = self::read( $wpdb->prepare( "SELECT * FROM `{$originals}` o WHERE {$where} ORDER BY o.id LIMIT %d OFFSET %d", $per_page, ( $page - 1 ) * $per_page ) );
        // phpcs:enable
        $texts   = array_column( $rows, 'original', 'id' );
        $by_lang = array();
        foreach ( $tables as $code => $table ) {
            $by_lang[ $code ] = null === $table ? array() : self::rows( $type, $code, $texts );
        }
        $strings = array();
        foreach ( $rows as $original ) {
            $strings[] = self::string_row( $type, $original, $by_lang );
        }
        return array(
            'total'   => $total,
            'strings' => $strings,
        );
    }

    private static function where( string $type, array $tables, array $filters ): string {
        global $wpdb;
        $clauses = array( '1=1' );
        $row_of = 'content' === $type ? '( t.original = o.original AND t.original = BINARY o.original )' : 't.original_id = o.id';
        if ( 'content' === $type && $filters['post_id'] > 0 ) {
            $meta      = self::query()->get_table_name_for_original_meta();
            $clauses[] = $wpdb->prepare( "o.id IN ( SELECT original_id FROM `{$meta}` WHERE meta_key = %s AND meta_value = %s )", self::query()->get_meta_key_for_post_parent_id(), (string) $filters['post_id'] ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        }
        if ( 'interface' === $type && '' !== $filters['domain'] ) {
            $clauses[] = $wpdb->prepare( 'o.domain = %s', $filters['domain'] );
        }
        if ( '' !== $filters['search'] ) {
            $exact   = strlen( $filters['search'] ) >= 2 && '"' === $filters['search'][0] && '"' === substr( $filters['search'], -1 );
            $term    = $exact ? substr( $filters['search'], 1, -1 ) : $filters['search'];
            $match   = $exact ? '= %s' : 'LIKE %s';
            $value   = $exact ? $term : '%' . $wpdb->esc_like( $term ) . '%';
            $any     = array( $wpdb->prepare( "o.original {$match}", $value ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            if ( 'interface' === $type ) {
                $any[] = $wpdb->prepare( "o.original_plural {$match}", $value ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            }
            foreach ( array_filter( $tables ) as $table ) {
                $any[] = $wpdb->prepare( "EXISTS ( SELECT 1 FROM `{$table}` t WHERE {$row_of} AND t.translated {$match} )", $value ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            }
            $clauses[] = '( ' . implode( ' OR ', $any ) . ' )';
        }
        if ( array() !== $filters['statuses'] ) {
            $any = array();
            foreach ( $tables as $code => $table ) {
                foreach ( $filters['statuses'] as $status ) {
                    if ( 'untranslated' === $status && null === $table ) {
                        $any[] = '1=1';
                    } elseif ( 'untranslated' === $status && 'content' === $type ) {
                        $any[] = "NOT EXISTS ( SELECT 1 FROM `{$table}` t WHERE {$row_of} AND t.status <> 0 )";
                    } elseif ( 'untranslated' === $status ) {
                        $forms = sprintf( "CASE WHEN o.original_plural <> '' THEN %d ELSE 1 END", self::plural_count( (string) $code ) );
                        $any[] = "( SELECT COUNT( DISTINCT t.plural_form ) FROM `{$table}` t WHERE {$row_of} AND t.status <> 0 AND t.plural_form < {$forms} ) < {$forms}";
                    } elseif ( null !== $table ) {
                        $any[] = sprintf( "EXISTS ( SELECT 1 FROM `{$table}` t WHERE {$row_of} AND t.status = %d )", (int) array_search( $status, self::STATUSES, true ) );
                    }
                }
            }
            $clauses[] = array() === $any ? '1=0' : '( ' . implode( ' OR ', $any ) . ' )';
        }
        return implode( ' AND ', $clauses );
    }

    private static function string_row( string $type, array $original, array $by_lang ): array {
        $id   = (int) $original['id'];
        $item = array(
            'original_id' => $id,
            'original'    => (string) $original['original'],
        );
        if ( 'interface' === $type ) {
            $item['plural_original'] = (string) ( $original['original_plural'] ?? '' );
            $item['domain']          = (string) ( $original['domain'] ?? '' );
            $item['context']         = self::NO_CONTEXT === (string) ( $original['context'] ?? '' ) ? '' : (string) ( $original['context'] ?? '' );
        }
        $item['translations'] = array();
        foreach ( $by_lang as $code => $rows ) {
            $forms       = $rows[ $id ] ?? array();
            $translation = self::shown( $forms[0] ?? null );
            if ( 'content' === $type && isset( $forms[0] ) ) {
                $translation['block_type'] = self::BLOCK_TYPES[ (int) $forms[0]['block_type'] ] ?? (string) $forms[0]['block_type'];
            }
            if ( 'interface' === $type && '' !== $item['plural_original'] ) {
                $plurals = array();
                for ( $form = 1; $form < self::plural_count( (string) $code ); $form++ ) {
                    $plurals[] = self::shown( $forms[ $form ] ?? null );
                }
                $translation['plurals'] = $plurals;
            }
            $item['translations'][ $code ] = $translation;
        }
        return $item;
    }

    private static function shown( ?array $row ): array {
        if ( null === $row ) {
            return array(
                'translation' => '',
                'status'      => self::NOT_STORED,
            );
        }
        return array(
            'translation' => (string) $row['translated'],
            'status'      => self::status_name( (int) $row['status'] ),
        );
    }

    public static function status_name( int $status ): string {
        return self::STATUSES[ $status ] ?? (string) $status;
    }

    private static function rows( string $type, string $language, array $originals, string $outcome = 'Nothing was changed.' ): array {
        global $wpdb;
        if ( array() === $originals ) {
            return array();
        }
        $table = self::rows_table( $type, $language );
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the table name comes from TranslatePress; the IDs are integers and the texts prepared.
        if ( 'interface' === $type ) {
            $in    = implode( ',', array_map( 'intval', array_keys( $originals ) ) );
            $found = self::read( "SELECT id, original_id, original, translated, status, 0 AS block_type, plural_form FROM `{$table}` WHERE original_id IN ( {$in} ) ORDER BY id", $outcome );
        } else {
            $texts = implode( ',', array_fill( 0, count( $originals ), '%s' ) );
            $found = self::read( $wpdb->prepare( "SELECT id, original_id, original, translated, status, block_type, 0 AS plural_form FROM `{$table}` WHERE original IN ( {$texts} ) ORDER BY id", array_values( array_map( 'strval', $originals ) ) ), $outcome );
        }
        // phpcs:enable
        $by_text = array();
        foreach ( 'content' === $type ? $originals : array() as $id => $text ) {
            $by_text[ (string) $text ][] = (int) $id;
        }
        $rows = array();
        foreach ( $found as $row ) {
            foreach ( 'content' === $type ? ( $by_text[ (string) $row['original'] ] ?? array() ) : array( (int) $row['original_id'] ) as $id ) {
                if ( ! isset( $originals[ $id ] ) ) {
                    continue;
                }
                $form = (int) $row['plural_form'];
                $kept = $rows[ $id ][ $form ] ?? null;
                if ( null === $kept || ( 0 === (int) $kept['status'] && 0 !== (int) $row['status'] ) || ( 0 !== (int) $row['status'] && empty( $kept['translated'] ) && ! empty( $row['translated'] ) ) ) {
                    $rows[ $id ][ $form ] = $row;
                }
            }
        }
        return $rows;
    }

    public static function plan( string $type, string $language, $list ): array {
        if ( is_string( $list ) ) {
            $list = json_decode( $list, true );
        }
        if ( ! is_array( $list ) || array() === $list ) {
            throw new \InvalidArgumentException( 'translations must be a non-empty list of { original_id, translation } objects. Nothing was changed.' );
        }
        if ( count( $list ) > self::MAX_WRITE ) {
            throw new \InvalidArgumentException( sprintf( 'translations holds %1$d strings; send at most %2$d in one call. Nothing was changed.', count( $list ), self::MAX_WRITE ) );
        }
        $table = self::rows_table( $type, $language );
        if ( ! self::table_exists( $table ) ) {
            throw new \RuntimeException( sprintf( 'TranslatePress has not created its %1$s table for %2$s yet; it does when a page is first viewed in that language. Nothing was changed.', 'content' === $type ? 'page content' : 'interface string', $language ) );
        }
        $sent = array();
        foreach ( array_values( $list ) as $n => $item ) {
            $id = is_array( $item ) && isset( $item['original_id'] ) ? self::positive_id( $item['original_id'] ) : null;
            if ( null === $id || ! isset( $item['translation'] ) || ! is_string( $item['translation'] ) ) {
                throw new \InvalidArgumentException( sprintf( 'translations[%1$d] needs `original_id` (a number%2$s) and `translation` (text). Nothing was changed.', $n, Post_Type_Tool_Hint::may_reach( 'wp_translatepress_list_strings' ) ? ', as wp_translatepress_list_strings returns it' : '' ) );
            }
            if ( isset( $sent[ $id ] ) ) {
                throw new \InvalidArgumentException( sprintf( 'translations[%d] repeats a string sent earlier in the list. Nothing was changed.', $n ) );
            }
            $sent[ $id ] = $item;
        }
        $originals = self::originals( $type, array_keys( $sent ) );
        $rows      = self::rows( $type, $language, array_column( $originals, 'original', 'id' ) );
        $entries   = array();
        $texts     = array();
        $n         = 0;
        foreach ( $sent as $id => $item ) {
            if ( ! isset( $originals[ $id ] ) ) {
                throw new \InvalidArgumentException( sprintf( 'translations[%1$d]: TranslatePress has no %2$s string with original_id %3$d.%4$s Nothing was changed.', $n, 'content' === $type ? 'page content' : 'interface', $id, Post_Type_Tool_Hint::may_reach( 'wp_translatepress_list_strings' ) ? ' Find it with wp_translatepress_list_strings.' : '' ) );
            }
            $text = (string) $originals[ $id ]['original'];
            if ( 'content' === $type && isset( $texts[ $text ] ) ) {
                throw new \InvalidArgumentException( sprintf( 'translations[%1$d] has the text of translations[%2$d], and TranslatePress shows one translation for both. Send one of them. Nothing was changed.', $n, $texts[ $text ] ) );
            }
            $texts[ $text ] = $n;
            $entries[] = self::entry( $type, $language, $n, $originals[ $id ], $item, $rows[ $id ] ?? array() );
            ++$n;
        }
        return array(
            'type'     => $type,
            'language' => $language,
            'entries'  => $entries,
        );
    }

    private static function entry( string $type, string $language, int $n, array $original, array $item, array $rows ): array {
        $plurals = array();
        if ( isset( $item['plurals'] ) ) {
            if ( ! is_array( $item['plurals'] ) || '' === (string) ( $original['original_plural'] ?? '' ) ) {
                throw new \InvalidArgumentException( sprintf( 'translations[%d]: `plurals` is only for an interface string that has a plural original. Nothing was changed.', $n ) );
            }
            $plurals = array_values( $item['plurals'] );
            if ( count( $plurals ) > self::plural_count( $language ) - 1 ) {
                throw new \InvalidArgumentException( sprintf( 'translations[%1$d]: %2$s has %3$d plural form(s) besides the first, and %4$d were sent in `plurals`. Nothing was changed.', $n, $language, self::plural_count( $language ) - 1, count( $plurals ) ) );
            }
            foreach ( $plurals as $text ) {
                if ( ! is_string( $text ) ) {
                    throw new \InvalidArgumentException( sprintf( 'translations[%d]: every item of `plurals` must be text. Nothing was changed.', $n ) );
                }
            }
        }
        $forms = array();
        foreach ( array_merge( array( (string) $item['translation'] ), $plurals ) as $form => $text ) {
            $clean = self::sanitized( $type, $text );
            if ( $clean !== trim( $text ) ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( 'translations[%1$d]%2$s would be stored by TranslatePress as "%3$s": it removes scripts, %%xx sequences and HTML wp_kses_post() does not allow. Send the text as it should be stored. Nothing was changed.', $n, 0 === $form ? '' : ' plurals[' . ( $form - 1 ) . ']', $clean ) );
            }
            if ( 'content' === $type && '0' === $clean ) {
                throw new \InvalidArgumentException( sprintf( 'translations[%d]: TranslatePress would save "0" and keep showing the original, since it reads "0" as no translation. Nothing was changed.', $n ) );
            }
            if ( 'interface' === $type && '' !== $clean ) {
                $where   = 0 === $form ? '' : ' plurals[' . ( $form - 1 ) . ']';
                $refusal = ( new String_Check() )->refusal( (string) $original['original'], $clean, '', (string) ( $original['original_plural'] ?? '' ) );
                if ( null !== $refusal ) {
                    throw Detailed_Runtime_Error::for_validation( sprintf( 'translations[%1$d]%2$s is refused: %3$s Nothing was changed.', $n, $where, $refusal ) );
                }
                $reference = 0 !== $form && '' !== (string) $original['original_plural'] ? (string) $original['original_plural'] : (string) $original['original'];
                if ( ! self::process_gettext()->is_sprintf_compatible( $clean, $reference ) ) {
                    throw Detailed_Runtime_Error::for_validation( sprintf( 'translations[%1$d]%2$s does not hold the placeholders of "%3$s" (%%s, %%d and the like), so TranslatePress would save it and not show it. Keep every placeholder of the original. Nothing was changed.', $n, $where, $reference ) );
                }
            }
            $row     = isset( $rows[ $form ] ) ? self::typed_row( $rows[ $form ] ) : null;
            $forms[] = array(
                'plural_form' => $form,
                'row'         => $row,
                'translation' => $clean,
                'status'      => ( 'interface' === $type ? empty( $clean ) : '' === $clean ) ? 0 : 2,
                'changed'     => null === $row ? '' !== $clean : $row['translated'] !== $clean,
            );
        }
        return array(
            'index'       => $n,
            'original_id' => (int) $original['id'],
            'original'    => $original,
            'forms'       => $forms,
        );
    }

    public static function save( string $type, string $language, $list ): array {
        $name = self::LOCK_PREFIX . strtolower( $language );
        $lock = Option_Lock::acquire_waiting( $name, self::LOCK_TTL, self::LOCK_WAIT, 'wp_translatepress_update_translations' );
        try {
            $plan    = self::plan( $type, $language, $list );
            $changed = self::changed_forms( $plan );
            if ( array() !== $changed ) {
                self::require_lock( $name, $lock, '' );
                $plan = self::create_missing( $plan, $changed );
                self::require_lock( $name, $lock, self::created_note( $plan ) );
                try {
                    self::write( $plan, $changed );
                } catch ( \Exception $e ) {
                    if ( '' === self::created_note( $plan ) || $e instanceof Detailed_Tool_Error ) {
                        throw $e;
                    }
                    throw Detailed_Runtime_Error::fitted( $e->getMessage() . self::created_note( $plan ) );
                }
            }
            $after = array() === $changed ? 'Nothing was changed.' : sprintf( 'The translations were handed to TranslatePress, so whether it stored them is not known. Read the strings with %s before calling again.', Post_Type_Tool_Hint::may_reach( 'wp_translatepress_list_strings' ) ? 'wp_translatepress_list_strings' : 'TranslatePress' ) . self::created_note( $plan );
            return self::reply( $plan, self::rows( $type, $language, self::texts( $plan ), $after ) );
        } finally {
            Option_Lock::release( $name, $lock );
        }
    }

    private static function require_lock( string $name, string $lock, string $note ): void {
        if ( ! Option_Lock::holds( $name, $lock ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( '%1$s %2$s Call again.', Option_Lock::lost_cause( 'wp_translatepress_update_translations', self::LOCK_TTL ), '' === $note ? 'Nothing was changed.' : 'No translation was saved.' . $note ) );
        }
    }

    private static function created_note( array $plan ): string {
        $created = array();
        foreach ( $plan['entries'] as $entry ) {
            foreach ( $entry['forms'] as $form ) {
                if ( ! empty( $form['created'] ) ) {
                    $created[] = self::form_name( $entry['index'], $form['plural_form'] );
                }
            }
        }
        return array() === $created ? '' : sprintf( ' TranslatePress had already created the empty row of %1$s in %2$s, as viewing the page in that language does, and that row stays.', implode( ', ', $created ), $plan['language'] );
    }

    private static function form_name( int $index, int $form ): string {
        return 'translations[' . $index . ']' . ( 0 === $form ? '' : ' plurals[' . ( $form - 1 ) . ']' );
    }

    private static function texts( array $plan ): array {
        $texts = array();
        foreach ( $plan['entries'] as $entry ) {
            $texts[ $entry['original_id'] ] = (string) $entry['original']['original'];
        }
        return $texts;
    }

    private static function changed_forms( array $plan ): array {
        $changed = array();
        foreach ( $plan['entries'] as $e => $entry ) {
            foreach ( $entry['forms'] as $f => $form ) {
                if ( $form['changed'] ) {
                    $changed[] = array( $e, $f );
                }
            }
        }
        return $changed;
    }

    private static function create_missing( array $plan, array $changed ): array {
        $missing = array();
        $names   = array();
        foreach ( $changed as list( $e, $f ) ) {
            if ( null === $plan['entries'][ $e ]['forms'][ $f ]['row'] ) {
                $missing[] = array( $e, $f );
                $names[]   = self::form_name( $plan['entries'][ $e ]['index'], $plan['entries'][ $e ]['forms'][ $f ]['plural_form'] );
            }
        }
        if ( array() === $missing ) {
            return $plan;
        }
        if ( 'content' === $plan['type'] ) {
            $texts = array();
            foreach ( $missing as list( $e ) ) {
                $texts[] = (string) $plan['entries'][ $e ]['original']['original'];
            }
            self::query()->insert_strings( $texts, $plan['language'] );
        } else {
            $strings = array();
            foreach ( $missing as list( $e, $f ) ) {
                $original  = $plan['entries'][ $e ]['original'];
                $strings[] = array(
                    'original'        => (string) $original['original'],
                    'translated'      => '',
                    'domain'          => (string) $original['domain'],
                    'context'         => (string) $original['context'],
                    'original_plural' => (string) $original['original_plural'],
                    'plural_form'     => (int) $plan['entries'][ $e ]['forms'][ $f ]['plural_form'],
                );
            }
            self::query()->get_query_component( 'gettext_insert_update' )->insert_gettext_strings( $strings, $plan['language'] );
        }
        $rows = self::rows( $plan['type'], $plan['language'], self::texts( $plan ), sprintf( 'No translation was saved, and TranslatePress may have created the empty row of %1$s in %2$s, as viewing the page in that language does.', implode( ', ', $names ), $plan['language'] ) );
        $absent = null;
        foreach ( $missing as list( $e, $f ) ) {
            $form = $plan['entries'][ $e ]['forms'][ $f ]['plural_form'];
            $row  = $rows[ $plan['entries'][ $e ]['original_id'] ][ $form ] ?? null;
            if ( null === $row ) {
                $absent = $absent ?? self::form_name( $plan['entries'][ $e ]['index'], $form );
                continue;
            }
            $plan['entries'][ $e ]['forms'][ $f ]['row']     = self::typed_row( $row );
            $plan['entries'][ $e ]['forms'][ $f ]['created'] = true;
        }
        if ( null !== $absent ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'TranslatePress did not create its row for %1$s in %2$s, so nothing was translated. Edit the string in TranslatePress.%3$s', $absent, $plan['language'], self::created_note( $plan ) ) );
        }
        return $plan;
    }

    private static function write( array $plan, array $forms ): void {
        $settings = self::settings();
        $changed  = array();
        foreach ( $forms as list( $e, $f ) ) {
            $changed[] = array( $plan['entries'][ $e ], $plan['entries'][ $e ]['forms'][ $f ] );
        }
        if ( 'content' === $plan['type'] ) {
            $strings = array();
            foreach ( $changed as list( $entry, $form ) ) {
                $strings[] = (object) array(
                    'id'         => $form['row']['id'],
                    'original'   => (string) $entry['original']['original'],
                    'translated' => $form['translation'],
                    'status'     => $form['status'],
                    'block_type' => $form['row']['block_type'],
                );
            }
            $editor = new class( $settings ) extends \TRP_Editor_Api_Regular_Strings {
                public function save_for_call( array $strings ): array {
                    return (array) $this->save_translations_of_strings( $strings );
                }
            };
            $editor->save_for_call( array( $plan['language'] => $strings ) );
            return;
        }
        $updates = array();
        foreach ( $changed as list( $entry, $form ) ) {
            $updates[] = array(
                'id'          => $form['row']['id'],
                'original'    => (string) $entry['original']['original'],
                'translated'  => \trp_sanitize_string( $form['translation'] ),
                'domain'      => sanitize_text_field( (string) $entry['original']['domain'] ),
                'status'      => $form['status'],
                'plural_form' => $form['plural_form'],
                'context'     => (string) $entry['original']['context'],
            );
        }
        self::query()->get_query_component( 'gettext_insert_update' )->update_gettext_strings( $updates, $plan['language'], array( 'id', 'translated', 'status' ) );
        do_action( 'trp_save_editor_translations_gettext_strings', array( $plan['language'] => $updates ), $settings );
    }

    private static function reply( array $plan, array $rows ): array {
        $updated = 0;
        $items   = array();
        foreach ( $plan['entries'] as $entry ) {
            $item    = array( 'original_id' => $entry['original_id'] );
            $changed = false;
            foreach ( $entry['forms'] as $form ) {
                $stored  = $rows[ $entry['original_id'] ][ $form['plural_form'] ] ?? null;
                $changed = $changed || $form['changed'];
                $held    = null === $stored ? '' : (string) $stored['translated'];
                if ( $held !== $form['translation'] || ( $form['changed'] && ( null === $stored || (int) $stored['status'] !== $form['status'] ) ) ) {
                    throw Detailed_Runtime_Error::fitted( sprintf( 'TranslatePress stored %1$s for %2$s instead of the translation sent, so the call did not do what was asked. Read the string with %3$s before calling again.%4$s', null === $stored ? 'no row' : '"' . $held . '" (' . self::status_name( (int) $stored['status'] ) . ')', self::form_name( $entry['index'], $form['plural_form'] ), Post_Type_Tool_Hint::may_reach( 'wp_translatepress_list_strings' ) ? 'wp_translatepress_list_strings' : 'TranslatePress', self::created_note( $plan ) ) );
                }
                $shown = self::shown( $stored ) + array( 'previous' => self::shown( empty( $form['created'] ) ? $form['row'] : null ) );
                if ( 0 === $form['plural_form'] ) {
                    $item += $shown;
                } else {
                    $item['plurals'][] = $shown;
                }
            }
            $item['changed'] = $changed;
            $updated        += $changed ? 1 : 0;
            $items[]         = $item;
        }
        return array(
            'language_code' => $plan['language'],
            'type'          => $plan['type'],
            'updated'       => $updated,
            'unchanged'     => count( $plan['entries'] ) - $updated,
            'changed'       => $updated > 0,
            'translations'  => $items,
        );
    }

    private static function typed_row( array $row ): array {
        return array(
            'id'         => (int) $row['id'],
            'translated' => (string) $row['translated'],
            'status'     => (int) $row['status'],
            'block_type' => (int) $row['block_type'],
        );
    }

    private static function sanitized( string $type, string $text ): string {
        if ( 'content' === $type && false !== filter_var( $text, FILTER_VALIDATE_URL ) ) {
            return esc_url_raw( $text );
        }
        return (string) \trp_sanitize_string( $text );
    }

    private static function originals( string $type, array $ids ): array {
        $table = self::originals_table( $type );
        $in    = implode( ',', array_map( 'intval', $ids ) );
        $found = self::read( "SELECT * FROM `{$table}` WHERE id IN ( {$in} )" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $out   = array();
        foreach ( $found as $row ) {
            $out[ (int) $row['id'] ] = array_map( 'strval', $row );
        }
        return $out;
    }

    private static function read( string $sql, string $outcome = 'Nothing was changed.' ): array {
        global $wpdb;
        if ( false === $wpdb->query( $sql ) || '' !== (string) $wpdb->last_error ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
            throw self::read_failed( $outcome );
        }
        $found = array();
        foreach ( (array) $wpdb->last_result as $row ) {
            $found[] = get_object_vars( $row );
        }
        return $found;
    }

    private static function table_exists( string $table ): bool {
        global $wpdb;
        if ( self::query()->table_exists( $table ) ) {
            return true;
        }
        if ( '' !== (string) $wpdb->last_error || ! $wpdb->ready ) {
            throw self::read_failed( 'Nothing was changed.' );
        }
        return false;
    }

    private static function read_failed( string $outcome ): Detailed_Runtime_Error {
        global $wpdb;
        return Detailed_Runtime_Error::fitted( sprintf( 'TranslatePress\'s tables could not be read (%1$s). %2$s', '' !== (string) $wpdb->last_error ? (string) $wpdb->last_error : 'no answer', $outcome ) );
    }

    public static function positive_id( $value ): ?int {
        if ( is_string( $value ) && 1 === preg_match( '/^[0-9]+\z/', $value ) ) {
            $digits = ltrim( $value, '0' );
            $value  = (string) (int) $digits === $digits ? (int) $digits : null;
        }
        return is_int( $value ) && $value > 0 ? $value : null;
    }

    private static function process_gettext(): \TRP_Process_Gettext {
        $manager = \TRP_Translate_Press::get_trp_instance()->get_component( 'gettext_manager' );
        $process = is_object( $manager ) && method_exists( $manager, 'get_gettext_component' ) ? $manager->get_gettext_component( 'process_gettext' ) : null;
        if ( ! $process instanceof \TRP_Process_Gettext ) {
            throw new \RuntimeException( 'TranslatePress did not provide its gettext processing, so the placeholders of an interface translation cannot be checked. Nothing was changed.' );
        }
        return $process;
    }

    private static function plural_count( string $language ): int {
        return max( 1, (int) ( new \TRP_Plural_Forms( self::settings() ) )->get_number_of_plural_forms( $language ) );
    }

    private static function originals_table( string $type ): string {
        return 'content' === $type ? self::query()->get_table_name_for_original_strings() : self::query()->get_table_name_for_gettext_original_strings();
    }

    private static function rows_table( string $type, string $language ): string {
        return 'content' === $type ? self::query()->get_table_name( $language ) : self::query()->get_gettext_table_name( $language );
    }

    private static function query() {
        return \TRP_Translate_Press::get_trp_instance()->get_component( 'query' );
    }

    private static function settings(): array {
        return (array) \TRP_Translate_Press::get_trp_instance()->get_component( 'settings' )->get_settings();
    }

    private static function named( array $codes ): string {
        return array() === $codes ? '(none: TranslatePress has no translation language)' : implode( ', ', $codes );
    }
}
