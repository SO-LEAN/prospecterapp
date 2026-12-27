<?php

declare(strict_types=1);

namespace App\Reporting;

use Prospecter\Core\Reporting\Application\Port\RecordingsInFlight;

/**
 * Once the table has been emptied, no version is live, so a recording that began earlier records nothing (ADR 0209).
 */
final readonly class NoRecordingsInFlight implements RecordingsInFlight
{
    public function awaitTheirEnd(): void
    {
    }
}
