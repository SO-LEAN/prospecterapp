<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Application\Port\SchoolCalendar;
use Prospecter\Core\Accounts\Application\Port\SchoolCalendarUnavailable;
use Prospecter\Core\Accounts\Domain\Model\SchoolHoliday;

/**
 * The National Education as the scenarios script it: the school holidays it publishes, or no answer at all.
 */
final class PublishedSchoolCalendar implements SchoolCalendar
{
    /** @var list<SchoolHoliday> */
    private array $published = [];
    private bool $answers = true;

    public function publish(SchoolHoliday $holiday): void
    {
        $this->published[] = $holiday;
    }

    public function stopAnswering(): void
    {
        $this->answers = false;
    }

    public function holidays(): array
    {
        return $this->answers ? $this->published : throw SchoolCalendarUnavailable::because('The National Education does not answer');
    }
}
