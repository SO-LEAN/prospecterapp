<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Policy;

use Prospecter\Core\Accounts\Application\Account\OpenTheSignedUpAccount\OpenTheSignedUpAccount;
use Prospecter\Core\Accounts\Domain\Event\SignUpAccepted;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

final readonly class OpenTheAcceptedAccountPolicy implements Policy
{
    public function __invoke(SignUpAccepted $event): OpenTheSignedUpAccount
    {
        return new OpenTheSignedUpAccount(
            signUpId: $event->signUpId->value,
            accountId: $event->accountId->value,
            founderProfileId: $event->founderProfile->value,
            executedAt: $event->occurredAt,
        );
    }
}
