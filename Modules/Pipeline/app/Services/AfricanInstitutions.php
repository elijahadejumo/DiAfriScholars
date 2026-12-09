<?php

namespace Modules\Pipeline\Services;

use Illuminate\Support\Str;

/**
 * Names of universities, research institutes and teaching hospitals in African
 * countries, from OpenAlex (resources/data/african-institutions.json, rebuilt
 * with `php artisan pipeline:african-institutions`). Lets a page that says
 * "University of Port Harcourt" count as a Nigerian tie without naming Nigeria.
 */
class AfricanInstitutions
{
    public const FILE = __DIR__.'/../../resources/data/african-institutions.json';

    /** Words too common to identify an institution on their own. */
    private const GENERIC = [
        'university', 'universite', 'universidade', 'universidad', 'of', 'the', 'and', 'for', 'de', 'du', 'des', 'la', 'le', 'in', 'at', 'et',
        'institute', 'institut', 'instituto', 'college', 'school', 'ecole', 'academy', 'centre', 'center', 'hospital', 'teaching', 'national',
        'federal', 'state', 'polytechnic', 'technology', 'technical', 'technological', 'science', 'sciences', 'scientific', 'research',
        'medical', 'medicine', 'health', 'agricultural', 'agriculture', 'management', 'business', 'studies', 'higher', 'advanced', 'superieure',
        'superieur', 'open', 'american', 'international', 'islamic', 'catholic', 'christian', 'evangelical', 'adventist', 'methodist',
        'baptist', 'central', 'north', 'south', 'east', 'west', 'northern', 'southern', 'eastern', 'western', 'new', 'royal', 'free',
        'african', 'africa', 'pan', 'global', 'public', 'private', 'community', 'regional', 'city', 'metropolitan', 'graduate', 'applied',
        'arts', 'engineering', 'education', 'nursing', 'computer', 'computing', 'information', 'communication', 'communications',
        'economics', 'law', 'faculty', 'department', 'laboratory', 'unit', 'council', 'board', 'ministry', 'general', 'specialist', 'clinic',
    ];

    /** @var array<string, array{name: string, country: string}>|null normalized name => entry */
    private ?array $names = null;

    /**
     * The first African institution named on a line of text.
     *
     * @return array{name: string, country: string}|null
     */
    public function find(string $text): ?array
    {
        $haystack = ' '.self::normalize($text).' ';
        foreach ($this->names() as $key => $entry) {
            // "Victoria University of Wellington" is not "Victoria University": skip a name that carries on.
            if (preg_match('/ '.preg_quote($key, '/').' (?!(and|of|for|at|in|de|des|du) )/', $haystack.' ')) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * Institutions whose name contains every word typed, for a search box.
     *
     * @return list<array{name: string, country: string}>
     */
    public function search(string $query, int $limit = 8): array
    {
        $words = array_filter(explode(' ', self::normalize($query)));
        if (! $words || strlen(implode('', $words)) < 3) {
            return [];
        }

        $found = [];
        foreach ($this->names() as $key => $entry) {
            if (! isset($found[$entry['name']]) && collect($words)->every(fn ($w) => str_contains(' '.$key, ' '.$w))) {
                $found[$entry['name']] = $entry;
            }
        }

        // Shortest names first: "University of Lagos" before "University of Lagos Teaching Hospital".
        return collect($found)->sortBy(fn ($e) => strlen($e['name']))->take($limit)->values()->all();
    }

    /** Usable names only: long enough and with at least one distinctive word. */
    public static function usable(string $name): bool
    {
        $key = self::normalize($name);
        $words = explode(' ', $key);
        if (strlen($key) < 12 || count($words) < 2) {
            return false;
        }

        return collect($words)->contains(fn ($w) => strlen($w) >= 4 && ! in_array($w, self::GENERIC, true));
    }

    public static function normalize(string $text): string
    {
        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($text)))));
    }

    /** @return array<string, array{name: string, country: string}> */
    private function names(): array
    {
        if ($this->names === null) {
            $rows = is_file(self::FILE) ? json_decode((string) file_get_contents(self::FILE), true) : [];
            $this->names = [];
            foreach ($rows ?? [] as $row) {
                foreach ($row['names'] as $name) {
                    $this->names[self::normalize($name)] = ['name' => $row['names'][0], 'country' => $row['country']];
                }
            }
            // Longest names first, so "Federal University of Technology Akure" wins over a shorter name inside it.
            uksort($this->names, fn ($a, $b) => strlen($b) <=> strlen($a));
        }

        return $this->names;
    }
}
