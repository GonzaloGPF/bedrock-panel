<?php

namespace App\Services\Minecraft;

use App\Interfaces\MinecraftServerInterface;
use Closure;

/**
 * A server that is not there: it gives believable data, to develop the panel without a Minecraft server, and it
 * remembers what it is told, for the tests. $console is called with every command, to answer it as the server
 * would (in its log).
 *
 * @phpstan-import-type ServerStatus from MinecraftServerInterface
 */
class FakeServerService implements MinecraftServerInterface
{
    /** @var list<string> */
    public array $commands = [];

    /** @var (Closure(string): void)|null */
    public ?Closure $console = null;

    public function __construct(
        public bool $online = true,
        public string $version = '1.26.52.3',
        /** @var list<string> */
        public array $players = ['Steve', 'Alex'],
        public ?string $startedAt = null,
    ) {
        $this->startedAt ??= now()->subHours(3)->toIso8601String();
    }

    /**
     * @return ServerStatus
     */
    public function status(): array
    {
        return [
            'online' => $this->online,
            'version' => $this->version,
            'players' => $this->online ? $this->players : [],
            'startedAt' => $this->online ? $this->startedAt : null,
        ];
    }

    public function command(string $command): void
    {
        $this->commands[] = $command;

        if ($this->console) {
            ($this->console)($command);
        }
    }

    public function stop(): void
    {
        $this->commands[] = 'stop';
        $this->online = false;
    }

    public function start(): void
    {
        $this->commands[] = 'start';
        $this->online = true;
        $this->startedAt = now()->toIso8601String();
    }
}
