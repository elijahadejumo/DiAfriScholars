<?php

namespace Modules\Admin\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Admin\Models\Activity;
use Modules\Pipeline\Models\Suppression;
use Modules\Scholars\Models\Scholar;
use Tests\TestCase;

class ScholarAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        $this->admin = User::factory()->create(['name' => 'Maintainer']);
    }

    /** @return array<string, mixed> */
    private function record(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ngozi Eze', 'orcid' => '0000-0002-1111-2222', 'track' => 'faculty', 'rank' => 'Associate Professor',
            'organization' => 'Example University', 'country' => 'GB',
            'tie_countries' => ['NG'], 'tie_basis' => ['education'], 'fields_text' => 'Economics',
            'evidence' => [
                ['url' => 'https://example.ac.uk/staff/eze', 'supports' => 'current role', 'quote' => 'Associate Professor'],
                ['url' => 'https://orcid.org/0000-0002-1111-2222', 'supports' => 'education', 'quote' => 'BSc, University of Nigeria'],
            ],
        ], $overrides);
    }

    public function test_an_admin_adds_a_researcher(): void
    {
        $this->actingAs($this->admin)->get('/admin/scholars/new')->assertOk()->assertSee('Publish researcher');

        $this->actingAs($this->admin)->post('/admin/scholars', $this->record())->assertSessionHasNoErrors()->assertRedirect();

        $scholar = Scholar::where('orcid', '0000-0002-1111-2222')->sole();
        $this->assertSame('Maintainer', $scholar->reviewer);
        $this->assertSame(['economics'], $scholar->disciplines);
        $this->get('/scholars/'.$scholar->slug)->assertOk()->assertSee('Ngozi Eze');
        $this->assertTrue(Activity::where('action', 'admin.scholars.store')->where('summary', 'Published Ngozi Eze.')->exists());
    }

    public function test_adding_refuses_duplicates_and_suppressed_people(): void
    {
        $this->actingAs($this->admin)->post('/admin/scholars', $this->record());
        $this->actingAs($this->admin)->post('/admin/scholars', $this->record(['name' => 'N. Eze']))->assertSessionHasErrors('name');

        Suppression::create(['name' => 'Bola Ade', 'organization' => 'Example University', 'reason' => 'Asked to be removed']);
        $this->actingAs($this->admin)->post('/admin/scholars', $this->record(['name' => 'Bola Ade', 'orcid' => '']))->assertSessionHasErrors('name');

        $this->assertSame(1, Scholar::count());
        $this->assertSame(0, Activity::where('action', 'admin.scholars.store')->where('summary', 'like', '%Bola%')->count());
    }

    public function test_an_admin_uploads_a_photo_when_editing(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $this->actingAs($this->admin)->post('/admin/scholars', $this->record());
        $scholar = Scholar::sole();

        $this->actingAs($this->admin)->put("/admin/scholars/{$scholar->slug}", $this->record([
            'rank' => 'Professor',
            'photo_file' => UploadedFile::fake()->image('eze.jpg', 900, 1200),
        ]))->assertSessionHasNoErrors();

        $scholar->refresh();
        $this->assertSame('Professor', $scholar->rank);
        $this->assertNotNull($scholar->photo_path);
        Storage::disk('public')->assertExists($scholar->photo_path);
        $this->assertSame([], Storage::disk('local')->allFiles('photos-pending'));
    }

    public function test_the_list_shows_edit_and_remove(): void
    {
        $this->actingAs($this->admin)->post('/admin/scholars', $this->record());
        $scholar = Scholar::sole();

        $this->actingAs($this->admin)->get('/admin/scholars')->assertOk()
            ->assertSee('Add researcher')
            ->assertSee(route('admin.scholars.edit', $scholar).'#remove', false);
    }
}
