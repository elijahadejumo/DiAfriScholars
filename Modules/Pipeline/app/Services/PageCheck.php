<?php

namespace Modules\Pipeline\Services;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Fetches a public page and reports whether a person's name (and optionally a
 * quote) appears on it. URLs come from the public, so only public http(s)
 * hosts are fetched, and every redirect hop is re-checked (no SSRF).
 */
class PageCheck
{
    private const MAX_REDIRECTS = 4;

    private const MAX_BYTES = 3_000_000;

    /**
     * @return array{url: string, ok: bool, status: ?int, final_url: ?string, title: ?string, name_found: bool, quote_found: ?bool, error: ?string, checked_at: string}
     */
    public function check(string $url, string $name, ?string $quote = null): array
    {
        $result = ['url' => $url, 'ok' => false, 'status' => null, 'final_url' => null, 'title' => null,
            'name_found' => false, 'quote_found' => null, 'error' => null, 'checked_at' => now()->toIso8601String()];

        $page = $this->fetch($url);
        if ($page['error']) {
            return ['error' => $page['error']] + $result;
        }

        $text = self::normalize(html_entity_decode(strip_tags(preg_replace('#<(script|style)\b.*?</\1>#is', ' ', $page['body']))));
        preg_match('#<title[^>]*>(.*?)</title>#is', $page['body'], $t);

        return array_merge($result, [
            'ok' => $page['status'] >= 200 && $page['status'] < 300,
            'status' => $page['status'],
            'final_url' => $page['final_url'],
            'title' => isset($t[1]) ? Str::limit(trim(html_entity_decode($t[1])), 140) : null,
            'name_found' => self::nameOnPage($name, $text),
            'quote_found' => $quote ? str_contains($text, self::normalize($quote)) : null,
        ]);
    }

    /**
     * Fetch a public page safely: public hosts only, pinned to the validated
     * IP, every redirect re-checked, body capped.
     *
     * @return array{status: ?int, body: string, final_url: ?string, error: ?string}
     */
    public function fetch(string $url): array
    {
        try {
            $current = $url;
            for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
                if ($reason = self::unsafe($current)) {
                    return ['status' => null, 'body' => '', 'final_url' => null, 'error' => $reason];
                }

                // Pin the connection to the address just validated, so DNS cannot change between check and fetch.
                $host = parse_url($current, PHP_URL_HOST);
                $port = parse_url($current, PHP_URL_PORT) ?: (str_starts_with(strtolower($current), 'https') ? 443 : 80);
                $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
                if (self::unsafeIp($ip)) {
                    return ['status' => null, 'body' => '', 'final_url' => null, 'error' => 'Private or reserved address'];
                }

                $response = Http::withUserAgent(config('pipeline.user_agent'))
                    ->withOptions(['allow_redirects' => false, 'curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"]]])
                    ->timeout(12)
                    ->get($current);

                if ($response->redirect() && ($location = $response->header('Location'))) {
                    $current = (string) UriResolver::resolve(new Uri($current), new Uri($location));

                    continue;
                }

                return ['status' => $response->status(), 'body' => Str::substr((string) $response->body(), 0, self::MAX_BYTES), 'final_url' => $current, 'error' => null];
            }

            return ['status' => null, 'body' => '', 'final_url' => null, 'error' => 'Too many redirects'];
        } catch (Throwable $e) {
            return ['status' => null, 'body' => '', 'final_url' => null, 'error' => Str::limit($e->getMessage(), 160)];
        }
    }

    /** Null when the URL may be fetched, otherwise the reason it may not. */
    public static function unsafe(string $url): ?string
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = $parts['host'] ?? null;

        if (! in_array($scheme, ['http', 'https'], true) || ! $host) {
            return 'Only http(s) links can be checked';
        }
        if (isset($parts['port']) && ! in_array((int) $parts['port'], [80, 443], true)) {
            return 'Non-standard port';
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return 'Links with credentials are not allowed';
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if (! $ips) {
            return 'Host could not be resolved';
        }
        foreach ($ips as $ip) {
            if (self::unsafeIp($ip)) {
                return 'Private or reserved address';
            }
        }

        return null;
    }

    private static function unsafeIp(string $ip): bool
    {
        return ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }

    public static function normalize(string $text): string
    {
        return Str::of(Str::ascii($text))->lower()->replaceMatches('/\s+/', ' ')->trim()->value();
    }

    /** The surname and at least one other name part must appear on the page. */
    public static function nameOnPage(string $name, string $normalizedText): bool
    {
        $parts = array_values(array_filter(explode(' ', self::normalize(preg_replace('/[^\p{L}\s-]/u', ' ', $name))), fn ($p) => strlen($p) > 1));
        if (! $parts) {
            return false;
        }
        $surname = end($parts);
        $others = array_slice($parts, 0, -1);

        return str_contains($normalizedText, $surname)
            && ($others === [] || collect($others)->contains(fn ($p) => str_contains($normalizedText, $p)));
    }
}
