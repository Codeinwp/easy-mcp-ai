<?php
namespace Easy_MCP_AI\Tools\Divi;

use Easy_MCP_AI\Builders\Divi5_Design_Data;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Preset extends Base_Tool {

    const ROUTE = '/global-data/global-preset/sync';

    const ITEM_KEYS = array(
        'module' => array( 'type', 'id', 'name', 'priority', 'order', 'created', 'updated', 'version', 'authorId', 'attrs', 'renderAttrs', 'styleAttrs', 'groupPresets', 'moduleName' ),
        'group'  => array( 'type', 'id', 'name', 'priority', 'order', 'created', 'updated', 'version', 'authorId', 'attrs', 'renderAttrs', 'styleAttrs', 'groupPresets', 'moduleName', 'groupId', 'groupName', 'primaryAttrName' ),
    );

    const KINDS = array( 'module', 'group' );

    const BUCKETS = array( 'attrs', 'renderAttrs', 'styleAttrs' );

    public function get_name() {
        return 'wp_divi_update_preset';
    }

    public function get_description() {
        return sprintf( 'Copies, renames or makes default one Divi 5 preset, as Divi\'s preset manager does. Required: `kind` (module or group). Then either `preset`, a stored preset\'s id%s, with `name` and/or `default: true`, or `copy_of` (a stored preset\'s id) with `name`, which adds a copy of it beside it (and `default: true` makes the copy the default). A preset\'s look (its settings) is changed in the Divi Builder; presets are never deleted. Divi applies presets to every element using them, and the default preset to every element of that kind without one. Returns { updated, preset: { id, name, kind, module | group, default } }. Requires the Divi theme, version 5, and access to Divi\'s Visual Builder.', Divi5_Global_Data::described_lister() );
    }

    public function get_category() {
        return 'divi';
    }

    public function get_required_capability() {
        return Divi5_Global_Data::PRESETS_CAPABILITY;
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

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'kind'    => array(
                    'type'        => 'string',
                    'enum'        => self::KINDS,
                    'description' => 'module for a module preset, group for an option group preset.',
                ),
                'preset'  => array(
                    'type'        => 'string',
                    'description' => 'The id of the preset to rename or make default.',
                ),
                'copy_of' => array(
                    'type'        => 'string',
                    'description' => 'The id of the preset to copy; needs `name`.',
                ),
                'name'    => array(
                    'type'        => 'string',
                    'description' => 'The preset\'s (or the copy\'s) name.',
                ),
                'default' => array(
                    'type'        => 'boolean',
                    'description' => 'true makes it the default preset of its module or option group.',
                ),
            ),
            'required'   => array( 'kind' ),
        );
    }

    public function describe( array $arguments ) {
        $id = $arguments['preset'] ?? $arguments['copy_of'] ?? '?';
        return sprintf( '%s Divi %s preset %s', isset( $arguments['copy_of'] ) ? 'Copy' : 'Change', is_string( $arguments['kind'] ?? null ) ? $arguments['kind'] : '', is_string( $id ) ? $id : '?' );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'kind' ) );
        $refusal = Divi5_Global_Data::unavailable();
        if ( null !== $refusal ) {
            throw new \RuntimeException( $refusal ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $ask = self::asked( $arguments );
        return Divi5_Global_Data::locked(
            function ( callable $still_held ) use ( $ask ) {
                return $this->save( $ask, $still_held );
            }
        );
    }

    private function save( array $ask, callable $still_held ): array {
        $catalogue  = self::catalogue();
        $collection = self::find( $catalogue[ $ask['kind'] ], $ask['id'] );
        if ( null === $collection ) {
            throw new \InvalidArgumentException( sprintf( 'Nothing was changed: there is no %1$s preset %2$s%3$s.', $ask['kind'], $ask['id'], Divi5_Global_Data::lister() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $unknown = self::unknown_keys( $catalogue );
        if ( null !== $unknown ) {
            throw new \RuntimeException( sprintf( 'Nothing was changed: a stored preset carries %s, which Divi\'s save route does not take, so sending the catalogue back would lose it. Change presets in the Divi Builder.', $unknown ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $item       = $catalogue[ $ask['kind'] ][ $collection ]['items'][ $ask['id'] ];
        $next       = $catalogue;
        $now        = self::now( $item );
        if ( $ask['copy'] ) {
            $copy = array_merge(
                $item,
                array(
                    'id'      => wp_generate_uuid4(),
                    'name'    => $ask['name'],
                    'created' => $now,
                    'updated' => $now,
                )
            );
            unset( $copy['authorId'] );
            $next[ $ask['kind'] ][ $collection ]['items'][ $copy['id'] ] = $copy;
            $target = $copy['id'];
        } else {
            $target = $ask['id'];
            if ( null !== $ask['name'] && $ask['name'] !== ( $item['name'] ?? '' ) ) {
                $next[ $ask['kind'] ][ $collection ]['items'][ $target ]['name']    = $ask['name'];
                $next[ $ask['kind'] ][ $collection ]['items'][ $target ]['updated'] = $now;
            }
        }
        if ( $ask['default'] ) {
            $next[ $ask['kind'] ][ $collection ]['default'] = $target;
        }
        if ( $next === $catalogue ) {
            return array(
                'updated' => false,
                'preset'  => self::summary( $catalogue, $ask['kind'], $collection, $target ),
            );
        }
        $payload = self::payload( $next );
        self::refuse_other_changes( $payload, $catalogue, $ask['kind'], $collection, $target, $ask['copy'] ? $item : null );
        $request = self::build_rest_request( 'POST', '/divi/v1/global-data/global-preset/sync', array( 'presets' => $payload ) );
        $request->set_header( 'X-ET-Nonce', Divi5_Global_Data::nonce( self::ROUTE ) );
        Divi5_Global_Data::refuse_unless_held( $still_held );
        $this->dispatch_rest_request( $request );
        $after = self::catalogue();
        $saved = $after[ $ask['kind'] ][ $collection ]['items'][ $target ] ?? null;
        if ( null === $saved || ( $saved['name'] ?? '' ) !== ( $next[ $ask['kind'] ][ $collection ]['items'][ $target ]['name'] ?? '' ) || ( $ask['default'] && ( $after[ $ask['kind'] ][ $collection ]['default'] ?? '' ) !== $target ) ) {
            throw new \RuntimeException( sprintf( 'Divi did not store preset %1$s as sent; read the presets again%2$s.', $target, Divi5_Global_Data::lister() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'updated' => true,
            'preset'  => self::summary( $after, $ask['kind'], $collection, $target ),
        );
    }

    private static function asked( array $arguments ): array {
        $kind = $arguments['kind'];
        if ( ! in_array( $kind, self::KINDS, true ) ) {
            throw new \InvalidArgumentException( '`kind` must be module or group.' );
        }
        $copy = isset( $arguments['copy_of'] );
        if ( $copy === isset( $arguments['preset'] ) ) {
            throw new \InvalidArgumentException( 'Send either `preset` (to rename it or make it default) or `copy_of` (to copy it): one preset per call.' );
        }
        $id   = $copy ? $arguments['copy_of'] : $arguments['preset'];
        $name = $arguments['name'] ?? null;
        if ( ! is_string( $id ) || '' === $id ) {
            throw new \InvalidArgumentException( sprintf( '`%s` must be a preset id.', $copy ? 'copy_of' : 'preset' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( null !== $name ) {
            $refusal = Divi5_Global_Data::text_refusal( '`name`', $name );
            if ( null !== $refusal ) {
                throw new \InvalidArgumentException( $refusal . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        $default = $arguments['default'] ?? null;
        if ( null !== $default && true !== $default ) {
            throw new \InvalidArgumentException( '`default` takes only true; to change the default, make another preset the default.' );
        }
        if ( $copy && null === $name ) {
            throw new \InvalidArgumentException( 'A copy needs `name`.' );
        }
        if ( ! $copy && null === $name && null === $default ) {
            throw new \InvalidArgumentException( 'Send `name`, `default: true` or both: what to change.' );
        }
        return array(
            'kind'    => $kind,
            'id'      => $id,
            'copy'    => $copy,
            'name'    => $name,
            'default' => true === $default,
        );
    }

    private static function catalogue(): array {
        $data = call_user_func( array( Divi5_Design_Data::PRESET_CLASS, 'get_data' ) );
        return array(
            'module' => is_array( $data['module'] ?? null ) ? $data['module'] : array(),
            'group'  => is_array( $data['group'] ?? null ) ? $data['group'] : array(),
        );
    }

    private static function find( array $collections, string $id ): ?string {
        foreach ( $collections as $name => $collection ) {
            if ( is_array( $collection['items'] ?? null ) && is_array( $collection['items'][ $id ] ?? null ) ) {
                return (string) $name;
            }
        }
        return null;
    }

    private static function unknown_keys( array $catalogue ): ?string {
        foreach ( self::KINDS as $kind ) {
            foreach ( $catalogue[ $kind ] as $collection ) {
                foreach ( (array) ( $collection['items'] ?? array() ) as $item ) {
                    $extra = array_diff( array_map( 'strval', array_keys( (array) $item ) ), self::ITEM_KEYS[ $kind ] );
                    if ( array() !== $extra ) {
                        return implode( ', ', $extra );
                    }
                }
            }
        }
        return null;
    }

    private static function now( array $item ): int {
        return (int) ( $item['updated'] ?? 0 ) > 9999999999 ? (int) floor( microtime( true ) * 1000 ) : time();
    }

    private static function payload( array $catalogue ): array {
        $payload = array();
        foreach ( self::KINDS as $kind ) {
            $payload[ $kind ] = array();
            foreach ( $catalogue[ $kind ] as $collection ) {
                $payload[ $kind ][] = array(
                    'default' => (string) ( $collection['default'] ?? '' ),
                    'items'   => array_values( (array) ( $collection['items'] ?? array() ) ),
                );
            }
        }
        return $payload;
    }

    private static function refuse_other_changes( array $payload, array $catalogue, string $kind, string $collection, string $target, ?array $source ): void {
        if ( ! is_callable( array( Divi5_Design_Data::PRESET_CLASS, 'prepare_data' ) ) ) {
            return;
        }
        $prepared = call_user_func( array( Divi5_Design_Data::PRESET_CLASS, 'prepare_data' ), $payload );
        foreach ( self::KINDS as $each ) {
            foreach ( $catalogue[ $each ] as $name => $stored ) {
                foreach ( (array) ( $stored['items'] ?? array() ) as $id => $item ) {
                    if ( $each === $kind && (string) $id === $target ) {
                        continue;
                    }
                    if ( wp_json_encode( $prepared[ $each ][ $name ]['items'][ $id ] ?? null ) !== wp_json_encode( $item ) ) {
                        throw new \RuntimeException( sprintf( 'Nothing was changed: saving the catalogue as this account would change %1$s preset %2$s too (Divi cleans each preset\'s settings again for the account saving). Ask an account that may post unfiltered HTML, or make the change in the Divi Builder.', $each, (string) $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                    }
                }
            }
        }
        if ( null === $source ) {
            return;
        }
        $copy = $prepared[ $kind ][ $collection ]['items'][ $target ] ?? array();
        foreach ( self::BUCKETS as $bucket ) {
            if ( wp_json_encode( $copy[ $bucket ] ?? null ) !== wp_json_encode( $source[ $bucket ] ?? null ) ) {
                throw new \RuntimeException( 'Nothing was changed: Divi would store the copy\'s settings differently from the original\'s for this account (it cleans a new preset\'s settings for the account saving). Ask an account that may post unfiltered HTML, or copy the preset in the Divi Builder.' );
            }
        }
    }

    private static function summary( array $catalogue, string $kind, string $collection, string $id ): array {
        return array(
            'id'      => $id,
            'name'    => $catalogue[ $kind ][ $collection ]['items'][ $id ]['name'] ?? '',
            'kind'    => $kind,
            $kind     => $collection,
            'default' => ( $catalogue[ $kind ][ $collection ]['default'] ?? '' ) === $id,
        );
    }
}
