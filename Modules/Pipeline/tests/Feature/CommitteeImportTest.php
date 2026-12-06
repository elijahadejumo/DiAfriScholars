<?php

namespace Modules\Pipeline\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Services\CommitteeImporter;
use Modules\Pipeline\Services\OrcidClient;
use Tests\TestCase;

class CommitteeImportTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $slug, string $name, string $org, string $country): string
    {
        return '<div class="col-sm-6"><a href="https://conf.researchr.org/profile/test-2027/'.$slug.'" class="navigate"><div class="media"><span class="pull-left"><img alt="'.$name.'" src="https://conf.researchr.org/getProfileImage/'.$slug.'/uuid/small-avatar?123" class="outputimage media-object thumbnail portrait-small"/></span><div class="media-body"><h3 class="media-heading">'.$name.' <small></small></h3><h4 class="media-heading"><span class="text-black">'.$org.'</span></h4><h4 class="media-heading"><small>'.$country.'</small></h4></div></div></a></div>';
    }

    private function found(string $orcid, string $given, string $family, array $institutions): array
    {
        return ['expanded-result' => [['orcid-id' => $orcid, 'given-names' => $given, 'family-names' => $family, 'institution-name' => $institutions]], 'num-found' => 1];
    }

    /** @param  list<array{0: string, 1: string, 2: string}>  $rows  [organization, country, start year] */
    private function affiliations(string $type, array $rows): array
    {
        return ['affiliation-group' => array_map(fn ($r) => ['summaries' => [["{$type}-summary" => [
            'role-title' => $type === 'education' ? 'BSc' : 'Lecturer', 'organization' => ['name' => $r[0], 'address' => ['country' => $r[1]]],
            'start-date' => ['year' => ['value' => $r[2]]], 'end-date' => null,
        ]]]], $rows)];
    }

    public function test_only_members_whose_orcid_documents_an_african_tie_become_leads(): void
    {
        Http::preventStrayRequests();
        $page = '<h1>Program Committee Test Track</h1>'
            .$this->member('ada', 'Ada Okafor', 'University of Toronto', 'Canada')       // BSc in Nigeria
            .$this->member('kwame', 'Kwame Mensah', 'McGill University', 'Canada')       // first job in Ghana
            .$this->member('jan', 'Jan Visser', 'University of Toronto', 'Canada')       // later visiting post in Kenya only
            .$this->member('chidi', 'Chidi Eze', 'University of Lagos', 'Nigeria')       // works in Africa: not diaspora
            .$this->member('sam', 'Sam Lee', 'Unknown Institute', 'United States');      // not on ORCID

        Http::fake([
            'conf.researchr.org/committee/*' => Http::response($page),
            'conf.researchr.org/profile/test-2027/ada' => Http::response('<span>Personal website:</span><a href="https://ada.example/">site</a>'),
            'conf.researchr.org/profile/*' => Http::response(''),
            'pub.orcid.org/v3.0/expanded-search/*Ada*' => Http::response($this->found('0000-0001-0000-0001', 'Ada', 'Okafor', ['University of Toronto'])),
            'pub.orcid.org/v3.0/expanded-search/*Kwame*' => Http::response($this->found('0000-0001-0000-0002', 'Kwame', 'Mensah', ['McGill University', 'University of Ghana'])),
            'pub.orcid.org/v3.0/expanded-search/*Jan*' => Http::response($this->found('0000-0001-0000-0003', 'Jan', 'Visser', ['University of Toronto'])),
            'pub.orcid.org/v3.0/expanded-search/*' => Http::response(['expanded-result' => null, 'num-found' => 0]),
            'pub.orcid.org/v3.0/0000-0001-0000-0001/educations' => Http::response($this->affiliations('education', [['University of Lagos', 'NG', '2008']])),
            'pub.orcid.org/v3.0/0000-0001-0000-0002/employments' => Http::response($this->affiliations('employment', [['University of Ghana', 'GH', '2012'], ['McGill University', 'CA', '2016']])),
            'pub.orcid.org/v3.0/0000-0001-0000-0003/employments' => Http::response($this->affiliations('employment', [['University of Toronto', 'CA', '2010'], ['University of Nairobi', 'KE', '2019']])),
            'pub.orcid.org/*' => Http::response(['affiliation-group' => []]),
            'api.openalex.org/*' => Http::response(['error' => 'budget'], 429),   // OpenAlex out of budget: leads are still made
        ]);

        $this->artisan('pipeline:committees', ['url' => ['https://conf.researchr.org/committee/test-2027/test-pc']])
            ->expectsOutputToContain('5 people to check')
            ->assertSuccessful();

        $this->assertEqualsCanonicalizing(['Ada Okafor', 'Kwame Mensah'], Lead::pluck('name')->all());

        $ada = Lead::where('name', 'Ada Okafor')->sole();
        $this->assertSame('committee', $ada->source);
        $this->assertSame('CA', $ada->current['country']);
        $this->assertSame('https://conf.researchr.org/getProfileImage/ada/uuid/small', $ada->photo_url);
        $this->assertSame('https://ada.example/', $ada->raw['homepage']);
        $this->assertSame('NG', $ada->education[0]['country']);
        $this->assertStringContainsString('Program Committee Test Track', $ada->notes);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'expanded-search') && str_contains(urldecode($r->url()), 'Chidi'));

        // Running again adds nobody twice.
        $this->artisan('pipeline:committees', ['url' => ['https://conf.researchr.org/committee/test-2027/test-pc']])->assertSuccessful();
        $this->assertSame(2, Lead::count());
    }

    public function test_an_ambiguous_name_is_skipped(): void
    {
        Http::preventStrayRequests();
        Http::fake(['pub.orcid.org/v3.0/expanded-search/*' => Http::response(['expanded-result' => [
            ['orcid-id' => '0000-0001-0000-0011', 'given-names' => 'John', 'family-names' => 'Smith', 'institution-name' => ['University of Toronto']],
            ['orcid-id' => '0000-0001-0000-0012', 'given-names' => 'John', 'family-names' => 'Smith', 'institution-name' => ['University of Toronto']],
        ]])]);

        $this->assertNull(app(CommitteeImporter::class)->findOrcid(['name' => 'John Smith', 'affiliation' => 'University of Toronto']));
    }

    public function test_a_swiss_institution_filed_under_eswatini_is_not_an_african_tie(): void
    {
        $this->assertSame('CH', OrcidClient::country('SZ', 'ETH Zurich'));
        $this->assertSame('CH', OrcidClient::country('SZ', 'École Polytechnique Fédérale de Lausanne'));
        $this->assertSame('SZ', OrcidClient::country('SZ', 'University of Eswatini'));
        $this->assertSame('NG', OrcidClient::country('NG', 'University of Lagos'));
    }

    public function test_names_and_institutions_match_loosely_but_not_wrongly(): void
    {
        $this->assertSame(CommitteeImporter::nameKey('Ada B. Okafor'), CommitteeImporter::nameKey('Ada Okafor'));
        $this->assertSame(CommitteeImporter::nameKey('Chiamaka Éze'), CommitteeImporter::nameKey('chiamaka eze'));
        $this->assertTrue(CommitteeImporter::sameInstitution('The University of Toronto', 'University of Toronto'));
        $this->assertTrue(CommitteeImporter::sameInstitution('Carnegie Mellon University', 'Carnegie Mellon University (CMU)'));
        $this->assertFalse(CommitteeImporter::sameInstitution('University of Toronto', 'University of Lagos'));
    }
}
