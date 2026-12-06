<?php

namespace Modules\Pipeline\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Models\Suppression;
use Modules\Pipeline\Services\LeadImporter;
use Modules\Pipeline\Services\OrcidAlumniDiscovery;
use Tests\TestCase;

class DiscoveryTest extends TestCase
{
    use RefreshDatabase;

    private function author(string $id, string $orcid, array $affiliations): array
    {
        return [
            'id' => "https://openalex.org/{$id}", 'orcid' => "https://orcid.org/{$orcid}", 'display_name' => "Person {$id}",
            'works_count' => 20, 'display_name_alternatives' => [],
            'last_known_institutions' => [['display_name' => 'Example University', 'ror' => 'https://ror.org/0example', 'country_code' => 'US']],
            'affiliations' => $affiliations,
            'topics' => [['subfield' => ['display_name' => 'Artificial Intelligence']]],
        ];
    }

    public function test_openalex_authors_become_private_leads_and_suppressed_people_are_skipped(): void
    {
        Http::preventStrayRequests();
        Http::fake(['api.openalex.org/*' => Http::response([
            'meta' => ['count' => 2, 'next_cursor' => null],
            'results' => [
                $this->author('A1', '0000-0001-0000-0001', [
                    ['institution' => ['display_name' => 'University of Lagos', 'country_code' => 'NG'], 'years' => [2010, 2011, 2012]],
                    ['institution' => ['display_name' => 'Example University', 'country_code' => 'US'], 'years' => [2018, 2019]],
                ]),
                $this->author('A2', '0000-0001-0000-0002', []),
            ],
        ])]);
        Suppression::create(['openalex' => 'A2']);

        $stats = app(LeadImporter::class)->run(['NG'], 17, 5, 50);

        $this->assertSame(1, $stats['created']);
        $lead = Lead::sole();
        $this->assertSame('A1', $lead->openalex);
        $this->assertSame('NG', $lead->african_ties[0]['country']);
        $this->assertSame(['Artificial Intelligence'], $lead->fields);
        $this->assertGreaterThan(30, $lead->score); // career started in Africa
    }

    public function test_alumni_discovery_keeps_only_african_degree_plus_job_abroad(): void
    {
        Http::preventStrayRequests();
        $edu = fn ($country) => ['affiliation-group' => [['summaries' => [['education-summary' => [
            'role-title' => 'BSc', 'organization' => ['name' => 'University of Ibadan', 'address' => ['country' => $country]],
            'department-name' => null, 'start-date' => ['year' => ['value' => '2005']], 'end-date' => ['year' => ['value' => '2009']],
        ]]]]]];
        $job = ['affiliation-group' => [['summaries' => [['employment-summary' => [
            'role-title' => 'Research Scientist', 'organization' => ['name' => 'Example Lab', 'address' => ['country' => 'DE']],
            'department-name' => 'AI', 'start-date' => ['year' => ['value' => '2020']], 'end-date' => null,
        ]]]]]];

        Http::fake([
            'api.openalex.org/institutions*' => Http::response(['results' => [['ror' => 'https://ror.org/03wx2rr30', 'display_name' => 'University of Ibadan', 'works_count' => 50000]]]),
            'pub.orcid.org/v3.0/expanded-search/*' => Http::response(['num-found' => 2, 'expanded-result' => [
                ['orcid-id' => '0000-0002-0000-0001', 'given-names' => 'Abroad', 'family-names' => 'Alum', 'institution-name' => ['University of Ibadan', 'Example Lab']],
                ['orcid-id' => '0000-0002-0000-0002', 'given-names' => 'Stayed', 'family-names' => 'Home', 'institution-name' => ['University of Ibadan']],
            ]]),
            'pub.orcid.org/v3.0/0000-0002-0000-0001/educations' => Http::response($edu('NG')),
            'pub.orcid.org/v3.0/0000-0002-0000-0001/employments' => Http::response($job),
            'api.openalex.org/authors*' => Http::response(['meta' => ['count' => 0], 'results' => []]),
        ]);

        $stats = app(OrcidAlumniDiscovery::class)->run('NG', 1, 200, 10);

        $this->assertSame(1, $stats['created']);
        $lead = Lead::sole();
        $this->assertSame('Abroad Alum', $lead->name);
        $this->assertSame('DE', $lead->current['country']);
        $this->assertSame('University of Ibadan', $lead->africanEducation()[0]['organization']);
    }
}
