<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ForgetInterlocutorOfForgottenContact;

/**
 * PersonalData forgot the contact: the opportunity no longer names it as its interlocutor (ADR 0041).
 */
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
