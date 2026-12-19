<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\ViewFigures;

/**
 * Asks for the member's account figures, with the exchanges in the given moment's month.
 */
final readonly class ViewFigures
{
    public function __construct(
        public string $memberId,
        public \DateTimeImmutable $at,
    ) {
    }
}
