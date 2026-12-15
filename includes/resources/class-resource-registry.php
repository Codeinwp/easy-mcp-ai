<?php
namespace Easy_MCP_AI\Resources;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Resource_Registry {

    private $resources = array();

    private $before_discovery = null;

    private $providers = array();

    private $provided = null;

    public function register( Base_Resource $resource ) {
        $this->resources[ $resource->get_uri() ] = $resource;
    }

    public function add_provider( callable $provider ): void {
        $this->providers[] = $provider;
        $this->provided    = null;
    }

    public function get_resource( $uri ) {
        $this->discover();
        if ( isset( $this->resources[ $uri ] ) ) {
            return $this->resources[ $uri ];
        }
        $provided = $this->provided();
        return isset( $provided[ $uri ] ) ? $provided[ $uri ] : null;
    }

    public function get_all_definitions( ?callable $include = null ): array {
        $this->discover();
        $definitions = array();
        foreach ( $this->resources as $resource ) {
            if ( null === $include || $include( $resource ) ) {
                $definitions[] = $resource->get_definition();
            }
        }
        foreach ( $this->provided() as $uri => $resource ) {
            if ( ! isset( $this->resources[ $uri ] ) && ( null === $include || $include( $resource ) ) ) {
                $definitions[] = $resource->get_definition();
            }
        }
        return $definitions;
    }

    private function provided(): array {
        if ( null !== $this->provided ) {
            return $this->provided;
        }
        $this->provided = array();
        foreach ( $this->providers as $provider ) {
            try {
                foreach ( (array) call_user_func( $provider ) as $resource ) {
                    if ( $resource instanceof Base_Resource ) {
                        $this->provided[ $resource->get_uri() ] = $resource;
                    }
                }
            } catch ( \Throwable $e ) {
                continue;
            }
        }
        return $this->provided;
    }

    public function auto_discover() {
        if ( null === $this->before_discovery ) {
            $this->before_discovery = $this->resources;
            $this->resources        = array();
        }
    }

    private function discover(): void {
        if ( null === $this->before_discovery ) {
            return;
        }
        $after                  = $this->resources;
        $this->resources        = $this->before_discovery;
        $this->before_discovery = null;
        foreach ( self::BUILT_IN as $class ) {
            if ( class_exists( $class ) ) {
                $this->register( new $class() );
            }
        }
        foreach ( $after as $resource ) {
            $this->register( $resource );
        }
    }

    private const BUILT_IN = array(
        'Easy_MCP_AI\\Resources\\Site_Info_Resource',
        'Easy_MCP_AI\\Resources\\Recent_Posts_Resource',
        'Easy_MCP_AI\\Resources\\Site_Stats_Resource',
        'Easy_MCP_AI\\Resources\\Reading_Settings_Resource',
        'Easy_MCP_AI\\Resources\\Discussion_Settings_Resource',
        'Easy_MCP_AI\\Resources\\Active_Plugins_Resource',
        'Easy_MCP_AI\\Resources\\Post_Types_Resource',
        'Easy_MCP_AI\\Resources\\Taxonomies_Resource',
        'Easy_MCP_AI\\Resources\\Authors_Resource',
        'Easy_MCP_AI\\Resources\\Theme_Templates_Resource',
        'Easy_MCP_AI\\Resources\\Menus_Resource',
        'Easy_MCP_AI\\Resources\\Draft_Posts_Resource',
        'Easy_MCP_AI\\Resources\\Scheduled_Posts_Resource',
        'Easy_MCP_AI\\Resources\\Recent_Media_Resource',
        'Easy_MCP_AI\\Resources\\Approval_Card_Resource',
    );
}
