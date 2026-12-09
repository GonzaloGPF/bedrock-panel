<?php

namespace App\Enums;

/**
 * What an operation does to the server
 */
enum ServerOperationTypes: string
{
    /** Copies the world the server plays to a compressed file, while it plays */
    case BACKUP = 'backup';

    /** Installs the latest release of the server, keeping its settings and its worlds */
    case UPGRADE = 'upgrade';
}
