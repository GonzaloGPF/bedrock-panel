<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Indexable routes
    |--------------------------------------------------------------------------
    |
    | The public pages: the search engines index them and the sitemap lists them, with the title and the description
    | of lang/{locale}/seo.php. Every other page (the login, the private area...) tells them not to index it.
    |
    */

    'indexable_routes' => ['root', 'about.show'],

    /*
    |--------------------------------------------------------------------------
    | Image
    |--------------------------------------------------------------------------
    |
    | What the links show when they are shared: 1200×630, the size the social networks show large.
    |
    */

    'image' => [
        'path' => 'images/og-image.png',
        'width' => 1200,
        'height' => 630,
    ],

];
