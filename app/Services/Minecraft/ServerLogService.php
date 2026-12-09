<?php

namespace App\Services\Minecraft;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Reads what the Bedrock server writes in its log, and keeps what matters of it: when it started, its version and
 * who is playing. Only the lines written since the last reading are read, so it can be read as often as needed:
 * where it was left is kept with the inode of the file, and a log that was rotated (another file, or a shorter one)
 * is read from the start. A line that is still being written waits for the next reading.
 *
 * What it keeps outlives the end of the log: after some days running, the start of the server is no longer at the
 * end of it, and the panel still knows it.
 *
 * @phpstan-type LogState array{startedAt: ?string, version: ?string, players: list<string>}
 */
class ServerLogService
{
    public const string POSITION_KEY = 'minecraft.log.position';

    public const string STATE_KEY = 'minecraft.log.state';

    /** [2026-12-01 21:04:05:123 INFO] ... */
    private const string TIME = '/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})/';

    private const string STARTING = '/Starting Server/';

    private const string STARTED = '/Server started\./';

    private const string VERSION = '/\bVersion:?\s+(\d+(?:\.\d+){2,3})\b/';

    private const string CONNECTED = '/Player connected:\s*(.+?),\s*xuid/';

    private const string DISCONNECTED = '/Player disconnected:\s*(.+?),\s*xuid/';

    /**
     * Reads the new lines of the log, and gives what the panel knows of the server.
     *
     * @return LogState
     */
    public function read(): array
    {
        $state = $this->state();

        foreach ($this->newLines() as $line) {
            $state = $this->apply($state, $line);
        }

        Cache::forever(self::STATE_KEY, $state);

        return $state;
    }

    /**
     * What the panel knows of the server, without reading the log.
     *
     * @return LogState
     */
    public function state(): array
    {
        /** @var LogState|null $state */
        $state = Cache::get(self::STATE_KEY);

        return $state ?? ['startedAt' => null, 'version' => null, 'players' => []];
    }

    /**
     * What the line says, applied to what the panel knows.
     *
     * @param  LogState  $state
     * @return LogState
     */
    private function apply(array $state, string $line): array
    {
        if (preg_match(self::STARTING, $line)) {
            // A new start: it has not started yet, and nobody is playing
            return ['startedAt' => null, 'version' => $state['version'], 'players' => []];
        }

        if (preg_match(self::STARTED, $line)) {
            $state['startedAt'] = $this->timeOf($line)->toIso8601String();
        } elseif (preg_match(self::VERSION, $line, $matches)) {
            $state['version'] = $matches[1];
        } elseif (preg_match(self::CONNECTED, $line, $matches)) {
            $state['players'] = array_values(array_unique([...$state['players'], $matches[1]]));
        } elseif (preg_match(self::DISCONNECTED, $line, $matches)) {
            $state['players'] = array_values(array_diff($state['players'], [$matches[1]]));
        }

        return $state;
    }

    /**
     * The complete lines written since the last reading.
     *
     * @return list<string>
     */
    private function newLines(): array
    {
        $path = config()->string('minecraft.log_path');

        if (! is_file($path) || ! is_readable($path)) {
            return [];
        }

        clearstatcache(true, $path);
        $inode = (int) fileinode($path);
        $size = (int) filesize($path);

        /** @var array{inode: int, offset: int}|null $position */
        $position = Cache::get(self::POSITION_KEY);
        $offset = $position && $position['inode'] === $inode && $position['offset'] <= $size ? $position['offset'] : 0;

        $content = (string) file_get_contents($path, offset: $offset);
        $complete = strrpos($content, "\n");

        if ($complete === false) {
            return [];
        }

        Cache::forever(self::POSITION_KEY, ['inode' => $inode, 'offset' => $offset + $complete + 1]);

        return preg_split('/\r?\n/', substr($content, 0, $complete)) ?: [];
    }

    /**
     * When the line was written, in the time zone of the machine, or now if it does not say it.
     */
    private function timeOf(string $line): Carbon
    {
        if (! preg_match(self::TIME, $line, $matches)) {
            return now();
        }

        return Carbon::createFromFormat('Y-m-d H:i:s', $matches[1], config()->string('minecraft.log_timezone'))
            ?->setTimezone(config()->string('app.timezone')) ?? now();
    }
}
