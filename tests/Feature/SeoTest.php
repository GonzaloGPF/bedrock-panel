<?php

use App\Models\User;

it('gives the public pages their own title and description, for the search engines and the shared links', function (string $url, string $title, string $description) {
    config(['app.name' => 'Boilerplate']);

    $this->get($url)
        ->assertOk()
        ->assertSee('<meta property="og:title" content="'.$title.'">', false)
        ->assertSee('<meta name="description" content="'.$description.'">', false)
        ->assertSee('<meta property="og:description" content="'.$description.'">', false)
        ->assertDontSee('name="robots"', false);
})->with([
    'the home' => ['/', 'Boilerplate', 'A starting point for web apps with Laravel, Inertia with SSR, Vue 3 and PrimeVue.'],
    'about' => ['/about', 'About Boilerplate', 'What Boilerplate is and what it is built with: Laravel, Inertia with SSR, Vue and PrimeVue.'],
]);

it('tells the search engines not to index the pages that are not public', function (string $url) {
    config(['app.name' => 'Boilerplate']);
    $this->signIn(User::factory()->create());

    $this->get($url)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertSee('<meta property="og:title" content="Boilerplate">', false)
        ->assertSee('<meta name="description" content="'.__('seo.description').'">', false);
})->with(['the dashboard' => '/dashboard', 'the profile' => '/profile']);

it('does not index the login, nor a page that does not exist', function (string $url) {
    $this->get($url)->assertSee('<meta name="robots" content="noindex, nofollow">', false);
})->with(['the login' => '/login', 'a page that does not exist' => '/nothing-here']);

it('shares the links large, with the image of the panel and its address without the query', function () {
    config(['app.url' => 'https://panel.example']);

    $this->get('/about?ref=whatsapp')
        ->assertSee('<link rel="canonical" href="https://panel.example/about">', false)
        ->assertSee('<meta property="og:url" content="https://panel.example/about">', false)
        ->assertSee('<meta property="og:image" content="'.asset('images/og-image.png').'">', false)
        ->assertSee('<meta property="og:image:width" content="1200">', false)
        ->assertSee('<meta property="og:image:height" content="630">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

    expect(getimagesize(public_path('images/og-image.png')))->toMatchArray([0 => 1200, 1 => 630]);
});

it('writes the meta tags in the language of the page', function () {
    $this->withSession(['language' => 'es'])
        ->get('/about')
        ->assertSee('<meta property="og:locale" content="es_ES">', false)
        ->assertSee('<meta property="og:title" content="Sobre '.config('app.name').'">', false);
});

it('has a single title when there is no SSR', function () {
    expect(substr_count($this->get('/')->getContent(), '<title'))->toBe(1);
});

it('lists only the public pages in the sitemap', function () {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml')
        ->assertSee('<?xml version="1.0" encoding="UTF-8"?>', false)
        ->assertSee('<loc>'.route('root').'</loc>', false)
        ->assertSee('<loc>'.route('about.show').'</loc>', false)
        ->assertDontSee(route('dashboard.show'), false)
        ->assertDontSee(route('login'), false);
});
