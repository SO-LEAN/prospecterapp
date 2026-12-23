<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Event;

use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The account is the subject, because an account has one client per provider (ADR 0125).
 */
abstract readonly class ClientEvent extends DomainEvent
{
    public function subject(): AccountId
    {
        return $this->accountId;
    }
}
