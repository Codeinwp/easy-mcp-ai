<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'shell' => array(
        'command' => 'shell',
        'fields' => null,
        'longdesc' => '`wp shell` allows you to evaluate PHP statements and expressions
interactively, from within a WordPress environment. Type a bit of code,
hit enter, and see the code execute right before you. Because WordPress
is loaded, you have access to all the functions, classes and globals
that you can use within a WordPress plugin, for example.

The `restart` command reloads the shell by spawning a new PHP process,
allowing modified code to be fully reloaded. Note that this requires
the `pcntl_exec()` function. If not available, the shell restarts
in-process, which resets variables but doesn\'t reload PHP files.

## OPTIONS

[--basic]
: Force the use of WP-CLI\'s built-in PHP REPL, even if the Boris or
PsySH PHP REPLs are available.

[--watch=<path>]
: Watch a file or directory for changes and automatically restart the shell.
Only works with the built-in REPL (--basic).

[--hook=<hook>]
: Ensure that a specific WordPress action hook has fired before starting the shell.
This validates that the preconditions associated with that hook are met.
Only hooks that have already been triggered can be used (e.g., init, plugins_loaded, wp_loaded).
---
default: \'\'
---

## EXAMPLES

    # Call get_bloginfo() to get the name of the site.
    $ wp shell
    wp> get_bloginfo( \'name\' );
    => string(6) "WP-CLI"

    # Restart the shell to reload code changes.
    $ wp shell
    wp> restart
    Restarting shell in new process...
    wp>

    # Watch a directory for changes and auto-restart.
    $ wp shell --watch=wp-content/plugins/my-plugin
    wp> // Make changes to files in the plugin directory
    Detected changes in wp-content/plugins/my-plugin, restarting shell...
    wp>

    # Start a shell, ensuring the \'init\' hook has already fired.
    $ wp shell --hook=init

    # Start a shell in quiet mode, suppressing return value output.
    $ wp shell --quiet
    wp> $a = "hello";
    wp>',
        'name' => 'shell',
        'params' => array(
            array(
                'name' => 'basic',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'desc' => 'Watch a file or directory for changes and automatically restart the shell.',
                'name' => 'watch',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'default' => '',
                'desc' => 'Ensure that a specific WordPress action hook has fired before starting the shell.',
                'name' => 'hook',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Opens an interactive PHP console for running and testing PHP code.',
        'synopsis' => '[--basic] [--watch=<path>] [--hook=<hook>]',
    ),
);
