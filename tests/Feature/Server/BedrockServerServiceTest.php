<?php

use App\Interfaces\MinecraftServerInterface;
use App\Services\Minecraft\BedrockServerService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

beforeEach(function () {
    $this->base = storage_path('framework/testing/bedrock-'.Str::random(8));
    File::ensureDirectoryExists($this->base);
    config([
        'minecraft.driver' => 'bedrock',
        'minecraft.log_path' => "{$this->base}/bedrock.log",
        'minecraft.console_path' => "{$this->base}/bedrock.stdin",
    ]);
    $this->server = app(MinecraftServerInterface::class);
});

afterEach(function () {
    File::deleteDirectory($this->base);
});

it('is the real server with the bedrock driver', function () {
    expect($this->server)->toBeInstanceOf(BedrockServerService::class);
});

it('is online while the service runs and its log says it has started', function (bool $active, string $log, bool $online) {
    Process::fake(["'/usr/bin/systemctl' 'is-active'*" => Process::result(exitCode: $active ? 0 : 3)]);
    File::put("{$this->base}/bedrock.log", $log);

    expect($this->server->status()['online'])->toBe($online);
})->with([
    'started' => [true, "[2026-12-01 14:47:25:341 INFO] Server started.\n[2026-12-01 21:05:10:000 INFO] Player connected: Steve, xuid: 1\n", true],
    'starting' => [true, "[2026-12-01 14:47:12:694 INFO] Starting Server\n", false],
    'stopped' => [false, "[2026-12-01 14:47:25:341 INFO] Server started.\n", false],
]);

it('gives who is playing only while it is online', function () {
    Process::fake(["'/usr/bin/systemctl' 'is-active'*" => Process::result(exitCode: 3)]);
    File::put("{$this->base}/bedrock.log", "[2026-12-01 14:47:25:341 INFO] Server started.\n[2026-12-01 21:05:10:000 INFO] Player connected: Steve, xuid: 1\n");

    expect($this->server->status())->toMatchArray(['players' => [], 'startedAt' => null]);
});

it('writes a command in the console in a single line', function () {
    posix_mkfifo("{$this->base}/bedrock.stdin", 0600);
    $console = fopen("{$this->base}/bedrock.stdin", 'r+');
    stream_set_blocking($console, false);

    $this->server->command("say Hello\nstop");

    expect(fgets($console))->toBe("say Hello stop\n");
    fclose($console);
});

it('says when there is no console', function () {
    $this->server->command('say Hello');
})->throws(RuntimeException::class, 'The console of the server is not there');

it('stops and starts the service with sudo, without a password', function () {
    Process::fake();

    $this->server->stop();
    $this->server->start();

    Process::assertRan(fn ($process) => $process->command === ['sudo', '-n', '/usr/bin/systemctl', 'stop', 'bedrock']);
    Process::assertRan(fn ($process) => $process->command === ['sudo', '-n', '/usr/bin/systemctl', 'start', 'bedrock']);
});
