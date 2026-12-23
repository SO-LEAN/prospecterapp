<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Gesture;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * ADR 0185, 0191.
 */
final readonly class Gesture
{
    public function __construct(
        public AccountId $accountId,
        public MemberId $by,
        public \DateTimeImmutable $at,
        public Origin $origin = Origin::Hand,
    ) {
    }
}
