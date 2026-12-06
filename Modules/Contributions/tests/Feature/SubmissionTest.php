<?php

namespace Modules\Contributions\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Pipeline\Models\Lead;
use Modules\Scholars\Database\Seeders\SampleScholarsSeeder;
use Tests\TestCase;

class SubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response('<html><title>Staff</title><body>Dr Kemi Adebayo, Assistant Professor</body></html>')]);
    }

    private function valid(array $overrides = []): array
    {
        return array_merge([
            'kind' => 'add',
            'name' => 'Kemi Adebayo',
            'is_self' => '0',
            'organization' => 'Example University',
            'role' => 'Assistant Professor',
            'country' => 'GB',
            'role_url' => 'https://www.example.ac.uk/people/kadebayo',
            'tie_country' => 'NG',
            'tie_basis' => 'education',
            'tie_url' => 'https://www.example.ac.uk/people/kadebayo/cv.pdf',
            'started' => now()->subMinute()->timestamp,
        ], $overrides);
    }

    public function test_form_renders(): void
    {
        $this->get('/contribute/submit')->assertOk()->assertSee('Add a scholar')->assertSee('Link that shows this role');
    }

    public function test_a_submission_goes_to_the_private_queue_and_shows_a_success_message(): void
    {
        $this->post('/contribute/submit', $this->valid())->assertRedirect('/contribute/thanks');
        $this->get('/contribute/thanks')->assertOk()->assertSee('Your submission was received');

        $lead = Lead::sole();
        $this->assertSame('submission', $lead->source);
        $this->assertSame('new', $lead->status);
        $this->assertSame('NG', $lead->tie_country);
        $this->get('/scholars')->assertDontSee('Kemi Adebayo'); // not public
    }

    public function test_links_are_checked_for_the_persons_name(): void
    {
        $this->post('/contribute/submit', $this->valid());
        $this->assertTrue(Lead::sole()->fresh()->checks['role']['name_found'] ?? false);
    }

    public function test_people_working_in_africa_are_not_eligible(): void
    {
        $this->post('/contribute/submit', $this->valid(['country' => 'NG']))->assertSessionHasErrors('country');
        $this->assertSame(0, Lead::count());
    }

    public function test_spam_traps(): void
    {
        $this->post('/contribute/submit', $this->valid(['website' => 'http://spam.example']))->assertSessionHasErrors('website');
        $this->post('/contribute/submit', $this->valid(['started' => now()->timestamp]))->assertSessionHasErrors('name');
        $this->assertSame(0, Lead::count());
    }

    public function test_removal_requests_need_only_the_profile_and_a_reason(): void
    {
        $this->seed(SampleScholarsSeeder::class);

        $this->post('/contribute/submit', [
            'kind' => 'remove', 'scholar' => 'ada-okafor-northgate', 'name' => 'Ada Okafor', 'is_self' => '1',
            'notes' => 'Please remove my profile.', 'started' => now()->subMinute()->timestamp,
        ])->assertRedirect('/contribute/thanks');

        $this->assertSame('remove', Lead::sole()->kind);
    }
}
