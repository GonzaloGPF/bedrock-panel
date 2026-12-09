<?php

use App\Enums\OperationStatuses;
use App\Interfaces\MinecraftServerInterface;
use App\Jobs\RunServerOperation;
use App\Models\ServerOperation;
use App\Services\Minecraft\BackupService;
use App\Services\Minecraft\FakeServerService;
use App\Services\Minecraft\UpgradeService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Sleep::fake();
    $this->base = storage_path('framework/testing/backup-'.Str::random(8));
    $this->world = "{$this->base}/bedrock-server/worlds/Bedrock level";
    File::ensureDirectoryExists("{$this->world}/db");
    File::put("{$this->base}/bedrock-server/server.properties", "server-name=Friends\nlevel-name=Bedrock level\n");
    File::put("{$this->world}/level.dat", 'our world');
    File::put("{$this->world}/db/000005.ldb", 'saved, and written after');
    File::put("{$this->base}/bedrock.log", '');

    config([
        'minecraft.server_path' => "{$this->base}/bedrock-server",
        'minecraft.backups_path' => "{$this->base}/backups",
        'minecraft.log_path' => "{$this->base}/bedrock.log",
        'minecraft.backups_kept' => 2,
    ]);

    $this->server = new FakeServerService;
    app()->instance(MinecraftServerInterface::class, $this->server);

    // The archive has what the folder to compress had, file by file
    $this->compressed = null;
    Process::fake([
        "'tar' '-czf'*" => function (PendingProcess $process) {
            [, , $archive, , $source, $folder] = $process->command;
            $this->compressed = collect(File::allFiles("$source/$folder"))
                ->mapWithKeys(fn ($file) => [$file->getRelativePathname() => $file->getContents()])
                ->sortKeys()
                ->all();
            File::put($archive, 'the archive');

            return Process::result();
        },
    ]);
});

afterEach(function () {
    File::deleteDirectory($this->base);
});

/**
 * Runs a backup, as the queue does.
 */
function runBackup(): ServerOperation
{
    $operation = ServerOperation::factory()->create();
    (new RunServerOperation($operation))->handle(app(BackupService::class), app(UpgradeService::class));

    return $operation->fresh();
}

it('backs up the world the server plays, holding its saves and cutting each file to the length the server says', function () {
    // The console answers save query in the log, as Bedrock does: the first time the save is not ready yet
    $queries = 0;
    $this->server->console = function (string $command) use (&$queries) {
        if ($command === 'save query') {
            File::append(config('minecraft.log_path'), ++$queries === 1
                ? "[2026-12-09 04:00:00:001 INFO] A previous save has not been completed.\n"
                : "[2026-12-09 04:00:01:001 INFO] Data saved. Files are now ready to be copied.\nBedrock level/db/000005.ldb:5, Bedrock level/level.dat:9\n");
        }
    };

    $operation = runBackup();

    expect($operation->status)->toBe(OperationStatuses::SUCCEEDED)
        ->and($this->server->commands)->toBe(['save hold', 'save query', 'save query', 'save resume'])
        ->and($this->compressed)->toBe(['db/000005.ldb' => 'saved', 'level.dat' => 'our world'])
        ->and(File::files("{$this->base}/backups"))->toHaveCount(1);
});

it('compresses the world as it is while the server is stopped', function () {
    $this->server->online = false;

    expect(runBackup()->status)->toBe(OperationStatuses::SUCCEEDED)
        ->and($this->server->commands)->toBe([])
        ->and($this->compressed)->toBe(['db/000005.ldb' => 'saved, and written after', 'level.dat' => 'our world']);
});

it('always resumes the saves, and says what went wrong', function () {
    $this->server->console = function (string $command) {
        if ($command === 'save query') {
            File::append(config('minecraft.log_path'), "Data saved. Files are now ready to be copied.\n../../.env:100\n");
        }
    };

    $operation = runBackup();

    expect($operation->status)->toBe(OperationStatuses::FAILED)
        ->and($this->server->commands)->toBe(['save hold', 'save query', 'save resume'])
        ->and(collect($operation->log)->last()['message'])->toBe('Error: The server asked to copy a file of another world: ../../.env')
        ->and(File::files("{$this->base}/backups"))->toBe([]);
});

it('keeps only the last backups', function () {
    $this->server->online = false;
    File::ensureDirectoryExists("{$this->base}/backups");
    foreach ([3, 2, 1] as $days) {
        File::put("{$this->base}/backups/old-$days.tar.gz", 'old');
        touch("{$this->base}/backups/old-$days.tar.gz", now()->subDays($days)->getTimestamp());
    }

    runBackup();

    expect(collect(File::files("{$this->base}/backups"))->map->getFilename()->sort()->values()->all())
        ->toBe(['bedrock-level-'.now()->format('Y-m-d_His').'.tar.gz', 'old-1.tar.gz']);
});

it('backs up every day, in the queue, one operation at a time', function () {
    Queue::fake();

    $this->artisan('minecraft:backup')->assertSuccessful();
    $this->artisan('minecraft:backup')->assertFailed();

    expect(ServerOperation::query()->count())->toBe(1);
    Queue::assertPushed(RunServerOperation::class, 1);

    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command, 'minecraft:backup'));
    expect($event?->expression)->toBe('0 4 * * *');
});
