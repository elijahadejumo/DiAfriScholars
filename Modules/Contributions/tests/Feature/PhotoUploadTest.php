<?php

namespace Modules\Contributions\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Services\PhotoUpload;
use Modules\Scholars\Models\Scholar;
use Tests\TestCase;

class PhotoUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response('<html><body>Kemi Adebayo</body></html>')]);
    }

    private function submit(array $overrides = [])
    {
        return $this->post('/contribute/submit', array_merge([
            'kind' => 'add', 'name' => 'Kemi Adebayo', 'is_self' => '1', 'organization' => 'Example University', 'country' => 'GB',
            'role_url' => 'https://www.example.ac.uk/people/kadebayo', 'tie_country' => 'NG', 'tie_basis' => 'education',
            'tie_url' => 'https://www.example.ac.uk/people/kadebayo/cv.pdf', 'started' => now()->subMinute()->timestamp,
            'photo_file' => UploadedFile::fake()->image('me.jpg', 1600, 1200), 'photo_consent' => '1',
        ], $overrides));
    }

    private function approve(Lead $lead, array $extra = [])
    {
        return $this->actingAs(User::factory()->create())->post("/admin/queue/{$lead->id}/approve", array_merge([
            'name' => 'Kemi Adebayo', 'track' => 'faculty', 'rank' => 'Lecturer', 'organization' => 'Example University', 'country' => 'GB',
            'tie_countries' => ['NG'], 'tie_basis' => ['education'],
            'evidence' => [
                ['url' => 'https://www.example.ac.uk/people/kadebayo', 'supports' => 'current role'],
                ['url' => 'https://www.example.ac.uk/people/kadebayo/cv.pdf', 'supports' => 'education'],
            ],
        ], $extra));
    }

    public function test_an_upload_is_cleaned_resized_and_kept_private_until_approved(): void
    {
        $this->submit()->assertRedirect('/contribute/thanks');

        $lead = Lead::sole();
        $this->assertStringStartsWith('photos-pending/', $lead->photo_upload);
        Storage::disk('local')->assertExists($lead->photo_upload);
        $this->assertSame([], Storage::disk('public')->allFiles());   // nothing public yet

        $bytes = Storage::disk('local')->get($lead->photo_upload);
        $info = getimagesizefromstring($bytes);
        $this->assertSame('image/webp', $info['mime']);               // re-encoded, metadata dropped
        $this->assertSame(640, max($info[0], $info[1]));              // downscaled

        $this->get("/admin/queue/{$lead->id}/upload")->assertRedirect('/admin/login'); // admins only
    }

    public function test_a_photo_needs_consent_and_must_be_an_image(): void
    {
        $this->submit(['photo_consent' => null])->assertSessionHasErrors('photo_consent');
        $this->submit(['photo_file' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')])->assertSessionHasErrors('photo_file');
        $this->submit(['photo_file' => UploadedFile::fake()->image('tiny.png', 50, 50)])->assertSessionHasErrors('photo_file');
        $this->assertSame(0, Lead::count());
    }

    public function test_approving_publishes_the_upload(): void
    {
        $this->submit();
        $lead = Lead::sole();
        $pending = $lead->photo_upload;

        $this->approve($lead, ['use_upload' => '1'])->assertSessionHasNoErrors();

        $scholar = Scholar::sole();
        $this->assertStringStartsWith('photos/', $scholar->photo_path);
        Storage::disk('public')->assertExists($scholar->photo_path);
        Storage::disk('local')->assertMissing($pending);
        $this->get("/scholars/{$scholar->slug}")->assertSee('src="/storage/'.$scholar->photo_path.'"', false);
    }

    public function test_unticking_the_upload_deletes_it_and_rejecting_deletes_it(): void
    {
        $this->submit();
        $lead = Lead::sole();
        $pending = $lead->photo_upload;
        $this->approve($lead)->assertSessionHasNoErrors();  // use_upload not ticked
        Storage::disk('local')->assertMissing($pending);
        $this->assertNull(Scholar::sole()->photo_path);

        $this->submit(['name' => 'Other Person']);
        $other = Lead::where('name', 'Other Person')->sole();
        $this->actingAs(User::factory()->create())->post("/admin/queue/{$other->id}/reject", ['reason' => 'Spam']);
        Storage::disk('local')->assertMissing($other->photo_upload);
    }

    public function test_removing_a_scholar_deletes_their_stored_photo(): void
    {
        $this->submit();
        $this->approve(Lead::sole(), ['use_upload' => '1']);
        $scholar = Scholar::sole();
        $path = $scholar->photo_path;

        $this->actingAs(User::factory()->create())->delete("/admin/scholars/{$scholar->slug}", ['reason' => 'Requested'])->assertRedirect();
        Storage::disk('public')->assertMissing($path);
    }

    public function test_cleaning_rejects_files_that_are_not_images(): void
    {
        $this->expectException(\RuntimeException::class);
        $tmp = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($tmp, '<?php echo "not an image";');
        app(PhotoUpload::class)->clean($tmp);
    }
}
