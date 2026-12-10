<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Policy;

use Prospecter\Core\PersonalData\Contract\Event\ContactForgotten;
use Prospecter\Core\Sales\Application\Opportunity\ForgetInterlocutorOfForgottenContact\ForgetInterlocutorOfForgottenContact;
use Prospecter\Core\Sales\Application\Port\OpportunitiesOfInterlocutorRetriever;
use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * When PersonalData forgets a contact, each opportunity that names it as its interlocutor forgets it, one command per
 * opportunity (ADR 0041, 0243).
 */
final readonly class ForgetInterlocutorOfForgottenContactPolicy implements Policy
{
    public function __construct(private OpportunitiesOfInterlocutorRetriever $opportunities)
    {
    }

    /**
     * @return array<string, ForgetInterlocutorOfForgottenContact> by opportunity
     */
    public function __invoke(ContactForgotten $event): array
    {
        $commands = [];

        foreach ($this->opportunities->naming(new AccountId($event->accountId), new ContactId($event->personId)) as $opportunity) {
            $commands[$opportunity] = new ForgetInterlocutorOfForgottenContact(
                accountId: $event->accountId,
                opportunityId: $opportunity,
                contactId: $event->personId,
                executedAt: $event->occurredAt,
            );
        }

        return $commands;
    }
}
