<?php

namespace Modules\Features\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Scholars\Enums\Track;
use Modules\Scholars\Models\Scholar;

class Feature extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'qa' => 'array',
            'sources' => 'array',
            'approved_at' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'month';
    }

    public function scholar(): BelongsTo
    {
        return $this->belongsTo(Scholar::class);
    }

    /**
     * Features that may be shown: the scholar's record is published, and the
     * text is approved by the scholar (or, for legacy, backed by sources).
     */
    #[Scope]
    protected function publishable(Builder $query): void
    {
        $query
            ->whereHas('scholar', fn (Builder $q) => $q->where('status', 'published'))
            ->where(fn (Builder $q) => $q
                ->whereNotNull('approved_at')
                ->orWhereHas('scholar', fn (Builder $s) => $s->where('track', Track::Legacy->value)));
    }

    /** The feature for the current month, or the most recent one before it. */
    public static function current(): ?self
    {
        return static::query()
            ->publishable()
            ->where('month', '<=', now()->format('Y-m'))
            ->orderByDesc('month')
            ->with('scholar')
            ->first();
    }

    protected function monthLabel(): Attribute
    {
        return Attribute::get(fn () => CarbonImmutable::createFromFormat('Y-m-d', $this->month.'-01')->format('F Y'));
    }
}
