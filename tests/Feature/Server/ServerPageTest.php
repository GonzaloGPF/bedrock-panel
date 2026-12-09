<?php

use App\Enums\Roles;
use App\Interfaces\MinecraftServerInterface;
use App\Models\User;
use App\Services\Minecraft\FakeServerService;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // The pages are in resources/js/Pages, not where Inertia looks by default, and a reload checks them again
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->server = new FakeServerService;
    app()->instance(MinecraftServerInterface::class, $this->server);
});

it('gives the admins the page right away and the status of the server deferred', function () {
    $this->signIn();

    $this->get(route('server.show'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Server/ServerPage', false)
            ->missing('status')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('status.online', true)
                ->where('status.players', ['Steve', 'Alex'])));
});

it('lets the admins write to the players, through the console', function () {
    $this->signIn();

    $this->post(route('server-messages.store'), ['message' => '  The server restarts at 5  '])
        ->assertRedirect()
        ->assertSessionHas('flash_message_data', ['message' => tl('message_sent'), 'type' => 'success']);

    expect($this->server->commands)->toBe(['say The server restarts at 5']);
});

it('says when the server has no console', function () {
    $this->signIn();
    $this->server->console = fn () => throw new RuntimeException('There is no console');

    $this->post(route('server-messages.store'), ['message' => 'Hello'])
        ->assertSessionHas('flash_message_data', ['message' => tl('server_without_console'), 'type' => 'danger']);
});

it('only sends a message there is', function (array $data) {
    $this->signIn();

    $this->post(route('server-messages.store'), $data)->assertSessionHasErrors('message');

    expect($this->server->commands)->toBe([]);
})->with([
    'none' => [[]],
    'too long' => [['message' => str_repeat('a', 201)]],
]);

it('does not let anybody else see the server nor write to the players', function () {
    $this->signIn(User::factory()->create(['role' => Roles::USER]));

    $this->get(route('server.show'))->assertForbidden();
    $this->post(route('server-messages.store'), ['message' => 'Hello'])->assertForbidden();
});
