<?php

namespace Modules\Pipeline\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use Modules\Admin\Support\ProposedRecord;
use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Services\CommitteeImporter;
use Modules\Pipeline\Services\CommitteeSource;
use Modules\Pipeline\Services\OrcidClient;
use Modules\Pipeline\Services\PageCheck;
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

    public function test_other_committee_page_layouts_are_read(): void
    {
        $source = app(CommitteeSource::class);

        $usenix = '<h1>USENIX Security 2026 Program Committee</h1>'
            .'<div class="field-content">Ada&nbsp;Okafor, <em>University of Toronto</em></div>'
            .'<div class="field-content">Kwame&nbsp;Mensah, <em>McGill University</em></div>'
            .'<div class="field-content">Jan&nbsp;Visser, <em>TU Delft</em></div>';
        $this->assertSame(
            [['Ada Okafor', 'University of Toronto', ''], ['Kwame Mensah', 'McGill University', ''], ['Jan Visser', 'TU Delft', '']],
            collect($source->parse($usenix, 'https://www.usenix.org/x'))->map(fn ($m) => [$m['name'], $m['affiliation'], $m['country']])->all(),
        );

        $infocom = '<h2>TPC</h2><p>Ada Okafor (University of Toronto, Canada)&nbsp;</p><p>Kwame Mensah (Northeastern Univ., USA)</p>'
            .'<p>Jan Visser (Delft University of Technology, The Netherlands)</p><p>Submissions are due (see dates).</p>';
        $people = $source->parse($infocom, 'https://infocom.example/committees');
        $this->assertCount(3, $people);
        $this->assertSame(['Kwame Mensah', 'Northeastern Univ.', 'USA'], [$people[1]['name'], $people[1]['affiliation'], $people[1]['country']]);

        $chi = '<ul><li><span>Ada Okafor, UCLIC &amp; GDI Hub, UCL, UK</span></li><li>Kwame Mensah, University of Lisbon, Portugal</li>'
            .'<li>Jan Visser, TU Eindhoven, Netherlands</li><li>Accessibility, Aging</li><li>Home</li></ul>';
        $people = $source->parse($chi, 'https://chi.example/subcommittees');
        $this->assertSame(['Ada Okafor', 'UCLIC & GDI Hub, UCL', 'UK'], [$people[0]['name'], $people[0]['affiliation'], $people[0]['country']]);
        $this->assertCount(3, $people);

        $cards = collect(['Ada Okafor' => '0000-0001-0000-0001', 'Kwame Mensah' => null, 'Jan Visser' => null])->map(fn ($orcid, $name) => '<figure class="wp-block-image"><img src="https://chi.example/'.Str::slug($name).'.jpg" alt="">'
            .'<figcaption>'.($orcid ? '<a href="https://orcid.org/'.$orcid.'">'.$name.'</a>' : $name).'<br><mark>Northeastern University</mark></figcaption></figure>')->implode('');
        $people = $source->parse($cards, 'https://chi.example/organizing-committee/');
        $this->assertSame('0000-0001-0000-0001', $people[0]['orcid']);
        $this->assertSame('https://chi.example/ada-okafor.jpg', $people[0]['photo']);
        $this->assertSame('Northeastern University', $people[1]['affiliation']);
    }

    public function test_known_people_and_people_checked_before_are_not_looked_up_again(): void
    {
        Http::preventStrayRequests();
        Http::fake(['pub.orcid.org/v3.0/expanded-search/*' => Http::response(['expanded-result' => null, 'num-found' => 0])]);
        Lead::create(['source' => 'openalex', 'source_ref' => 'A1', 'name' => 'Ada B. Okafor', 'current' => ['organization' => 'The University of Toronto']]);

        $importer = app(CommitteeImporter::class);
        $ada = ['name' => 'Ada Okafor', 'affiliation' => 'University of Toronto', 'country' => 'Canada', 'profile' => 'https://x.example/#ada', 'photo' => null, 'committee' => 'PC'];
        $sam = ['name' => 'Sam Lee', 'affiliation' => 'Unknown Institute', 'country' => 'USA', 'profile' => 'https://x.example/#sam', 'photo' => null, 'committee' => 'PC'];

        $this->assertSame('known', $importer->check($ada)['status']);
        $this->assertSame('no_match', $importer->check($sam)['status']);
        Http::assertSentCount(1);   // one search for Sam; nothing for Ada

        $this->assertSame('checked_before', app(CommitteeImporter::class)->check($sam)['status']);
        Http::assertSentCount(1);
        $this->assertSame('no_match', app(CommitteeImporter::class)->check($sam, recheck: true)['status']);
        $this->assertSame(1, Lead::count());
    }

    public function test_an_orcid_on_the_page_is_used_and_people_working_in_africa_are_skipped(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'pub.orcid.org/v3.0/0000-0001-0000-0021/employments' => Http::response($this->affiliations('employment', [['University of Cape Town', 'ZA', '2015']])),
            'pub.orcid.org/*' => Http::response(['affiliation-group' => []]),
        ]);
        $member = ['name' => 'Thandi Nkosi', 'affiliation' => 'UCT', 'country' => '', 'profile' => 'https://chi.example/#thandi', 'photo' => null, 'committee' => 'Organizers', 'orcid' => '0000-0001-0000-0021'];

        $this->assertSame('in_africa', app(CommitteeImporter::class)->check($member)['status']);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'expanded-search'));
        $this->assertSame(0, Lead::count());
    }

    public function test_a_network_error_skips_the_person_instead_of_stopping_the_run(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'conf.researchr.org/committee/*' => Http::response($this->member('ada', 'Ada Okafor', 'University of Toronto', 'Canada')
                .$this->member('sam', 'Sam Lee', 'Unknown Institute', 'United States')),
            'pub.orcid.org/v3.0/expanded-search/*Ada*' => Http::failedConnection(),
            'pub.orcid.org/v3.0/expanded-search/*' => Http::response(['expanded-result' => null, 'num-found' => 0]),
        ]);

        $this->artisan('pipeline:committees', ['url' => ['https://conf.researchr.org/committee/test-2027/test-pc']])
            ->expectsOutputToContain('network error: 1')
            ->expectsOutputToContain('no match: 1')
            ->assertSuccessful();
    }

    public function test_a_tie_on_their_own_website_makes_a_lead_when_orcid_has_none(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'conf.researchr.org/committee/*' => Http::response($this->member('elijah', 'Elijah Kayode Adejumo', 'George Mason University', '')
                .$this->member('ada', 'Ada Okafor', 'University of Lagos', '')),       // works in Africa: skipped before any lookup
            'conf.researchr.org/profile/test-2027/elijah' => Http::response('<span>Personal website:</span><a href="https://elijah.example/">site</a>'),
            'conf.researchr.org/profile/*' => Http::response(''),
            'pub.orcid.org/*' => Http::response(['expanded-result' => null, 'num-found' => 0]),
        ]);
        $this->mock(PageCheck::class, fn (MockInterface $mock) => $mock->shouldReceive('fetch')->with('https://elijah.example/')->andReturn([
            'status' => 200, 'final_url' => 'https://elijah.example/', 'error' => null,
            'body' => '<title>Adejumo Elijah Kayode</title><h3>Education</h3><div>Bachelors Degree - Computer Science</div><div>University of Port Harcourt- 2015 - 2019</div>',
        ]));

        $this->artisan('pipeline:committees', ['url' => ['https://conf.researchr.org/committee/test-2027/test-pc']])
            ->expectsOutputToContain('in africa: 1')
            ->assertSuccessful();

        $lead = Lead::sole();
        $this->assertNull($lead->orcid);
        $this->assertSame(['https://elijah.example/', 'NG', 'education'], [$lead->tie_url, $lead->tie_country, $lead->tie_basis]);
        $this->assertSame('website', $lead->african_ties[0]['source']);
        $this->assertStringContainsString('University of Port Harcourt', $lead->notes);
        $this->assertSame('University of Port Harcourt- 2015 - 2019', ProposedRecord::fromLead($lead)['evidence'][0]['quote']);
    }

    public function test_committees_on_a_conferences_own_domain_are_followed(): void
    {
        Http::preventStrayRequests();
        Http::fake(['conf.researchr.org/home/pldi-2027' => Http::response(
            '<a href="https://pldi27.sigplan.org/committee/pldi-2027-papers-pldi-review-committee">Review</a>'
            .'<a href="/committee/pldi-2027-organizing-committee">Organizing</a>'
        )]);

        $this->assertSame([
            'https://pldi27.sigplan.org/committee/pldi-2027-papers-pldi-review-committee',
            'https://conf.researchr.org/committee/pldi-2027-organizing-committee',
        ], app(CommitteeSource::class)->committeeUrls('https://conf.researchr.org/home/pldi-2027'));
    }
}
