<?php

namespace Easy_MCP_AI\Compat;

use Easy_MCP_AI\Database_Read;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Acpt_Replies {

    const TARGETS = array(
        'acpt/save-post-type'                  => array( 'post type', 'post_name' ),
        'acpt/delete-post-type'                => array( 'post type', 'post_type' ),
        'acpt/save-taxonomy'                   => array( 'taxonomy', 'slug' ),
        'acpt/delete-taxonomy'                 => array( 'taxonomy', 'slug' ),
        'acpt/assoc-taxonomy-post-type'        => array( 'taxonomy', 'taxonomy' ),
        'acpt/remove-taxonomy-post-type-assoc' => array( 'taxonomy', 'taxonomy' ),
        'acpt/save-option-page'                => array( 'option page', 'menu_slug' ),
        'acpt/delete-option-page'              => array( 'option page', 'menu_slug' ),
        'acpt/save-meta-group'                 => array( 'field group', 'name' ),
        'acpt/delete-meta-group'               => array( 'field group', 'name' ),
        'acpt/save-meta-box'                   => array( 'field group', 'groupName' ),
        'acpt/delete-meta-box'                 => array( 'field group', 'group_name' ),
        'acpt/save-meta-field'                 => array( 'field group', 'groupName' ),
        'acpt/delete-meta-field'               => array( 'field group', 'group_name' ),
        'acpt/save-form'                       => array( 'form', 'name' ),
        'acpt/delete-form'                     => array( 'form', 'name' ),
        'acpt/save-form-field'                 => array( 'form', 'formName' ),
        'acpt/delete-form-field'               => array( 'form', 'formName' ),
        'acpt/save-block'                      => array( 'block', 'name' ),
        'acpt/delete-block'                    => array( 'block', 'name' ),
        'acpt/save-table'                      => array( 'table', 'name' ),
        'acpt/delete-table'                    => array( 'table', 'name' ),
        'acpt/sync-table'                      => array( 'table status', 'name' ),
        'acpt/save-table-group'                => array( 'table group', 'name' ),
        'acpt/delete-table-group'              => array( 'table group', 'name' ),
    );

    const CREATES = array( 'acpt/save-post-type', 'acpt/save-taxonomy', 'acpt/save-option-page', 'acpt/save-meta-group', 'acpt/save-form', 'acpt/save-block', 'acpt/save-table', 'acpt/save-table-group' );

    const RECORDS = array( 'acpt/create-table-record', 'acpt/update-table-record', 'acpt/delete-table-record' );

    const IGNORED = array( 'id', 'groupId', 'boxId', 'fieldId', 'blockId', 'parentId', 'formId', 'entityId', 'sort', 'postCount' );

    const DELETABLE = array( 'boxes', 'fields', 'children' );

    const KEY_LENGTH = 12;

    const UNCHANGED = 'Nothing changed: what ACPT has stored is as it was before the call.';

    public static function refusal( string $slug, $input ): ?\Easy_MCP_AI\MCP\Detailed_Runtime_Error {
        if ( ! isset( self::TARGETS[ $slug ] ) && ! isset( Acpt_Values::NEEDS[ $slug ] ) ) {
            return null;
        }
        $input = is_array( $input ) ? $input : array();
        try {
            $why = isset( Acpt_Values::NEEDS[ $slug ] ) ? Acpt_Values::refusal( $slug, $input ) : self::definition_refusal( $slug, Acpt_Saves::named( $slug, $input ) );
        } catch ( \Throwable $e ) {
            $why = self::unreadable( $e );
        }
        return null === $why ? null : self::refused( $why );
    }

    private static function refused( string $why ): \Easy_MCP_AI\MCP\Detailed_Runtime_Error {
        return \Easy_MCP_AI\MCP\Detailed_Runtime_Error::for_validation( 'The call was refused and nothing was changed: ' . $why );
    }

    private static function unreadable( \Throwable $e ): string {
        return sprintf( 'what ACPT has stored could not be checked (%s).', $e->getMessage() );
    }

    private static function definition_refusal( string $slug, array $input ): ?string {
        list( $kind, $argument ) = self::TARGETS[ $slug ];
        Acpt_Store::refresh();
        $name   = (string) ( $input[ $argument ] ?? '' );
        $stored = Acpt_Store::read( $kind, $name );
        if ( null === $stored && ! in_array( $slug, self::CREATES, true ) ) {
            return sprintf( 'ACPT has no %1$s "%2$s".', 'table status' === $kind ? 'table' : $kind, $name );
        }
        switch ( $slug ) {
            case 'acpt/save-post-type':
            case 'acpt/save-taxonomy':
                return self::taken_refusal( $kind, $name, $stored ) ?? self::unknown_type_refusal( $input['post_types'] ?? array() );
            case 'acpt/delete-post-type':
                return self::taken_refusal( $kind, $name, $stored ) ?? self::delete_posts_refusal( ! empty( $input['delete_posts'] ) );
            case 'acpt/delete-taxonomy':
                return self::taken_refusal( $kind, $name, $stored );
            case 'acpt/remove-taxonomy-post-type-assoc':
                $types = array_column( $stored['customPostTypes'] ?? array(), 'name' );
                return in_array( $input['post_type'], $types, true ) ? null : sprintf( 'the taxonomy "%1$s" is not attached to the post type "%2$s" in ACPT.', $name, $input['post_type'] );
            case 'acpt/delete-option-page':
                return self::page_delete_refusal( $name, $stored );
            case 'acpt/save-table':
                return null === $stored ? self::table_refusal( $name ) : null;
            case 'acpt/save-meta-group':
            case 'acpt/save-meta-box':
            case 'acpt/save-meta-field':
            case 'acpt/delete-meta-box':
            case 'acpt/delete-meta-field':
                return self::meta_refusal( $slug, $input, $stored );
            case 'acpt/save-form':
                return self::form_refusal( $input, $stored ) ?? self::form_key_refusal( $name, (string) $input['key'], (array) ( $input['fields'] ?? array() ) );
            case 'acpt/save-form-field':
            case 'acpt/delete-form-field':
                $field = (string) ( $input['fieldName'] ?? $input['name'] );
                $found = count( array_keys( array_column( Acpt_Store::form_rows( $name )['rows'] ?? array(), 'name' ), $field, true ) );
                if ( $found > 1 || 'acpt/delete-form-field' === $slug ) {
                    return self::count_refusal( $found, sprintf( 'form "%s"', $name ), $field );
                }
                return self::form_key_refusal( $name, null, array( $input ) );
        }
        return null;
    }

    private static function taken_refusal( string $kind, string $name, ?array $stored ): ?string {
        $object = 'taxonomy' === $kind ? \get_taxonomy( $name ) : \get_post_type_object( $name );
        if ( ! empty( $object->_builtin ) || ! empty( $stored['isNative'] ) ) {
            return sprintf( '"%1$s" is a %2$s of WordPress itself.', $name, $kind );
        }
        return null === $stored && $object ? sprintf( 'the %1$s "%2$s" is registered by another plugin or the theme, and ACPT would take it over. Choose another name.', $kind, $name ) : null;
    }

    private static function unknown_type_refusal( array $types ): ?string {
        foreach ( $types as $type ) {
            if ( null === Acpt_Store::read( 'post type', (string) $type ) ) {
                return sprintf(
                    'ACPT can attach a taxonomy only to a post type it lists, and "%1$s" is not one of them%2$s.',
                    $type,
                    Post_Type_Tool_Hint::may_reach( 'wp_ability_acpt_list_post_types' ) ? ' (wp_ability_acpt_list_post_types lists them)' : ''
                );
            }
        }
        return null;
    }

    private static function delete_posts_refusal( bool $asked ): ?string {
        if ( Acpt_Store::deletes_posts() === $asked ) {
            return null;
        }
        return $asked
            ? 'ACPT is set to keep a deleted post type\'s posts, and ignores delete_posts. Leave delete_posts out, or change that setting in ACPT.'
            : 'ACPT is set to delete a post type\'s posts for good together with it, and ignores delete_posts. Send delete_posts true if that is wanted, or change that setting in ACPT.';
    }

    private static function page_delete_refusal( string $name, array $stored ): ?string {
        $pages = array_column( $stored['children'] ?? array(), 'menuSlug' );
        if ( array() !== $pages ) {
            return sprintf( 'ACPT deletes the pages below "%1$s" with it: %2$s. Delete those first.', $name, implode( ', ', $pages ) );
        }
        $groups = Acpt_Store::groups_of_page( $name );
        return array() === $groups ? null : sprintf( 'ACPT deletes every field group shown on "%1$s" with it, also where a group is used elsewhere: %2$s. Take the page out of their "belongs" rules, or delete them first.', $name, implode( ', ', $groups ) );
    }

    private static function table_refusal( string $name ): ?string {
        global $wpdb;
        $table = $wpdb->prefix . str_replace( array( ' ', '-', '–', '—' ), '_', $name );
        $like  = $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) );
        $read  = new Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- prepared above; whether a table exists is not something WordPress caches.
        $found = $wpdb->get_var( $like );
        if ( $read->failed() ) {
            throw new \RuntimeException( 'the database did not answer' );
        }
        return null === $found ? null : sprintf( 'the database already has a table %s, which ACPT does not list, and ACPT\'s sync of it would drop the columns you do not name. Choose another name.', $table );
    }

    private static function meta_refusal( string $slug, array $input, ?array $stored ): ?string {
        if ( 'acpt/save-meta-group' === $slug ) {
            return self::boxes_refusal( is_array( $input['boxes'] ?? null ) ? $input['boxes'] : array(), $stored['id'] ?? '' ) ?? self::left_out_refusal( $input, $stored );
        }
        $names = array(
            'acpt/save-meta-box'   => 'name',
            'acpt/delete-meta-box' => 'name',
            'acpt/save-meta-field' => 'boxName',
        );
        $name = (string) $input[ $names[ $slug ] ?? 'box_name' ];
        $box  = Acpt_Store::box( (string) $stored['name'], $name, (string) ( $input['boxId'] ?? '' ) );
        if ( 'acpt/save-meta-box' === $slug ) {
            return self::boxes_refusal( array( $input ), $stored['id'] ) ?? self::left_out_refusal( $input, $box );
        }
        if ( null === $box ) {
            return sprintf( 'the field group "%1$s" has no box "%2$s".', $stored['name'], $name );
        }
        if ( 'acpt/delete-meta-box' === $slug ) {
            return null;
        }
        if ( 'acpt/save-meta-field' === $slug ) {
            return self::field_save_refusal( $input, $box );
        }
        $field = (string) $input['field_name'];
        return self::count_refusal( count( Acpt_Store::fields_named( $box['fields'], $field ) ), sprintf( 'box "%s"', $box['name'] ), $field );
    }

    private static function boxes_refusal( array $boxes, string $group ): ?string {
        foreach ( $boxes as $box ) {
            foreach ( array( 'name', 'new_name' ) as $argument ) {
                $name  = is_array( $box ) && isset( $box[ $argument ] ) ? Acpt_Store::slug( (string) $box[ $argument ] ) : '';
                $other = Acpt_Store::read( 'field box', $name );
                if ( null !== $other && $other['groupId'] !== $group ) {
                    return sprintf( 'another field group already has a box "%s", and a box name can be used once on the site. Choose another name.', $name );
                }
            }
        }
        return null;
    }

    private static function field_save_refusal( array $input, array $box ): ?string {
        $name  = (string) $input['name'];
        $found = Acpt_Store::fields_named( $box['fields'], $name );
        if ( isset( $input['parentName'] ) && array() === Acpt_Store::fields_named( $box['fields'], (string) $input['parentName'] ) ) {
            return sprintf( 'the box "%1$s" has no field "%2$s" to put it in.', $box['name'], $input['parentName'] );
        }
        if ( array() === $found ) {
            return null;
        }
        $parent = (string) ( $input['parentName'] ?? ( 1 === count( $found ) ? $found[0]['parent'] : '' ) );
        if ( $found[0]['parent'] !== $parent ) {
            return sprintf( 'the box "%1$s" already has a field "%2$s" %3$s, and ACPT would change that one. Choose another name.', $box['name'], $name, '' === $found[0]['parent'] ? 'at its top level' : sprintf( 'inside "%s"', $found[0]['parent'] ) );
        }
        return self::left_out_refusal( $input, $found[0]['field'] );
    }

    private static function count_refusal( int $found, string $owner, string $name ): ?string {
        if ( 1 === $found ) {
            return null;
        }
        return 0 === $found
            ? sprintf( 'the %1$s has no field "%2$s".', $owner, $name )
            : sprintf( 'the %1$s has %2$d fields named "%3$s", nested ones included, and the call does not say which. Do this in ACPT.', $owner, $found, $name );
    }

    private static function form_refusal( array $input, ?array $stored ): ?string {
        if ( null === $stored || ! is_array( $input['fields'] ?? null ) ) {
            return null;
        }
        foreach ( $stored['fields'] as $field ) {
            if ( ! empty( $field['children'] ) ) {
                return sprintf(
                    'the form "%1$s" has fields inside others, which ACPT drops when it saves a list of fields. Leave "fields" out, and change a field %2$s.',
                    $stored['name'],
                    Post_Type_Tool_Hint::may_reach( 'wp_ability_acpt_save_form_field' ) ? 'on its own with wp_ability_acpt_save_form_field' : 'in ACPT'
                );
            }
        }
        return self::left_out_refusal( $input, $stored );
    }

    private static function form_key_refusal( string $form, ?string $key, array $fields ): ?string {
        $taken = Acpt_Store::form_keys();
        $sent  = null === $key ? array() : array( array( 'field' => null, 'key' => $key ) );
        $keys  = array();
        foreach ( $fields as $field ) {
            $name = (string) ( $field['name'] ?? '' );
            $key  = (string) ( $field['key'] ?? '' );
            if ( '' === $key || mb_strlen( $key ) > self::KEY_LENGTH ) {
                continue;
            }
            $sent[] = array( 'field' => $name, 'key' => $key );
            $as     = self::key_as_stored( $key );
            if ( isset( $keys[ $as ] ) ) {
                return sprintf( 'the fields "%1$s" and "%2$s" have the same key, or keys that differ only in case or accents, and ACPT may keep only one of the two. Give each a key of its own.', $keys[ $as ], $name );
            }
            $keys[ $as ] = $name;
        }
        foreach ( $sent as $item ) {
            foreach ( $taken as $other ) {
                $own = $other['form'] === $form && $other['field'] === $item['field'];
                if ( $own || ( null === $other['field'] ) !== ( null === $item['field'] ) || self::key_as_stored( $other['key'] ) !== self::key_as_stored( $item['key'] ) ) {
                    continue;
                }
                return null === $item['field']
                    ? sprintf( 'the form "%1$s" has the key "%2$s", and ACPT would replace that form. Choose another key, 12 characters at most.', $other['form'], $other['key'] )
                    : sprintf( 'the field "%1$s" of the form "%2$s" has the key "%3$s", and ACPT would take that field out of its form. Choose another key, 12 characters at most.', $other['field'], $other['form'], $other['key'] );
            }
        }
        return null;
    }

    private static function key_as_stored( string $key ): string {
        return strtolower( \remove_accents( mb_substr( $key, 0, self::KEY_LENGTH ) ) );
    }

    private static function left_out_refusal( array $sent, ?array $stored ): ?string {
        $missing = null === $stored ? array() : self::left_out( $sent, $stored, self::DELETABLE );
        return array() === $missing ? null : sprintf( 'a list replaces the stored one, so this would remove: %s. Send them too (what you leave out of them is kept), or leave the list out. To remove one, delete it on its own.', implode( ', ', $missing ) );
    }

    private static function left_out( array $sent, array $stored, array $lists, string $under = '' ): array {
        $missing = array();
        foreach ( $lists as $list ) {
            if ( ! isset( $stored[ $list ] ) || ! is_array( $sent[ $list ] ?? null ) ) {
                continue;
            }
            $kept = Acpt_Saves::pairs( $stored[ $list ], $sent[ $list ], self::DELETABLE === $lists );
            foreach ( $stored[ $list ] as $index => $item ) {
                $name    = $under . ( $item['name'] ?? '' );
                $missing = array_merge( $missing, isset( $kept[ $index ] ) ? self::left_out( $kept[ $index ], $item, $lists, $name . '.' ) : array( $name ) );
            }
        }
        $ids   = array_column( $stored['ui']['blocks'] ?? array(), 'id', 'name' );
        $names = array_column( $sent['ui']['blocks'] ?? array(), 'name', 'id' );
        foreach ( $stored['blockColumns'] ?? array() as $block => $columns ) {
            $kept    = $sent['blockColumns'][ $names[ $ids[ $block ] ?? '' ] ?? $block ] ?? array();
            $missing = array_merge( $missing, self::left_out( array( 'children' => $kept ), array( 'children' => $columns ), $lists, $under . $block . '.' ) );
        }
        return $missing;
    }

    public static function before( string $slug, $input ): ?array {
        try {
            return is_array( $input ) ? self::state( $slug, $input ) : null;
        } catch ( \Throwable $e ) {
            throw self::refused( self::unreadable( $e ) );
        }
    }

    public static function reply( string $slug, $input, $result, ?array $before ) {
        if ( null === $before || ! is_array( $result ) ) {
            return $result;
        }
        $create = 'acpt/create-table-record' === $slug;
        if ( $create && ! empty( $result['data']['id'] ) ) {
            $input['id'] = $result['data']['id'];
        }
        try {
            $after = self::state( $slug, $input );
        } catch ( \Throwable $e ) {
            return $result;
        }
        if ( null === $after || ( $create && null === $after['state'] ) ) {
            return $result;
        }
        $added = array( 'changed' => $before['state'] !== $after['state'] );
        if ( ! $added['changed'] ) {
            $result['message'] = self::UNCHANGED;
        }
        $removed = isset( $before['definition'], $after['definition'] ) ? self::left_out( $after['definition'], $before['definition'], array_merge( Acpt_Saves::LISTS, array( 'columns' ) ) ) : array();
        if ( array() !== $removed ) {
            $added['removed'] = $removed;
        }
        $data = array_intersect_key( $result, array( 'data' => true ) );
        return array_diff_key( $result, $data ) + $added + $data;
    }

    private static function state( string $slug, array $input ): ?array {
        $input = Acpt_Saves::named( $slug, $input );
        if ( isset( self::TARGETS[ $slug ] ) ) {
            list( $kind, $argument ) = self::TARGETS[ $slug ];
            $stored                  = Acpt_Store::read( $kind, (string) $input[ $argument ] );
            return array( 'state' => self::comparable( $stored ), 'definition' => $stored );
        }
        if ( 'edit' === ( Acpt_Values::NEEDS[ $slug ] ?? '' ) ) {
            return array( 'state' => Acpt_Values::rows( $input ) );
        }
        if ( in_array( $slug, self::RECORDS, true ) ) {
            return array( 'state' => self::record( $input ) );
        }
        return null;
    }

    private static function record( array $input ): ?array {
        $table = (string) $input['table_name'];
        $id    = $input['id'] ?? $input['data'][ self::primary_key( $table ) ] ?? null;
        $found = null === $id ? null : Acpt_Store::record( $table, $id );
        if ( null === $found ) {
            return null;
        }
        unset( $found['record']['updated_at'] );
        return $found;
    }

    private static function primary_key( string $table ): string {
        $model = Acpt_Store::model( 'TableRepository', 'getByName', $table );
        if ( null === $model ) {
            throw new \RuntimeException( 'ACPT has no such table.' );
        }
        return (string) $model->getPrimaryKey();
    }

    private static function comparable( $value ) {
        if ( ! is_array( $value ) ) {
            return $value;
        }
        return array_map( array( self::class, 'comparable' ), array_diff_key( $value, array_flip( self::IGNORED ) ) );
    }
}
