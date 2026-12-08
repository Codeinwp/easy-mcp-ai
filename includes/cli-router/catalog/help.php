<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'help' => array(
        'command' => 'help',
        'fields' => null,
        'longdesc' => '## OPTIONS

[<command>...]
: Get help on a specific command.

[--full]
: Show the full help, including help for all subcommands.

## EXAMPLES

    # get help for `core` command
    wp help core

    # get help for `core download` subcommand
    wp help core download

    # get full help for `core`, including all subcommands
    wp help core --full',
        'name' => 'help',
        'params' => array(
            array(
                'name' => 'command',
                'optional' => true,
                'repeating' => true,
                'type' => 'positional',
            ),
            array(
                'name' => 'full',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
        ),
        'shortdesc' => 'Gets help on WP-CLI, or on a specific command.',
        'synopsis' => '[<command>...] [--full]',
    ),
);
