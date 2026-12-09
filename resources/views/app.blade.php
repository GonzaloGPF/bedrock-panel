<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="app_url" content="{{ config('app.url') }}">
        <meta name="app_name" content="{{ config('app.name') }}">
        <meta name="app_version" content="{{ Inertia\Inertia::getVersion() }}">
        <meta name="company_name" content="{{ config('app.name') }}">
        <meta name="company_acronym" content="{{ preg_replace('/\b(\w)|./', '$1', config('app.name')) }}">
        <!-- What the search engines index and what a shared link shows ($seo, from SeoService): the server writes it, so the bots read it without running any script -->
        <meta name="description" content="{{ $seo['description'] }}">
        @unless ($seo['indexable'])
        <meta name="robots" content="noindex, nofollow">
        @endunless
        <link rel="canonical" href="{{ $seo['url'] }}">
        <meta property="og:site_name" content="{{ $seo['site_name'] }}">
        <meta property="og:locale" content="{{ $seo['locale'] }}">
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ $seo['url'] }}">
        <meta property="og:title" content="{{ $seo['title'] }}">
        <meta property="og:description" content="{{ $seo['description'] }}">
        <meta property="og:image" content="{{ $seo['image'] }}">
        <meta property="og:image:type" content="image/png">
        <meta property="og:image:width" content="{{ $seo['image_width'] }}">
        <meta property="og:image:height" content="{{ $seo['image_height'] }}">
        <meta property="og:image:alt" content="{{ $seo['image_alt'] }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="theme-color" content="#021b5f">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32x32.png') }}">
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/favicon-16x16.png') }}">
        <link rel="icon" href="{{ asset('images/favicon.ico') }}" sizes="any"><!-- 32×32 -->
        <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}"><!-- 180×180 -->
        <link rel="manifest" href="{{ asset('images/site.webmanifest') }}">

        <!-- The title of the page comes with the head of the SSR: this one is for when there is no SSR, and the script replaces it -->
        @unless (app(Inertia\Ssr\SsrState::class)->setPage($page)->dispatch())
        <title>{{ $seo['title'] }}</title>
        @endunless

        <!-- Fonts (declared in resources/css/fonts.css): the ones the first paint needs, so it does not wait for the stylesheet to ask for them -->
        <link rel="preload" href="{{ asset('fonts/material-symbols-outlined.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/figtree-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>

        <!-- The theme (the one the user chose, or the one of the system), before anything is painted: see the theme store -->
        <script>
            (() => {
                let mode = 'system'
                try { mode = localStorage.getItem('theme') || mode } catch (e) {}
                const dark = mode === 'dark' || (mode !== 'light' && matchMedia('(prefers-color-scheme: dark)').matches)
                document.documentElement.classList.toggle('app-dark', dark)
            })()
        </script>

        <!-- The order of the CSS layers, before the CSS of the application, as PrimeVue sets it in the browser (cssLayer.order in plugins/primevue.js): its styles go below the utilities of Tailwind -->
        <style data-primevue-style-id="layer-order">@layer theme, base, primevue;</style>

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.ts', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
