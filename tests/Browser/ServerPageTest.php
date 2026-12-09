<?php

use App\Enums\Languages;
use App\Models\User;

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
