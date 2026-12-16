<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Service\ConsultPublicHolidays;

/**
 * Keeps the answer unchanged for a client that reads it instead of displaying it (ADR 0085).
 */
final class KeptPublicHolidays implements ConsultPublicHolidaysOutput
{
    /**
     * @var list<string>
     */
    public private(set) array $days = [];

    /**
     * @param list<string> $days
     */
    public function present(array $days): void
    {
        $this->days = $days;
    }
}
