<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class LanguageChanged extends DomainEvent
{
    /**
     * @param string $language the code of the member's language from now on: fr or en
     */
    public function __construct(AccountId $accountId, MemberId $by, public string $language, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $occurredAt);
    }

    public function subject(): MemberId
    {
        return $this->by;
    }
}
