<?php

namespace Modules\Connect\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Connect\Models\ConnectProfile;
use Modules\Pipeline\Models\Lead;
use Modules\Scholars\Database\Seeders\SampleScholarsSeeder;
use Modules\Scholars\Models\Scholar;
use Tests\TestCase;

class ConnectTest extends TestCase
{
    use RefreshDatabase;

    private const ORCID = '0000-0002-1825-0097';

    private Scholar $scholar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        config(['connect.sign_in' => true, 'connect.orcid' => ['client_id' => 'APP-TEST', 'client_secret' => 'secret', 'sandbox' => true]]);
        $this->seed(SampleScholarsSeeder::class);
        $this->scholar = Scholar::where('name', 'Kofi Asante')->sole();
        $this->scholar->update(['orcid' => self::ORCID, 'open_to' => []]);
    }

    private function signedIn(string $orcid = self::ORCID): static
    {
        return $this->withSession(['connect.orcid' => $orcid, 'connect.name' => 'Kofi Asante']);
    }

    public function test_sign_in_goes_to_orcid_and_back_with_a_checked_state(): void
    {
        $response = $this->get('/connect/sign-in')->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://sandbox.orcid.org/oauth/authorize?', $location);
        $this->assertStringContainsString('scope=%2Fauthenticate', $location);
        parse_str(parse_url($location, PHP_URL_QUERY), $query);

        // A forged or stale state is refused, and ORCID is never called.
        $this->get('/contribute/orcid/callback?code=abc&state=wrong')->assertRedirect('/connect/start');
        $this->assertNull(session('connect.orcid'));

        Http::fake(['sandbox.orcid.org/oauth/token' => Http::response(['access_token' => 't', 'orcid' => self::ORCID, 'name' => 'Kofi Asante'])]);
        $this->get('/connect/sign-in');
        $state = session('connect.state');
        $this->get("/contribute/orcid/callback?code=abc&state={$state}")->assertRedirect('/connect/me');
        $this->assertSame(self::ORCID, session('connect.orcid'));
        Http::assertSent(fn ($r) => $r['code'] === 'abc' && $r['redirect_uri'] === route('connect.orcid.callback'));
    }

    public function test_while_switched_off_the_page_is_public_but_sign_in_and_actions_are_closed(): void
    {
        config(['connect.sign_in' => false]);   // keys are still set, as in a .env with sandbox keys

        $this->get('/connect')->assertOk();
        $this->get('/connect/start')->assertOk()->assertSee('Opening soon')->assertDontSee('href="'.route('connect.sign-in').'"', false);
        $this->get('/connect/sign-in')->assertRedirect('/connect/start');
        $this->get('/contribute/orcid/callback?code=abc&state=x')->assertRedirect('/connect/start');

        // Even with a leftover session, the dashboard and every action are closed.
        $this->signedIn()->get('/connect/me')->assertRedirect('/connect/start');
        $this->signedIn()->put('/connect/me', ['open_to' => ['mentoring']])->assertRedirect('/connect/start');
        $this->signedIn()->post('/connect/me/pause')->assertRedirect('/connect/start');
        $this->signedIn()->post('/connect/me/renew')->assertRedirect('/connect/start');
        $this->signedIn()->delete('/connect/me')->assertRedirect('/connect/start');
        $this->assertSame(0, ConnectProfile::count());

        $this->get('/')->assertOk()->assertSee('opening soon');
        $this->get('/contribute/submit')->assertOk()->assertDontSee('Sign in with ORCID</a>', false);
        Http::assertNothingSent();
    }

    public function test_the_connect_page_shows_researchers_how_to_sign_in(): void
    {
        $this->get('/connect')->assertOk()
            ->assertSee('For researchers')
            ->assertSee('href="'.route('connect.sign-in').'"', false)
            ->assertSee('How it works');

        // Already signed in: straight to their settings instead.
        $this->signedIn()->get('/connect')->assertSee('Your Connect settings');

        config(['connect.sign_in' => false]);
        $this->get('/connect')->assertOk()
            ->assertSee('Sign-in opening soon')
            ->assertDontSee('href="'.route('connect.sign-in').'"', false);
    }

    public function test_cancelling_at_orcid_changes_nothing(): void
    {
        $this->withSession(['connect.state' => 's'])->get('/contribute/orcid/callback?error=access_denied&state=s')
            ->assertRedirect('/connect/start');
        $this->assertNull(session('connect.orcid'));
    }

    public function test_the_dashboard_needs_an_orcid_sign_in(): void
    {
        $this->get('/connect/me')->assertRedirect('/connect/start');
        $this->put('/connect/me', ['open_to' => ['mentoring']])->assertRedirect('/connect/start');
        $this->get('/connect/start')->assertOk()->assertSee('Sign in with ORCID');
    }

    public function test_a_listed_researcher_sets_what_they_are_open_to_and_it_shows_at_once(): void
    {
        $this->signedIn()->get('/connect/me')->assertOk()->assertSee('What are you open to?');

        $this->signedIn()->put('/connect/me', [
            'open_to' => ['accepting_students', 'mentoring'],
            'note' => 'Taking one PhD student in 2027.',
            'contact_url' => 'https://uni.example/kofi',
        ])->assertRedirect();

        $this->assertSame(['accepting_students', 'mentoring'], $this->scholar->fresh()->open_to);
        $this->get('/connect')->assertOk()->assertSee('Kofi Asante')->assertSee('Taking one PhD student in 2027.');
        $this->get('/connect?open_to=examining')->assertOk()->assertDontSee('Taking one PhD student');
        $this->get('/scholars/'.$this->scholar->slug)->assertOk()->assertSee('Taking one PhD student in 2027.')->assertSee('https://uni.example/kofi', false);
        $this->get('/scholars?open_to=mentoring')->assertSee('Kofi Asante');
    }

    public function test_they_can_untick_one_switch_off_and_delete_at_any_time(): void
    {
        $this->signedIn()->put('/connect/me', ['open_to' => ['accepting_students', 'mentoring']]);

        // The PhD place is filled.
        $this->signedIn()->put('/connect/me', ['open_to' => ['mentoring']]);
        $this->assertSame(['mentoring'], $this->scholar->fresh()->open_to);

        // Switch everything off, keeping the settings.
        $this->signedIn()->post('/connect/me/pause');
        $this->assertSame([], $this->scholar->fresh()->open_to);
        $this->get('/connect')->assertDontSee('Kofi Asante');
        $this->assertSame(['mentoring'], ConnectProfile::sole()->open_to);

        $this->signedIn()->post('/connect/me/pause');
        $this->assertSame(['mentoring'], $this->scholar->fresh()->open_to);

        // Delete completely; the directory profile stays.
        $this->signedIn()->delete('/connect/me');
        $this->assertSame(0, ConnectProfile::count());
        $this->assertSame([], $this->scholar->fresh()->open_to);
        $this->get('/scholars/'.$this->scholar->slug)->assertOk();
    }

    public function test_entries_lapse_after_twelve_months_unless_renewed(): void
    {
        $this->signedIn()->put('/connect/me', ['open_to' => ['examining']]);

        $this->travel(13)->months();
        $this->get('/connect')->assertDontSee('Kofi Asante');
        $this->assertSame([], $this->scholar->fresh()->open_to);
        $this->signedIn()->get('/connect/me')->assertSee('Expired');

        $this->signedIn()->post('/connect/me/renew');
        $this->assertSame(['examining'], $this->scholar->fresh()->open_to);
        $this->get('/connect')->assertSee('Kofi Asante');
    }

    public function test_the_contact_link_must_be_https(): void
    {
        $this->signedIn()->put('/connect/me', ['open_to' => ['mentoring'], 'contact_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('contact_url');
        $this->assertSame(0, ConnectProfile::count());
    }

    public function test_someone_not_listed_is_sent_to_the_form_with_their_orcid_filled_in(): void
    {
        $this->signedIn('0000-0003-0000-0001')->get('/connect/me')->assertOk()->assertSee('You are not in the directory yet');
        $this->signedIn('0000-0003-0000-0001')->put('/connect/me', ['open_to' => ['mentoring']])->assertForbidden();
        $this->signedIn('0000-0003-0000-0001')->get('/contribute/submit?kind=add&self=1')->assertOk()
            ->assertSee('value="0000-0003-0000-0001"', false)
            ->assertSee('Signed in with ORCID');

        Lead::create(['source' => 'submission', 'source_ref' => 'x', 'kind' => 'add', 'name' => 'New Person', 'orcid' => '0000-0003-0000-0001']);
        $this->signedIn('0000-0003-0000-0001')->get('/connect/me')->assertSee('waiting for review');
    }

    public function test_a_self_submission_from_a_signed_in_person_is_marked_for_the_reviewer(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        $payload = [
            'kind' => 'add', 'name' => 'New Person', 'is_self' => '1', 'orcid' => '0000-0003-0000-0001',
            'organization' => 'Example University', 'role' => 'Lecturer', 'country' => 'GB',
            'role_url' => 'https://www.example.ac.uk/p', 'tie_country' => 'NG', 'tie_basis' => 'education',
            'tie_url' => 'https://www.example.ac.uk/cv', 'started' => now()->subMinute()->timestamp,
        ];

        $this->signedIn('0000-0003-0000-0001')->post('/contribute/submit', $payload)->assertRedirect('/contribute/thanks');
        $this->assertTrue(Lead::latest('id')->first()->raw['orcid_signed_in']);

        // Signed in as someone else: no mark.
        $this->signedIn('0000-0003-0000-0002')->post('/contribute/submit', ['name' => 'Other Person', 'orcid' => '0000-0003-0000-0009'] + $payload);
        $this->assertNull(Lead::latest('id')->first()->raw);
    }

    public function test_maintainers_can_hide_but_not_edit(): void
    {
        $this->signedIn()->put('/connect/me', ['open_to' => ['speaking']]);
        $admin = User::factory()->create(['name' => 'Maintainer']);
        $profile = ConnectProfile::sole();

        $this->actingAs($admin)->get('/admin/connect')->assertOk()->assertSee('Kofi Asante');
        $this->actingAs($admin)->post("/admin/connect/{$profile->id}/hide", ['reason' => 'Spam link'])->assertRedirect();
        $this->assertSame([], $this->scholar->fresh()->open_to);
        $this->get('/connect')->assertDontSee('Kofi Asante');

        $this->actingAs($admin)->post("/admin/connect/{$profile->id}/unhide");
        $this->assertSame(['speaking'], $this->scholar->fresh()->open_to);

        // The admin record form no longer offers "open to"; editing a record keeps what the researcher set.
        $this->actingAs($admin)->get("/admin/scholars/{$this->scholar->slug}/edit")->assertOk()->assertDontSee('name="open_to[]"', false);
    }
}
