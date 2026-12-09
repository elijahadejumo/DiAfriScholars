<?php

namespace Modules\Pipeline\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Scholars\Support\Countries;

/**
 * Reads public committee pages: name, institution, country and, where the
 * page shows them, a photo and an ORCID iD. Understands these layouts:
 *  - researchr (conf.researchr.org, 2027.msrconf.org): profile cards with photos
 *  - USENIX: "Name, <em>Institution</em>"
 *  - photo cards: <figure> with a photo and a caption "Name<br>Institution" (CHI organizers)
 *  - plain lists: "Name (Institution, Country)" or "Name, Institution, Country" (INFOCOM, CHI)
 *
 * A committee seat says nothing about anyone's origin. It only names people
 * worth checking; the African tie must come from ORCID or OpenAlex.
 * Pages are read 2 seconds apart (researchr's robots.txt asks for this).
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
        if (str_contains($url, '/committee/') || ! $this->isResearchr($url)) {
            return [$url];
        }

        $html = $this->get($url);
        $host = parse_url($url, PHP_URL_SCHEME).'://'.parse_url($url, PHP_URL_HOST);
        // Some conferences list their committees on their own domain (pldi27.sigplan.org, 2027.ecoop.org).
        preg_match_all('#href="((?:https?://[^"/]+)?/committee/[^"?\#]+)"#', (string) $html, $m);

        return collect($m[1])
            ->map(fn ($u) => str_starts_with($u, 'http') ? $u : $host.$u)
            ->unique()->values()->all();
    }

    /**
     * @return list<array{name: string, affiliation: string, country: string, profile: string, photo: ?string, committee: string, orcid: ?string}>
     */
    public function members(string $committeeUrl): array
    {
        $html = $this->get($committeeUrl);

        return $html ? $this->parse($html, $committeeUrl) : [];
    }

    /**
     * Everyone listed on a committee page, in the first layout that finds people.
     *
     * @return list<array{name: string, affiliation: string, country: string, profile: string, photo: ?string, committee: string, orcid: ?string}>
     */
    public function parse(string $html, string $pageUrl): array
    {
        $committee = self::text((string) Str::of($html)->match('#<h1[^>]*>(.*?)</h1>#s'))
            ?: self::text((string) Str::of($html)->match('#<title[^>]*>(.*?)</title>#s'))
            ?: $pageUrl;

        foreach (['researchrCards', 'usenixRows', 'photoCards', 'textRows'] as $layout) {
            $people = $this->{$layout}($html, $pageUrl);
            if (count($people) >= 3 || ($layout === 'researchrCards' && $people)) {
                break;
            }
        }

        return collect($people)
            ->filter(fn ($p) => self::looksLikeName($p['name']) && $p['affiliation'] !== '')
            ->map(fn ($p) => $p + [
                'country' => '',
                'profile' => $pageUrl.'#'.Str::slug($p['name']),
                'photo' => null,
                'orcid' => null,
                'committee' => $committee,
            ])
            ->unique(fn ($p) => Str::lower($p['name']).'|'.Str::lower($p['affiliation']))
            ->values()->all();
    }

    /** @return list<array<string, mixed>> */
    private function researchrCards(string $html, string $pageUrl): array
    {
        $out = [];
        preg_match_all('#<a href="(https?://[^"]+/profile/[^"]+)" class="navigate">\s*<div class="media">(.*?)</div></div></a>#s', $html, $blocks, PREG_SET_ORDER);
        foreach ($blocks as [, $profile, $body]) {
            preg_match_all('#<h4 class="media-heading">(.*?)</h4>#s', $body, $h4);
            preg_match('#<img[^>]+src="([^"]*getProfileImage/[^"]+)"#', $body, $img);
            $out[] = [
                'name' => self::text((string) Str::of($body)->match('#<h3 class="media-heading">(.*?)<small#s')),
                'affiliation' => self::text($h4[1][0] ?? ''),
                'country' => self::text($h4[1][1] ?? ''),
                'profile' => $profile,
                // The larger of the two sizes researchr serves, without its cache-busting query.
                'photo' => isset($img[1]) ? preg_replace('#/small-avatar(\?.*)?$#', '/small', $img[1]) : null,
            ];
        }

        return $out;
    }

    /** USENIX conference pages: <div class="field-content">Name, <em>Institution</em></div> */
    private function usenixRows(string $html, string $pageUrl): array
    {
        preg_match_all('#<div class="field-content">([^<]+?),\s*<em>([^<]+)</em>\s*</div>#', $html, $m, PREG_SET_ORDER);

        return array_map(fn ($r) => ['name' => self::text($r[1]), 'affiliation' => self::text($r[2])], $m);
    }

    /** <figure><img src=photo><figcaption>Name (often linked to ORCID)<br>Institution</figcaption></figure> */
    private function photoCards(string $html, string $pageUrl): array
    {
        $out = [];
        preg_match_all('#<figure[^>]*>(.*?)</figure>#s', $html, $figures);
        foreach ($figures[1] as $figure) {
            if (! preg_match('#<img[^>]+src="(https://[^"]+)"#', $figure, $img) || ! preg_match('#<figcaption[^>]*>(.*?)</figcaption>#s', $figure, $caption)) {
                continue;
            }
            $lines = preg_split('#<br\s*/?>#i', $caption[1]);
            if (count($lines) < 2) {
                continue;
            }
            preg_match('#orcid\.org/(\d{4}-\d{4}-\d{4}-\d{3}[\dX])#', $lines[0], $orcid);
            [$affiliation, $country] = $this->splitCountry(self::text($lines[1]));
            $out[] = [
                'name' => self::text($lines[0]),
                'affiliation' => $affiliation,
                'country' => $country,
                'photo' => $img[1],
                'orcid' => $orcid[1] ?? null,
            ];
        }

        return $out;
    }

    /** List items and paragraphs: "Name (Institution, Country)" or "Name, Institution, Country". */
    private function textRows(string $html, string $pageUrl): array
    {
        $out = [];
        preg_match_all('#<(li|p)\b[^>]*>(.*?)</\1>#s', $html, $items);
        foreach ($items[2] as $item) {
            $line = self::text($item);
            if ($line === '' || mb_strlen($line) > 200) {
                continue;
            }
            if (preg_match('#^([^(),]{3,60}?)\s*\((.+)\)$#u', $line, $m)) {
                [$name, $rest] = [$m[1], $m[2]];
            } elseif (preg_match('#^([^(),]{3,60}?)\s*(?:,|\s[–—-]\s)\s*(.+)$#u', $line, $m)) {
                [$name, $rest] = [$m[1], $m[2]];
            } else {
                continue;
            }
            [$affiliation, $country] = $this->splitCountry(trim($rest));
            $out[] = ['name' => trim($name), 'affiliation' => $affiliation, 'country' => $country];
        }

        return $out;
    }

    /**
     * "University of Lisbon, Portugal" becomes ["University of Lisbon", "Portugal"].
     *
     * @return array{0: string, 1: string}
     */
    private function splitCountry(string $text): array
    {
        $parts = array_map('trim', explode(',', $text));
        if (count($parts) >= 2 && self::countryCode(end($parts))) {
            $country = array_pop($parts);

            return [implode(', ', $parts), $country];
        }

        return [$text, ''];
    }

    /** ISO code for a country as committee pages write it ("USA", "UK", "Korea", "Nigeria"). */
    public static function countryCode(string $name): ?string
    {
        static $byName = null;
        $byName ??= array_change_key_case(array_flip(Countries::all()), CASE_LOWER) + [
            'usa' => 'US', 'us' => 'US', 'u.s.a.' => 'US', 'u.s.' => 'US', 'united states of america' => 'US',
            'uk' => 'GB', 'u.k.' => 'GB', 'england' => 'GB', 'scotland' => 'GB', 'wales' => 'GB', 'great britain' => 'GB',
            'korea' => 'KR', 'republic of korea' => 'KR', 'hong kong' => 'HK', 'macau' => 'MO', 'macao' => 'MO',
            'czech republic' => 'CZ', 'turkey' => 'TR', 'the netherlands' => 'NL', 'uae' => 'AE', 'prc' => 'CN',
            'p.r. china' => 'CN', 'ivory coast' => 'CI', "cote d'ivoire" => 'CI', 'dr congo' => 'CD', 'drc' => 'CD',
            'swaziland' => 'SZ', 'russian federation' => 'RU',
        ];

        return $byName[Str::lower(trim($name))] ?? null;
    }

    /** Two to six words that each start with a capital, allowing particles like "van", "de" or "al". */
    public static function looksLikeName(string $name): bool
    {
        if ($name === '' || mb_strlen($name) > 60 || preg_match('/[\d@:;\/|]/', $name)
            || preg_match('/\b(university|universit[éy]|institute|college|committee|chairs?|program|conference|school|laborator(y|ies)|department|research|track|papers?)\b/i', $name)) {
            return false;
        }
        $words = preg_split('/\s+/', $name) ?: [];
        if (count($words) < 2 || count($words) > 6) {
            return false;
        }
        $particles = ['de', 'da', 'das', 'do', 'dos', 'del', 'della', 'di', 'du', 'la', 'le', 'van', 'von', 'der', 'den', 'ter', 'bin', 'binti', 'ibn', 'al', 'el', 'ben', 'y', 'e'];

        return collect($words)->every(fn ($w) => preg_match('/^\p{Lu}/u', $w) || in_array(Str::lower($w), $particles, true));
    }

    private static function text(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', str_replace("\u{A0}", ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5))));
    }

    private function isResearchr(string $url): bool
    {
        $host = (string) parse_url($url, PHP_URL_HOST);

        return $host === 'conf.researchr.org' || str_contains($host, 'researchr')
            || preg_match('/(^|\.)(msrconf\.org|sigplan\.org|ecoop\.org|icse-conferences\.org)$/', $host) === 1;
    }

    /** The personal website listed on a researchr profile, if any. */
    public function homepage(string $profileUrl): ?string
    {
        static $seen = [];
        if (! array_key_exists($profileUrl, $seen)) {
            $html = (string) $this->get($profileUrl);
            preg_match('#Personal website:</span>\s*<a href="(https?://[^"]+)"#', $html, $m);
            $seen[$profileUrl] = $m[1] ?? null;
        }

        return $seen[$profileUrl];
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
