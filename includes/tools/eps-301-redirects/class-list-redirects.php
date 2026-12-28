<?php

namespace Easy_MCP_AI\Tools\Eps_301_Redirects;

use Easy_MCP_AI\Ascii;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Redirects extends Base_Tool {

    use Redirect_Arguments;

    const PER_PAGE = 20;

    public function get_name() {
        return 'wp_301_list_redirects';
    }

    public function get_description() {
        return 'Lists the redirects of the 301 Redirects plugin, newest first. Optional: `search` (part of a source or target), `enabled` (true or false), `per_page` (1-200, default 20), `page`. Returns { redirects: [{ id, source, source_url, target (where visitors are sent; null when the target post no longer exists), target_post_id (set when the target is a post of this site), code (null while switched off), enabled, hits }], total, page, per_page, total_pages }. When two redirects have the same source, the one with the higher ID runs.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'search'   => array(
                    'type'        => 'string',
                    'description' => 'Only redirects whose source or target contains this text, in any letter case.',
                ),
                'enabled'  => array(
                    'type'        => 'boolean',
                    'description' => 'true: only redirects that are switched on. false: only those switched off.',
                ),
            ) + self::paging_properties( 'Redirects', self::PER_PAGE ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        Redirect_Rules::require_plugin();
        $rules = Redirect_Rules::all();
        if ( isset( $arguments['enabled'] ) ) {
            $enabled = self::boolean_arg( $arguments, 'enabled', true, '' );
            $rules   = array_filter(
                $rules,
                static function ( array $rule ) use ( $enabled ): bool {
                    return $enabled === ( Redirect_Rules::OFF !== $rule['status'] );
                }
            );
        }
        $search = isset( $arguments['search'] ) ? trim( (string) $arguments['search'] ) : '';
        $found = '' === $search ? array_values( $rules ) : array_values( array_filter( array_map( array( Redirect_Rules::class, 'redirect' ), $rules ), self::matcher( $search ) ) );
        list( $shown, $paging ) = self::page_of( $found, $arguments, self::PER_PAGE );
        return array(
            'redirects' => '' === $search ? array_map( array( Redirect_Rules::class, 'redirect' ), $shown ) : $shown,
        ) + $paging;
    }

    private static function matcher( string $search ): callable {
        $needles = array_unique( array( Ascii::lower( $search ), Ascii::lower( urldecode( $search ) ) ) );
        return static function ( array $redirect ) use ( $needles ): bool {
            $text = $redirect['source_url'] . "\n" . $redirect['target'];
            $text = Ascii::lower( $text . "\n" . urldecode( $text ) );
            foreach ( $needles as $needle ) {
                if ( false !== strpos( $text, $needle ) ) {
                    return true;
                }
            }
            return false;
        };
    }
}
