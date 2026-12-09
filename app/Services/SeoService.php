<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;

class SeoService
{
    /**
     * The meta tags of a page: what the search engines index, and what its link shows when it is shared. Only the
     * public pages (config seo.indexable_routes) have their own title and description, and are indexed.
     *
     * @return array{title: string, description: string, url: string, site_name: string, locale: string, indexable: bool, image: string, image_alt: string, image_width: int, image_height: int}
     */
    public function meta(Request $request): array
    {
        $appName = (string) config('app.name');
        $route = $request->route()?->getName();
        $indexable = $this->isIndexable($route);
        $page = "seo.pages.{$route}";

        return [
            'title' => $indexable && Lang::has("{$page}.title") ? __("{$page}.title", ['app' => $appName]) : $appName,
            'description' => $indexable && Lang::has("{$page}.description") ? __("{$page}.description", ['app' => $appName]) : __('seo.description'),
            'url' => rtrim((string) config('app.url'), '/').$request->getPathInfo(),
            'site_name' => $appName,
            'locale' => __('seo.locale'),
            'indexable' => $indexable,
            'image' => asset((string) config('seo.image.path')),
            'image_alt' => __('seo.image_alt', ['app' => $appName]),
            'image_width' => (int) config('seo.image.width'),
            'image_height' => (int) config('seo.image.height'),
        ];
    }

    /**
     * The addresses of the public pages, the ones the sitemap lists
     *
     * @return list<string>
     */
    public function indexableUrls(): array
    {
        return array_map(fn (string $route) => route($route), $this->indexableRoutes());
    }

    public function isIndexable(?string $route): bool
    {
        return $route !== null && in_array($route, $this->indexableRoutes(), true);
    }

    /**
     * @return list<string>
     */
    private function indexableRoutes(): array
    {
        return config('seo.indexable_routes');
    }
}
