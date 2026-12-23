<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ForgetInterlocutorOfForgottenContact;

final readonly class ForgetInterlocutorOfForgottenContact
{
    public function __construct(
        public string $accountId,
        public string $opportunityId,
        public string $contactId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
