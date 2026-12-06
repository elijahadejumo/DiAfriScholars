<?php

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Pipeline\Services\PhotoFinder;
use Modules\Scholars\Database\Seeders\SampleScholarsSeeder;
use Modules\Scholars\Models\Scholar;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(SampleScholarsSeeder::class);
    }

    public function test_a_linked_photo_is_shown_from_its_source_without_a_referrer(): void
    {
        Scholar::where('slug', 'ada-okafor-northgate')->update([
            'photo_url' => 'https://upload.example/ada.jpg',
            'photo_source' => 'https://northgate.example/people/aokafor',
        ]);

        $this->get('/scholars/ada-okafor-northgate')
            ->assertOk()
            ->assertSee('src="https://upload.example/ada.jpg"', false)
            ->assertSee('referrerpolicy="no-referrer"', false)
            ->assertSee('onerror="this.remove()"', false)   // falls back to the avatar
            ->assertSee('Photo shown from')
            ->assertSee('northgate.example');

        $this->getJson('/data/scholars.json')->assertJsonFragment(['photo' => ['url' => 'https://upload.example/ada.jpg', 'source' => 'https://northgate.example/people/aokafor']]);
    }

    public function test_without_a_photo_an_avatar_is_shown(): void
    {
        $this->get('/scholars/ada-okafor-northgate')
            ->assertOk()
            ->assertSee('<circle cx="32" cy="25" r="12"/>', false)
            ->assertDontSee('<img src=', false)
            ->assertDontSee('Photo shown from');
    }

    public function test_photo_finder_suggests_wikidata_and_page_images_but_skips_logos(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'query.wikidata.org/*' => Http::response(['results' => ['bindings' => [[
                'item' => ['value' => 'http://www.wikidata.org/entity/Q1'],
                'img' => ['value' => 'http://commons.wikimedia.org/wiki/Special:FilePath/Ada.jpg'],
            ]]]]),
            '*' => Http::response('<html><head><meta property="og:image" content="https://uni.example/logo.png"></head>
                <body><img src="/staff/okafor-ada.jpg" alt="Ada Okafor"><img src="/campus.jpg" alt="Campus"></body></html>'),
        ]);

        $found = app(PhotoFinder::class)->candidates('Ada Okafor', '0000-0001-2345-6789', ['https://93.184.216.34/people/okafor']);
        $urls = array_column($found, 'url');

        $this->assertSame('https://commons.wikimedia.org/wiki/Special:FilePath/Ada.jpg?width=480', $urls[0]);
        $this->assertContains('https://93.184.216.34/staff/okafor-ada.jpg', $urls);
        $this->assertNotContains('https://uni.example/logo.png', $urls);       // logos skipped
        $this->assertNotContains('https://93.184.216.34/campus.jpg', $urls);  // not about the person
    }
}
