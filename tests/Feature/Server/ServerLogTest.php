<?php

use App\Services\Minecraft\ServerLogService;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->path = storage_path('framework/testing/bedrock-'.Str::random(8).'.log');
    File::ensureDirectoryExists(dirname($this->path));
    config(['minecraft.log_path' => $this->path, 'minecraft.log_timezone' => 'Europe/Madrid', 'app.timezone' => 'UTC']);
    $this->log = app(ServerLogService::class);
});

afterEach(function () {
    File::delete([$this->path, "{$this->path}.1"]);
});

/**
 * Appends lines to the log, as the server writes them.
 */
function writeLog(string $path, string ...$lines): void
{
    File::append($path, implode("\n", $lines)."\n");
}

it('knows when the server started, its version and who is playing', function () {
    writeLog($this->path,
        'NO LOG FILE! - setting up server logging...',
        '[2026-12-01 14:47:12:694 INFO] Starting Server',
        '[2026-12-01 14:47:12:694 INFO] Version: 1.26.52.3',
        '[2026-12-01 14:47:25:341 INFO] Server started.',
        '[2026-12-01 21:05:10:000 INFO] Player connected: Steve, xuid: 2535400000000001',
        '[2026-12-01 21:06:10:000 INFO] Player connected: Alex, xuid: 2535400000000002',
        '[2026-12-01 22:35:10:000 INFO] Player disconnected: Steve, xuid: 2535400000000001, pfid: abc',
    );

    expect($this->log->read())->toBe([
        'startedAt' => '2026-12-01T13:47:25+00:00', // In the time zone of the panel
        'version' => '1.26.52.3',
        'players' => ['Alex'],
    ]);
});

it('reads only the lines written since the last time, and waits for a line that is still being written', function () {
    writeLog($this->path, '[2026-12-01 21:05:10:000 INFO] Player connected: Steve, xuid: 1');
    $this->log->read();

    File::append($this->path, '[2026-12-01 21:06:10:000 INFO] Player connected: Al');

    expect($this->log->read()['players'])->toBe(['Steve']);

    File::append($this->path, "ex, xuid: 2\n");

    expect($this->log->read()['players'])->toBe(['Steve', 'Alex']);
});

it('forgets who was playing and when it started when the server starts again', function () {
    writeLog($this->path,
        '[2026-12-01 14:47:25:341 INFO] Server started.',
        '[2026-12-01 21:05:10:000 INFO] Player connected: Steve, xuid: 1',
        '[2026-12-02 09:00:00:000 INFO] Starting Server',
    );

    expect($this->log->read())->toMatchArray(['startedAt' => null, 'players' => []]);
});

it('remembers the start once it is no longer in the log, and reads a rotated log from the start', function () {
    writeLog($this->path, '[2026-12-01 14:47:25:341 INFO] Server started.');
    $this->log->read();

    File::move($this->path, "{$this->path}.1");
    writeLog($this->path, '[2026-12-08 10:00:00:000 INFO] Player connected: Steve, xuid: 1');

    expect($this->log->read())->toBe(['startedAt' => '2026-12-01T13:47:25+00:00', 'version' => null, 'players' => ['Steve']]);
});

it('knows nothing while there is no log', function () {
    expect($this->log->read())->toBe(['startedAt' => null, 'version' => null, 'players' => []]);
});
