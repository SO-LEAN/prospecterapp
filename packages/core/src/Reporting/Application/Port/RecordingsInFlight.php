<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\Port;

/**
 * A recording that read the live versions before a rebuild started records in the active version only (ADR 0106).
 */
interface RecordingsInFlight
{
    public function awaitTheirEnd(): void;
}
