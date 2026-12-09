<?php

namespace App\Enums;

/**
 * Where an operation of the server is
 */
enum OperationStatuses: string
{
    case PENDING = 'pending';
    case RUNNING = 'running';
    case SUCCEEDED = 'succeeded';
    case FAILED = 'failed';
}
