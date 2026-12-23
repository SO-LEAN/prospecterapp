<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\PersonalData\Contract\Event\ContactForgotten;
use Prospecter\Core\Prospecting\Application\Exchange\ForgetFingerprintsOfForgottenContact\ForgetFingerprintsOfForgottenContact;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

final readonly class ForgetFingerprintsOfForgottenContactPolicy implements Policy
{
    public function __invoke(ContactForgotten $event): ForgetFingerprintsOfForgottenContact
    {
        return new ForgetFingerprintsOfForgottenContact(
            accountId: $event->accountId,
            contactId: $event->personId,
            executedAt: $event->occurredAt,
        );
    }
}
