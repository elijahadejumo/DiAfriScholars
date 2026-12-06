<?php

namespace Modules\Scholars\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Scholars\Models\Scholar;
use Modules\Scholars\Support\Countries;

/**
 * FICTIONAL sample records for local development and design review.
 *
 * Every person, institution and URL below is invented. Domains use the
 * reserved .example TLD, and no ORCID or OpenAlex IDs are set, so no record
 * can be mistaken for, or collide with, a real person. Never run this
 * seeder against a production database.
 */
class SampleScholarsSeeder extends Seeder
{
    /** Fictional host institutions: name => [domain, country]. */
    private const ORGS = [
        'Northgate University' => ['northgate.example', 'US'],
        'Lakeshore Institute of Technology' => ['lakeshore-tech.example', 'US'],
        'Brookfield Research Laboratory' => ['brookfield-lab.example', 'US'],
        'Corvane AI Research' => ['corvane.example', 'US'],
        'University of Wexmoor' => ['wexmoor.example', 'GB'],
        'Marlow Institute for Health Research' => ['marlow-health.example', 'GB'],
        'Halden Technical University' => ['halden-tu.example', 'DE'],
        'Veldt Systems Research' => ['veldt.example', 'NL'],
        'Arden Climate Institute' => ['arden-climate.example', 'NL'],
        'St. Albrecht University' => ['st-albrecht.example', 'CA'],
        'Université de Montclaire' => ['montclaire.example', 'FR'],
        'Eastvale University' => ['eastvale.example', 'AU'],
        'Kestrel Institute' => ['kestrel.example', 'SE'],
    ];

    public function run(): void
    {
        foreach ($this->people() as $p) {
            [$domain, $country] = self::ORGS[$p['org']];
            $slug = Str::slug($p['name']).'-'.Str::of($domain)->before('.')->before('-')->lower();
            $handle = Str::of($p['name'])->explode(' ')->map(fn ($s) => Str::lower($s))->pipe(fn ($c) => Str::substr($c->first(), 0, 1).$c->last());
            $tie = $p['tie'][0];
            $retrieved = $p['verified'];

            $evidence = [
                'e1' => [
                    'url' => "https://{$domain}/people/{$handle}",
                    'supports' => 'current role',
                    'quote' => trim($p['rank'].', '.($p['unit'] ?? $p['org']), ', '),
                    'retrieved' => $retrieved,
                ],
                'e2' => match ($p['basis']) {
                    'roster' => [
                        'url' => 'https://diaspora-fellows.example/fellows/'.$handle,
                        'supports' => 'african tie',
                        'quote' => 'Fellows are scholars born in '.Countries::name($tie).' and based abroad',
                        'retrieved' => $retrieved,
                    ],
                    'birth_or_upbringing' => [
                        'url' => "https://{$domain}/news/profile-{$handle}",
                        'supports' => 'african tie',
                        'quote' => 'grew up in '.$p['city'].', '.Countries::name($tie),
                        'retrieved' => $retrieved,
                    ],
                    'self_declared' => [
                        'url' => 'https://orcid.example/self-submission/'.$handle,
                        'supports' => 'african tie',
                        'quote' => 'Self-declared tie to '.Countries::name($tie).', confirmed by ORCID sign-in',
                        'retrieved' => $retrieved,
                    ],
                    default => [
                        'url' => "https://{$domain}/~{$handle}/cv.pdf",
                        'supports' => 'education',
                        'quote' => "B.Sc., University of Example, {$p['city']}, ".Countries::name($tie),
                        'retrieved' => $retrieved,
                    ],
                },
            ];

            $education = [];
            if ($p['track'] !== 'doctoral') {
                $education[] = ['degree' => 'PhD', 'institution' => $p['phd'] ?? 'University of Wexmoor', 'country' => self::ORGS[$p['phd'] ?? 'University of Wexmoor'][1], 'year' => $p['phd_year'] ?? null, 'evidence' => ['e1']];
            }
            if ($p['basis'] === 'education') {
                $education[] = ['degree' => 'BSc', 'institution' => "University of Example, {$p['city']}", 'country' => $tie, 'year' => null, 'evidence' => ['e2']];
            }

            Scholar::updateOrCreate(['slug' => $slug], [
                'status' => 'published',
                'name' => $p['name'],
                'name_alternatives' => [],
                'track' => $p['track'],
                'rank' => $p['rank'],
                'organization' => $p['org'],
                'organization_ror' => null,
                'country' => $country,
                'unit' => $p['unit'] ?? null,
                'current_evidence' => ['e1'],
                'tie_countries' => $p['tie'],
                'tie_basis' => [$p['basis']],
                'tie_evidence' => ['e2'],
                'fields' => $p['fields'],
                'education' => $education,
                'open_to' => $p['open_to'] ?? [],
                'links' => ['homepage' => "https://{$domain}/~{$handle}"],
                'evidence' => $evidence,
                'works_count' => $p['works'] ?? null,
                'last_verified' => $p['verified'],
                'verification_method' => $p['track'] === 'doctoral' ? 'contribution' : 'pipeline_and_human',
                'reviewer' => 'maintainer',
                'claimed_by_owner' => $p['track'] === 'doctoral',
                'created_at' => $p['verified'],
            ]);
        }
    }

    /** @return list<array<string, mixed>> */
    private function people(): array
    {
        return [
            ['name' => 'Ada Okafor', 'track' => 'faculty', 'rank' => 'Associate Professor', 'org' => 'Northgate University', 'unit' => 'Department of Computer Science', 'tie' => ['NG'], 'basis' => 'education', 'city' => 'Enugu', 'fields' => ['Software engineering', 'Computer security'], 'open_to' => ['accepting_students', 'mentoring'], 'works' => 64, 'phd' => 'Lakeshore Institute of Technology', 'phd_year' => 2015, 'verified' => '2026-11-28'],
            ['name' => 'Halima Yusuf', 'track' => 'faculty', 'rank' => 'Associate Professor', 'org' => 'Lakeshore Institute of Technology', 'unit' => 'Department of Chemical Engineering', 'tie' => ['NG'], 'basis' => 'education', 'city' => 'Zaria', 'fields' => ['Water treatment', 'Process engineering'], 'open_to' => ['accepting_students', 'mentoring', 'reviewing'], 'works' => 71, 'phd' => 'University of Wexmoor', 'phd_year' => 2012, 'verified' => '2026-12-02'],
            ['name' => 'Tunde Adeyemi', 'track' => 'faculty', 'rank' => 'Professor', 'org' => 'University of Wexmoor', 'unit' => 'School of Electrical and Electronic Engineering', 'tie' => ['NG'], 'basis' => 'education', 'city' => 'Ile-Ife', 'fields' => ['Power systems', 'Renewable energy'], 'open_to' => ['examining', 'speaking'], 'works' => 142, 'phd' => 'University of Wexmoor', 'phd_year' => 2004, 'verified' => '2026-11-15'],
            ['name' => 'Ibrahim Musa', 'track' => 'research_scientist', 'rank' => 'Staff Scientist', 'org' => 'Brookfield Research Laboratory', 'unit' => 'Materials Science Division', 'tie' => ['NG'], 'basis' => 'birth_or_upbringing', 'city' => 'Kano', 'fields' => ['Materials science', 'Battery chemistry'], 'open_to' => ['collaborating', 'reviewing'], 'works' => 53, 'phd' => 'Northgate University', 'phd_year' => 2014, 'verified' => '2026-11-20'],
            ['name' => 'Ngozi Umeh', 'track' => 'industry_research', 'rank' => 'Senior Research Scientist', 'org' => 'Corvane AI Research', 'unit' => 'Language Technologies', 'tie' => ['NG'], 'basis' => 'education', 'city' => 'Nsukka', 'fields' => ['Natural language processing', 'Machine learning'], 'open_to' => ['mentoring', 'speaking'], 'works' => 38, 'phd' => 'Northgate University', 'phd_year' => 2018, 'verified' => '2026-12-03'],
            ['name' => 'Chiamaka Eze', 'track' => 'postdoc', 'rank' => 'Postdoctoral Research Fellow', 'org' => 'Halden Technical University', 'unit' => 'Institute of Computational Biology', 'tie' => ['NG'], 'basis' => 'education', 'city' => 'Owerri', 'fields' => ['Bioinformatics', 'Machine learning'], 'open_to' => ['collaborating'], 'works' => 17, 'phd' => 'Halden Technical University', 'phd_year' => 2024, 'verified' => '2026-12-04'],
            ['name' => 'Emeka Nwosu', 'track' => 'postdoc', 'rank' => 'Research Fellow', 'org' => 'Lakeshore Institute of Technology', 'unit' => 'Department of Physics', 'tie' => ['NG'], 'basis' => 'education', 'city' => 'Lagos', 'fields' => ['Quantum computing', 'Condensed matter physics'], 'open_to' => ['collaborating'], 'works' => 12, 'phd' => 'University of Wexmoor', 'phd_year' => 2023, 'verified' => '2026-11-30'],
            ['name' => 'Folake Ogunleye', 'track' => 'research_scientist', 'rank' => 'Research Scientist', 'org' => 'Marlow Institute for Health Research', 'unit' => 'Infection and Immunity Programme', 'tie' => ['NG'], 'basis' => 'roster', 'city' => 'Ibadan', 'fields' => ['Immunology', 'Infectious diseases'], 'open_to' => ['reviewing'], 'works' => 44, 'phd' => 'University of Wexmoor', 'phd_year' => 2016, 'verified' => '2026-10-21'],
            ['name' => 'Olumide Bakare', 'track' => 'industry_research', 'rank' => 'Principal Data Scientist', 'org' => 'Veldt Systems Research', 'unit' => 'Applied Statistics Group', 'tie' => ['NG'], 'basis' => 'education', 'city' => 'Abeokuta', 'fields' => ['Statistics', 'Machine learning'], 'open_to' => ['mentoring'], 'works' => 21, 'phd' => 'Halden Technical University', 'phd_year' => 2017, 'verified' => '2026-10-30'],
            ['name' => 'Amina Bello', 'track' => 'doctoral', 'rank' => 'PhD Candidate', 'org' => 'University of Wexmoor', 'unit' => 'Department of Mathematics', 'tie' => ['NG'], 'basis' => 'self_declared', 'city' => 'Kaduna', 'fields' => ['Applied mathematics', 'Numerical analysis'], 'open_to' => ['collaborating'], 'works' => 3, 'verified' => '2026-12-01'],
            ['name' => 'Seun Ajayi', 'track' => 'doctoral', 'rank' => 'Doctoral Researcher', 'org' => 'Halden Technical University', 'unit' => 'Institute of Flight Systems', 'tie' => ['NG'], 'basis' => 'self_declared', 'city' => 'Akure', 'fields' => ['Aerospace engineering', 'Control systems'], 'works' => 2, 'verified' => '2026-11-24'],
            ['name' => 'Kwame Mensah', 'track' => 'faculty', 'rank' => 'Assistant Professor', 'org' => 'St. Albrecht University', 'unit' => 'Department of Civil Engineering', 'tie' => ['GH'], 'basis' => 'education', 'city' => 'Kumasi', 'fields' => ['Structural engineering', 'Earthquake engineering'], 'open_to' => ['accepting_students'], 'works' => 29, 'phd' => 'St. Albrecht University', 'phd_year' => 2019, 'verified' => '2026-11-11'],
            ['name' => 'Wanjiru Kamau', 'track' => 'faculty', 'rank' => 'Senior Lecturer', 'org' => 'Eastvale University', 'unit' => 'School of Public Health', 'tie' => ['KE'], 'basis' => 'education', 'city' => 'Nairobi', 'fields' => ['Epidemiology', 'Biostatistics'], 'open_to' => ['mentoring', 'examining'], 'works' => 58, 'phd' => 'Eastvale University', 'phd_year' => 2013, 'verified' => '2026-11-05'],
            ['name' => 'Yonas Tesfaye', 'track' => 'industry_research', 'rank' => 'Research Engineer', 'org' => 'Veldt Systems Research', 'unit' => 'Perception Lab', 'tie' => ['ET'], 'basis' => 'education', 'city' => 'Addis Ababa', 'fields' => ['Computer vision', 'Robotics'], 'works' => 19, 'phd' => 'Halden Technical University', 'phd_year' => 2020, 'verified' => '2026-11-18'],
            ['name' => 'Thandiwe Nkosi', 'track' => 'faculty', 'rank' => 'Professor', 'org' => 'Kestrel Institute', 'unit' => 'Department of Chemistry', 'tie' => ['ZA'], 'basis' => 'education', 'city' => 'Durban', 'fields' => ['Catalysis', 'Green chemistry'], 'open_to' => ['speaking', 'examining'], 'works' => 117, 'phd' => 'Kestrel Institute', 'phd_year' => 2006, 'verified' => '2026-10-12'],
            ['name' => 'Fatou Diop', 'track' => 'research_scientist', 'rank' => 'Research Scientist', 'org' => 'Arden Climate Institute', 'unit' => 'Climate Dynamics Group', 'tie' => ['SN'], 'basis' => 'education', 'city' => 'Dakar', 'fields' => ['Climate modelling', 'Atmospheric science'], 'open_to' => ['collaborating', 'speaking'], 'works' => 36, 'phd' => 'Université de Montclaire', 'phd_year' => 2015, 'verified' => '2026-11-08'],
            ['name' => 'Kofi Asante', 'track' => 'postdoc', 'rank' => 'Postdoctoral Researcher', 'org' => 'Université de Montclaire', 'unit' => "Laboratoire d'informatique", 'tie' => ['GH'], 'basis' => 'education', 'city' => 'Accra', 'fields' => ['Cryptography', 'Distributed systems'], 'works' => 9, 'phd' => 'Université de Montclaire', 'phd_year' => 2024, 'verified' => '2026-11-26'],
            ['name' => 'Mariam Hassan', 'track' => 'faculty', 'rank' => 'Assistant Professor', 'org' => 'Northgate University', 'unit' => 'Department of Biomedical Engineering', 'tie' => ['EG'], 'basis' => 'education', 'city' => 'Alexandria', 'fields' => ['Medical imaging', 'Signal processing'], 'open_to' => ['accepting_students', 'collaborating'], 'works' => 33, 'phd' => 'Northgate University', 'phd_year' => 2020, 'verified' => '2026-12-04'],
            ['name' => 'Grace Achieng', 'track' => 'postdoc', 'rank' => 'Postdoctoral Fellow', 'org' => 'St. Albrecht University', 'unit' => 'Department of Plant Sciences', 'tie' => ['KE', 'UG'], 'basis' => 'education', 'city' => 'Kisumu', 'fields' => ['Plant genetics', 'Food security'], 'open_to' => ['collaborating', 'mentoring'], 'works' => 14, 'phd' => 'St. Albrecht University', 'phd_year' => 2025, 'verified' => '2026-11-02'],
            ['name' => 'Chukwudi Obi', 'track' => 'legacy', 'rank' => 'Professor Emeritus of Mathematics (1938–2011)', 'org' => 'University of Wexmoor', 'unit' => 'Department of Mathematics', 'tie' => ['NG'], 'basis' => 'birth_or_upbringing', 'city' => 'Onitsha', 'fields' => ['Number theory', 'Mathematics education'], 'works' => 96, 'phd' => 'University of Wexmoor', 'phd_year' => 1966, 'verified' => '2026-09-30'],
        ];
    }
}
