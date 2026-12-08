<?php
namespace Easy_MCP_AI\Cli_Router;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Formatter {

    const STOP_AFTER_BYTES = Envelope::OUTPUT_MAX_BYTES;

    const MAX_CELL_WIDTH = 2048;

    const ALIGNMENTS_NOT_SETTABLE = 'The --alignments parameter cannot be given on a command line: WP-CLI reads it as the column alignments of the table, which only a command sets, and ends in a PHP fatal error. Leave it out.';

    const ALIGN_LEFT = STR_PAD_RIGHT;

    const ALIGN_RIGHT = STR_PAD_LEFT;

    const ALIGN_CENTER = STR_PAD_BOTH;

    const FORMATS = array( 'table', 'json', 'csv', 'yaml', 'count', 'ids' );

    const ROW_FORMATS = array( 'csv', 'json', 'table', 'yaml' );

    private $out;

    private $args;

    private $prefix;

    public function __construct( Output $out, array &$assoc_args, $fields = null, ?string $prefix = null ) {
        $format_args = array(
            'format'     => 'table',
            'fields'     => $fields,
            'field'      => null,
            'alignments' => array(),
        );

        foreach ( array_keys( $format_args ) as $key ) {
            if ( isset( $assoc_args[ $key ] ) ) {
                $format_args[ $key ] = $assoc_args[ $key ];
                unset( $assoc_args[ $key ] );
            }
        }

        if ( is_string( $format_args['fields'] ) ) {
            $format_args['fields'] = array_map( 'trim', explode( ',', $format_args['fields'] ) );
        } elseif ( ! is_array( $format_args['fields'] ) ) {
            $format_args['fields'] = array();
        }

        $format_args['fields'] = array_map(
            static function ( $field ): string {
                return (string) $field;
            },
            $format_args['fields']
        );

        $this->out    = $out;
        $this->args   = $format_args;
        $this->prefix = $prefix;
    }

    public static function past_cap( Output $out, int $pending = 0 ): bool {
        return $out->stdout_bytes() + $pending > self::STOP_AFTER_BYTES;
    }

    public function display_items( $items, $ascii_pre_colorized = false ): void {
        if ( $this->args['field'] ) {
            $this->show_single_field( $items, $this->args['field'] );
            return;
        }

        $format = $this->args['format'];
        if ( ! self::is_format( $format ) ) {
            $this->out->error( 'Invalid format: ' . $format );
        }
        $by_row = in_array( $format, self::ROW_FORMATS, true );

        if ( $by_row && $items instanceof \Iterator ) {
            $items = $this->stream_items( $items );
            if ( null === $items ) {
                return;
            }
        }

        if ( $items instanceof \Traversable ) {
            $all             = array();
            $resolved_fields = array();
            foreach ( $items as $item ) {
                $all[] = $this->reduce_item( $item, $resolved_fields );
            }
            $items = $all;
        }

        if ( $by_row && ! empty( $this->args['fields'] ) ) {
            $this->validate_fields( $items );
        }

        if ( in_array( $format, array( 'table', 'csv' ), true ) ) {
            $items = (array) $items;
        }
        $this->format( $items );
    }

    private function stream_items( \Iterator $items ): ?array {
        $items->rewind();

        $fields = $this->args['fields'];
        $first  = null;
        if ( $items->valid() ) {
            $first = $items->current();
        }

        if ( $items->valid() && ! empty( $fields ) ) {
            if ( ! is_array( $first ) && ! is_object( $first ) ) {
                return $this->read_remaining_items( $items, $first );
            }

            foreach ( $fields as $i => $field ) {
                $key = $this->find_item_key( $first, $field );
                if ( null === $key ) {
                    return $this->read_remaining_items( $items, $first );
                }
                $fields[ $i ] = $key;
            }
            $this->args['fields'] = $fields;
        }

        $this->write_rows( $this->generate_rows( $items, $first, $fields ), $fields );
        return null;
    }

    private function generate_rows( \Iterator $items, $first, array $fields ): \Generator {
        $item = $first;
        while ( $items->valid() ) {
            yield $this->prepare_row( $item, $fields );

            $items->next();
            if ( $items->valid() ) {
                $item = $items->current();
            }
        }
    }

    private function prepare_row( $item, array $fields ) {
        if ( ! is_array( $item ) && ! is_object( $item ) ) {
            return $item;
        }

        $is_tabular = in_array( $this->args['format'], array( 'table', 'csv' ), true );
        if ( $is_tabular ) {
            $item = $this->transform_item_values_to_json( is_object( $item ) ? clone $item : $item );
        }

        $row = Values::pick_fields( $item, $fields );

        return $is_tabular ? self::truncate_cell_values( $row ) : $row;
    }

    private static function truncate_cell_values( array $row ): array {
        foreach ( $row as $key => $value ) {
            if ( is_string( $value ) && strlen( $value ) > self::MAX_CELL_WIDTH ) {
                $row[ $key ] = substr( $value, 0, self::MAX_CELL_WIDTH ) . '...';
            }
        }
        return $row;
    }

    private function read_remaining_items( \Iterator $items, $current ): array {
        $resolved_fields = array();
        $all             = array( $this->reduce_item( $current, $resolved_fields ) );
        $items->next();
        while ( $items->valid() ) {
            $all[] = $this->reduce_item( $items->current(), $resolved_fields );
            $items->next();
        }
        return $all;
    }

    private function reduce_item( $item, array &$resolved_fields ) {
        if (
            empty( $this->args['fields'] )
            || ( ! is_array( $item ) && ! is_object( $item ) )
            || in_array( $this->args['format'], array( 'ids', 'count' ), true )
        ) {
            return $item;
        }

        $reduced = array();
        foreach ( $this->args['fields'] as $field ) {
            if ( isset( $resolved_fields[ $field ] ) ) {
                $key = $resolved_fields[ $field ];
                if ( ! $this->item_has_key( $item, $key ) ) {
                    continue;
                }
            } else {
                $key = $this->find_item_key( $item, $field );
                if ( null === $key ) {
                    continue;
                }
                $resolved_fields[ $field ] = $key;
            }

            $reduced[ $key ] = is_object( $item ) ? $item->$key : $item[ $key ];
        }

        return $reduced;
    }

    public function display_item( $item, $ascii_pre_colorized = false ): void {
        if ( isset( $this->args['field'] ) ) {
            $item = (object) $item;
            $key  = $this->find_item_key( $item, $this->args['field'] );
            if ( null === $key ) {
                $this->out->warning( "Field not found in item: {$this->args['field']}." );
                $value = null;
            } else {
                $value = $item->$key;
            }
            if ( in_array( $this->args['format'], array( 'table', 'csv' ), true ) && ( is_object( $value ) || is_array( $value ) ) ) {
                $value = json_encode( $value ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- the exact call WP-CLI makes.
            }
            Values::print_value(
                $this->out,
                $value,
                array(
                    'format' => $this->args['format'],
                )
            );
        } else {
            $this->show_multiple_fields( $item, $this->args['format'] );
        }
    }

    public function __get( string $key ) {
        return array_key_exists( $key, $this->args ) ? $this->args[ $key ] : null;
    }

    public function transform_item_values_to_json( $item ) {
        if ( ! is_object( $item ) && ! is_array( $item ) ) {
            return $item;
        }

        foreach ( $this->args['fields'] as $field ) {
            $true_field = $this->find_item_key( $item, $field );
            if ( null === $true_field ) {
                continue;
            }
            $value = is_object( $item ) ? $item->$true_field : $item[ $true_field ];
            if ( is_array( $value ) || is_object( $value ) ) {
                $value = json_encode( $value ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- the exact call WP-CLI makes.
            } elseif ( is_bool( $value ) ) {
                $value = $value ? 'true' : 'false';
            } else {
                continue;
            }
            if ( is_object( $item ) ) {
                $item->$true_field = $value;
            } else {
                $item[ $true_field ] = $value;
            }
        }
        return $item;
    }

    private static function is_format( $format ): bool {
        return is_string( $format ) && in_array( $format, self::FORMATS, true );
    }

    private function format( $items ): void {
        if ( ! is_array( $items ) ) {
            $items = iterator_to_array( $items, false );
        }

        if ( 'count' === $this->args['format'] ) {
            $this->out->out( (string) count( $items ) );
            return;
        }
        if ( 'ids' === $this->args['format'] ) {
            $this->show_ids( $items );
            return;
        }

        $fields = $this->args['fields'];
        $this->write_rows(
            ( function () use ( $items, $fields ) {
                foreach ( $items as $item ) {
                    yield $this->prepare_row( $item, $fields );
                }
            } )(),
            $fields
        );
    }

    private function write_rows( iterable $rows, array $fields ): void {
        switch ( $this->args['format'] ) {
            case 'table':
                $this->show_table( $rows, $fields );
                break;

            case 'csv':
                Csv::write_each( $this->out, $rows, $fields );
                break;

            case 'json':
                $this->show_json( $rows );
                break;

            case 'yaml':
                $this->show_yaml( $rows );
                break;
        }
    }

    private function show_ids( array $items ): void {
        $separator = '';
        foreach ( $items as $id ) {
            if ( self::past_cap( $this->out ) ) {
                break;
            }
            $this->out->out( $separator . implode( ' ', array( $id ) ) );
            $separator = ' ';
        }
    }

    private function show_json( iterable $rows ): void {
        $this->out->out( '[' );
        $separator = '';
        foreach ( $rows as $row ) {
            if ( self::past_cap( $this->out ) ) {
                break;
            }
            $this->out->out( $separator . json_encode( $row, JSON_PARTIAL_OUTPUT_ON_ERROR ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- the exact call WP-CLI makes.
            $separator = ',';
        }
        $this->out->out( ']' );
    }

    private function show_yaml( iterable $rows ): void {
        $this->out->out( "---\n" );
        foreach ( $rows as $row ) {
            if ( self::past_cap( $this->out ) ) {
                break;
            }
            $this->out->out( Yaml_Dumper::sequence_entry( $row ) );
        }
    }

    private function show_single_field( $items, $field ): void {
        $key        = null;
        $item_count = 0;
        $is_json    = 'json' === $this->args['format'];
        $encoded    = array();
        $pending    = 1;
        $failed     = false;
        $stopped    = false;

        foreach ( $items as $item ) {
            if ( ! $stopped && self::past_cap( $this->out, $is_json ? $pending : 0 ) ) {
                $stopped = true;
            }
            if ( $stopped && null !== $key ) {
                break;
            }

            ++$item_count;
            $item = (object) $item;

            if ( null === $key ) {
                $key = $this->find_item_key( $item, $field );
            }
            if ( $stopped ) {
                continue;
            }

            $value = ( null !== $key && isset( $item->$key ) ) ? $item->$key : null;
            if ( $is_json ) {
                $piece = json_encode( $value ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- the exact call WP-CLI makes.
                if ( false === $piece ) {
                    $failed = true;
                    $piece  = '';
                }
                $pending  += strlen( $piece ) + ( $encoded ? 1 : 0 );
                $encoded[] = $piece;
            } else {
                Values::print_value(
                    $this->out,
                    $value,
                    array(
                        'format' => $this->args['format'],
                    )
                );
            }
        }

        if ( null === $key && $item_count > 0 ) {
            $this->out->warning( "Field not found in any item: $field." );
        }

        if ( $is_json ) {
            $this->out->out( $failed ? '' : '[' . implode( ',', $encoded ) . ']' );
        }
    }

    private function validate_fields( $items ): void {
        $fields_to_find  = array_flip( $this->args['fields'] );
        $resolved_fields = array();
        $fields_count    = count( $fields_to_find );
        $found_count     = 0;
        $item_count      = 0;

        foreach ( $items as $item ) {
            ++$item_count;
            foreach ( $fields_to_find as $field => $_ ) {
                $key = $this->find_item_key( $item, $field );
                if ( null !== $key ) {
                    $resolved_fields[ $field ] = $key;
                    unset( $fields_to_find[ $field ] );
                    ++$found_count;
                    if ( $found_count === $fields_count ) {
                        break 2;
                    }
                }
            }
        }

        foreach ( $this->args['fields'] as $index => $field ) {
            if ( isset( $resolved_fields[ $field ] ) ) {
                $this->args['fields'][ $index ] = $resolved_fields[ $field ];
            }
        }

        if ( $item_count > 0 ) {
            foreach ( $fields_to_find as $missing_field => $_ ) {
                $this->out->warning( "Field not found in any item: $missing_field." );
            }
        }
    }

    private static function is_object_property_accessible( object $item, $key ): bool {
        if ( isset( $item->$key ) ) {
            return true;
        }

        if ( property_exists( $item, (string) $key ) ) {
            return ( new \ReflectionProperty( $item, (string) $key ) )->isPublic();
        }

        return false;
    }

    private function item_has_key( $item, $key ): bool {
        return ( is_object( $item ) && self::is_object_property_accessible( $item, $key ) )
            || ( is_array( $item ) && array_key_exists( $key, $item ) );
    }

    private function find_item_key( $item, $field ) {
        if ( true === $field ) {
            $field = '1';
        }
        foreach ( array( $field, $this->prefix . '_' . $field ) as $maybe_key ) {
            if ( $this->item_has_key( $item, $maybe_key ) ) {
                return $maybe_key;
            }
        }
        return null;
    }

    private function show_multiple_fields( $data, $format ): void {
        $true_fields = array();
        foreach ( $this->args['fields'] as $field ) {
            $key = $this->find_item_key( $data, $field );
            if ( null === $key ) {
                $this->out->warning( "Field not found in item: $field." );
            } else {
                $true_fields[] = $key;
            }
        }

        $ordered_data = array();
        foreach ( $true_fields as $field ) {
            $ordered_data[ $field ] = is_object( $data ) ? $data->$field : $data[ $field ];
        }

        if ( ! self::is_format( $format ) || in_array( $format, array( 'count', 'ids' ), true ) ) {
            $this->out->error( 'Invalid format: ' . $format );
        }

        switch ( $format ) {
            case 'table':
                $this->show_table( $this->assoc_array_to_rows( $ordered_data ), array( 'Field', 'Value' ) );
                break;

            case 'csv':
                Csv::write_each( $this->out, $this->assoc_array_to_rows( $ordered_data ), array( 'Field', 'Value' ) );
                break;

            case 'json':
                $this->out->out( json_encode( $ordered_data, JSON_PARTIAL_OUTPUT_ON_ERROR ) . "\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- the exact call WP-CLI makes.
                break;

            case 'yaml':
                $this->out->out( Yaml_Dumper::dump( $ordered_data ) );
                break;
        }
    }

    private function show_table( iterable $rows, array $fields ): void {
        $alignments = $this->args['alignments'];
        if ( ! is_array( $alignments ) ) {
            $this->out->error( self::ALIGNMENTS_NOT_SETTABLE );
        }
        self::check_alignments( $alignments, $fields );

        $this->out->out( Tabular::row( $fields ) . "\n" );

        foreach ( $rows as $row ) {
            if ( self::past_cap( $this->out ) ) {
                break;
            }
            $this->out->out( Tabular::body_lines( array_values( (array) $row ) ) );
        }
    }

    private static function check_alignments( array $alignments, array $headers ): void {
        $valid       = array_flip( array( self::ALIGN_LEFT, self::ALIGN_RIGHT, self::ALIGN_CENTER ) );
        $headers_map = ! empty( $headers ) ? array_flip( $headers ) : null;
        foreach ( $alignments as $column => $alignment ) {
            if ( ! is_scalar( $alignment ) || ! isset( $valid[ is_float( $alignment ) ? (int) $alignment : $alignment ] ) ) {
                $shown = is_scalar( $alignment ) || null === $alignment ? (string) $alignment : gettype( $alignment );
                throw new \InvalidArgumentException( "Invalid alignment value '$shown' for column '$column'." ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- php-cli-tools' own message, printed as text.
            }
            if ( null !== $headers_map && ! isset( $headers_map[ $column ] ) ) {
                throw new \InvalidArgumentException( "Column '$column' does not exist in table headers." ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- php-cli-tools' own message, printed as text.
            }
        }
    }

    private function assoc_array_to_rows( array $fields ): array {
        $rows = array();

        foreach ( $fields as $field => $value ) {

            if ( ! is_string( $value ) ) {
                $value = json_encode( $value ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- the exact call WP-CLI makes.
            }

            if ( is_string( $value ) && strlen( $value ) > self::MAX_CELL_WIDTH ) {
                $value = substr( $value, 0, self::MAX_CELL_WIDTH ) . '...';
            }

            $rows[] = (object) array(
                'Field' => $field,
                'Value' => $value,
            );
        }

        return $rows;
    }
}
