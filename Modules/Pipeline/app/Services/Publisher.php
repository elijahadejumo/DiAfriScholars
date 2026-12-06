<?php

namespace Modules\Pipeline\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Models\Suppression;
use Modules\Scholars\Models\Scholar;

/**
 * The only way data becomes public: a reviewer approves a record.
 */
class Publisher
{
    public function __construct(private PhotoUpload $photos) {}

    /**
     * Create or update a published scholar from reviewed data.
     *
     * @param  array<string, mixed>  $data  validated record fields (see Admin RecordRequest)
     */
    public function publish(array $data, string $reviewer, ?Scholar $scholar = null, ?Lead $lead = null): Scholar
    {
        return DB::transaction(function () use ($data, $reviewer, $scholar, $lead) {
            $evidence = [];
            $current = [];
            $tie = [];
            foreach (array_values($data['evidence']) as $i => $row) {
                $key = 'e'.($i + 1);
                $evidence[$key] = [
                    'url' => $row['url'],
                    'supports' => $row['supports'],
                    'quote' => $row['quote'] ?? '',
                    'retrieved' => $row['retrieved'] ?? now()->toDateString(),
                ];
                $row['supports'] === 'current role' ? $current[] = $key : $tie[] = $key;
            }

            $attributes = [
                'status' => 'published',
                'name' => $data['name'],
                'orcid' => ($data['orcid'] ?? null) ?: null,
                'openalex' => ($data['openalex'] ?? null) ?: null,
                'track' => $data['track'],
                'rank' => $data['rank'],
                'organization' => $data['organization'],
                'organization_ror' => ($data['organization_ror'] ?? null) ?: null,
                'country' => strtoupper($data['country']),
                'unit' => ($data['unit'] ?? null) ?: null,
                'current_evidence' => $current,
                'tie_countries' => array_values(array_map('strtoupper', $data['tie_countries'])),
                'tie_basis' => array_values($data['tie_basis']),
                'tie_evidence' => $tie,
                'fields' => array_values($data['fields'] ?? []),
                'education' => array_values($data['education'] ?? []),
                // Set only by the researcher, through Connect; reviewers never change it.
                'open_to' => $scholar?->open_to ?? [],
                'links' => array_filter(['homepage' => $data['homepage'] ?? null]),
                'photo_url' => ($data['photo_url'] ?? null) ?: null,
                'photo_source' => ($data['photo_url'] ?? null) ? (($data['photo_source'] ?? null) ?: null) : null,
                'evidence' => $evidence,
                'works_count' => $data['works_count'] ?? $scholar?->works_count ?? $lead?->works_count,
                'last_verified' => now()->toDateString(),
                'verification_method' => match ($lead?->source) {
                    'submission' => $lead->is_self ? 'self_claimed' : 'contribution',
                    'csv' => 'contribution',
                    default => 'pipeline_and_human',
                },
                'reviewer' => $reviewer,
            ];

            if ($scholar) {
                $scholar->update($attributes);
            } else {
                $scholar = Scholar::create($attributes + ['slug' => $this->slug($data['name'], $data['organization'])]);
            }

            // Uploaded photos: publish the submission's upload if chosen, otherwise discard it.
            if ($lead?->photo_upload) {
                if (! empty($data['use_upload'])) {
                    $this->photos->deletePublic($scholar->photo_path);
                    $scholar->update(['photo_path' => $this->photos->publish($lead->photo_upload)]);
                } else {
                    $this->photos->deletePending($lead->photo_upload);
                }
                $lead->photo_upload = null;
            } elseif (! empty($data['remove_upload']) && $scholar->photo_path) {
                $this->photos->deletePublic($scholar->photo_path);
                $scholar->update(['photo_path' => null]);
            }

            $lead?->update([
                'photo_upload' => $lead->photo_upload,
                'status' => 'approved',
                'scholar_id' => $scholar->id,
                'reviewed_by' => $reviewer,
                'reviewed_at' => now(),
            ]);

            return $scholar;
        });
    }

    /** Removal is final: delete the record and suppress the person from every future import. */
    public function remove(Scholar $scholar, string $reviewer, string $reason, ?Lead $lead = null): void
    {
        DB::transaction(function () use ($scholar, $reviewer, $reason, $lead) {
            Suppression::create([
                'name' => $scholar->name,
                'organization' => $scholar->organization,
                'orcid' => $scholar->orcid,
                'openalex' => $scholar->openalex,
                'reason' => $reason,
            ]);

            $this->photos->deletePublic($scholar->photo_path);
            $this->photos->deletePending($lead?->photo_upload);
            $lead?->update(['photo_upload' => null, 'status' => 'approved', 'reviewed_by' => $reviewer, 'reviewed_at' => now(), 'review_note' => $reason]);

            // Close any other open leads for the same person.
            Lead::open()
                ->where(fn ($q) => $q->where('scholar_id', $scholar->id)
                    ->when($scholar->orcid, fn ($w) => $w->orWhere('orcid', $scholar->orcid))
                    ->when($scholar->openalex, fn ($w) => $w->orWhere('openalex', $scholar->openalex)))
                ->update(['status' => 'rejected', 'review_note' => 'Person removed and suppressed', 'reviewed_by' => $reviewer, 'reviewed_at' => now()]);

            $scholar->delete();
        });
    }

    /** Stable slug, never reused: name plus the first word of the organization. */
    private function slug(string $name, string $organization): string
    {
        $base = Str::slug($name.' '.Str::of($organization)->replaceMatches('/^(the|university of|universit[eé] de)\s+/i', '')->explode(' ')->first());
        $slug = $base;
        for ($i = 2; Scholar::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
