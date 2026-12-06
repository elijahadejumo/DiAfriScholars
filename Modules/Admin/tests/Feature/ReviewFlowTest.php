<?php

namespace Modules\Admin\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Models\Suppression;
use Modules\Scholars\Database\Seeders\SampleScholarsSeeder;
use Modules\Scholars\Models\Scholar;
use Tests\TestCase;

class ReviewFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response('ok')]);
        $this->admin = User::factory()->create(['name' => 'Maintainer']);
    }

    private function lead(array $overrides = []): Lead
    {
        return Lead::create(array_merge([
            'source' => 'orcid', 'source_ref' => '0000-0001-2345-6789', 'name' => 'Tobi Ade', 'orcid' => '0000-0001-2345-6789',
            'current' => ['organization' => 'Example Institute', 'country' => 'CA', 'role' => 'Assistant Professor'],
            'education' => [['role' => 'BSc', 'organization' => 'University of Lagos', 'country' => 'NG', 'department' => null, 'start' => '2008', 'end' => '2012']],
            'employment' => [['role' => 'Assistant Professor', 'organization' => 'Example Institute', 'country' => 'CA', 'department' => 'Physics', 'start' => '2021', 'end' => null]],
            'african_ties' => [['institution' => 'University of Lagos', 'country' => 'NG', 'years' => ['2008', '2012'], 'source' => 'orcid-education']],
        ], $overrides));
    }

    public function test_admin_pages_require_sign_in(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/queue')->assertRedirect('/admin/login');
    }

    public function test_admin_can_sign_in(): void
    {
        $this->post('/admin/login', ['email' => $this->admin->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_review_page_prefills_a_draft_with_suggested_sources(): void
    {
        $lead = $this->lead();

        $this->actingAs($this->admin)->get("/admin/queue/{$lead->id}")
            ->assertOk()
            ->assertSee('Approve and publish')
            ->assertSee('BSc, University of Lagos')            // suggested education evidence
            ->assertSee('https://orcid.org/0000-0001-2345-6789');
    }

    public function test_approving_publishes_the_record(): void
    {
        $lead = $this->lead();

        $this->actingAs($this->admin)->post("/admin/queue/{$lead->id}/approve", [
            'name' => 'Tobi Ade', 'orcid' => '0000-0001-2345-6789', 'track' => 'faculty', 'rank' => 'Assistant Professor',
            'organization' => 'Example Institute', 'country' => 'CA', 'unit' => 'Physics',
            'tie_countries' => ['NG'], 'tie_basis' => ['education'], 'fields_text' => 'Physics, Optics',
            'education' => [['degree' => 'BSc', 'institution' => 'University of Lagos', 'country' => 'NG', 'year' => 2012]],
            'evidence' => [
                ['url' => 'https://orcid.org/0000-0001-2345-6789', 'supports' => 'current role', 'quote' => 'Assistant Professor, Example Institute', 'retrieved' => '2026-12-05'],
                ['url' => 'https://orcid.org/0000-0001-2345-6789', 'supports' => 'education', 'quote' => 'BSc, University of Lagos', 'retrieved' => '2026-12-05'],
                ['url' => '', 'supports' => 'current role', 'quote' => '', 'retrieved' => ''],
            ],
        ])->assertRedirect();

        $scholar = Scholar::where('orcid', '0000-0001-2345-6789')->sole();
        $this->assertSame(['NG'], $scholar->education_countries);
        $this->assertSame('approved', $lead->fresh()->status);
        $this->get('/scholars/'.$scholar->slug)->assertOk()->assertSee('BSc, University of Lagos');
        $this->get('/scholars?studied=NG')->assertSee('Tobi Ade');
    }

    public function test_approval_requires_role_and_tie_sources(): void
    {
        $lead = $this->lead();

        $this->actingAs($this->admin)->post("/admin/queue/{$lead->id}/approve", [
            'name' => 'Tobi Ade', 'track' => 'faculty', 'rank' => 'Professor', 'organization' => 'X', 'country' => 'CA',
            'tie_countries' => ['NG'], 'tie_basis' => ['education'],
            'evidence' => [
                ['url' => 'https://a.example/1', 'supports' => 'current role'],
                ['url' => 'https://a.example/2', 'supports' => 'current role'],
            ],
        ])->assertSessionHasErrors('evidence');

        $this->assertSame(0, Scholar::count());
    }

    public function test_a_photo_is_optional_when_approving(): void
    {
        $lead = $this->lead();
        $this->actingAs($this->admin)->post("/admin/queue/{$lead->id}/approve", [
            'name' => 'Tobi Ade', 'track' => 'faculty', 'rank' => 'Assistant Professor', 'organization' => 'Example Institute', 'country' => 'CA',
            'tie_countries' => ['NG'], 'tie_basis' => ['education'], 'photo_url' => '',
            'evidence' => [
                ['url' => 'https://orcid.org/0000-0001-2345-6789', 'supports' => 'current role'],
                ['url' => 'https://orcid.org/0000-0001-2345-6789', 'supports' => 'education'],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertNull(Scholar::sole()->photo_url);
    }

    public function test_rejecting_keeps_the_person_private(): void
    {
        $lead = $this->lead();
        $this->actingAs($this->admin)->post("/admin/queue/{$lead->id}/reject", ['reason' => 'Visiting researcher'])->assertRedirect();
        $this->assertSame('rejected', $lead->fresh()->status);
        $this->assertSame(0, Scholar::count());
    }

    public function test_a_removal_request_deletes_and_suppresses(): void
    {
        $this->seed(SampleScholarsSeeder::class);
        $scholar = Scholar::where('slug', 'ada-okafor-northgate')->sole();
        $lead = Lead::create(['source' => 'submission', 'source_ref' => 'x', 'kind' => 'remove', 'scholar_id' => $scholar->id, 'name' => 'Ada Okafor', 'notes' => 'Please remove me']);

        $this->actingAs($this->admin)->post("/admin/queue/{$lead->id}/remove")->assertRedirect();

        $this->assertNull(Scholar::where('slug', 'ada-okafor-northgate')->first());
        $this->assertTrue(Suppression::blocks(null, null, 'Ada Okafor', 'Northgate University'));
    }

    public function test_csv_upload_creates_leads(): void
    {
        $csv = "name,role_url,tie_country,organization,country\nNgozi Example,https://uni.example/ngozi,NG,Uni Example,US\n,missing name,,,\n";
        $file = UploadedFile::fake()->createWithContent('roster.csv', $csv);

        $this->actingAs($this->admin)->post('/admin/import/csv', ['file' => $file])->assertRedirect();
        $this->assertSame(['Ngozi Example'], Lead::where('source', 'csv')->pluck('name')->all());
    }

    public function test_every_admin_page_renders(): void
    {
        $this->seed(SampleScholarsSeeder::class);
        $lead = $this->lead();
        $this->actingAs($this->admin);
        foreach (['/admin', '/admin/queue', "/admin/queue/{$lead->id}", '/admin/scholars', '/admin/scholars/ada-okafor-northgate/edit', '/admin/import', '/admin/suppressions'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
