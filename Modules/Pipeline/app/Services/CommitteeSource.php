<?php

namespace Modules\Pipeline\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Reads public committee pages of conferences hosted on researchr
 * (conf.researchr.org and sites like 2026.msrconf.org): name, institution,
 * country, profile link and the photo the person uploaded to their profile.
 *
 * A committee seat says nothing about anyone's origin. It only names people
 * worth checking; the African tie must come from OpenAlex or ORCID.
 * Their robots.txt asks for 2 seconds between requests, which we keep.
 */
class CommitteeSource
{
    private const DELAY_MS = 2000;

    private static float $lastRequest = 0;

    /**
     * Committee page URLs listed on a conference home page, or the URL itself
     * when it already is a committee page.
     *
     * @return list<string>
     */
    public function committeeUrls(string $url): array
    {
        if (str_contains($url, '/committee/')) {
            return [$url];
        }

        $html = $this->get($url);
        $host = parse_url($url, PHP_URL_SCHEME).'://'.parse_url($url, PHP_URL_HOST);
        preg_match_all('#href="((?:'.preg_quote($host, '#').')?/committee/[^"?\#]+)"#', (string) $html, $m);

        return collect($m[1])
            ->map(fn ($u) => str_starts_with($u, 'http') ? $u : $host.$u)
            ->unique()->values()->all();
    }

    /**
     * @return list<array{name: string, affiliation: string, country: string, profile: string, photo: ?string, committee: string}>
     */
    public function members(string $committeeUrl): array
    {
        $html = $this->get($committeeUrl);
        if (! $html) {
            return [];
        }

        $committee = trim(html_entity_decode(strip_tags((string) Str::of($html)->match('#<h1[^>]*>(.*?)</h1>#s')))) ?: $committeeUrl;
        $out = [];

        preg_match_all('#<a href="(https?://[^"]+/profile/[^"]+)" class="navigate">\s*<div class="media">(.*?)</div></div></a>#s', $html, $blocks, PREG_SET_ORDER);
        foreach ($blocks as [, $profile, $body]) {
            $name = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) Str::of($body)->match('#<h3 class="media-heading">(.*?)<small#s')))));
            preg_match_all('#<h4 class="media-heading">(.*?)</h4>#s', $body, $h4);
            $affiliation = trim(html_entity_decode(strip_tags($h4[1][0] ?? '')));
            $country = trim(html_entity_decode(strip_tags($h4[1][1] ?? '')));
            preg_match('#<img[^>]+src="([^"]*getProfileImage/[^"]+)"#', $body, $img);

            if ($name === '') {
                continue;
            }
            $out[] = [
                'name' => $name,
                'affiliation' => $affiliation,
                'country' => $country,
                'profile' => $profile,
                // The larger of the two sizes researchr serves, without its cache-busting query.
                'photo' => isset($img[1]) ? preg_replace('#/small-avatar(\?.*)?$#', '/small', $img[1]) : null,
                'committee' => $committee,
            ];
        }

        return $out;
    }

    /** The personal website listed on a researchr profile, if any. */
    public function homepage(string $profileUrl): ?string
    {
        $html = (string) $this->get($profileUrl);
        preg_match('#Personal website:</span>\s*<a href="(https?://[^"]+)"#', $html, $m);

        return $m[1] ?? null;
    }

    private function get(string $url): ?string
    {
        $wait = self::DELAY_MS - (int) ((microtime(true) - self::$lastRequest) * 1000);
        if ($wait > 0 && ! app()->runningUnitTests()) {
            usleep($wait * 1000);
        }
        self::$lastRequest = microtime(true);

        $response = Http::withUserAgent(config('pipeline.user_agent'))->timeout(30)->retry(2, 3000, throw: false)->get($url);

        return $response->successful() ? $response->body() : null;
    }
}
