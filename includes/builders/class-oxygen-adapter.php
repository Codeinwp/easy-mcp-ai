<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Oxygen_Adapter extends Breakdance_Adapter {

    const DATA_KEY = '_oxygen_data';

    const TESTED_VERSIONS = array( '6.2.3' );

    const ABILITY_NAMESPACE = 'oxygen';

    public function id(): string {
        return 'oxygen';
    }

    public function label(): string {
        return 'Oxygen';
    }

    protected function access_message(): string {
        return 'Oxygen does not let this account edit this item: its builder access (Oxygen › Settings › User Access) gives this role no access, or the item is an Oxygen template, header, footer, component or popup, which only Full Interface users may edit.';
    }

    protected function abilities_requirement(): string {
        return 'Oxygen 6';
    }
}
