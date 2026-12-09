<?php

namespace App\Http\Controllers;

use App\Services\SeoService;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * The XML declaration is not in the view: where PHP has short_open_tag on, it reads <?xml as the start of its code
     */
    private const XML_DECLARATION = '<?xml version="1.0" encoding="UTF-8"?>';

    /**
     * The public pages, for the search engines
     */
    public function show(SeoService $seoService): Response
    {
        $urlset = view('sitemap', ['urls' => $seoService->indexableUrls()])->render();

        return response(self::XML_DECLARATION."\n".$urlset)
            ->header('Content-Type', 'application/xml');
    }
}
