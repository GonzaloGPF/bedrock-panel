<?php

namespace App\Services\Minecraft;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The releases of the Bedrock dedicated server, as minecraft.net publishes them: the latest one comes from the
 * endpoint its download page uses, so there is no need to read the page nor to copy its link by hand.
 *
 * @phpstan-type Release array{version: string, url: string}
 */
class ReleaseService
{
    public const string CACHE_KEY = 'minecraft.latest_release';

    /**
     * The latest release for Linux, kept for a while. Null when minecraft.net does not tell it: nothing is kept
     * then, so it is asked again the next time.
     *
     * @return Release|null
     */
    public function latest(): ?array
    {
        /** @var Release|null $release */
        $release = Cache::get(self::CACHE_KEY) ?? $this->fetchLatest();

        if ($release) {
            Cache::put(self::CACHE_KEY, $release, config()->integer('minecraft.release_ttl'));
        }

        return $release;
    }

    /**
     * Whether $version is newer than $installed. The server may tell fewer parts of its version (1.26.52) than a
     * release has (1.26.52.3): only the parts both have are compared then.
     */
    public function isNewer(string $version, string $installed): bool
    {
        $parts = count(explode('.', $installed));

        return version_compare(implode('.', array_slice(explode('.', $version), 0, $parts)), $installed, '>');
    }

    /**
     * The version of a release, from the name of its file (bedrock-server-1.26.66.1.zip).
     */
    public function versionOf(string $url): ?string
    {
        return preg_match('/bedrock-server-([\d.]+)\.zip$/', $url, $matches) ? $matches[1] : null;
    }

    /**
     * @return Release|null
     */
    private function fetchLatest(): ?array
    {
        try {
            $links = Http::acceptJson()->timeout(10)->get(config()->string('minecraft.releases_url'))->throw()->json('result.links');
        } catch (Throwable $exception) { // Whatever goes wrong, the latest release is just not known
            Log::warning('The latest Bedrock release could not be read', ['exception' => $exception->getMessage()]);

            return null;
        }

        $url = collect(is_array($links) ? $links : [])->firstWhere('downloadType', config()->string('minecraft.release_type'))['downloadUrl'] ?? null;
        $version = is_string($url) ? $this->versionOf($url) : null;

        return $version ? ['version' => $version, 'url' => (string) $url] : null;
    }
}
