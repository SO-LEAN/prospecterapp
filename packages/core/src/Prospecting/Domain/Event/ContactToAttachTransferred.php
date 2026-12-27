<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Event;

use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ContactToAttachTransferred extends ContactToAttachEvent
{
    public function __construct(AccountId $accountId, MemberId $by, ContactId $contact, public MemberId $colleague, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $contact, $occurredAt);
    }
}
