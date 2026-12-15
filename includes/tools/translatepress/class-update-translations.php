<?php

namespace Easy_MCP_AI\Tools\TranslatePress;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;
use Easy_MCP_AI\TranslatePress\TranslatePress_Store;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Translations extends Base_Tool {

    public function get_name() {
        return 'wp_translatepress_update_translations';
    }

    public function get_description() {
        $lists = Post_Type_Tool_Hint::may_describe( 'wp_translatepress_list_strings' );
        return 'Saves translations of TranslatePress strings in one language, as TranslatePress\'s translation editor does: the translation is marked reviewed (an empty one untranslated) and shows on the site at once. Required: `type` (content or interface' . ( $lists ? ', as wp_translatepress_list_strings was called' : '' ) . '), `language_code` (a translation language) and `translations`: a list of at most 50 { original_id, translation, plurals } with `original_id`' . ( $lists ? ' as wp_translatepress_list_strings returned it' : ' as TranslatePress numbers the string' ) . ', and `plurals` the other plural forms in order, for an interface string with a plural original. Every entry is checked first and nothing is written if one is refused: an original TranslatePress does not hold, text TranslatePress would store differently (scripts, %xx sequences, HTML wp_kses_post() removes), or an interface translation whose printf placeholders go past the original\'s or format a value as another kind. A translation sent as already stored is left unchanged (TranslatePress\'s editor saves only edited strings). Returns { language_code, type, updated, unchanged, changed, translations }, each translation with what is stored now and its `previous` translation and status; changed is false when every translation was already so.';
    }

    public function get_category() {
        return 'translatepress';
    }

    public function get_required_capability() {
        return TranslatePress_Store::capability();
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

    public function records_database_writes(): bool {
        return true;
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'type'          => array(
                    'type'        => 'string',
                    'enum'        => TranslatePress_Store::TYPES,
                    'description' => 'content (text of pages and posts) or interface (theme and plugin strings).',
                ),
                'language_code' => array(
                    'type'        => 'string',
                    'description' => 'The translation language, e.g. de_DE.',
                ),
                'translations'  => array(
                    'type'        => 'array',
                    'description' => 'The strings to translate, each { original_id, translation, plurals }; at most 50.',
                    'items'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'original_id' => array(
                                'type'        => 'integer',
                                'description' => Post_Type_Tool_Hint::may_describe( 'wp_translatepress_list_strings' ) ? 'The string, as wp_translatepress_list_strings returned it.' : 'The string, as TranslatePress numbers it.',
                            ),
                            'translation' => array(
                                'type'        => 'string',
                                'description' => 'The translation ("" to clear it).',
                            ),
                            'plurals'     => array(
                                'type'        => 'array',
                                'items'       => array( 'type' => 'string' ),
                                'description' => 'For an interface string with a plural original, the other forms in order.',
                            ),
                        ),
                        'required'   => array( 'original_id', 'translation' ),
                    ),
                ),
            ),
            'required'   => array( 'type', 'language_code', 'translations' ),
        );
    }

    public function precheck( array $arguments ): void {
        list( $type, $language ) = $this->checked( $arguments );
        TranslatePress_Store::plan( $type, $language, $arguments['translations'] );
    }

    public function execute( array $arguments ) {
        list( $type, $language ) = $this->checked( $arguments );
        return TranslatePress_Store::save( $type, $language, $arguments['translations'] );
    }

    private function checked( array $arguments ): array {
        $this->validate_required( $arguments, array( 'type', 'language_code', 'translations' ) );
        TranslatePress_Store::require_translatepress();
        TranslatePress_Store::require_tested_version();
        return array( TranslatePress_Store::require_type( $arguments['type'] ), TranslatePress_Store::require_language( $arguments['language_code'] ) );
    }
}
