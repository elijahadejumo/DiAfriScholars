<?php

namespace Modules\Pipeline\Services;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Support\Str;
use Modules\Scholars\Support\Countries;

/**
 * Looks for an African tie that a researcher states on their own website:
 * a degree or job at an African institution ("BSc, University of Port Harcourt"),
 * or being born or raised in an African country. Reads the homepage and at most
 * two "About" or "CV" pages on the same site.
 *
 * The page must carry the person's surname in its title or main heading, so a
 * lab page that lists other people cannot be attributed to them. The exact line
 * found is kept as the quote a reviewer checks.
 */
class HomepageTies
{
    private const EDUCATION = '/\b(b\.?\s?sc|bsc|b\.?\s?eng|beng|b\.?\s?tech|btech|bachelor\w*|m\.?\s?sc|msc|m\.?\s?eng|meng|m\.?\s?tech|mphil|master\w*|ph\.?\s?d|doctora\w*|degree|diploma|graduat\w*|alumn\w*|studied|undergrad\w*|education|hnd)\b/i';

    private const BIRTH = '/\b(born (and raised )?in|grew up in|raised in|native of|hails? from|originally from)\b/i';

    private const JOB = '/\b(lecturer|professor|faculty|research (assistant|fellow|scientist)|researcher|engineer|developer|intern(ship)?|worked)\b/i';

    /** Sites that are not someone's own page, or that forbid automated access. */
    private const SKIP = '#linkedin\.|scholar\.google\.|researchgate\.|twitter\.|//x\.com|facebook\.|orcid\.org|scopus\.|publons|webofscience|dblp\.|//github\.com|youtube\.|instagram\.#i';

    public function __construct(private PageCheck $pages, private AfricanInstitutions $institutions) {}

    /**
     * @param  list<string>  $urls  the person's own pages, best first
     * @return array{url: string, quote: string, context: string, country: string, institution: ?string, basis: string}|null
     */
    public function find(string $name, array $urls): ?array
    {
        $urls = collect($urls)->filter()->unique()->reject(fn ($u) => preg_match(self::SKIP, $u))->take(2);

        foreach ($urls as $url) {
            $page = $this->pages->fetch($url);
            if ($page['error'] || $page['status'] !== 200 || ! $this->isTheirPage($page['body'], $name)) {
                continue;
            }
            if ($tie = $this->scan($page['body'])) {
                return $tie + ['url' => $page['final_url']];
            }
            foreach ($this->subpages($page['body'], (string) $page['final_url']) as $sub) {
                $subpage = $this->pages->fetch($sub);
                if (! $subpage['error'] && $subpage['status'] === 200 && ($tie = $this->scan($subpage['body']))) {
                    return $tie + ['url' => (string) $subpage['final_url']];
                }
            }
        }

        return null;
    }

    /**
     * The strongest tie stated on a page: a degree or birth before a job.
     *
     * @return array{quote: string, context: string, country: string, institution: ?string, basis: string}|null
     */
    public function scan(string $html): ?array
    {
        $lines = self::lines($html);
        $found = [];

        foreach ($lines as $i => $line) {
            $institution = $this->institutions->find($line);
            $named = self::countryIn($line);
            // "…, Gaithersburg, USA": a line that names only a country outside Africa is about somewhere else.
            if ($institution && ! $named && self::namesCountryOutsideAfrica($line)) {
                $institution = null;
            }
            $country = $institution['country'] ?? $named;
            if (! $country) {
                continue;
            }
            $window = implode(' · ', array_slice($lines, max(0, $i - 2), 5));

            $basis = match (true) {
                ! $institution && (bool) preg_match(self::BIRTH, $line) => 'birth_or_upbringing',
                // A country name alone needs the degree on the same line; an institution may have it on a nearby line.
                (bool) preg_match(self::EDUCATION, $institution ? $window : $line) => 'education',
                $institution && (bool) preg_match(self::JOB, $window) => 'affiliation_history',
                default => null,
            };
            if ($basis) {
                $found[] = [
                    'quote' => Str::limit($line, 300, ''),
                    'context' => Str::limit($window, 500),
                    'country' => $country,
                    'institution' => $institution['name'] ?? null,
                    'basis' => $basis,
                ];
            }
        }

        return collect($found)->sortBy(fn ($t) => $t['basis'] === 'affiliation_history' ? 1 : 0)->first();
    }

    /** The African country named on a line after "in", "of", "from" or a comma ("University of Ilorin, Nigeria"). */
    public static function countryIn(string $line): ?string
    {
        static $patterns = null;
        if ($patterns === null) {
            $names = collect(Countries::african())->mapWithKeys(fn ($n, $c) => [Str::lower(Str::ascii($n)) => $c])->all() + [
                'ivory coast' => 'CI', 'cote d ivoire' => 'CI', 'democratic republic of the congo' => 'CD', 'dr congo' => 'CD', 'drc' => 'CD',
                'republic of the congo' => 'CG', 'congo' => 'CD', 'swaziland' => 'SZ', 'eswatini' => 'SZ', 'cape verde' => 'CV',
                'the gambia' => 'GM', 'sao tome and principe' => 'ST',
            ];
            uksort($names, fn ($a, $b) => strlen($b) <=> strlen($a));
            $patterns = $names;
        }

        $text = ' '.trim(preg_replace('/[^a-z0-9,]+/', ' ', str_replace('papua new guinea', '', Str::lower(Str::ascii($line))))).' ';
        foreach ($patterns as $name => $code) {
            $name = preg_replace('/[^a-z0-9]+/', ' ', $name);
            if (preg_match('/(,|\bin|\bof|\bfrom)\s+(the\s+)?'.preg_quote($name, '/').'\b/', $text)) {
                return $code;
            }
        }

        return null;
    }

    private static function namesCountryOutsideAfrica(string $line): bool
    {
        foreach (preg_split('/[,;()·|]+/', $line) as $part) {
            $code = CommitteeSource::countryCode(trim(preg_replace('/[\d–-]+/u', '', $part)));
            if ($code && ! Countries::isAfrican($code)) {
                return true;
            }
        }

        return false;
    }

    /** Text lines of a page, split at block elements and long sentences. */
    public static function lines(string $html): array
    {
        $html = preg_replace('#<(script|style|noscript|svg)\b.*?</\1>#is', ' ', $html);
        $html = preg_replace('#<(br|/p|/li|/div|/h[1-6]|/tr|/td|/th|/dt|/dd|/section|/article|/header)\b[^>]*>#i', "\n", (string) $html);
        $text = str_replace("\u{A0}", ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5));

        return collect(preg_split('/\n+/', $text))
            ->flatMap(fn ($l) => mb_strlen($l) > 300 ? preg_split('/(?<=[.;])\s+(?=[A-Z])/u', $l) : [$l])
            ->map(fn ($l) => trim(preg_replace('/\s+/u', ' ', $l)))
            ->filter(fn ($l) => $l !== '')
            ->values()->all();
    }

    private function isTheirPage(string $html, string $name): bool
    {
        preg_match('#<title[^>]*>(.*?)</title>#is', $html, $title);
        preg_match('#<h1[^>]*>(.*?)</h1>#is', $html, $h1);
        $heading = ' '.AfricanInstitutions::normalize(strip_tags(($title[1] ?? '').' '.($h1[1] ?? ''))).' ';
        $words = explode(' ', AfricanInstitutions::normalize($name));
        $surname = (string) end($words);

        return strlen($surname) >= 2 && str_contains($heading, ' '.$surname.' ');
    }

    /** @return list<string> same-site About, Bio or CV pages (HTML only) */
    private function subpages(string $html, string $base): array
    {
        $host = parse_url($base, PHP_URL_HOST);
        preg_match_all('#<a\b[^>]*href="([^"\#]+)"[^>]*>(.*?)</a>#is', $html, $links, PREG_SET_ORDER);

        return collect($links)
            ->filter(fn ($l) => preg_match('/\b(about|bio|cv|resume|vita|education|background)\b/i', strip_tags($l[2]).' '.$l[1]))
            ->map(fn ($l) => (string) UriResolver::resolve(new Uri($base), new Uri(html_entity_decode($l[1]))))
            ->filter(fn ($u) => parse_url($u, PHP_URL_HOST) === $host && ! preg_match('/\.(pdf|docx?|png|jpe?g)(\?|$)/i', $u) && $u !== $base)
            ->unique()->take(2)->values()->all();
    }
}
