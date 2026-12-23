<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class Erasure
{
    public function __construct(
        public MemberId $by,
        public \DateTimeImmutable $at,
    ) {
    }
}
