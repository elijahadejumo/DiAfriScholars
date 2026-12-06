<?php

namespace Modules\Pipeline\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/** The website domain of an institution, from ROR (free, no key). */
class InstitutionDomain
{
    public function for(?string $ror, ?string $organization): ?string
    {
        $id = $ror ? Str::afterLast(rtrim($ror, '/'), '/') : null;
        $key = 'pipeline.domain.'.md5(($id ?? '').'|'.Str::lower((string) $organization));

        return Cache::remember($key, now()->addDays(30), function () use ($id, $organization) {
            try {
                $org = $id
                    ? Http::withUserAgent(config('pipeline.user_agent'))->acceptJson()->timeout(15)->get("https://api.ror.org/v2/organizations/{$id}")->json()
                    : $this->match((string) $organization);
            } catch (Throwable) {
                return null;
            }
            $site = collect($org['links'] ?? [])->firstWhere('type', 'website')['value'] ?? null;

            return $site ? preg_replace('/^www\./', '', (string) parse_url($site, PHP_URL_HOST)) ?: null : null;
        });
    }

    /**
     * ROR's affiliation matcher, but only accepting a result whose name really
     * matches: ROR's own "chosen" flag can be wrong (it picked Batken State
     * University for "Kent State University").
     */
    private function match(string $organization): ?array
    {
        $want = self::normalize($organization);
        if ($want === '') {
            return null;
        }
        $items = Http::withUserAgent(config('pipeline.user_agent'))->acceptJson()->timeout(15)
            ->get('https://api.ror.org/v2/organizations', ['affiliation' => $organization])->json('items') ?? [];

        $wantWords = array_diff(explode(' ', $want), ['of', 'the', 'and', 'de', 'la', 'at', 'for', 'a']);
        $best = null;
        $bestScore = 0.0;
        foreach ($items as $item) {
            foreach ($item['organization']['names'] ?? [] as $n) {
                $name = self::normalize($n['value'] ?? '');
                // Every distinctive word must appear ("Haven Medical Centre" is not "Avon Medical Centre").
                if (array_diff($wantWords, explode(' ', $name))) {
                    continue;
                }
                similar_text($want, $name, $pct);
                if ($pct > $bestScore) {
                    [$best, $bestScore] = [$item['organization'], $pct];
                }
            }
        }

        return $bestScore >= 90 ? $best : null;
    }

    private static function normalize(string $name): string
    {
        return Str::of(Str::ascii($name))->lower()->replaceMatches('/[^a-z0-9 ]+/', ' ')->replaceMatches('/^the /', '')->squish()->value();
    }
}
