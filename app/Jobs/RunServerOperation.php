<?php

namespace App\Jobs;

use App\Enums\OperationStatuses;
use App\Enums\ServerOperationTypes;
use App\Models\ServerOperation;
use App\Services\Minecraft\BackupService;
use App\Services\Minecraft\UpgradeService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Runs an operation of the server in the queue, as it takes minutes. It is tried once: an operation that failed
 * half way has to be looked at, not repeated. What went wrong is written in its log.
 */
class RunServerOperation implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public ServerOperation $operation) {}

    public function handle(BackupService $backups, UpgradeService $upgrades): void
    {
        $operation = $this->operation;
        $operation->update(['status' => OperationStatuses::RUNNING, 'started_at' => now()]);

        try {
            match ($operation->type) {
                ServerOperationTypes::BACKUP => $backups->run($operation),
                ServerOperationTypes::UPGRADE => $upgrades->run($operation),
            };

            $operation->update(['status' => OperationStatuses::SUCCEEDED, 'finished_at' => now()]);
        } catch (Throwable $exception) {
            $operation->addLog('Error: '.$exception->getMessage());
            $operation->update(['status' => OperationStatuses::FAILED, 'finished_at' => now()]);
        }
    }
}
