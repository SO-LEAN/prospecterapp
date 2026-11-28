<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Event;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Identity\Uuid;

/**
 * Something that happened to an aggregate, recorded by its intention method (ADR 0043). It says in which account,
 * when, and to which aggregate. It names the member who did it, and nobody when no member did: a reaction of the
 * system, a schedule or the operations (ADR 0231). It carries ids only and never personal data, so that it can be
 * kept.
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
     * The aggregate it happened to.
     */
    abstract public function subject(): Uuid;
}
