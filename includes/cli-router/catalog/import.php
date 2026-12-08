<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'import' => array(
        'command' => 'import',
        'fields' => null,
        'longdesc' => 'Provides a command line interface to the WordPress Importer plugin, for
performing data migrations.

Use `define( \'IMPORT_DEBUG\', true );` for more verbosity during importing.

## OPTIONS

<file>...
: Path to one or more valid WXR files for importing. Directories are also accepted.
A URL to a WXR file is also accepted. Use \'-\' to import from STDIN.

--authors=<authors>
: How the author mapping should be handled. Options are \'create\', \'mapping.csv\', or \'skip\'. The first will create any non-existent users from the WXR file. The second will read author mapping associations from a CSV, or create a CSV for editing if the file path doesn\'t exist. The CSV requires two columns, and a header row like "old_user_login,new_user_login". The last option will skip any author mapping.

[--skip=<data-type>]
: Skip importing specific data. Supported options are: \'attachment\' and \'image_resize\' (skip time-consuming thumbnail generation).

[--rewrite_urls]
: Change all imported URLs that currently link to the previous site so that they now link to this site
Requires WordPress Importer version 0.9.1 or newer.

[--importer=<importer>]
: Use a custom importer class instead of the default WP_Import. The class must exist and be a subclass of WP_Import.

[--source-dir=<dir>]
: A local directory to search for attachment files before downloading them from their original URLs. When specified, the importer matches attachment filenames (by basename only) against files in this directory, and uses any local match instead of fetching the file over the network. Useful when attachment files are already available locally, e.g. from a previous site\'s uploads directory.

## EXAMPLES

    # Import content from a WXR file
    $ wp import example.wordpress.2016-06-21.xml --authors=create
    Starting the import process...
    Processing post #1 ("Hello world!") (post_type: post)
    -- 1 of 1
    -- Tue, 21 Jun 2016 05:31:12 +0000
    -- Imported post as post_id #1
    Success: Finished importing from \'example.wordpress.2016-06-21.xml\' file.

    # Import content from a WXR file via HTTP
    $ wp import https://raw.githubusercontent.com/WordPress/theme-test-data/refs/heads/master/theme-preview.xml --authors=skip
    Starting the import process...
    Downloading \'https://raw.githubusercontent.com/WordPress/theme-test-data/refs/heads/master/theme-preview.xml\'...
    Success: Finished importing from \'https://raw.githubusercontent.com/WordPress/theme-test-data/refs/heads/master/theme-preview.xml\' file.

    # Import content from STDIN
    $ wp export --stdout | wp import - --authors=skip
    Starting the import process...
    Success: Finished importing from \'STDIN\' file.

    # Import using locally available attachment files to avoid re-downloading
    $ wp import export.xml --authors=skip --source-dir=/path/to/uploads
    Starting the import process...
    -- Using local file for \'https://example.com/wp-content/uploads/2024/01/image.jpg\'.
    Success: Finished importing from \'export.xml\' file.',
        'name' => 'import',
        'params' => array(
            array(
                'name' => 'file',
                'optional' => false,
                'repeating' => true,
                'type' => 'positional',
            ),
            array(
                'desc' => 'How the author mapping should be handled. Options are \'create\', \'mapping.csv\', or \'skip\'. The first will create any non-existent users from the WXR file. The second will read author mapping associations from a CSV, or create a CSV for editing if the file path doesn\'t exist. The CSV requires two columns, and a header row like "old_user_login,new_user_login". The last option will skip any author mapping.',
                'name' => 'authors',
                'optional' => false,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Skip importing specific data. Supported options are: \'attachment\' and \'image_resize\' (skip time-consuming thumbnail generation).',
                'name' => 'skip',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'rewrite_urls',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'desc' => 'Use a custom importer class instead of the default WP_Import. The class must exist and be a subclass of WP_Import.',
                'name' => 'importer',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'A local directory to search for attachment files before downloading them from their original URLs. When specified, the importer matches attachment filenames (by basename only) against files in this directory, and uses any local match instead of fetching the file over the network. Useful when attachment files are already available locally, e.g. from a previous site\'s uploads directory.',
                'name' => 'source-dir',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Imports content from a given WXR file.',
        'synopsis' => '<file>... --authors=<authors> [--skip=<data-type>] [--rewrite_urls] [--importer=<importer>] [--source-dir=<dir>]',
    ),
);
