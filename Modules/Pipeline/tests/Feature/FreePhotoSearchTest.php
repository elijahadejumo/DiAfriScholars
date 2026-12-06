<?php

namespace Modules\Pipeline\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Pipeline\Services\InstitutionDomain;
use Modules\Pipeline\Services\PhotoFinder;
use Modules\Pipeline\Services\SitemapSearch;
use Tests\TestCase;

/**
 * The free photo search. Hosts are public IP literals so the SSRF-safe
 * fetcher needs no DNS in tests.
 */
class FreePhotoSearchTest extends TestCase
{
    use RefreshDatabase;

    private const HOST = '93.184.216.34';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Http::preventStrayRequests();
    }

    private function fakeSite(): void
    {
        $h = self::HOST;
        Http::fake([
            "{$h}/robots.txt" => Http::response("User-agent: *\nDisallow: /private/\nSitemap: https://{$h}/sitemap_index.xml\n"),
            "{$h}/sitemap_index.xml" => Http::response("<sitemapindex><sitemap><loc>https://{$h}/people-sitemap.xml</loc></sitemap></sitemapindex>"),
            "{$h}/people-sitemap.xml" => Http::response("<urlset>
                <url><loc>https://{$h}/news/mewomo-wins-award</loc></url>
                <url><loc>https://{$h}/people/oluwatosin-mewomo</loc></url>
                <url><loc>https://{$h}/private/mewomo-hr-file</loc></url>
                <url><loc>https://{$h}/people/jane-doe</loc></url>
            </urlset>"),
            "{$h}/people/oluwatosin-mewomo" => Http::response('<html><img src="/img/logo.svg" alt="Logo"><img src="/img/staff/mewomo.jpg" alt="Oluwatosin Mewomo"></html>'),
            "{$h}/news/mewomo-wins-award" => Http::response('<html><p>News</p></html>'),
            'api.ror.org/*' => Http::response(['links' => [['type' => 'website', 'value' => "https://{$h}/"]]]),
        ]);
    }

    public function test_sitemap_search_finds_the_staff_page_first_and_respects_robots(): void
    {
        $this->fakeSite();
        $found = app(SitemapSearch::class)->find(self::HOST, 'Oluwatosin Temitope Mewomo');

        $this->assertSame('https://'.self::HOST.'/people/oluwatosin-mewomo', $found[0]);       // profile path + first name ranks first
        $this->assertNotContains('https://'.self::HOST.'/private/mewomo-hr-file', $found);    // robots.txt Disallow
        $this->assertNotContains('https://'.self::HOST.'/people/jane-doe', $found);
    }

    public function test_institution_domain_comes_from_ror(): void
    {
        $this->fakeSite();
        $this->assertSame(self::HOST, app(InstitutionDomain::class)->for('https://ror.org/0abc123', null));
    }

    public function test_institution_matching_by_name_ignores_rors_wrong_choice_and_near_misses(): void
    {
        $org = fn ($name, $site) => ['names' => [['value' => $name, 'types' => ['ror_display']]], 'links' => [['type' => 'website', 'value' => $site]]];
        Http::fake(['api.ror.org/*' => Http::sequence()
            ->push(['items' => [
                ['chosen' => true, 'organization' => $org('Batken State University', 'http://batmu.kg/')],
                ['chosen' => false, 'organization' => $org('Kent State University', 'https://www.kent.edu/')],
            ]])
            ->push(['items' => [['chosen' => true, 'organization' => $org('Avon Medical Centre', 'https://avon.example/')]]]),
        ]);

        $domains = app(InstitutionDomain::class);
        $this->assertSame('kent.edu', $domains->for(null, 'Kent State University'));
        $this->assertNull($domains->for(null, 'Haven Medical Centre'));
    }

    public function test_full_free_search_finds_a_confident_photo_on_the_staff_page(): void
    {
        $this->fakeSite();
        $photo = app(PhotoFinder::class)->confident('Oluwatosin Temitope Mewomo', null, [], 'Example University', 'https://ror.org/0abc123');

        $this->assertSame('https://'.self::HOST.'/img/staff/mewomo.jpg', $photo['url']);
        $this->assertSame('https://'.self::HOST.'/people/oluwatosin-mewomo', $photo['source']);
    }
}
