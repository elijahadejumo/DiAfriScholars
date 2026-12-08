<?php

namespace Modules\Pipeline\Console;

use Illuminate\Console\Command;
use Modules\Pipeline\Services\AfricanInstitutions;
use Modules\Pipeline\Services\OpenAlexClient;
use Modules\Scholars\Support\Countries;

class BuildAfricanInstitutions extends Command
{
    protected $signature = 'pipeline:african-institutions';

    protected $description = 'Rebuild the list of African universities and research institutes (from OpenAlex) used to recognise African ties on personal websites.';

    public function handle(OpenAlexClient $openAlex): int
    {
        $rows = [];
        $cursor = '*';
        do {
            $page = $openAlex->institutions('continent:africa,type:education|government|healthcare|facility', $cursor);
            foreach ($page['results'] as $i) {
                $country = strtoupper((string) ($i['country_code'] ?? ''));
                if (! Countries::isAfrican($country)) {
                    continue;
                }
                $names = collect([$i['display_name']])
                    ->merge($i['display_name_alternatives'] ?? [])
                    ->merge(array_intersect_key($i['international']['display_name'] ?? [], array_flip(['en', 'fr', 'pt'])))
                    ->filter(fn ($n) => is_string($n) && AfricanInstitutions::usable($n))
                    ->unique(fn ($n) => AfricanInstitutions::normalize($n))
                    ->values()->all();
                if ($names) {
                    $rows[] = ['country' => $country, 'names' => $names];
                }
            }
            $cursor = $page['next_cursor'];
            $this->output->write('.');
        } while ($cursor && $page['results']);
        $this->newLine();

        // A name used by institutions in two different countries says nothing about which one: drop it.
        $countries = [];
        foreach ($rows as $row) {
            foreach ($row['names'] as $n) {
                $countries[AfricanInstitutions::normalize($n)][$row['country']] = true;
            }
        }
        $rows = collect($rows)
            ->map(fn ($row) => ['country' => $row['country'], 'names' => array_values(array_filter($row['names'], fn ($n) => count($countries[AfricanInstitutions::normalize($n)]) === 1))])
            ->filter(fn ($row) => $row['names'])
            ->sortBy(fn ($row) => $row['country'].' '.$row['names'][0])
            ->values()->all();

        file_put_contents(AfricanInstitutions::FILE, json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
        $this->info(count($rows).' institutions saved to '.basename(AfricanInstitutions::FILE).'.');

        return self::SUCCESS;
    }
}
