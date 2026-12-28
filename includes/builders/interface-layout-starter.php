<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

interface Layout_Starter {

    const START_STATUSES = array( 'draft', 'auto-draft', 'pending' );

    public function start_refusal( object $post ): ?string;

    public function start_version( object $post ): string;

    public function seed_nodes( object $post ): array;

    public function start_note(): string;

    public function start( object $post, array $ops, bool $dry_run, ?callable $fence = null ): array;
}
