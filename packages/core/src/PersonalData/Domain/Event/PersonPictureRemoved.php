<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Event;

use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * `picture` is the file's URL: the storage keeps the file until it is discarded.
 */
final readonly class PersonPictureRemoved extends PersonEvent
{
    public function __construct(AccountId $accountId, MemberId $by, PersonId $person, public string $picture, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $person, $occurredAt);
    }
}
