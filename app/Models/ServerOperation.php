<?php

namespace App\Models;

use App\Enums\OperationStatuses;
use App\Enums\ServerOperationTypes;
use Database\Factories\ServerOperationFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Something done to the server in the queue (a backup, an upgrade), with each of its steps in its log, so the
 * admins can follow it from the panel. Only one operation runs at a time.
 *
 * @property string $id
 * @property ServerOperationTypes $type
 * @property OperationStatuses $status
 * @property ?string $target What it works on: the url of the release of an upgrade
 * @property ?list<array{at: string, message: string}> $log
 * @property ?Carbon $started_at
 * @property ?Carbon $finished_at
 */
class ServerOperation extends Model
{
    /** @use HasFactory<ServerOperationFactory> */
    use HasFactory;

    use HasUlids;

    protected $fillable = ['type', 'status', 'target', 'log', 'started_at', 'finished_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ServerOperationTypes::class,
            'status' => OperationStatuses::class,
            'log' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * The operations that have not finished yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unfinished(Builder $query): void
    {
        $query->whereIn('status', [OperationStatuses::PENDING, OperationStatuses::RUNNING]);
    }

    /**
     * Writes a step in the log, right away, so the panel shows it while the operation goes on.
     */
    public function addLog(string $message): void
    {
        $this->update(['log' => [...$this->log ?? [], ['at' => now()->toIso8601String(), 'message' => $message]]]);
    }
}
