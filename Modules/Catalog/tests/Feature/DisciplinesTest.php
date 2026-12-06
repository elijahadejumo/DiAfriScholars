<?php

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Scholars\Database\Seeders\SampleScholarsSeeder;
use Modules\Scholars\Models\Scholar;
use Tests\TestCase;

class DisciplinesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(SampleScholarsSeeder::class);
        Scholar::where('name', 'Kofi Asante')->sole()->update(['fields' => ['Economics and Econometrics', 'Political Science and International Relations']]);
    }

    public function test_disciplines_are_derived_from_fields(): void
    {
        $this->assertSame(['economics', 'politics'], Scholar::where('name', 'Kofi Asante')->sole()->disciplines);
    }

    public function test_discipline_pages_and_filter(): void
    {
        $this->get('/discipline/economics')->assertOk()->assertSee('Economics and Finance')->assertSee('Kofi Asante')->assertDontSee('Ada Okafor');
        $this->get('/scholars?discipline=politics')->assertOk()->assertSee('Kofi Asante')->assertDontSee('Ada Okafor');
        $this->get('/discipline/alchemy')->assertNotFound();
    }

    public function test_every_discipline_is_listed_even_with_no_entries_yet(): void
    {
        $this->get('/fields')->assertOk()
            ->assertSee('Economics and Finance')
            ->assertSee('Political Science and Public Policy')
            ->assertSee('Arts, Music and Performance')
            ->assertSee('Business and Management')
            ->assertSee('Physics and Astronomy');

        $this->get('/')->assertOk()->assertSee('Disciplines')->assertSee(route('discipline.show', 'economics'), false);
        $this->get('/scholars/'.Scholar::where('name', 'Kofi Asante')->value('slug'))->assertOk()->assertSee(route('discipline.show', 'politics'), false);
    }
}
