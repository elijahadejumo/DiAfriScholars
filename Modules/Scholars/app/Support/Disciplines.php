<?php

namespace Modules\Scholars\Support;

use Illuminate\Support\Str;

/**
 * Broad disciplines for browsing, above the fine-grained fields.
 *
 * Fields stay as they are (OpenAlex subfields, or what a contributor typed).
 * Each record's disciplines are derived from its fields: an OpenAlex subfield
 * maps through its OpenAlex field, anything else by keyword. OpenAlex lumps
 * politics, sociology, law and education into one "Social Sciences" field and
 * all of the humanities into another, so those are split out here.
 */
final class Disciplines
{
    /** slug => [label, area] */
    public const ALL = [
        // Social sciences, humanities and business
        'economics' => ['Economics and Finance', 'social'],
        'business' => ['Business and Management', 'social'],
        'politics' => ['Political Science and Public Policy', 'social'],
        'sociology' => ['Sociology, Anthropology and Demography', 'social'],
        'geography' => ['Geography, Development and Urban Studies', 'social'],
        'education' => ['Education', 'social'],
        'law' => ['Law', 'social'],
        'psychology' => ['Psychology', 'social'],
        'communication' => ['Communication, Media and Information', 'social'],
        'history' => ['History, Philosophy and Religion', 'social'],
        'languages' => ['Languages, Linguistics and Literature', 'social'],
        'arts' => ['Arts, Music and Performance', 'social'],
        // Physical sciences, engineering and computing
        'computing' => ['Computer Science', 'physical'],
        'mathematics' => ['Mathematics and Statistics', 'physical'],
        'physics' => ['Physics and Astronomy', 'physical'],
        'chemistry' => ['Chemistry', 'physical'],
        'engineering' => ['Engineering, Materials and Energy', 'physical'],
        'earth' => ['Earth and Environmental Sciences', 'physical'],
        // Life and health sciences
        'biology' => ['Biology and Biomedical Sciences', 'life'],
        'agriculture' => ['Agriculture, Food and Ecology', 'life'],
        'medicine' => ['Medicine and Health Professions', 'life'],
        'public-health' => ['Public and Global Health', 'life'],
    ];

    public const AREAS = [
        'social' => 'Social sciences, humanities and business',
        'physical' => 'Physical sciences, engineering and computing',
        'life' => 'Life and health sciences',
    ];

    /** OpenAlex field id => discipline. Fields 12 and 33 are split per subfield below. */
    private const OPENALEX_FIELDS = [
        11 => 'agriculture', 13 => 'biology', 14 => 'business', 15 => 'engineering', 16 => 'chemistry',
        17 => 'computing', 18 => 'business', 19 => 'earth', 20 => 'economics', 21 => 'engineering',
        22 => 'engineering', 23 => 'earth', 24 => 'biology', 25 => 'engineering', 26 => 'mathematics',
        27 => 'medicine', 28 => 'biology', 29 => 'medicine', 30 => 'medicine', 31 => 'physics',
        32 => 'psychology', 34 => 'agriculture', 35 => 'medicine', 36 => 'medicine',
    ];

    /** Subfields that need a different or an extra discipline. */
    private const OPENALEX_SUBFIELDS = [
        // Arts and Humanities (12)
        'Archeology (arts and humanities)' => ['history'],
        'Classics' => ['history'],
        'Conservation' => ['history'],
        'General Arts and Humanities' => ['history'],
        'History' => ['history'],
        'History and Philosophy of Science' => ['history'],
        'Museology' => ['history'],
        'Philosophy' => ['history'],
        'Religious studies' => ['history'],
        'Language and Linguistics' => ['languages'],
        'Literature and Literary Theory' => ['languages'],
        'Music' => ['arts'],
        'Visual Arts and Performing Arts' => ['arts'],
        // Social Sciences (33)
        'Anthropology' => ['sociology'],
        'Archeology' => ['history'],
        'Communication' => ['communication'],
        'Cultural Studies' => ['sociology'],
        'Demography' => ['sociology'],
        'Development' => ['geography', 'economics'],
        'Education' => ['education'],
        'Gender Studies' => ['sociology'],
        'General Social Sciences' => ['sociology'],
        'Geography, Planning and Development' => ['geography'],
        'Health' => ['public-health'],
        'Human Factors and Ergonomics' => ['psychology'],
        'Law' => ['law'],
        'Library and Information Sciences' => ['communication'],
        'Life-span and Life-course Studies' => ['sociology'],
        'Linguistics and Language' => ['languages'],
        'Political Science and International Relations' => ['politics'],
        'Public Administration' => ['politics'],
        'Safety Research' => ['public-health'],
        'Sociology and Political Science' => ['sociology', 'politics'],
        'Transportation' => ['geography'],
        'Urban Studies' => ['geography'],
        // Elsewhere
        'Statistics, Probability and Uncertainty' => ['mathematics'],
        'Developmental and Educational Psychology' => ['psychology', 'education'],
        'Epidemiology' => ['medicine', 'public-health'],
        'Public Health, Environmental and Occupational Health' => ['public-health'],
        'Architecture' => ['engineering', 'arts'],
        'Media Technology' => ['engineering', 'communication'],
        'Management, Monitoring, Policy and Law' => ['earth', 'politics'],
        'Health Information Management' => ['medicine', 'communication'],
        'Ecology, Evolution, Behavior and Systematics' => ['agriculture', 'biology'],
    ];

    /** Keywords for fields typed by people rather than taken from OpenAlex. */
    private const KEYWORDS = [
        'economics' => '/econom|financ|banking|monetary|fiscal/',
        'business' => '/business|management|marketing|accounting|entrepreneur|supply chain|operations research|logistics|human resource/',
        'politics' => '/politic|international relations|public policy|policy stud|governance|public admin|diplomacy|peace|conflict stud/',
        'sociology' => '/sociolog|anthropolog|demograph|gender|african stud|diaspora stud|cultural stud|migration|social work/',
        'geography' => '/geograph|urban|development stud|regional planning|city planning|transport/',
        'education' => '/educat|pedagog|curriculum|teacher training/',
        'law' => '/\blaw\b|legal|jurisprud|human rights/',
        'psychology' => '/psycholog/',
        'communication' => '/communicat|journalis|media|library|information science/',
        'history' => '/histor|philosoph|religio|theolog|classics|archa?eolog|ethics/',
        'languages' => '/linguist|language|literat|literary|translation|english|french|creative writing/',
        'arts' => '/\barts?\b|music|theat|\bfilm|dance|painting|sculpture|art history|fine art|performance/',
        'computing' => '/comput|software|machine learning|artificial intelligence|\bai\b|data science|cyber|informatics|robotic/',
        'mathematics' => '/math|statistic|probabilit|actuarial/',
        'physics' => '/physic|astronom|astrophys|optics|quantum/',
        'chemistry' => '/chemi/',
        'engineering' => '/engineer|materials|energy|electronic|mechanical|nanotech/',
        'earth' => '/geolog|geophys|climat|environment|earth sci|oceanograph|atmospher|hydrolog|meteorolog/',
        'biology' => '/biolog|genetic|genom|microbio|immunolog|neurosci|biochem|virolog|bioinformat/',
        'agriculture' => '/agricult|agronom|food sci|crop|soil|forestry|veterinar|ecolog|zoolog|plant|fisher/',
        'medicine' => '/medic|clinical|surg|nurs|pharma|dentist|oncolog|cancer|cardio|patholog|radiolog|paediatr|pediatr/',
        'public-health' => '/public health|epidemiolog|global health|health policy|nutrition/',
    ];

    /** @var array<string, int>|null */
    private static ?array $subfields = null;

    public static function label(?string $slug): ?string
    {
        return self::ALL[$slug][0] ?? null;
    }

    public static function isValid(?string $slug): bool
    {
        return isset(self::ALL[$slug]);
    }

    /** @return array<string, string> slug => label, in the order above */
    public static function all(): array
    {
        return array_map(fn ($d) => $d[0], self::ALL);
    }

    /** @return array<string, array<string, string>> area => [slug => label] */
    public static function byArea(): array
    {
        $out = array_fill_keys(array_keys(self::AREAS), []);
        foreach (self::ALL as $slug => [$label, $area]) {
            $out[$area][$slug] = $label;
        }

        return $out;
    }

    /**
     * The disciplines for a list of fields, most prominent first (fields are
     * listed by how much of the person's work they cover).
     *
     * @param  list<string>  $fields
     * @return list<string> slugs
     */
    public static function fromFields(array $fields): array
    {
        $found = [];
        foreach ($fields as $field) {
            foreach (self::forField((string) $field) as $slug) {
                $found[$slug] = true;
            }
        }

        return array_keys($found);
    }

    /** @return list<string> */
    public static function forField(string $field): array
    {
        $field = trim($field);
        if ($field === '') {
            return [];
        }

        $exact = self::subfieldName($field);
        if ($exact !== null) {
            return self::OPENALEX_SUBFIELDS[$exact] ?? [self::OPENALEX_FIELDS[self::subfields()[$exact]]];
        }

        $text = Str::lower(Str::ascii($field));

        return array_keys(array_filter(self::KEYWORDS, fn ($re) => preg_match($re, $text) === 1));
    }

    /**
     * Split a typed list of fields on commas, without breaking OpenAlex names
     * that contain a comma, such as "Safety, Risk, Reliability and Quality".
     *
     * @return list<string>
     */
    public static function splitFields(string $text, int $max = 5): array
    {
        $parts = array_values(array_filter(array_map('trim', preg_split('/[,;\n]/', $text)), fn ($p) => $p !== ''));
        $out = [];

        for ($i = 0; $i < count($parts); $i++) {
            // Take the longest run of pieces that together make a known subfield.
            $taken = $parts[$i];
            for ($j = count($parts) - 1; $j > $i; $j--) {
                $joined = implode(', ', array_slice($parts, $i, $j - $i + 1));
                if (($name = self::subfieldName($joined)) !== null) {
                    $taken = $name;
                    $i = $j;
                    break;
                }
            }
            $out[] = self::subfieldName($taken) ?? $taken;
        }

        return array_slice(array_values(array_unique($out)), 0, $max);
    }

    /** The OpenAlex subfield's exact name, matched without regard to case. */
    private static function subfieldName(string $text): ?string
    {
        static $lower = null;
        $lower ??= array_combine(array_map('mb_strtolower', array_keys(self::subfields())), array_keys(self::subfields()));

        return $lower[mb_strtolower(trim($text))] ?? null;
    }

    /** @return array<string, int> subfield => OpenAlex field id */
    private static function subfields(): array
    {
        return self::$subfields ??= json_decode(
            file_get_contents(dirname(__DIR__, 2).'/resources/data/openalex-subfields.json'), true
        )['subfields'];
    }
}
