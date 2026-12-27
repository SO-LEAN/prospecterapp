<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Policy;

use Prospecter\Core\Campaigns\Application\Tagging\ForgetTagsOfForgottenContact\ForgetTagsOfForgottenContact;
use Prospecter\Core\PersonalData\Contract\Event\ContactForgotten;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

final readonly class ForgetTagsOfForgottenContactPolicy implements Policy
{
    public function __invoke(ContactForgotten $event): ForgetTagsOfForgottenContact
    {
        return new ForgetTagsOfForgottenContact($event->accountId, $event->personId, $event->occurredAt);
    }
}
