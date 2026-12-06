<?php

namespace Modules\Pipeline\Services;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Suggests photo LINKS for a reviewer to choose from. Nothing is downloaded or
 * stored: the site later shows the chosen image from its original address.
 *
 * Sources, best first:
 * 1. Wikidata image (P18) for the person's ORCID iD: Wikimedia Commons, openly licensed.
 * 2. The person's own pages (role page, homepage, pages listed on ORCID, and
 *    their page found in the institution's sitemap): og:image, or an <img>
 *    whose alt text or file name contains their surname.
 */
class PhotoFinder
{
    public function __construct(private PageCheck $pages, private InstitutionDomain $domains, private SitemapSearch $sitemaps) {}

    /**
     * @param  list<string>  $pageUrls
     * @return list<array{url: string, source: string, label: string}>
     */
    public function candidates(string $name, ?string $orcid, array $pageUrls, ?string $organization = null, ?string $ror = null): array
    {
        $found = [];

        if ($orcid && ($wikidata = $this->fromWikidata($orcid))) {
            $found[] = $wikidata;
        }

        if ($orcid) {
            $pageUrls = array_merge($pageUrls, $this->orcidPages($orcid));
        }

        // Their page on the institution's own website, found through its sitemap.
        if (($organization || $ror) && ($host = $this->domains->for($ror, $organization))) {
            $pageUrls = array_merge($pageUrls, $this->sitemaps->find($host, $name));
        }

        foreach (array_slice(array_unique(array_filter($pageUrls)), 0, 6) as $page) {
            foreach ($this->fromPage($page, $name) as $c) {
                $found[] = $c;
            }
        }

        return collect($found)->unique('url')->take(8)->values()->all();
    }

    /**
     * Wikidata photos for many ORCID iDs at once (one query per 200).
     *
     * @param  list<string>  $orcids
     * @return array<string, array{url: string, source: string}> orcid => photo
     */
    public function wikidataBatch(array $orcids): array
    {
        $out = [];
        foreach (array_chunk(array_values(array_unique(array_filter($orcids))), 200) as $chunk) {
            $values = implode(' ', array_map(fn ($o) => '"'.addslashes($o).'"', $chunk));
            try {
                $rows = Http::withUserAgent(config('pipeline.user_agent'))->acceptJson()->timeout(60)->asForm()
                    ->post('https://query.wikidata.org/sparql', [
                        'query' => "SELECT ?orcid ?item ?img WHERE { VALUES ?orcid { {$values} } ?item wdt:P496 ?orcid ; wdt:P18 ?img . }",
                        'format' => 'json',
                    ])->json('results.bindings') ?? [];
            } catch (Throwable) {
                continue;
            }
            foreach ($rows as $row) {
                $out[$row['orcid']['value']] ??= [
                    'url' => preg_replace('#^http://#', 'https://', $row['img']['value']).'?width=480',
                    'source' => $row['item']['value'],
                ];
            }
        }

        return $out;
    }

    /**
     * Web pages the person lists on their own ORCID record (homepage, staff page, lab page).
     *
     * @return list<string>
     */
    public function orcidPages(string $orcid): array
    {
        try {
            $urls = Http::withUserAgent(config('pipeline.user_agent'))->acceptJson()->timeout(15)
                ->get("https://pub.orcid.org/v3.0/{$orcid}/researcher-urls")->json('researcher-url') ?? [];
        } catch (Throwable) {
            return [];
        }

        return collect($urls)->pluck('url.value')->filter()
            // Social and profile aggregators rarely carry a usable photo, and some forbid automated access.
            ->reject(fn ($u) => preg_match('#linkedin\.|scholar\.google\.|researchgate\.|twitter\.|x\.com|facebook\.|orcid\.org|scopus\.|publons|webofscience#i', $u))
            ->values()->all();
    }

    /**
     * The best photo we can attach without a human picking: Commons via Wikidata,
     * or an image on the person's own pages whose caption or file name has their surname.
     *
     * @param  list<string>  $pageUrls
     * @return array{url: string, source: string, label: string, confident: bool}|null
     */
    public function confident(string $name, ?string $orcid, array $pageUrls = [], ?string $organization = null, ?string $ror = null): ?array
    {
        return collect($this->candidates($name, $orcid, $pageUrls, $organization, $ror))->first(fn ($c) => $c['confident'] ?? false);
    }

    /** @return array{url: string, source: string, label: string, confident: bool}|null */
    public function fromWikidata(string $orcid): ?array
    {
        try {
            $query = 'SELECT ?item ?img WHERE { ?item wdt:P496 "'.addslashes($orcid).'" ; wdt:P18 ?img . } LIMIT 1';
            $row = Http::withUserAgent(config('pipeline.user_agent'))->acceptJson()->timeout(15)
                ->get('https://query.wikidata.org/sparql', ['query' => $query, 'format' => 'json'])
                ->json('results.bindings.0');
        } catch (Throwable) {
            return null;
        }

        if (! isset($row['img']['value'])) {
            return null;
        }

        // Commons "Special:FilePath" URL, resized server-side to a sensible width.
        $url = preg_replace('#^http://#', 'https://', $row['img']['value']).'?width=480';

        return ['url' => $url, 'source' => $row['item']['value'], 'label' => 'Wikimedia Commons (openly licensed)', 'confident' => true];
    }

    /** @return list<array{url: string, source: string, label: string}> */
    public function fromPage(string $pageUrl, string $name): array
    {
        $page = $this->pages->fetch($pageUrl);
        if ($page['error'] || ! $page['body']) {
            return [];
        }

        $html = $page['body'];
        $base = new Uri($page['final_url'] ?? $pageUrl);
        $surname = Str::lower(Str::ascii(Str::afterLast(trim($name), ' ')));
        $host = parse_url($pageUrl, PHP_URL_HOST);
        $out = [];

        $add = function (string $src, string $label, bool $confident) use (&$out, $base, $pageUrl) {
            $src = html_entity_decode(trim($src));
            if ($src === '' || str_starts_with($src, 'data:')) {
                return;
            }
            $abs = (string) UriResolver::resolve($base, new Uri($src));
            if (! str_starts_with($abs, 'https://') || preg_match('/\.svg($|\?)|logo|icon|sprite|banner|placeholder|default[-_]?(avatar|user)/i', $abs)) {
                return;
            }
            $out[] = ['url' => $abs, 'source' => $pageUrl, 'label' => $label, 'confident' => $confident];
        };

        // Images the page itself declares as its preview picture.
        if (preg_match_all('#<meta[^>]+(?:property|name)=["\'](?:og:image|twitter:image)["\'][^>]*>#i', $html, $metas)) {
            foreach ($metas[0] as $tag) {
                if (preg_match('#content=["\']([^"\']+)#i', $tag, $m)) {
                    $add($m[1], 'Preview image on '.$host, false);
                }
            }
        }

        // Images whose alt text or file name mentions the person.
        if ($surname !== '' && preg_match_all('#<img\b[^>]*>#i', $html, $imgs)) {
            foreach ($imgs[0] as $tag) {
                preg_match('#\bsrc=["\']([^"\']+)#i', $tag, $src);
                preg_match('#\balt=["\']([^"\']*)#i', $tag, $alt);
                $haystack = Str::lower(Str::ascii(($alt[1] ?? '').' '.($src[1] ?? '')));
                if (isset($src[1]) && str_contains($haystack, $surname)) {
                    $add($src[1], 'Photo on '.$host, true);
                }
            }
        }

        return $out;
    }
}
