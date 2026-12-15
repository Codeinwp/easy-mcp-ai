<?php
namespace Easy_MCP_AI\Tools\Media;

use Easy_MCP_AI\MCP\Reply_Limit;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Media_Files extends Base_Tool {

    use Meta_Prime;

    const FOLDER_PATTERN = '#^\d{4}/(?:0[1-9]|1[0-2])\z#';

    const NAMED_MEDIA = array( 'image/', 'video/', 'audio/' );

    const COMPANION_ENDINGS = array( '.webp', '.avif' );

    const COMPANION_TYPES = array( 'webp', 'avif', 'jpg', 'jpeg', 'png', 'gif' );

    const SUFFIXES = array(
        'size'        => '/-\d+x\d+\z/',
        'edited_copy' => '/-e\d{10,13}\z/',
        'scaled'      => '/-(?:scaled|rotated)\z/',
    );

    const TIME_BUDGET = 5.0;

    const REPLY_NEAR = 40000;

    const CHUNK = 500;

    public function get_name() {
        return 'wp_list_media_files';
    }

    public function get_description() {
        return 'Lists the files in this site\'s media folders with each file\'s size and modified time, and the attachment that owns it, to find files no attachment uses (an image size no longer registered, an old copy left after an edit or a regeneration, a leftover of a deleted attachment). Read only; deletes nothing. Reads only the year/month folders (e.g. 2024/05) and the files directly in the uploads folder, never another folder a plugin keeps there. A file no attachment owns is listed only when WordPress reads its type as an image, a video or an audio file. Optional: `folder` ("YYYY/MM": only that folder), `only` ("all" default, or "unattached": only files no attachment owns), `cursor`. Returns { entries: [{ path, bytes, modified, attachment, role, looks_like? }], summary: { files, bytes, unattached, unattached_bytes, folders_done, skipped, unreadable_folders? }, complete, next_cursor? }. `path` is relative to the uploads folder, `modified` is UTC; `attachment` is the owning attachment ID and `role` what the file is to it (file, size:<name>, original_image, backup:<key>, ...), or both null. For a file no attachment owns, `looks_like` is a guess from its name: { kind: size, edited_copy, scaled or companion (an optimizer\'s WebP or AVIF copy, very likely in use), attachment: the ID its name points to, or null }. A file no attachment owns is not proven unused: a post can link it by its URL and a plugin can serve it. The listing stops after about 5 seconds or when the reply is full: send `next_cursor` back with the same arguments to continue, also when `entries` is empty. `summary` counts this reply only.';
    }

    public function get_category() {
        return 'media';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'folder' => array(
                    'type'        => 'string',
                    'description' => 'One year/month folder of the uploads folder, e.g. "2024/05". Default: every media folder.',
                ),
                'only'   => array(
                    'type'        => 'string',
                    'enum'        => array( 'all', 'unattached' ),
                    'default'     => 'all',
                    'description' => '"unattached" lists only the files no attachment owns; the summary still counts every file.',
                ),
                'cursor' => array(
                    'type'        => 'string',
                    'description' => 'The next_cursor of the previous reply, to continue the same listing.',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        $only    = isset( $arguments['only'] ) && '' !== $arguments['only'] ? $arguments['only'] : 'all';
        $this->refuse_unless_one_of( 'only', $only, array( 'all', 'unattached' ), $only, '"all" or "unattached"' );
        $basedir = rtrim( $this->basedir(), '/' );
        if ( '' === $basedir || ! is_dir( $basedir ) ) {
            throw new \RuntimeException( 'This site\'s uploads folder could not be read. Nothing was listed.' );
        }
        $folder           = $this->read_folder( $arguments, $basedir );
        $this->mimes      = $this->allowed_mimes();
        $this->unreadable = array();
        $this->outside    = null;
        $hash             = md5( (string) \wp_json_encode( array( $folder, $only ) ) );
        $folders          = null === $folder ? $this->media_folders( $basedir ) : array( $folder );
        $start            = $this->read_cursor( $arguments, $hash, $folders );

        $listing = $this->walk( $basedir, array_slice( $folders, (int) array_search( $start['folder'], $folders, true ) ), $start['after'], 'unattached' === $only );

        $reply = array(
            'entries'  => $listing['entries'],
            'summary'  => $listing['summary'],
            'complete' => null === $listing['next'],
        );
        if ( null !== $listing['next'] ) {
            $reply['next_cursor'] = self::encode_cursor( $listing['next'], $hash );
        }
        if ( $listing['summary']['unattached'] > 0 ) {
            $reply['notes'] = $this->notes();
        }
        return $reply;
    }

    private function read_folder( array $arguments, string $basedir ): ?string {
        if ( ! isset( $arguments['folder'] ) || '' === $arguments['folder'] ) {
            return null;
        }
        $folder = $arguments['folder'];
        if ( ! is_string( $folder ) || 1 !== preg_match( self::FOLDER_PATTERN, $folder ) || ! $this->is_real_folder( $basedir, $folder ) ) {
            throw new \InvalidArgumentException( 'folder must be one of this site\'s year/month media folders, e.g. "2024/05". Nothing was listed.' );
        }
        return $folder;
    }

    private function is_real_folder( string $basedir, string $folder ): bool {
        if ( '' === $folder ) {
            return is_dir( $basedir );
        }
        $year = $basedir . '/' . dirname( $folder );
        $path = $basedir . '/' . $folder;
        return ! is_link( $year ) && ! is_link( $path ) && is_dir( $path );
    }

    private function media_folders( string $basedir ): array {
        $folders = array( '' );
        $years   = self::names( $basedir );
        if ( null === $years ) {
            throw new \RuntimeException( 'This site\'s uploads folder could not be read. Nothing was listed.' );
        }
        foreach ( $years as $year ) {
            if ( 1 !== preg_match( '/^\d{4}\z/', $year ) || is_link( $basedir . '/' . $year ) || ! is_dir( $basedir . '/' . $year ) ) {
                continue;
            }
            $months = self::names( $basedir . '/' . $year );
            if ( null === $months ) {
                $this->unreadable[] = $year;
                continue;
            }
            foreach ( $months as $month ) {
                if ( 1 === preg_match( self::FOLDER_PATTERN, $year . '/' . $month ) && $this->is_real_folder( $basedir, $year . '/' . $month ) ) {
                    $folders[] = $year . '/' . $month;
                }
            }
        }
        return $folders;
    }

    private static function names( string $dir ): ?array {
        $names = @scandir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- the warning names server paths.
        if ( false === $names ) {
            return null;
        }
        $names = array_values( array_diff( $names, array( '.', '..' ) ) );
        usort( $names, 'strcmp' );
        return $names;
    }

    private function walk( string $basedir, array $folders, string $after, bool $unowned_only ): array {
        $started = microtime( true );
        $budget  = $this->reply_budget();
        $entries = array();
        $bytes   = 0;
        $summary = array(
            'files'            => 0,
            'bytes'            => 0,
            'unattached'       => 0,
            'unattached_bytes' => 0,
            'folders_done'     => 0,
            'skipped'          => array(),
        );
        $unreadable = $this->unreadable;
        $last = array(
            'folder'     => '',
            'name'       => '',
            'summary'    => $summary,
            'unreadable' => $unreadable,
        );
        $moved = false;
        foreach ( $folders as $folder ) {
            if ( $this->out_of_time( $started ) ) {
                if ( array() !== $entries ) {
                    return $this->stop( $entries, $last );
                }
                if ( $moved ) {
                    return array(
                        'entries' => array(),
                        'summary' => self::finish( $summary, $unreadable ),
                        'next'    => array(
                            'folder' => $folder,
                            'after'  => '',
                        ),
                    );
                }
            }
            $dir = '' === $folder ? $basedir : $basedir . '/' . $folder;
            $names = $this->is_real_folder( $basedir, $folder ) ? self::names( $dir ) : null;
            if ( null === $names ) {
                $unreadable[] = $folder;
                $bytes       += strlen( $folder ) + 3;
                $after        = '';
                $moved        = true;
                continue;
            }
            $owned = $this->owned_in( $folder );
            foreach ( $names as $name ) {
                if ( '' !== $after && strcmp( $name, $after ) <= 0 ) {
                    continue;
                }
                $entry = $this->entry( $dir, $folder, $name, $owned, $summary );
                if ( null === $entry || ( $unowned_only && null !== $entry['attachment'] ) ) {
                    continue;
                }
                $size = strlen( (string) \wp_json_encode( $entry ) );
                if ( array() !== $entries && ( $this->out_of_time( $started ) || $bytes + $size > $budget ) ) {
                    return $this->stop( $entries, $last );
                }
                $entries[] = $entry;
                $bytes    += $size;
                $last      = array(
                    'folder'     => $folder,
                    'name'       => $name,
                    'summary'    => $summary,
                    'unreadable' => $unreadable,
                );
            }
            $after = '';
            $moved = true;
            ++$summary['folders_done'];
        }
        return array(
            'entries' => $entries,
            'summary' => self::finish( $summary, $unreadable ),
            'next'    => null,
        );
    }

    protected function out_of_time( float $started ): bool {
        return microtime( true ) - $started > self::TIME_BUDGET;
    }

    private function stop( array $entries, array $last ): array {
        return array(
            'entries' => $entries,
            'summary' => self::finish( $last['summary'], $last['unreadable'] ),
            'next'    => array(
                'folder' => $last['folder'],
                'after'  => $last['name'],
            ),
        );
    }

    protected function reply_budget(): int {
        return intdiv( Reply_Limit::budget( self::REPLY_NEAR ) * 3, 4 );
    }

    private static function finish( array $summary, array $unreadable ): array {
        $summary['skipped'] = (object) $summary['skipped'];
        if ( array() !== $unreadable ) {
            $summary['unreadable_folders'] = array_values( array_unique( $unreadable ) );
        }
        return $summary;
    }

    private function entry( string $dir, string $folder, string $name, array $owned, array &$summary ): ?array {
        $abs  = $dir . '/' . $name;
        $path = '' === $folder ? $name : $folder . '/' . $name;
        if ( '.' === $name[0] ) {
            return self::skip( $summary, 'dot_file' );
        }
        if ( 1 !== preg_match( '//u', $name ) ) {
            return self::skip( $summary, 'name' );
        }
        if ( is_link( $abs ) ) {
            return self::skip( $summary, 'symlink' );
        }
        if ( is_dir( $abs ) ) {
            return '' === $folder ? null : self::skip( $summary, 'folder' );
        }
        $stat = @stat( $abs ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- the warning names server paths.
        if ( ! is_array( $stat ) || ! is_file( $abs ) ) {
            return self::skip( $summary, 'not_a_file' );
        }
        $owner = $owned['files'][ $path ] ?? null;
        if ( null === $owner ) {
            if ( ! $this->is_named_media( $name ) ) {
                return self::skip( $summary, 'type' );
            }
            if ( (int) $stat['nlink'] > 1 ) {
                return self::skip( $summary, 'hard_link' );
            }
        }
        $size = (int) $stat['size'];
        ++$summary['files'];
        $summary['bytes'] += $size;
        $entry = array(
            'path'       => $path,
            'bytes'      => $size,
            'modified'   => gmdate( 'Y-m-d\TH:i:s\Z', (int) $stat['mtime'] ),
            'attachment' => null === $owner ? null : $owner['id'],
            'role'       => null === $owner ? null : $owner['role'],
        );
        if ( null === $owner ) {
            ++$summary['unattached'];
            $summary['unattached_bytes'] += $size;
            $entry['looks_like']          = self::looks_like( $name, $owned );
        }
        return $entry;
    }

    private static function skip( array &$summary, string $reason ) {
        $summary['skipped'][ $reason ] = ( $summary['skipped'][ $reason ] ?? 0 ) + 1;
        return null;
    }

    private static function looks_like( string $name, array $owned ): ?array {
        $lower = strtolower( $name );
        foreach ( self::COMPANION_ENDINGS as $ending ) {
            $whole = substr( $name, 0, -strlen( $ending ) );
            if ( substr( $lower, -strlen( $ending ) ) === $ending && isset( $owned['names'][ $whole ] ) ) {
                return array(
                    'kind'       => 'companion',
                    'attachment' => $owned['names'][ $whole ],
                );
            }
        }
        $plain = (string) pathinfo( $name, PATHINFO_FILENAME );
        if ( isset( $owned['plain'][ $plain ] ) && in_array( strtolower( (string) pathinfo( $name, PATHINFO_EXTENSION ) ), self::COMPANION_TYPES, true ) ) {
            return array(
                'kind'       => 'companion',
                'attachment' => $owned['plain'][ $plain ],
            );
        }
        $stem = self::stem( $plain, $kind );
        if ( null === $kind ) {
            return null;
        }
        return array(
            'kind'       => $kind,
            'attachment' => $owned['stems'][ $stem ] ?? null,
        );
    }

    private static function stem( string $plain, ?string &$kind = null ): string {
        $kind = null;
        do {
            $removed = false;
            foreach ( self::SUFFIXES as $suffix_kind => $pattern ) {
                $shorter = (string) preg_replace( $pattern, '', $plain );
                if ( $shorter !== $plain && '' !== $shorter ) {
                    $kind    = $kind ?? $suffix_kind;
                    $plain   = $shorter;
                    $removed = true;
                }
            }
        } while ( $removed );
        return $plain;
    }

    private function owned_in( string $folder ): array {
        $owned = array(
            'files' => array(),
            'names' => array(),
            'plain' => array(),
            'stems' => array(),
        );
        $attachments = $this->attachments_in( $folder );
        $elsewhere = '' === $folder ? array() : $this->attachments_by_metadata_in( $folder );
        if ( null === $this->outside ) {
            $this->outside = $this->aliased_attachments();
        }
        if ( null === $attachments || null === $elsewhere || false === $this->outside ) {
            throw new \RuntimeException( sprintf( 'Which attachments own the files of the media folder "%s" could not be read. Nothing was listed; call again.', '' === $folder ? '.' : $folder ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $basedir    = rtrim( $this->basedir(), '/' );
        $candidates = $attachments + $elsewhere;
        foreach ( $this->outside as $id => $alias ) {
            if ( dirname( $alias['relative'] ) === ( '' === $folder ? '.' : $folder ) ) {
                $candidates[ $id ] = $candidates[ $id ] ?? $alias['stored'];
            }
        }
        ksort( $candidates );
        foreach ( array_chunk( $candidates, self::CHUNK, true ) as $chunk ) {
            $this->prime( array_keys( $chunk ) );
            foreach ( $chunk as $id => $stored ) {
                $meta = $this->attachment_metadata( $id );
                foreach ( Attachment_Files::of( $stored, is_array( $meta ) ? $meta : array(), $this->stored_meta( $id, '_wp_attachment_backup_sizes' ), $basedir ) as $file ) {
                    if ( isset( $owned['files'][ $file['path'] ] ) ) {
                        continue;
                    }
                    $owned['files'][ $file['path'] ] = array(
                        'id'   => $id,
                        'role' => $file['role'],
                    );
                    if ( dirname( $file['path'] ) !== ( '' === $folder ? '.' : $folder ) ) {
                        continue;
                    }
                    $name                     = basename( $file['path'] );
                    $plain                    = (string) pathinfo( $name, PATHINFO_FILENAME );
                    $stem                     = self::stem( $plain );
                    $owned['names'][ $name ]  = $owned['names'][ $name ] ?? $id;
                    $owned['plain'][ $plain ] = $owned['plain'][ $plain ] ?? $id;
                    $owned['stems'][ $stem ]  = $owned['stems'][ $stem ] ?? $id;
                }
            }
        }
        return $owned;
    }

    private function read_cursor( array $arguments, string $hash, array $folders ): array {
        if ( ! isset( $arguments['cursor'] ) || '' === $arguments['cursor'] ) {
            return array(
                'folder' => $folders[0],
                'after'  => '',
            );
        }
        $raw     = is_string( $arguments['cursor'] ) ? base64_decode( strtr( $arguments['cursor'], '-_', '+/' ), true ) : false; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- the cursor is this tool's own position marker, not code.
        $decoded = false === $raw ? null : json_decode( $raw, true );
        $after   = is_array( $decoded ) && isset( $decoded['s'] ) && is_string( $decoded['s'] ) ? base64_decode( $decoded['s'], true ) : false; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- a file name's bytes, kept exact.
        if ( false === $after || ! isset( $decoded['f'], $decoded['h'] ) || ! is_string( $decoded['f'] ) || ! is_string( $decoded['h'] ) ) {
            throw new \InvalidArgumentException( 'cursor is not a next_cursor this tool returned. Leave it out to start the listing again.' );
        }
        if ( $decoded['h'] !== $hash ) {
            throw new \InvalidArgumentException( 'cursor belongs to a listing with other arguments. Send the same folder and only as the call that returned it, or leave it out to start again.' );
        }
        if ( ! in_array( $decoded['f'], $folders, true ) ) {
            throw new \InvalidArgumentException( 'cursor names a folder that is no longer a media folder of this site. Leave it out to start the listing again.' );
        }
        return array(
            'folder' => $decoded['f'],
            'after'  => $after,
        );
    }

    private static function encode_cursor( array $next, string $hash ): string {
        $json = (string) \wp_json_encode(
            array(
                'f' => $next['folder'],
                's' => base64_encode( $next['after'] ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- a file name's bytes, kept exact.
                'h' => $hash,
            )
        );
        return rtrim( strtr( base64_encode( $json ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- the cursor is this tool's own position marker.
    }

    private function notes(): array {
        $notes = array( 'A file no attachment owns is not proven unused: a post can link it by its URL, and a plugin can serve it. This tool deletes nothing.' );
        if ( Post_Type_Tool_Hint::may_reach( 'wp_find_in_site' ) ) {
            $notes[] = 'Before deleting one, search the site for its file name with wp_find_in_site.';
        }
        return $notes;
    }

    protected function basedir(): string {
        $uploads = \wp_get_upload_dir();
        return isset( $uploads['basedir'] ) ? (string) $uploads['basedir'] : '';
    }

    protected function attachments_in( string $folder ): ?array {
        global $wpdb;
        $basedir  = rtrim( $this->basedir(), '/' );
        $absolute = $wpdb->esc_like( $basedir . '/' . ( '' === $folder ? '' : $folder . '/' ) ) . '%';
        $where    = '' === $folder
            ? $wpdb->prepare( "(pm.meta_value NOT LIKE '%%/%%' OR pm.meta_value LIKE %s)", $absolute )
            : $wpdb->prepare( '(pm.meta_value LIKE %s OR pm.meta_value LIKE %s)', $wpdb->esc_like( $folder . '/' ) . '%', $absolute );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $where is prepared above; a lookup by path prefix the meta API cannot express.
        $rows = $wpdb->get_results( "SELECT pm.post_id, pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_wp_attached_file' AND p.post_type = 'attachment' AND {$where} ORDER BY pm.post_id ASC", ARRAY_A );
        if ( ! is_array( $rows ) || '' !== $wpdb->last_error ) {
            return null;
        }
        $out = array();
        foreach ( $rows as $row ) {
            $stored = (string) $row['meta_value'];
            if ( '' === $folder && '.' !== dirname( (string) Attachment_Files::relative( $stored, $basedir ) ) ) {
                continue;
            }
            $out[ (int) $row['post_id'] ] = $out[ (int) $row['post_id'] ] ?? $stored;
        }
        return $out;
    }

    private function aliased_attachments() {
        $rows = $this->attachments_outside();
        if ( null === $rows ) {
            return false;
        }
        $basedir = rtrim( $this->basedir(), '/' );
        $out     = array();
        foreach ( $rows as $id => $stored ) {
            $relative = Attachment_Files::relative( $stored, $basedir );
            if ( null !== $relative ) {
                $out[ $id ] = array(
                    'stored'   => $stored,
                    'relative' => $relative,
                );
            }
        }
        return $out;
    }

    protected function attachments_outside(): ?array {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a lookup by path prefix the meta API cannot express.
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT pm.post_id, pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_wp_attached_file' AND p.post_type = 'attachment' AND ( pm.meta_value LIKE '/%%' OR pm.meta_value LIKE '_:%%' ) AND pm.meta_value NOT LIKE %s ORDER BY pm.post_id ASC",
                $wpdb->esc_like( rtrim( $this->basedir(), '/' ) . '/' ) . '%'
            ),
            ARRAY_A
        );
        if ( ! is_array( $rows ) || '' !== $wpdb->last_error ) {
            return null;
        }
        $out = array();
        foreach ( $rows as $row ) {
            $out[ (int) $row['post_id'] ] = $out[ (int) $row['post_id'] ] ?? (string) $row['meta_value'];
        }
        return $out;
    }

    protected function attachments_by_metadata_in( string $folder ): ?array {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a lookup inside serialized metadata the meta API cannot express.
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT m.post_id, COALESCE( f.meta_value, '' ) AS meta_value FROM {$wpdb->postmeta} m LEFT JOIN {$wpdb->postmeta} f ON f.post_id = m.post_id AND f.meta_key = '_wp_attached_file' INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_wp_attachment_metadata' AND p.post_type = 'attachment' AND ( m.meta_value LIKE %s OR m.meta_value LIKE %s ) ORDER BY m.post_id ASC",
                '%' . $wpdb->esc_like( '"' . $folder . '/' ) . '%',
                '%' . $wpdb->esc_like( rtrim( $this->basedir(), '/' ) . '/' . $folder . '/' ) . '%'
            ),
            ARRAY_A
        );
        if ( ! is_array( $rows ) || '' !== $wpdb->last_error ) {
            return null;
        }
        $out = array();
        foreach ( $rows as $row ) {
            $out[ (int) $row['post_id'] ] = $out[ (int) $row['post_id'] ] ?? (string) $row['meta_value'];
        }
        return $out;
    }

    protected function prime( array $ids ): void {
        $this->prime_meta( $ids, 'The metadata of the media library could not be read. Nothing was listed; call again.' );
    }

    protected function attachment_metadata( int $id ) {
        return \wp_get_attachment_metadata( $id );
    }

    protected function stored_meta( int $id, string $key ) {
        return \get_post_meta( $id, $key, true );
    }

    protected function allowed_mimes(): array {
        return (array) \get_allowed_mime_types();
    }

    private function is_named_media( string $name ): bool {
        $type = \wp_check_filetype( $name, $this->mimes );
        $mime = is_string( $type['type'] ?? null ) ? $type['type'] : '';
        foreach ( self::NAMED_MEDIA as $prefix ) {
            if ( 0 === strpos( $mime, $prefix ) ) {
                return true;
            }
        }
        return false;
    }

    private $mimes = array();

    private $unreadable = array();

    private $outside = null;
}
