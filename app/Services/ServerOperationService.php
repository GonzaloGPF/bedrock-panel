<?php

namespace App\Services;

use App\Enums\ServerOperationTypes;
use App\Jobs\RunServerOperation;
use App\Models\ServerOperation;
use Illuminate\Support\Facades\Cache;

/**
 * Starts the operations of the server, one at a time: two operations at once (a backup while the server is being
 * upgraded) would step on each other.
 *
 * @phpstan-type OperationSummary array{type: string, status: string, startedAt: ?string, finishedAt: ?string, log: list<array{at: string, message: string}>}
 */
class ServerOperationService
{
    /**
     * Puts the operation in the queue, or nothing when another one has not finished: it is null then.
     */
    public function start(ServerOperationTypes $type, ?string $target = null): ?ServerOperation
    {
        // Two admins that click at the same time get one operation, not two
        return Cache::lock('server-operations', 10)->block(5, function () use ($type, $target) {
            if (ServerOperation::query()->unfinished()->exists()) {
                return null;
            }

            $operation = ServerOperation::query()->create(['type' => $type, 'target' => $target]);
            RunServerOperation::dispatch($operation);

            return $operation;
        });
    }

    /**
     * The last operation, with its log, for the page of the server.
     *
     * @return OperationSummary|null
     */
    public function latest(): ?array
    {
        $operation = ServerOperation::query()->latest()->latest('id')->first();

        return $operation ? [
            'type' => $operation->type->value,
            'status' => $operation->status->value,
            'startedAt' => $operation->started_at?->toIso8601String(),
            'finishedAt' => $operation->finished_at?->toIso8601String(),
            'log' => $operation->log ?? [],
        ] : null;
    }
}
