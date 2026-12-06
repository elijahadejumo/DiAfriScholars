<?php

namespace Modules\Scholars\Enums;

/**
 * Accepted kinds of evidence for a personal tie to an African country.
 */
enum TieBasis: string
{
    case Roster = 'roster';
    case Education = 'education';
    case BirthOrUpbringing = 'birth_or_upbringing';
    case SelfDeclared = 'self_declared';
    case AffiliationHistory = 'affiliation_history';

    public function label(): string
    {
        return match ($this) {
            self::Roster => 'Listed on a fellowship roster',
            self::Education => 'Degree from an African institution',
            self::BirthOrUpbringing => 'Birth or upbringing, stated in a public source',
            self::SelfDeclared => 'Self-declared by the scholar',
            self::AffiliationHistory => 'Earlier African affiliation',
        };
    }

    /** affiliation_history is a lead only and never enough on its own. */
    public function sufficientAlone(): bool
    {
        return $this !== self::AffiliationHistory;
    }
}
