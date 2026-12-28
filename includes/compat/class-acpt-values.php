<?php

namespace Easy_MCP_AI\Compat;

use Easy_MCP_AI\Database_Read;
use Easy_MCP_AI\Failed_Statements;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Acpt_Values {

    const NEEDS = array(
        'acpt/get-meta-field-value'    => 'read',
        'acpt/list-meta-field-values'  => 'read',
        'acpt/save-meta-field-value'   => 'edit',
        'acpt/append-meta-field-value' => 'edit',
        'acpt/delete-meta-field-value' => 'edit',
    );

    const READ_ONE = 'acpt/get-meta-field-value';

    const NO_VALUE = 'The field has no value there.';

    const LOCATIONS = array( 'post_id', 'term_id', 'user_id', 'comment_id', 'option_page', 'wc_product_attribute' );

    public static function refusal( string $slug, array $input ): ?string {
        $sent = array_values( array_filter( self::LOCATIONS, static function ( string $key ) use ( $input ): bool {
            return isset( $input[ $key ] );
        } ) );
        if ( 1 !== count( $sent ) ) {
            return sprintf( 'name exactly one place the value is stored: %s.', implode( ', ', self::LOCATIONS ) );
        }
        $need = self::NEEDS[ $slug ];
        return self::place_refusal( $sent[0], $input[ $sent[0] ], $need )
            ?? ( 'acpt/list-meta-field-values' === $slug ? self::list_refusal( $input ) : self::field_refusal( $input, $need ) );
    }

    public static function read( $input, callable $callback ) {
        $failed     = false;
        $statements = new Failed_Statements( $GLOBALS['wpdb'] );
        $listener = static function () use ( &$failed ): void {
            $failed = true;
        };
        \add_action( 'acpt/error', $listener );
        try {
            $result = call_user_func( $callback, $input );
        } finally {
            \remove_action( 'acpt/error', $listener );
        }
        if ( $failed || $statements->any() || ! \is_wp_error( $result ) || 'acpt_ability_failed' !== $result->get_error_code() ) {
            return $result;
        }
        return array( 'success' => true, 'message' => self::NO_VALUE, 'data' => null );
    }

    private static function place_refusal( string $key, $value, string $need ): ?string {
        if ( 'option_page' === $key ) {
            return self::page_refusal( (string) $value, $need );
        }
        $id = (int) $value;
        switch ( $key ) {
            case 'post_id':
                $exists = null !== \get_post( $id );
                $parent = $exists && 'edit' === $need ? \wp_is_post_revision( $id ) : false;
                if ( $parent ) {
                    return sprintf( 'post %1$d is a revision of post %2$d. Send post_id %2$d instead.', $id, $parent );
                }
                break;
            case 'term_id':
                $term   = \get_term( $id );
                $exists = null !== $term && ! \is_wp_error( $term );
                break;
            case 'user_id':
                $exists = false !== \get_userdata( $id );
                break;
            case 'comment_id':
                $exists = null !== \get_comment( $id );
                break;
            default:
                $exists = function_exists( 'wc_get_attribute' ) && null !== \wc_get_attribute( $id );
        }
        $what = 'wc_product_attribute' === $key ? 'product attribute' : substr( $key, 0, -3 );
        if ( $id < 1 || ! $exists ) {
            return sprintf( 'there is no %1$s %2$d.', $what, $id );
        }
        $allowed = 'wc_product_attribute' === $key ? \current_user_can( 'manage_product_terms' ) : \current_user_can( 'edit_' . $what, $id );
        return $allowed ? null : sprintf( 'you are not allowed to edit %1$s %2$d, so its ACPT values cannot be read or changed.', $what, $id );
    }

    private static function page_refusal( string $page, string $need ): ?string {
        $model = Acpt_Store::model( 'OptionPageRepository', 'getByMenuSlug', $page );
        if ( null === $model ) {
            return sprintf( 'ACPT has no option page "%s".', $page );
        }
        if ( \current_user_can( $model->getCapability() ) && ! empty( $model->userPermissions()[ $need ] ) ) {
            return null;
        }
        return sprintf( 'you are not allowed to use the option page "%s".', $page );
    }

    private static function field_refusal( array $input, string $need ): ?string {
        $box   = (string) $input['box_name'];
        $field = self::field( $input );
        if ( null !== $field ) {
            return self::permission_refusal( $field, $need );
        }
        $table = Acpt_Store::model( 'TableRepository', 'getByName', $box );
        if ( null === $table ) {
            return sprintf( 'ACPT has no field "%1$s" in a box "%2$s".', (string) $input['field_name'], $box );
        }
        $refusal = self::table_refusal( $box );
        if ( null === $refusal && 'edit' === $need && array() === $table->getLocation() ) {
            return sprintf( 'ACPT shows its custom table "%s" at no place, so a value saved for one could never be read. Set where its table group is shown first, or change the table\'s records themselves.', $box );
        }
        return $refusal;
    }

    private static function list_refusal( array $input ): ?string {
        $name = isset( $input['box_name'] ) ? (string) $input['box_name'] : null;
        if ( null !== $name && null === Acpt_Store::read( 'field box', $name ) ) {
            return null === Acpt_Store::model( 'TableRepository', 'getByName', $name )
                ? sprintf( 'ACPT has no box "%s".', $name )
                : self::table_refusal( $name );
        }
        foreach ( Acpt_Store::groups() as $group ) {
            if ( ! $group->isVisible( $input ) ) {
                continue;
            }
            foreach ( $group->getBoxes() as $box ) {
                if ( null !== $name && 0 !== strcasecmp( $box->getName(), $name ) ) {
                    continue;
                }
                $refusal = $group->isCCTCopy() ? self::table_refusal( (string) $box->getName() ) : null;
                foreach ( null === $refusal ? $box->getFields() : array() as $field ) {
                    $refusal = $refusal ?? self::permission_refusal( $field, 'read' );
                }
                if ( null !== $refusal ) {
                    return null === $name ? $refusal . ' Name one of the other boxes in box_name.' : $refusal;
                }
            }
        }
        return null;
    }

    private static function permission_refusal( object $field, string $need ): ?string {
        if ( empty( $field->userPermissions()[ $need ] ) ) {
            return sprintf( 'ACPT\'s permissions for the field "%s" do not let you use it this way. ACPT applies permissions saved by a tool the next time someone opens wp-admin.', $field->getName() );
        }
        $nested = $field->getChildren();
        foreach ( $field->getBlocks() as $block ) {
            $nested = array_merge( $nested, $block->getFields() );
        }
        foreach ( $nested as $child ) {
            $refusal = self::permission_refusal( $child, $need );
            if ( null !== $refusal ) {
                return $refusal;
            }
        }
        return null;
    }

    private static function table_refusal( string $table ): ?string {
        return \current_user_can( 'manage_options' ) ? null : sprintf( '"%s" is one of ACPT\'s custom tables, which only an administrator can use here.', $table );
    }

    private static function field( array $input ): ?object {
        return Acpt_Store::model(
            'MetaRepository',
            'getMetaFieldByName',
            array( 'boxName' => (string) $input['box_name'], 'fieldName' => (string) $input['field_name'], 'forgedBy' => $input['forged_by'] ?? array() )
        );
    }

    public static function rows( array $input ): ?array {
        $field = self::field( $input );
        if ( null === $field ) {
            $row = Acpt_Store::table_row( $input );
            return null === $row ? null : array_diff_key( $row, array( 'updated_at' => true ) );
        }
        $field = clone $field;
        foreach ( array( 'post', 'term', 'user', 'comment' ) as $type ) {
            if ( isset( $input[ $type . '_id' ] ) ) {
                \wp_cache_delete( (int) $input[ $type . '_id' ], $type . '_meta' );
                return self::meta_rows( $type, (int) $input[ $type . '_id' ], $field->getDbName() );
            }
        }
        if ( isset( $input['option_page'] ) ) {
            $field->setBelongsToLabel( 'optionPage' );
            $field->setFindLabel( (string) $input['option_page'] );
            return self::option_rows( $field->getDbName() );
        }
        return self::option_rows( 'wc_attribute_' . $field->getDbName() );
    }

    private static function meta_rows( string $type, int $id, string $key ): array {
        global $wpdb;
        $table = $wpdb->{$type . 'meta'};
        $order = 'user' === $type ? 'umeta_id' : 'meta_id';
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- WordPress's own table and column names.
        return self::results( $wpdb->prepare( "SELECT meta_key AS name, meta_value AS value FROM {$table} WHERE {$type}_id = %d AND ( meta_key = %s OR meta_key LIKE %s ) ORDER BY {$order}", $id, $key, $wpdb->esc_like( $key . '_' ) . '%' ) );
    }

    private static function option_rows( string $key ): array {
        global $wpdb;
        $rows = self::results( $wpdb->prepare( "SELECT option_name AS name, option_value AS value FROM {$wpdb->options} WHERE option_name = %s OR option_name LIKE %s ORDER BY option_name", $key, $wpdb->esc_like( $key . '_' ) . '%' ) );
        foreach ( array_merge( array( $key ), array_column( $rows, 'name' ) ) as $name ) {
            \wp_cache_delete( $name, 'options' );
        }
        \wp_cache_delete( 'alloptions', 'options' );
        return $rows;
    }

    private static function results( $statement ): array {
        global $wpdb;
        $read = new Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- prepared by the callers; the cached copy is what this read must not see.
        $rows = $wpdb->get_results( $statement, ARRAY_A );
        if ( $read->failed() || ! is_array( $rows ) ) {
            throw new \RuntimeException( 'the database did not answer' );
        }
        return $rows;
    }
}
