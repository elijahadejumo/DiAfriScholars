<?php

namespace Modules\Contributions\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Pipeline\Models\Lead;
use Tests\TestCase;

class JoinTest extends TestCase
{
    use RefreshDatabase;

    private const ORCID = '0000-0002-1825-0097';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        Storage::fake('local');
        config(['contributions.linkedin.client_id' => 'client', 'contributions.linkedin.client_secret' => 'secret']);
    }

    /** LinkedIn, ORCID and OpenAlex answering for "Ada Okafor", who studied at the University of Port Harcourt. */
    private function fakeRecords(array $openAlexAuthors = []): void
    {
        $affiliation = fn (string $type, string $org, string $country, ?string $role, string $start, ?string $end) => ['summaries' => [[
            "{$type}-summary" => [
                'role-title' => $role,
                'organization' => ['name' => $org, 'address' => ['country' => $country]],
                'start-date' => ['year' => ['value' => $start]],
                'end-date' => $end ? ['year' => ['value' => $end]] : null,
            ],
        ]]];

        Http::fake([
            'www.linkedin.com/oauth/v2/accessToken' => Http::response(['access_token' => 'token']),
            'api.linkedin.com/v2/userinfo' => Http::response([
                'sub' => 'abc123', 'name' => 'Ada Okafor', 'email' => 'aokafor@gmu.edu', 'email_verified' => true,
                'picture' => 'https://media.licdn.com/dms/image/ada.jpg',
            ]),
            'media.licdn.com/*' => Http::response($this->png()),
            'api.openalex.org/*' => Http::response(['results' => $openAlexAuthors, 'meta' => ['count' => count($openAlexAuthors)]]),
            'pub.orcid.org/v3.0/expanded-search/*' => Http::response(['expanded-result' => []]),
            'pub.orcid.org/v3.0/*/educations' => Http::response(['affiliation-group' => [
                $affiliation('education', 'University of Port Harcourt', 'NG', 'BSc Computer Science', '2014', '2019'),
            ]]),
            'pub.orcid.org/v3.0/*/employments' => Http::response(['affiliation-group' => [
                $affiliation('employment', 'George Mason University', 'US', 'PhD Student', '2022', null),
            ]]),
        ]);
    }

    private function openAlexAuthor(string $name = 'Ada Okafor'): array
    {
        return [
            'id' => 'https://openalex.org/A5000000001',
            'orcid' => 'https://orcid.org/'.self::ORCID,
            'display_name' => $name,
            'display_name_alternatives' => [],
            'works_count' => 7,
            'last_known_institutions' => [['display_name' => 'George Mason University', 'country_code' => 'US']],
            'affiliations' => [['institution' => ['display_name' => 'University of Port Harcourt', 'country_code' => 'NG'], 'years' => [2019]]],
            'topics' => [['subfield' => ['display_name' => 'Software']]],
        ];
    }

    private function png(): string
    {
        $image = imagecreatetruecolor(200, 200);
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    private function signInWithLinkedIn(): void
    {
        $this->get('/join/linkedin')->assertRedirectContains('linkedin.com/oauth/v2/authorization');
        $this->get('/join/linkedin/callback?code=one-time&state='.session('join.state'))->assertRedirect('/join/me');
    }

    private function valid(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ada Okafor',
            'organization' => 'George Mason University',
            'role' => 'PhD student',
            'country' => 'US',
            'confirm' => '1',
        ], $overrides);
    }

    public function test_the_join_page_offers_linkedin_only_when_it_is_set_up(): void
    {
        $this->get('/join')->assertOk()->assertSee('Join with LinkedIn');

        config(['contributions.linkedin.client_id' => null]);
        $this->get('/join')->assertOk()->assertDontSee('Join with LinkedIn')->assertSee('add yourself through the form');
    }

    public function test_a_callback_with_the_wrong_state_is_refused(): void
    {
        $this->fakeRecords();
        $this->get('/join/linkedin');

        $this->get('/join/linkedin/callback?code=one-time&state=forged')->assertRedirect('/join');
        $this->assertNull(session('join.linkedin'));
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'accessToken'));
    }

    public function test_signing_in_keeps_only_the_name_and_the_verified_email_domain(): void
    {
        $this->fakeRecords();
        $this->signInWithLinkedIn();

        $this->assertSame([
            'sub' => 'abc123',
            'name' => 'Ada Okafor',
            'email_domain' => 'gmu.edu',
            'picture' => 'https://media.licdn.com/dms/image/ada.jpg',
        ], session('join.linkedin'));
    }

    public function test_ties_found_under_the_persons_name_are_shown_to_confirm(): void
    {
        $this->fakeRecords([$this->openAlexAuthor(), $this->openAlexAuthor('Ada Okoro')]);
        $this->signInWithLinkedIn();

        $this->get('/join/me')->assertOk()
            ->assertSee('Hello, Ada')
            ->assertSee('University of Port Harcourt')
            ->assertSee('BSc Computer Science')
            ->assertSee('Now: George Mason University')
            ->assertSee('value="orcid:'.self::ORCID.'"', false);

        // The record is looked up once per sign-in, not on every page view.
        $this->get('/join/me')->assertOk();
        $this->assertCount(1, Http::recorded(fn ($r) => str_contains($r->url(), 'api.openalex.org')));
    }

    public function test_confirming_a_found_record_sends_it_to_the_private_queue(): void
    {
        $this->fakeRecords([$this->openAlexAuthor()]);
        $this->signInWithLinkedIn();
        $this->get('/join/me');

        $this->post('/join/me', $this->valid(['record' => 'orcid:'.self::ORCID, 'use_photo' => '1']))->assertRedirect('/contribute/thanks');

        $lead = Lead::sole();
        $this->assertSame('submission', $lead->source);
        $this->assertTrue($lead->is_self);
        $this->assertSame(self::ORCID, $lead->orcid);
        $this->assertSame('A5000000001', $lead->openalex);
        $this->assertSame('University of Port Harcourt', $lead->africanEducation()[0]['organization']);
        $this->assertNull($lead->tie_basis); // the ORCID degree is the evidence
        $this->assertSame('linkedin', $lead->raw['joined_with']);
        $this->assertSame('gmu.edu', $lead->raw['email_domain']);
        $this->assertStringNotContainsString('aokafor', json_encode($lead->raw));
        $this->assertNotNull($lead->photo_upload);
        Storage::disk('local')->assertExists($lead->photo_upload);
        $this->assertNull(session('join.linkedin')); // signed out after submitting
    }

    public function test_someone_not_found_states_their_tie_instead(): void
    {
        $this->fakeRecords();
        $this->signInWithLinkedIn();
        $this->get('/join/me')->assertOk()->assertSee('We could not find you');

        $this->post('/join/me', $this->valid())->assertSessionHasErrors('tie_country');
        $this->assertSame(0, Lead::count());

        $this->post('/join/me', $this->valid([
            'tie_institution' => 'University of Port Harcourt',
            'tie_country' => 'NG',
            'tie_basis' => 'education',
        ]))->assertRedirect('/contribute/thanks');

        $lead = Lead::sole();
        $this->assertSame('NG', $lead->tie_country);
        $this->assertSame('education', $lead->tie_basis);
        $this->assertSame('self', $lead->african_ties[0]['source']);
    }

    public function test_submitting_twice_keeps_one_entry(): void
    {
        $this->fakeRecords([$this->openAlexAuthor()]);
        $this->signInWithLinkedIn();
        $this->get('/join/me');
        $this->post('/join/me', $this->valid(['record' => 'orcid:'.self::ORCID]));

        $this->signInWithLinkedIn();
        $this->get('/join/me');
        $this->post('/join/me', $this->valid(['record' => 'orcid:'.self::ORCID]))->assertRedirect('/contribute/thanks');

        $this->assertSame(1, Lead::count());
    }

    public function test_a_current_role_in_africa_is_refused(): void
    {
        $this->fakeRecords([$this->openAlexAuthor()]);
        $this->signInWithLinkedIn();
        $this->get('/join/me');

        $this->post('/join/me', $this->valid(['record' => 'orcid:'.self::ORCID, 'country' => 'NG']))->assertSessionHasErrors('country');
    }

    public function test_signing_in_with_orcid_uses_the_persons_own_record(): void
    {
        $this->fakeRecords();
        $this->withSession(['connect.orcid' => self::ORCID, 'connect.name' => 'Ada Okafor']);

        $this->get('/join/me')->assertOk()->assertSee('Signed in with ORCID')->assertSee('University of Port Harcourt');
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'expanded-search'));

        $this->post('/join/me', $this->valid(['record' => 'orcid:'.self::ORCID]))->assertRedirect('/contribute/thanks');
        $this->assertTrue(Lead::sole()->raw['orcid_signed_in']);
    }

    public function test_african_institutions_can_be_searched(): void
    {
        $this->getJson('/join/institutions?q=port harcourt')->assertOk()
            ->assertJsonFragment(['name' => 'University of Port Harcourt', 'country' => 'NG', 'country_name' => 'Nigeria']);
    }

    public function test_the_join_page_needs_a_sign_in(): void
    {
        $this->get('/join/me')->assertRedirect('/join');
        $this->post('/join/me', $this->valid())->assertForbidden();
    }
}
