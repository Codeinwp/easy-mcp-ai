<?php
namespace Easy_MCP_AI\Privileged\Files_Read;

use Easy_MCP_AI\Privileged\File_Folders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Refusal extends \RuntimeException {

    public static function for_path( string $path, string $folder ): self {
        $echoed = '' !== $path && strlen( $path ) <= 200 && ! preg_match( '/[^\x20-\x7e]/', $path );
        if ( '' !== $folder ) {
            return new self( sprintf( 'The path was not found or is not allowed in the listed folder "%1$s". Paths are relative to that folder, and only static files are read there.%2$s Static files are %3$s; dot-files, wp-config files, auth.json files and WordPress\'s own folders (wp-content, wp-admin, wp-includes) are never read.', $folder, $echoed ? ' Sent: "' . $path . '".' : '', implode( ', ', File_Folders::EXTENSIONS ) ) );
        }
        return new self( ( $echoed ? '"' . $path . '"' : 'The path' ) . ' was not found or is not allowed. Paths are relative to wp-content (for example "themes/twentytwentyfive/functions.php"); dot-files, uploads, mu-plugins, backup and cache folders, this plugin, wp-config files and auth.json files are never read, and only source and text files are.' );
    }
}
