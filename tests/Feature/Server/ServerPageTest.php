<?php

use App\Enums\Roles;
use App\Interfaces\MinecraftServerInterface;
use App\Jobs\RunServerOperation;
use App\Models\ServerOperation;
use App\Models\User;
use App\Services\Minecraft\FakeServerService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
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
    $this->post(route('server-backups.store'))->assertForbidden();
    $this->post(route('server-upgrades.store'))->assertForbidden();
});

it('gives the admins the backups and the last operation, with its log', function () {
    $this->signIn();
    config(['minecraft.backups_path' => storage_path('framework/testing/no-backups')]);
    ServerOperation::factory()->succeeded()->create(['log' => [['at' => now()->toIso8601String(), 'message' => 'Compressing']]]);

    $this->get(route('server.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('backups', [])
                ->where('operation.status', 'succeeded')
                ->where('operation.log.0.message', 'Compressing')));
});

it('lets the admins back up the world now, in the queue, unless another operation is on the way', function () {
    Queue::fake();
    $this->signIn();

    $this->post(route('server-backups.store'))
        ->assertSessionHas('flash_message_data', ['message' => tl('backup_started'), 'type' => 'success']);
    $this->post(route('server-backups.store'))
        ->assertSessionHas('flash_message_data', ['message' => tl('operation_in_progress'), 'type' => 'warning']);

    Queue::assertPushed(RunServerOperation::class, 1);
});

it('gives the admins the latest release, and lets them upgrade to it when it is newer', function (string $latest, bool $available, string $flash) {
    Queue::fake();
    $this->signIn();
    Http::fake(['*' => Http::response(['result' => ['links' => [
        ['downloadType' => 'serverBedrockLinux', 'downloadUrl' => "https://www.minecraft.net/bedrockdedicatedserver/bin-linux/bedrock-server-$latest.zip"],
    ]]])]);

    $this->get(route('server.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('upgrade', ['latest' => $latest, 'available' => $available])));

    $this->post(route('server-upgrades.store'))->assertSessionHas('flash_message_data.message', trans("labels.$flash", ['version' => $latest]));

    expect(ServerOperation::query()->where('type', 'upgrade')->count())->toBe($available ? 1 : 0);
})->with([
    'newer' => ['1.26.66.1', true, 'upgrade_started'],
    'the same' => ['1.26.52.3', false, 'no_upgrade'],
]);
