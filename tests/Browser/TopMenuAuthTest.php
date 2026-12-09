<?php

use App\Enums\Roles;
use App\Models\User;

test('a guest sees an Enter trigger that opens Login and Register options', function () {
    $page = visit('/');

    $page->assertSee('Enter')
        ->assertDontSee('Login')
        ->assertDontSee('Register')
        ->click('Enter')
        ->assertSee('Login')
        ->assertSee('Register')
        ->assertNoJavaScriptErrors();
});

test('a guest can navigate to the login page from the menu', function () {
    $page = visit('/');

    $page->click('Enter')
        ->click('Login')
        ->assertRoute('login');
});

test('a guest can navigate to the register page from the menu', function () {
    $page = visit('/');

    $page->click('Enter')
        ->click('Register')
        ->assertRoute('register');
});

test('a logged in user sees their name and can open a menu with profile and logout options', function () {
    $user = User::factory()->create(['name' => 'Jane Doe', 'language' => 'en']);

    $this->actingAs($user);

    $page = visit('/');

    $page->assertSee('Jane Doe')
        ->assertDontSee('Enter')
        ->click('Jane Doe')
        ->assertSee('Profile')
        ->assertSee('Logout')
        ->assertNoJavaScriptErrors();
});

test('a logged in user can navigate to their profile from the menu', function () {
    $user = User::factory()->create(['name' => 'Jane Doe', 'language' => 'en']);

    $this->actingAs($user);

    $page = visit('/');

    $page->click('Jane Doe')
        ->click('li[aria-label="Profile"]')
        ->assertRoute('profile.edit');
});

test('a logged in user can log out from the menu', function () {
    $user = User::factory()->create(['name' => 'Jane Doe', 'language' => 'en']);

    $this->actingAs($user);

    $page = visit('/');

    $page->click('Jane Doe')
        ->click('Logout')
        ->assertRoute('root')
        ->assertNoJavaScriptErrors();

    $this->assertGuest();
});

test('a regular user does not see the admin submenu', function () {
    $user = User::factory()->create([
        'name' => 'Jane Doe',
        'language' => 'en',
        'role' => Roles::USER,
    ]);

    $this->actingAs($user);

    $page = visit('/');

    $page->click('Jane Doe')
        ->assertSee('Profile')
        ->assertDontSee('Admin')
        ->assertDontSee('Personal Area')
        ->assertDontSee('Dashboard')
        ->assertDontSee('Users')
        ->assertNoJavaScriptErrors();
});

test('an admin sees the admin and personal area submenus', function () {
    $user = User::factory()->admin()->create(['name' => 'Jane Doe', 'language' => 'en']);

    $this->actingAs($user);

    $page = visit('/');

    $page->click('Jane Doe')
        ->assertSee('Admin')
        ->assertSee('Users')
        ->assertSee('Personal Area')
        ->assertSee('Profile')
        ->assertSee('Logout')
        ->assertNoJavaScriptErrors();
});

test('an admin has the dashboard as the first option of the admin submenu', function () {
    $user = User::factory()->admin()->create(['name' => 'Jane Doe', 'language' => 'en']);

    $this->actingAs($user);

    $page = visit('/');

    $page->click('Jane Doe')
        ->assertSee('Dashboard');

    $options = $page->script("[...document.querySelectorAll('.p-menu [role=\"menuitem\"]')].map(option => option.getAttribute('aria-label')).join(',')");

    expect($options)->toBe('Dashboard,Server,Users,Profile,Logout');
});

test('an admin can navigate to the dashboard from the admin submenu', function () {
    $user = User::factory()->admin()->create(['name' => 'Jane Doe', 'language' => 'en']);

    $this->actingAs($user);

    $page = visit('/');

    $page->click('Jane Doe')
        ->click('li[aria-label="Dashboard"]')
        ->assertRoute('dashboard.show')
        ->assertSee('Total users')
        ->assertNoJavaScriptErrors();
});

test('an admin can navigate to the users index from the admin submenu', function () {
    $user = User::factory()->admin()->create(['name' => 'Jane Doe', 'email' => 'jane@example.com', 'language' => 'en']);

    $this->actingAs($user);

    $page = visit('/');

    $page->click('Jane Doe')
        ->click('li[aria-label="Users"]')
        ->assertRoute('users.index')
        ->assertSee('jane@example.com')
        ->assertNoJavaScriptErrors();
});

test('an admin can still reach their profile from the personal area submenu', function () {
    $user = User::factory()->admin()->create(['name' => 'Jane Doe', 'language' => 'en']);

    $this->actingAs($user);

    $page = visit('/');

    $page->click('Jane Doe')
        ->click('li[aria-label="Profile"]')
        ->assertRoute('profile.edit');
});

test('the admin and personal area submenus are translated', function () {
    $user = User::factory()->admin()->create(['name' => 'Jane Doe', 'language' => 'es']);

    $this->actingAs($user);

    $page = visit('/');

    $page->click('Jane Doe')
        ->assertSee('Admin')
        ->assertSee('Usuarios')
        ->assertSee('Área personal')
        ->assertSee('Perfil')
        ->assertSee('Cerrar sesión')
        ->assertNoJavaScriptErrors();
});
