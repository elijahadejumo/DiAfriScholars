<?php

namespace Modules\Pipeline\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Scholars\Models\Scholar;
use Modules\Scholars\Support\Countries;
use Modules\Scholars\Support\Disciplines;

class Lead extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'current' => 'array',
            'african_ties' => 'array',
            'education' => 'array',
            'employment' => 'array',
            'fields' => 'array',
            'disciplines' => 'array',
            'checks' => 'array',
            'raw' => 'array',
            'is_self' => 'boolean',
            'enriched_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(fn (Lead $l) => $l->disciplines = Disciplines::fromFields($l->fields ?? []));
    }

    public function scholar(): BelongsTo
    {
        return $this->belongsTo(Scholar::class);
    }

    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereIn('status', ['new', 'deferred']);
    }

    /** Education entries from ORCID that are in an African country. */
    public function africanEducation(): array
    {
        return array_values(array_filter($this->education ?? [], fn ($e) => Countries::isAfrican($e['country'] ?? null)));
    }

    /** The current role from ORCID: an employment with no end date, outside Africa. */
    public function currentEmployment(): ?array
    {
        foreach ($this->employment ?? [] as $e) {
            if (empty($e['end']) && ! Countries::isAfrican($e['country'] ?? null)) {
                return $e;
            }
        }

        return null;
    }
}
