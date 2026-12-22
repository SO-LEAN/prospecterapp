<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class ContactFact implements Fact
{
    public function __construct(
        public AccountId $accountId,
        public ContactId $id,
        public int $revision,
        public bool $present,
        public Reach $reach,
    ) {
    }
}
