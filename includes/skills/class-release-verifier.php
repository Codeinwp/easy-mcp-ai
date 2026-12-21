<?php

namespace Easy_MCP_AI\Skills;

use Easy_MCP_AI\Config;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Release_Verifier {

    public static function verify( $release_bytes, $signature_file, array $roots, int $now, ?int $min_serial = null, ?int $min_revocations_issued = null, ?int $min_pq_revocations_issued = null ): array {
        $digest = self::signed_digest( $release_bytes, $signature_file );
        if ( ! $digest['ok'] ) {
            return $digest;
        }
        $file   = $signature_file;
        $sha256 = $digest['sha256'];

        $release = json_decode( $release_bytes, true );
        if ( ! is_array( $release ) || ! isset( $release['format'] ) || Skill_Trust::FORMAT !== $release['format']
            || ! isset( $release['skills'] ) || ! is_array( $release['skills'] ) ) {
            return self::refuse( 'malformed' );
        }
        if ( ! isset( $release['serial'], $file['serial'] ) || ! is_int( $release['serial'] ) || $release['serial'] !== $file['serial'] ) {
            return self::refuse( 'serial_mismatch' );
        }
        if ( null !== $min_serial && $release['serial'] < $min_serial ) {
            return self::refuse( 'rollback' );
        }
        foreach ( $release['skills'] as $skill ) {
            if ( ! is_array( $skill ) || ! isset( $skill['files'] ) || ! is_array( $skill['files'] ) ) {
                return self::refuse( 'malformed' );
            }
            foreach ( $skill['files'] as $f ) {
                if ( ! is_array( $f ) || ! isset( $f['text'], $f['digest'], $f['size'] ) || ! is_string( $f['text'] ) ) {
                    return self::refuse( 'malformed' );
                }
                if ( 'sha256:' . hash( 'sha256', $f['text'] ) !== $f['digest'] || strlen( $f['text'] ) !== $f['size'] ) {
                    return self::refuse( 'file_digest_mismatch' );
                }
            }
        }

        $signed = self::signer( $file, Skill_Trust::release_envelope( $release['serial'], $sha256 ), $roots, $now, $min_revocations_issued );
        if ( ! $signed['ok'] ) {
            return $signed;
        }
        $post_quantum = null;
        if ( self::needs_second_chain( $roots ) ) {
            $second = Post_Quantum_Chain::signer( $file, Post_Quantum_Chain::release_envelope( $release['serial'], $sha256 ), $roots, $now, $min_pq_revocations_issued );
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
            'release'            => $release,
            'revocations_issued' => $signed['revocations_issued'],
            'revoked'            => $signed['revoked'],
            'post_quantum'       => $post_quantum,
        );
    }

    public static function needs_second_chain( array $roots ): bool {
        if ( true === Config::get( 'require_post_quantum' ) ) {
            return true;
        }
        return in_array( Skill_Trust::POST_QUANTUM_ALG, array_column( $roots, 'alg' ), true ) && Post_Quantum_Chain::supported();
    }

    public static function signed_digest( $bytes, $signature_file ): array {
        $file = $signature_file;
        if ( ! is_array( $file ) || ! isset( $file['format'] ) || Skill_Trust::FORMAT !== $file['format']
            || ! isset( $file['signatures'] ) || ! is_array( $file['signatures'] )
            || ! isset( $file['sha256'] ) || ! is_string( $file['sha256'] ) || ! is_string( $bytes ) ) {
            return self::refuse( 'malformed' );
        }
        $sha256 = hash( 'sha256', $bytes );
        if ( ! hash_equals( $sha256, $file['sha256'] ) ) {
            return self::refuse( 'digest_mismatch' );
        }
        return array(
            'ok'     => true,
            'sha256' => $sha256,
        );
    }

    public static function signer( array $file, string $envelope, array $roots, int $now, ?int $min_revocations_issued ): array {
        $rev      = isset( $file['revocations'] ) ? $file['revocations'] : null;
        $revoked  = ( is_array( $rev ) && isset( $rev['revoked'] ) && is_array( $rev['revoked'] ) ) ? self::revoked_keys( $rev['revoked'] ) : null;
        $rev_root = ( null !== $revoked && isset( $rev['root'] ) ) ? Skill_Trust::root( $roots, 'Ed25519', $rev['root'] ) : null;
        if ( null === $rev_root || ! isset( $rev['issued'], $rev['sig'] ) || ! is_int( $rev['issued'] ) || ! is_string( $rev['sig'] )
            || ! self::ed25519_verify( $rev_root['public_key'], Skill_Trust::revocation_statement( $rev ), $rev['sig'] ) ) {
            return self::refuse( 'bad_revocations' );
        }
        if ( null !== $min_revocations_issued && $rev['issued'] < $min_revocations_issued ) {
            return self::refuse( 'revocations_rollback' );
        }

        $reasons = array();
        foreach ( $file['signatures'] as $entry ) {
            $d = ( is_array( $entry ) && isset( $entry['delegation'] ) && is_array( $entry['delegation'] ) ) ? $entry['delegation'] : null;
            if ( null !== $d && isset( $d['public_key'] ) && is_string( $d['public_key'] ) && isset( $revoked[ $d['public_key'] ] ) ) {
                $reasons[] = 'key_revoked';
                continue;
            }
            $root = ( null !== $d && isset( $d['root'] ) ) ? Skill_Trust::root( $roots, 'Ed25519', $d['root'] ) : null;
            if ( null === $root ) {
                $reasons[] = 'unknown_root';
                continue;
            }
            if ( ! isset( $entry['keyid'], $d['keyid'], $d['sig'], $d['public_key'], $d['not_before'], $d['not_after'] )
                || $entry['keyid'] !== $d['keyid'] || ! is_string( $d['sig'] )
                || ! self::ed25519_verify( $root['public_key'], Skill_Trust::delegation_statement( $d ), $d['sig'] ) ) {
                $reasons[] = 'bad_delegation';
                continue;
            }
            if ( $now < $d['not_before'] ) {
                $reasons[] = 'delegation_not_yet_valid';
                continue;
            }
            if ( $now > $d['not_after'] ) {
                $reasons[] = 'delegation_expired';
                continue;
            }
            if ( ! isset( $entry['sig'] ) || ! is_string( $entry['sig'] ) || ! self::ed25519_verify( $d['public_key'], $envelope, $entry['sig'] ) ) {
                $reasons[] = 'bad_signature';
                continue;
            }
            return array(
                'ok'                 => true,
                'keyid'              => (string) $entry['keyid'],
                'public_key'         => $d['public_key'],
                'revocations_issued' => $rev['issued'],
                'revoked'            => array_keys( $revoked ),
            );
        }
        return array(
            'ok'      => false,
            'reasons' => $reasons ? $reasons : array( 'bad_signature' ),
        );
    }

    private static function revoked_keys( array $entries ): ?array {
        $keys = array();
        foreach ( $entries as $entry ) {
            $key = $entry['public_key'] ?? null;
            if ( ! is_string( $key ) || 1 !== preg_match( '/\A[A-Za-z0-9+\/]{43}=\z/', $key ) ) {
                return null;
            }
            $keys[ $key ] = true;
        }
        return $keys;
    }

    private static function ed25519_verify( $public_key_b64, string $message, $signature_b64 ): bool {
        if ( ! is_string( $public_key_b64 ) || ! is_string( $signature_b64 ) ) {
            return false;
        }
        $public_key = base64_decode( $public_key_b64, true );
        $signature  = base64_decode( $signature_b64, true );
        if ( false === $public_key || false === $signature || 32 !== strlen( $public_key ) || 64 !== strlen( $signature ) ) {
            return false;
        }
        try {
            return sodium_crypto_sign_verify_detached( $signature, $message, $public_key );
        } catch ( \Throwable $e ) {
            return false;
        }
    }

    private static function refuse( string $reason ): array {
        return array(
            'ok'      => false,
            'reasons' => array( $reason ),
        );
    }
}
