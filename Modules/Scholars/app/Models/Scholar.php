<?php

namespace Modules\Scholars\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Scholars\Enums\OpenTo;
use Modules\Scholars\Enums\TieBasis;
use Modules\Scholars\Enums\Track;
use Modules\Scholars\Support\Countries;
use Modules\Scholars\Support\Disciplines;

class Scholar extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'track' => Track::class,
            'name_alternatives' => 'array',
            'current_evidence' => 'array',
            'tie_countries' => 'array',
            'tie_basis' => 'array',
            'tie_evidence' => 'array',
            'fields' => 'array',
            'disciplines' => 'array',
            'education' => 'array',
            'education_countries' => 'array',
            'open_to' => 'array',
            'links' => 'array',
            'evidence' => 'array',
            'last_verified' => 'date',
            'claimed_by_owner' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected static function booted(): void
    {
        // Derived from education and fields, so they can never drift out of sync.
        static::saving(function (Scholar $s) {
            $s->disciplines = Disciplines::fromFields($s->fields ?? []);
            $s->education_countries = collect($s->education ?? [])->pluck('country')->filter()
                ->map(fn ($c) => strtoupper($c))->unique()->values()->all();
        });
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', 'published');
    }

    /**
     * Apply directory filters. Every filter lives in the query string so
     * searches can be shared, as the guide asks.
     *
     * @param  array{q?: ?string, track?: ?string, discipline?: ?string, field?: ?string, country?: ?string, tie?: ?string, studied?: ?string, open_to?: ?string}  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.trim($term).'%';
                $q->where(fn (Builder $w) => $w
                    ->where('name', 'like', $like)
                    ->orWhere('organization', 'like', $like)
                    ->orWhere('unit', 'like', $like)
                    ->orWhere('rank', 'like', $like)
                    ->orWhere('fields', 'like', $like)
                    ->orWhere('education', 'like', $like));
            })
            ->when(Track::tryFrom((string) ($filters['track'] ?? '')), fn (Builder $q, Track $t) => $q->where('track', $t->value))
            ->when(Disciplines::isValid($filters['discipline'] ?? null) ? $filters['discipline'] : null, fn (Builder $q, string $d) => $q->whereJsonContains('disciplines', $d))
            ->when($filters['field'] ?? null, fn (Builder $q, string $f) => $q->whereJsonContains('fields', $f))
            ->when($filters['country'] ?? null, fn (Builder $q, string $c) => $q->where('country', strtoupper($c)))
            ->when($filters['tie'] ?? null, fn (Builder $q, string $c) => $q->whereJsonContains('tie_countries', strtoupper($c)))
            ->when($filters['studied'] ?? null, fn (Builder $q, string $c) => $q->whereJsonContains('education_countries', strtoupper($c)))
            ->when(OpenTo::tryFrom((string) ($filters['open_to'] ?? '')), fn (Builder $q, OpenTo $o) => $q->whereJsonContains('open_to', $o->value));
    }

    /** The photo to show: an approved upload stored here, else a linked photo, else null (avatar). */
    protected function photo(): Attribute
    {
        return Attribute::get(fn () => $this->photo_path
            ? Storage::disk('public')->url($this->photo_path)
            : ($this->photo_url ?: null));
    }

    protected function countryName(): Attribute
    {
        return Attribute::get(fn () => Countries::name($this->country));
    }

    /** @return list<string> */
    protected function tieCountryNames(): Attribute
    {
        return Attribute::get(fn () => array_map(Countries::name(...), $this->tie_countries ?? []));
    }

    protected function initials(): Attribute
    {
        return Attribute::get(function () {
            $parts = preg_split('/\s+/', trim($this->name)) ?: [];

            return Str::upper(Str::substr($parts[0] ?? '', 0, 1).Str::substr(end($parts) ?: '', 0, 1));
        });
    }

    /** @return list<OpenTo> */
    public function openToSignals(): array
    {
        return array_values(array_filter(array_map(OpenTo::tryFrom(...), $this->open_to ?? [])));
    }

    /** @return list<TieBasis> */
    public function tieBases(): array
    {
        return array_values(array_filter(array_map(TieBasis::tryFrom(...), $this->tie_basis ?? [])));
    }

    /**
     * Evidence entries in key order, each with its key attached.
     *
     * @return list<array{key: string, url: string, supports: string, quote: string, retrieved: string}>
     */
    public function sources(): array
    {
        return collect($this->evidence ?? [])
            ->map(fn (array $e, string $key) => ['key' => $key] + $e)
            ->values()
            ->all();
    }
}
