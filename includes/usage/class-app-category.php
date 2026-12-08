<?php

namespace Easy_MCP_AI\Usage;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class App_Category {

    const UNKNOWN = 'unknown';

    const CATEGORIES = array( 'claude_hosted', 'claude_code', 'chatgpt', 'codex', 'cursor', 'vscode_copilot', 'ide_agents', 'chat_apps_other', 'automation', self::UNKNOWN );

    const SIGNALS = array( 'metadata_url', 'client_name', 'client_info', 'user_agent' );

    const MAX_SIGNAL = 300;

    const PHRASES = array(
        'claude_code'     => array( 'claude code', 'claudecode' ),
        'codex'           => array( 'codex' ),
        'chatgpt'         => array( 'chatgpt', 'openai' ),
        'claude_hosted'   => array( 'claude', 'anthropic' ),
        'cursor'          => array( 'cursor' ),
        'vscode_copilot'  => array( 'visual studio code', 'vscode', 'vs code', 'copilot' ),
        'ide_agents'      => array( 'windsurf', 'cline', 'roo code', 'zed', 'jetbrains', 'kiro', 'gemini cli', 'antigravity', 'opencode', 'goose', 'kilo code', 'augment', 'trae' ),
        'chat_apps_other' => array( 'librechat', 'open webui', 'lobechat', 'lobehub', 'cherry studio', 'msty', 'perplexity', 'mistral', 'le chat', 'gemini', 'poe' ),
        'automation'      => array( 'n8n', 'zapier', 'make', 'pipedream', 'activepieces', 'langchain', 'postman', 'curl', 'python' ),
    );

    public static function of( array $signals ): string {
        foreach ( self::SIGNALS as $signal ) {
            if ( ! isset( $signals[ $signal ] ) || ! is_string( $signals[ $signal ] ) ) {
                continue;
            }
            $category = self::of_text( $signals[ $signal ] );
            if ( self::UNKNOWN !== $category ) {
                return $category;
            }
        }
        return self::UNKNOWN;
    }

    private static function of_text( string $text ): string {
        $words = ' ' . trim( (string) preg_replace( '/[^a-z0-9]+/', ' ', \Easy_MCP_AI\Ascii::lower( substr( $text, 0, self::MAX_SIGNAL ) ) ) ) . ' ';
        foreach ( self::PHRASES as $category => $phrases ) {
            foreach ( $phrases as $phrase ) {
                if ( false !== strpos( $words, ' ' . $phrase . ' ' ) ) {
                    return $category;
                }
            }
        }
        return self::UNKNOWN;
    }
}
