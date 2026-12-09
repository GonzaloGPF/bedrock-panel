<?php

namespace App\Interfaces;

/**
 * The Minecraft server the panel manages. The real one is the Bedrock server of this machine, and the fake one
 * gives believable data without any server. config('minecraft.driver') chooses which one the container gives.
 *
 * @phpstan-type ServerStatus array{online: bool, version: ?string, players: list<string>, startedAt: ?string}
 */
interface MinecraftServerInterface
{
    /**
     * How the server is right now. A server that cannot be asked is offline: it never throws.
     *
     * @return ServerStatus
     */
    public function status(): array;

    /**
     * Writes a command in the console of the server (as "say Hello" or "save hold"). Its answer, if any, is in the
     * log of the server. It throws when the server has no console.
     */
    public function command(string $command): void;

    /**
     * Stops the server. It throws when it cannot.
     */
    public function stop(): void;

    /**
     * Starts the server. It throws when it cannot.
     */
    public function start(): void;
}
