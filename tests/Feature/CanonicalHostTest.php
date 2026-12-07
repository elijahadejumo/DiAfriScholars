<?php

namespace Tests\Feature;

use Tests\TestCase;

class CanonicalHostTest extends TestCase
{
    public function test_other_addresses_redirect_to_the_canonical_one_in_production(): void
    {
        config(['app.url' => 'https://diafrischolars.com']);
        $this->app['env'] = 'production';

        $this->get('http://www.diafrischolars.com/scholars?track=faculty')
            ->assertStatus(301)
            ->assertRedirect('https://diafrischolars.com/scholars?track=faculty');
        $this->get('http://203.0.113.10/about')->assertRedirect('https://diafrischolars.com/about');
    }

    public function test_nothing_is_redirected_outside_production(): void
    {
        config(['app.url' => 'https://diafrischolars.com']);

        $this->get('http://localhost/up')->assertOk();
    }
}
