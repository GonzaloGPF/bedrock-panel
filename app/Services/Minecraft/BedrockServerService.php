<?php

namespace App\Services\Minecraft;

use App\Interfaces\MinecraftServerInterface;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * The Bedrock dedicated server of this machine. It has no API: what it says is in its log (see ServerLogService),
 * and what it is told goes through its console, the FIFO that systemd gives it as its standard input. It runs as
 * a systemd service, which the panel stops and starts with sudo, without a password.
 *
 * @phpstan-import-type ServerStatus from MinecraftServerInterface
 */
class BedrockServerService implements MinecraftServerInterface
{
    public function __construct(private readonly ServerLogService $log) {}

    /**
     * Online when the service runs and its log says it has started: a server that is starting, or that died without
     * a word in its log, is not.
     *
     * @return ServerStatus
     */
    public function status(): array
    {
        $state = $this->log->read();
        $online = $state['startedAt'] !== null && $this->serviceIsActive();

        return [
            'online' => $online,
            'version' => $state['version'],
            'players' => $online ? $state['players'] : [],
            'startedAt' => $online ? $state['startedAt'] : null,
        ];
    }

    /**
     * Writes the command in the console, in a single line, so nothing else gets to it. The FIFO is opened for
     * reading and writing, so it never blocks, whether the server reads it or not.
     */
    public function command(string $command): void
    {
        $console = config()->string('minecraft.console_path');
        $line = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $command));

        if ($line === '') {
            return;
        }

        if (! file_exists($console) || filetype($console) !== 'fifo') {
            throw new RuntimeException("The console of the server is not there: $console");
        }

        $fifo = @fopen($console, 'r+');

        if ($fifo === false || fwrite($fifo, "$line\n") === false) {
            throw new RuntimeException("The console of the server cannot be written: $console");
        }

        fclose($fifo);
    }

    public function stop(): void
    {
        $this->systemctl('stop');
    }

    public function start(): void
    {
        $this->systemctl('start');
    }

    private function systemctl(string $action): void
    {
        $result = Process::timeout(120)->run(['sudo', '-n', config()->string('minecraft.systemctl'), $action, config()->string('minecraft.service')]);

        if ($result->failed()) {
            throw new RuntimeException("The server could not $action: ".trim($result->errorOutput()));
        }
    }

    private function serviceIsActive(): bool
    {
        return Process::timeout(5)->run([config()->string('minecraft.systemctl'), 'is-active', '--quiet', config()->string('minecraft.service')])->successful();
    }
}
