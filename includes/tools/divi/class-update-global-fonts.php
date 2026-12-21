<?php
namespace Easy_MCP_AI\Tools\Divi;

use Easy_MCP_AI\Builders\Divi5_Design_Data;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Global_Fonts extends Base_Tool {

    const ROUTE = '/global-data/global-fonts';

    const ARGUMENTS = array(
        'heading' => 'heading_font',
        'body'    => 'body_font',
    );

    public function get_name() {
        return 'wp_divi_update_global_fonts';
    }

    public function get_description() {
        return 'Changes Divi 5\'s global heading and body fonts, as Divi\'s font manager does: every text that uses them changes. Optional, at least one: `heading`, `body`, each a font name Divi offers (e.g. "Open Sans", "Roboto"). Divi clears its cached CSS afterwards. Returns { updated, before: { heading, body }, after: { heading, body } }. Requires the Divi theme, version 5.';
    }

    public function get_category() {
        return 'divi';
    }

    public function get_required_capability() {
        return Divi5_Global_Data::DESIGN_CAPABILITY;
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'heading' => array(
                    'type'        => 'string',
                    'description' => 'The heading font\'s name.',
                ),
                'body'    => array(
                    'type'        => 'string',
                    'description' => 'The body font\'s name.',
                ),
            ),
            'required'   => array(),
        );
    }

    public function describe( array $arguments ) {
        return sprintf( 'Change Divi global fonts: %s', implode( ', ', array_keys( array_intersect_key( $arguments, self::ARGUMENTS ) ) ) );
    }

    public function execute( array $arguments ) {
        $refusal = Divi5_Global_Data::unavailable();
        if ( null !== $refusal ) {
            throw new \RuntimeException( $refusal ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $sent = array_intersect_key( $arguments, self::ARGUMENTS );
        if ( array() === $sent ) {
            throw new \InvalidArgumentException( 'Send `heading`, `body` or both: the font names to use.' );
        }
        $params = array();
        foreach ( $sent as $name => $font ) {
            $refusal = Divi5_Global_Data::text_refusal( $name, $font );
            if ( null !== $refusal ) {
                throw new \InvalidArgumentException( 'Nothing was changed: ' . $refusal . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $params[ self::ARGUMENTS[ $name ] ] = $font;
        }
        $expected = array_map( array( self::class, 'as_divi_reads' ), $sent );
        return Divi5_Global_Data::locked(
            function ( callable $still_held ) use ( $params, $expected ) {
                return $this->save( $params, $expected, $still_held );
            },
            true
        );
    }

    private function save( array $params, array $expected, callable $still_held ): array {
        $before = Get_Design_Data::fonts();
        if ( Divi5_Global_Data::same_fields( $before, $expected ) ) {
            return array(
                'updated' => false,
                'before'  => $before,
                'after'   => $before,
            );
        }
        $request = self::build_rest_request( 'POST', '/divi/v1/global-data/global-fonts', $params );
        $request->set_header( 'X-ET-Nonce', Divi5_Global_Data::nonce( self::ROUTE ) );
        Divi5_Global_Data::refuse_unless_held( $still_held );
        $this->dispatch_rest_request( $request );
        $after = Get_Design_Data::fonts();
        if ( ! Divi5_Global_Data::same_fields( $after, $expected ) ) {
            throw new \RuntimeException( 'Divi did not store the fonts as sent; read them again' . Divi5_Global_Data::lister() . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'updated' => true,
            'before'  => $before,
            'after'   => $after,
        );
    }

    private static function as_divi_reads( string $font ): string {
        $resolve = array( Divi5_Design_Data::DATA_CLASS, 'resolve_customizer_font' );
        return is_callable( $resolve ) ? (string) call_user_func( $resolve, $font ) : $font;
    }
}
