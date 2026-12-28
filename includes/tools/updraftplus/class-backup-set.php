<?php

namespace Easy_MCP_AI\Tools\UpdraftPlus;

use Easy_MCP_AI\Tools\Site_Health\Site_Health_Guard;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Backup_Set {

    public static function all(): array {
        return array_filter(
            \UpdraftPlus_Backup_History::get_history(),
            static function ( $set ): bool {
                return is_array( $set ) && isset( $set['nonce'] ) && is_string( $set['nonce'] );
            }
        );
    }

    public static function find( string $id ): ?array {
        foreach ( self::all() as $began => $set ) {
            if ( $id === $set['nonce'] ) {
                return self::shown( $began, $set );
            }
        }
        return null;
    }

    public static function shown( int $began, array $set ): array {
        $folder  = UpdraftPlus_Site::plugin()->backups_dir_location();
        $parts   = array();
        $files   = 0;
        $present = 0;
        foreach ( UpdraftPlus_Site::components() as $component ) {
            $key   = UpdraftPlus_Site::DATABASE === $component ? 'db' : $component;
            $names = (array) ( $set[ $key ] ?? array() );
            if ( array() === $names ) {
                continue;
            }
            $bytes = 0;
            foreach ( $names as $index => $name ) {
                $size     = $set[ $key . ( 0 === $index ? '' : $index ) . '-size' ] ?? null;
                $bytes    = null === $bytes || ! is_numeric( $size ) ? null : $bytes + (int) $size;
                $present += is_string( $name ) && is_file( $folder . '/' . $name ) ? 1 : 0;
                ++$files;
            }
            $parts[] = array(
                'name'  => $component,
                'files' => count( $names ),
                'bytes' => $bytes,
            );
        }
        $label = isset( $set['label'] ) && is_string( $set['label'] ) ? UpdraftPlus_Site::shown( $set['label'] ) : '';
        return array(
            'id'      => $set['nonce'],
            'created' => Site_Health_Guard::iso_utc( $began ),
        ) + ( '' === $label ? array() : array( 'label' => $label ) ) + array(
            'components'     => $parts,
            'on_server'      => 0 === $present ? 'none' : ( $present === $files ? 'all' : 'some' ),
            'remote_storage' => UpdraftPlus_Site::storage_names( (array) ( $set['service'] ?? array() ) ),
            'protected'      => ! empty( $set['always_keep'] ) || ! ( $set['native'] ?? true ),
        );
    }
}
