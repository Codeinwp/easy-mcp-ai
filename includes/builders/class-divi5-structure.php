<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Divi5_Structure {

    const TESTED_VERSIONS = array( '5.20.1' );

    const FULLWIDTH = 'fullwidth';

    const EQUAL = array(
        1 => array( '24_24', '', '' ),
        2 => array( '12_24', '', '24_24' ),
        3 => array( '8_24', '', '24_24' ),
        4 => array( '6_24', '12_24', '24_24' ),
        5 => array( '1_5', '12_24', '24_24' ),
        6 => array( '4_24', '8_24', '12_24' ),
        7 => array( '1_7', '8_24', '12_24' ),
        8 => array( '3_24', '6_24', '12_24' ),
    );

    const UNEVEN = array(
        '3_5,2_5'         => array( 'offset-columns_1', array( '3_5', '', '24_24' ), array( '2_5', '', '24_24' ) ),
        '2_5,3_5'         => array( 'offset-columns_2', array( '2_5', '', '24_24' ), array( '3_5', '', '24_24' ) ),
        '1_2,1_4,1_4'     => array( 'offset-columns_3', array( '12_24', '24_24', '' ), array( '6_24', '12_24', '24_24' ), array( '6_24', '12_24', '24_24' ) ),
        '1_4,1_4,1_2'     => array( 'offset-columns_4', array( '6_24', '12_24', '24_24' ), array( '6_24', '12_24', '24_24' ), array( '12_24', '24_24', '' ) ),
        '2_3,1_3'         => array( 'offset-columns_5', array( '16_24', '', '24_24' ), array( '8_24', '', '24_24' ) ),
        '1_3,2_3'         => array( 'offset-columns_6', array( '8_24', '', '24_24' ), array( '16_24', '', '24_24' ) ),
        '1_2,1_6,1_6,1_6' => array( 'offset-columns_7', array( '12_24', '24_24', '' ), array( '4_24', '8_24', '12_24' ), array( '4_24', '8_24', '12_24' ), array( '4_24', '8_24', '12_24' ) ),
        '1_6,1_6,1_6,1_2' => array( 'offset-columns_8', array( '4_24', '8_24', '12_24' ), array( '4_24', '8_24', '12_24' ), array( '4_24', '8_24', '12_24' ), array( '12_24', '24_24', '' ) ),
        '3_4,1_4'         => array( 'offset-columns_9', array( '18_24', '', '24_24' ), array( '6_24', '', '24_24' ) ),
        '1_4,3_4'         => array( 'offset-columns_10', array( '6_24', '', '24_24' ), array( '18_24', '', '24_24' ) ),
        '1_4,1_2,1_4'     => array( 'offset-columns_11', array( '6_24', '', '24_24' ), array( '12_24', '', '24_24' ), array( '6_24', '', '24_24' ) ),
        '1_5,3_5,1_5'     => array( 'offset-columns_12', array( '1_5', '', '24_24' ), array( '3_5', '', '24_24' ), array( '1_5', '', '24_24' ) ),
    );

    public static function builds( string $type ): bool {
        return in_array( $type, array( Divi5_Rules::SECTION, Divi5_Rules::ROW ), true );
    }

    public static function version_refusal( string $version ): ?string {
        if ( Layout_Adapter::writes_in_line( $version, self::TESTED_VERSIONS, array() ) ) {
            return null;
        }
        return sprintf( 'new sections and rows are not written on Divi %s yet; the versions checked are Divi %s and the other patch releases of its line. Copy a section or row the page has with duplicate, or add it in the Divi Builder.', $version, implode( ', ', self::TESTED_VERSIONS ) );
    }

    public static function build( string $type, array $op, string $version ) {
        $refusal = self::version_refusal( $version );
        if ( null !== $refusal ) {
            return $refusal;
        }
        if ( Divi5_Rules::ROW === $type ) {
            return self::row( $op, $version );
        }
        if ( self::FULLWIDTH === ( $op['structure'] ?? null ) ) {
            if ( isset( $op['columns'] ) ) {
                return 'a fullwidth section holds fullwidth modules, not rows, so it takes no `columns`.';
            }
            $section = self::block( $type, $version );
            $section->set( array( 'module', 'advanced', 'type', 'desktop', 'value' ), self::FULLWIDTH );
            return $section;
        }
        $section = self::block( $type, $version );
        if ( isset( $op['columns'] ) || isset( $op['structure'] ) ) {
            $row = self::row( $op, $version );
            if ( is_string( $row ) ) {
                return $row;
            }
            $section->children[] = $row;
        }
        return $section;
    }

    private static function row( array $op, string $version ) {
        $layout = self::layout( $op );
        if ( is_string( $layout ) ) {
            return $layout;
        }
        $count = count( $layout['columns'] );
        $type  = 1 === $count ? '4_4' : '1_' . $count;
        $row   = self::block( Divi5_Rules::ROW, $version );
        $row->set( array( 'module', 'advanced', 'columnStructure', 'desktop', 'value' ), implode( ',', array_fill( 0, $count, $type ) ) );
        $row->set( array( 'module', 'advanced', 'flexColumnStructure', 'desktop', 'value' ), $layout['name'] );
        $tablet = array() !== array_filter( array_column( $layout['columns'], 1 ) );
        $wrap   = array( 'nowrap', $tablet ? 'wrap' : '', $tablet || 1 === $count ? '' : 'wrap' );
        foreach ( self::at_breakpoints( $wrap ) as $breakpoint => $value ) {
            $row->set( array( 'module', 'decoration', 'layout', $breakpoint, 'value', 'flexWrap' ), $value );
        }
        foreach ( $layout['columns'] as $widths ) {
            $column = self::block( Divi5_Rules::COLUMN, $version );
            $column->set( array( 'module', 'advanced', 'type', 'desktop', 'value' ), $type );
            if ( $count > 1 ) {
                $widths[2] = '' === $widths[2] ? $widths[1] : $widths[2];
                foreach ( self::at_breakpoints( $widths ) as $breakpoint => $width ) {
                    $column->set( array( 'module', 'decoration', 'sizing', $breakpoint, 'value', 'flexType' ), $width );
                }
            }
            $row->children[] = $column;
        }
        return $row;
    }

    private static function layout( array $op ) {
        $columns = $op['columns'] ?? null;
        $count   = is_int( $columns ) || ( is_string( $columns ) && ctype_digit( $columns ) ) ? (int) $columns : 0;
        if ( null !== $columns && ! isset( self::EQUAL[ $count ] ) ) {
            return sprintf( '`columns` must be a whole number from 1 to %d.', count( self::EQUAL ) );
        }
        if ( ! isset( $op['structure'] ) ) {
            $count = null === $columns ? 1 : $count;
            return array(
                'name'    => 'equal-columns_' . $count,
                'columns' => array_fill( 0, $count, self::EQUAL[ $count ] ),
            );
        }
        $structure = is_string( $op['structure'] ) ? str_replace( ' ', '', $op['structure'] ) : '';
        if ( ! isset( self::UNEVEN[ $structure ] ) ) {
            return sprintf( '`structure` must be one of Divi\'s uneven column layouts: %s. For equal widths give `columns` instead.', implode( '; ', array_keys( self::UNEVEN ) ) );
        }
        $widths = self::UNEVEN[ $structure ];
        $name   = array_shift( $widths );
        if ( null !== $columns && count( $widths ) !== $count ) {
            return sprintf( '`columns` is %d but `structure` "%s" has %d; give one of them.', $count, $structure, count( $widths ) );
        }
        return array(
            'name'    => $name,
            'columns' => $widths,
        );
    }

    private static function at_breakpoints( array $values ): array {
        return array_filter(
            array(
                'desktop'    => $values[0],
                'tabletWide' => $values[1],
                'tablet'     => $values[1],
                'phoneWide'  => $values[2],
                'phone'      => $values[2],
            )
        );
    }

    private static function block( string $name, string $version ): Divi5_Block {
        return Divi5_Block::make( $name, (object) array( 'builderVersion' => $version ), false );
    }
}
