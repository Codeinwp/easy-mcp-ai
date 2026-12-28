<?php

namespace Easy_MCP_AI\Tools\Tablepress;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Table_Grid {

    private $read;

    private $data;

    private $visibility;

    private $lines;

    private $set = array();

    private $reordered = false;

    private $lost = array();

    public function __construct( array $data, array $visibility ) {
        $this->read       = $data;
        $this->data       = $data;
        $this->visibility = $visibility;
        $this->lines      = self::lines( $data, $visibility );
    }

    private static function lines( array $data, array $visibility ): array {
        $lines = array(
            'rows'    => array(),
            'columns' => array(),
        );
        foreach ( array( 'rows' => count( $data ), 'columns' => count( $data[0] ) ) as $kind => $count ) {
            for ( $index = 0; $index < $count; $index++ ) {
                $lines[ $kind ][] = array(
                    'read'    => $index,
                    'visible' => (int) ( $visibility[ $kind ][ $index ] ?? 1 ),
                    'sent'    => array(),
                );
            }
        }
        return $lines;
    }

    public function apply( $operations ): void {
        if ( ! is_array( $operations ) || array_values( $operations ) !== $operations ) {
            throw self::refusal( '`operations` must be a list of { op, ... } objects.' );
        }
        foreach ( $operations as $index => $operation ) {
            $label = sprintf( 'Operation %d', $index + 1 );
            $name  = is_array( $operation ) && is_string( $operation['op'] ?? null ) ? $operation['op'] : '';
            if ( ! isset( Update_Table::OPERATIONS[ $name ] ) ) {
                throw self::refusal( sprintf( '%s needs an `op`, one of %s.', $label, implode( ', ', array_keys( Update_Table::OPERATIONS ) ) ) );
            }
            $label   = sprintf( '%s (%s)', $label, $name );
            $unknown = array_diff( array_map( 'strval', array_keys( $operation ) ), Update_Table::OPERATIONS[ $name ], array( 'op' ) );
            if ( array() !== $unknown ) {
                throw self::refusal( sprintf( '%s takes %s, not %s.', $label, implode( ', ', Update_Table::OPERATIONS[ $name ] ), implode( ', ', $unknown ) ) );
            }
            if ( 'replace_data' === $name ) {
                if ( count( $operations ) > 1 ) {
                    throw self::refusal( sprintf( '%s replaces every cell, so it must be the only operation.', $label ) );
                }
                $this->replace( self::rectangle( $operation['data'] ?? null, $label . ' `data`' ) );
                continue;
            }
            $this->operate( $name, $operation, $label );
        }
        $this->refuse_lost_cells();
    }

    private function operate( string $name, array $operation, string $label ): void {
        if ( 'set_cells' === $name ) {
            $this->set_cells( $operation['cells'] ?? null, $label );
            return;
        }
        if ( 'hide' === $name || 'show' === $name ) {
            $this->show( $operation, 'show' === $name ? 1 : 0, $label );
            return;
        }
        list( $verb, $kind ) = explode( '_', $name );
        if ( 'insert' === $verb ) {
            $new = $this->new_lines( $operation['data'] ?? null, $kind, $label );
            array_splice( $this->lines[ $kind ], $this->position( $operation, $kind, $label, false ), 0, $new );
        } else {
            $named = $this->named( $operation[ $kind ] ?? null, $kind, $label );
            $taken = array();
            foreach ( $named as $read ) {
                $at      = $this->at( $read, $kind, $label );
                $taken[] = $this->lines[ $kind ][ $at ];
                array_splice( $this->lines[ $kind ], $at, 1 );
            }
            if ( 'move' === $verb ) {
                array_splice( $this->lines[ $kind ], $this->position( $operation, $kind, $label, true ), 0, $taken );
            }
        }
        $this->reordered = true;
        if ( array() === $this->lines[ $kind ] ) {
            throw self::refusal( sprintf( '%s would leave the table without %s.', $label, $kind ) );
        }
    }

    public function data(): array {
        $this->lost = array();
        $formulas   = $this->reordered ? new Formula_References( array_column( $this->lines['rows'], 'read' ), count( $this->data ), array_column( $this->lines['columns'], 'read' ), count( $this->data[0] ) ) : null;
        $data       = array();
        foreach ( $this->lines['rows'] as $row => $row_line ) {
            foreach ( $this->lines['columns'] as $column => $column_line ) {
                $cell = $this->cell( $row_line, $column_line );
                if ( null !== $formulas ) {
                    list( $cell, $lost ) = $formulas->move( $cell );
                    foreach ( $lost as $reference ) {
                        $this->lost[] = Cell_Address::of( $row, $column ) . ': ' . $reference;
                    }
                }
                $data[ $row ][ $column ] = $cell;
            }
        }
        return $data;
    }

    public function lost_references(): array {
        return $this->lost;
    }

    public function visibility(): array {
        return array(
            'rows'    => array_column( $this->lines['rows'], 'visible' ),
            'columns' => array_column( $this->lines['columns'], 'visible' ),
        );
    }

    public function hides_other_lines( string $kind ): bool {
        $now = array_column( $this->lines[ $kind ], 'visible' );
        if ( count( $now ) === count( $this->visibility[ $kind ] ) ) {
            return $now !== $this->visibility[ $kind ];
        }
        foreach ( $this->lines[ $kind ] as $line ) {
            if ( null !== $line['read'] && $line['visible'] !== ( $this->visibility[ $kind ][ $line['read'] ] ?? 1 ) ) {
                return true;
            }
        }
        return false;
    }

    public function cells_as_read(): array {
        $cells = array();
        foreach ( $this->lines['rows'] as $row => $row_line ) {
            foreach ( $this->lines['columns'] as $column => $column_line ) {
                $read = null === $row_line['read'] || null === $column_line['read'] ? null : ( $this->read[ $row_line['read'] ][ $column_line['read'] ] ?? null );
                if ( null !== $read ) {
                    $cells[ Cell_Address::of( $row, $column ) ] = $read;
                }
            }
        }
        return $cells;
    }

    public static function rectangle( $rows, string $label ): array {
        if ( ! is_array( $rows ) || array() === $rows || array_values( $rows ) !== $rows ) {
            throw self::refusal( sprintf( '%s must be a list of rows, each a list of cells.', $label ) );
        }
        $data = array();
        foreach ( $rows as $index => $row ) {
            $data[] = self::texts( $row, sprintf( '%s row %d', $label, $index + 1 ) );
            if ( array() === $data[ $index ] ) {
                throw self::refusal( sprintf( '%s row %d has no cells.', $label, $index + 1 ) );
            }
            if ( count( $data[ $index ] ) !== count( $data[0] ) ) {
                throw self::refusal( sprintf( '%s row %d has %d cells and row 1 has %d; every row needs the same number.', $label, $index + 1, count( $data[ $index ] ), count( $data[0] ) ) );
            }
        }
        return $data;
    }

    private static function refusal( string $message ): Detailed_Runtime_Error {
        return Tablepress_Store::refusal( $message );
    }

    private function cell( array $row, array $column ): string {
        if ( null === $row['read'] ) {
            return null === $column['read'] ? '' : ( $row['sent'][ $column['read'] ] ?? '' );
        }
        if ( null === $column['read'] ) {
            return $column['sent'][ $row['read'] ] ?? '';
        }
        return $this->set[ $row['read'] ][ $column['read'] ] ?? $this->data[ $row['read'] ][ $column['read'] ];
    }

    private function replace( array $data ): void {
        $this->lines = self::lines( $data, $this->visibility() );
        $this->data  = $data;
    }

    private function set_cells( $cells, string $label ): void {
        if ( ! is_array( $cells ) || array() === $cells ) {
            throw self::refusal( sprintf( '%s needs `cells`, an object of addresses to text, e.g. { "B3": "New" }.', $label ) );
        }
        foreach ( $cells as $address => $content ) {
            $place = Cell_Address::parse( (string) $address );
            if ( null === $place || ! isset( $this->data[ $place[0] ][ $place[1] ] ) ) {
                throw self::refusal( sprintf( '%s: the table has no cell "%s"; its cells are A1 to %s.', $label, Tablepress_Store::as_sent( (string) $address ), Cell_Address::of( count( $this->data ) - 1, count( $this->data[0] ) - 1 ) ) );
            }
            $this->set[ $place[0] ][ $place[1] ] = self::text( $content, sprintf( '%s cell %s', $label, strtoupper( (string) $address ) ) );
        }
    }

    private function show( array $operation, int $visible, string $label ): void {
        if ( ! isset( $operation['rows'] ) && ! isset( $operation['columns'] ) ) {
            throw self::refusal( sprintf( '%s needs `rows` or `columns`.', $label ) );
        }
        foreach ( array( 'rows', 'columns' ) as $kind ) {
            if ( ! isset( $operation[ $kind ] ) ) {
                continue;
            }
            foreach ( $this->named( $operation[ $kind ], $kind, $label ) as $read ) {
                $this->lines[ $kind ][ $this->at( $read, $kind, $label ) ]['visible'] = $visible;
            }
        }
    }

    private function new_lines( $data, string $kind, string $label ): array {
        $one = substr( $kind, 0, -1 );
        if ( ! is_array( $data ) || array() === $data || array_values( $data ) !== $data ) {
            throw self::refusal( sprintf( '%1$s needs `data`, a list with one list of cells for each new %2$s ([] for an empty %2$s).', $label, $one ) );
        }
        $across = 'rows' === $kind ? count( $this->data[0] ) : count( $this->data );
        $lines  = array();
        foreach ( $data as $index => $cells ) {
            $sent = self::texts( $cells, sprintf( '%s %s %d', $label, $one, $index + 1 ) );
            if ( array() !== $sent && count( $sent ) !== $across ) {
                throw self::refusal( sprintf( '%s: new %s %d has %d cells; the table as read has %d %s.', $label, $one, $index + 1, count( $sent ), $across, 'rows' === $kind ? 'columns' : 'rows' ) );
            }
            $lines[] = array(
                'read'    => null,
                'visible' => 1,
                'sent'    => $sent,
            );
        }
        return $lines;
    }

    private function position( array $operation, string $kind, string $label, bool $required ): int {
        $sent = array_filter(
            array(
                'before' => $operation['before'] ?? null,
                'after'  => $operation['after'] ?? null,
            ),
            static function ( $value ): bool {
                return null !== $value;
            }
        );
        if ( count( $sent ) > 1 || ( $required && array() === $sent ) ) {
            throw self::refusal( sprintf( '%s needs %s `before` and `after`, a %s of the table as read.', $label, $required ? 'one of' : 'at most one of', 'rows' === $kind ? 'row number' : 'column letter' ) );
        }
        if ( array() === $sent ) {
            return count( $this->lines[ $kind ] );
        }
        $side = (string) key( $sent );
        $read = $this->named( array( $sent[ $side ] ), $kind, $label )[0];
        return $this->at( $read, $kind, $label ) + ( 'after' === $side ? 1 : 0 );
    }

    private function named( $named, string $kind, string $label ): array {
        $count = 'rows' === $kind ? count( $this->data ) : count( $this->data[0] );
        $last  = 'rows' === $kind ? (string) $count : Cell_Address::letters( $count - 1 );
        if ( ! is_array( $named ) || array() === $named || array_values( $named ) !== $named ) {
            throw self::refusal( sprintf( '%s needs `%s`, a list of %s.', $label, $kind, 'rows' === $kind ? 'row numbers, e.g. [2, 3]' : 'column letters, e.g. ["B"]' ) );
        }
        $indexes = array();
        foreach ( $named as $sent ) {
            $text  = is_string( $sent ) || is_int( $sent ) ? (string) $sent : '';
            $index = null;
            if ( 'columns' === $kind ) {
                $index = Cell_Address::column( $text );
            } elseif ( 1 === preg_match( '/^[1-9][0-9]{0,8}\z/', $text ) ) {
                $index = (int) $text - 1;
            }
            if ( null === $index || $index >= $count ) {
                throw self::refusal( sprintf( '%s: the table has no %s "%s"; it has %s to %s.', $label, 'rows' === $kind ? 'row' : 'column', Tablepress_Store::as_sent( '' === $text ? gettype( $sent ) : $text ), 'rows' === $kind ? '1' : 'A', $last ) );
            }
            if ( in_array( $index, $indexes, true ) ) {
                throw self::refusal( sprintf( '%s names %s %s twice.', $label, 'rows' === $kind ? 'row' : 'column', strtoupper( $text ) ) );
            }
            $indexes[] = $index;
        }
        return $indexes;
    }

    private function at( int $read, string $kind, string $label ): int {
        $at = array_search( $read, array_column( $this->lines[ $kind ], 'read' ), true );
        if ( ! is_int( $at ) ) {
            throw self::refusal( sprintf( '%s names %s, which this call deletes or moves in the same step.', $label, self::line_name( $read, $kind ) ) );
        }
        return $at;
    }

    private function refuse_lost_cells(): void {
        $rows    = array_flip( array_filter( array_column( $this->lines['rows'], 'read' ), 'is_int' ) );
        $columns = array_flip( array_filter( array_column( $this->lines['columns'], 'read' ), 'is_int' ) );
        foreach ( $this->set as $row => $cells ) {
            foreach ( array_keys( $cells ) as $column ) {
                if ( ! isset( $rows[ $row ] ) || ! isset( $columns[ $column ] ) ) {
                    throw self::refusal( sprintf( 'The call sets cell %s and deletes its %s.', Cell_Address::of( $row, $column ), isset( $rows[ $row ] ) ? 'column' : 'row' ) );
                }
            }
        }
        foreach ( array( 'rows' => $columns, 'columns' => $rows ) as $kind => $across ) {
            foreach ( $this->lines[ $kind ] as $line ) {
                foreach ( $line['sent'] as $index => $content ) {
                    if ( '' !== $content && ! isset( $across[ $index ] ) ) {
                        throw self::refusal( sprintf( 'A new %s holds a value for %s, which the call deletes; send "" there.', substr( $kind, 0, -1 ), self::line_name( $index, 'rows' === $kind ? 'columns' : 'rows' ) ) );
                    }
                }
            }
        }
    }

    private static function line_name( int $read, string $kind ): string {
        return 'rows' === $kind ? 'row ' . ( $read + 1 ) : 'column ' . Cell_Address::letters( $read );
    }

    private static function texts( $cells, string $label ): array {
        if ( ! is_array( $cells ) || array_values( $cells ) !== $cells ) {
            throw self::refusal( sprintf( '%s must be a list of cells.', $label ) );
        }
        $texts = array();
        foreach ( $cells as $index => $cell ) {
            $texts[] = self::text( $cell, sprintf( '%s, cell %d', $label, $index + 1 ) );
        }
        return $texts;
    }

    private static function text( $cell, string $label ): string {
        if ( is_int( $cell ) || is_float( $cell ) ) {
            return (string) wp_json_encode( $cell );
        }
        if ( ! is_string( $cell ) ) {
            throw self::refusal( sprintf( '%s must be text, not %s.', $label, gettype( $cell ) ) );
        }
        return $cell;
    }
}
