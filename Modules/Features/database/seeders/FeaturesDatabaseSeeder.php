<?php

namespace Modules\Features\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Features\Models\Feature;
use Modules\Scholars\Models\Scholar;

/**
 * FICTIONAL sample features for the sample scholars. Never run in production.
 */
class FeaturesDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $features = [
            [
                'month' => '2026-12',
                'slug' => 'halima-yusuf-lakeshore',
                'headline' => 'Cleaner water, one membrane at a time',
                'summary' => 'Halima Yusuf designs low-cost membranes that remove heavy metals from drinking water, and runs a summer exchange that brings engineering students from Zaria to her lab.',
                'qa' => [
                    ['q' => 'What question drives your research?', 'a' => 'How to make safe water cheap enough that a small town can run its own treatment plant without outside help.'],
                    ['q' => 'What would you tell a student in Nigeria considering a PhD abroad?', 'a' => 'Find the problem first, then the lab. A good advisor will help you carry the problem home with you.'],
                    ['q' => 'How do you stay connected to research at home?', 'a' => 'Joint supervision. Two of my current students are co-advised with colleagues in Zaria and Kaduna.'],
                ],
                'approved_at' => '2026-11-20',
            ],
            [
                'month' => '2026-11',
                'slug' => 'ibrahim-musa-brookfield',
                'headline' => 'Batteries built from what the ground already holds',
                'summary' => 'At a national laboratory, Ibrahim Musa studies sodium-ion chemistries that avoid scarce metals, and reviews for three materials journals.',
                'qa' => [
                    ['q' => 'Why sodium?', 'a' => 'It is everywhere. Storage that depends on rare metals will always be expensive for the places that need it most.'],
                    ['q' => 'What changed your career path?', 'a' => 'A summer internship that showed me national labs do long, patient science that few others can fund.'],
                ],
                'approved_at' => '2026-10-18',
            ],
            [
                'month' => '2026-10',
                'slug' => 'chukwudi-obi-wexmoor',
                'theme' => 'Black History Month (UK)',
                'headline' => 'A number theorist who built a generation of teachers',
                'summary' => 'Chukwudi Obi (1938–2011) spent four decades in mathematics and trained dozens of teachers who went on to lead mathematics departments across West Africa and Britain.',
                'qa' => [],
                'sources' => [
                    ['title' => 'Obituary, Wexmoor University Gazette', 'url' => 'https://wexmoor.example/gazette/obituaries/cobi'],
                    ['title' => 'Biographical memoir, Example Mathematical Society', 'url' => 'https://maths-society.example/memoirs/obi'],
                ],
                'approved_at' => null,
            ],
            [
                'month' => '2026-09',
                'slug' => 'fatou-diop-arden',
                'headline' => 'Reading the Sahel’s rainfall from the sky',
                'summary' => 'Fatou Diop builds regional climate models that help farmers and planners anticipate shifts in West African monsoon rains.',
                'qa' => [
                    ['q' => 'What is the hardest part of modelling the monsoon?', 'a' => 'The ground data. Models are only as honest as the rain gauges we can check them against.'],
                ],
                'approved_at' => '2026-08-25',
            ],
        ];

        foreach ($features as $f) {
            $scholar = Scholar::where('slug', $f['slug'])->first();
            if (! $scholar) {
                continue;
            }

            Feature::updateOrCreate(['month' => $f['month']], [
                'scholar_id' => $scholar->id,
                'headline' => $f['headline'],
                'summary' => $f['summary'],
                'qa' => $f['qa'],
                'sources' => $f['sources'] ?? null,
                'theme' => $f['theme'] ?? null,
                'approved_at' => $f['approved_at'],
            ]);
        }
    }
}
