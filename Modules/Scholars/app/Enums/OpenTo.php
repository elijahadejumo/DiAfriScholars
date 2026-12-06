<?php

namespace Modules\Scholars\Enums;

/**
 * Engagement signals. Only the scholar sets these; they are never inferred.
 */
enum OpenTo: string
{
    case AcceptingStudents = 'accepting_students';
    case Mentoring = 'mentoring';
    case Examining = 'examining';
    case Speaking = 'speaking';
    case Reviewing = 'reviewing';
    case Collaborating = 'collaborating';

    public function label(): string
    {
        return match ($this) {
            self::AcceptingStudents => 'Accepting students',
            self::Mentoring => 'Mentoring',
            self::Examining => 'External examining',
            self::Speaking => 'Speaking',
            self::Reviewing => 'Reviewing',
            self::Collaborating => 'Collaborating',
        };
    }
}
