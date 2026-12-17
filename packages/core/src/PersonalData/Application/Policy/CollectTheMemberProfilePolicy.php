<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Policy;

use Prospecter\Core\Accounts\Contract\Event\MemberRegistered;
use Prospecter\Core\PersonalData\Application\Profile\CollectTheMemberProfile\CollectTheMemberProfile;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When a member is registered, the member gets a profile to fill in (ADR 0031, 0075, 0239).
 */
final readonly class CollectTheMemberProfilePolicy implements Policy
{
    public function __invoke(MemberRegistered $event): CollectTheMemberProfile
    {
        return new CollectTheMemberProfile(
            accountId: $event->accountId,
            registeredBy: $event->registeredBy,
            memberId: $event->memberId,
            profileId: $event->profileId,
            executedAt: $event->occurredAt,
        );
    }
}
