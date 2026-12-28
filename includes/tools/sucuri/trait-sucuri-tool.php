<?php

namespace Easy_MCP_AI\Tools\Sucuri;

use Easy_MCP_AI\Tools\Security_Log_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Sucuri_Tool {

    use Security_Log_Tool;

    public function get_category() {
        return 'sucuri';
    }

    public function get_required_capability() {
        return is_multisite() ? 'manage_network_options' : 'manage_options';
    }

    protected static function require_sucuri(): void {
        if ( ! class_exists( '\\SucuriScan' ) || ! defined( 'SUCURISCAN_VERSION' ) ) {
            throw new \RuntimeException( 'Sucuri Security is not active on this site. Install and activate the Sucuri Security plugin.' );
        }
        $methods = array(
            array( 'SucuriScan', 'dataStorePath' ),
            array( 'SucuriScanOption', 'getAllOptions' ),
            array( 'SucuriScanOption', 'getDefaultOptionNames' ),
            array( 'SucuriScanEvent', 'redactSensitiveData' ),
            array( 'SucuriScanPermissions', 'canManagePlugin' ),
        );
        foreach ( $methods as list( $class, $method ) ) {
            if ( ! method_exists( '\\' . $class, $method ) ) {
                throw new \RuntimeException( sprintf( 'This Sucuri Security version (%1$s) has no %2$s::%3$s(), which this tool reads. It was measured on Sucuri Security 2.8.2.', (string) constant( 'SUCURISCAN_VERSION' ), $class, $method ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        if ( is_multisite() && ! is_super_admin() ) {
            throw new \RuntimeException( 'The sites of this network share one Sucuri log, so only a super admin may read it.' );
        }
        if ( ! \SucuriScanPermissions::canManagePlugin() ) {
            throw new \RuntimeException( 'Sucuri Security shows this only to administrators, and this account is not one.' );
        }
    }
}
