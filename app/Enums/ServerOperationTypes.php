<?php

namespace App\Enums;

/**
 * What an operation does to the server
 */
enum ServerOperationTypes: string
{
    /** Copies the world the server plays to a compressed file, while it plays */
    case BACKUP = 'backup';
}
