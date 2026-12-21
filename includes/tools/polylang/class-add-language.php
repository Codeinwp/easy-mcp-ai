<?php
namespace Easy_MCP_AI\Tools\Polylang;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Add_Language extends Base_Tool {

    use Polylang_Setup;
    use Language_Fields;

    public function get_name() {
        return 'wp_polylang_add_language';
    }

    public function get_description() {
        return 'Adds a language to Polylang. Required: `locale` (e.g. de_DE); Polylang fills the name, code, direction and flag of a locale it knows, and `name`, `code`, `rtl`, `flag_code` and `order` override them. The first language becomes the default. Polylang also adds a default category in the new language unless `no_default_category` is true. Content saved before the first language has none: `without_language` counts it' . ( Post_Type_Tool_Hint::may_describe( 'wp_polylang_set_missing_languages' ) ? ', and wp_polylang_set_missing_languages gives it one' : '' ) . '. Returns { language, default_language, without_language: { posts, terms } }.';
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
            'properties' => self::language_properties() + array(
                'no_default_category' => array(
                    'type'        => 'boolean',
                    'description' => 'true: Polylang adds no default category in this language. Default false.',
                ),
            ),
            'required'   => array( 'locale' ),
        );
    }

    public function execute( array $arguments ) {
        $this->require_polylang();
        $this->validate_required( $arguments, array( 'locale' ) );
        $params = self::language_params( $arguments );
        if ( ! empty( $arguments['no_default_category'] ) ) {
            $params['no_default_cat'] = true;
        }
        $loaded   = self::polylang_options();
        $created  = $this->send_language( '/pll/v1/languages', $params );
        $saved    = self::save_polylang_options( $loaded );
        $language = self::language_row( is_array( $created ) ? $created : array() );
        $refusal  = self::save_refusal( $saved, '%2$s The language "%1$s" was added all the same.', $language['code'] );
        if ( null !== $refusal ) {
            throw $refusal;
        }
        $default  = null;
        foreach ( $this->polylang_languages() as $row ) {
            if ( $row['default'] ) {
                $default = $row['code'];
            }
            if ( $row['code'] === $language['code'] ) {
                $language = $row;
            }
        }
        return array(
            'language'         => $language,
            'default_language' => $default,
            'without_language' => Get_Settings::without_language(),
        );
    }
}
