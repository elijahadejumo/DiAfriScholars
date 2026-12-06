<?php

namespace Modules\Scholars\Tests\Unit;

use Modules\Pipeline\Services\LeadImporter;
use Modules\Scholars\Support\Disciplines;
use PHPUnit\Framework\TestCase;

class DisciplinesTest extends TestCase
{
    public function test_every_openalex_subfield_has_a_discipline(): void
    {
        $subfields = json_decode(file_get_contents(dirname(__DIR__, 2).'/resources/data/openalex-subfields.json'), true)['subfields'];

        $this->assertCount(252, $subfields);
        foreach (array_keys($subfields) as $name) {
            $this->assertNotEmpty(Disciplines::forField($name), "No discipline for {$name}");
        }
    }

    public function test_social_sciences_and_humanities_are_split_out(): void
    {
        $this->assertSame(['politics'], Disciplines::forField('Political Science and International Relations'));
        $this->assertSame(['economics'], Disciplines::forField('Economics and Econometrics'));
        $this->assertSame(['business'], Disciplines::forField('Strategy and Management'));
        $this->assertSame(['arts'], Disciplines::forField('Visual Arts and Performing Arts'));
        $this->assertSame(['languages'], Disciplines::forField('Literature and Literary Theory'));
        $this->assertSame(['law'], Disciplines::forField('Law'));
    }

    public function test_typed_fields_map_by_keyword(): void
    {
        $this->assertSame(['economics'], Disciplines::forField('Development economics'));
        $this->assertSame(['politics'], Disciplines::forField('political science'));
        $this->assertSame(['arts'], Disciplines::forField('Theatre studies'));
        $this->assertSame(['computing'], Disciplines::forField('Machine learning'));
        $this->assertSame([], Disciplines::forField('Something else entirely'));
    }

    public function test_disciplines_follow_the_order_of_the_fields(): void
    {
        $this->assertSame(['economics', 'politics', 'mathematics'], Disciplines::fromFields(['Finance', 'Public Administration', 'Applied Mathematics', 'Economics and Econometrics']));
    }

    public function test_splitting_keeps_openalex_names_that_contain_commas(): void
    {
        $this->assertSame(
            ['Safety, Risk, Reliability and Quality', 'Finance', 'development economics'],
            Disciplines::splitFields('safety, risk, reliability and quality, Finance; development economics'),
        );
        $this->assertCount(5, Disciplines::splitFields('a, b, c, d, e, f, g'));
    }

    public function test_discovery_can_target_several_fields_at_once(): void
    {
        $this->assertStringContainsString('topics.field.id:12|14|18|20|32|33', LeadImporter::filter(['NG'], LeadImporter::SOCIAL_FIELDS, 3));
        $this->assertStringNotContainsString('topics.field.id', LeadImporter::filter(['NG'], [], 3));
    }
}
