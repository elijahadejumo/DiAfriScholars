<?php

namespace Modules\Scholars\Support;

use Locale;

/**
 * ISO 3166-1 alpha-2 helpers. The African list is the 54 UN member states,
 * North Africa included (the guide's default).
 */
final class Countries
{
    public const AFRICA = [
        'DZ', 'AO', 'BJ', 'BW', 'BF', 'BI', 'CV', 'CM', 'CF', 'TD', 'KM', 'CG', 'CD', 'CI',
        'DJ', 'EG', 'GQ', 'ER', 'SZ', 'ET', 'GA', 'GM', 'GH', 'GN', 'GW', 'KE', 'LS', 'LR',
        'LY', 'MG', 'MW', 'ML', 'MR', 'MU', 'MA', 'MZ', 'NA', 'NE', 'NG', 'RW', 'ST', 'SN',
        'SC', 'SL', 'SO', 'ZA', 'SS', 'SD', 'TZ', 'TG', 'TN', 'UG', 'ZM', 'ZW',
    ];

    public static function name(?string $code): string
    {
        if (! $code) {
            return '';
        }

        $code = strtoupper($code);
        $name = Locale::getDisplayRegion('-'.$code, 'en');

        return $name && $name !== $code ? $name : $code;
    }

    public static function isAfrican(?string $code): bool
    {
        return $code !== null && in_array(strtoupper($code), self::AFRICA, true);
    }

    /**
     * Every ISO 3166-1 alpha-2 country, code => English name, sorted by name.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return once(function () {
            $out = [];
            foreach (range('A', 'Z') as $a) {
                foreach (range('A', 'Z') as $b) {
                    $name = Locale::getDisplayRegion('-'.$a.$b, 'en');
                    if ($name && $name !== $a.$b && ! in_array($a.$b, ['EU', 'EZ', 'UN', 'QO', 'XA', 'XB', 'XK', 'ZZ'], true)) {
                        $out[$a.$b] = $name;
                    }
                }
            }
            asort($out);

            return $out;
        });
    }

    /** @return array<string, string> African countries, code => name, sorted by name. */
    public static function african(): array
    {
        return array_intersect_key(self::all(), array_flip(self::AFRICA));
    }

    public static function isValid(?string $code): bool
    {
        return $code !== null
            && preg_match('/^[A-Za-z]{2}$/', $code) === 1
            && self::name($code) !== strtoupper($code);
    }
}
