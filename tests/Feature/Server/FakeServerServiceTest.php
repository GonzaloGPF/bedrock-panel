<?php

use App\Interfaces\MinecraftServerInterface;
use App\Services\Minecraft\FakeServerService;

it('gives the fake server to develop without one', function () {
    expect(app(MinecraftServerInterface::class))->toBeInstanceOf(FakeServerService::class)
        ->and(app(MinecraftServerInterface::class)->status())->toMatchArray(['online' => true, 'players' => ['Steve', 'Alex']]);
});

it('remembers what it is told, and is offline once it is stopped', function () {
    $server = new FakeServerService;

    $server->command('say Hello');
    $server->stop();

    expect($server->commands)->toBe(['say Hello', 'stop'])
        ->and($server->status())->toBe(['online' => false, 'version' => '1.26.52.3', 'players' => [], 'startedAt' => null]);
});
