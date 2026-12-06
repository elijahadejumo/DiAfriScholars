<?php

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Features\Database\Seeders\FeaturesDatabaseSeeder;
use Modules\Scholars\Database\Seeders\SampleScholarsSeeder;
use Modules\Scholars\Models\Scholar;
use Tests\TestCase;

class CatalogPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-12-05');
        $this->seed([SampleScholarsSeeder::class, FeaturesDatabaseSeeder::class]);
    }

    public function test_home_shows_counts_and_scholar_of_the_month(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Scholar of the Month')
            ->assertSee('Cleaner water, one membrane at a time')
            ->assertSee('Not only professors');
    }

    public function test_home_maps_are_drawn_from_directory_data(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Where the diaspora works')
            ->assertSee('Documented African ties')
            ->assertSee('dot-map-flow', escape: false)   // Africa-to-host arcs
            ->assertSee('<title>Nigeria: 12</title>', escape: false);
    }

    public function test_public_pages_render(): void
    {
        foreach (['/scholars', '/fields', '/countries', '/featured', '/featured/2026-12', '/about', '/privacy', '/contribute', '/data'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_directory_filters_combine_from_the_query_string(): void
    {
        $this->get('/scholars?tie=NG&track=postdoc')
            ->assertOk()
            ->assertSee('Chiamaka Eze')
            ->assertSee('Emeka Nwosu')
            ->assertDontSee('Kofi Asante');   // postdoc, but tie to Ghana
    }

    public function test_country_page_accepts_only_african_countries(): void
    {
        $this->get('/country/gh')->assertOk()->assertSee('Kwame Mensah')->assertDontSee('Ada Okafor');
        $this->get('/country/us')->assertNotFound();
    }

    public function test_profile_lists_its_sources(): void
    {
        $this->get('/scholars/ada-okafor-northgate')
            ->assertOk()
            ->assertSee('Sources for this profile')
            ->assertSee('Associate Professor, Department of Computer Science')
            ->assertSee('Correct or remove this profile');
    }

    public function test_withdrawn_records_are_hidden_everywhere(): void
    {
        Scholar::where('slug', 'ada-okafor-northgate')->update(['status' => 'withdrawn']);

        $this->get('/scholars/ada-okafor-northgate')->assertNotFound();
        $this->get('/scholars')->assertDontSee('Ada Okafor');
        $this->getJson('/data/scholars.json')->assertOk()->assertJsonMissing(['id' => 'ada-okafor-northgate']);
    }

    public function test_dataset_exports_carry_the_licence_and_evidence(): void
    {
        $this->getJson('/data/scholars.json')
            ->assertOk()
            ->assertJsonPath('license', 'CC BY 4.0')
            ->assertJsonCount(20, 'scholars')
            ->assertJsonStructure(['scholars' => [['id', 'track', 'current', 'african_tie', 'evidence', 'verification']]]);

        $this->get('/data/scholars.csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
