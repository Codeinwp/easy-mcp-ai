<?php

namespace Easy_MCP_AI\Tools\Eps_301_Redirects;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Redirect extends Base_Tool {

    use Redirect_Arguments;

    public function get_name() {
        return 'wp_301_create_redirect';
    }

    public function get_description() {
        return 'Creates a redirect in the 301 Redirects plugin: visitors who ask for `source` are sent to `target`. Optional: `code` (301 default, 302, 307), `enabled`. It matches one exact address, so create one redirect for each. Like its own screen, 301 Redirects stores a second redirect for an address that has one (the newest runs) and one that leads back to itself: the redirect is saved and `warnings` says so. Tell the user about every warning. A source that would redirect the home page, the sign-in page or the REST API is refused unless `allow_protected_source` is true. Returns { created: true, redirect: { id, source, source_url, target (where visitors are sent), target_post_id, code, enabled, hits }, warnings }, read back from the plugin. A page cache can keep serving the old page until it is cleared.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => self::write_properties( true ),
            'required'   => array( 'source', 'target' ),
        );
    }

    public function execute( array $arguments ) {
        Redirect_Rules::require_plugin();
        $this->validate_required( $arguments, array( 'source', 'target' ) );
        $enabled = self::boolean_arg( $arguments, 'enabled', true, 'Nothing was saved.' );
        if ( ! $enabled && isset( $arguments['code'] ) ) {
            throw new \InvalidArgumentException( '301 Redirects keeps no code for a redirect that is switched off. Leave out code, or leave out enabled: false. Nothing was saved.' );
        }
        $source = self::parse_source( $arguments['source'] );
        $fields = array( 'url_from' => $source ) + self::parse_target( $arguments['target'] ) + array(
            'status' => $enabled ? self::parse_code( $arguments['code'] ?? self::$codes[0] ) : Redirect_Rules::OFF,
        );
        if ( $enabled ) {
            self::refuse_protected( $source, 'This source', $arguments );
        }
        $rule = Redirect_Rules::save( $fields );
        return array(
            'created'  => true,
            'redirect' => Redirect_Rules::redirect( $rule ),
            'warnings' => Redirect_Rules::warnings( $rule ),
        );
    }
}
