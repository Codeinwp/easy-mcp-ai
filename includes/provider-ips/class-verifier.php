<?php

namespace Easy_MCP_AI\Provider_IPs;

use Easy_MCP_AI\Skills\Post_Quantum_Chain;
use Easy_MCP_AI\Skills\Release_Verifier;
use Easy_MCP_AI\Skills\Skill_Trust;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Verifier {

    public static function envelope( int $serial, string $sha256 ): string {
        return 'easymcp-provider-ips:v' . Ranges::FORMAT . "\n"
            . 'serial:' . $serial . "\n"
            . 'sha256:' . $sha256 . "\n";
    }

    public static function post_quantum_envelope( int $serial, string $sha256 ): string {
        return "easymcp-provider-ips:v2\n"
            . 'alg:' . Skill_Trust::POST_QUANTUM_ALG . "\n"
            . 'serial:' . $serial . "\n"
            . 'sha256:' . $sha256 . "\n";
    }

    public static function verify( $list_bytes, $signature_file, array $roots, int $now, ?int $min_serial = null, ?int $min_revocations_issued = null, ?int $min_pq_revocations_issued = null ): array {
        $digest = Release_Verifier::signed_digest( $list_bytes, $signature_file );
        if ( ! $digest['ok'] ) {
            return $digest;
        }
        $list   = json_decode( $list_bytes, true );
        $parsed = Ranges::parse( $list );
        if ( null === $parsed ) {
            return self::refuse( 'malformed' );
        }
        if ( ! isset( $signature_file['serial'] ) || $parsed['serial'] !== $signature_file['serial'] ) {
            return self::refuse( 'serial_mismatch' );
        }
        if ( null !== $min_serial && $parsed['serial'] < $min_serial ) {
            return self::refuse( 'rollback' );
        }
        $signed = Release_Verifier::signer( $signature_file, self::envelope( $parsed['serial'], $digest['sha256'] ), $roots, $now, $min_revocations_issued );
        if ( ! $signed['ok'] ) {
            return $signed;
        }
        $post_quantum = null;
        if ( Release_Verifier::needs_second_chain( $roots ) ) {
            $second = Post_Quantum_Chain::signer( $signature_file, self::post_quantum_envelope( $parsed['serial'], $digest['sha256'] ), $roots, $now, $min_pq_revocations_issued );
            if ( ! $second['ok'] ) {
                return $second;
            }
            unset( $second['ok'] );
            $post_quantum = $second;
        }
        return array(
            'ok'                 => true,
            'keyid'              => $signed['keyid'],
            'public_key'         => $signed['public_key'],
            'list'               => $list,
            'revocations_issued' => $signed['revocations_issued'],
            'revoked'            => $signed['revoked'],
            'post_quantum'       => $post_quantum,
        );
    }

    private static function refuse( string $reason ): array {
        return array(
            'ok'      => false,
            'reasons' => array( $reason ),
        );
    }
}
