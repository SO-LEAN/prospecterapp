<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\Uuid;

final readonly class ExchangeId extends Uuid
{
    /** An e-mail imported again finds the exchange it made (ADR 0154). */
    public static function ofImportedEmail(AccountId $account, string $email, ContactId|OrganizationId $correspondent): self
    {
        return self::namedBy(sprintf('%s#%s#%s', $account->value, $email, $correspondent->value));
    }
}
