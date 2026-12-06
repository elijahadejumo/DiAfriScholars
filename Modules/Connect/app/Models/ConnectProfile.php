<?php

namespace Modules\Connect\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Scholars\Enums\OpenTo;
use Modules\Scholars\Models\Scholar;

class ConnectProfile extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'open_to' => 'array',
            'paused' => 'boolean',
            'renewed_at' => 'datetime',
            'expires_at' => 'datetime',
            'hidden_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Keep the public copy on the scholar record in step, so the directory
        // filter, counts and open data always match what the researcher set.
        static::saved(fn (ConnectProfile $p) => $p->syncScholar());
        static::deleted(fn (ConnectProfile $p) => $p->scholar?->update(['open_to' => []]));
    }

    public function scholar(): BelongsTo
    {
        return $this->belongsTo(Scholar::class);
    }

    /** Shown publicly: at least one signal, not paused, not hidden, not expired. */
    #[Scope]
    protected function live(Builder $query): void
    {
        $query->where('paused', false)
            ->whereNull('hidden_at')
            ->where('expires_at', '>', now())
            ->whereJsonLength('open_to', '>', 0);
    }

    public function isLive(): bool
    {
        return ! $this->paused && ! $this->hidden_at && $this->expires_at->isFuture() && $this->signals() !== [];
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /** @return list<OpenTo> */
    public function signals(): array
    {
        return array_values(array_filter(array_map(OpenTo::tryFrom(...), $this->open_to ?? [])));
    }

    /** Start a new 12-month period from now. */
    public function renew(): static
    {
        $this->renewed_at = now();
        $this->expires_at = now()->addMonths((int) config('connect.months', 12));

        return $this;
    }

    /** Take expired entries off public profiles. Cheap; runs daily and on the Connect page. */
    public static function syncExpired(): int
    {
        $due = static::where('expires_at', '<=', now())
            ->whereHas('scholar', fn ($q) => $q->whereJsonLength('open_to', '>', 0))
            ->with('scholar')->get();
        $due->each->syncScholar();

        return $due->count();
    }

    public function syncScholar(): void
    {
        $public = $this->isLive() ? array_map(fn (OpenTo $o) => $o->value, $this->signals()) : [];
        if ($this->scholar && $this->scholar->open_to !== $public) {
            $this->scholar->update(['open_to' => $public]);
        }
    }
}
