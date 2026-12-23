<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class Cancellation
{
    public function __construct(
        public MemberId $by,
        public \DateTimeImmutable $at,
        public ?Canceller $canceller,
    ) {
    }
}
