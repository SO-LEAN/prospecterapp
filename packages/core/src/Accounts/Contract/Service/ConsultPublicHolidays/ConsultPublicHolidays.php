<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Service\ConsultPublicHolidays;

/**
 * Asks for a year's public holidays in a member's account's region (ADR 0089, 0248).
 */
final readonly class ConsultPublicHolidays
{
    public function __construct(
        public string $memberId,
        public int $year,
    ) {
    }
}
