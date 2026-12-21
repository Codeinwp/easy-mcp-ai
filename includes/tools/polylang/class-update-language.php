<?php
namespace Easy_MCP_AI\Tools\Polylang;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Language extends Base_Tool {

    use Polylang_Setup;
    use Language_Fields;

    public function get_name() {
        return 'wp_polylang_update_language';
    }

    public function get_description() {
        return 'Changes one of Polylang\'s languages; only the fields sent change. Required: `language` (its current code). Optional: `locale`, `name`, `code`, `rtl`, `flag_code`, `order`. A new `code` is rewritten in every translation group, widget and menu location, and becomes the `lang` every tool takes. Returns { language, changed }; changed is false when it already had every value sent.';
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
                'language' => array(
                    'type'        => 'string',
                    'description' => 'The current code of the language to change' . ( Post_Type_Tool_Hint::may_describe( 'wp_polylang_get_settings' ) ? ' (wp_polylang_get_settings lists them).' : '.' ),
                ),
            ) + self::language_properties(),
            'required'   => array( 'language' ),
        );
    }

    public function execute( array $arguments ) {
        $this->require_polylang();
        $this->validate_required( $arguments, array( 'language' ) );
        $params = self::language_params( $arguments );
        if ( array() === $params ) {
            throw new \InvalidArgumentException( 'Send at least one field to change: locale, name, code, rtl, flag_code or order. Nothing was changed.' );
        }
        $before = $this->polylang_language( (string) $arguments['language'], 'language' );
        $id     = $this->language_term_id( $before['code'] );
        $loaded = self::polylang_options();
        $this->send_language( '/pll/v1/languages/' . $id, $params );
        $refusal = self::save_refusal( self::save_polylang_options( $loaded ), '%2$s The language "%1$s" was changed all the same.', $before['code'] );
        if ( null !== $refusal ) {
            throw $refusal;
        }
        $after = $this->polylang_language( (string) ( $params['slug'] ?? $before['code'] ), 'code' );
        return array(
            'language' => $after,
            'changed'  => $after !== $before,
        );
    }
}
