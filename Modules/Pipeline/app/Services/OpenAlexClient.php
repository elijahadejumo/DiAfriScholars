<?php

namespace Modules\Pipeline\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/** Read-only OpenAlex client: cursor paging, field selection, backoff on 429/5xx. */
class OpenAlexClient
{
    private const BASE = 'https://api.openalex.org';

    public const AUTHOR_FIELDS = 'id,orcid,display_name,display_name_alternatives,works_count,last_known_institutions,affiliations,topics';

    private function http(): PendingRequest
    {
        return Http::baseUrl(self::BASE)
            ->withUserAgent(config('pipeline.user_agent'))
            ->acceptJson()
            ->timeout(30)
            ->retry(4, fn (int $attempt) => 1000 * 2 ** $attempt, fn ($e) => in_array(optional($e->response ?? null)->status(), [429, 500, 502, 503, 504], true), throw: false);
    }

    private function auth(array $query): array
    {
        return array_filter($query + ['api_key' => config('pipeline.openalex_api_key')]);
    }

    /**
     * One page of institutions.
     *
     * @return array{results: array<int, array<string, mixed>>, next_cursor: ?string, count: int}
     */
    public function institutions(string $filter, string $cursor = '*'): array
    {
        $response = $this->http()->get('/institutions', $this->auth([
            'filter' => $filter,
            'select' => 'display_name,display_name_alternatives,country_code,international',
            'per_page' => 200,
            'cursor' => $cursor,
        ]));
        $response->throw();

        return [
            'results' => $response->json('results') ?? [],
            'next_cursor' => $response->json('meta.next_cursor'),
            'count' => (int) $response->json('meta.count'),
        ];
    }

    /**
     * One page of authors.
     *
     * @return array{results: array<int, array<string, mixed>>, next_cursor: ?string, count: int}
     */
    public function authors(string $filter, string $cursor = '*', int $perPage = 200): array
    {
        $response = $this->http()->get('/authors', $this->auth([
            'filter' => $filter,
            'select' => self::AUTHOR_FIELDS,
            'per_page' => $perPage,
            'cursor' => $cursor,
        ]))->throw();

        return [
            'results' => $response->json('results', []),
            'next_cursor' => $response->json('meta.next_cursor'),
            'count' => (int) $response->json('meta.count', 0),
        ];
    }

    /**
     * Authors whose name matches, best matches first.
     *
     * @return list<array<string, mixed>>
     */
    public function search(string $name, int $perPage = 10): array
    {
        $response = $this->http()->get('/authors', $this->auth([
            'search' => $name,
            'select' => self::AUTHOR_FIELDS,
            'per_page' => $perPage,
        ]));

        return $response->successful() ? $response->json('results', []) : [];
    }

    /** @return array<string, mixed>|null */
    public function author(string $id): ?array
    {
        $response = $this->http()->get('/authors/'.self::shortId($id), $this->auth(['select' => self::AUTHOR_FIELDS]));

        return $response->successful() ? $response->json() : null;
    }

    /**
     * Name lookup for the contribution form.
     *
     * @return list<array{openalex: string, name: string, hint: ?string, orcid: ?string, works: ?int}>
     */
    public function autocomplete(string $q): array
    {
        $response = $this->http()->timeout(6)->get('/autocomplete/authors', $this->auth(['q' => $q]));
        if (! $response->successful()) {
            return [];
        }

        return collect($response->json('results', []))->take(6)->map(fn ($r) => [
            'openalex' => self::shortId($r['id']),
            'name' => $r['display_name'],
            'hint' => $r['hint'] ?? null,
            'orcid' => self::orcid($r['external_id'] ?? null),
            'works' => $r['works_count'] ?? null,
        ])->all();
    }

    public static function shortId(?string $id): ?string
    {
        return $id ? basename($id) : null;
    }

    public static function orcid(?string $url): ?string
    {
        return $url && preg_match('/(\d{4}-\d{4}-\d{4}-\d{3}[\dX])/', $url, $m) ? $m[1] : null;
    }
}
