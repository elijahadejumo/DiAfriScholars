<?php

namespace Modules\Scholars\Enums;

/**
 * Career-stage tracks from the Eligibility section of the build guide.
 */
enum Track: string
{
    case Faculty = 'faculty';
    case ResearchScientist = 'research_scientist';
    case IndustryResearch = 'industry_research';
    case Postdoc = 'postdoc';
    case Doctoral = 'doctoral';
    case Legacy = 'legacy';

    public function label(): string
    {
        return match ($this) {
            self::Faculty => 'Faculty',
            self::ResearchScientist => 'Research scientists',
            self::IndustryResearch => 'Industry researchers',
            self::Postdoc => 'Postdocs & fellows',
            self::Doctoral => 'Doctoral researchers',
            self::Legacy => 'Legacy',
        };
    }

    public function singular(): string
    {
        return match ($this) {
            self::Faculty => 'Faculty',
            self::ResearchScientist => 'Research scientist',
            self::IndustryResearch => 'Industry researcher',
            self::Postdoc => 'Postdoc',
            self::Doctoral => 'Doctoral researcher',
            self::Legacy => 'Legacy',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Faculty => 'Tenure-line, teaching, clinical and emeritus faculty.',
            self::ResearchScientist => 'Permanent researchers at national labs, institutes, agencies and nonprofits.',
            self::IndustryResearch => 'Scientists and engineers at corporate labs and R&D groups.',
            self::Postdoc => 'Postdoctoral researchers and research fellows.',
            self::Doctoral => 'PhD students and candidates, by self-submission only.',
            self::Legacy => 'Pioneers who have passed, documented by published biographies.',
        };
    }
}
