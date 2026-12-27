<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Event;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Identity\Uuid;

/**
 * It carries ids only, never personal data, so that it can be kept (ADR 0043). `by` is null when no member acted
 * (ADR 0231).
 *
 * @template-covariant TBy of MemberId|null = MemberId
 */
abstract readonly class DomainEvent
{
    public function __construct(
        public AccountId $accountId,
        /** @var TBy */
        public ?MemberId $by,
        public \DateTimeImmutable $occurredAt,
    ) {
    }

    /**
     * The aggregate the event happened to.
     */
    abstract public function subject(): Uuid;
}
