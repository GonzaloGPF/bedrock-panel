<?php

use App\Enums\Languages;
use App\Jobs\RunServerOperation;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create(['language' => Languages::EN]));
});

test('an admin sees the status of the fake server and writes to the players', function () {
    $page = visit(route('server.show', absolute: false));

    $page->assertSeeIn('[data-server-online]', 'Online')
        ->assertSeeIn('[data-server-status]', '1.26.52.3')
        ->assertSeeIn('[data-server-players]', 'Steve')
        ->assertSeeIn('[data-server-players]', 'Alex')
        ->type('input[name="message"]', 'Hello')
        ->click('[data-server-message] button[type="submit"]')
        ->assertSee('The players have got the message')
        ->assertValue('input[name="message"]', '')
        ->assertNoJavaScriptErrors();
});

test('an admin backs up the world, and follows the operation in its log', function () {
    // The queue runs it right away in the tests, and the fake server has no world: it fails, and says why
    config(['minecraft.server_path' => storage_path('framework/testing/no-server')]);

    $page = visit(route('server.show', absolute: false));

    $page->assertSee('No backups yet')
        ->click('[data-back-up] button')
        ->assertSee('The backup has started')
        ->assertSeeIn('[data-server-operation]', 'Backup')
        ->assertSeeIn('[data-operation-status]', 'Failed')
        ->assertSeeIn('[data-operation-log]', 'Error: There is no world to back up')
        ->assertNoJavaScriptErrors();
});

test('an admin upgrades the server to the latest release, after confirming it', function () {
    Queue::fake();
    // Only minecraft.net: the page is rendered on the server with HTTP too
    Http::fake(['net-secondary.web.minecraft-services.net/*' => Http::response(['result' => ['links' => [
        ['downloadType' => 'serverBedrockLinux', 'downloadUrl' => 'https://www.minecraft.net/bedrockdedicatedserver/bin-linux/bedrock-server-1.26.66.1.zip'],
    ]]])]);

    $page = visit(route('server.show', absolute: false));

    $page->assertSeeIn('[data-latest-version]', '1.26.66.1')
        ->click('[data-upgrade] button')
        ->assertSee('The worlds and the settings are kept')
        ->click('.p-dialog button:has-text("Upgrade")')
        ->assertSeeIn('[data-server-operation]', 'Upgrade')
        ->assertSeeIn('[data-operation-status]', 'Pending')
        ->assertNoJavaScriptErrors();

    Queue::assertPushed(RunServerOperation::class);
});
