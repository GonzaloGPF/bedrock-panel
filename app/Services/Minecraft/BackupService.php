<?php

namespace App\Services\Minecraft;

use App\Interfaces\MinecraftServerInterface;
use App\Models\ServerOperation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Backs up the world the server plays, without stopping it. The files of a world change while it is played, so
 * copying them as they are gives a broken world. Bedrock has three commands for that: "save hold" stops writing the
 * world, "save query" answers (in the log) with the files to copy and how much of each one, and "save resume"
 * goes on writing. Each file is copied cut to that length: what is after it was written after the save.
 *
 * @phpstan-type Backup array{name: string, size: int, createdAt: string}
 */
class BackupService
{
    private const int SAVE_QUERY_ATTEMPTS = 30;

    public function __construct(private readonly MinecraftServerInterface $server) {}

    public function run(ServerOperation $operation): void
    {
        $worlds = config()->string('minecraft.server_path').'/worlds';
        $folder = $this->currentWorld();

        if (! $folder || ! File::isDirectory("$worlds/$folder")) {
            throw new RuntimeException('There is no world to back up');
        }

        $backups = config()->string('minecraft.backups_path');
        $name = (Str::slug($folder) ?: 'world').'-'.now()->format('Y-m-d_His').'.tar.gz';
        $copy = storage_path('app/private/backup-'.Str::random(8));
        // Compressed aside, so an unfinished backup is never one of the backups
        $partial = "$backups/.$name.partial";

        File::ensureDirectoryExists($backups);

        try {
            $source = $this->server->status()['online'] ? $this->copyWhilePlayed($operation, $folder, $copy) : $worlds;

            $operation->addLog("Compressing $folder into $name");
            $result = Process::timeout(600)->run(['tar', '-czf', $partial, '-C', $source, $folder]);

            if ($result->failed() || ! File::move($partial, "$backups/$name")) {
                throw new RuntimeException('The world could not be compressed: '.trim($result->errorOutput()));
            }

            $this->deleteOldBackups($operation);
        } finally {
            File::deleteDirectory($copy);
            File::delete($partial);
        }
    }

    /**
     * The backups, the newest first.
     *
     * @return list<Backup>
     */
    public function backups(): array
    {
        $backups = config()->string('minecraft.backups_path');

        if (! File::isDirectory($backups)) {
            return [];
        }

        return array_values(collect(File::glob("$backups/*.tar.gz"))
            ->sortByDesc(fn (string $file) => File::lastModified($file))
            ->map(fn (string $file) => [
                'name' => basename($file),
                'size' => File::size($file),
                'createdAt' => Carbon::createFromTimestamp(File::lastModified($file))->toIso8601String(),
            ])
            ->all());
    }

    /**
     * Copies the world while the server plays it: the saves are held while the files are copied.
     */
    private function copyWhilePlayed(ServerOperation $operation, string $folder, string $copy): string
    {
        $worlds = config()->string('minecraft.server_path').'/worlds';

        $operation->addLog('Holding the saves of the server');
        $this->server->command('save hold');

        try {
            $files = $this->savedFiles();
            $operation->addLog('Copying the '.count($files).' files of the save');

            foreach ($files as $path => $length) {
                if (! str_starts_with($path, "$folder/") || str_contains($path, '..')) {
                    throw new RuntimeException("The server asked to copy a file of another world: $path");
                }

                $this->copyCut("$worlds/$path", "$copy/$path", $length);
            }
        } finally {
            $this->server->command('save resume');
            $operation->addLog('Resuming the saves of the server');
        }

        return $copy;
    }

    /**
     * Asks the server whether the save is ready to be copied, until it is, and gives the files it lists, with their
     * length: "Data saved. Files are now ready to be copied." and, in the next line,
     * "Bedrock level/db/000005.ldb:1234, Bedrock level/level.dat:2345, ...". Its answer is in the log, after what it
     * had when it was asked.
     *
     * @return array<string, int>
     */
    private function savedFiles(): array
    {
        $log = config()->string('minecraft.log_path');

        for ($attempt = 0; $attempt < self::SAVE_QUERY_ATTEMPTS; $attempt++) {
            clearstatcache(true, $log);
            $offset = File::exists($log) ? File::size($log) : 0;

            $this->server->command('save query');
            Sleep::for(1)->second();

            $answer = (string) @file_get_contents($log, offset: $offset);

            if (preg_match('/Files are now ready to be copied\.[^\n]*\n(?:\[[^]]*]\s*)?([^\n]+)/', $answer, $matches)) {
                return collect(explode(',', $matches[1]))
                    ->map(fn (string $entry) => trim($entry))
                    ->filter(fn (string $entry) => preg_match('/^.+:\d+$/', $entry) === 1)
                    ->mapWithKeys(fn (string $entry) => [Str::beforeLast($entry, ':') => (int) Str::afterLast($entry, ':')])
                    ->all();
            }
        }

        throw new RuntimeException('The server did not get the save ready to be copied');
    }

    /**
     * Copies the first $length bytes of a file.
     */
    private function copyCut(string $from, string $to, int $length): void
    {
        File::ensureDirectoryExists(dirname($to));
        $input = fopen($from, 'rb');
        $output = fopen($to, 'wb');

        if ($input === false || $output === false) {
            throw new RuntimeException("$from could not be copied");
        }

        stream_copy_to_stream($input, $output, $length);
        fclose($input);
        fclose($output);
    }

    /**
     * Deletes the backups older than the last ones kept.
     */
    private function deleteOldBackups(ServerOperation $operation): void
    {
        foreach (array_slice($this->backups(), config()->integer('minecraft.backups_kept')) as $backup) {
            $operation->addLog("Deleting the old backup {$backup['name']}");
            File::delete(config()->string('minecraft.backups_path').'/'.$backup['name']);
        }
    }

    /**
     * The folder of the world the server plays, as server.properties says (level-name).
     */
    private function currentWorld(): ?string
    {
        $properties = config()->string('minecraft.server_path').'/server.properties';

        if (! File::exists($properties) || ! preg_match('/^level-name=(.*)$/m', File::get($properties), $matches)) {
            return null;
        }

        $folder = trim($matches[1]);

        return $folder !== '' && $folder === basename($folder) ? $folder : null;
    }
}
