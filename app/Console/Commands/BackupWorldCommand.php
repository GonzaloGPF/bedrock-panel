<?php

namespace App\Console\Commands;

use App\Enums\ServerOperationTypes;
use App\Services\ServerOperationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('minecraft:backup')]
#[Description('Backs up the world the server plays, in the queue')]
class BackupWorldCommand extends Command
{
    public function handle(ServerOperationService $operations): int
    {
        if (! $operations->start(ServerOperationTypes::BACKUP)) {
            $this->warn('Another operation has not finished: the backup waits for the next time');

            return self::FAILURE;
        }

        $this->info('The backup is in the queue');

        return self::SUCCESS;
    }
}
