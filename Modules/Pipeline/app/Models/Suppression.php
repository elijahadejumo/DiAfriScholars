<?php

namespace Modules\Pipeline\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * People who asked to be removed. Removal is final: every import and
 * submission is checked against this list.
 */
class Suppression extends Model
{
    protected $guarded = ['id'];

    public static function blocks(?string $orcid, ?string $openalex, ?string $name = null, ?string $organization = null): bool
    {
        return static::query()
            ->where(function ($q) use ($orcid, $openalex, $name, $organization) {
                $q->when($orcid, fn ($w) => $w->orWhere('orcid', $orcid))
                    ->when($openalex, fn ($w) => $w->orWhere('openalex', $openalex))
                    ->when($name && $organization, fn ($w) => $w->orWhere(fn ($n) => $n
                        ->whereRaw('lower(name) = ?', [Str::lower(trim($name))])
                        ->whereRaw('lower(organization) = ?', [Str::lower(trim($organization))])));
            })
            ->when(! $orcid && ! $openalex && ! ($name && $organization), fn ($q) => $q->whereRaw('1 = 0'))
            ->exists();
    }
}
