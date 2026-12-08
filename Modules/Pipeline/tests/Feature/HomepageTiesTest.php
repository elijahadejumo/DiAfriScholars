<?php

namespace Modules\Pipeline\Tests\Feature;

use Mockery\MockInterface;
use Modules\Pipeline\Services\AfricanInstitutions;
use Modules\Pipeline\Services\HomepageTies;
use Modules\Pipeline\Services\PageCheck;
use Tests\TestCase;

class HomepageTiesTest extends TestCase
{
    private function pages(array $bodies): void
    {
        $this->mock(PageCheck::class, function (MockInterface $mock) use ($bodies) {
            $mock->shouldReceive('fetch')->andReturnUsing(fn (string $url) => isset($bodies[$url])
                ? ['status' => 200, 'body' => $bodies[$url], 'final_url' => $url, 'error' => null]
                : ['status' => 404, 'body' => '', 'final_url' => $url, 'error' => null]);
        });
    }

    public function test_a_degree_at_an_african_university_is_found_without_the_country_named(): void
    {
        $tie = app(HomepageTies::class)->scan('<h2>Education</h2><div>Bachelors Degree - Computer Science</div><div>University of Port Harcourt- 2015 - 2019</div>');

        $this->assertSame(['NG', 'education', 'University of Port Harcourt', 'University of Port Harcourt- 2015 - 2019'],
            [$tie['country'], $tie['basis'], $tie['institution'], $tie['quote']]);
    }

    public function test_countries_birth_and_jobs_are_recognised(): void
    {
        $scan = fn (string $html) => app(HomepageTies::class)->scan($html);

        $this->assertSame('birth_or_upbringing', $scan('<p>I was born and raised in Lagos, Nigeria.</p>')['basis']);
        $this->assertSame('ET', $scan('<p>MSc in Computer Science, Addis Ababa, Ethiopia (2014)</p>')['country']);
        $this->assertSame('affiliation_history', $scan('<li>Assistant Lecturer, Obafemi Awolowo University (2012–2015)</li>')['basis']);
        // A degree beats a job on the same page.
        $this->assertSame('education', $scan('<li>Lecturer, University of Ibadan</li><li>PhD, University of Cape Town</li>')['basis']);
    }

    public function test_mentions_of_africa_that_are_not_ties_are_ignored(): void
    {
        $scan = fn (string $html) => app(HomepageTies::class)->scan($html);

        $this->assertNull($scan('<p>I gave a talk about Africa to visiting students.</p><p>We ran a workshop in Kenya in 2023.</p>'));
        $this->assertNull($scan('<p>Chad Smith and I study software ecosystems.</p>'));
        $this->assertNull($scan('<p>PhD, Papua New Guinea University of Technology</p>'));
        $this->assertNull($scan('<p>PhD, Carnegie Mellon University; BSc, University of Toronto</p>'));
        // A short African name inside a longer one abroad.
        $this->assertNull($scan('<p>Guest researcher, National Institute of Standards and Technology (NIST), Gaithersburg, USA</p>'));
        $this->assertNull($scan('<p>PhD, Victoria University of Wellington</p>'));
        $this->assertNull($scan('<p>BSc, Victoria University, Melbourne, Australia</p>'));
    }

    public function test_only_the_persons_own_page_counts_and_about_pages_are_followed(): void
    {
        $this->pages([
            'https://lab.example/' => '<title>Software Lab</title><p>Alumni: BSc, University of Lagos</p>',
            'https://ada.example/' => '<title>Ada Okafor</title><a href="/about/">About me</a><a href="/cv.pdf">CV</a>',
            'https://ada.example/about/' => '<p>BSc in Physics, University of Lagos</p>',
        ]);

        $this->assertNull(app(HomepageTies::class)->find('Ada Okafor', ['https://lab.example/']));

        $tie = app(HomepageTies::class)->find('Ada Okafor', ['https://www.linkedin.com/in/ada', 'https://ada.example/']);
        $this->assertSame(['https://ada.example/about/', 'NG', 'education'], [$tie['url'], $tie['country'], $tie['basis']]);
    }

    public function test_the_institution_list_does_not_match_common_universities_abroad(): void
    {
        $list = app(AfricanInstitutions::class);

        foreach (['George Mason University', 'The Open University', 'American University', 'University of Toronto', 'Technical University of Munich'] as $abroad) {
            $this->assertNull($list->find($abroad), $abroad);
        }
        $this->assertSame('GH', $list->find('Kwame Nkrumah University of Science and Technology')['country']);
    }
}
