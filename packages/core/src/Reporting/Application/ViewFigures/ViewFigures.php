<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\ViewFigures;

final readonly class ViewFigures
{
    public function __construct(
        public string $memberId,
        public \DateTimeImmutable $at,
    ) {
    }
}
