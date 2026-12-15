<?php

namespace Easy_MCP_AI\Admin\Rest;

use Easy_MCP_AI\Config;
use Easy_MCP_AI\Provider_IPs\Ranges;
use Easy_MCP_AI\Provider_IPs\Sync;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Provider_Ips_Controller extends Admin_Rest_Controller {

    public function register_routes() {
        $this->register_route( '/provider-ips', \WP_REST_Server::READABLE, array( $this, 'status' ) );
        $this->register_route( '/provider-ips/refresh', \WP_REST_Server::CREATABLE, array( $this, 'refresh' ) );
    }

    public function status( $request ) {
        return $this->ok( self::payload() );
    }

    public function refresh( $request ) {
        $result = Sync::refresh();
        return $this->ok( self::payload() + array( 'result' => $result ) );
    }

    private static function payload(): array {
        $list      = Ranges::current();
        $providers = array();
        foreach ( Ranges::PROVIDERS as $id => $label ) {
            $providers[] = array(
                'id'     => $id,
                'label'  => $label,
                'ranges' => isset( $list['providers'][ $id ] ) ? count( $list['providers'][ $id ] ) : 0,
            );
        }
        $off   = Sync::switched_off_by();
        $state = Sync::state();
        return array(
            'listUrl'    => Sync::list_url(),
            'source'     => $list['source'],
            'created'    => $list['created'],
            'providers'  => $providers,
            'sync'       => array(
                'switchedOffBy' => $off,
                'name'          => '' === $off ? '' : ( in_array( $off, array( 'constant', 'environment' ), true ) ? Config::deployed_constant( 'provider_ips_sync' ) : Sync::FILTER ),
            ),
            'lastCheck'  => isset( $state['last_check'] ) ? $state['last_check'] : null,
            'lastResult' => isset( $state['last_result'] ) ? $state['last_result'] : null,
        );
    }
}
