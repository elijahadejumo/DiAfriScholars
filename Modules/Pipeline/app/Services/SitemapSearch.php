<?php

namespace Modules\Pipeline\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Finds a person's pages on their institution's website using the site's own
 * sitemaps (published for crawlers), so no search engine is needed.
 * Honours robots.txt; sitemap lists are cached for a week per site.
 */
class SitemapSearch
{
    private const MAX_FILES = 40;

    private const MAX_URLS = 300_000;

    private const PROFILE_HINT = '#/(people|person|faculty|staff|profile|profiles|directory|team|experts?|members?|our-people|researchers?|academics?|employees?)/#i';

    public function __construct(private PageCheck $pages) {}

    /** @return list<string> up to $limit page URLs, most likely first */
    public function find(string $host, string $name, int $limit = 3): array
    {
        $parts = array_values(array_filter(explode(' ', Str::lower(Str::ascii(preg_replace('/[^\p{L}\s-]/u', ' ', $name)))), fn ($p) => strlen($p) > 1));
        if (! $parts) {
            return [];
        }
        $surname = end($parts);
        $others = array_slice($parts, 0, -1);

        [$urls, $disallow] = $this->index($host);

        return collect($urls)
            ->filter(fn ($u) => str_contains(Str::lower((string) parse_url($u, PHP_URL_PATH)), $surname))
            ->reject(fn ($u) => $this->disallowed((string) parse_url($u, PHP_URL_PATH), $disallow))
            ->map(function ($u) use ($others) {
                $path = Str::lower((string) parse_url($u, PHP_URL_PATH));
                $score = (preg_match(self::PROFILE_HINT, $path) ? 2 : 0)
                    + collect($others)->filter(fn ($o) => str_contains($path, $o))->count();

                return ['url' => $u, 'score' => $score];
            })
            ->sortByDesc('score')->take($limit)->pluck('url')->values()->all();
    }

    /** @return array{0: list<string>, 1: list<string>} [page URLs, disallowed path prefixes] */
    public function index(string $host): array
    {
        $file = 'sitemaps/'.Str::slug($host).'.json';
        $disk = Storage::disk('local');
        if ($disk->exists($file) && $disk->lastModified($file) > now()->subWeek()->timestamp) {
            return json_decode($disk->get($file), true);
        }

        [$sitemaps, $disallow] = $this->robots($host);
        $sitemaps = $sitemaps ?: ["https://{$host}/sitemap.xml", "https://www.{$host}/sitemap.xml"];

        $urls = [];
        $seen = [];
        $queue = $sitemaps;
        while ($queue && count($seen) < self::MAX_FILES && count($urls) < self::MAX_URLS) {
            $sitemap = array_shift($queue);
            if (isset($seen[$sitemap])) {
                continue;
            }
            $seen[$sitemap] = true;

            $page = $this->pages->fetch($sitemap);
            if ($page['error'] || $page['status'] !== 200) {
                continue;
            }
            $xml = str_ends_with(strtolower((string) parse_url($sitemap, PHP_URL_PATH)), '.gz') ? (@gzdecode($page['body']) ?: '') : $page['body'];
            if (! str_contains($xml, '<loc')) {
                continue;
            }

            preg_match_all('#<loc>\s*(?:<!\[CDATA\[)?\s*([^<\]\s]+)#i', $xml, $m);
            $locs = array_map(fn ($l) => html_entity_decode(trim($l)), $m[1]);
            if (stripos($xml, '<sitemapindex') !== false) {
                array_push($queue, ...$locs);
            } else {
                array_push($urls, ...$locs);
            }
        }

        $result = [array_values(array_unique(array_slice($urls, 0, self::MAX_URLS))), $disallow];
        $disk->put($file, json_encode($result));

        return $result;
    }

    /** @return array{0: list<string>, 1: list<string>} [sitemap URLs, disallowed prefixes for all user agents] */
    private function robots(string $host): array
    {
        $page = $this->pages->fetch("https://{$host}/robots.txt");
        if ($page['error'] || $page['status'] !== 200) {
            $page = $this->pages->fetch("https://www.{$host}/robots.txt");
        }
        if ($page['error'] || $page['status'] !== 200) {
            return [[], []];
        }

        $sitemaps = [];
        $disallow = [];
        $applies = false;
        foreach (preg_split('/\r?\n/', $page['body']) as $line) {
            $line = trim(preg_replace('/#.*$/', '', $line));
            if (! str_contains($line, ':')) {
                continue;
            }
            [$field, $value] = array_map('trim', explode(':', $line, 2));
            match (strtolower($field)) {
                'sitemap' => $sitemaps[] = $value,
                'user-agent' => $applies = $value === '*' || stripos($value, 'diafrischolars') !== false,
                'disallow' => $applies && $value !== '' ? $disallow[] = $value : null,
                default => null,
            };
        }

        return [$sitemaps, $disallow];
    }

    private function disallowed(string $path, array $prefixes): bool
    {
        foreach ($prefixes as $prefix) {
            $pattern = '#^'.str_replace(['\*', '\$'], ['.*', '$'], preg_quote($prefix, '#')).'#';
            if (preg_match($pattern, $path)) {
                return true;
            }
        }

        return false;
    }
}
