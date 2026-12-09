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
