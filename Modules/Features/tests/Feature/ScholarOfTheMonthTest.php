<?php

namespace Modules\Features\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Features\Database\Seeders\FeaturesDatabaseSeeder;
use Modules\Features\Models\Feature;
use Modules\Scholars\Database\Seeders\SampleScholarsSeeder;
use Modules\Scholars\Models\Scholar;
use Tests\TestCase;

class ScholarOfTheMonthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-12-05');
        $this->seed([SampleScholarsSeeder::class, FeaturesDatabaseSeeder::class]);
    }

    public function test_current_feature_is_this_month(): void
    {
        $this->assertSame('2026-12', Feature::current()->month);
    }

    public function test_unapproved_living_scholar_is_never_shown(): void
    {
        Feature::where('month', '2026-12')->update(['approved_at' => null]);

        $this->assertSame('2026-11', Feature::current()->month);
        $this->get('/featured/2026-12')->assertNotFound();
    }

    public function test_legacy_feature_needs_no_approval(): void
    {
        $this->get('/featured/2026-10')->assertOk()->assertSee('written from the published sources');
    }

    public function test_future_features_are_not_published_early(): void
    {
        Feature::create([
            'month' => '2027-01',
            'scholar_id' => Scholar::where('slug', 'ada-okafor-northgate')->value('id'),
            'headline' => 'Not yet',
            'summary' => 'Scheduled for next month.',
            'approved_at' => '2026-12-01',
        ]);

        $this->get('/featured/2027-01')->assertNotFound();
        $this->get('/featured')->assertDontSee('Not yet');
    }
}
